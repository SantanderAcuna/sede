<script setup lang="ts">
/**
 * Páginas del CMS: lista del árbol de un sitio con el título y el estado de su versión más reciente (F7.5b).
 *
 * Muestra lo que hay, en el orden en que se lee el árbol. Ninguna cifra ni estado se infiere; una página sin versión lo
 * dice. Cada título abre el editor de la página.
 */
import { computed, h, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { ColumnDef } from '@tanstack/vue-table'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import DataTable from '@/components/base/DataTable.vue'
import type { DataTableFeatures } from '@/components/base/dataTableFeatures'
import EmptyState from '@/components/feedback/EmptyState.vue'
import * as apiCms from '@/api/cms'
import type { SitioCms } from '@/api/cms'
import {
  direccionPublica,
  etiquetaDeEstado,
  ordenarEnArbol,
  variantDeEstado,
  type NodoDeArbol,
  type PaginaAdmin,
} from './paginas-logica'

const sitios = ref<SitioCms[]>([])
const sitioUuid = ref('')
const paginas = ref<PaginaAdmin[]>([])
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const busqueda = ref('')

/** Un sitio sin páginas y uno que no se pudo leer se dicen distinto: por eso se distingue `errorCarga` de `vacio`. */
const vacio = computed(() => !cargando.value && errorCarga.value === null && paginas.value.length === 0)
const nodos = computed(() => ordenarEnArbol(paginas.value))
const visibles = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (q === '') return nodos.value
  return nodos.value.filter(({ pagina }) =>
    `${pagina.version_actual?.titulo ?? ''} ${pagina.clave} ${direccionPublica(pagina) ?? ''}`.toLowerCase().includes(q),
  )
})

const formatoDeFecha = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium' })
function fecha(iso: string | null): string {
  return iso === null ? '—' : formatoDeFecha.format(new Date(iso))
}

/** Número de la última petición de páginas: una respuesta que llega tarde, de un sitio ya abandonado, se descarta. */
let ultimaPeticion = 0

async function cargarPaginas(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  errorCarga.value = null
  try {
    const recibidas = await apiCms.listarPaginas(sitioUuid.value)
    if (peticion === ultimaPeticion) paginas.value = recibidas
  } catch (e) {
    if (peticion === ultimaPeticion) errorCarga.value = e instanceof Error ? e.message : 'No se pudieron cargar las páginas.'
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    sitios.value = await apiCms.listarSitios()
    // Por omisión, el sitio principal; los micrositios se eligen aparte.
    sitioUuid.value = (sitios.value.find((sitio) => !sitio.es_micrositio) ?? sitios.value[0])?.uuid ?? ''
    if (sitioUuid.value === '') {
      paginas.value = []
      cargando.value = false
      return
    }
    await cargarPaginas()
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudieron cargar las páginas.'
    cargando.value = false
  }
}

onMounted(cargar)

const columnas: ColumnDef<DataTableFeatures, NodoDeArbol, unknown>[] = [
  {
    id: 'titulo',
    accessorFn: (nodo) => nodo.pagina.version_actual?.titulo ?? nodo.pagina.clave,
    header: 'Página',
    enableSorting: false,
    cell: ({ row }) => {
      const { pagina, nivel } = row.original
      return h('div', { class: 'flex flex-col items-start gap-1', style: { paddingInlineStart: `${nivel * 1.25}rem` } }, [
        h('span', { class: 'font-medium text-slate-900' }, [
          nivel > 0 ? h('span', { class: 'sr-only' }, `Subpágina, nivel ${nivel + 1}: `) : null,
          h(RouterLink, { to: { name: 'panel.paginas.editar', params: { uuid: pagina.uuid } }, class: 'text-gov-blue underline' }, () => pagina.version_actual?.titulo ?? 'Sin título'),
        ]),
        h('span', { class: 'font-mono text-xs text-slate-500' }, pagina.clave),
      ])
    },
  },
  {
    id: 'tipo',
    accessorFn: (nodo) => nodo.pagina.tipo.nombre,
    header: 'Tipo',
    enableSorting: false,
    cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue())),
  },
  {
    id: 'direccion',
    accessorFn: (nodo) => direccionPublica(nodo.pagina) ?? '',
    header: 'Dirección pública',
    enableSorting: false,
    cell: ({ getValue }) => h('span', { class: 'font-mono text-xs text-slate-600' }, String(getValue() || '—')),
  },
  {
    id: 'estado',
    accessorFn: (nodo) => nodo.pagina.version_actual?.estado.codigo ?? '',
    header: 'Estado',
    enableSorting: false,
    cell: ({ row }) => {
      const { pagina } = row.original
      const version = pagina.version_actual
      return h('div', { class: 'flex flex-wrap items-center gap-1.5' }, [
        version === null
          ? h(BaseBadge, { variant: 'neutral' }, () => 'Sin versión')
          : h(BaseBadge, { variant: variantDeEstado(version.estado.codigo), dot: true }, () => etiquetaDeEstado(version.estado.codigo)),
        pagina.activa ? null : h(BaseBadge, { variant: 'danger' }, () => 'Inactiva'),
      ])
    },
  },
  {
    id: 'actualizada',
    accessorFn: (nodo) => nodo.pagina.version_actual?.updated_at ?? nodo.pagina.updated_at ?? '',
    header: 'Actualizada',
    enableSorting: false,
    cell: ({ row }) => h('span', { class: 'text-slate-600' }, fecha(row.original.pagina.version_actual?.updated_at ?? row.original.pagina.updated_at)),
  },
]
</script>

<template>
  <div class="space-y-5">
    <header>
      <h1 class="text-xl font-semibold text-slate-900">Páginas del sitio</h1>
      <p class="mt-1 max-w-2xl text-sm text-slate-600">
        El árbol de páginas con el título y el estado de su versión más reciente. Cada página se publica por su flujo
        editorial: borrador, revisión, aprobación y publicación.
      </p>
    </header>

    <div v-if="errorCarga === null && sitios.length > 0" class="flex flex-col gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:flex-row sm:items-end">
      <div v-if="sitios.length > 1" class="sm:w-64">
        <label for="paginas-sitio" class="text-sm font-medium text-slate-700">Sitio</label>
        <select id="paginas-sitio" v-model="sitioUuid" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue" @change="cargarPaginas">
          <option v-for="sitio in sitios" :key="sitio.uuid" :value="sitio.uuid">{{ sitio.nombre }}</option>
        </select>
      </div>
      <div class="flex-1">
        <label for="paginas-buscar" class="text-sm font-medium text-slate-700">Buscar</label>
        <input id="paginas-buscar" v-model="busqueda" type="search" autocomplete="off" placeholder="Título, clave o dirección" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue">
      </div>
    </div>

    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200" role="status">Cargando…</div>
    <div v-else-if="errorCarga !== null" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudieron cargar las páginas</p>
      <p class="mt-1 text-sm text-red-700">{{ errorCarga }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitios.length === 0" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, sus páginas aparecerán aquí." />
    </div>
    <div v-else-if="vacio" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="Este sitio aún no tiene páginas" subtitle="Las páginas que se creen aparecerán aquí con el estado de su versión más reciente." />
    </div>
    <DataTable v-else :data="visibles" :columns="columnas" :page-size="25" :clicable="false" caption="Páginas del sitio" empty="Ninguna página coincide con la búsqueda" />
  </div>
</template>
