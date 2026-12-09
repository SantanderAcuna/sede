<script setup lang="ts">
/**
 * El formulario del borrador de un certificado de accesibilidad: quién firma, fechas, nivel, dirección del documento y
 * porcentaje de cumplimiento.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeCertificado`). Los errores que devuelve el
 * servidor llegan por `erroresDelServidor` y salen junto a su campo.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { primerMensaje } from '../contenido/formularios-logica'
import { NIVELES_DE_CONFORMIDAD, esquemaDeCertificado, type FormularioDeCertificado } from './accesibilidad-logica'

const props = defineProps<{
  inicial: FormularioDeCertificado
  titulo: string
  guardando: boolean
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: FormularioDeCertificado]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial },
  validators: { onChange: esquemaDeCertificado, onSubmit: esquemaDeCertificado },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof FormularioDeCertificado, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo]
  if (delServidor !== undefined) return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h2 class="text-base font-semibold text-text">{{ titulo }}</h2>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="emisor_nombre">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Nombre de quien firma"
            required
            :error="errorDe('emisor_nombre', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
      <formulario.Field name="emisor_cargo">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Cargo"
            required
            :error="errorDe('emisor_cargo', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
      <formulario.Field name="fecha_emision">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            type="date"
            label="Fecha de emisión"
            required
            :error="errorDe('fecha_emision', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
      <formulario.Field name="vigencia_hasta">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            type="date"
            label="Vigente hasta (opcional)"
            :error="errorDe('vigencia_hasta', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
      <formulario.Field name="nivel_wcag">
        <template #default="{ field }">
          <div>
            <label for="certificado-nivel" class="text-sm font-medium text-text">Nivel WCAG</label>
            <select id="certificado-nivel" :value="field.state.value" :class="CLASE_CAMPO" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
              <option v-for="nivel in NIVELES_DE_CONFORMIDAD" :key="nivel.valor" :value="nivel.valor">{{ nivel.etiqueta }}</option>
            </select>
            <p v-if="errorDe('nivel_wcag', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('nivel_wcag', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="url_certificado">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Dirección del certificado"
            required
            placeholder="https://… o /documentos/…"
            :error="errorDe('url_certificado', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
      <formulario.Field name="porcentaje_cumplimiento">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Porcentaje de cumplimiento (opcional)"
            hint="De 0 a 100, con hasta dos decimales."
            :error="errorDe('porcentaje_cumplimiento', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
    </div>

    <div class="flex flex-wrap justify-end gap-2">
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">Guardar el borrador</BaseButton>
    </div>
  </form>
</template>
