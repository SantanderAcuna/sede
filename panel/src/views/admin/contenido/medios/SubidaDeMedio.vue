<script setup lang="ts">
/**
 * Subida de un archivo a la mediateca, con su ficha (nombre, texto alternativo, crédito, licencia y si es público).
 *
 * El archivo se comprueba antes de enviarlo (tipo y tamaño); el servidor vuelve a comprobarlo. Una imagen sin texto
 * alternativo recibe una advertencia, no un bloqueo: puede ser decorativa.
 */
import { computed, reactive, ref } from 'vue'
import { subirMedio } from '@/api/medios'
import type { MedioAdmin } from '@/api/medios'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { erroresDeValidacion } from '../pagina-editor-logica'
import { EXTENSIONES_PERMITIDAS, MAXIMO_BYTES, adviertePorAlt, bytesLegibles, datosDeSubida, mensajeDeArchivo, type FormularioDeFicha } from '../medios-logica'

const props = defineProps<{ sitioUuid: string }>()
const emit = defineEmits<{ subido: [medio: MedioAdmin] }>()

const EXTENSIONES_DE_IMAGEN: ReadonlySet<string> = new Set(['png', 'jpg', 'jpeg', 'gif', 'webp'])

const entrada = ref<HTMLInputElement | null>(null)
const archivo = ref<File | null>(null)
const errorDeArchivo = ref('')
/** El nombre que se propuso desde el archivo: si la persona no lo cambió, el siguiente archivo lo reemplaza. */
const nombrePropuesto = ref('')
const formulario = reactive<FormularioDeFicha>({ nombre: '', alt_defecto: '', credito: '', licencia: '', es_publico: true })
const subiendo = ref(false)
const error = ref<string | null>(null)
const aviso = ref<string | null>(null)
const errores = ref<Record<string, string>>({})

const accept = EXTENSIONES_PERMITIDAS.map((extension) => `.${extension}`).join(',')
const esImagen = computed(() => {
  const nombre = archivo.value?.name.toLowerCase() ?? ''
  return EXTENSIONES_DE_IMAGEN.has(nombre.slice(nombre.lastIndexOf('.') + 1))
})
const advertencia = computed(() => (archivo.value !== null ? adviertePorAlt(esImagen.value ? 'imagen' : 'documento', formulario.alt_defecto) : ''))

function alElegir(evento: Event): void {
  aplicarArchivo((evento.target as HTMLInputElement).files?.[0] ?? null)
}

/** Toma el archivo elegido o soltado: lo valida y propone el nombre. El envío usa este archivo, no el campo. */
function aplicarArchivo(elegido: File | null): void {
  archivo.value = elegido
  errorDeArchivo.value = elegido === null ? '' : mensajeDeArchivo(elegido)
  if (elegido !== null && (formulario.nombre.trim() === '' || formulario.nombre === nombrePropuesto.value)) {
    nombrePropuesto.value = elegido.name.replace(/\.[^.]+$/, '')
    formulario.nombre = nombrePropuesto.value
  }
}

const arrastrando = ref(false)

/** Suelta un archivo sobre la zona: se trata igual que uno elegido con el campo. */
function alSoltar(evento: DragEvent): void {
  arrastrando.value = false
  aplicarArchivo(evento.dataTransfer?.files?.[0] ?? null)
}

async function subir(): Promise<void> {
  if (archivo.value === null) {
    errorDeArchivo.value = 'Elija el archivo que quiere subir.'
    return
  }
  errorDeArchivo.value = mensajeDeArchivo(archivo.value)
  if (errorDeArchivo.value !== '') return
  subiendo.value = true
  error.value = null
  aviso.value = null
  errores.value = {}
  try {
    const medio = await subirMedio(props.sitioUuid, datosDeSubida(archivo.value, formulario))
    aviso.value = `«${medio.nombre}» se agregó a la mediateca.`
    archivo.value = null
    if (entrada.value !== null) entrada.value.value = ''
    nombrePropuesto.value = ''
    Object.assign(formulario, { nombre: '', alt_defecto: '', credito: '', licencia: '', es_publico: true })
    emit('subido', medio)
  } catch (e) {
    errores.value = erroresDeValidacion(e)
    errorDeArchivo.value = errores.value.archivo ?? ''
    error.value = Object.keys(errores.value).length > 0 ? null : mensajeDeError(e, 'No se pudo subir el archivo.')
  } finally {
    subiendo.value = false
  }
}
</script>

<template>
  <section aria-labelledby="medios-subir" class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
    <h2 id="medios-subir" class="text-base font-semibold text-text">Subir un archivo</h2>

    <form class="space-y-4" novalidate @submit.prevent="subir">
      <div class="rounded-lg border-2 border-dashed p-3 transition-colors" :class="arrastrando ? 'border-gov-blue bg-gov-blue-50' : 'border-border-strong'" @dragover.prevent="arrastrando = true" @dragleave="arrastrando = false" @drop.prevent="alSoltar">
        <label for="medio-archivo" class="text-sm font-medium text-text">Archivo</label>
        <input id="medio-archivo" ref="entrada" type="file" :accept="accept" class="mt-1.5 block w-full text-sm text-text file:mr-3 file:rounded-lg file:border-0 file:bg-gov-blue file:px-4 file:py-2 file:text-sm file:font-medium file:text-white" :aria-invalid="errorDeArchivo ? 'true' : undefined" :aria-describedby="errorDeArchivo ? 'medio-archivo-error' : 'medio-archivo-ayuda'" @change="alElegir">
        <p id="medio-archivo-ayuda" class="mt-1 text-xs text-text-muted">Elíjalo o suéltelo aquí. Hasta {{ bytesLegibles(MAXIMO_BYTES) }}. Tipos: {{ EXTENSIONES_PERMITIDAS.join(', ') }}.</p>
        <p v-if="archivo && !errorDeArchivo" class="mt-1 text-xs text-text">{{ archivo.name }} · {{ bytesLegibles(archivo.size) }}</p>
        <p v-if="errorDeArchivo" id="medio-archivo-error" class="mt-1 text-sm text-red-700" role="alert">{{ errorDeArchivo }}</p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <FormField v-model="formulario.nombre" label="Nombre" hint="Cómo se reconoce en la mediateca." :error="errores.nombre" />
        <FormField v-model="formulario.credito" label="Crédito (opcional)" :error="errores.credito" />
      </div>
      <FormField v-model="formulario.alt_defecto" type="textarea" :rows="2" label="Texto alternativo" hint="Lo que lee un lector de pantalla en lugar de la imagen." :error="errores.alt_defecto" />
      <p v-if="advertencia" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">{{ advertencia }}</p>
      <FormField v-model="formulario.licencia" label="Licencia (opcional)" :error="errores.licencia" />
      <label class="flex items-center gap-2 text-sm text-text">
        <input v-model="formulario.es_publico" type="checkbox" class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue">
        Público: el sitio puede mostrarlo a la ciudadanía
      </label>

      <p v-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
      <BaseButton type="submit" :loading="subiendo" :disabled="subiendo">Subir el archivo</BaseButton>
    </form>
  </section>
</template>
