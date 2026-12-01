<script setup lang="ts">
/**
 * Entidades de la sede: la raíz única y sus entes adscritos.
 *
 * La misma experiencia que el resto del panel: encabezado con la acción
 * principal, búsqueda, tabla legible y confirmación antes de retirar un ente.
 * Editar la raíz (misión, visión y datos institucionales) se hace aquí mismo.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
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
const filtradas = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return q === '' ? entidades.value : entidades.value.filter((e) => `${e.nombre} ${e.sigla ?? ''} ${e.nit ?? ''}`.toLowerCase().includes(q))
})
const vacio = computed(() => !cargando.value && !errorCarga.value && entidades.value.length === 0)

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

    <div v-else class="overflow-x-auto rounded-xl bg-white ring-1 ring-slate-200">
      <table class="min-w-full divide-y divide-slate-200 text-sm">
        <caption class="sr-only">Entidades de la sede</caption>
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
          <tr>
            <th scope="col" class="px-4 py-3">Entidad</th>
            <th scope="col" class="hidden px-4 py-3 sm:table-cell">Sigla / NIT</th>
            <th scope="col" class="hidden px-4 py-3 md:table-cell">Entidad padre</th>
            <th scope="col" class="px-4 py-3 text-right">Acciones</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="entidad in filtradas" :key="entidad.id" class="hover:bg-slate-50/70">
            <td class="px-4 py-3">
              <p class="font-medium text-slate-900">{{ entidad.nombre }}</p>
              <BaseBadge :variant="entidad.entidad_padre_id === null ? 'gov' : 'info'" dot class="mt-1">
                {{ entidad.entidad_padre_id === null ? 'Raíz' : 'Ente adscrito' }}
              </BaseBadge>
            </td>
            <td class="hidden px-4 py-3 text-slate-600 sm:table-cell">
              <p>{{ entidad.sigla ?? '—' }}</p>
              <p class="text-xs text-slate-500">{{ entidad.nit ?? 'Sin NIT' }}</p>
            </td>
            <td class="hidden px-4 py-3 text-slate-600 md:table-cell">
              {{ entidad.entidad_padre_id === null ? '— (raíz)' : nombrePorId.get(entidad.entidad_padre_id) ?? `#${entidad.entidad_padre_id}` }}
            </td>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              <RouterLink
                v-if="puedeEditar"
                :to="{ name: 'panel.entidades.editar', params: { id: String(entidad.id) } }"
                class="inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-gov-blue ring-1 ring-slate-200 hover:bg-gov-blue-light"
              >Editar</RouterLink>
              <button
                v-if="entidad.entidad_padre_id !== null && puedeEditar"
                type="button"
                class="ml-2 inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium text-red-700 ring-1 ring-slate-200 hover:bg-red-50"
                @click="porRetirar = entidad"
              >Retirar</button>
              <span v-if="!puedeEditar" class="text-xs text-slate-500">Solo lectura</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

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
