<script setup lang="ts">
/**
 * Estructura orgánica: las dependencias de la Alcaldía con su jerarquía, sus datos y su contenido.
 *
 * Aquí se organiza el organigrama del sitio: se crean dependencias (y adscritas a una dependencia), se
 * editan, se suben y bajan entre sus hermanas y se retiran. El orden y el padre que se guardan son los
 * que el sitio publica. Cada fila muestra quién la dirige (un servidor del directorio) y qué contenido
 * propio ya tiene, para ver de un vistazo qué falta.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiDependencias from '@/api/dependencias'
import type { DependenciaPanelItem } from '@/api/dependencias'
import { apartadosDe, cambiosAlMover, entradaDe, filasDeEstructura } from './organigrama-logica'
import { dejarAviso, tomarAviso } from './avisos'

const POR_PAGINA = 200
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

const filas = computed(() => filasDeEstructura(dependencias.value))
const conOrganigrama = computed(() => dependencias.value.filter((d) => d.organigrama_url !== null).length)
const contacto = (d: DependenciaPanelItem): string => [d.correo, d.extension ? `ext. ${d.extension}` : null].filter(Boolean).join(' · ') || '—'

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    dependencias.value = (await apiDependencias.listar(POR_PAGINA)).data
  } catch (causa) {
    error.value = causa instanceof Error ? causa.message : 'No se pudo cargar la estructura.'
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
    errorAccion.value = causa instanceof Error ? causa.message : 'No se pudo cambiar el orden.'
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
    errorRetirar.value = causa instanceof Error ? causa.message : 'No se pudo retirar la dependencia.'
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
      <div class="overflow-x-auto rounded-xl bg-white ring-1 ring-slate-200">
        <table class="w-full text-left text-sm">
          <caption class="sr-only">Estructura orgánica de la Alcaldía</caption>
          <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
              <th scope="col" class="px-4 py-3">Dependencia</th>
              <th scope="col" class="px-4 py-3">Clase</th>
              <th scope="col" class="px-4 py-3">Responsable</th>
              <th scope="col" class="px-4 py-3">Contacto</th>
              <th scope="col" class="px-4 py-3">Contenido</th>
              <th scope="col" class="px-4 py-3 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="fila in filas" :key="fila.dependencia.id" data-dependencia>
              <th scope="row" class="px-4 py-2 font-medium text-slate-900">
                <span :style="{ paddingInlineStart: `${fila.nivel * 1.25}rem` }" :data-nivel="fila.nivel">{{ fila.dependencia.nombre }}</span>
                <span v-if="fila.dependencia.codigo" class="ml-2 font-mono text-xs font-normal text-slate-500">{{ fila.dependencia.codigo }}</span>
              </th>
              <td class="px-4 py-2 text-slate-700">{{ fila.dependencia.tipo_etiqueta ?? '—' }}</td>
              <td class="px-4 py-2 text-slate-700">
                <template v-if="fila.dependencia.responsable_nombre">{{ fila.dependencia.responsable_nombre }}<span v-if="fila.dependencia.responsable_cargo" class="text-slate-500"> — {{ fila.dependencia.responsable_cargo }}</span></template>
                <template v-else>Sin responsable publicado</template>
              </td>
              <td class="px-4 py-2 text-slate-700">{{ contacto(fila.dependencia) }}</td>
              <td class="px-4 py-2">
                <ul class="flex flex-wrap gap-1" aria-label="Contenido de la dependencia">
                  <li v-for="apartado in apartadosDe(fila.dependencia)" :key="apartado.etiqueta" data-apartado>
                    <BaseBadge :variant="apartado.cargado ? 'success' : 'neutral'" size="sm">{{ apartado.etiqueta }}<span class="sr-only">: {{ apartado.cargado ? 'cargado' : 'sin cargar' }}</span></BaseBadge>
                  </li>
                </ul>
              </td>
              <td class="px-4 py-2">
                <div class="flex flex-wrap justify-end gap-x-3 gap-y-1">
                  <template v-if="puedeEditar">
                    <button type="button" class="font-medium text-gov-blue hover:underline disabled:opacity-50" :disabled="moviendo !== null" data-subir @click="mover(fila.dependencia, -1)">Subir<span class="sr-only"> {{ fila.dependencia.nombre }}</span></button>
                    <button type="button" class="font-medium text-gov-blue hover:underline disabled:opacity-50" :disabled="moviendo !== null" data-bajar @click="mover(fila.dependencia, 1)">Bajar<span class="sr-only"> {{ fila.dependencia.nombre }}</span></button>
                    <RouterLink :to="{ name: 'panel.catalogos.dependencias.editar', params: { id: fila.dependencia.id } }" class="font-medium text-gov-blue hover:underline" data-editar>Editar<span class="sr-only"> {{ fila.dependencia.nombre }}</span></RouterLink>
                  </template>
                  <RouterLink v-if="puedeCrear" :to="{ name: 'panel.catalogos.dependencias.nueva', query: { padre: fila.dependencia.id } }" class="font-medium text-gov-blue hover:underline" data-adscrita>Nueva adscrita<span class="sr-only"> a {{ fila.dependencia.nombre }}</span></RouterLink>
                  <button v-if="puedeEliminar" type="button" class="font-medium text-red-700 hover:underline" data-retirar @click="porRetirar = fila.dependencia">Retirar<span class="sr-only"> {{ fila.dependencia.nombre }}</span></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <ConfirmModal v-model="dialogoAbierto" title="¿Retirar esta dependencia?" confirmar="Sí, retirar" :cargando="retirando" :error="errorRetirar" @confirmar="confirmarRetiro">
      <p>Dejará de publicarse en el sitio y en el organigrama, pero no se borra: queda en el panel con el motivo.</p>
      <FormField v-model="motivo" type="textarea" :rows="2" label="Motivo del retiro (opcional)" />
    </ConfirmModal>
  </div>
</template>
