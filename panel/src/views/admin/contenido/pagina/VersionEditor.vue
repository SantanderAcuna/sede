<script setup lang="ts">
/**
 * La versión elegida de una página: su título, resumen y SEO, y los pasos del flujo editorial.
 *
 * Solo una versión en borrador se edita. Los pasos que se ofrecen son los que el servidor dice que esta persona puede dar
 * (`transiciones_disponibles`, según el estado y su rol editorial en la sección): el panel no decide quién puede qué.
 * Algunos pasos exigen un motivo (el servidor lo dice al intentarlo) y programar exige una fecha futura.
 */
import { ref, watch } from 'vue'
import { useForm } from '@tanstack/vue-form'
import { toast } from 'vue3-toastify'
import { actualizarVersion, transicionarVersion } from '@/api/cms'
import type { VersionDetalle } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { useErrorDeCampo } from '@/composables/useErrorDeCampo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import { etiquetaDeEstado, variantDeEstado } from '../paginas-logica'
import { OPCIONES_ROBOTS, accionDeTransicion, cuerpoDeVersion, erroresDeValidacion, esBorrador, esquemaDeVersion, fechaLocalAIso, requiereFecha, versionDeFormulario } from '../pagina-editor-logica'
import PasoDeVersion from './PasoDeVersion.vue'

const props = defineProps<{ version: VersionDetalle; puedeEditar: boolean }>()
const emit = defineEmits<{ cambio: [version: VersionDetalle] }>()

const guardando = ref(false)
const errores = ref<Record<string, string>>({})
const { errorDe, marcarIntento, reiniciar } = useErrorDeCampo(() => errores.value)

const formulario = useForm({
  defaultValues: versionDeFormulario(props.version),
  validators: { onChange: esquemaDeVersion, onSubmit: esquemaDeVersion },
  onSubmit: ({ value }) => guardar(value),
})

const destino = ref<string | null>(null)
const pasando = ref(false)
const errorDelPaso = ref<string | null>(null)
const erroresDelPaso = ref<Record<string, string>>({})

// Otra versión: se parte de cero. La misma versión con datos nuevos (tras guardar o pasar de estado): se actualiza el
// formulario con lo que devolvió el servidor.
watch(
  () => props.version.uuid,
  () => {
    destino.value = null
    errores.value = {}
    reiniciar()
    errorDelPaso.value = null
    erroresDelPaso.value = {}
  },
)

watch(
  () => props.version,
  (version) => formulario.reset(versionDeFormulario(version)),
)

const formatoDeFechaYHora = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short' })
function fechaYHora(iso: string | null): string {
  return iso === null ? '—' : formatoDeFechaYHora.format(new Date(iso))
}

