<script setup lang="ts">
/**
 * La versión elegida de una página: su título, resumen y SEO, y los pasos del flujo editorial.
 *
 * Solo una versión en borrador se edita. Los pasos que se ofrecen son los que el servidor dice que esta persona puede dar
 * (`transiciones_disponibles`, según el estado y su rol editorial en la sección): el panel no decide quién puede qué.
 * Algunos pasos exigen un motivo (el servidor lo dice al intentarlo) y programar exige una fecha futura.
 */
import { reactive, ref, watch } from 'vue'
import { actualizarVersion, transicionarVersion } from '@/api/cms'
import type { VersionDetalle } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { etiquetaDeEstado, variantDeEstado } from '../paginas-logica'
import {
  OPCIONES_ROBOTS,
  accionDeTransicion,
  cuerpoDeVersion,
  erroresDeValidacion,
  esBorrador,
  fechaLocalAIso,
  requiereFecha,
  versionDeFormulario,
} from '../pagina-editor-logica'

const props = defineProps<{ version: VersionDetalle; puedeEditar: boolean }>()
const emit = defineEmits<{ cambio: [version: VersionDetalle] }>()

const formulario = reactive(versionDeFormulario(props.version))
const guardando = ref(false)
const error = ref<string | null>(null)
const aviso = ref<string | null>(null)
const errores = ref<Record<string, string>>({})

const destino = ref<string | null>(null)
const motivo = ref('')
const programada = ref('')
const pasando = ref(false)
const errorDelPaso = ref<string | null>(null)
const erroresDelPaso = ref<Record<string, string>>({})

// Otra versión: se parte de cero. La misma versión con datos nuevos (tras guardar o pasar de estado): se actualiza el
// formulario con lo que devolvió el servidor, pero los avisos de lo que acaba de pasar se conservan.
watch(
  () => props.version.uuid,
  () => {
    destino.value = null
    motivo.value = ''
    programada.value = ''
    error.value = null
    aviso.value = null
    errores.value = {}
    errorDelPaso.value = null
    erroresDelPaso.value = {}
  },
)

watch(() => props.version, (version) => Object.assign(formulario, versionDeFormulario(version)))

const formatoDeFechaYHora = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short' })
function fechaYHora(iso: string | null): string {
  return iso === null ? '—' : formatoDeFechaYHora.format(new Date(iso))
}

async function guardar(): Promise<void> {
  guardando.value = true
  error.value = null
  aviso.value = null
  errores.value = {}
  try {
    const guardada = await actualizarVersion(props.version.uuid, cuerpoDeVersion(formulario))
    aviso.value = 'Versión guardada.'
    emit('cambio', guardada)
  } catch (e) {
    errores.value = erroresDeValidacion(e)
    error.value = mensajeDeError(e, 'No se pudo guardar la versión.')
  } finally {
    guardando.value = false
  }
}

function elegirPaso(codigo: string): void {
  destino.value = destino.value === codigo ? null : codigo
  motivo.value = ''
  programada.value = ''
  errorDelPaso.value = null
  erroresDelPaso.value = {}
}

async function confirmarPaso(): Promise<void> {
  if (destino.value === null) return
  const iso = requiereFecha(destino.value) ? fechaLocalAIso(programada.value) : null
  if (requiereFecha(destino.value) && iso === null) {
    erroresDelPaso.value = { programada_para: 'Escriba una fecha y hora futuras.' }
    return
  }
  pasando.value = true
  errorDelPaso.value = null
  erroresDelPaso.value = {}
  try {
    const actualizada = await transicionarVersion(props.version.uuid, {
      estado: destino.value,
      motivo: motivo.value.trim() === '' ? null : motivo.value.trim(),
      programada_para: iso,
    })
    destino.value = null
    emit('cambio', actualizada)
  } catch (e) {
    erroresDelPaso.value = erroresDeValidacion(e)
    errorDelPaso.value = Object.keys(erroresDelPaso.value).length > 0 ? null : mensajeDeError(e, 'No se pudo cambiar el estado.')
  } finally {
    pasando.value = false
  }
}
</script>

