<script setup lang="ts">
/**
 * Subida de varios archivos de un mismo tipo a la Mediateca (vistas «Imágenes» y «Documentos»).
 *
 * No muestra la lista de la Mediateca: esa vive en «Todos los archivos». Aquí se eligen o se sueltan varios archivos, cada uno
 * con su nombre (y, en las imágenes, su texto alternativo), y se envían de uno en uno mostrando el avance y el resultado de
 * cada uno. Lo que el servidor rechaza queda en la cola con su motivo, para reintentarlo o quitarlo.
 */
import { useForm, useStore } from '@tanstack/vue-form'
import { isAxiosError } from 'axios'
import { computed, nextTick, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { subirMedio } from '@/api/medios'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { toast } from 'vue3-toastify'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { erroresDeValidacion } from './pagina-editor-logica'
import { elementoDeCola, fichaDeElemento, frasePorResumen, nombreSugerido, porEnviar, resumenDeCola, type ElementoDeCola } from './medios-cola-logica'
import { esquemaDeLote, mensajeDeCampo, type LoteDeFormulario } from './medios-esquemas'
import { EXTENSIONES_DE_DOCUMENTO, EXTENSIONES_DE_IMAGEN, MAXIMO_BYTES, bytesLegibles, datosDeSubida, errorPorAlt } from './medios-logica'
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
/** La ayuda del texto alternativo: en una imagen lo lee el lector de pantalla en su lugar; en un documento describe de qué trata. */
const ayudaDelTextoAlternativo = computed(() =>
  esImagen.value ? 'Lo que lee un lector de pantalla en lugar de la imagen.' : 'Describa de qué trata el documento para quien no puede verlo. Es opcional.',
)

const cola = ref<ElementoDeCola[]>([])
const valoresIniciales: LoteDeFormulario = { credito: '', licencia: '', es_publico: true, archivos: [] }
/** El formulario de la subida: lo común del lote y, por cada archivo de la cola y en su misma posición, su nombre y su texto alternativo. */
const form = useForm({
  defaultValues: valoresIniciales,
  validators: { onChange: esquemaDeLote, onSubmit: esquemaDeLote },
  onSubmit: async () => {
    await subirTodos()
  },
})
const archivosEscritos = useStore(form.store, (estado) => estado.values.archivos)
const subiendo = ref(false)
const arrastrando = ref(false)
const entrada = ref<HTMLInputElement | null>(null)
/** Cuántos archivos lleva el envío en curso y cuántos ya terminaron; sirve para decir «archivo 2 de 5». */
const lote = ref({ total: 0, hechos: 0 })
/** Cómo terminó el último envío; se queda a la vista hasta que la persona sube más o quita los subidos. */
const resultado = ref<{ subidos: number; errores: number } | null>(null)
let siguienteId = 1

const resumen = computed(() => resumenDeCola(cola.value))
const cuantosPorEnviar = computed(() => porEnviar(cola.value).length)
const hayPorEnviar = computed(() => cuantosPorEnviar.value > 0)
const enCurso = computed(() => cola.value.find((elemento) => elemento.estado === 'subiendo') ?? null)
const soloFaltanLosFallidos = computed(() => resumen.value.errores > 0 && resumen.value.pendientes === 0)
const textoDelBoton = computed(() => {
  if (subiendo.value) return 'Subiendo…'
  if (soloFaltanLosFallidos.value) return 'Reintentar los que fallaron'
  return `Subir ${cuantosPorEnviar.value} ${cuantosPorEnviar.value === 1 ? 'archivo' : 'archivos'}`
})

function agregar(archivos: FileList | File[] | null | undefined): void {
  for (const archivo of Array.from(archivos ?? [])) {
    const elemento = elementoDeCola(siguienteId++, archivo, extensiones.value)
    cola.value.push(elemento)
    form.pushFieldValue('archivos', { id: elemento.id, nombre: nombreSugerido(archivo), alt_defecto: '', es_decorativo: false })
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

/** Quita el archivo de la cola y su lugar en el formulario; los campos se recrean al cambiar de posición (ver `key` en la plantilla). */
function quitarEn(indice: number): void {
  cola.value.splice(indice, 1)
  form.removeFieldValue('archivos', indice)
}

function quitar(id: number): void {
  const indice = cola.value.findIndex((elemento) => elemento.id === id)
  if (indice >= 0) quitarEn(indice)
}

function quitarSubidos(): void {
  for (let indice = cola.value.length - 1; indice >= 0; indice--) {
    if (cola.value[indice]?.estado === 'subido') quitarEn(indice)
  }
}

const SIN_RESPUESTA = 'El servidor no respondió a tiempo. Es posible que el archivo sí se haya subido: revíselo en «Todos los archivos» antes de reintentar.'

function motivoDeFallo(e: unknown): string {
  if (isAxiosError(e) && e.response === undefined) return SIN_RESPUESTA
  const errores = Object.values(erroresDeValidacion(e))
  return errores.length > 0 ? errores.join(' ') : mensajeDeError(e, 'No se pudo subir el archivo.')
}

function plural(cantidad: number, singular: string, plural: string): string {
  return `${cantidad} ${cantidad === 1 ? singular : plural}`
}

async function enviar(elemento: ElementoDeCola): Promise<void> {
  const ficha = fichaDeElemento(form.state.values, elemento.id)
  const faltaAlt = errorPorAlt(props.tipo, ficha.alt_defecto, ficha.es_decorativo)
  if (faltaAlt !== '') {
    elemento.estado = 'error'
    elemento.mensaje = faltaAlt
    return
  }
  elemento.estado = 'subiendo'
  elemento.progreso = 0
  elemento.mensaje = ''
  try {
    await subirMedio(sitioUuid.value, datosDeSubida(elemento.archivo, ficha), (porcentaje) => {
      elemento.progreso = porcentaje
    })
    elemento.estado = 'subido'
    elemento.progreso = 100
  } catch (e) {
    elemento.estado = 'error'
    elemento.mensaje = motivoDeFallo(e)
  }
}

/** Anuncia cómo terminó el envío: un aviso por lo que salió bien y otro por lo que falló. */
function avisarResultado(subidos: number, errores: number): void {
  if (subidos > 0) toast.success(`${plural(subidos, 'archivo subido', 'archivos subidos')} a la mediateca.`)
  if (errores > 0) toast.error(`${plural(errores, 'archivo no se pudo subir', 'archivos no se pudieron subir')}. Revise la lista.`, OPCIONES_DE_ERROR)
}

/** Envía de uno en uno, en el orden de la cola, para que el avance sea legible y un fallo no frene a los demás. */
async function subirTodos(): Promise<void> {
  if (subiendo.value) return
  const delLote = porEnviar(cola.value)
  subiendo.value = true
  resultado.value = null
  lote.value = { total: delLote.length, hechos: 0 }
  try {
    for (const elemento of delLote) {
      await enviar(elemento)
      lote.value.hechos++
    }
  } finally {
    subiendo.value = false
    const subidos = delLote.filter((elemento) => elemento.estado === 'subido').length
    resultado.value = { subidos, errores: delLote.length - subidos }
    avisarResultado(subidos, delLote.length - subidos)
  }
}

/** Deja la cola solo con lo que falta y devuelve el foco al campo de archivos, para seguir subiendo. */
async function subirMas(): Promise<void> {
  quitarSubidos()
  resultado.value = null
  await nextTick()
  entrada.value?.focus()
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
      <p class="font-medium text-state-red-text">No se pudo cargar la mediateca</p>
      <p class="mt-1 text-sm text-state-red-text">{{ error }}</p>
      <BaseButton class="mt-3 min-h-11" variant="outline" size="sm" @click="cargarSitio">Reintentar</BaseButton>
    </div>
    <p v-else-if="sitioUuid === ''" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border">Aún no hay un sitio: cuando se registre en el CMS podrá subir archivos aquí.</p>

    <p v-else-if="!puedeCrear" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border">
      Su rol puede ver la mediateca pero no subir archivos. Pida el permiso «archivos.crear» a quien administre los roles.
    </p>

    <template v-else>
      <section aria-labelledby="subida-zona" class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2 id="subida-zona" class="text-base font-semibold text-text">Elegir archivos</h2>
        <div
          class="rounded-lg border-2 border-dashed p-4 transition-colors"
          :class="arrastrando ? 'border-gov-blue bg-gov-blue-50' : 'border-border-strong'"
          @dragover.prevent="arrastrando = true"
          @dragleave="arrastrando = false"
          @drop.prevent="alSoltar"
        >
          <label for="subida-archivos" class="text-sm font-medium text-text">Archivos</label>
          <input
            id="subida-archivos"
            ref="entrada"
            type="file"
            multiple
            :accept="accept"
            class="mt-1.5 block min-h-11 w-full text-sm text-text file:mr-3 file:rounded-lg file:border-0 file:bg-gov-blue file:px-4 file:py-2 file:text-sm file:font-medium file:text-white"
            aria-describedby="subida-ayuda"
            @change="alElegir"
          />
          <p id="subida-ayuda" class="mt-1 text-xs text-text-muted">Elíjalos o suéltelos aquí. Hasta {{ bytesLegibles(MAXIMO_BYTES) }} cada uno. Tipos: {{ extensiones.join(', ') }}.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <form.Field name="credito">
            <template #default="{ field }">
              <FormField
                :model-value="field.state.value"
                label="Crédito (opcional)"
                hint="Se aplica a todos los archivos de esta subida."
                :error="mensajeDeCampo(field.state.meta.errors)"
                @update:model-value="(valor) => field.handleChange(valor ?? '')"
                @blur="field.handleBlur"
              />
            </template>
          </form.Field>
          <form.Field name="licencia">
            <template #default="{ field }">
              <FormField
                :model-value="field.state.value"
                label="Licencia (opcional)"
                hint="Se aplica a todos los archivos de esta subida."
                :error="mensajeDeCampo(field.state.meta.errors)"
                @update:model-value="(valor) => field.handleChange(valor ?? '')"
                @blur="field.handleBlur"
              />
            </template>
          </form.Field>
        </div>
        <form.Field name="es_publico">
          <template #default="{ field }">
            <label class="flex items-center gap-2 text-sm text-text">
              <input
                :checked="field.state.value"
                type="checkbox"
                class="h-4 w-4 rounded border-border-strong text-gov-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
                @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
                @blur="field.handleBlur"
              />
              Público: el sitio puede mostrarlos a la ciudadanía
            </label>
          </template>
        </form.Field>
      </section>

      <section v-if="cola.length > 0" aria-labelledby="subida-cola" class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2 id="subida-cola" class="text-base font-semibold text-text">Archivos por subir</h2>
        <p class="text-sm text-text-muted">{{ frasePorResumen(resumen) }}</p>
        <p v-if="subiendo" class="rounded-lg bg-gov-blue-50 p-3 text-sm font-medium text-text" data-enviando>
          Subiendo el archivo {{ Math.min(lote.hechos + 1, lote.total) }} de {{ lote.total }}<template v-if="enCurso">: {{ enCurso.archivo.name }}</template
          >. No cierre esta página.
        </p>
        <div v-else-if="resultado" class="space-y-3 rounded-lg border p-4" :class="resultado.errores > 0 ? 'border-state-red/30 bg-state-red-bg' : 'border-state-green bg-surface-alt'" data-resultado>
          <p class="font-medium text-text">
            <template v-if="resultado.errores === 0">Listo: {{ plural(resultado.subidos, 'archivo subido', 'archivos subidos') }} a la mediateca.</template>
            <template v-else-if="resultado.subidos === 0">No se subió ningún archivo. Revise el motivo en cada uno.</template>
            <template v-else>{{ plural(resultado.subidos, 'archivo subido', 'archivos subidos') }} y {{ plural(resultado.errores, 'con error', 'con error') }}. Revise el motivo en cada uno.</template>
          </p>
          <div class="flex flex-wrap items-center gap-3">
            <RouterLink to="/contenido/medios" class="font-medium text-gov-blue underline">Ver en Todos los archivos</RouterLink>
            <BaseButton v-if="resultado.subidos > 0" class="min-h-11" variant="outline" size="sm" @click="subirMas">Subir más archivos</BaseButton>
          </div>
        </div>

        <ul class="space-y-3" aria-label="Cola de subida">
          <li v-for="(elemento, indice) in cola" :key="elemento.id" class="space-y-3 rounded-xl border border-border p-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="break-all font-medium text-text">{{ elemento.archivo.name }}</p>
                <p class="text-xs text-text-muted">{{ bytesLegibles(elemento.archivo.size) }}</p>
              </div>
              <span class="rounded-full bg-surface-alt px-2.5 py-0.5 text-xs font-medium text-text" :data-estado="elemento.estado">{{ ETIQUETA_DE_ESTADO[elemento.estado] }}</span>
            </div>

            <div v-if="elemento.estado !== 'rechazado'" class="grid gap-3 sm:grid-cols-2">
              <form.Field :key="`nombre-${elemento.id}-${indice}`" :name="`archivos[${indice}].nombre`">
                <template #default="{ field }">
                  <FormField
                    :model-value="field.state.value"
                    label="Nombre"
                    :error="mensajeDeCampo(field.state.meta.errors)"
                    :disabled="elemento.estado === 'subiendo' || elemento.estado === 'subido'"
                    @update:model-value="(valor) => field.handleChange(valor ?? '')"
                    @blur="field.handleBlur"
                  />
                </template>
              </form.Field>
              <form.Field :key="`alt-${elemento.id}-${indice}`" :name="`archivos[${indice}].alt_defecto`">
                <template #default="{ field }">
                  <FormField
                    :model-value="field.state.value"
                    type="textarea"
                    :rows="2"
                    label="Texto alternativo"
                    :hint="ayudaDelTextoAlternativo"
                    :error="mensajeDeCampo(field.state.meta.errors)"
                    :disabled="elemento.estado === 'subiendo' || elemento.estado === 'subido' || (esImagen && archivosEscritos[indice]?.es_decorativo === true)"
                    @update:model-value="(valor) => field.handleChange(valor ?? '')"
                    @blur="field.handleBlur"
                  />
                </template>
              </form.Field>
            </div>
            <form.Field v-if="esImagen" :key="`decorativa-${elemento.id}-${indice}`" :name="`archivos[${indice}].es_decorativo`">
              <template #default="{ field }">
                <label class="flex items-start gap-2 text-sm text-text">
                  <input
                    :checked="field.state.value"
                    type="checkbox"
                    class="mt-0.5 h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
                    :disabled="elemento.estado === 'subiendo' || elemento.estado === 'subido'"
                    @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
                    @blur="field.handleBlur"
                  />
                  <span>Imagen decorativa <span class="block text-xs text-text-muted">No aporta información: se sube sin texto alternativo y el lector de pantalla la omite.</span></span>
                </label>
              </template>
            </form.Field>
            <p
              v-if="esImagen && elemento.estado === 'pendiente' && errorPorAlt('imagen', archivosEscritos[indice]?.alt_defecto ?? '', archivosEscritos[indice]?.es_decorativo ?? false)"
              class="rounded-lg border border-state-yellow bg-state-yellow-bg p-3 text-sm text-state-yellow-text"
            >
              {{ errorPorAlt('imagen', archivosEscritos[indice]?.alt_defecto ?? '', archivosEscritos[indice]?.es_decorativo ?? false) }}
            </p>

            <div v-if="elemento.estado === 'subiendo'" class="space-y-1">
              <progress class="h-2 w-full" :value="elemento.progreso" max="100" :aria-label="`Avance de ${elemento.archivo.name}`">{{ elemento.progreso }}%</progress>
              <p class="text-xs text-text-muted">{{ elemento.progreso < 100 ? `Enviando… ${elemento.progreso} %` : 'Enviado. Esperando respuesta del servidor…' }}</p>
            </div>
            <p v-if="elemento.mensaje" class="text-sm text-state-red-text" role="alert">{{ elemento.mensaje }}</p>

            <BaseButton v-if="elemento.estado !== 'subiendo'" class="min-h-11" variant="outline" size="sm" :aria-label="`Quitar ${elemento.archivo.name} de la lista`" @click="quitar(elemento.id)"
              >Quitar</BaseButton
            >
          </li>
        </ul>

        <div v-if="hayPorEnviar || subiendo" class="flex flex-wrap items-center gap-3">
          <BaseButton class="min-h-11" :loading="subiendo" :disabled="subiendo" @click="form.handleSubmit()">{{ textoDelBoton }}</BaseButton>
          <BaseButton v-if="resumen.subidos > 0 && !subiendo" class="min-h-11" variant="outline" @click="quitarSubidos">Quitar los ya subidos</BaseButton>
        </div>
      </section>
    </template>
  </div>
</template>
