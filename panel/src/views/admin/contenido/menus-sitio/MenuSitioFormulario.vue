<script setup lang="ts">
/**
 * El formulario de un menú del sitio: clave, nombre, ubicación, profundidad máxima y visibilidad.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeMenu`). La ubicación se elige al
 * crear y no se cambia después. Los errores del servidor llegan por `erroresDelServidor` y salen junto a su campo.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { primerMensaje } from '../formularios-logica'
import { PROFUNDIDAD_MAXIMA, PROFUNDIDAD_MINIMA, UBICACIONES_DE_MENU, esquemaDeMenu, type FormularioDeMenu } from '../menus-sitio-logica'

const props = defineProps<{
  inicial: FormularioDeMenu
  alCrear: boolean
  guardando: boolean
  titulo: string
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: FormularioDeMenu]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial },
  validators: { onChange: esquemaDeMenu, onSubmit: esquemaDeMenu },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof FormularioDeMenu, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo]
  if (delServidor !== undefined) return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}

const CLASE_CAMPO =
  'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue disabled:bg-surface-muted disabled:text-text-muted'
</script>

<template>
  <!-- `novalidate`: la validación es la del esquema, con mensajes junto a cada campo -->
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h2 class="text-base font-semibold text-text">{{ titulo }}</h2>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="nombre">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Nombre"
            required
            :error="errorDe('nombre', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>

      <formulario.Field name="clave">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Clave"
            required
            hint="Minúsculas, números y guiones. Identifica el menú."
            :error="errorDe('clave', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="ubicacion">
        <template #default="{ field }">
          <div>
            <label for="menu-ubicacion" class="text-sm font-medium text-text">Dónde se muestra</label>
            <select
              id="menu-ubicacion"
              :value="field.state.value"
              :disabled="!alCrear"
              :class="CLASE_CAMPO"
              :aria-describedby="alCrear ? undefined : 'menu-ubicacion-ayuda'"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
            >
              <option v-for="ubicacion in UBICACIONES_DE_MENU" :key="ubicacion.codigo" :value="ubicacion.codigo">{{ ubicacion.nombre }}</option>
            </select>
            <p v-if="!alCrear" id="menu-ubicacion-ayuda" class="mt-1 text-xs text-text-muted">La ubicación no se cambia: cree otro menú si la necesita distinta.</p>
            <p v-if="errorDe('ubicacion', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('ubicacion', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="maxima_profundidad">
        <template #default="{ field }">
          <div>
            <label for="menu-profundidad" class="text-sm font-medium text-text">Niveles máximos</label>
            <input
              id="menu-profundidad"
              :value="field.state.value"
              type="number"
              :min="PROFUNDIDAD_MINIMA"
              :max="PROFUNDIDAD_MAXIMA"
              :class="CLASE_CAMPO"
              :aria-invalid="errorDe('maxima_profundidad', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
              @input="(evento) => field.handleChange(Number((evento.target as HTMLInputElement).value))"
              @blur="field.handleBlur"
            />
            <p v-if="errorDe('maxima_profundidad', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('maxima_profundidad', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>
    </div>

    <formulario.Field name="descripcion">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          type="textarea"
          :rows="2"
          label="Descripción (opcional)"
          :error="errorDe('descripcion', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="es_visible">
      <template #default="{ field }">
        <label class="flex items-center gap-2 text-sm text-text">
          <input
            :checked="field.state.value"
            type="checkbox"
            class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
            @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
          />
          Visible en el sitio
        </label>
      </template>
    </formulario.Field>

    <p v-if="erroresDelServidor.menu" class="text-sm text-red-700" role="alert">{{ erroresDelServidor.menu }}</p>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ alCrear ? 'Crear el menú' : 'Guardar el menú' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
