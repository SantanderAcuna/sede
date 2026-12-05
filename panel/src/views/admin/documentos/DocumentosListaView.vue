<script setup lang="ts">
/** Documentos de transparencia (Ley 1712): lista del panel con filtro por subsección. */
import { h, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import type { ColumnDef } from '@tanstack/vue-table'
import BaseButton from '@/components/base/BaseButton.vue'
import DataTable from '@/components/base/DataTable.vue'
import type { DataTableFeatures } from '@/components/base/dataTableFeatures'
import SelectField from '@/components/base/SelectField.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { SUBSECCIONES } from '@/config/subsecciones'
import * as apiDocumentos from '@/api/documentos'
import type { DocumentoPanelItem } from '@/api/documentos'
import { tomarAviso } from '../avisos'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('documentos')
const filas = ref<DocumentoPanelItem[]>([])
const subseccion = ref('')
const cargando = ref(true)
const error = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    const parametros = subseccion.value === '' ? {} : { subseccion: Number(subseccion.value) }
    filas.value = (await apiDocumentos.listar(parametros)).data
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo cargar.'
  } finally {
    cargando.value = false
  }
}

async function retirar(documento: DocumentoPanelItem): Promise<void> {
  const motivo = window.prompt(`Motivo del retiro de «${documento.titulo}»:`)
  if (motivo === null || motivo.trim() === '') return
  try {
    await apiDocumentos.retirar(documento.uuid, motivo.trim())
    aviso.value = 'Documento retirado.'
    await cargar()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo retirar.'
  }
}

onMounted(cargar)
watch(subseccion, cargar)

const ETIQUETA_DE_ESTADO: Record<apiDocumentos.EstadoDocumento, string> = {
  borrador: 'Borrador',
  publicado: 'Publicado',
  retirado: 'Retirado',
}

const columnas: ColumnDef<DataTableFeatures, DocumentoPanelItem, unknown>[] = [
  { id: 'titulo', accessorFn: (f) => f.titulo, header: 'Título', enableSorting: true },
  { id: 'subseccion', accessorFn: (f) => f.subseccion_nombre, header: 'Subsección', enableSorting: true },
  { id: 'tipo', accessorFn: (f) => f.tipo?.nombre ?? '—', header: 'Tipo', enableSorting: false },
  { id: 'fecha', accessorFn: (f) => f.fecha_documento ?? '—', header: 'Fecha del documento', enableSorting: true },
  { id: 'estado', accessorFn: (f) => ETIQUETA_DE_ESTADO[f.estado], header: 'Estado', enableSorting: false },
  {
    id: 'acciones',
    header: 'Acciones',
    enableSorting: false,
    cell: ({ row }) =>
      h('div', { class: 'flex justify-end gap-2' }, [
        puedeEditar.value
          ? h(
              RouterLink,
              { to: { name: 'panel.documentos.editar', params: { uuid: row.original.uuid } }, class: 'text-sm font-medium text-gov-blue hover:underline' },
              () => 'Editar',
            )
          : null,
        puedeEliminar.value && row.original.estado !== 'retirado'
          ? h(
              'button',
              { type: 'button', class: 'text-sm font-medium text-red-700 hover:underline', onClick: () => retirar(row.original) },
              'Retirar',
            )
          : null,
      ]),
  },
]
</script>

<template>
  <div class="space-y-5">
    <header class="flex items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-slate-900">Documentos de transparencia</h1>
        <p class="mt-1 text-sm text-slate-600">Documentos que el sitio publica en las diez subsecciones de la Ley 1712.</p>
      </div>
      <RouterLink
        v-if="puedeCrear"
        :to="{ name: 'panel.documentos.nuevo' }"
        class="inline-flex h-10 items-center rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark"
      >
        Nuevo documento
      </RouterLink>
    </header>
    <p v-if="aviso" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
    <div class="max-w-sm">
      <SelectField
        v-model="subseccion"
        label="Subsección"
        vacio="Todas las subsecciones"
        :opciones="SUBSECCIONES.map((s) => ({ valor: String(s.numero), etiqueta: s.nombre }))"
      />
    </div>
    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>
    <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      {{ error }}
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="!filas.length" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="Aún no hay documentos" subtitle="Cree el primero para publicarlo en el sitio." />
    </div>
    <DataTable v-else :data="filas" :columns="columnas" :page-size="10" :clicable="false" caption="Documentos de transparencia" />
  </div>
</template>
