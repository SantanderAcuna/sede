<script setup lang="ts">
/**
 * El formulario de un ítem de menú: texto, destino, ítem padre, posición y visibilidad.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeItem`). Un ítem lleva a una dirección
 * o solo agrupa a otros (sin enlace). Los padres posibles ya vienen filtrados: no se ofrece el propio ítem, su rama ni un
 * padre que dejaría al ítem fuera de la profundidad del menú.
 */
import { ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { primerMensaje } from '../formularios-logica'
import { esquemaDeItem, type FormularioDeItem, type OpcionDePadre, type TipoDeDestino } from '../menus-sitio-logica'

const props = defineProps<{
  inicial: FormularioDeItem
  padres: ReadonlyArray<OpcionDePadre>
  alCrear: boolean
  guardando: boolean
  titulo: string
  erroresDelServidor: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: FormularioDeItem]; cancelar: [] }>()

const intentado = ref(false)

const formulario = useForm({
  defaultValues: { ...props.inicial },
  validators: { onChange: esquemaDeItem, onSubmit: esquemaDeItem },
  onSubmit: ({ value }) => emit('guardar', value),
})

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

/** El error de un campo: primero el del servidor, y el local solo después de tocarlo o de intentar guardar. */
function errorDe(campo: keyof FormularioDeItem, locales: readonly unknown[], tocado: boolean): string {
  const delServidor = props.erroresDelServidor[campo === 'tipo_de_destino' ? 'url_externa' : campo]
  if (delServidor !== undefined && campo !== 'tipo_de_destino') return delServidor
  return intentado.value || tocado ? primerMensaje(locales) : ''
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <!-- `novalidate`: la validación es la del esquema, con mensajes junto a cada campo -->
  <form class="space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h3 class="text-base font-semibold text-text">{{ titulo }}</h3>

    <formulario.Field name="etiqueta">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Texto del ítem"
          required
          :error="errorDe('etiqueta', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <div class="grid gap-4 sm:grid-cols-2">
      <formulario.Field name="tipo_de_destino">
        <template #default="{ field }">
          <div>
            <label for="item-destino" class="text-sm font-medium text-text">A dónde lleva</label>
            <select id="item-destino" :value="field.state.value" :class="CLASE_CAMPO" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value as TipoDeDestino)">
              <option value="direccion">Una dirección o ruta del sitio</option>
              <option value="agrupador">Solo agrupa otros ítems (sin enlace)</option>
            </select>
          </div>
        </template>
      </formulario.Field>

      <formulario.Field name="padre_uuid">
        <template #default="{ field }">
          <div>
            <label for="item-padre" class="text-sm font-medium text-text">Dentro de</label>
            <select id="item-padre" :value="field.state.value" :class="CLASE_CAMPO" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
              <option value="">Nivel principal</option>
              <option v-for="padre in padres" :key="padre.uuid" :value="padre.uuid">{{ padre.etiqueta }}</option>
            </select>
          </div>
        </template>
      </formulario.Field>
    </div>

    <formulario.Subscribe :selector="(estado) => estado.values.tipo_de_destino">
      <template #default="tipo">
        <formulario.Field v-if="tipo === 'direccion'" name="url_externa">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Dirección"
              required
              placeholder="/tramites o https://…"
              :error="errorDe('url_externa', field.state.meta.errors, field.state.meta.isTouched)"
              @update:model-value="(valor) => field.handleChange(String(valor))"
              @blur="field.handleBlur"
            />
          </template>
        </formulario.Field>
      </template>
    </formulario.Subscribe>

    <formulario.Field name="orden">
      <template #default="{ field }">
        <FormField
          :model-value="field.state.value"
          label="Posición (opcional)"
          hint="Déjela vacía para ponerlo al final de sus hermanos."
          :error="errorDe('orden', field.state.meta.errors, field.state.meta.isTouched)"
          @update:model-value="(valor) => field.handleChange(String(valor))"
          @blur="field.handleBlur"
        />
      </template>
    </formulario.Field>

    <div class="flex flex-wrap gap-x-6 gap-y-2">
      <formulario.Field name="abrir_en_otra_ventana">
        <template #default="{ field }">
          <label class="flex items-center gap-2 text-sm text-text">
            <input
              :checked="field.state.value"
              type="checkbox"
              class="h-4 w-4 rounded border-border-strong text-gov-blue focus:ring-gov-blue"
              @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)"
            />
            Abrir en otra ventana
          </label>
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
    </div>

    <p v-if="erroresDelServidor.padre_uuid" class="text-sm text-red-700" role="alert">{{ erroresDelServidor.padre_uuid }}</p>
    <p v-if="erroresDelServidor.item" class="text-sm text-red-700" role="alert">{{ erroresDelServidor.item }}</p>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ alCrear ? 'Agregar el ítem' : 'Guardar el ítem' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
