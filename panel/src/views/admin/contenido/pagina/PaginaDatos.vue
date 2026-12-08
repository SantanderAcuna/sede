<script setup lang="ts">
/**
 * Datos de una página del CMS: si está activa, si sale en el mapa del sitio, si exige sesión, si es la portada y su orden.
 *
 * Se construye con TanStack Form y las reglas viven en un esquema de Zod (`esquemaDeDatosDePagina`). La clave, el tipo y el
 * lugar en el árbol no se editan aquí: mover una página cambia las direcciones de todas las que cuelgan de ella. Quien no
 * puede editar ve los valores sin poder tocarlos.
 */
import { ref, watch } from 'vue'
import { useForm } from '@tanstack/vue-form'
import { toast } from 'vue3-toastify'
import { actualizarPagina } from '@/api/cms'
import type { PaginaAdmin } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { useErrorDeCampo } from '@/composables/useErrorDeCampo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import { erroresDeValidacion } from '../pagina-editor-logica'
import { esquemaDeDatosDePagina, valoresDeDatosDePagina } from '../paginas-logica'

const props = defineProps<{ pagina: PaginaAdmin; puedeEditar: boolean }>()
const emit = defineEmits<{ guardada: [pagina: PaginaAdmin] }>()

const guardando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const { errorDe, marcarIntento } = useErrorDeCampo(() => erroresDelServidor.value)

const formulario = useForm({
  defaultValues: valoresDeDatosDePagina(props.pagina),
  validators: { onChange: esquemaDeDatosDePagina, onSubmit: esquemaDeDatosDePagina },
  onSubmit: ({ value }) => guardar(value),
})

watch(
  () => props.pagina,
  (pagina) => formulario.reset(valoresDeDatosDePagina(pagina)),
)

async function guardar(valores: ReturnType<typeof valoresDeDatosDePagina>): Promise<void> {
  guardando.value = true
  erroresDelServidor.value = {}
  try {
    const guardada = await actualizarPagina(props.pagina.uuid, {
      activa: valores.activa,
      visible_mapa_sitio: valores.visible_mapa_sitio,
      requiere_autenticacion: valores.requiere_autenticacion,
      es_inicio: valores.es_inicio,
      orden: Number.parseInt(valores.orden, 10),
    })
    toast.success('Datos de la página guardados.')
    emit('guardada', guardada)
  } catch (e) {
    erroresDelServidor.value = erroresDeValidacion(e)
    toast.error(mensajeDeError(e, 'No se pudieron guardar los datos de la página.'), OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
  }
}

function enviar(): void {
  marcarIntento()
  void formulario.handleSubmit()
}

const CLASE_CASILLA = 'h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue'
</script>

<template>
  <section aria-labelledby="pagina-datos" class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <h2 id="pagina-datos" class="text-base font-semibold text-slate-900">Datos de la página</h2>

    <form class="space-y-4" novalidate @submit.prevent="enviar">
      <fieldset :disabled="!puedeEditar || guardando" class="space-y-3">
        <legend class="sr-only">Opciones de la página</legend>
        <formulario.Field name="activa">
          <template #default="{ field }">
            <label class="flex items-center gap-2 text-sm text-slate-800">
              <input :checked="field.state.value" type="checkbox" :class="CLASE_CASILLA" @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)" />
              Página activa (una página inactiva no se publica)
            </label>
          </template>
        </formulario.Field>
        <formulario.Field name="visible_mapa_sitio">
          <template #default="{ field }">
            <label class="flex items-center gap-2 text-sm text-slate-800">
              <input :checked="field.state.value" type="checkbox" :class="CLASE_CASILLA" @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)" />
              Aparece en el mapa del sitio y en el <code>sitemap.xml</code>
            </label>
          </template>
        </formulario.Field>
        <formulario.Field name="requiere_autenticacion">
          <template #default="{ field }">
            <label class="flex items-center gap-2 text-sm text-slate-800">
              <input :checked="field.state.value" type="checkbox" :class="CLASE_CASILLA" @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)" />
              Exige iniciar sesión para verla
            </label>
          </template>
        </formulario.Field>
        <formulario.Field name="es_inicio">
          <template #default="{ field }">
            <div class="space-y-3">
              <label class="flex items-center gap-2 text-sm text-slate-800">
                <input :checked="field.state.value" type="checkbox" :class="CLASE_CASILLA" @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)" />
                Es la portada del sitio
              </label>
              <p v-if="pagina.es_inicio && !field.state.value" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
                Si guarda así, el sitio quedará sin portada hasta que marque otra página como portada.
              </p>
            </div>
          </template>
        </formulario.Field>
        <formulario.Field name="orden">
          <template #default="{ field }">
            <div class="sm:w-40">
              <FormField
                :model-value="field.state.value"
                type="number"
                label="Orden entre hermanas"
                :error="errorDe('orden', field.state.meta.errors, field.state.meta.isTouched)"
                @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
                @blur="field.handleBlur"
              />
            </div>
          </template>
        </formulario.Field>
      </fieldset>

      <BaseButton v-if="puedeEditar" type="submit" :loading="guardando" :disabled="guardando">Guardar los datos</BaseButton>
      <p v-else class="text-sm text-slate-600">Solo lectura: no tiene permiso para editar páginas.</p>
    </form>
  </section>
</template>
