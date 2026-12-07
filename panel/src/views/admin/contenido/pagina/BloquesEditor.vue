<script setup lang="ts">
/**
 * Los bloques de la versión elegida, por región: lista, alta, edición, borrado y orden (F7.5c2, tipos sin medios).
 *
 * Solo una versión en borrador se edita, y solo quien tiene `paginas.editar`; el servidor lo vuelve a decidir (y exige el
 * rol editorial). Los tipos de medios, documentos y formularios se listan y se pueden mover o eliminar, pero su edición
 * llega en un corte posterior.
 */
import { computed, onMounted, ref, watch } from 'vue'
import {
  actualizarBloque,
  crearBloque,
  eliminarBloque,
  listarBloques,
  listarPaginas,
  obtenerCatalogosDeBloques,
  ordenarBloques,
} from '@/api/cms'
import type { CatalogosDeBloques, PaginaAdmin } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import { etiquetaDeRegion, etiquetaDeTipoDeBloque } from '../pagina-editor-logica'
import BloqueFormulario, { type ValoresDeBloque } from './BloqueFormulario.vue'
import {
  type BloqueDetalle,
  TIPOS_PARA_AGREGAR,
  agruparPorRegion,
  contenidoDeFormulario,
  contenidoInicial,
  cuerpoDeBloque,
  erroresDeBloque,
  esEditable,
  moverEnRegion,
  resumenDeBloque,
} from './bloques-logica'

const props = defineProps<{ versionUuid: string; sitioUuid: string; editable: boolean }>()

const bloques = ref<BloqueDetalle[]>([])
const catalogos = ref<CatalogosDeBloques | null>(null)
const paginas = ref<PaginaAdmin[]>([])
const cargando = ref(true)
const error = ref<string | null>(null)
const aviso = ref<string | null>(null)
const ocupado = ref(false)

const grupos = computed(() => agruparPorRegion(bloques.value))

