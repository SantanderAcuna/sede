<script setup lang="ts">
/**
 * Selector de un medio de la mediateca, reutilizable por los bloques (imagen, galería, video…) y otros módulos.
 *
 * Muestra el medio elegido y abre un diálogo para buscar y elegir otro. Se puede limitar a ciertos tipos. Sin el permiso
 * `archivos.ver` no se puede elegir y lo dice, en lugar de mostrar una lista vacía o un error. El diálogo no sube
 * archivos: eso se hace en la pantalla de la mediateca.
 */
import { computed, ref, watch } from 'vue'
import { listarMedios, obtenerMedio } from '@/api/medios'
import type { MedioAdmin } from '@/api/medios'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseModal from '@/components/base/BaseModal.vue'
import { useSesionStore } from '@/stores/sesion'
import { etiquetaDeTipoDeMedio, urlDeVistaPrevia } from '../medios-logica'

const props = withDefaults(
  defineProps<{
    sitioUuid: string
    /** El uuid del medio elegido, o cadena vacía si no hay ninguno. */
    modelValue: string
    label: string
    /** Si se indica, solo se ofrecen medios de estos tipos (el filtro del servidor admite uno solo). */
    tipos?: string[]
    error?: string
  }>(),
  { tipos: () => [], error: undefined },
)

const emit = defineEmits<{ 'update:modelValue': [uuid: string]; elegido: [medio: MedioAdmin | null] }>()

const sesion = useSesionStore()
const puedeVer = computed(() => sesion.tienePermiso('archivos.ver'))
const tipoUnico = computed(() => (props.tipos.length === 1 ? (props.tipos[0] ?? '') : ''))

const actual = ref<MedioAdmin | null>(null)
const errorDelActual = ref<string | null>(null)

async function cargarActual(): Promise<void> {
  errorDelActual.value = null
  if (props.modelValue === '' || !puedeVer.value) {
    actual.value = null
    return
  }
  if (actual.value?.uuid === props.modelValue) return
  try {
    actual.value = await obtenerMedio(props.modelValue)
  } catch (e) {
    actual.value = null
    errorDelActual.value = mensajeDeError(e, 'No se pudo leer el medio elegido.')
  }
}

watch(() => props.modelValue, cargarActual, { immediate: true })

// ── Diálogo ───────────────────────────────────────────────────────────────────
const abierto = ref(false)
const busqueda = ref('')
const pagina = ref(1)
const medios = ref<MedioAdmin[]>([])
const ultimaPagina = ref(1)
const cargando = ref(false)
const errorDelDialogo = ref<string | null>(null)