async function guardar(valores: ReturnType<typeof versionDeFormulario>): Promise<void> {
  guardando.value = true
  errores.value = {}
  try {
    const guardada = await actualizarVersion(props.version.uuid, cuerpoDeVersion(valores))
    toast.success('Versión guardada.')
    emit('cambio', guardada)
  } catch (e) {
    errores.value = erroresDeValidacion(e)
    toast.error(mensajeDeError(e, 'No se pudo guardar la versión.'), OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
  }
}

function enviar(): void {
  marcarIntento()
  void formulario.handleSubmit()
}

function elegirPaso(codigo: string): void {
  destino.value = destino.value === codigo ? null : codigo
  errorDelPaso.value = null
  erroresDelPaso.value = {}
}

async function confirmarPaso(paso: { motivo: string; programada: string }): Promise<void> {
  if (destino.value === null) return
  const iso = requiereFecha(destino.value) ? fechaLocalAIso(paso.programada) : null
  pasando.value = true
  errorDelPaso.value = null
  erroresDelPaso.value = {}
  try {
    const actualizada = await transicionarVersion(props.version.uuid, {
      estado: destino.value,
      motivo: paso.motivo.trim() === '' ? null : paso.motivo.trim(),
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
      <div v-if="version.publicada_en">
        <dt class="inline font-medium">Publicada:</dt>
        <dd class="inline">{{ fechaYHora(version.publicada_en) }}</dd>
      </div>
      <div v-if="version.programada_para">
        <dt class="inline font-medium">Programada para:</dt>
        <dd class="inline">{{ fechaYHora(version.programada_para) }}</dd>
      </div>
      <div v-if="version.retirado_en">
        <dt class="inline font-medium">Retirada:</dt>
        <dd class="inline">{{ fechaYHora(version.retirado_en) }}</dd>
      </div>
      <div v-if="version.motivo_retiro">
        <dt class="inline font-medium">Motivo del retiro:</dt>
        <dd class="inline">{{ version.motivo_retiro }}</dd>
      </div>
    </dl>

    <p v-if="!esBorrador(version)" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
      Esta versión no está en borrador, así que no se edita. Para cambiar su contenido cree una versión nueva copiando esta.
    </p>

    <form class="space-y-4" novalidate @submit.prevent="enviar">
      <fieldset :disabled="!puedeEditar || !esBorrador(version) || guardando" class="space-y-4">
        <legend class="sr-only">Contenido de la versión</legend>
        <formulario.Field name="titulo">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Título"
              required
              :error="errorDe('titulo', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
        <formulario.Field name="resumen">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              type="textarea"
              :rows="3"
              label="Resumen"
              hint="Aparece bajo el título y es la descripción por omisión."
              :error="errorDe('resumen', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
        <div class="grid gap-4 sm:grid-cols-2">
          <formulario.Field name="seo_titulo">
            <template #default="{ field }">
              <FormField
                :model-value="field.state.value"
                label="Título para buscadores"
                :error="errorDe('seo_titulo', field.state.meta.errors, field.state.meta.isTouched)"
                @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
                @blur="field.handleBlur"
              />
            </template>
          </formulario.Field>
          <formulario.Field name="seo_robots">
            <template #default="{ field }">
              <div>
                <label for="version-robots" class="text-sm font-medium text-slate-700">Indexación</label>
                <select
                  id="version-robots"
                  :value="field.state.value"
                  class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue"
                  @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
                >
                  <option v-for="opcion in OPCIONES_ROBOTS" :key="opcion.valor" :value="opcion.valor">{{ opcion.etiqueta }}</option>
                </select>
              </div>
            </template>
          </formulario.Field>
        </div>
        <formulario.Field name="seo_descripcion">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              type="textarea"
              :rows="2"
              label="Descripción para buscadores"
              :error="errorDe('seo_descripcion', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
        <formulario.Field name="seo_canonical">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Dirección canónica externa (opcional)"
              placeholder="https://"
              :error="errorDe('seo_canonical', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
        <formulario.Field name="motivo_cambio">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              type="textarea"
              :rows="2"
              label="Motivo del cambio"
              hint="Queda en el historial de la versión."
              :error="errorDe('motivo_cambio', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
      </fieldset>

      <BaseButton v-if="puedeEditar && esBorrador(version)" type="submit" :loading="guardando" :disabled="guardando">Guardar la versión</BaseButton>
    </form>

    <div class="space-y-3 border-t border-slate-200 pt-4">
      <h3 class="text-sm font-semibold text-slate-900">Flujo editorial</h3>
      <p v-if="!puedeEditar" class="text-sm text-slate-600">Solo lectura: no tiene permiso para editar páginas.</p>
      <p v-else-if="(version.transiciones_disponibles ?? []).length === 0" class="text-sm text-slate-600">
        No tiene ningún paso disponible para esta versión: depende de su estado y de su rol editorial en esta sección.
      </p>
      <div v-else class="flex flex-wrap gap-2">
        <BaseButton v-for="paso in version.transiciones_disponibles" :key="paso" variant="outline" size="sm" :aria-pressed="destino === paso" @click="elegirPaso(paso)">
          {{ accionDeTransicion(paso) }}
        </BaseButton>
      </div>

      <PasoDeVersion
        v-if="destino !== null"
        :key="destino"
        :titulo="accionDeTransicion(destino)"
        :programa="requiereFecha(destino)"
        :pasando="pasando"
        :errores-del-servidor="erroresDelPaso"
        :error-del-paso="errorDelPaso"
        @confirmar="confirmarPaso"
        @cancelar="elegirPaso(destino)"
      />
    </div>
  </section>
</template>
