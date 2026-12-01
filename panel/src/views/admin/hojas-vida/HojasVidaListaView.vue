<script setup lang="ts">
/** Hojas de vida de aspirantes: lista del panel (1.14). */
import { h, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { ColumnDef } from '@tanstack/vue-table'
import BaseButton from '@/components/base/BaseButton.vue'
import DataTable from '@/components/base/DataTable.vue'
import type { DataTableFeatures } from '@/components/base/dataTableFeatures'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiHojas from '@/api/hojas'
import type { HojaVidaPanelItem } from '@/api/hojas'
import { tomarAviso } from '../avisos'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('hojasvida')
const filas = ref<HojaVidaPanelItem[]>([])
const cargando = ref(true); const error = ref<string | null>(null); const aviso = ref<string | null>(tomarAviso())
async function cargar(): Promise<void> {
  cargando.value = true; error.value = null
  try { filas.value = (await apiHojas.listar()).data } catch (e) { error.value = e instanceof Error ? e.message : 'No se pudo cargar.' } finally { cargando.value = false }
}
onMounted(cargar)
const columnas: ColumnDef<DataTableFeatures, HojaVidaPanelItem, unknown>[] = [
  { id: 'aspirante', accessorFn: (f) => f.persona?.nombres_apellidos ?? '—', header: 'Aspirante', enableSorting: true },
  { id: 'cargo', accessorFn: (f) => f.cargo_aspirado, header: 'Cargo', enableSorting: false },
  { id: 'proceso', accessorFn: (f) => f.proceso ?? '—', header: 'Proceso', enableSorting: false },
  { id: 'estado', accessorFn: (f) => (f.fecha_retiro ? 'retirada' : f.fecha_publicacion ? 'publicada' : 'borrador'), header: 'Estado', enableSorting: false },
  { id: 'acciones', header: 'Acciones', enableSorting: false, cell: ({ row }) => h('div', { class: 'flex justify-end gap-2' }, [
    puedeEditar.value ? h(RouterLink, { to: { name: 'panel.hojas-vida.editar', params: { uuid: row.original.uuid } }, class: 'text-sm font-medium text-gov-blue hover:underline' }, () => 'Editar') : null,
    puedeEliminar.value ? h('button', { type: 'button', class: 'text-sm font-medium text-red-700 hover:underline', onClick: async () => { await apiHojas.retirar(row.original.uuid); aviso.value = 'Hoja de vida retirada.'; await cargar() } }, () => 'Retirar') : null,
  ]) },
]
</script>
<template>
  <div class="space-y-5">
    <header class="flex items-start justify-between gap-3"><div><h1 class="text-xl font-semibold text-slate-900">Hojas de vida de aspirantes</h1><p class="mt-1 text-sm text-slate-600">Publicación 1.14 con correo para comentarios.</p></div><RouterLink v-if="puedeCrear" :to="{ name: 'panel.hojas-vida.nueva' }" class="inline-flex h-10 items-center rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark">Nueva hoja de vida</RouterLink></header>
    <p v-if="aviso" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>
    <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">{{ error }}<BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton></div>
    <div v-else-if="!filas.length" class="rounded-xl bg-white ring-1 ring-slate-200"><EmptyState title="Aún no hay hojas de vida" subtitle="Cree la primera para publicarla." /></div>
    <DataTable v-else :data="filas" :columns="columnas" :page-size="10" :clicable="false" caption="Hojas de vida de aspirantes" />
  </div>
</template>
