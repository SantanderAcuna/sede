<script setup lang="ts">
/**
 * Lista de un catálogo de la Fase 1 (dependencias, contactos o sedes).
 *
 * Sigue la misma experiencia que el resto del panel: encabezado con la acción
 * principal, búsqueda, estados vacíos honestos y confirmación antes de retirar.
 * Crear y editar son vistas propias, no un formulario pegado bajo la tabla.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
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

const CONFIG: Record<RecursoCatalogo, {
  titulo: string
  descripcion: string
  modulo: string
  singular: string
  rutaNuevo: string
  rutaEditar: string
}> = {
  dependencias: {
    titulo: 'Dependencias',
    descripcion: 'La estructura orgánica de la entidad. Cada dependencia puede colgar de otra y publica sus funciones, su responsable y sus canales de contacto.',
    modulo: 'dependencias',
    singular: 'dependencia',
    rutaNuevo: 'panel.catalogos.dependencias.nueva',
    rutaEditar: 'panel.catalogos.dependencias.editar',
  },
  contactos: {
    titulo: 'Contactos de la entidad',
    descripcion: 'Los canales por los que la ciudadanía se comunica con la entidad o con una de sus sedes: teléfonos, correos y líneas de atención.',
    modulo: 'contactos',
    singular: 'contacto',
    rutaNuevo: 'panel.catalogos.contactos.nuevo',
    rutaEditar: 'panel.catalogos.contactos.editar',
  },
  sedes: {
    titulo: 'Sedes físicas',
    descripcion: 'Dónde se atiende presencialmente: dirección, territorio, horarios y los contactos de cada sede. La sede principal aparece primero en el sitio.',
    modulo: 'sedes',
    singular: 'sede',
    rutaNuevo: 'panel.catalogos.sedes.nueva',
    rutaEditar: 'panel.catalogos.sedes.editar',
  },
}

const config = computed(() => CONFIG[props.recurso])
const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo(config.value.modulo)

const filas = ref<Array<Record<string, unknown>>>([])
const referencias = ref<Referencias | null>(null)
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const aviso = ref<string | null>(tomarAviso())
const busqueda = ref('')

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    if (props.recurso === 'dependencias') filas.value = (await apiDependencias.listar(100)).data as unknown as Array<Record<string, unknown>>
    else if (props.recurso === 'contactos') filas.value = (await apiContactos.listar(100)).data as unknown as Array<Record<string, unknown>>
    else filas.value = (await apiSedes.listar(100)).data as unknown as Array<Record<string, unknown>>
    referencias.value = await apiReferencias.obtener()
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el catálogo.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

const nombreEntidad = computed(() => new Map((referencias.value?.entidades ?? []).map((e) => [e.id, e.nombre])))
const nombreDependencia = computed(() => new Map((referencias.value?.dependencias ?? []).map((d) => [d.id, d.nombre])))
const nombreSede = computed(() => new Map((referencias.value?.sedes ?? []).map((s) => [s.id, s.nombre ?? `Sede ${s.id}`])))

function coincide(fila: Record<string, unknown>): boolean {
  const q = busqueda.value.trim().toLowerCase()
  if (q === '') return true
  const textos = [fila.nombre, fila.valor, fila.direccion, fila.codigo].filter(Boolean).join(' ').toLowerCase()
  return textos.includes(q)
}

const filtradas = computed(() => filas.value.filter(coincide))
const vacio = computed(() => !cargando.value && !errorCarga.value && filas.value.length === 0)
const sinCoincidencias = computed(() => !cargando.value && !errorCarga.value && filas.value.length > 0 && filtradas.value.length === 0)

function horario(sede: Record<string, unknown>): string {
  const franjas = (sede.horarios as Array<{ dia_semana: number; hora_inicio: string; hora_fin: string }> | undefined) ?? []
  return franjas.map((h) => `${DIAS.find((d) => d.id === h.dia_semana)?.nombre ?? h.dia_semana} ${String(h.hora_inicio).slice(0, 5)}-${String(h.hora_fin).slice(0, 5)}`).join(' · ')
}

// Retiro con confirmación y motivo.
const porRetirar = ref<Record<string, unknown> | null>(null)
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
        Nuevo {{ config.singular }}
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

    <div v-else-if="sinCoincidencias" class="rounded-xl bg-white p-8 text-center ring-1 ring-slate-200">
      <p class="font-medium text-slate-900">Ningún registro coincide con la búsqueda</p>
      <p class="mt-1 text-sm text-slate-600">Pruebe con otras palabras.</p>
    </div>

    <div v-else class="overflow-x-auto rounded-xl bg-white ring-1 ring-slate-200">
      <table class="min-w-full divide-y divide-slate-200 text-sm">
        <caption class="sr-only">{{ config.titulo }}</caption>
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
          <tr v-if="recurso === 'dependencias'">
            <th scope="col" class="px-4 py-3">Nombre</th>
            <th scope="col" class="hidden px-4 py-3 md:table-cell">Dependencia padre</th>
            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Entidad</th>
            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Nivel</th>
            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Responsable</th>
            <th scope="col" class="px-4 py-3 text-right">Acciones</th>
          </tr>
          <tr v-else-if="recurso === 'contactos'">
            <th scope="col" class="px-4 py-3">Valor</th>
            <th scope="col" class="px-4 py-3">Tipo</th>
            <th scope="col" class="hidden px-4 py-3 md:table-cell">Canal</th>
            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Sede / dependencia</th>
            <th scope="col" class="px-4 py-3 text-right">Acciones</th>
          </tr>
          <tr v-else>
            <th scope="col" class="px-4 py-3">Sede</th>
            <th scope="col" class="px-4 py-3">Dirección</th>
            <th scope="col" class="hidden px-4 py-3 lg:table-cell">Territorio</th>
            <th scope="col" class="hidden px-4 py-3 md:table-cell">Horario</th>
            <th scope="col" class="px-4 py-3 text-right">Acciones</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="fila in filtradas" :key="String(fila.id)" class="hover:bg-slate-50/70">
            <template v-if="recurso === 'dependencias'">
              <td class="px-4 py-3">
                <p class="font-medium text-slate-900">{{ fila.nombre }}</p>
                <p v-if="fila.correo" class="text-xs text-slate-500">{{ fila.correo }}<span v-if="fila.extension"> · ext. {{ fila.extension }}</span></p>
              </td>
              <td class="hidden px-4 py-3 text-slate-600 md:table-cell">{{ fila.padre_id ? nombreDependencia.get(Number(fila.padre_id)) ?? `#${fila.padre_id}` : 'Primer nivel' }}</td>
              <td class="hidden px-4 py-3 text-slate-600 lg:table-cell">{{ fila.entidad_id ? nombreEntidad.get(Number(fila.entidad_id)) ?? `#${fila.entidad_id}` : '—' }}</td>
              <td class="hidden px-4 py-3 text-slate-600 sm:table-cell"><BaseBadge variant="gov">Nivel {{ fila.nivel_jerarquia }}</BaseBadge></td>
              <td class="hidden px-4 py-3 text-slate-600 lg:table-cell">{{ fila.responsable_nombre ?? '—' }}</td>
            </template>
            <template v-else-if="recurso === 'contactos'">
              <td class="px-4 py-3 font-medium text-slate-900">{{ fila.valor }}</td>
              <td class="px-4 py-3 text-slate-600">{{ (fila.tipo as { nombre?: string | null } | null)?.nombre ?? '—' }}</td>
              <td class="hidden px-4 py-3 text-slate-600 md:table-cell">{{ fila.canal ?? '—' }}</td>
              <td class="hidden px-4 py-3 text-slate-600 lg:table-cell">
                <span v-if="fila.sede_id">{{ nombreSede.get(Number(fila.sede_id)) }}</span>
                <span v-else-if="fila.dependencia_id">{{ nombreDependencia.get(Number(fila.dependencia_id)) }}</span>
                <span v-else>Entidad</span>
              </td>
            </template>
            <template v-else>
              <td class="px-4 py-3">
                <p class="font-medium text-slate-900">{{ fila.nombre ?? 'Sede' }}</p>
                <BaseBadge v-if="fila.es_principal" variant="success" dot class="mt-1">Principal</BaseBadge>
              </td>
              <td class="px-4 py-3 text-slate-600">{{ fila.direccion }}</td>
              <td class="hidden px-4 py-3 text-slate-600 lg:table-cell">{{ [fila.municipio, fila.departamento].filter(Boolean).join(', ') || '—' }}</td>
              <td class="hidden px-4 py-3 text-slate-600 md:table-cell">{{ horario(fila) || '—' }}</td>
            </template>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              <RouterLink
                v-if="puedeEditar"
                :to="{ name: config.rutaEditar, params: { id: String(fila.id) } }"
                class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-gov-blue ring-1 ring-slate-200 hover:bg-gov-blue-light"
              >Editar</RouterLink>
              <button
                v-if="puedeEliminar"
                type="button"
                class="ml-2 inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-slate-200 hover:bg-red-50"
                @click="porRetirar = fila"
              >Retirar</button>
              <span v-if="!puedeEditar && !puedeEliminar" class="text-xs text-slate-500">Solo lectura</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <ConfirmModal
      v-model="dialogoAbierto"
      :title="`¿Retirar este ${config.singular}?`"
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
