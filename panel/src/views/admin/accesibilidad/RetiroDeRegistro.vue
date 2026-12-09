<script setup lang="ts">
/**
 * El diálogo para retirar una evaluación o un certificado: pide el motivo, que queda como constancia.
 *
 * Se construye con TanStack Form y el motivo se valida con un esquema de Zod (`esquemaDeRetiro`). Si el servidor rechaza el
 * retiro, su mensaje sale dentro del diálogo.
 */
import { ref, watch } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseModal from '@/components/base/BaseModal.vue'
import FormField from '@/components/base/FormField.vue'
import { primerMensaje } from '../contenido/formularios-logica'
import { esquemaDeRetiro } from './accesibilidad-logica'

const abierto = defineModel<boolean>({ required: true })
defineProps<{
  /** Lo que se retira, en una frase: «la evaluación de CC1», «el certificado versión 2». */
  objeto: string | null
  retirando: boolean
  error: string | null
}>()
const emit = defineEmits<{ retirar: [motivo: string] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { motivo: '' },
  validators: { onChange: esquemaDeRetiro, onSubmit: esquemaDeRetiro },
  onSubmit: ({ value }) => emit('retirar', value.motivo.trim()),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

function alCerrar(): void {
  abierto.value = false
}

/** Se cierre como se cierre (cancelar, Esc o un retiro que salió bien), el siguiente diálogo empieza limpio. */
watch(abierto, (esta) => {
  if (esta) return
  formulario.reset()
  intentado.value = false
})
</script>

<template>
  <BaseModal :model-value="abierto" title="¿Retirar este registro?" size="md" @update:model-value="(valor) => (valor ? (abierto = true) : alCerrar())">
    <form v-if="objeto" class="space-y-3" novalidate aria-label="Retirar el registro" @submit.prevent="enviar">
      <p class="text-sm text-text">Se retirará {{ objeto }}. No se borra: queda su motivo como constancia.</p>
      <formulario.Field name="motivo">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            type="textarea"
            :rows="2"
            label="Motivo del retiro"
            required
            :error="intentado || field.state.meta.isTouched ? primerMensaje(field.state.meta.errors) : ''"
            @update:model-value="(valor) => field.handleChange(String(valor))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
      <p v-if="error" class="text-sm text-red-700" role="alert">{{ error }}</p>
      <div class="flex flex-wrap justify-end gap-2">
        <BaseButton variant="outline" :disabled="retirando" @click="alCerrar">Cancelar</BaseButton>
        <BaseButton type="submit" :loading="retirando" :disabled="retirando">Sí, retirar</BaseButton>
      </div>
    </form>
  </BaseModal>
</template>
