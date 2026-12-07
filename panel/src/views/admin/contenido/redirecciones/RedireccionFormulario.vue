<script setup lang="ts">
/**
 * El formulario de una redirección del sitio: tipo, dirección anterior (origen), dirección nueva (destino) y si está activa.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeRedireccion`). Una 410 (contenido
 * eliminado) no lleva destino y el campo desaparece. Los errores del servidor (origen repetido, ciclo) llegan por
 * `erroresDelServidor` y salen junto a su campo.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { primerMensaje } from '../formularios-logica'
import { TIPOS, esquemaDeRedireccion, llevaDestino, type FormularioDeRedireccion } from '../redirecciones-logica'

const props = defineProps<{
  inicial: FormularioDeRedireccion
  alCrear: boolean
  guardando: boolean
  titulo: string
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: FormularioDeRedireccion]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial },
  validators: { onChange: esquemaDeRedireccion, onSubmit: esquemaDeRedireccion },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof FormularioDeRedireccion, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo]
  if (delServidor !== undefined) return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <!-- `novalidate`: la validación es la del esquema, con mensajes junto a cada campo; la del navegador bloquearía el envío antes -->
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h2 class="text-base font-semibold text-text">{{ titulo }}</h2>

    <formulario.Field name="tipo">
      <template #default="{ field }">
        <div>
          <label for="redireccion-tipo" class="text-sm font-medium text-text">Tipo de redirección</label>
          <select
            id="redireccion-tipo"
            :value="field.state.value"
            :class="CLASE_CAMPO"
            aria-describedby="redireccion-tipo-ayuda"
            :aria-invalid="errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
            @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value as FormularioDeRedireccion['tipo'])"
          >
            <option v-for="opcion in TIPOS" :key="opcion.valor" :value="opcion.valor">{{ opcion.etiqueta }}</option>
          </select>
          <p id="redireccion-tipo-ayuda" class="mt-1 text-xs text-text-muted">{{ TIPOS.find((t) => t.valor === field.state.value)?.ayuda }}</p>
          <p v-if="errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
            {{ errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched) }}
          </p>
        </div>
      </template>
    </formulario.Field>

    <formulario.Field name="origen">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Dirección anterior (origen)"
          required
          placeholder="/pagina-vieja"
          hint="Una ruta del sitio que empiece por «/», sin «?» ni «#»."
          :error="errorDe('origen', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Subscribe :selector="(estado) => estado.values.tipo">
      <template #default="tipo">
        <formulario.Field v-if="llevaDestino(tipo)" name="destino">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Dirección nueva (destino)"
              required
              placeholder="/pagina-nueva o https://…"
              :error="errorDe('destino', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
      </template>
    </formulario.Subscribe>

    <formulario.Field name="es_activa">
      <template #default="{ field }">
        <label class="flex items-center gap-2 text-sm text-text">
          <input
            :checked="field.state.value"
            type="checkbox"
            class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
            @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
          />
          Activa (el sitio la aplica)
        </label>
      </template>
    </formulario.Field>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ alCrear ? 'Crear la redirección' : 'Guardar la redirección' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
