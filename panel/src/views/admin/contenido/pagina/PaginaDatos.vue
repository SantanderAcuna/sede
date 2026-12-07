<script setup lang="ts">
/**
 * Datos de una página del CMS: si está activa, si sale en el mapa del sitio, si exige sesión, si es la portada y su orden.
 *
 * La clave, el tipo y el lugar en el árbol no se editan aquí: mover una página cambia las direcciones de todas las que
 * cuelgan de ella. Quien no puede editar ve los valores sin poder tocarlos.
 */
import { reactive, ref, watch } from 'vue'
import { actualizarPagina } from '@/api/cms'
import type { PaginaAdmin } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { erroresDeValidacion } from '../pagina-editor-logica'

const props = defineProps<{ pagina: PaginaAdmin; puedeEditar: boolean }>()
const emit = defineEmits<{ guardada: [pagina: PaginaAdmin] }>()

const formulario = reactive({ activa: true, visible_mapa_sitio: true, requiere_autenticacion: false, es_inicio: false, orden: '0' })
const guardando = ref(false)
const error = ref<string | null>(null)
const aviso = ref<string | null>(null)
const errores = ref<Record<string, string>>({})

function cargar(pagina: PaginaAdmin): void {
  formulario.activa = pagina.activa
  formulario.visible_mapa_sitio = pagina.visible_mapa_sitio
  formulario.requiere_autenticacion = pagina.requiere_autenticacion
  formulario.es_inicio = pagina.es_inicio
  formulario.orden = String(pagina.orden)
}

watch(() => props.pagina, cargar, { immediate: true })

async function guardar(): Promise<void> {
  guardando.value = true
  error.value = null
  aviso.value = null
  errores.value = {}
  try {
    const guardada = await actualizarPagina(props.pagina.uuid, {
      activa: formulario.activa,
      visible_mapa_sitio: formulario.visible_mapa_sitio,
      requiere_autenticacion: formulario.requiere_autenticacion,
      es_inicio: formulario.es_inicio,
      orden: Number.parseInt(formulario.orden, 10) || 0,
    })
    aviso.value = 'Datos de la página guardados.'
    emit('guardada', guardada)
  } catch (e) {
    errores.value = erroresDeValidacion(e)
    error.value = mensajeDeError(e, 'No se pudieron guardar los datos de la página.')
  } finally {
    guardando.value = false
  }
}

const CLASE_CASILLA = 'h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue'
</script>

<template>
  <section aria-labelledby="pagina-datos" class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <h2 id="pagina-datos" class="text-base font-semibold text-slate-900">Datos de la página</h2>

    <form class="space-y-4" @submit.prevent="guardar">
      <fieldset :disabled="!puedeEditar || guardando" class="space-y-3">
        <legend class="sr-only">Opciones de la página</legend>
        <label class="flex items-center gap-2 text-sm text-slate-800">
          <input v-model="formulario.activa" type="checkbox" :class="CLASE_CASILLA">
          Página activa (una página inactiva no se publica)
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-800">
          <input v-model="formulario.visible_mapa_sitio" type="checkbox" :class="CLASE_CASILLA">
          Aparece en el mapa del sitio y en el <code>sitemap.xml</code>
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-800">
          <input v-model="formulario.requiere_autenticacion" type="checkbox" :class="CLASE_CASILLA">
          Exige iniciar sesión para verla
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-800">
          <input v-model="formulario.es_inicio" type="checkbox" :class="CLASE_CASILLA">
          Es la portada del sitio
        </label>
        <p v-if="pagina.es_inicio && !formulario.es_inicio" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status">
          Si guarda así, el sitio quedará sin portada hasta que marque otra página como portada.
        </p>
        <div class="sm:w-40">
          <FormField v-model="formulario.orden" type="number" label="Orden entre hermanas" :error="errores.orden" />
        </div>
      </fieldset>

      <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>

      <BaseButton v-if="puedeEditar" type="submit" :loading="guardando" :disabled="guardando">Guardar los datos</BaseButton>
      <p v-else class="text-sm text-slate-600">Solo lectura: no tiene permiso para editar páginas.</p>
    </form>
  </section>
</template>
