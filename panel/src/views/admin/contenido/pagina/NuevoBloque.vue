<script setup lang="ts">
/**
 * El primer paso de agregar un bloque: elegir su tipo y la región de la página donde va.
 *
 * Se construye con TanStack Form y un esquema de Zod (`esquemaDeNuevoBloque`). El botón queda apagado mientras no haya un
 * tipo elegido. Al enviar avisa con el tipo y la región; el formulario del bloque lo abre quien lo contiene.
 */
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import { etiquetaDeRegion, etiquetaDeTipoDeBloque } from '../pagina-editor-logica'
import { REGIONES_PARA_AGREGAR, TIPOS_PARA_AGREGAR, esquemaDeNuevoBloque } from './bloques-logica'

const emit = defineEmits<{ comenzar: [eleccion: { tipo: string; region: string }] }>()

const formulario = useForm({
  defaultValues: { tipo: '', region: 'principal' as string },
  validators: { onSubmit: esquemaDeNuevoBloque },
  onSubmit: ({ value }) => emit('comenzar', value),
})

const CLASE_SELECT = 'mt-1.5 h-10 rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue'
</script>

<template>
  <form class="flex flex-wrap items-end gap-3" aria-label="Agregar un bloque" novalidate @submit.prevent="formulario.handleSubmit()">
    <formulario.Field name="tipo">
      <template #default="{ field }">
        <div>
          <label for="bloque-tipo-nuevo" class="text-sm font-medium text-slate-700">Tipo de bloque</label>
          <select id="bloque-tipo-nuevo" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
            <option value="">Seleccione…</option>
            <option v-for="tipo in TIPOS_PARA_AGREGAR" :key="tipo" :value="tipo">{{ etiquetaDeTipoDeBloque(tipo) }}</option>
          </select>
        </div>
      </template>
    </formulario.Field>
    <formulario.Field name="region">
      <template #default="{ field }">
        <div>
          <label for="bloque-region-nueva" class="text-sm font-medium text-slate-700">Región</label>
          <select id="bloque-region-nueva" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
            <option v-for="region in REGIONES_PARA_AGREGAR" :key="region" :value="region">{{ etiquetaDeRegion(region) }}</option>
          </select>
        </div>
      </template>
    </formulario.Field>
    <formulario.Subscribe :selector="(estado) => estado.values.tipo">
      <template #default="tipo">
        <BaseButton type="submit" variant="outline" :disabled="tipo === ''">Agregar un bloque</BaseButton>
      </template>
    </formulario.Subscribe>
  </form>
</template>
