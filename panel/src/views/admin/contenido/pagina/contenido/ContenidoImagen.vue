<script setup lang="ts">
/**
 * El contenido de un bloque de imagen o de portada: el medio, su texto alternativo, el pie y el enlace.
 *
 * Al elegir un medio sin texto alternativo escrito, copia el que la mediateca guarda por defecto. Una imagen decorativa
 * no lleva texto alternativo.
 */
import { reactive, watch } from 'vue'
import type { MedioAdmin } from '@/api/medios'
import FormField from '@/components/base/FormField.vue'
import SelectorDeMedio from '../../medios/SelectorDeMedio.vue'
import type { ContenidoDeImagen } from '../bloques-logica'

const props = defineProps<{ modelValue: ContenidoDeImagen; sitioUuid: string; errores: Record<string, string> }>()
const emit = defineEmits<{ 'update:modelValue': [valor: ContenidoDeImagen] }>()

const valor = reactive<ContenidoDeImagen>({ ...props.modelValue })
watch(valor, () => emit('update:modelValue', { ...valor }), { deep: true })

function alElegir(medio: MedioAdmin | null): void {
  if (medio !== null && valor.alt.trim() === '' && medio.alt_defecto !== null) valor.alt = medio.alt_defecto
}
</script>

<template>
  <div class="space-y-4">
    <SelectorDeMedio v-model="valor.medio_uuid" :sitio-uuid="sitioUuid" label="Imagen" :tipos="['imagen', 'svg', 'icono']" :error="errores.medio_uuid" @elegido="alElegir" />
    <label class="flex items-center gap-2 text-sm text-slate-800">
      <input v-model="valor.es_decorativo" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue">
      Es solo decorativa (los lectores de pantalla la omiten)
    </label>
    <FormField v-if="!valor.es_decorativo" v-model="valor.alt" label="Texto alternativo" required hint="Describa lo que muestra la imagen para quien no la puede ver." :error="errores.alt" />
    <FormField v-model="valor.pie" label="Pie de la imagen (opcional)" :error="errores.pie" />
    <FormField v-model="valor.enlace_url" label="Enlace al hacer clic (opcional)" placeholder="https:// o /ruta" :error="errores.enlace_url" />
  </div>
</template>