let ultimaPeticion = 0
async function cargar(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  errorDelDialogo.value = null
  try {
    const recibidos = await listarMedios(props.sitioUuid, { q: busqueda.value.trim(), tipo: tipoUnico.value, pagina: pagina.value, porPagina: 8 })
    if (peticion !== ultimaPeticion) return
    medios.value = props.tipos.length > 1 ? recibidos.data.filter((medio) => props.tipos.includes(medio.tipo.codigo)) : recibidos.data
    ultimaPagina.value = recibidos.meta.last_page
  } catch (e) {
    if (peticion === ultimaPeticion) errorDelDialogo.value = mensajeDeError(e, 'No se pudo cargar la mediateca.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

function abrir(): void {
  busqueda.value = ''
  pagina.value = 1
  abierto.value = true
  void cargar()
}

function buscar(): void {
  pagina.value = 1
  void cargar()
}

function irA(destino: number): void {
  pagina.value = destino
  void cargar()
}

function elegir(medio: MedioAdmin): void {
  actual.value = medio
  emit('update:modelValue', medio.uuid)
  emit('elegido', medio)
  abierto.value = false
}

function quitar(): void {
  actual.value = null
  emit('update:modelValue', '')
  emit('elegido', null)
}
</script>

<template>
  <div class="space-y-2">
    <p class="text-sm font-medium text-text">{{ label }}</p>

    <p v-if="!puedeVer" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
      No tiene permiso para ver la mediateca, así que no puede elegir un archivo. Pida el permiso «archivos.ver».
    </p>

    <template v-else>
      <div v-if="actual" class="flex items-center gap-3 rounded-lg bg-surface p-3 ring-1 ring-border">
        <img v-if="urlDeVistaPrevia(actual)" :src="urlDeVistaPrevia(actual) ?? undefined" :alt="actual.alt_defecto ?? ''" class="h-12 w-12 rounded object-contain ring-1 ring-border" />
        <div class="min-w-0">
          <p class="truncate text-sm font-medium text-text">{{ actual.nombre }}</p>
          <p class="text-xs text-text-muted">{{ etiquetaDeTipoDeMedio(actual.tipo.codigo) }} · {{ actual.archivo.nombre_original }}</p>
        </div>
      </div>
      <p v-else-if="modelValue === ''" class="text-sm text-text-muted">Ningún archivo elegido.</p>
      <p v-if="errorDelActual" class="text-sm text-red-700" role="alert">{{ errorDelActual }}</p>

      <div class="flex flex-wrap gap-2">
        <BaseButton variant="outline" size="sm" @click="abrir">{{ modelValue === '' ? 'Elegir de la mediateca' : 'Cambiar el archivo' }}</BaseButton>
        <BaseButton v-if="modelValue !== ''" variant="outline" size="sm" @click="quitar">Quitar</BaseButton>
      </div>
    </template>

    <p v-if="error" class="text-sm text-red-700">{{ error }}</p>

    <BaseModal v-model="abierto" :title="`Elegir: ${label}`" size="lg">
      <form class="mb-4 flex gap-2" role="search" aria-label="Buscar en la mediateca" @submit.prevent="buscar">
        <div class="flex-1">
          <label for="selector-buscar" class="sr-only">Buscar por nombre o texto alternativo</label>
          <input
            id="selector-buscar"
            v-model="busqueda"
            type="search"
            autocomplete="off"
            placeholder="Nombre o texto alternativo"
            class="h-10 w-full rounded-lg border border-border-strong px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue"
          />
        </div>
        <BaseButton type="submit" variant="outline">Buscar</BaseButton>
      </form>

      <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando…</p>
      <p v-else-if="errorDelDialogo" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3 text-sm text-red-800" role="alert">{{ errorDelDialogo }}</p>
      <p v-else-if="medios.length === 0" class="text-sm text-text-muted">Ningún archivo coincide. Súbalo primero en la mediateca.</p>
      <ul v-else class="divide-y divide-slate-200 rounded-lg ring-1 ring-border">
        <li v-for="medio in medios" :key="medio.uuid">
          <button
            type="button"
            class="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue"
            :aria-label="`Elegir ${medio.nombre}`"
            @click="elegir(medio)"
          >
            <img v-if="urlDeVistaPrevia(medio)" :src="urlDeVistaPrevia(medio) ?? undefined" alt="" class="h-10 w-10 rounded object-contain ring-1 ring-border" />
            <span v-else class="inline-grid h-10 w-10 place-items-center rounded bg-slate-100 text-xs text-text-muted" aria-hidden="true">{{
              etiquetaDeTipoDeMedio(medio.tipo.codigo).slice(0, 3)
            }}</span>
            <span class="min-w-0">
              <span class="block truncate text-sm font-medium text-text">{{ medio.nombre }}</span>
              <span class="block text-xs text-text-muted">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo) }} · {{ medio.archivo.nombre_original }}</span>
            </span>
          </button>
        </li>
      </ul>

      <nav v-if="ultimaPagina > 1" class="mt-4 flex items-center justify-between" aria-label="Paginación del selector">
        <BaseButton variant="outline" size="sm" :disabled="pagina <= 1" @click="irA(pagina - 1)">Anterior</BaseButton>
        <span class="text-sm text-text">Página {{ pagina }} de {{ ultimaPagina }}</span>
        <BaseButton variant="outline" size="sm" :disabled="pagina >= ultimaPagina" @click="irA(pagina + 1)">Siguiente</BaseButton>
      </nav>
    </BaseModal>
  </div>
</template>
