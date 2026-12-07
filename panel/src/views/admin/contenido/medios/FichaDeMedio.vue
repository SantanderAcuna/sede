<script setup lang="ts">
/**
 * La ficha de un medio: sus datos editables, dónde se usa y su eliminación.
 *
 * El archivo no se cambia: otro archivo es otro medio. Un medio en uso no se elimina; el servidor lo dice y aquí se
 * muestra su mensaje. Quien no puede editar o eliminar ve la ficha sin esos botones.
 */
import { nextTick, onMounted, reactive, ref } from 'vue'
import { actualizarMedio, eliminarMedio, obtenerMedio } from '@/api/medios'
import type { MedioConUsos } from '@/api/medios'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import { toast } from 'vue3-toastify'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import { erroresDeValidacion } from '../pagina-editor-logica'
import { adviertePorAlt, bytesLegibles, cuerpoDeFicha, etiquetaDeTipoDeMedio, formularioDeFicha, resumenDeUsos, urlDeVistaPrevia, type FormularioDeFicha } from '../medios-logica'

const props = defineProps<{ uuid: string; puedeEditar: boolean; puedeEliminar: boolean }>()
const emit = defineEmits<{ cambio: []; cerrar: [] }>()

const medio = ref<MedioConUsos | null>(null)
const formulario = reactive<FormularioDeFicha>({ nombre: '', alt_defecto: '', credito: '', licencia: '', es_publico: true })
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
    Object.assign(formulario, formularioDeFicha(medio.value))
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

async function guardar(): Promise<void> {
  const teniaElFoco = document.activeElement === botonGuardar.value?.$el
  guardando.value = true
  errorAlGuardar.value = null
  aviso.value = null
  errores.value = {}
  try {
    await actualizarMedio(props.uuid, cuerpoDeFicha(formulario))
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

const confirmando = ref(false)
const eliminando = ref(false)
const errorAlEliminar = ref<string | null>(null)

async function eliminar(): Promise<void> {
  eliminando.value = true
  errorAlEliminar.value = null
  try {
    const nombre = medio.value?.nombre ?? 'El archivo'
    await eliminarMedio(props.uuid)
    confirmando.value = false
    toast.success(`«${nombre}» se eliminó de la mediateca.`)
    emit('cambio')
    emit('cerrar')
  } catch (e) {
    errorAlEliminar.value = mensajeDeError(e, 'No se pudo eliminar el medio.')
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <section aria-labelledby="medio-ficha" class="space-y-4 rounded-xl border border-gov-blue/30 bg-slate-50 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="medio-ficha" ref="titulo" tabindex="-1" class="text-base font-semibold text-text focus:outline-none">Ficha del medio</h2>
      <BaseButton variant="outline" size="sm" @click="emit('cerrar')">Cerrar la ficha</BaseButton>
    </div>

    <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando la ficha…</p>
    <p v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3 text-sm text-red-800" role="alert">{{ error }}</p>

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
          <div>
            <dt class="inline font-medium">Visibilidad:</dt>
            <dd class="inline">
              <BaseBadge :variant="medio.es_publico ? 'success' : 'neutral'">{{ medio.es_publico ? 'Público' : 'Privado' }}</BaseBadge>
            </dd>
          </div>
          <div>
            <dt class="inline font-medium">Usos:</dt>
            <dd class="inline">{{ resumenDeUsos(medio.usos) }}</dd>
          </div>
        </dl>
      </div>

      <form class="space-y-4" novalidate @submit.prevent="guardar">
        <fieldset :disabled="!puedeEditar || guardando" class="space-y-4">
          <legend class="sr-only">Datos del medio</legend>
          <FormField v-model="formulario.nombre" label="Nombre" :error="errores.nombre" />
          <FormField v-model="formulario.alt_defecto" type="textarea" :rows="2" label="Texto alternativo" :error="errores.alt_defecto" />
          <p v-if="adviertePorAlt(medio.tipo.codigo, formulario.alt_defecto)" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
            {{ adviertePorAlt(medio.tipo.codigo, formulario.alt_defecto) }}
          </p>
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField v-model="formulario.credito" label="Crédito" :error="errores.credito" />
            <FormField v-model="formulario.licencia" label="Licencia" :error="errores.licencia" />
          </div>
          <label class="flex items-center gap-2 text-sm text-text">
            <input v-model="formulario.es_publico" type="checkbox" class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue" />
            Público: el sitio puede mostrarlo a la ciudadanía
          </label>
        </fieldset>

        <p v-if="errorAlGuardar" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3 text-sm text-red-800">{{ errorAlGuardar }}</p>
        <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ aviso }}</p>
        <div class="flex flex-wrap gap-2">
          <BaseButton v-if="puedeEditar" ref="botonGuardar" type="submit" :loading="guardando" :disabled="guardando">Guardar la ficha</BaseButton>
          <BaseButton v-if="puedeEliminar" variant="outline" @click="confirmando = true">Eliminar el medio</BaseButton>
        </div>
        <p v-if="!puedeEditar" class="text-sm text-text-muted">Solo lectura: no tiene permiso para editar la mediateca.</p>
      </form>

      <ConfirmModal v-model="confirmando" title="¿Eliminar este medio?" confirmar="Sí, eliminar" :cargando="eliminando" :error="errorAlEliminar" @confirmar="eliminar">
        <p>«{{ medio.nombre }}» se elimina de la mediateca. Si se usa en alguna página o noticia, el sistema no lo permite.</p>
      </ConfirmModal>
    </template>
  </section>
</template>
