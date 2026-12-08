<script setup lang="ts">
/**
 * El contenido de un bloque de video: un archivo de la mediateca o una dirección externa, más sus ayudas de
 * accesibilidad (subtítulos, audiodescripción, guion y lengua de señas).
 */
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectorDeMedio from '../../medios/SelectorDeMedio.vue'
import { computed, reactive, watch } from 'vue'
import { avisosDeVideo, PROVEEDORES_DE_VIDEO, type ContenidoDeVideo } from '../bloques-logica'

const props = defineProps<{ modelValue: ContenidoDeVideo; sitioUuid: string; errores: Record<string, string> }>()
const emit = defineEmits<{ 'update:modelValue': [valor: ContenidoDeVideo] }>()

const valor = reactive<ContenidoDeVideo>({ ...props.modelValue })
watch(valor, () => emit('update:modelValue', { ...valor }), { deep: true })

const avisos = computed(() => avisosDeVideo(valor))

const CLASE_CASILLA = 'h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue'
</script>

<template>
  <div class="space-y-4">
    <p v-if="errores.origen" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errores.origen }}</p>
    <SelectorDeMedio v-model="valor.medio_uuid" :sitio-uuid="sitioUuid" label="Archivo de video" :tipos="['video']" :error="errores.medio_uuid" />
    <BaseButton v-if="valor.medio_uuid !== ''" variant="outline" size="sm" @click="valor.medio_uuid = ''">Quitar el archivo y usar una dirección externa</BaseButton>
    <FormField v-model="valor.url_externa" label="Dirección externa (si no hay archivo)" placeholder="https://www.youtube.com/embed/…" :error="errores.url_externa" />
    <div class="sm:w-64">
      <label for="video-proveedor" class="text-sm font-medium text-slate-700">Proveedor</label>
      <select
        id="video-proveedor"
        v-model="valor.proveedor"
        class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue"
      >
        <option v-for="proveedor in PROVEEDORES_DE_VIDEO" :key="proveedor.valor" :value="proveedor.valor">{{ proveedor.etiqueta }}</option>
      </select>
    </div>

    <fieldset class="space-y-3 rounded-lg bg-white p-4 ring-1 ring-slate-200">
      <legend class="px-1 text-sm font-medium text-slate-800">Accesibilidad</legend>
      <label class="flex items-center gap-2 text-sm text-slate-800">
        <input v-model="valor.tiene_subtitulos" type="checkbox" :class="CLASE_CASILLA" />
        Tiene subtítulos
      </label>
      <FormField v-if="valor.tiene_subtitulos" v-model="valor.subtitulos_url" label="Dirección de los subtítulos" required :error="errores.subtitulos_url" />
      <label class="flex items-center gap-2 text-sm text-slate-800">
        <input v-model="valor.tiene_audiodescripcion" type="checkbox" :class="CLASE_CASILLA" />
        Tiene audiodescripción
      </label>
      <FormField v-if="valor.tiene_audiodescripcion" v-model="valor.audiodescripcion_url" label="Dirección de la audiodescripción" required :error="errores.audiodescripcion_url" />
      <FormField
        v-model="valor.guion_texto"
        type="textarea"
        :rows="3"
        label="Guion o transcripción"
        :required="!valor.tiene_subtitulos"
        :hint="valor.tiene_subtitulos ? 'Recomendado además de los subtítulos.' : 'Obligatorio si el video no tiene subtítulos.'"
        :error="errores.guion_texto"
      />
      <FormField v-model="valor.lengua_senas_url" label="Video en lengua de señas (opcional)" :error="errores.lengua_senas_url" />
    </fieldset>

    <div v-if="avisos.length > 0" role="status">
      <ul class="space-y-2" aria-label="Avisos de accesibilidad del video">
        <li v-for="aviso in avisos" :key="aviso" class="rounded-lg border border-state-yellow bg-state-yellow-bg p-3 text-sm text-state-yellow-text">{{ aviso }}</li>
      </ul>
    </div>

    <FormField v-model="valor.duracion_seg" type="number" label="Duración en segundos (opcional)" :error="errores.duracion_seg" />
    <p class="text-sm text-slate-700">El video nunca se reproduce solo: quien lo ve decide cuándo empezar (WCAG 1.4.2 y 2.2.2).</p>
  </div>
</template>
