<script setup lang="ts">
/**
 * El contenido de un bloque de galería: título, columnas y una lista de imágenes que se pueden agregar, quitar y ordenar.
 */
import { reactive, watch } from 'vue'
import type { MedioAdmin } from '@/api/medios'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectorDeMedio from '../../medios/SelectorDeMedio.vue'
import type { ContenidoDeGaleria, ItemDeGaleria } from '../bloques-logica'

const props = defineProps<{ modelValue: ContenidoDeGaleria; sitioUuid: string; errores: Record<string, string> }>()
const emit = defineEmits<{ 'update:modelValue': [valor: ContenidoDeGaleria] }>()

const valor = reactive<ContenidoDeGaleria>({ ...props.modelValue, items: props.modelValue.items.map((item) => ({ ...item })) })
watch(valor, () => emit('update:modelValue', { ...valor, items: valor.items.map((item) => ({ ...item })) }), { deep: true })

function agregar(): void {
  valor.items.push({ medio_uuid: '', alt: '', pie: '' })
}

function quitar(indice: number): void {
  valor.items.splice(indice, 1)
}

function mover(indice: number, hacia: -1 | 1): void {
  const destino = indice + hacia
  if (destino < 0 || destino >= valor.items.length) return
  const movida = valor.items[indice] as ItemDeGaleria
  valor.items[indice] = valor.items[destino] as ItemDeGaleria
  valor.items[destino] = movida
}

function alElegir(item: ItemDeGaleria, medio: MedioAdmin | null): void {
  if (medio !== null && item.alt.trim() === '' && medio.alt_defecto !== null) item.alt = medio.alt_defecto
}
</script>

<template>
  <div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-2">
      <FormField v-model="valor.titulo" label="Título de la galería (opcional)" :error="errores.titulo" />
      <FormField v-model="valor.columnas" type="number" label="Columnas (1 a 6)" required :error="errores.columnas" />
    </div>
    <p v-if="errores.items" class="text-sm text-red-700" role="alert">{{ errores.items }}</p>
    <fieldset v-for="(item, indice) in valor.items" :key="indice" class="space-y-3 rounded-lg bg-white p-4 ring-1 ring-slate-200">
      <legend class="px-1 text-sm font-medium text-slate-800">Imagen {{ indice + 1 }}</legend>
      <SelectorDeMedio v-model="item.medio_uuid" :sitio-uuid="sitioUuid" :label="`Imagen ${indice + 1}`" :tipos="['imagen']" :error="errores[`items.${indice}.medio_uuid`]" @elegido="(medio) => alElegir(item, medio)" />
      <FormField v-model="item.alt" label="Texto alternativo" required :error="errores[`items.${indice}.alt`]" />
      <FormField v-model="item.pie" label="Pie (opcional)" />
      <div class="flex flex-wrap gap-2">
        <BaseButton variant="outline" size="sm" :disabled="indice === 0" :aria-label="`Subir la imagen ${indice + 1}`" @click="mover(indice, -1)">Subir</BaseButton>
        <BaseButton variant="outline" size="sm" :disabled="indice === valor.items.length - 1" :aria-label="`Bajar la imagen ${indice + 1}`" @click="mover(indice, 1)">Bajar</BaseButton>
        <BaseButton variant="outline" size="sm" :aria-label="`Quitar la imagen ${indice + 1}`" @click="quitar(indice)">Quitar</BaseButton>
      </div>
    </fieldset>
    <BaseButton variant="outline" size="sm" @click="agregar">Agregar una imagen</BaseButton>
  </div>
</template>
