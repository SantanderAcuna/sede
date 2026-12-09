<script setup lang="ts">
/**
 * El formulario para registrar una evaluación de accesibilidad: criterio, dirección evaluada, resultado, nivel, herramienta,
 * hallazgo y fecha.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeEvaluacion`). Los errores que devuelve el
 * servidor llegan por `erroresDelServidor` y salen junto a su campo. El hallazgo es interno: el sitio no lo publica.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import type { CriterioDeAccesibilidad } from '@/api/accesibilidad'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectorDeDocumento from '../contenido/pagina/SelectorDeDocumento.vue'
import { primerMensaje } from '../contenido/formularios-logica'
import { MAXIMO_DEL_HALLAZGO, NIVELES_DE_CONFORMIDAD, esquemaDeEvaluacion, evaluacionVacia, type FormularioDeEvaluacion } from './accesibilidad-logica'

const props = defineProps<{
  criterios: ReadonlyArray<CriterioDeAccesibilidad>
  guardando: boolean
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: FormularioDeEvaluacion]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: evaluacionVacia(),
  validators: { onChange: esquemaDeEvaluacion, onSubmit: esquemaDeEvaluacion },
  onSubmit: ({ value }) => emit('guardar', value),
})

/** Si el criterio no cumple, el nivel no aplica y el campo se deshabilita. */
const cumpleActual = formulario.useStore((estado) => estado.values.cumple)

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof FormularioDeEvaluacion, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo]
  if (delServidor !== undefined) return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate aria-label="Nueva evaluación" @submit.prevent="enviar">
    <h2 class="text-base font-semibold text-text">Nueva evaluación</h2>

    <formulario.Field name="criterio">
      <template #default="{ field }">
        <div>
          <label for="evaluacion-criterio" class="text-sm font-medium text-text">Criterio del Anexo 1<span class="ml-0.5 text-red-500" aria-hidden="true">*</span></label>
          <select
            id="evaluacion-criterio"
            :value="field.state.value"
            :class="CLASE_CAMPO"
            :aria-invalid="errorDe('criterio', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
            @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
            @blur="field.handleBlur"
          >
            <option value="">Seleccione…</option>
            <option v-for="criterio in criterios" :key="criterio.codigo" :value="criterio.codigo">{{ criterio.codigo }} · {{ criterio.nombre }}</option>
          </select>
          <p v-if="errorDe('criterio', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
            {{ errorDe('criterio', field.state.meta.errors, field.state.meta.isTouched) }}
          </p>
        </div>
      </template>
    </formulario.Field>

    <formulario.Field name="url_evaluada">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Dirección evaluada"
          required
          placeholder="/transparencia o https://…"
          :error="errorDe('url_evaluada', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <div class="grid gap-4 sm:grid-cols-3">
      <formulario.Field name="cumple">
        <template #default="{ field }">
          <div>
            <label for="evaluacion-cumple" class="text-sm font-medium text-text">Resultado</label>
            <select
              id="evaluacion-cumple"
              :value="field.state.value"
              :class="CLASE_CAMPO"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value as FormularioDeEvaluacion['cumple'])"
            >
              <option value="si">Cumple</option>
              <option value="no">No cumple</option>
            </select>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="nivel_conformidad">
        <template #default="{ field }">
          <div>
            <label for="evaluacion-nivel" class="text-sm font-medium text-text">Nivel de conformidad</label>
            <select
              id="evaluacion-nivel"
              :value="field.state.value"
              :class="CLASE_CAMPO"
              :disabled="cumpleActual === 'no'"
              :aria-invalid="errorDe('nivel_conformidad', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
            >
              <option v-for="nivel in NIVELES_DE_CONFORMIDAD" :key="nivel.valor" :value="nivel.valor">{{ nivel.etiqueta }}</option>
            </select>
            <p v-if="errorDe('nivel_conformidad', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('nivel_conformidad', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="evaluado_en">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            type="date"
            label="Fecha de la evaluación"
            required
            :error="errorDe('evaluado_en', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
    </div>

    <formulario.Field name="herramienta">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Herramienta usada (opcional)"
          placeholder="axe-core 4.10, NVDA 2025…"
          :error="errorDe('herramienta', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="hallazgo">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          type="textarea"
          :rows="3"
          label="Hallazgo (opcional)"
          :hint="`Es interno: el sitio no lo publica. Hasta ${MAXIMO_DEL_HALLAZGO} caracteres.`"
          :error="errorDe('hallazgo', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="evidencia_documento_uuid">
      <template #default="{ field }">
        <div>
          <SelectorDeDocumento :model-value="field.state.value" label="Evidencia (opcional)" :error="errorDe('evidencia_documento_uuid', field.state.meta.errors, field.state.meta.isTouched)" @update:model-value="(valor) => field.handleChange(valor)" />
          <p class="mt-1 text-sm text-text-muted">El sitio la enlaza junto al criterio, así que debe ser un documento ya publicado y accesible.</p>
        </div>
      </template>
    </formulario.Field>

    <div class="flex flex-wrap justify-end gap-2">
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">Registrar la evaluación</BaseButton>
    </div>
  </form>
</template>
