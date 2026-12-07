<script setup lang="ts">
/**
 * Selector de un documento de transparencia para un bloque de documento.
 *
 * Muestra el documento elegido y abre un diálogo para buscar y elegir otro. Un documento que no está publicado se puede
 * elegir, pero el bloque no se verá en el sitio hasta que se publique: el selector lo advierte. Sin el permiso
 * `documentos.ver` lo dice en lugar de mostrar una lista vacía.
 */
import { computed, ref, watch } from 'vue'
import { listar, obtener } from '@/api/documentos'
import type { DocumentoPanelItem } from '@/api/documentos'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseModal from '@/components/base/BaseModal.vue'
import { useSesionStore } from '@/stores/sesion'

const props = withDefaults(defineProps<{ modelValue: string; label: string; error?: string }>(), { error: undefined })
const emit = defineEmits<{ 'update:modelValue': [uuid: string]; elegido: [documento: DocumentoPanelItem | null] }>()

const sesion = useSesionStore()
const puedeVer = computed(() => sesion.tienePermiso('documentos.ver'))

const actual = ref<DocumentoPanelItem | null>(null)
const errorDelActual = ref<string | null>(null)

async function cargarActual(): Promise<void> {
  errorDelActual.value = null
  if (props.modelValue === '' || !puedeVer.value) {
    actual.value = null
    return
  }
  if (actual.value?.uuid === props.modelValue) return
  try {
    actual.value = await obtener(props.modelValue)
  } catch (e) {
    actual.value = null
    errorDelActual.value = mensajeDeError(e, 'No se pudo leer el documento elegido.')
  }
}

watch(() => props.modelValue, cargarActual, { immediate: true })

const abierto = ref(false)
const busqueda = ref('')
const documentos = ref<DocumentoPanelItem[]>([])
const cargando = ref(false)
const errorDelDialogo = ref<string | null>(null)

let ultimaPeticion = 0
async function cargar(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  errorDelDialogo.value = null
  try {
    const recibidos = await listar({ q: busqueda.value.trim() || undefined, per_page: 20 })
    if (peticion === ultimaPeticion) documentos.value = recibidos.data
  } catch (e) {
    if (peticion === ultimaPeticion) errorDelDialogo.value = mensajeDeError(e, 'No se pudieron cargar los documentos.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

function abrir(): void {
  busqueda.value = ''
  abierto.value = true
  void cargar()
}

function elegir(documento: DocumentoPanelItem): void {
  actual.value = documento
  emit('update:modelValue', documento.uuid)
  emit('elegido', documento)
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
    <p class="text-sm font-medium text-slate-700">{{ label }}</p>

    <p v-if="!puedeVer" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
      No tiene permiso para ver los documentos, así que no puede elegir uno. Pida el permiso «documentos.ver».
    </p>

    <template v-else>
      <div v-if="actual" class="rounded-lg bg-white p-3 ring-1 ring-slate-200">
        <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-900">
          {{ actual.titulo }}
          <BaseBadge :variant="actual.estado === 'publicado' ? 'success' : 'warning'">{{ actual.estado === 'publicado' ? 'Publicado' : actual.estado === 'borrador' ? 'Borrador' : 'Retirado' }}</BaseBadge>
        </p>
        <p class="text-xs text-slate-600">{{ actual.subseccion_nombre }}</p>
        <p v-if="actual.estado !== 'publicado'" class="mt-1 text-sm text-amber-900" role="status">
          Este documento no está publicado: el bloque no se verá en el sitio hasta que se publique.
        </p>
      </div>
      <p v-else-if="modelValue === ''" class="text-sm text-slate-600">Ningún documento elegido.</p>
      <p v-if="errorDelActual" class="text-sm text-red-700" role="alert">{{ errorDelActual }}</p>

      <div class="flex flex-wrap gap-2">
        <BaseButton variant="outline" size="sm" @click="abrir">{{ modelValue === '' ? 'Elegir un documento' : 'Cambiar el documento' }}</BaseButton>
        <BaseButton v-if="modelValue !== ''" variant="outline" size="sm" @click="quitar">Quitar</BaseButton>
      </div>
    </template>

    <p v-if="error" class="text-sm text-red-700">{{ error }}</p>

    <BaseModal v-model="abierto" :title="`Elegir: ${label}`" size="lg">
      <form class="mb-4 flex gap-2" role="search" aria-label="Buscar documentos" @submit.prevent="cargar">
        <div class="flex-1">
          <label for="selector-documento-buscar" class="sr-only">Buscar por título</label>
          <input id="selector-documento-buscar" v-model="busqueda" type="search" autocomplete="off" placeholder="Título del documento" class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue">
        </div>
        <BaseButton type="submit" variant="outline">Buscar</BaseButton>
      </form>

      <p v-if="cargando" class="text-sm text-slate-600" role="status">Cargando…</p>
      <p v-else-if="errorDelDialogo" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errorDelDialogo }}</p>
      <p v-else-if="documentos.length === 0" class="text-sm text-slate-600">Ningún documento coincide.</p>
      <ul v-else class="divide-y divide-slate-200 rounded-lg ring-1 ring-slate-200">
        <li v-for="documento in documentos" :key="documento.uuid">
          <button type="button" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue" :aria-label="`Elegir ${documento.titulo}`" @click="elegir(documento)">
            <span class="min-w-0">
              <span class="block truncate text-sm font-medium text-slate-900">{{ documento.titulo }}</span>
              <span class="block text-xs text-slate-600">{{ documento.subseccion_nombre }}</span>
            </span>
            <BaseBadge :variant="documento.estado === 'publicado' ? 'success' : 'warning'">{{ documento.estado === 'publicado' ? 'Publicado' : documento.estado === 'borrador' ? 'Borrador' : 'Retirado' }}</BaseBadge>
          </button>
        </li>
      </ul>
    </BaseModal>
  </div>
</template>
