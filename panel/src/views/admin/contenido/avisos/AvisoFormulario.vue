<script setup lang="ts">
/**
 * El formulario de un aviso del sitio: tipo, ubicación, mensaje, destino, vigencia y visibilidad.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeAviso`). Los errores que devuelve el
 * servidor llegan por `erroresDelServidor` y salen junto a su campo.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { primerMensaje } from '../formularios-logica'
import { MAXIMO_DEL_MENSAJE, UBICACIONES, esquemaDeAviso, type FormularioDeAviso } from '../avisos-logica'

const props = defineProps<{
  inicial: FormularioDeAviso
  tipos: ReadonlyArray<{ codigo: string; nombre: string }>
  alCrear: boolean
  guardando: boolean
  titulo: string
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: FormularioDeAviso]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial },
  validators: { onChange: esquemaDeAviso, onSubmit: esquemaDeAviso },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof FormularioDeAviso, locales: readonly unknown[], tocado: boolean): string {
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

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="tipo">
        <template #default="{ field }">
          <div>
            <label for="aviso-tipo" class="text-sm font-medium text-text">Tipo de aviso</label>
            <select
              id="aviso-tipo"
              :value="field.state.value"
              :class="CLASE_CAMPO"
              :aria-invalid="errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
              @blur="field.handleBlur"
            >
              <option value="">Seleccione…</option>
              <option v-for="tipo in tipos" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
            </select>
            <p v-if="errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('tipo', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="ubicacion">
        <template #default="{ field }">
          <div>
            <label for="aviso-ubicacion" class="text-sm font-medium text-text">Dónde se muestra</label>
            <select
              id="aviso-ubicacion"
              :value="field.state.value"
              :class="CLASE_CAMPO"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value as FormularioDeAviso['ubicacion'])"
            >
              <option v-for="ubicacion in UBICACIONES" :key="ubicacion.valor" :value="ubicacion.valor">{{ ubicacion.etiqueta }}</option>
            </select>
            <p v-if="errorDe('ubicacion', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('ubicacion', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>
    </div>

    <formulario.Field name="mensaje">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          type="textarea"
          :rows="3"
          label="Mensaje"
          required
          :hint="`Hasta ${MAXIMO_DEL_MENSAJE} caracteres.`"
          :error="errorDe('mensaje', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <formulario.Field name="url_destino">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Dirección a la que lleva (opcional)"
          placeholder="/tramites o https://…"
          :error="errorDe('url_destino', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="vigente_desde">
        <template #default="{ field }">
          <div>
            <label for="aviso-desde" class="text-sm font-medium text-text">Vigente desde (opcional)</label>
            <input
              id="aviso-desde"
              :value="field.state.value"
              type="datetime-local"
              :class="CLASE_CAMPO"
              :aria-invalid="errorDe('vigente_desde', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
              @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)"
              @blur="field.handleBlur"
            />
            <p v-if="errorDe('vigente_desde', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('vigente_desde', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="vigente_hasta">
        <template #default="{ field }">
          <div>
            <label for="aviso-hasta" class="text-sm font-medium text-text">Vigente hasta (opcional)</label>
            <input
              id="aviso-hasta"
              :value="field.state.value"
              type="datetime-local"
              :class="CLASE_CAMPO"
              :aria-invalid="errorDe('vigente_hasta', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
              @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)"
              @blur="field.handleBlur"
            />
            <p v-if="errorDe('vigente_hasta', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
              {{ errorDe('vigente_hasta', field.state.meta.errors, field.state.meta.isTouched) }}
            </p>
          </div>
        </template>
      </formulario.Field>
    </div>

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

    <p v-if="erroresDelServidor.aviso" class="text-sm text-red-700" role="alert">{{ erroresDelServidor.aviso }}</p>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ alCrear ? 'Crear el aviso' : 'Guardar el aviso' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
