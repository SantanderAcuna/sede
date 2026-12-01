<script setup lang="ts">
/**
 * Menú del sitio: lista administrable (Fase 2).
 *
 * Misma experiencia que el resto del panel: `DataTable`, búsqueda, acción
 * principal, badges de estado y confirmación con motivo antes de retirar.
 */
import { computed, h, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { ColumnDef } from '@tanstack/vue-table'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import DataTable from '@/components/base/DataTable.vue'
import type { DataTableFeatures } from '@/components/base/dataTableFeatures'
import FormField from '@/components/base/FormField.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiMenus from '@/api/menus'
import type { MenuPanelItem } from '@/api/menus'
import { tomarAviso } from '../avisos'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('menus')

const filas = ref<MenuPanelItem[]>([])
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())
const busqueda = ref('')
const ubicacion = ref('')

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    filas.value = (await apiMenus.listar()).data
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el menú.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

const visibles = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return filas.value.filter((f) => {
    const coincide = q === '' || `${f.etiqueta} ${f.slug} ${f.ruta ?? ''}`.toLowerCase().includes(q)
    const ubicacionOk = ubicacion.value === '' || f.ubicacion?.codigo === ubicacion.value
    return coincide && ubicacionOk
  })
})
const vacio = computed(() => !cargando.value && !errorCarga.value && filas.value.length === 0)

function accionesDe(menu: MenuPanelItem) {
  return h('div', { class: 'flex justify-end' }, [
    puedeEditar.value
      ? h(RouterLink, {
          to: { name: 'panel.menus.editar', params: { id: String(menu.id) } },
          class: 'inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-gov-blue ring-1 ring-slate-200 hover:bg-gov-blue-light',
        }, () => 'Editar')
      : null,
    puedeEliminar.value
      ? h('button', {
          type: 'button',
          class: 'ml-2 inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-slate-200 hover:bg-red-50',
          onClick: () => { porRetirar.value = menu },
        }, () => 'Retirar')
      : null,
    !puedeEditar.value && !puedeEliminar.value ? h('span', { class: 'text-xs text-slate-500' }, 'Solo lectura') : null,
  ])
}

const columnas: ColumnDef<DataTableFeatures, MenuPanelItem, unknown>[] = [
  {
    id: 'etiqueta',
    accessorFn: (m) => m.etiqueta,
    header: 'Etiqueta',
    enableSorting: true,
    cell: ({ row }) => h('div', { class: 'flex flex-col items-start gap-1' }, [
      h('span', { class: 'font-medium text-slate-900' }, row.original.etiqueta),
      h('span', { class: 'text-xs text-slate-500' }, row.original.slug),
    ]),
  },
  { id: 'ruta', accessorFn: (m) => m.ruta ?? '', header: 'Ruta', enableSorting: false,
    cell: ({ getValue }) => h('span', { class: 'font-mono text-xs text-slate-600' }, String(getValue() ?? '—')) },
  { id: 'ubicacion', accessorFn: (m) => m.ubicacion?.codigo ?? '', header: 'Ubicación', enableSorting: false,
    cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue() || '—')) },
  { id: 'ambito', accessorFn: (m) => m.ambito, header: 'Ámbito', enableSorting: false,
    cell: ({ getValue }) => h(BaseBadge, { variant: getValue() === 'sitio' ? 'info' : 'neutral' }, () => String(getValue())) },
  { id: 'orden', accessorFn: (m) => m.orden, header: 'Orden', enableSorting: true,
    cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue())) },
  { id: 'estado', accessorFn: (m) => (m.retirado_en === null && m.activo ? 'activo' : 'retirado'), header: 'Estado', enableSorting: false,
    cell: ({ row }) => h(BaseBadge, { variant: row.original.retirado_en !== null ? 'danger' : row.original.activo ? 'success' : 'warning', dot: true }, () => row.original.retirado_en !== null ? 'Retirado' : row.original.activo ? 'Publicado' : 'Oculto') },
  { id: 'acciones', header: 'Acciones', enableSorting: false, cell: ({ row }) => accionesDe(row.original) },
]

const porRetirar = ref<MenuPanelItem | null>(null)
const motivo = ref('')
const retirando = ref(false)
const errorRetirar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRetirar.value !== null,
  set: (abierto) => { if (!abierto) { porRetirar.value = null; motivo.value = ''; errorRetirar.value = null } },
})

async function confirmarRetiro(): Promise<void> {
  if (porRetirar.value === null) return
  retirando.value = true
  errorRetirar.value = null
  try {
    await apiMenus.retirar(porRetirar.value.id, motivo.value || null)
    porRetirar.value = null
    aviso.value = 'Ítem retirado del menú.'
    await cargar()
  } catch (e) {
    errorRetirar.value = e instanceof Error ? e.message : 'No se pudo retirar el ítem.'
  } finally {
    retirando.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <h1 class="text-xl font-semibold text-slate-900">Menús del sitio</h1>
        <p class="mt-1 max-w-2xl text-sm text-slate-600">
          La navegación de la cabecera, el <code>sitemap.xml</code> y el mapa del sitio salen de aquí. El menú del
          panel de administración sigue en código y se filtra por permisos.
        </p>
      </div>
      <RouterLink
        v-if="puedeCrear"
        :to="{ name: 'panel.menus.nuevo' }"
        class="inline-flex h-10 items-center gap-2 rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue focus-visible:ring-offset-2"
      >
        Nueva entrada
      </RouterLink>
    </header>

    <p v-if="aviso" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
      <span>{{ aviso }}</span>
      <button type="button" class="font-medium underline" @click="aviso = null">Cerrar aviso</button>
    </p>

    <div v-if="!cargando && !errorCarga && filas.length > 0" class="flex flex-col gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:flex-row sm:items-end">
      <div class="flex-1">
        <label for="menu-buscar" class="text-sm font-medium text-slate-700">Buscar</label>
        <input id="menu-buscar" v-model="busqueda" type="search" autocomplete="off" placeholder="Etiqueta, slug o ruta" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus:ring-2 focus:ring-gov-blue/30">
      </div>
      <div class="sm:w-56">
        <label for="menu-ubicacion" class="text-sm font-medium text-slate-700">Ubicación</label>
        <select id="menu-ubicacion" v-model="ubicacion" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus:ring-2 focus:ring-gov-blue/30">
          <option value="">Todas</option>
          <option value="principal">Principal</option>
          <option value="mapa_sitio">Mapa del sitio</option>
        </select>
      </div>
    </div>

    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>
    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar el menú</p>
      <p class="mt-1 text-sm text-red-700">{{ errorCarga }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="vacio" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="Aún no hay entradas de menú" subtitle="Cree la primera para administrar la navegación del sitio." />
    </div>
    <DataTable v-else :data="visibles" :columns="columnas" :global-filter="busqueda" :page-size="10" :clicable="false" caption="Menú del sitio" empty="Ninguna entrada coincide con la búsqueda" />

    <ConfirmModal v-model="dialogoAbierto" title="¿Retirar esta entrada del menú?" confirmar="Sí, retirar" :cargando="retirando" :error="errorRetirar" @confirmar="confirmarRetiro">
      <p>Dejará de publicarse en el sitio, el sitemap y el mapa del sitio.</p>
      <FormField v-model="motivo" type="textarea" :rows="2" label="Motivo del retiro (opcional)" />
    </ConfirmModal>
  </div>
</template>
