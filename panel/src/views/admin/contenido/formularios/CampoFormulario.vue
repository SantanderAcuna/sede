<script setup lang="ts">
/**
 * Un campo de un formulario: tipo, nombre técnico, etiqueta, ayuda, si es obligatorio, su validación y, en una selección,
 * sus opciones.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeCampo`). Los errores que devuelve el
 * servidor llegan por `erroresDelServidor` y salen junto a su campo.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { TIPOS_DE_CAMPO, esquemaDeCampo, primerMensaje, type ValoresDeCampo } from '../formularios-logica'

const props = defineProps<{
  inicial: ValoresDeCampo
  alCrear: boolean
  guardando: boolean
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: ValoresDeCampo]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial, opciones: props.inicial.opciones.map((o) => ({ ...o })) },
  validators: { onChange: esquemaDeCampo, onSubmit: esquemaDeCampo },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof ValoresDeCampo, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo]
  if (delServidor !== undefined) return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}

/** El error de una opción vacía; solo se muestra después de intentar guardar. */
function errorDeOpcion(texto: string, mensaje: string): string {
  return intentado.value && texto.trim() === '' ? mensaje : ''
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate :aria-label="alCrear ? 'Nuevo campo' : 'Editar campo'" @submit.prevent="enviar">
    <h3 class="text-base font-semibold text-text">{{ alCrear ? 'Nuevo campo' : 'Editar campo' }}</h3>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="tipo">
        <template #default="{ field }">
          <div>
            <label for="campo-tipo" class="text-sm font-medium text-text">Tipo de campo</label>
            <select
              id="campo-tipo"
              :value="field.state.value"
              :class="CLASE_CAMPO"
              :aria-invalid="errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value as ValoresDeCampo['tipo'])"
            >
              <option v-for="tipo in TIPOS_DE_CAMPO" :key="tipo.valor" :value="tipo.valor">{{ tipo.etiqueta }}</option>
            </select>
            <p v-if="errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="nombre">
        <template #default="{ field }">
          <FormField
            :model-value="field.state.value"
            label="Nombre técnico"
            required
            placeholder="correo_contacto"
            hint="Con este nombre viaja el valor. Minúsculas, números y guion bajo."
            :error="errorDe('nombre', field.state.meta.errors, field.state.meta.isTouched)"
            @update:model-value="(valor) => field.handleChange(String(valor))"
            @blur="field.handleBlur"
          />
        </template>
      </formulario.Field>
    </div>

    <formulario.Field name="etiqueta">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Etiqueta"
          required
          hint="Lo que lee la persona junto al campo."
          :error="errorDe('etiqueta', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="ayuda">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Ayuda (opcional)"
          :error="errorDe('ayuda', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Subscribe :selector="(estado) => estado.values.tipo">
      <template #default="tipo">
        <formulario.Field v-if="tipo === 'seleccion'" name="opciones">
          <template #default="{ field }">
            <fieldset class="space-y-3 rounded-lg bg-surface-alt p-4">
              <legend class="px-1 text-sm font-medium text-text">Opciones de la selección</legend>
              <p v-if="errorDe('opciones', field.state.meta.errors, field.state.meta.isTouched)" class="text-sm text-red-700" role="alert">
                {{ errorDe('opciones', field.state.meta.errors, field.state.meta.isTouched) }}
              </p>
              <div v-for="(opcion, indice) in field.state.value" :key="indice" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-start">
                <FormField
                  :model-value="opcion.valor"
                  :label="`Valor de la opción ${indice + 1}`"
                  :error="errorDeOpcion(opcion.valor, 'Cada opción necesita su valor.')"
                  @update:model-value="(valor) => field.handleChange(field.state.value.map((o, i) => (i === indice ? { ...o, valor: String(valor) } : o)))"
                />
                <FormField
                  :model-value="opcion.etiqueta"
                  :label="`Texto de la opción ${indice + 1}`"
                  :error="errorDeOpcion(opcion.etiqueta, 'Cada opción necesita su texto.')"
                  @update:model-value="(valor) => field.handleChange(field.state.value.map((o, i) => (i === indice ? { ...o, etiqueta: String(valor) } : o)))"
                />
                <BaseButton class="sm:mt-7" variant="outline" size="sm" :aria-label="`Quitar la opción ${indice + 1}`" @click="field.handleChange(field.state.value.filter((_, i) => i !== indice))"
                  >Quitar</BaseButton
                >
              </div>
              <BaseButton variant="outline" size="sm" @click="field.handleChange([...field.state.value, { valor: '', etiqueta: '' }])">Agregar una opción</BaseButton>
            </fieldset>
          </template>
        </formulario.Field>
      </template>
    </formulario.Subscribe>

    <formulario.Field name="requerido">
      <template #default="{ field }">
        <label class="flex items-center gap-2 text-sm text-text">
          <input
            :checked="field.state.value"
            type="checkbox"
            class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
            @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
          />
          Es obligatorio
        </label>
      </template>
    </formulario.Field>

    <details class="rounded-lg bg-surface-alt p-3">
      <summary class="cursor-pointer text-sm font-medium text-text">Validación y valor inicial (opcional)</summary>
      <div class="mt-3 space-y-3">
        <formulario.Field name="patron_validacion">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Patrón de validación"
              placeholder="^[0-9]{6,12}$"
              hint="Una expresión regular. Hasta 200 caracteres; no se admiten grupos que se repiten dentro de otros que se repiten."
              :error="errorDe('patron_validacion', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
        <formulario.Field name="mensaje_error">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Mensaje si el valor no es válido"
              :error="errorDe('mensaje_error', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
        <formulario.Field name="valor_defecto">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Valor inicial"
              hint="En una casilla, «1», «true», «on» o «si» la deja marcada."
              :error="errorDe('valor_defecto', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
      </div>
    </details>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ alCrear ? 'Agregar el campo' : 'Guardar el campo' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
