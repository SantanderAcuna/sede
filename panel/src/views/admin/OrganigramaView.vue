<script setup lang="ts">
/**
 * Estructura orgánica: las dependencias de la Alcaldía con su jerarquía y sus datos.
 *
 * Aquí se organiza el organigrama del sitio: se crean dependencias (y adscritas a una dependencia), se
 * editan, se suben y bajan entre sus hermanas y se retiran. El orden y el padre que se guardan son los
 * que el sitio publica. Cada dependencia es una tarjeta con quién la dirige (un servidor del directorio)
 * y su contacto: en pantallas anchas las tarjetas se alinean en columnas con una cabecera común y en
 * celulares se apilan con sus rótulos visibles, así no hay desplazamiento horizontal.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { mensajeDeError } from '@/api/client'
import * as apiDependencias from '@/api/dependencias'
import type { DependenciaPanelItem } from '@/api/dependencias'
import { cambiosAlMover, entradaDe, filasDeEstructura } from './organigrama-logica'
import { dejarAviso, tomarAviso } from './avisos'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('dependencias')
const dependencias = ref<DependenciaPanelItem[]>([])
const cargando = ref(true)
const error = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())
const errorAccion = ref<string | null>(null)
const moviendo = ref<number | null>(null)

const porRetirar = ref<DependenciaPanelItem | null>(null)
const motivo = ref('')
const retirando = ref(false)
const errorRetirar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRetirar.value !== null,
  set: (abierto) => { if (!abierto) { porRetirar.value = null; motivo.value = ''; errorRetirar.value = null } },
})

/** Niveles de la jerarquía que se sangran; más profundo se dibuja igual para no gastar el ancho en celulares. */
const MAXIMO_DE_SANGRIA = 4

/** Franja de color de cada tarjeta según su nivel: la raíz destaca y las adscritas se calman. */
const ACENTOS = ['border-gov-blue', 'border-sky-400', 'border-slate-300']
const acentoDe = (nivel: number): string => ACENTOS[Math.min(nivel, ACENTOS.length - 1)] ?? 'border-slate-300'

const BOTON = 'inline-flex min-h-10 items-center justify-center gap-1 rounded-lg border px-3 text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue/40 disabled:cursor-not-allowed disabled:opacity-50'
const BOTON_NEUTRO = `${BOTON} border-slate-300 bg-white text-slate-800 hover:bg-slate-50`
const BOTON_PRINCIPAL = `${BOTON} border-gov-blue/40 bg-gov-blue-light text-gov-blue-dark hover:border-gov-blue`
const BOTON_PELIGRO = `${BOTON} border-red-200 bg-white text-red-700 hover:bg-red-50`

const filas = computed(() => filasDeEstructura(dependencias.value))
const conOrganigrama = computed(() => dependencias.value.filter((d) => d.organigrama_url !== null).length)
const contacto = (d: DependenciaPanelItem): string => [d.correo, d.extension ? `ext. ${d.extension}` : null].filter(Boolean).join(' · ') || '—'

async function cargar(): Promise<void> {
  // Solo la primera carga reemplaza la lista por «Cargando…»: al recargar tras subir, bajar o retirar, la lista
  // se queda a la vista y no se pierde el lugar en que se estaba.
  cargando.value = dependencias.value.length === 0
  error.value = null
  try {
    dependencias.value = await apiDependencias.listarTodas()
  } catch (causa) {
    error.value = mensajeDeError(causa, 'No se pudo cargar la estructura.')
  } finally {
    cargando.value = false
  }
}
onMounted(cargar)

/** Sube o baja una dependencia entre sus hermanas guardando solo los órdenes que cambian. */
async function mover(dependencia: DependenciaPanelItem, direccion: -1 | 1): Promise<void> {
  errorAccion.value = null
  aviso.value = null
  const cambios = cambiosAlMover(filas.value, dependencia.id, direccion)
  if (cambios.length === 0) return

  moviendo.value = dependencia.id
  try {
    for (const cambio of cambios) {
      const actual = dependencias.value.find((d) => d.id === cambio.id)
      if (actual) await apiDependencias.actualizar(actual.id, entradaDe(actual, { orden: cambio.orden }))
    }
    aviso.value = `«${dependencia.nombre}» ${direccion === -1 ? 'subió' : 'bajó'} en la estructura.`
    await cargar()
  } catch (causa) {
    errorAccion.value = mensajeDeError(causa, 'No se pudo cambiar el orden.')
  } finally {
    moviendo.value = null
  }
}

