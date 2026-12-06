<script setup lang="ts">
/** Alta y edición de un documento de transparencia, con archivo o dirección externa. */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { SUBSECCIONES } from '@/config/subsecciones'
import * as apiDocumentos from '@/api/documentos'
import type { DocumentoPanelItem } from '@/api/documentos'
import * as apiReferencias from '@/api/referencias'
import type { Referencias } from '@/api/referencias'
import { dejarAviso } from '../avisos'

const ruta = useRoute()
const enrutador = useRouter()
const uuid = ref<string | null>(typeof ruta.params.uuid === 'string' ? ruta.params.uuid : null)
const esNuevo = computed(() => uuid.value === null)
const { puedeCrear, puedeEditar } = usePermisosDeModulo('documentos')
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)

const referencias = ref<Referencias | null>(null)
const actual = ref<DocumentoPanelItem | null>(null)
const archivo = ref<File | null>(null)
const cargando = ref(true)
const guardando = ref(false)
const error = ref<string | null>(null)
const errores = ref<Record<string, string>>({})

const form = reactive({
  titulo: '',
  descripcion: '',
  tipo_id: '',
  subseccion: '',
  fecha_documento: '',
  url_externa: '',
  formato_abierto: false,
  publicar: true,
})

onMounted(async () => {
  try {
    referencias.value = await apiReferencias.obtener()
    if (uuid.value !== null) {
      const documento = await apiDocumentos.obtener(uuid.value)
      actual.value = documento
      form.titulo = documento.titulo
      form.descripcion = documento.descripcion ?? ''
      form.tipo_id = String(documento.tipo_id)
      form.subseccion = String(documento.subseccion)
      form.fecha_documento = documento.fecha_documento ?? ''
      form.url_externa = documento.url_externa ?? ''
      form.formato_abierto = documento.formato_abierto
      form.publicar = documento.estado === 'publicado'
    }
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo cargar.'
  } finally {
    cargando.value = false
  }
})

function elegirArchivo(evento: Event): void {
  const entrada = evento.target as HTMLInputElement
  archivo.value = entrada.files?.item(0) ?? null
}

function mensajesDeValidacion(e: unknown): Record<string, string> | null {
  const respuesta = e as { response?: { data?: { errors?: Record<string, string[]> } } }
  const detalle = respuesta.response?.data?.errors
  if (detalle === undefined) return null
  return Object.fromEntries(Object.entries(detalle).map(([campo, mensajes]) => [campo, mensajes[0] ?? '']))
}

async function guardar(): Promise<void> {
  guardando.value = true
  errores.value = {}
  error.value = null
  const datos: apiDocumentos.DocumentoEntrada = {
    titulo: form.titulo.trim(),
    descripcion: form.descripcion.trim(),
    tipo_id: Number(form.tipo_id),
    subseccion: Number(form.subseccion),
    fecha_documento: form.fecha_documento,
    formato_abierto: form.formato_abierto,
    url_externa: form.url_externa.trim(),
    archivo: archivo.value,
    publicar: form.publicar,
  }
  try {
    if (uuid.value === null) await apiDocumentos.crear(datos)
    else await apiDocumentos.actualizar(uuid.value, datos)
    dejarAviso(esNuevo.value ? 'Documento creado.' : 'Documento actualizado.')
    await enrutador.push({ name: 'panel.documentos' })
  } catch (e) {
    const detalle = mensajesDeValidacion(e)
    if (detalle !== null) errores.value = detalle
    else error.value = e instanceof Error ? e.message : 'No se pudo guardar.'
  } finally {
    guardando.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-6 pb-24">
    <RouterLink :to="{ name: 'panel.documentos' }" class="text-sm font-medium text-gov-blue hover:underline">← Volver a documentos</RouterLink>
    <h1 class="text-xl font-semibold text-slate-900">{{ esNuevo ? 'Nuevo documento' : 'Editar documento' }}</h1>
    <p v-if="cargando" class="text-sm text-slate-600">Cargando…</p>
    <form v-else class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" @submit.prevent="guardar">
      <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <fieldset :disabled="soloLectura" class="grid gap-4 border-0 p-0 sm:grid-cols-2">
        <FormField v-model="form.titulo" class="sm:col-span-2" label="Título" required :error="errores.titulo" />
        <SelectField
          v-model="form.subseccion"
          label="Subsección"
          required
          :opciones="SUBSECCIONES.map((s) => ({ valor: String(s.numero), etiqueta: s.nombre }))"
          :error="errores.subseccion"
        />
        <SelectField
          v-model="form.tipo_id"
          label="Tipo de documento"
          required
          :opciones="(referencias?.tipos_documento_publicable ?? []).map((t) => ({ valor: String(t.id), etiqueta: t.nombre }))"
          :error="errores.tipo_id"
        />
        <FormField v-model="form.fecha_documento" type="date" label="Fecha del documento" hint="Define la vigencia con la que se filtra." :error="errores.fecha_documento" />
        <div class="flex flex-col gap-1.5">
          <label for="documento-archivo" class="text-sm font-medium text-slate-700">Archivo</label>
          <input id="documento-archivo" type="file" class="text-sm" aria-describedby="documento-archivo-ayuda" @change="elegirArchivo" />
          <p id="documento-archivo-ayuda" class="text-xs text-slate-500">
            <template v-if="actual?.archivo">Archivo actual: {{ actual.archivo.nombre }}. Elija otro solo para reemplazarlo. </template>
            PDF, imagen, Office, OpenDocument, ZIP o RAR de hasta 20 MB.
          </p>
          <p v-if="errores.archivo" class="text-xs text-red-700" role="alert">{{ errores.archivo }}</p>
        </div>
        <FormField
          v-model="form.url_externa"
          class="sm:col-span-2"
          type="text"
          label="Dirección externa"
          hint="Úsela cuando el documento está publicado en otro sitio. Obligatoria si no hay archivo."
          :error="errores.url_externa"
        />
        <FormField v-model="form.descripcion" class="sm:col-span-2" label="Descripción" :error="errores.descripcion" />
        <label class="flex items-center gap-2 text-sm"><input v-model="form.formato_abierto" type="checkbox" /> Está en formato abierto</label>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.publicar" type="checkbox" /> Publicar en el sitio</label>
      </fieldset>
      <div v-if="!soloLectura" class="flex justify-end gap-3">
        <RouterLink :to="{ name: 'panel.documentos' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300">Cancelar</RouterLink>
        <BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton>
      </div>
    </form>
  </div>
</template>