<template>
  <section aria-labelledby="version-editor" class="space-y-5 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="version-editor" class="text-base font-semibold text-slate-900">Versión {{ version.numero_version }}</h2>
      <BaseBadge :variant="variantDeEstado(version.estado.codigo)" dot>{{ etiquetaDeEstado(version.estado.codigo) }}</BaseBadge>
    </div>

    <dl class="grid gap-x-6 gap-y-1 text-sm text-slate-700 sm:grid-cols-2">
      <div v-if="version.publicada_en"><dt class="inline font-medium">Publicada: </dt><dd class="inline">{{ fechaYHora(version.publicada_en) }}</dd></div>
      <div v-if="version.programada_para"><dt class="inline font-medium">Programada para: </dt><dd class="inline">{{ fechaYHora(version.programada_para) }}</dd></div>
      <div v-if="version.retirado_en"><dt class="inline font-medium">Retirada: </dt><dd class="inline">{{ fechaYHora(version.retirado_en) }}</dd></div>
      <div v-if="version.motivo_retiro"><dt class="inline font-medium">Motivo del retiro: </dt><dd class="inline">{{ version.motivo_retiro }}</dd></div>
    </dl>

    <p v-if="!esBorrador(version)" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
      Esta versión no está en borrador, así que no se edita. Para cambiar su contenido cree una versión nueva copiando esta.
    </p>

    <form class="space-y-4" novalidate @submit.prevent="guardar">
      <fieldset :disabled="!puedeEditar || !esBorrador(version) || guardando" class="space-y-4">
        <legend class="sr-only">Contenido de la versión</legend>
        <FormField v-model="formulario.titulo" label="Título" required :error="errores.titulo" />
        <FormField v-model="formulario.resumen" type="textarea" :rows="3" label="Resumen" hint="Aparece bajo el título y es la descripción por omisión." :error="errores.resumen" />
        <div class="grid gap-4 sm:grid-cols-2">
          <FormField v-model="formulario.seo_titulo" label="Título para buscadores" :error="errores.seo_titulo" />
          <div>
            <label for="version-robots" class="text-sm font-medium text-slate-700">Indexación</label>
            <select id="version-robots" v-model="formulario.seo_robots" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue">
              <option v-for="opcion in OPCIONES_ROBOTS" :key="opcion.valor" :value="opcion.valor">{{ opcion.etiqueta }}</option>
            </select>
          </div>
        </div>
        <FormField v-model="formulario.seo_descripcion" type="textarea" :rows="2" label="Descripción para buscadores" :error="errores.seo_descripcion" />
        <FormField v-model="formulario.seo_canonical" label="Dirección canónica externa (opcional)" placeholder="https://" :error="errores.seo_canonical" />
        <FormField v-model="formulario.motivo_cambio" type="textarea" :rows="2" label="Motivo del cambio" hint="Queda en el historial de la versión." :error="errores.motivo_cambio" />
      </fieldset>

      <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>
      <BaseButton v-if="puedeEditar && esBorrador(version)" type="submit" :loading="guardando" :disabled="guardando">Guardar la versión</BaseButton>
    </form>

    <div class="space-y-3 border-t border-slate-200 pt-4">
      <h3 class="text-sm font-semibold text-slate-900">Flujo editorial</h3>
      <p v-if="!puedeEditar" class="text-sm text-slate-600">Solo lectura: no tiene permiso para editar páginas.</p>
      <p v-else-if="(version.transiciones_disponibles ?? []).length === 0" class="text-sm text-slate-600">
        No tiene ningún paso disponible para esta versión: depende de su estado y de su rol editorial en esta sección.
      </p>
      <div v-else class="flex flex-wrap gap-2">
        <BaseButton
          v-for="paso in version.transiciones_disponibles"
          :key="paso"
          variant="outline"
          size="sm"
          :aria-pressed="destino === paso"
          @click="elegirPaso(paso)"
        >
          {{ accionDeTransicion(paso) }}
        </BaseButton>
      </div>

      <form v-if="destino !== null" class="space-y-3 rounded-lg bg-slate-50 p-4" @submit.prevent="confirmarPaso">
        <p class="text-sm font-medium text-slate-900">{{ accionDeTransicion(destino) }}</p>
        <div v-if="requiereFecha(destino)">
          <label for="version-programada" class="text-sm font-medium text-slate-700">Fecha y hora de publicación</label>
          <input id="version-programada" v-model="programada" type="datetime-local" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue sm:w-64" :aria-invalid="erroresDelPaso.programada_para ? 'true' : undefined" :aria-describedby="erroresDelPaso.programada_para ? 'version-programada-error' : undefined">
          <p v-if="erroresDelPaso.programada_para" id="version-programada-error" class="mt-1 text-sm text-red-700">{{ erroresDelPaso.programada_para }}</p>
        </div>
        <FormField v-model="motivo" type="textarea" :rows="2" label="Motivo" hint="Algunos cambios de estado lo exigen; si hace falta, el sistema se lo pedirá." :error="erroresDelPaso.motivo ?? erroresDelPaso.estado" />
        <p v-if="errorDelPaso" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errorDelPaso }}</p>
        <div class="flex gap-2">
          <BaseButton type="submit" :loading="pasando" :disabled="pasando">Confirmar</BaseButton>
          <BaseButton variant="outline" :disabled="pasando" @click="elegirPaso(destino)">Cancelar</BaseButton>
        </div>
      </form>
    </div>
  </section>
</template>