async function confirmarRetiro(): Promise<void> {
  if (porRetirar.value === null) return
  retirando.value = true
  errorRetirar.value = null
  try {
    const nombre = porRetirar.value.nombre
    await apiDependencias.retirar(porRetirar.value.id, motivo.value.trim() || null)
    porRetirar.value = null
    motivo.value = ''
    dejarAviso(`«${nombre}» se retiró de la estructura.`)
    aviso.value = tomarAviso()
    await cargar()
  } catch (causa) {
    errorRetirar.value = mensajeDeError(causa, 'No se pudo retirar la dependencia.')
  } finally {
    retirando.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-slate-900">Estructura orgánica - organigrama</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-600">
          Organice aquí las dependencias que muestra el sitio: su jerarquía, su orden y quién las dirige. Para cambiar el padre, el
          responsable o el contenido de una dependencia, ábrala con «Editar».
        </p>
      </div>
      <RouterLink v-if="puedeCrear" :to="{ name: 'panel.catalogos.dependencias.nueva' }" class="inline-flex h-10 items-center rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark">Nueva dependencia</RouterLink>
    </header>

    <p v-if="aviso" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
    <p v-if="errorAccion" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errorAccion }}</p>

    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>
    <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar</p>
      <p class="text-sm text-red-700">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="filas.length === 0" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="Aún no hay dependencias" subtitle="Cree la primera para armar la estructura." />
    </div>
    <template v-else>
      <p role="status" class="text-sm text-slate-600">{{ filas.length }} dependencias, {{ conOrganigrama }} con organigrama de procedimientos.</p>

      <div class="hidden grid-cols-[minmax(0,2fr)_minmax(0,1.5fr)_minmax(0,1.5fr)] gap-6 px-5 text-xs font-semibold uppercase tracking-wide text-slate-500 xl:grid 2xl:grid-cols-[minmax(0,2fr)_minmax(0,1.5fr)_minmax(0,1.5fr)_auto]" aria-hidden="true">
        <span>Dependencia</span>
        <span>Responsable</span>
        <span>Contacto</span>
        <span class="hidden text-right 2xl:block">Acciones</span>
      </div>

      <ul class="space-y-2" aria-label="Estructura orgánica de la Alcaldía">
        <li
          v-for="fila in filas"
          :key="fila.dependencia.id"
          data-dependencia
          :style="{ '--nivel': Math.min(fila.nivel, MAXIMO_DE_SANGRIA) }"
          :class="['ms-[calc(var(--nivel)*0.75rem)] rounded-xl border-s-4 bg-white p-4 shadow-sm ring-1 ring-slate-200 xl:ms-[calc(var(--nivel)*1.5rem)]', acentoDe(fila.nivel)]"
        >
          <dl class="grid gap-x-6 gap-y-3 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1.5fr)_minmax(0,1.5fr)] xl:items-center 2xl:grid-cols-[minmax(0,2fr)_minmax(0,1.5fr)_minmax(0,1.5fr)_auto]">
            <div class="min-w-0">
              <dt class="sr-only">Dependencia</dt>
              <dd>
                <span :data-nivel="fila.nivel" class="block break-words font-semibold text-slate-900">{{ fila.dependencia.nombre }}</span>
                <span class="mt-1.5 flex flex-wrap items-center gap-2">
                  <BaseBadge v-if="fila.dependencia.tipo_etiqueta" variant="gov" size="sm">{{ fila.dependencia.tipo_etiqueta }}</BaseBadge>
                  <span v-if="fila.dependencia.codigo" class="font-mono text-xs text-slate-500">{{ fila.dependencia.codigo }}</span>
                </span>
              </dd>
            </div>

            <div class="min-w-0">
              <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 xl:sr-only">Responsable</dt>
              <dd>
                <template v-if="fila.dependencia.responsable_nombre">
                  <span class="block break-words font-medium text-slate-800">{{ fila.dependencia.responsable_nombre }}</span>
                  <span v-if="fila.dependencia.responsable_cargo" class="block break-words text-sm text-slate-600">{{ fila.dependencia.responsable_cargo }}</span>
                </template>
                <span v-else class="text-sm italic text-slate-600">Sin responsable publicado</span>
              </dd>
            </div>

            <div class="min-w-0">
              <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 xl:sr-only">Contacto</dt>
              <dd class="text-sm text-slate-700 [overflow-wrap:anywhere]">{{ contacto(fila.dependencia) }}</dd>
            </div>

            <div class="border-t border-slate-100 pt-3 md:col-span-2 xl:col-span-3 2xl:col-span-1 2xl:border-0 2xl:pt-0">
              <dt class="sr-only">Acciones</dt>
              <dd class="flex flex-wrap gap-2 2xl:justify-end">
                <template v-if="puedeEditar">
                  <button type="button" :class="[BOTON_NEUTRO, 'w-10 px-0']" :disabled="moviendo !== null" data-subir @click="mover(fila.dependencia, -1)"><span aria-hidden="true">↑</span><span class="sr-only">Subir {{ fila.dependencia.nombre }}</span></button>
                  <button type="button" :class="[BOTON_NEUTRO, 'w-10 px-0']" :disabled="moviendo !== null" data-bajar @click="mover(fila.dependencia, 1)"><span aria-hidden="true">↓</span><span class="sr-only">Bajar {{ fila.dependencia.nombre }}</span></button>
                  <RouterLink :to="{ name: 'panel.catalogos.dependencias.editar', params: { id: fila.dependencia.id } }" :class="BOTON_PRINCIPAL" data-editar>Editar<span class="sr-only"> {{ fila.dependencia.nombre }}</span></RouterLink>
                </template>
                <RouterLink v-if="puedeCrear" :to="{ name: 'panel.catalogos.dependencias.nueva', query: { padre: fila.dependencia.id } }" :class="BOTON_NEUTRO" data-adscrita><span aria-hidden="true">+</span> Adscrita<span class="sr-only"> a {{ fila.dependencia.nombre }}</span></RouterLink>
                <button v-if="puedeEliminar" type="button" :class="BOTON_PELIGRO" data-retirar @click="porRetirar = fila.dependencia">Retirar<span class="sr-only"> {{ fila.dependencia.nombre }}</span></button>
              </dd>
            </div>
          </dl>
        </li>
      </ul>
    </template>

    <ConfirmModal v-model="dialogoAbierto" title="¿Retirar esta dependencia?" confirmar="Sí, retirar" :cargando="retirando" :error="errorRetirar" @confirmar="confirmarRetiro">
      <p>Dejará de publicarse en el sitio y en el organigrama, pero no se borra: queda en el panel con el motivo.</p>
      <FormField v-model="motivo" type="textarea" :rows="2" label="Motivo del retiro (opcional)" />
    </ConfirmModal>
  </div>
</template>
