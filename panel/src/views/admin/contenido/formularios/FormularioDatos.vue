<script setup lang="ts">
/**
 * Los datos de un formulario del sitio: clave, nombre, ruta de envío, mensajes y si está activo.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeFormulario`). La clave solo se escribe
 * al crear. Los errores que devuelve el servidor llegan por `erroresDelServidor` y salen junto a su campo.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { esquemaDeFormulario, primerMensaje, type ValoresDeFormulario } from '../formularios-logica'

const props = defineProps<{
  inicial: ValoresDeFormulario
  alCrear: boolean
  guardando: boolean
  titulo: string
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: ValoresDeFormulario]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial },
  validators: { onChange: esquemaDeFormulario, onSubmit: esquemaDeFormulario },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof ValoresDeFormulario, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo]
  if (delServidor !== undefined) return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}
</script>

<template>
  <!-- `novalidate`: la validación es la del esquema, con mensajes junto a cada campo; la del navegador bloquearía el envío antes -->
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h2 class="text-base font-semibold text-text">{{ titulo }}</h2>

    <formulario.Field v-if="alCrear" name="clave">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Clave"
          required
          hint="Minúsculas, números, guion y guion bajo. Identifica el formulario y no se cambia después."
          :error="errorDe('clave', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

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

    <formulario.Field name="accion">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Ruta a la que se envía"
          required
          placeholder="/api/v1/contacto"
          hint="Una ruta propia del sitio que responda JSON. El envío es siempre por POST."
          :error="errorDe('accion', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="mensaje_exito">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          type="textarea"
          :rows="2"
          label="Mensaje cuando se envía bien"
          required
          :error="errorDe('mensaje_exito', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="mensaje_error">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          type="textarea"
          :rows="2"
          label="Mensaje cuando falla el envío"
          required
          :error="errorDe('mensaje_error', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="activo">
      <template #default="{ field }">
        <label class="flex items-center gap-2 text-sm text-text">
          <input
            :checked="field.state.value"
            type="checkbox"
            class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
            @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
          />
          Activo (el sitio lo muestra)
        </label>
      </template>
    </formulario.Field>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ alCrear ? 'Crear el formulario' : 'Guardar los datos' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
