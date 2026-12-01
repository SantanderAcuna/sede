<script setup lang="ts">
/** Escalas salariales: lista (F3). */
import { computed, h, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { ColumnDef } from '@tanstack/vue-table'
import BaseButton from '@/components/base/BaseButton.vue'
import DataTable from '@/components/base/DataTable.vue'
import type { DataTableFeatures } from '@/components/base/dataTableFeatures'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiEscalas from '@/api/escalas'
import type { EscalaSalarialItem } from '@/api/escalas'
import { tomarAviso } from '../avisos'

const { puedeCrear, puedeEditar } = usePermisosDeModulo('escalas')
const filas = ref<EscalaSalarialItem[]>([])
const cargando = ref(true); const error = ref<string | null>(null); const aviso = ref<string | null>(tomarAviso())
const visibles = computed(() => filas.value)
async function cargar(): Promise<void> {
  cargando.value = true
  try { filas.value = (await apiEscalas.listar()).data } catch (e) { error.value = e instanceof Error ? e.message : 'No se pudo cargar.' } finally { cargando.value = false }
}
onMounted(cargar)
const columnas: ColumnDef<DataTableFeatures, EscalaSalarialItem, unknown>[] = [
  { id: 'codigo', accessorFn: (f) => f.codigo, header: 'Código', enableSorting: true },
  { id: 'categoria', accessorFn: (f) => f.categoria ?? '', header: 'Categoría', enableSorting: false },
  { id: 'grado', accessorFn: (f) => f.grado ?? '', header: 'Grado', enableSorting: false },
  { id: 'valor', accessorFn: (f) => f.valor ?? '', header: 'Valor', enableSorting: false },
  { id: 'acciones', header: 'Acciones', enableSorting: false, cell: ({ row }) => puedeEditar.value ? h(RouterLink, { to: { name: 'panel.escalas.editar', params: { id: String(row.original.id) } }, class: 'text-sm font-medium text-gov-blue hover:underline' }, () => 'Editar') : h('span', { class: 'text-xs text-slate-500' }, 'Solo lectura') },
]
</script>
<template>
  <div class="space-y-5">
    <header class="flex items-start justify-between gap-3"><div><h1 class="text-xl font-semibold text-slate-900">Escalas salariales</h1><p class="mt-1 text-sm text-slate-600">Catálogo para la ficha 1.5.</p></div><RouterLink v-if="puedeCrear" :to="{ name: 'panel.escalas.nuevo' }" class="inline-flex h-10 items-center rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark">Nueva escala</RouterLink></header>
    <p v-if="aviso" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>
    <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">{{ error }}<BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton></div>
    <div v-else-if="!filas.length" class="rounded-xl bg-white ring-1 ring-slate-200"><EmptyState title="Aún no hay escalas" subtitle="Cree la primera para asignarla a una vinculación." /></div>
    <DataTable v-else :data="visibles" :columns="columnas" :page-size="10" :clicable="false" caption="Escalas salariales" />
  </div>
</template>
