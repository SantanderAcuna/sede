<script setup lang="ts">
import { etiquetaDeDependencia } from '../catalogos-logica'
/** Servidores públicos: lista del panel (F3). */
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
import * as apiServidores from '@/api/servidores'
import * as apiReferencias from '@/api/referencias'
import type { ServidorPanelItem } from '@/api/servidores'
import type { Referencias } from '@/api/referencias'
import { tomarAviso } from '../avisos'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('servidores')
const filas = ref<ServidorPanelItem[]>([])
const referencias = ref<Referencias | null>(null)
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())
const busqueda = ref('')
const porRetirar = ref<ServidorPanelItem | null>(null)
const motivo = ref('')
const retirando = ref(false)
const errorRetirar = ref<string | null>(null)
const dialogoAbierto = computed({ get: () => porRetirar.value !== null, set: (v) => { if (!v) { porRetirar.value = null; motivo.value = '' } } })

function nombreDependencia(id: number | undefined): string {
  const todas = referencias.value?.dependencias ?? []
  const dependencia = todas.find((d) => d.id === id)
  return dependencia ? etiquetaDeDependencia(dependencia, todas) : '—'
}

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    const [lista, refs] = await Promise.all([apiServidores.listar(), apiReferencias.obtener()])
    filas.value = lista.data
    referencias.value = refs
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el directorio.'
  } finally { cargando.value = false }
}
onMounted(cargar)

const visibles = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return filas.value.filter((f) => q === '' || `${f.nombres_apellidos} ${f.numero_documento ?? ''} ${f.vinculacion?.cargo ?? ''}`.toLowerCase().includes(q))
})
const vacio = computed(() => !cargando.value && !errorCarga.value && filas.value.length === 0)

const columnas: ColumnDef<DataTableFeatures, ServidorPanelItem, unknown>[] = [
  { id: 'nombre', accessorFn: (f) => f.nombres_apellidos, header: 'Servidor', enableSorting: true,
    cell: ({ row }) => h('div', { class: 'flex flex-col' }, [h('span', { class: 'font-medium text-slate-900' }, row.original.nombres_apellidos), h('span', { class: 'font-mono text-xs text-slate-500' }, row.original.numero_documento ?? '—')]) },
  { id: 'cargo', accessorFn: (f) => f.vinculacion?.cargo ?? '', header: 'Cargo', enableSorting: false, cell: ({ getValue }) => h('span', { class: 'text-slate-700' }, String(getValue() || '—')) },
  { id: 'dependencia', accessorFn: (f) => nombreDependencia(f.vinculacion?.dependencia_id), header: 'Dependencia', enableSorting: false, cell: ({ getValue }) => h('span', { class: 'text-slate-700' }, String(getValue())) },
  { id: 'estado', accessorFn: (f) => (f.retirado_en ? 'retirado' : f.fecha_publicacion ? 'publicado' : 'borrador'), header: 'Estado', enableSorting: false,
    cell: ({ getValue }) => h(BaseBadge, { variant: getValue() === 'publicado' ? 'success' : getValue() === 'retirado' ? 'danger' : 'warning', dot: true }, () => String(getValue())) },
  { id: 'acciones', header: 'Acciones', enableSorting: false, cell: ({ row }) => h('div', { class: 'flex justify-end gap-2' }, [
    puedeEditar.value ? h(RouterLink, { to: { name: 'panel.servidores.editar', params: { uuid: row.original.uuid } }, class: 'text-sm font-medium text-gov-blue hover:underline' }, () => 'Editar') : null,
    puedeEliminar.value ? h('button', { type: 'button', class: 'text-sm font-medium text-red-700 hover:underline', onClick: () => { porRetirar.value = row.original } }, () => 'Retirar') : null,
  ]) },
]

async function confirmarRetiro(): Promise<void> {
  if (porRetirar.value === null) return
  retirando.value = true
  try {
    await apiServidores.retirar(porRetirar.value.uuid, motivo.value || null)
    porRetirar.value = null
    aviso.value = 'Servidor retirado.'
    await cargar()
  } catch (e) { errorRetirar.value = e instanceof Error ? e.message : 'No se pudo retirar.' } finally { retirando.value = false }
}
</script>

<template>
  <div class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-slate-900">Servidores públicos</h1>
        <p class="mt-1 text-sm text-slate-600">Directorio 1.5: personas, vinculaciones y escalas. El documento solo se ve en el panel.</p>
      </div>
      <RouterLink v-if="puedeCrear" :to="{ name: 'panel.servidores.nuevo' }" class="inline-flex h-10 items-center rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark">Nuevo servidor</RouterLink>
    </header>
    <p v-if="aviso" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
    <div v-if="!cargando && !errorCarga && filas.length" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
      <label for="servidor-buscar" class="text-sm font-medium text-slate-700">Buscar</label>
      <input id="servidor-buscar" v-model="busqueda" type="search" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none" placeholder="Nombre, documento o cargo">
    </div>
    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>
    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert"><p class="font-medium text-red-800">No se pudo cargar</p><p class="text-sm text-red-700">{{ errorCarga }}</p><BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton></div>
    <div v-else-if="vacio" class="rounded-xl bg-white ring-1 ring-slate-200"><EmptyState title="Aún no hay servidores" subtitle="Cree el primero para alimentar el directorio público." /></div>
    <DataTable v-else :data="visibles" :columns="columnas" :global-filter="busqueda" :page-size="10" :clicable="false" caption="Servidores públicos" empty="Ningún servidor coincide" />
    <ConfirmModal v-model="dialogoAbierto" title="¿Retirar este servidor?" confirmar="Sí, retirar" :cargando="retirando" :error="errorRetirar" @confirmar="confirmarRetiro">
      <p>Dejará de publicarse en el directorio.</p><FormField v-model="motivo" type="textarea" :rows="2" label="Motivo (opcional)" />
    </ConfirmModal>
  </div>
</template>
