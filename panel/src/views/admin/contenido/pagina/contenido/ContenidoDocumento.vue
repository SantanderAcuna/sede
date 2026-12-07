<script setup lang="ts">
/**
 * El contenido de un bloque de documento: el documento de transparencia, el texto del enlace y sus datos.
 *
 * Al elegir un documento toma su título como texto del enlace, y su formato y peso del archivo, si el bloque no los
 * tenía escritos.
 */
import { reactive, watch } from 'vue'
import type { DocumentoPanelItem } from '@/api/documentos'
import FormField from '@/components/base/FormField.vue'
import SelectorDeDocumento from '../SelectorDeDocumento.vue'
import { datosDeDocumento, type ContenidoDeDocumento } from '../bloques-logica'

const props = defineProps<{ modelValue: ContenidoDeDocumento; errores: Record<string, string> }>()
const emit = defineEmits<{ 'update:modelValue': [valor: ContenidoDeDocumento] }>()

const valor = reactive<ContenidoDeDocumento>({ ...props.modelValue })
watch(valor, () => emit('update:modelValue', { ...valor }), { deep: true })

function alElegir(documento: DocumentoPanelItem | null): void {
  if (documento === null) return
  const datos = datosDeDocumento(documento)
  if (valor.etiqueta.trim() === '') valor.etiqueta = datos.etiqueta
  if (valor.formato.trim() === '') valor.formato = datos.formato
  if (valor.peso_bytes.trim() === '') valor.peso_bytes = datos.peso_bytes
}
</script>

<template>
  <div class="space-y-4">
    <SelectorDeDocumento v-model="valor.documento_uuid" label="Documento" :error="errores.documento_uuid" @elegido="alElegir" />
    <FormField v-model="valor.etiqueta" label="Texto del enlace" required :error="errores.etiqueta" />
    <div class="grid gap-4 sm:grid-cols-2">
      <FormField v-model="valor.formato" label="Formato (opcional)" placeholder="pdf" :error="errores.formato" />
      <FormField v-model="valor.peso_bytes" type="number" label="Peso en bytes (opcional)" :error="errores.peso_bytes" />
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-800">
      <input v-model="valor.es_accesible" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue">
      El documento es accesible
    </label>
  </div>
</template>