let ultimaPeticion = 0
async function cargar(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  error.value = null
  try {
    const recibidos = await listarBloques(props.versionUuid)
    if (peticion === ultimaPeticion) bloques.value = recibidos
  } catch (e) {
    if (peticion === ultimaPeticion) error.value = mensajeDeError(e, 'No se pudieron cargar los bloques.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

/** Los catálogos y las páginas solo hacen falta para editar; si no se pueden leer, el editor lo dice y sigue. */
const errorDeApoyo = ref<string | null>(null)
async function cargarApoyo(): Promise<void> {
  if (!props.editable || catalogos.value !== null) return
  errorDeApoyo.value = null
  try {
    const [cat, pags] = await Promise.all([obtenerCatalogosDeBloques(), listarPaginas(props.sitioUuid)])
    catalogos.value = cat
    paginas.value = pags
  } catch (e) {
    errorDeApoyo.value = mensajeDeError(e, 'No se pudieron cargar los tipos de aviso y de enlace ni las páginas del sitio.')
  }
}

watch(() => props.versionUuid, () => { cancelar(); void cargar() })
watch(() => props.editable, () => { void cargarApoyo() })
onMounted(() => { void cargar(); void cargarApoyo() })

// ── Alta y edición ────────────────────────────────────────────────────────────
interface Edicion {
  modo: 'crear' | 'editar'
  tipo: string
  bloque: BloqueDetalle | null
  inicial: ValoresDeBloque
}

const edicion = ref<Edicion | null>(null)
const tipoNuevo = ref('')
const regionNueva = ref('principal')
const guardando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const errorAlGuardar = ref<string | null>(null)

function cancelar(): void {
  edicion.value = null
  erroresDelServidor.value = {}
  errorAlGuardar.value = null
}

function comenzarAlta(): void {
  if (tipoNuevo.value === '') return
  aviso.value = null
  erroresDelServidor.value = {}
  errorAlGuardar.value = null
  edicion.value = {
    modo: 'crear',
    tipo: tipoNuevo.value,
    bloque: null,
    inicial: { region: regionNueva.value, comunes: { visible: true, clase_css: '', ancla: '' }, contenido: contenidoInicial(tipoNuevo.value) },
  }
}

function comenzarEdicion(bloque: BloqueDetalle): void {
  aviso.value = null
  erroresDelServidor.value = {}
  errorAlGuardar.value = null
  edicion.value = {
    modo: 'editar',
    tipo: bloque.tipo,
    bloque,
    inicial: {
      region: bloque.region,
      comunes: { visible: bloque.visible, clase_css: bloque.clase_css ?? '', ancla: bloque.ancla ?? '' },
      contenido: contenidoDeFormulario(bloque.tipo, bloque.contenido),
    },
  }
}

async function guardar(valores: ValoresDeBloque): Promise<void> {
  if (edicion.value === null) return
  const actual = edicion.value
  guardando.value = true
  erroresDelServidor.value = {}
  errorAlGuardar.value = null
  try {
    if (actual.modo === 'crear') {
      await crearBloque(props.versionUuid, cuerpoDeBloque(actual.tipo, valores.region, valores.contenido, valores.comunes, null))
      aviso.value = 'Bloque agregado.'
    } else if (actual.bloque !== null) {
      const cuerpo = cuerpoDeBloque(actual.tipo, valores.region, valores.contenido, valores.comunes, null, false)
      // La región solo viaja si cambió: moverlo a otra región es otra operación para el servidor.
      if (valores.region === actual.bloque.region) delete cuerpo.region
      await actualizarBloque(actual.bloque.uuid, cuerpo)
      aviso.value = 'Bloque guardado.'
    }
    edicion.value = null
    await cargar()
  } catch (e) {
    erroresDelServidor.value = erroresDeBloque(e)
    errorAlGuardar.value = Object.keys(erroresDelServidor.value).length > 0 ? null : mensajeDeError(e, 'No se pudo guardar el bloque.')
  } finally {
    guardando.value = false
  }
}

// ── Orden ─────────────────────────────────────────────────────────────────────
async function mover(bloque: BloqueDetalle, direccion: 'subir' | 'bajar'): Promise<void> {
  if (ocupado.value) return
  const delGrupo = grupos.value.find((grupo) => grupo.region === bloque.region)?.bloques.map((b) => b.uuid) ?? []
  const nuevo = moverEnRegion(delGrupo, bloque.uuid, direccion)
  if (nuevo === null) return
  ocupado.value = true
  error.value = null
  aviso.value = null
  try {
    await ordenarBloques(props.versionUuid, bloque.region, nuevo)
    aviso.value = 'Orden guardado.'
    await cargar()
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudo cambiar el orden.')
  } finally {
    ocupado.value = false
  }
}

// ── Borrado ───────────────────────────────────────────────────────────────────
const porEliminar = ref<BloqueDetalle | null>(null)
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
    await eliminarBloque(porEliminar.value.uuid)
    porEliminar.value = null
    aviso.value = 'Bloque eliminado.'
    await cargar()
  } catch (e) {
    errorAlEliminar.value = mensajeDeError(e, 'No se pudo eliminar el bloque.')
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <section aria-labelledby="pagina-bloques" class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <h2 id="pagina-bloques" class="text-base font-semibold text-slate-900">Bloques de la versión</h2>
    <p v-if="!editable" class="text-sm text-slate-600">
      Los bloques solo se editan en una versión en borrador y con permiso para editar páginas; aquí se listan por región.
    </p>

    <p v-if="cargando" class="text-sm text-slate-600" role="status">Cargando los bloques…</p>
    <p v-else-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
    <p v-else-if="grupos.length === 0" class="text-sm text-slate-600">Esta versión aún no tiene bloques.</p>
    <div v-else class="space-y-4">
      <div v-for="grupo in grupos" :key="grupo.region">
        <h3 class="text-sm font-semibold text-slate-800">{{ etiquetaDeRegion(grupo.region) }}</h3>
        <ol class="mt-1 divide-y divide-slate-200 rounded-lg ring-1 ring-slate-200">
          <li v-for="(bloque, indice) in grupo.bloques" :key="bloque.uuid" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0">
              <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-900">
                {{ etiquetaDeTipoDeBloque(bloque.tipo) }}
                <BaseBadge v-if="!bloque.visible" variant="neutral">Oculto</BaseBadge>
              </p>
              <p class="truncate text-sm text-slate-700">{{ resumenDeBloque(bloque) }}</p>
            </div>
            <div v-if="editable" class="flex flex-wrap gap-2">
              <BaseButton variant="outline" size="sm" :disabled="ocupado || indice === 0" :aria-label="`Subir el bloque ${etiquetaDeTipoDeBloque(bloque.tipo)}: ${resumenDeBloque(bloque)}`" @click="mover(bloque, 'subir')">Subir</BaseButton>
              <BaseButton variant="outline" size="sm" :disabled="ocupado || indice === grupo.bloques.length - 1" :aria-label="`Bajar el bloque ${etiquetaDeTipoDeBloque(bloque.tipo)}: ${resumenDeBloque(bloque)}`" @click="mover(bloque, 'bajar')">Bajar</BaseButton>
              <BaseButton v-if="esEditable(bloque.tipo)" variant="outline" size="sm" :aria-label="`Editar el bloque ${etiquetaDeTipoDeBloque(bloque.tipo)}: ${resumenDeBloque(bloque)}`" @click="comenzarEdicion(bloque)">Editar</BaseButton>
              <BaseButton variant="outline" size="sm" :aria-label="`Eliminar el bloque ${etiquetaDeTipoDeBloque(bloque.tipo)}: ${resumenDeBloque(bloque)}`" @click="porEliminar = bloque">Eliminar</BaseButton>
            </div>
          </li>
        </ol>
      </div>
    </div>

    <p v-if="aviso" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ aviso }}</p>

    <template v-if="editable">
      <p v-if="errorDeApoyo" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
        {{ errorDeApoyo }} <BaseButton variant="outline" size="sm" @click="cargarApoyo">Reintentar</BaseButton>
      </p>

      <BloqueFormulario
        v-if="edicion"
        :key="edicion.bloque?.uuid ?? 'nuevo'"
        :sitio-uuid="sitioUuid"
        :tipo="edicion.tipo"
        :modo="edicion.modo"
        :inicial="edicion.inicial"
        :catalogos="catalogos"
        :paginas="paginas"
        :guardando="guardando"
        :errores="erroresDelServidor"
        @guardar="guardar"
        @cancelar="cancelar"
      />
      <p v-if="errorAlGuardar" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errorAlGuardar }}</p>

      <form v-else-if="!edicion" class="flex flex-wrap items-end gap-3" aria-label="Agregar un bloque" @submit.prevent="comenzarAlta">
        <div>
          <label for="bloque-tipo-nuevo" class="text-sm font-medium text-slate-700">Tipo de bloque</label>
          <select id="bloque-tipo-nuevo" v-model="tipoNuevo" class="mt-1.5 h-10 rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue">
            <option value="">Seleccione…</option>
            <option v-for="tipo in TIPOS_PARA_AGREGAR" :key="tipo" :value="tipo">{{ etiquetaDeTipoDeBloque(tipo) }}</option>
          </select>
        </div>
        <div>
          <label for="bloque-region-nueva" class="text-sm font-medium text-slate-700">Región</label>
          <select id="bloque-region-nueva" v-model="regionNueva" class="mt-1.5 h-10 rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue">
            <option v-for="region in ['hero', 'superior', 'principal', 'lateral', 'inferior', 'pie']" :key="region" :value="region">{{ etiquetaDeRegion(region) }}</option>
          </select>
        </div>
        <BaseButton type="submit" variant="outline" :disabled="tipoNuevo === ''">Agregar un bloque</BaseButton>
      </form>
    </template>

    <ConfirmModal v-model="dialogoAbierto" title="¿Eliminar este bloque?" confirmar="Sí, eliminar" :cargando="eliminando" :error="errorAlEliminar" @confirmar="confirmarEliminar">
      <p>El bloque «{{ porEliminar ? resumenDeBloque(porEliminar) : '' }}» dejará de mostrarse en esta versión de la página.</p>
    </ConfirmModal>
  </section>
</template>
