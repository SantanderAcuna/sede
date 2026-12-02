<script setup lang="ts">
import { etiquetaDeDependencia } from '../catalogos-logica'
/**
 * Lista de un catálogo de la Fase 1 (dependencias, contactos o sedes).
 *
 * Misma experiencia y mismos componentes base que `/admin/tramites`:
 * `DataTable` para la tabla (búsqueda, orden y paginación), `BaseButton` para
 * las acciones, `BaseBadge` para los estados, `ConfirmModal` para el retiro y
 * `EmptyState` cuando no hay registros. Crear y editar son vistas propias.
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
import * as apiContactos from '@/api/contactos'
import * as apiDependencias from '@/api/dependencias'
import * as apiSedes from '@/api/sedes'
import * as apiReferencias from '@/api/referencias'
import type { Referencias } from '@/api/referencias'
import { DIAS, type RecursoCatalogo } from '../catalogos-logica'
import { tomarAviso } from '../avisos'

const props = defineProps<{ recurso: RecursoCatalogo }>()

type Fila = Record<string, unknown>

const CONFIG: Record<RecursoCatalogo, { titulo: string; descripcion: string; modulo: string; singular: string; articulo: string; demostrativo: string; rutaNuevo: string; rutaEditar: string }> = {
  dependencias: {
    titulo: 'Dependencias',
    descripcion: 'La estructura orgánica de la entidad. Cada dependencia puede colgar de otra y publica sus funciones, su responsable y sus canales de contacto.',
    modulo: 'dependencias',
    singular: 'dependencia',
    articulo: 'Nueva',
    demostrativo: 'esta',
    rutaNuevo: 'panel.catalogos.dependencias.nueva',
    rutaEditar: 'panel.catalogos.dependencias.editar',
  },
  contactos: {
    titulo: 'Contactos de la entidad',
    descripcion: 'Los canales por los que la ciudadanía se comunica con la entidad o con una de sus sedes: teléfonos, correos y líneas de atención.',
    modulo: 'contactos',
    singular: 'contacto',
    articulo: 'Nuevo',
    demostrativo: 'este',
    rutaNuevo: 'panel.catalogos.contactos.nuevo',
    rutaEditar: 'panel.catalogos.contactos.editar',
  },
  sedes: {
    titulo: 'Sedes físicas',
    descripcion: 'Dónde se atiende presencialmente: dirección, territorio, horarios y los contactos de cada sede. La sede principal aparece primero en el sitio.',
    modulo: 'sedes',
    singular: 'sede',
    articulo: 'Nueva',
    demostrativo: 'esta',
    rutaNuevo: 'panel.catalogos.sedes.nueva',
    rutaEditar: 'panel.catalogos.sedes.editar',
  },
}

const config = computed(() => CONFIG[props.recurso])
const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo(config.value.modulo)

const filas = ref<Fila[]>([])
const referencias = ref<Referencias | null>(null)
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())
const busqueda = ref('')

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    if (props.recurso === 'dependencias') filas.value = (await apiDependencias.listar(100)).data as unknown as Fila[]
    else if (props.recurso === 'contactos') filas.value = (await apiContactos.listar(100)).data as unknown as Fila[]
    else filas.value = (await apiSedes.listar(100)).data as unknown as Fila[]
    referencias.value = await apiReferencias.obtener()
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el catálogo.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

const nombreEntidad = computed(() => new Map((referencias.value?.entidades ?? []).map((e) => [e.id, e.nombre])))
const nombreDependencia = computed(() => {
  const todas = referencias.value?.dependencias ?? []
  return new Map(todas.map((d) => [d.id, etiquetaDeDependencia(d, todas)]))
})
const nombreSede = computed(() => new Map((referencias.value?.sedes ?? []).map((s) => [s.id, s.nombre ?? `Sede ${s.id}`])))

const vacio = computed(() => !cargando.value && !errorCarga.value && filas.value.length === 0)

function horario(fila: Fila): string {
  const franjas = (fila.horarios as Array<{ dia_semana: number; hora_inicio: string; hora_fin: string }> | undefined) ?? []
  return franjas
    .map((h) => `${DIAS.find((d) => d.id === h.dia_semana)?.nombre ?? h.dia_semana} ${String(h.hora_inicio).slice(0, 5)}-${String(h.hora_fin).slice(0, 5)}`)
    .join(' · ')
}

function enlaceAccion(texto: string, nombreRuta: string, id: number) {
  return h(
    RouterLink,
    {
      to: { name: nombreRuta, params: { id: String(id) } },
      class: 'inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-gov-blue ring-1 ring-slate-200 hover:bg-gov-blue-light focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue',
    },
    () => texto,
  )
}

function botonRetirar(fila: Fila) {
  return h(
    'button',
    {
      type: 'button',
      class: 'ml-2 inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-slate-200 hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500',
      onClick: () => { porRetirar.value = fila },
    },
    () => 'Retirar',
  )
}

function accionesDe(fila: Fila) {
  return h('div', { class: 'flex justify-end' }, [
    puedeEditar.value ? enlaceAccion('Editar', config.value.rutaEditar, Number(fila.id)) : null,
    puedeEliminar.value ? botonRetirar(fila) : null,
    !puedeEditar.value && !puedeEliminar.value ? h('span', { class: 'text-xs text-slate-500' }, 'Solo lectura') : null,
  ])
}

const columnas = computed<ColumnDef<DataTableFeatures, Fila, unknown>[]>(() => {
  const accion = { id: 'acciones', header: 'Acciones', enableSorting: false, cell: ({ row }: { row: { original: Fila } }) => accionesDe(row.original) }

  if (props.recurso === 'dependencias') {
    return [
      {
        id: 'nombre', accessorFn: (f) => String(f.nombre ?? ''), header: 'Nombre', enableSorting: true,
        cell: ({ row }) => h('div', { class: 'flex flex-col items-start gap-1' }, [
          h('span', { class: 'font-medium text-slate-900' }, String(row.original.nombre ?? '')),
          row.original.correo ? h('span', { class: 'text-xs text-slate-500' }, `${row.original.correo}${row.original.extension ? ` · ext. ${row.original.extension}` : ''}`) : null,
        ]),
      },
      {
        id: 'padre', accessorFn: (f) => (f.padre_id ? nombreDependencia.value.get(Number(f.padre_id)) ?? `#${f.padre_id}` : 'Primer nivel'), header: 'Dependencia padre', enableSorting: false,
        cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue() ?? '')),
      },
      {
        id: 'entidad', accessorFn: (f) => (f.entidad_id ? nombreEntidad.value.get(Number(f.entidad_id)) ?? '' : ''), header: 'Entidad', enableSorting: false,
        cell: ({ getValue }) => h('span', { class: 'hidden text-slate-600 md:inline' }, String(getValue() ?? '—')),
      },
      {
        id: 'nivel', accessorFn: (f) => Number(f.nivel_jerarquia ?? 0), header: 'Nivel', enableSorting: true,
        cell: ({ getValue }) => h(BaseBadge, { variant: 'gov' }, () => `Nivel ${getValue()}`),
      },
      {
        id: 'responsable', accessorFn: (f) => String(f.responsable_nombre ?? ''), header: 'Responsable', enableSorting: false,
        cell: ({ getValue }) => h('span', { class: 'hidden text-slate-600 lg:inline' }, String(getValue() || '—')),
      },
      accion,
    ]
  }

  if (props.recurso === 'contactos') {
    return [
      {
        id: 'valor', accessorFn: (f) => String(f.valor ?? ''), header: 'Valor', enableSorting: true,
        cell: ({ getValue }) => h('span', { class: 'font-medium text-slate-900' }, String(getValue() ?? '')),
      },
      {
        id: 'tipo', accessorFn: (f) => String((f.tipo as { nombre?: string | null } | null)?.nombre ?? ''), header: 'Tipo', enableSorting: true,
        cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue() || '—')),
      },
      {
        id: 'canal', accessorFn: (f) => String(f.canal ?? ''), header: 'Canal', enableSorting: false,
        cell: ({ getValue }) => h('span', { class: 'hidden text-slate-600 md:inline' }, String(getValue() || '—')),
      },
      {
        id: 'ubicacion', header: 'Sede / dependencia', enableSorting: false,
        cell: ({ row }) => h('span', { class: 'hidden text-slate-600 lg:inline' }, row.original.sede_id
          ? nombreSede.value.get(Number(row.original.sede_id)) ?? ''
          : row.original.dependencia_id
            ? nombreDependencia.value.get(Number(row.original.dependencia_id)) ?? ''
            : 'Entidad'),
      },
      accion,
    ]
  }

  return [
    {
      id: 'nombre', accessorFn: (f) => String(f.nombre ?? 'Sede'), header: 'Sede', enableSorting: true,
      cell: ({ row }) => h('div', { class: 'flex flex-col items-start gap-1' }, [
        h('span', { class: 'font-medium text-slate-900' }, String(row.original.nombre ?? 'Sede')),
        row.original.es_principal ? h(BaseBadge, { variant: 'success', dot: true }, () => 'Principal') : null,
      ]),
    },
    {
      id: 'direccion', accessorFn: (f) => String(f.direccion ?? ''), header: 'Dirección', enableSorting: true,
      cell: ({ getValue }) => h('span', { class: 'text-slate-600' }, String(getValue() ?? '')),
    },
    {
      id: 'territorio', accessorFn: (f) => [f.municipio, f.departamento].filter(Boolean).join(', '), header: 'Territorio', enableSorting: false,
      cell: ({ getValue }) => h('span', { class: 'hidden text-slate-600 lg:inline' }, String(getValue() || '—')),
    },
    {
      id: 'horario', accessorFn: (f) => horario(f), header: 'Horario', enableSorting: false,
      cell: ({ getValue }) => h('span', { class: 'hidden text-slate-600 md:inline' }, String(getValue() || '—')),
    },
    accion,
  ]
})

// Retiro con confirmación y motivo, como en trámites y noticias.
const porRetirar = ref<Fila | null>(null)
const motivo = ref('')
const retirando = ref(false)
const errorRetirar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRetirar.value !== null,
  set: (abierto) => { if (!abierto) { porRetirar.value = null; motivo.value = ''; errorRetirar.value = null } },
})

async function confirmarRetiro(): Promise<void> {
  if (porRetirar.value === null) return
  const id = Number(porRetirar.value.id)
  retirando.value = true
  errorRetirar.value = null
  try {
    if (props.recurso === 'dependencias') await apiDependencias.retirar(id, motivo.value || null)
    else if (props.recurso === 'contactos') await apiContactos.retirar(id, motivo.value || null)
    else await apiSedes.retirar(id, motivo.value || null)
    porRetirar.value = null
    aviso.value = 'Registro retirado. Deja de publicarse en el sitio.'
    await cargar()
  } catch (e) {
    errorRetirar.value = e instanceof Error ? e.message : 'No se pudo retirar el registro.'
  } finally {
    retirando.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <h1 class="text-xl font-semibold text-slate-900">{{ config.titulo }}</h1>
        <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ config.descripcion }}</p>
      </div>
      <RouterLink
        v-if="puedeCrear"
        :to="{ name: config.rutaNuevo }"
        class="inline-flex h-10 items-center gap-2 rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue focus-visible:ring-offset-2"
      >
        {{ config.articulo }} {{ config.singular }}
      </RouterLink>
    </header>

    <p v-if="aviso" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
      <span>{{ aviso }}</span>
      <button type="button" class="font-medium underline" @click="aviso = null">Cerrar aviso</button>
    </p>

    <div v-if="!cargando && !errorCarga && filas.length > 0" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
      <label for="catalogo-buscar" class="text-sm font-medium text-slate-700">Buscar</label>
      <input
        id="catalogo-buscar"
        v-model="busqueda"
        type="search"
        autocomplete="off"
        :placeholder="`Buscar ${config.singular} por nombre o código`"
        class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder-slate-500 focus:border-gov-blue focus:outline-none focus:ring-2 focus:ring-gov-blue/30 sm:max-w-md"
      >
    </div>

    <div v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</div>

    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar el catálogo</p>
      <p class="mt-1 text-sm text-red-700">{{ errorCarga }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>

    <div v-else-if="vacio" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState
        :title="`Aún no hay ${config.singular}s`"
        subtitle="Cuando cree el primero aparecerá aquí y se publicará en el sitio con el resto de la información de la entidad."
      >
        <template v-if="puedeCrear" #actions>
          <RouterLink :to="{ name: config.rutaNuevo }" class="inline-flex h-10 items-center rounded-lg bg-gov-blue px-4 text-sm font-medium text-white hover:bg-gov-blue-dark">
            Crear {{ config.singular }}
          </RouterLink>
        </template>
      </EmptyState>
    </div>

    <DataTable
      v-else
      :data="filas"
      :columns="columnas"
      :global-filter="busqueda"
      :page-size="10"
      :clicable="false"
      :caption="config.titulo"
      :empty="`Ningún ${config.singular} coincide con la búsqueda`"
      :loading="cargando"
    />

    <ConfirmModal
      v-model="dialogoAbierto"
      :title="`¿Retirar ${config.demostrativo} ${config.singular}?`"
      confirmar="Sí, retirar"
      :cargando="retirando"
      :error="errorRetirar"
      @confirmar="confirmarRetiro"
    >
      <p>Dejará de publicarse en el sitio, pero no se borra: puede consultarse en el panel y queda el motivo.</p>
      <FormField v-model="motivo" type="textarea" :rows="2" label="Motivo del retiro (opcional)" />
    </ConfirmModal>
  </div>
</template>
