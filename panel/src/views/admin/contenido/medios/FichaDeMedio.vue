<script setup lang="ts">
/**
 * La ficha de un medio: sus datos editables, dónde se usa y su retiro.
 *
 * El archivo no se cambia: otro archivo es otro medio. Un medio no se borra: se retira con un motivo (deja de servirse al público,
 * pero la ficha y el archivo se conservan) y se puede reactivar. Un medio en uso no se retira; el servidor lo dice y aquí se
 * muestra su mensaje. Quien no puede editar o retirar ve la ficha sin esos botones.
 */
import { useForm, useStore } from '@tanstack/vue-form'
import { computed, nextTick, onMounted, ref } from 'vue'
import { actualizarMedio, obtenerMedio, reactivarMedio, retirarMedio } from '@/api/medios'
import type { MedioConUsos } from '@/api/medios'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import { toast } from 'vue3-toastify'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import { erroresDeValidacion } from '../pagina-editor-logica'
import { esquemaDeFicha, esquemaDeRetiro, mensajeDeCampo, type FichaDeFormulario } from '../medios-esquemas'
import { bytesLegibles, errorPorAlt, resumenDeVariantes, sinTextoAlternativo, cuerpoDeFicha, etiquetaDeTipoDeMedio, formularioDeFicha, resumenDeUsos, urlDeVistaPrevia } from '../medios-logica'

const props = defineProps<{ uuid: string; puedeEditar: boolean; puedeEliminar: boolean }>()
const emit = defineEmits<{ cambio: []; cerrar: [] }>()

const medio = ref<MedioConUsos | null>(null)
const valoresIniciales: FichaDeFormulario = { nombre: '', alt_defecto: '', es_decorativo: false, credito: '', licencia: '', es_publico: true }
const form = useForm({
  defaultValues: valoresIniciales,
  validators: { onChange: esquemaDeFicha, onSubmit: esquemaDeFicha },
  onSubmit: async ({ value }) => {
    await guardarFicha(value)
  },
})
const altEscrito = useStore(form.store, (estado) => estado.values.alt_defecto)
const esDecorativa = useStore(form.store, (estado) => estado.values.es_decorativo)
const esImagen = computed(() => medio.value?.tipo.codigo === 'imagen')
const cargando = ref(true)
const error = ref<string | null>(null)
const guardando = ref(false)
const errorAlGuardar = ref<string | null>(null)
const aviso = ref<string | null>(null)
const errores = ref<Record<string, string>>({})
const titulo = ref<HTMLElement | null>(null)
const botonGuardar = ref<{ $el: HTMLElement } | null>(null)

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    medio.value = await obtenerMedio(props.uuid)
    form.reset(formularioDeFicha(medio.value))
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudo cargar la ficha.')
  } finally {
    cargando.value = false
  }
}

onMounted(async () => {
  await cargar()
  titulo.value?.focus()
})

/** Al deshabilitarse mientras guarda, el botón pierde el foco; al terminar se le devuelve si lo tenía al empezar. */
async function devolverElFoco(teniaElFoco: boolean): Promise<void> {
  if (!teniaElFoco) return
  await nextTick()
  botonGuardar.value?.$el.focus()
}

