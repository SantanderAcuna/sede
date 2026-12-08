<script setup lang="ts">
/**
 * El paso del flujo editorial que se está por dar: motivo y, al programar, la fecha y hora de publicación.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDePaso`). Algunos pasos exigen un motivo,
 * pero eso lo dice el servidor al intentarlo y su mensaje sale junto al campo.
 */
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { useErrorDeCampo } from '@/composables/useErrorDeCampo'
import { esquemaDePaso } from '../pagina-editor-logica'

const props = defineProps<{
  titulo: string
  /** ¿El paso exige fecha y hora de publicación (programar)? */
  programa: boolean
  pasando: boolean
  erroresDelServidor: Record<string, string>
  errorDelPaso: string | null
}>()
const emit = defineEmits<{ confirmar: [paso: { motivo: string; programada: string }]; cancelar: [] }>()

const { errorDe, marcarIntento } = useErrorDeCampo(() => props.erroresDelServidor)

const formulario = useForm({
  defaultValues: { motivo: '', programada: '' },
  validators: { onChange: esquemaDePaso(props.programa), onSubmit: esquemaDePaso(props.programa) },
  onSubmit: ({ value }) => emit('confirmar', value),
})

function enviar(): void {
  marcarIntento()
  void formulario.handleSubmit()
}
</script>

<template>
  <form class="space-y-3 rounded-lg bg-slate-50 p-4" novalidate @submit.prevent="enviar">
    <p class="text-sm font-medium text-slate-900">{{ titulo }}</p>
    <formulario.Field v-if="programa" name="programada">
      <template #default="{ field }">
        <div>
          <label for="version-programada" class="text-sm font-medium text-slate-700">Fecha y hora de publicación</label>
          <input
            id="version-programada"
            :value="field.state.value"
            type="datetime-local"
            class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue sm:w-64"
            :aria-invalid="errorDe('programada', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
            :aria-describedby="errorDe('programada', field.state.meta.errors, field.state.meta.isTouched) ? 'version-programada-error' : undefined"
            @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)"
            @blur="field.handleBlur"
          />
          <p v-if="errorDe('programada', field.state.meta.errors, field.state.meta.isTouched)" id="version-programada-error" class="mt-1 text-sm text-red-700">
            {{ errorDe('programada', field.state.meta.errors, field.state.meta.isTouched) }}
          </p>
        </div>
      </template>
    </formulario.Field>
    <formulario.Field name="motivo">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          type="textarea"
          :rows="2"
          label="Motivo"
          hint="Algunos cambios de estado lo exigen; si hace falta, el sistema se lo pedirá."
          :error="erroresDelServidor.motivo ?? erroresDelServidor.estado ?? errorDe('motivo', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>
    <p v-if="errorDelPaso" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errorDelPaso }}</p>
    <div class="flex gap-2">
      <BaseButton type="submit" :loading="pasando" :disabled="pasando">Confirmar</BaseButton>
      <BaseButton variant="outline" :disabled="pasando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
