<script setup lang="ts">
/**
 * Versiones de una página del CMS: el historial, la elección de la que se ve o edita, y la creación de una nueva.
 *
 * Una versión nueva nace en borrador. Puede copiar el contenido (datos y bloques) de la elegida, para no empezar de cero.
 */
import { ref } from 'vue'
import { crearVersion } from '@/api/cms'
import type { VersionDetalle } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { IDIOMA_POR_OMISION, etiquetaDeEstado, variantDeEstado } from '../paginas-logica'
import { erroresDeValidacion } from '../pagina-editor-logica'

const props = defineProps<{
  paginaUuid: string
  versiones: VersionDetalle[]
  seleccionada: string | null
  puedeEditar: boolean
}>()
const emit = defineEmits<{ seleccionar: [uuid: string]; creada: [version: VersionDetalle] }>()

const titulo = ref('')
const copiar = ref(true)
const creando = ref(false)
const error = ref<string | null>(null)
const aviso = ref<string | null>(null)
const errorDeTitulo = ref('')

const formatoDeFecha = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium' })
function fecha(iso: string | null): string {
  return iso === null ? '—' : formatoDeFecha.format(new Date(iso))
}

async function crear(): Promise<void> {
  errorDeTitulo.value = titulo.value.trim() === '' ? 'Escriba el título de la versión.' : ''
  if (errorDeTitulo.value !== '') return
  creando.value = true
  error.value = null
  aviso.value = null
  try {
    const nueva = await crearVersion(props.paginaUuid, {
      idioma: IDIOMA_POR_OMISION,
      titulo: titulo.value.trim(),
      copiar_de: copiar.value && props.seleccionada !== null ? props.seleccionada : null,
    })
    titulo.value = ''
    aviso.value = 'Versión creada en borrador.'
    emit('creada', nueva)
  } catch (e) {
    errorDeTitulo.value = erroresDeValidacion(e).titulo ?? ''
    error.value = errorDeTitulo.value === '' ? mensajeDeError(e, 'No se pudo crear la versión.') : null
  } finally {
    creando.value = false
  }
}
</script>

<template>
  <section aria-labelledby="pagina-versiones" class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <h2 id="pagina-versiones" class="text-base font-semibold text-slate-900">Versiones</h2>

    <p v-if="versiones.length === 0" class="text-sm text-slate-600">Esta página aún no tiene ninguna versión.</p>
    <ul v-else class="divide-y divide-slate-200 rounded-lg ring-1 ring-slate-200">
      <li v-for="version in versiones" :key="version.uuid">
        <button
          type="button"
          class="flex w-full flex-wrap items-center justify-between gap-3 px-4 py-3 text-left hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue"
          :aria-current="version.uuid === seleccionada ? 'true' : undefined"
          :class="version.uuid === seleccionada ? 'bg-gov-blue-light' : ''"
          @click="emit('seleccionar', version.uuid)"
        >
          <span class="flex flex-col">
            <span class="text-sm font-medium text-slate-900">Versión {{ version.numero_version }}: {{ version.titulo }}</span>
            <span class="text-xs text-slate-700">Actualizada el {{ fecha(version.updated_at) }}</span>
          </span>
          <BaseBadge :variant="variantDeEstado(version.estado.codigo)" dot>{{ etiquetaDeEstado(version.estado.codigo) }}</BaseBadge>
        </button>
      </li>
    </ul>

    <form v-if="puedeEditar" class="space-y-3" @submit.prevent="crear">
      <FormField v-model="titulo" label="Título de la nueva versión" :error="errorDeTitulo" />
      <label class="flex items-center gap-2 text-sm text-slate-800">
        <input v-model="copiar" type="checkbox" :disabled="seleccionada === null" class="h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue">
        Copiar el contenido de la versión elegida
      </label>
      <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
      <BaseButton type="submit" variant="outline" :loading="creando" :disabled="creando">Crear versión en borrador</BaseButton>
    </form>
  </section>
</template>
