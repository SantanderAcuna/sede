<script setup lang="ts">
/**
 * Entidades de la sede: la raíz única y sus entes adscritos.
 *
 * Reutiliza los componentes base del panel y la misma experiencia que la lista
 * de trámites: DataTable con búsqueda y paginación, acciones según permisos y
 * confirmación con motivo antes de retirar. Editar es una vista propia.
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
import * as apiEntidades from '@/api/entidades'
import type { EntidadPanelItem } from '@/api/entidades'
import { tomarAviso } from './avisos'

const { puedeCrear, puedeEditar } = usePermisosDeModulo('entidad')

const entidades = ref<EntidadPanelItem[]>([])
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())
const busqueda = ref('')

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    entidades.value = (await apiEntidades.listar()).data
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudieron cargar las entidades.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

const nombrePorId = computed(() => new Map(entidades.value.map((e) => [e.id, e.nombre])))
const vacio = computed(() => !cargando.value && !errorCarga.value && entidades.value.length === 0)

function accionesDe(entidad: EntidadPanelItem) {
  return h('div', { class: 'flex justify-end' }, [
    puedeEditar.value
      ? h(
          RouterLink,
          {
            to: { name: 'panel.entidades.editar', params: { id: String(entidad.id) } },
            class: 'inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-gov-blue ring-1 ring-slate-200 hover:bg-gov-blue-light focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue',
          },
          () => 'Editar',
        )
      : null,
    entidad.entidad_padre_id !== null && puedeEditar.value
      ? h(
          'button',
          {
            type: 'button',
            class: 'ml-2 inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-slate-200 hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500',
            onClick: () => { porRetirar.value = entidad },
          },
          () => 'Retirar',
        )
      : null,
    !puedeEditar.value ? h('span', { class: 'text-xs text-slate-500' }, 'Solo lectura') : null,
  ])
}

const columnas: ColumnDef<DataTableFeatures, EntidadPanelItem, unknown>[] = [
  {
    id: 'nombre',
    accessorFn: (e) => e.nombre,
    header: 'Entidad',
    enableSorting: true,
    cell: ({ row }) => h('div', { class: 'flex flex-col items-start gap-1' }, [
      h('span', { class: 'font-medium text-slate-900' }, row.original.nombre),
      h(BaseBadge, { variant: row.original.entidad_padre_id === null ? 'gov' : 'info', dot: true }, () => (row.original.entidad_padre_id === null ? 'Raíz' : 'Ente adscrito')),
    ]),
  },
  {
    id: 'sigla',
    accessorFn: (e) => `${e.sigla ?? ''} ${e.nit ?? ''}`,
    header: 'Sigla / NIT',
    enableSorting: false,
    cell: ({ row }) => h('div', { class: 'text-slate-600' }, [
      h('p', {}, row.original.sigla ?? '—'),
      h('p', { class: 'text-xs text-slate-500' }, row.original.nit ?? 'Sin NIT'),
    ]),
  },
  {
    id: 'padre',
    accessorFn: (e) => (e.entidad_padre_id === null ? '— (raíz)' : nombrePorId.value.get(e.entidad_padre_id) ?? `#${e.entidad_padre_id}`),
    header: 'Entidad padre',
    enableSorting: false,
    cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue() ?? '')),
  },
  {
    id: 'acciones',
    header: 'Acciones',
    enableSorting: false,
    cell: ({ row }) => accionesDe(row.original),
  },
]

const porRetirar = ref<EntidadPanelItem | null>(null)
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
    await apiEntidades.retirar(porRetirar.value.id, motivo.value || null)
    porRetirar.value = null
    aviso.value = 'Ente adscrito retirado.'
    await cargar()
  } catch (e) {
    errorRetirar.value = e instanceof Error ? e.message : 'No se pudo retirar el ente.'
  } finally {
    retirando.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <h1 class="text-xl font-semibold text-slate-900">Entidades y entes adscritos</h1>
        <p class="mt-1 max-w-2xl text-sm text-slate-600">
          La raíz es la Alcaldía y no se crea desde aquí. Los entes descentralizados cuelgan de ella y publican su
          misión, su visión y su información de contacto.
        </p>
      </div>
      <RouterLink
        v-if="puedeCrear"
        :to="{ name: 'panel.entidades.nueva' }"
        class="inline-flex h-10 items-center gap-2 rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue focus-visible:ring-offset-2"
      >
        Nuevo ente adscrito
      </RouterLink>
    </header>

    <p v-if="aviso" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
      <span>{{ aviso }}</span>
      <button type="button" class="font-medium underline" @click="aviso = null">Cerrar aviso</button>
    </p>

    <div v-if="!cargando && !errorCarga && entidades.length > 0" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
      <label for="entes-buscar" class="text-sm font-medium text-slate-700">Buscar entidad</label>
      <input
        id="entes-buscar"
        v-model="busqueda"
        type="search"
        autocomplete="off"
        placeholder="Nombre, sigla o NIT"
        class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder-slate-500 focus:border-gov-blue focus:outline-none focus:ring-2 focus:ring-gov-blue/30 sm:max-w-md"
      >
    </div>

    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>

    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudieron cargar las entidades</p>
      <p class="mt-1 text-sm text-red-700">{{ errorCarga }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>

    <div v-else-if="vacio" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="No hay entidades" subtitle="La raíz se siembra con la instalación; si falta, revise la siembra." />
    </div>

    <DataTable
      v-else
      :data="entidades"
      :columns="columnas"
      :global-filter="busqueda"
      :page-size="10"
      :clicable="false"
      caption="Entidades de la sede"
      empty="Ninguna entidad coincide con la búsqueda"
    />

    <ConfirmModal
      v-model="dialogoAbierto"
      title="¿Retirar este ente adscrito?"
      confirmar="Sí, retirar"
      :cargando="retirando"
      :error="errorRetirar"
      @confirmar="confirmarRetiro"
    >
      <p>Dejará de publicarse en el sitio, pero no se borra.</p>
      <FormField v-model="motivo" type="textarea" :rows="2" label="Motivo del retiro (opcional)" />
    </ConfirmModal>
  </div>
</template>