async function guardarFicha(valores: FichaDeFormulario): Promise<void> {
  const teniaElFoco = document.activeElement === botonGuardar.value?.$el
  guardando.value = true
  errorAlGuardar.value = null
  aviso.value = null
  errores.value = {}
  const faltaAlt = errorPorAlt(medio.value?.tipo.codigo ?? '', valores.alt_defecto, valores.es_decorativo)
  if (faltaAlt !== '') {
    errores.value = { alt_defecto: faltaAlt }
    errorAlGuardar.value = 'No se pudo guardar la ficha. Revise los campos marcados.'
    guardando.value = false
    return
  }
  try {
    await actualizarMedio(props.uuid, cuerpoDeFicha(valores))
    aviso.value = 'Ficha guardada.'
    toast.success('Ficha guardada.')
    emit('cambio')
  } catch (e) {
    errores.value = erroresDeValidacion(e)
    errorAlGuardar.value = Object.keys(errores.value).length > 0 ? 'No se pudo guardar la ficha. Revise los campos marcados.' : mensajeDeError(e, 'No se pudo guardar la ficha.')
    toast.error(errorAlGuardar.value, OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
    await devolverElFoco(teniaElFoco)
  }
}

const retirando = ref(false)
const enCursoElRetiro = ref(false)
const errorAlRetirar = ref<string | null>(null)
const formRetiro = useForm({
  defaultValues: { motivo_retiro: '' },
  validators: { onSubmit: esquemaDeRetiro },
  onSubmit: async ({ value }) => {
    await retirar(value.motivo_retiro.trim())
  },
})

/** Abre el diálogo con el motivo vacío y sin el error de un intento anterior. */
function pedirMotivo(): void {
  formRetiro.reset()
  errorAlRetirar.value = null
  retirando.value = true
}

async function retirar(motivo: string): Promise<void> {
  enCursoElRetiro.value = true
  errorAlRetirar.value = null
  try {
    const nombre = medio.value?.nombre ?? 'El archivo'
    await retirarMedio(props.uuid, motivo)
    retirando.value = false
    toast.success(`«${nombre}» se retiró de la mediateca. Se puede reactivar.`)
    emit('cambio')
    emit('cerrar')
  } catch (e) {
    errorAlRetirar.value = mensajeDeError(e, 'No se pudo retirar el medio.')
  } finally {
    enCursoElRetiro.value = false
  }
}

const reactivando = ref(false)
const errorAlReactivar = ref<string | null>(null)

async function reactivar(): Promise<void> {
  reactivando.value = true
  errorAlReactivar.value = null
  try {
    await reactivarMedio(props.uuid)
    toast.success(`«${medio.value?.nombre ?? 'El archivo'}» volvió a la mediateca.`)
    emit('cambio')
    await cargar()
  } catch (e) {
    errorAlReactivar.value = mensajeDeError(e, 'No se pudo reactivar el medio.')
  } finally {
    reactivando.value = false
  }
}
</script>

<template>
  <section aria-labelledby="medio-ficha" class="space-y-4 rounded-xl border border-gov-blue/30 bg-slate-50 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="medio-ficha" ref="titulo" tabindex="-1" class="text-base font-semibold text-text focus:outline-none">Ficha del medio</h2>
      <BaseButton class="min-h-11" variant="outline" size="sm" @click="emit('cerrar')">Cerrar la ficha</BaseButton>
    </div>

    <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando la ficha…</p>
    <p v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3 text-sm text-state-red-text" role="alert">{{ error }}</p>

    <template v-else-if="medio">
      <div class="flex flex-wrap gap-4">
        <img v-if="urlDeVistaPrevia(medio)" :src="urlDeVistaPrevia(medio) ?? undefined" :alt="medio.alt_defecto ?? ''" class="h-28 w-28 rounded-lg object-contain ring-1 ring-border" />
        <dl class="grid gap-x-6 gap-y-1 text-sm text-text">
          <div>
            <dt class="inline font-medium">Archivo:</dt>
            <dd class="inline">{{ medio.archivo.nombre_original }}</dd>
          </div>
          <div>
            <dt class="inline font-medium">Tipo:</dt>
            <dd class="inline">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo) }} · {{ medio.archivo.mime }} · {{ bytesLegibles(medio.archivo.bytes) }}</dd>
          </div>
          <div v-if="medio.ancho_px && medio.alto_px">
            <dt class="inline font-medium">Medidas:</dt>
            <dd class="inline">{{ medio.ancho_px }} × {{ medio.alto_px }} px</dd>
          </div>
          <div v-if="medio.archivo.hash_sha256">
            <dt class="inline font-medium">Huella SHA-256:</dt>
            <dd class="inline">
              <code class="break-all font-mono text-xs" data-huella>{{ medio.archivo.hash_sha256 }}</code>
            </dd>
          </div>
          <div>
            <dt class="inline font-medium">Visibilidad:</dt>
            <dd class="inline">
              <BaseBadge :variant="medio.es_publico ? 'success' : 'neutral'">{{ medio.es_publico ? 'Público' : 'Privado' }}</BaseBadge>
            </dd>
          </div>
          <div v-if="esImagen">
            <dt class="inline font-medium">Variantes:</dt>
            <dd class="inline">{{ resumenDeVariantes(medio.variantes ?? []) }}</dd>
          </div>
          <div v-if="sinTextoAlternativo(medio)">
            <dt class="inline font-medium">Accesibilidad:</dt>
            <dd class="inline"><BaseBadge variant="warning">Sin texto alternativo</BaseBadge></dd>
          </div>
          <div>
            <dt class="inline font-medium">Usos:</dt>
            <dd class="inline">{{ resumenDeUsos(medio.usos) }}</dd>
          </div>
        </dl>
      </div>

      <div v-if="medio.retirado_en" class="rounded-lg border border-border-strong bg-surface-alt p-3 text-sm text-text" role="status">
        <p class="font-medium">Este medio está retirado: no se muestra al público.</p>
        <p>Motivo: {{ medio.motivo_retiro }}</p>
        <p v-if="errorAlReactivar" class="mt-2 text-state-red-text" role="alert">{{ errorAlReactivar }}</p>
      </div>

      <form class="space-y-4" novalidate @submit.prevent.stop="form.handleSubmit()">
        <fieldset :disabled="!puedeEditar || guardando" class="space-y-4">
          <legend class="sr-only">Datos del medio</legend>
          <form.Field name="nombre">
            <template #default="{ field }">
              <FormField
                :model-value="field.state.value"
                label="Nombre"
                :error="mensajeDeCampo(field.state.meta.errors) ?? errores.nombre"
                @update:model-value="(valor) => field.handleChange(valor ?? '')"
                @blur="field.handleBlur"
              />
            </template>
          </form.Field>
          <form.Field name="alt_defecto">
            <template #default="{ field }">
              <FormField
                :model-value="field.state.value"
                type="textarea"
                :rows="2"
                label="Texto alternativo"
                :disabled="esImagen && esDecorativa"
                :error="mensajeDeCampo(field.state.meta.errors) ?? errores.alt_defecto"
                @update:model-value="(valor) => field.handleChange(valor ?? '')"
                @blur="field.handleBlur"
              />
            </template>
          </form.Field>
          <form.Field v-if="esImagen" name="es_decorativo">
            <template #default="{ field }">
              <label class="flex items-start gap-2 text-sm text-text">
                <input
                  :checked="field.state.value"
                  type="checkbox"
                  class="mt-0.5 h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
                  aria-describedby="ficha-decorativa-ayuda"
                  @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
                  @blur="field.handleBlur"
                />
                <span
                  >Imagen decorativa
                  <span id="ficha-decorativa-ayuda" class="block text-xs text-text-muted">No aporta información: el lector de pantalla la omite y no lleva texto alternativo.</span></span
                >
              </label>
            </template>
          </form.Field>
          <p
            v-if="esImagen && !esDecorativa && errorPorAlt('imagen', altEscrito, false)"
            class="rounded-lg border border-state-yellow bg-state-yellow-bg p-3 text-sm text-state-yellow-text"
            role="status"
          >
            {{ errorPorAlt('imagen', altEscrito, false) }}
          </p>
          <div class="grid gap-4 sm:grid-cols-2">
            <form.Field name="credito">
              <template #default="{ field }">
                <FormField
                  :model-value="field.state.value"
                  label="Crédito"
                  :error="mensajeDeCampo(field.state.meta.errors) ?? errores.credito"
                  @update:model-value="(valor) => field.handleChange(valor ?? '')"
                  @blur="field.handleBlur"
                />
              </template>
            </form.Field>
            <form.Field name="licencia">
              <template #default="{ field }">
                <FormField
                  :model-value="field.state.value"
                  label="Licencia"
                  :error="mensajeDeCampo(field.state.meta.errors) ?? errores.licencia"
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
                  class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
                  @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
                  @blur="field.handleBlur"
                />
                Público: el sitio puede mostrarlo a la ciudadanía
              </label>
            </template>
          </form.Field>
        </fieldset>

        <p v-if="errorAlGuardar" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3 text-sm text-state-red-text">{{ errorAlGuardar }}</p>
        <p v-if="aviso" class="rounded-lg border border-state-green bg-state-green-bg p-3 text-sm text-state-green-text">{{ aviso }}</p>
        <div class="flex flex-wrap gap-2">
          <BaseButton v-if="puedeEditar" ref="botonGuardar" class="min-h-11" type="submit" :loading="guardando" :disabled="guardando">Guardar la ficha</BaseButton>
          <BaseButton v-if="puedeEliminar && !medio.retirado_en" class="min-h-11" variant="outline" @click="pedirMotivo">Retirar el medio</BaseButton>
          <BaseButton v-if="puedeEliminar && medio.retirado_en" class="min-h-11" variant="outline" :loading="reactivando" :disabled="reactivando" @click="reactivar">Reactivar el medio</BaseButton>
        </div>
        <p v-if="!puedeEditar" class="text-sm text-text-muted">Solo lectura: no tiene permiso para editar la mediateca.</p>
      </form>

      <ConfirmModal v-model="retirando" title="¿Retirar este medio?" confirmar="Sí, retirar" :cargando="enCursoElRetiro" :error="errorAlRetirar" @confirmar="formRetiro.handleSubmit()">
        <p>«{{ medio.nombre }}» deja de mostrarse al público. No se borra: la ficha y el archivo se conservan y se puede reactivar. Si se usa en alguna página o noticia, el sistema no lo permite.</p>
        <formRetiro.Field name="motivo_retiro">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              type="textarea"
              :rows="3"
              label="Motivo del retiro"
              :error="mensajeDeCampo(field.state.meta.errors)"
              @update:model-value="(valor) => field.handleChange(valor ?? '')"
              @blur="field.handleBlur"
            />
          </template>
        </formRetiro.Field>
      </ConfirmModal>
    </template>
  </section>
</template>
