<script setup lang="ts">
/**
 * Subida de varios archivos de un mismo tipo a la Mediateca (vistas «Imágenes» y «Documentos»).
 *
 * No muestra la lista de la Mediateca: esa vive en «Todos los archivos». Aquí se eligen o se sueltan varios archivos, cada uno
 * con su nombre (y, en las imágenes, su texto alternativo), y se envían de uno en uno mostrando el avance y el resultado de
 * cada uno. Lo que el servidor rechaza queda en la cola con su motivo, para reintentarlo o quitarlo.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { subirMedio } from '@/api/medios'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { erroresDeValidacion } from './pagina-editor-logica'
import { elementoDeCola, fichaDeElemento, frasePorResumen, porEnviar, resumenDeCola, type ElementoDeCola } from './medios-cola-logica'
import { EXTENSIONES_DE_DOCUMENTO, EXTENSIONES_DE_IMAGEN, MAXIMO_BYTES, adviertePorAlt, bytesLegibles, datosDeSubida } from './medios-logica'
import { useSitioDeMediateca } from './medios/useSitioDeMediateca'

/**
 * `tipo`: qué se sube en esta vista; decide las extensiones que se aceptan y si se pide texto alternativo.
 * `titulo`: nombre de la vista, en plural.
 */
const props = defineProps<{ tipo: 'imagen' | 'documento'; titulo: string }>()

const { puedeCrear } = usePermisosDeModulo('archivos')
const { sitioUuid, cargando, error, cargarSitio } = useSitioDeMediateca()
onMounted(cargarSitio)

const extensiones = computed(() => (props.tipo === 'imagen' ? EXTENSIONES_DE_IMAGEN : EXTENSIONES_DE_DOCUMENTO))
const accept = computed(() => extensiones.value.map((extension) => `.${extension}`).join(','))
const esImagen = computed(() => props.tipo === 'imagen')

const cola = ref<ElementoDeCola[]>([])
const comun = ref({ credito: '', licencia: '', es_publico: true })
const subiendo = ref(false)
const arrastrando = ref(false)
let siguienteId = 1

const resumen = computed(() => resumenDeCola(cola.value))
const hayPorEnviar = computed(() => porEnviar(cola.value).length > 0)

function agregar(archivos: FileList | File[] | null | undefined): void {
  for (const archivo of Array.from(archivos ?? [])) {
    cola.value.push(elementoDeCola(siguienteId++, archivo, extensiones.value))
  }
}

function alElegir(evento: Event): void {
  const campo = evento.target as HTMLInputElement
  agregar(campo.files)
  campo.value = ''
}

function alSoltar(evento: DragEvent): void {
  arrastrando.value = false
  agregar(evento.dataTransfer?.files)
}

function quitar(id: number): void {
  cola.value = cola.value.filter((elemento) => elemento.id !== id)
}

function quitarSubidos(): void {
  cola.value = cola.value.filter((elemento) => elemento.estado !== 'subido')
}

function motivoDeFallo(e: unknown): string {
  const errores = Object.values(erroresDeValidacion(e))
  return errores.length > 0 ? errores.join(' ') : mensajeDeError(e, 'No se pudo subir el archivo.')
}

async function enviar(elemento: ElementoDeCola): Promise<void> {
  elemento.estado = 'subiendo'
  elemento.progreso = 0
  elemento.mensaje = ''
  try {
    await subirMedio(sitioUuid.value, datosDeSubida(elemento.archivo, fichaDeElemento(elemento, comun.value)), (porcentaje) => {
      elemento.progreso = porcentaje
    })
    elemento.estado = 'subido'
    elemento.progreso = 100
  } catch (e) {
    elemento.estado = 'error'
    elemento.mensaje = motivoDeFallo(e)
  }
}

/** Envía de uno en uno, en el orden de la cola, para que el avance sea legible y un fallo no frene a los demás. */
async function subirTodos(): Promise<void> {
  if (subiendo.value) return
  subiendo.value = true
  for (const elemento of porEnviar(cola.value)) {
    await enviar(elemento)
  }
  subiendo.value = false
}

const ETIQUETA_DE_ESTADO: Readonly<Record<ElementoDeCola['estado'], string>> = {
  pendiente: 'Por subir',
  subiendo: 'Subiendo',
  subido: 'Subido',
  error: 'Con error',
  rechazado: 'No se enviará',
}
</script>

