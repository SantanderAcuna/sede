<script setup lang="ts">
/**
 * Direcciones de una página del CMS.
 *
 * Una página puede tener varias direcciones; la canónica es la que se publica, y las anteriores redirigen a ella (301)
 * para no romper enlaces. La canónica no se elimina: primero se marca otra. Quien no puede editar solo las ve.
 */
import { computed, ref } from 'vue'
import { actualizarRuta, crearRuta, eliminarRuta } from '@/api/cms'
import type { PaginaAdmin, RutaAdmin } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import { IDIOMA_POR_OMISION } from '../paginas-logica'
import { erroresDeValidacion, mensajeDeSlug } from '../pagina-editor-logica'

const props = defineProps<{ pagina: PaginaAdmin; puedeEditar: boolean }>()
const emit = defineEmits<{ cambio: [] }>()

const slug = ref('')
const esCanonica = ref(false)
const creando = ref(false)
/** La dirección cuyo cambio de canónica está en vuelo: mientras tanto sus botones no responden. */
const marcando = ref<string | null>(null)
const error = ref<string | null>(null)
const aviso = ref<string | null>(null)
const errorDeSlug = ref('')

const rutas = computed(() => [...props.pagina.rutas].sort((a, b) => Number(b.es_canonica) - Number(a.es_canonica)))

async function agregar(): Promise<void> {
  errorDeSlug.value = mensajeDeSlug(slug.value)
  if (errorDeSlug.value !== '') return
  creando.value = true
  error.value = null
  aviso.value = null
  try {
    await crearRuta(props.pagina.uuid, { idioma: IDIOMA_POR_OMISION, slug: slug.value.trim(), es_canonica: esCanonica.value })
    aviso.value = 'Dirección agregada.'
    slug.value = ''
    esCanonica.value = false
    emit('cambio')
  } catch (e) {
    errorDeSlug.value = erroresDeValidacion(e).slug ?? ''
    error.value = errorDeSlug.value === '' ? mensajeDeError(e, 'No se pudo agregar la dirección.') : null
  } finally {
    creando.value = false
  }
}

async function marcarCanonica(ruta: RutaAdmin): Promise<void> {
  if (marcando.value !== null) return
  marcando.value = ruta.uuid
  error.value = null
  aviso.value = null
  try {
    await actualizarRuta(ruta.uuid, { idioma: ruta.idioma, slug: ruta.slug, es_canonica: true })
    aviso.value = `«${ruta.slug}» es ahora la dirección canónica.`
    emit('cambio')
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudo cambiar la dirección canónica.')
  } finally {
    marcando.value = null
  }
}

const porEliminar = ref<RutaAdmin | null>(null)
const eliminando = ref(false)
const errorAlEliminar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porEliminar.value !== null,
  set: (abierto) => { if (!abierto) { porEliminar.value = null; errorAlEliminar.value = null } },
})

async function confirmarEliminar(): Promise<void> {
  if (porEliminar.value === null) return
  eliminando.value = true
  errorAlEliminar.value = null
  try {
    await eliminarRuta(porEliminar.value.uuid)
    porEliminar.value = null
    aviso.value = 'Dirección eliminada.'
    emit('cambio')
  } catch (e) {
    errorAlEliminar.value = mensajeDeError(e, 'No se pudo eliminar la dirección.')
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <section aria-labelledby="pagina-rutas" class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <h2 id="pagina-rutas" class="text-base font-semibold text-slate-900">Direcciones</h2>
    <p class="text-sm text-slate-600">
      La dirección canónica es la que se publica. Las demás redirigen a ella, para no romper los enlaces ya compartidos.
    </p>

    <p v-if="rutas.length === 0" class="text-sm text-slate-600">Esta página aún no tiene ninguna dirección.</p>
    <ul v-else class="divide-y divide-slate-200 rounded-lg ring-1 ring-slate-200">
      <li v-for="ruta in rutas" :key="ruta.uuid" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-mono text-sm text-slate-900">/{{ ruta.slug }}</span>
          <BaseBadge v-if="ruta.es_canonica" variant="success" dot>Canónica</BaseBadge>
          <BaseBadge v-else variant="neutral">Redirige a la canónica</BaseBadge>
        </div>
        <div v-if="puedeEditar" class="flex gap-2">
          <BaseButton v-if="!ruta.es_canonica" variant="outline" size="sm" :loading="marcando === ruta.uuid" :disabled="marcando !== null" @click="marcarCanonica(ruta)">Hacer canónica</BaseButton>
          <BaseButton v-if="!ruta.es_canonica" variant="outline" size="sm" @click="porEliminar = ruta">Eliminar</BaseButton>
        </div>
      </li>
    </ul>

    <form v-if="puedeEditar" class="space-y-3" @submit.prevent="agregar">
      <FormField v-model="slug" label="Nueva dirección" placeholder="atencion-ciudadana" hint="Minúsculas sin tildes, números y guiones. Se publica como /direccion." :error="errorDeSlug" />
      <label class="flex items-center gap-2 text-sm text-slate-800">
        <input v-model="esCanonica" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue">
        Hacerla la dirección canónica (las anteriores redirigirán a ella)
      </label>
      <BaseButton type="submit" variant="outline" :loading="creando" :disabled="creando">Agregar dirección</BaseButton>
    </form>

    <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
    <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>

    <ConfirmModal v-model="dialogoAbierto" title="¿Eliminar esta dirección?" confirmar="Sí, eliminar" :cargando="eliminando" :error="errorAlEliminar" @confirmar="confirmarEliminar">
      <p>
        <strong class="font-mono">/{{ porEliminar?.slug }}</strong> dejará de redirigir a la página: quien tenga ese enlace verá un 404.
      </p>
    </ConfirmModal>
  </section>
</template>
