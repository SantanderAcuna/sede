<script setup lang="ts">
/**
 * Los filtros de la lista de redirecciones: texto, tipo y estado.
 *
 * Se construye con TanStack Form y un esquema de Zod (`esquemaDeBusqueda`). Cambiar el tipo o el estado busca de inmediato;
 * el texto se busca al enviar.
 */
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import { TIPOS, esquemaDeBusqueda, type FiltrosDeBusqueda } from '../redirecciones-logica'

const emit = defineEmits<{ buscar: [filtros: FiltrosDeBusqueda] }>()

const formulario = useForm({
  defaultValues: { q: '', tipo: '', activa: '' } as FiltrosDeBusqueda,
  validators: { onSubmit: esquemaDeBusqueda },
  onSubmit: ({ value }) => emit('buscar', { ...value, q: value.q.trim() }),
})

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <form class="flex flex-col gap-3 sm:flex-row sm:items-end" role="search" aria-label="Buscar redirecciones" novalidate @submit.prevent="formulario.handleSubmit()">
    <formulario.Field name="q">
      <template #default="{ field }">
        <div class="flex-1">
          <label for="redirecciones-buscar" class="text-sm font-medium text-text">Buscar</label>
          <input
            id="redirecciones-buscar"
            :value="field.state.value"
            type="search"
            autocomplete="off"
            :class="CLASE_CAMPO"
            @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)"
          />
        </div>
      </template>
    </formulario.Field>

    <formulario.Field name="tipo">
      <template #default="{ field }">
        <div class="sm:w-52">
          <label for="redirecciones-tipo" class="text-sm font-medium text-text">Tipo</label>
          <select
            id="redirecciones-tipo"
            :value="field.state.value"
            :class="CLASE_CAMPO"
            @change="
              (evento) => {
                field.handleChange((evento.target as HTMLSelectElement).value as FiltrosDeBusqueda['tipo'])
                void formulario.handleSubmit()
              }
            "
          >
            <option value="">Todos</option>
            <option v-for="opcion in TIPOS" :key="opcion.valor" :value="opcion.valor">{{ opcion.etiqueta }}</option>
          </select>
        </div>
      </template>
    </formulario.Field>

    <formulario.Field name="activa">
      <template #default="{ field }">
        <div class="sm:w-44">
          <label for="redirecciones-activa" class="text-sm font-medium text-text">Estado</label>
          <select
            id="redirecciones-activa"
            :value="field.state.value"
            :class="CLASE_CAMPO"
            @change="
              (evento) => {
                field.handleChange((evento.target as HTMLSelectElement).value as FiltrosDeBusqueda['activa'])
                void formulario.handleSubmit()
              }
            "
          >
            <option value="">Todas</option>
            <option value="1">Activas</option>
            <option value="0">Apagadas</option>
          </select>
        </div>
      </template>
    </formulario.Field>

    <BaseButton type="submit" variant="outline">Buscar</BaseButton>
  </form>
</template>
