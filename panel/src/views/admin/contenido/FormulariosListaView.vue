<script setup lang="ts">
/**
 * Formularios del sitio (F7.6d): los formularios que una página puede mostrar para que la ciudadanía envíe información.
 *
 * Lista con búsqueda y filtro por estado (paginada por el servidor), alta y edición de los datos en el mismo lugar y
 * activar o desactivar. Los campos de cada formulario se administran en su propia pantalla. Un formulario no se borra: se
 * desactiva, porque alguna página puede estar usándolo. Quién puede ver, crear o editar lo decide el servidor
 * (`formularios.ver`, `crear`, `editar`); aquí solo se oculta lo que no tendría efecto.
 */
import { computed, nextTick, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue3-toastify'
import { actualizarFormulario, crearFormulario, listarFormularios } from '@/api/formularios'
import type { FormularioAdmin } from '@/api/formularios'
import { listarSitios } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import type { PageMeta } from '@/types/api'
import FormularioDatos from './formularios/FormularioDatos.vue'
import { cuerpoDeFormulario, valoresDeFormulario, valoresVaciosDeFormulario, type ValoresDeFormulario } from './formularios-logica'
import { erroresDeValidacion } from './pagina-editor-logica'

const { puedeCrear, puedeEditar } = usePermisosDeModulo('formularios')

const POR_PAGINA = 15

const sitioUuid = ref('')
const formularios = ref<FormularioAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const cargando = ref(true)
const error = ref<string | null>(null)
const busqueda = ref('')
const activo = ref<'0' | '1' | ''>('')
const pagina = ref(1)
const resumen = ref<HTMLElement | null>(null)

const vacio = computed(() => !cargando.value && error.value === null && formularios.value.length === 0)
const hayFiltros = computed(() => busqueda.value.trim() !== '' || activo.value !== '')

let ultimaPeticion = 0
async function cargarLista(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  error.value = null
  try {
    const recibidos = await listarFormularios(sitioUuid.value, { q: busqueda.value.trim(), activo: activo.value, pagina: pagina.value, porPagina: POR_PAGINA })
    if (peticion !== ultimaPeticion) return
    formularios.value = recibidos.data
    meta.value = recibidos.meta
  } catch (e) {
    if (peticion === ultimaPeticion) error.value = mensajeDeError(e, 'No se pudieron cargar los formularios.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    const sitios = await listarSitios()
    sitioUuid.value = (sitios.find((sitio) => !sitio.es_micrositio) ?? sitios[0])?.uuid ?? ''
    if (sitioUuid.value === '') {
      cargando.value = false
      return
    }
    await cargarLista()
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudieron cargar los formularios.')
    cargando.value = false
  }
}

onMounted(cargar)

function filtrar(): void {
  pagina.value = 1
  void cargarLista()
}

async function irA(destino: number): Promise<void> {
  pagina.value = destino
  await cargarLista()
  await nextTick()
  resumen.value?.focus()
}

// ── Alta y edición de los datos ───────────────────────────────────────────────
const abierto = ref(false)
const editando = ref<FormularioAdmin | null>(null)
const guardando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const titulo = computed(() => (editando.value === null ? 'Nuevo formulario' : 'Editar los datos del formulario'))
const iniciales = computed<ValoresDeFormulario>(() => (editando.value === null ? valoresVaciosDeFormulario() : valoresDeFormulario(editando.value)))

function abrir(destino: FormularioAdmin | null): void {
  editando.value = destino
  erroresDelServidor.value = {}
  abierto.value = true
}

function cerrar(): void {
  abierto.value = false
  editando.value = null
}

async function guardar(valores: ValoresDeFormulario): Promise<void> {
  erroresDelServidor.value = {}
  guardando.value = true
  try {
    if (editando.value === null) await crearFormulario(sitioUuid.value, cuerpoDeFormulario(valores, true))
    else await actualizarFormulario(editando.value.uuid, cuerpoDeFormulario(valores, false))
    toast.success(editando.value === null ? 'Formulario creado.' : 'Datos guardados.')
    cerrar()
    await cargarLista()
  } catch (e) {
    erroresDelServidor.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelServidor.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar el formulario.'), OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
  }
}

// ── Activar o desactivar ──────────────────────────────────────────────────────
async function alternar(destino: FormularioAdmin): Promise<void> {
  try {
    await actualizarFormulario(destino.uuid, { activo: !destino.activo })
    toast.success(destino.activo ? 'Formulario desactivado.' : 'Formulario activado.')
    await cargarLista()
  } catch (e) {
    toast.error(mensajeDeError(e, 'No se pudo cambiar el formulario.'), OPCIONES_DE_ERROR)
  }
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <div class="min-w-0 max-w-full space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-text">Formularios del sitio</h1>
        <p class="mt-1 max-w-2xl text-sm text-text-muted">
          Los formularios que una página puede mostrar para que la ciudadanía envíe información. Cada uno se envía por POST a una ruta propia del sitio. Un formulario no se borra: se desactiva.
        </p>
      </div>
      <BaseButton v-if="puedeCrear && sitioUuid !== '' && !abierto" @click="abrir(null)">Nuevo formulario</BaseButton>
    </header>

    <p v-if="cargando && sitioUuid === ''" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando los formularios…</p>
    <div v-else-if="error && sitioUuid === ''" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudieron cargar los formularios</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-surface ring-1 ring-border">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, sus formularios aparecerán aquí." />
    </div>

    <template v-else>
      <FormularioDatos
        v-if="abierto"
        :key="editando?.uuid ?? 'nuevo'"
        :inicial="iniciales"
        :al-crear="editando === null"
        :guardando="guardando"
        :titulo="titulo"
        :errores-del-servidor="erroresDelServidor"
        @guardar="guardar"
        @cancelar="cerrar"
      />

      <section aria-labelledby="formularios-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2
          id="formularios-lista"
          ref="resumen"
          tabindex="-1"
          class="text-base font-semibold text-text focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
        >
          Formularios
        </h2>

        <form class="flex flex-col gap-3 sm:flex-row sm:items-end" role="search" aria-label="Buscar formularios" @submit.prevent="filtrar">
          <div class="flex-1">
            <FormField v-model="busqueda" type="search" label="Buscar" hint="Por nombre o clave." />
          </div>
          <div class="sm:w-44">
            <label for="formularios-activo" class="text-sm font-medium text-text">Estado</label>
            <select id="formularios-activo" v-model="activo" :class="CLASE_CAMPO" @change="filtrar">
              <option value="">Todos</option>
              <option value="1">Activos</option>
              <option value="0">Desactivados</option>
            </select>
          </div>
          <BaseButton type="submit" variant="outline" class="sm:mb-5">Buscar</BaseButton>
        </form>

        <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando…</p>
        <div v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
          <p class="text-sm text-red-800">{{ error }}</p>
          <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarLista">Reintentar</BaseButton>
        </div>
        <EmptyState
          v-else-if="vacio"
          :title="hayFiltros ? 'Ningún formulario coincide' : 'Aún no hay formularios'"
          :subtitle="hayFiltros ? 'Pruebe con otra búsqueda o quite los filtros.' : 'Los formularios que se creen aparecerán aquí.'"
        />
        <div v-else class="relative overflow-x-auto">
          <table class="w-full min-w-[40rem] text-left text-sm">
            <caption class="sr-only">
              Formularios del sitio
            </caption>
            <thead class="border-b border-border text-text-muted">
              <tr>
                <th scope="col" class="py-2 pr-3 font-medium">Formulario</th>
                <th scope="col" class="py-2 pr-3 font-medium">Se envía a</th>
                <th scope="col" class="py-2 pr-3 font-medium">Estado</th>
                <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="fila in formularios" :key="fila.uuid" class="align-top">
                <td class="py-3 pr-3">
                  <p class="font-medium text-text">{{ fila.nombre }}</p>
                  <p class="text-xs text-text-muted">{{ fila.clave }} · {{ fila.total_campos }} {{ fila.total_campos === 1 ? 'campo' : 'campos' }}</p>
                </td>
                <td class="max-w-xs break-all py-3 pr-3 text-text-muted">{{ fila.accion }}</td>
                <td class="py-3 pr-3">
                  <BaseBadge :variant="fila.activo ? 'success' : 'neutral'">{{ fila.activo ? 'Activo' : 'Desactivado' }}</BaseBadge>
                </td>
                <td class="py-3 text-right">
                  <div class="flex flex-wrap justify-end gap-2">
                    <RouterLink
                      :to="{ name: 'panel.formularios.editar', params: { uuid: fila.uuid } }"
                      class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-text ring-1 ring-border-strong hover:bg-surface-alt focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
                      :aria-label="`Ver los campos de ${fila.nombre}`"
                      >Campos</RouterLink
                    >
                    <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`Editar los datos de ${fila.nombre}`" @click="abrir(fila)">Editar</BaseButton>
                    <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`${fila.activo ? 'Desactivar' : 'Activar'} el formulario ${fila.nombre}`" @click="alternar(fila)">{{
                      fila.activo ? 'Desactivar' : 'Activar'
                    }}</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <nav v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3" aria-label="Paginación de los formularios">
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
          <span class="text-sm text-text-muted">Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} formularios</span>
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
        </nav>
      </section>
    </template>
  </div>
</template>