<template>
  <div class="space-y-5">
    <header>
      <h1 class="text-xl font-semibold text-text">Mediateca: {{ titulo }}</h1>
      <p class="mt-1 max-w-2xl text-sm text-text-muted">
        Suba varios archivos a la vez. Para verlos, editarlos o eliminarlos use
        <RouterLink to="/contenido/medios" class="font-medium text-gov-blue underline">Todos los archivos</RouterLink>.
      </p>
    </header>

    <p v-if="cargando" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando la mediateca…</p>
    <div v-else-if="error" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar la mediateca</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargarSitio">Reintentar</BaseButton>
    </div>
    <p v-else-if="sitioUuid === ''" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border">Aún no hay un sitio: cuando se registre en el CMS podrá subir archivos aquí.</p>

    <p v-else-if="!puedeCrear" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border">Su rol puede ver la mediateca pero no subir archivos. Pida el permiso «archivos.crear» a quien administre los roles.</p>

    <template v-else>
      <section aria-labelledby="subida-zona" class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2 id="subida-zona" class="text-base font-semibold text-text">Elegir archivos</h2>
        <div class="rounded-lg border-2 border-dashed p-4 transition-colors" :class="arrastrando ? 'border-gov-blue bg-gov-blue-50' : 'border-border-strong'" @dragover.prevent="arrastrando = true" @dragleave="arrastrando = false" @drop.prevent="alSoltar">
          <label for="subida-archivos" class="text-sm font-medium text-text">Archivos</label>
          <input id="subida-archivos" type="file" multiple :accept="accept" class="mt-1.5 block w-full text-sm text-text file:mr-3 file:rounded-lg file:border-0 file:bg-gov-blue file:px-4 file:py-2 file:text-sm file:font-medium file:text-white" aria-describedby="subida-ayuda" @change="alElegir">
          <p id="subida-ayuda" class="mt-1 text-xs text-text-muted">Elíjalos o suéltelos aquí. Hasta {{ bytesLegibles(MAXIMO_BYTES) }} cada uno. Tipos: {{ extensiones.join(', ') }}.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <FormField v-model="comun.credito" label="Crédito (opcional)" hint="Se aplica a todos los archivos de esta subida." />
          <FormField v-model="comun.licencia" label="Licencia (opcional)" hint="Se aplica a todos los archivos de esta subida." />
        </div>
        <label class="flex items-center gap-2 text-sm text-text">
          <input v-model="comun.es_publico" type="checkbox" class="h-4 w-4 rounded border-border-strong text-gov-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue">
          Público: el sitio puede mostrarlos a la ciudadanía
        </label>
      </section>

      <section v-if="cola.length > 0" aria-labelledby="subida-cola" class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2 id="subida-cola" class="text-base font-semibold text-text">Archivos por subir</h2>
        <p class="text-sm text-text-muted" aria-live="polite">{{ frasePorResumen(resumen) }}</p>

        <ul class="space-y-3" aria-label="Cola de subida">
          <li v-for="elemento in cola" :key="elemento.id" class="space-y-3 rounded-xl border border-border p-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="break-all font-medium text-text">{{ elemento.archivo.name }}</p>
                <p class="text-xs text-text-muted">{{ bytesLegibles(elemento.archivo.size) }}</p>
              </div>
              <span class="rounded-full bg-surface-alt px-2.5 py-0.5 text-xs font-medium text-text" :data-estado="elemento.estado">{{ ETIQUETA_DE_ESTADO[elemento.estado] }}</span>
            </div>

            <div v-if="elemento.estado !== 'rechazado'" class="grid gap-3 sm:grid-cols-2">
              <FormField v-model="elemento.nombre" label="Nombre" :disabled="elemento.estado === 'subiendo' || elemento.estado === 'subido'" />
              <FormField v-if="esImagen" v-model="elemento.alt_defecto" type="textarea" :rows="2" label="Texto alternativo" hint="Lo que lee un lector de pantalla en lugar de la imagen." :disabled="elemento.estado === 'subiendo' || elemento.estado === 'subido'" />
            </div>
            <p v-if="esImagen && elemento.estado === 'pendiente' && adviertePorAlt('imagen', elemento.alt_defecto)" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">{{ adviertePorAlt('imagen', elemento.alt_defecto) }}</p>

            <progress v-if="elemento.estado === 'subiendo'" class="h-2 w-full" :value="elemento.progreso" max="100" :aria-label="`Avance de ${elemento.archivo.name}`">{{ elemento.progreso }}%</progress>
            <p v-if="elemento.mensaje" class="text-sm text-red-800" role="alert">{{ elemento.mensaje }}</p>

            <BaseButton v-if="elemento.estado !== 'subiendo'" variant="outline" size="sm" :aria-label="`Quitar ${elemento.archivo.name} de la lista`" @click="quitar(elemento.id)">Quitar</BaseButton>
          </li>
        </ul>

        <div class="flex flex-wrap items-center gap-3">
          <BaseButton :loading="subiendo" :disabled="subiendo || !hayPorEnviar" @click="subirTodos">{{ resumen.errores > 0 && resumen.pendientes === 0 ? 'Reintentar los que fallaron' : 'Subir los archivos' }}</BaseButton>
          <BaseButton v-if="resumen.subidos > 0" variant="outline" :disabled="subiendo" @click="quitarSubidos">Quitar los ya subidos</BaseButton>
        </div>
      </section>
    </template>
  </div>
</template>
