<script setup lang="ts">
/**
 * Mediateca del sitio (F7.5d): los archivos que las páginas, las noticias y los bloques pueden usar.
 *
 * Lista con búsqueda y filtro por tipo (paginada por el servidor), subida con su ficha y la ficha de cada medio. Quién
 * puede ver, subir o eliminar lo decide el servidor (`archivos.ver`, `archivos.crear`, `archivos.editar`, `archivos.eliminar`); aquí solo se
 * oculta lo que no tendría efecto.
 */
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { listarSitios } from '@/api/cms'
import { listarMedios } from '@/api/medios'
import type { MedioAdmin } from '@/api/medios'
import type { PageMeta } from '@/types/api'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import FichaDeMedio from './medios/FichaDeMedio.vue'
import SubidaDeMedio from './medios/SubidaDeMedio.vue'
import { bytesLegibles, etiquetaDeTipoDeMedio, urlDeVistaPrevia } from './medios-logica'

/**
 * `tipoFijo`: tipo con el que la vista de la Mediateca nace filtrada (`imagen`, `video`, `documento`); vacío en «Todos».
 * `titulo`: nombre de la vista cuando el tipo es fijo.
 */
const props = withDefaults(defineProps<{ tipoFijo?: string; titulo?: string }>(), { tipoFijo: '', titulo: '' })

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('archivos')

const TIPOS = ['imagen', 'documento', 'video', 'audio', 'icono', 'svg']
const POR_PAGINA = 12

const sitioUuid = ref('')
const medios = ref<MedioAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const cargando = ref(true)
const error = ref<string | null>(null)
const busqueda = ref('')
const tipo = ref(props.tipoFijo)
const pagina = ref(1)
const abierto = ref<string | null>(null)

const vacio = computed(() => !cargando.value && error.value === null && medios.value.length === 0)
const hayFiltros = computed(() => busqueda.value.trim() !== '' || (props.tipoFijo === '' && tipo.value !== ''))
const encabezado = computed(() => (props.tipoFijo === '' ? 'Mediateca' : `Mediateca: ${props.titulo}`))
const resumen = ref<HTMLElement | null>(null)

/** El sidebar cambia de vista sin recrear la pantalla: al cambiar el tipo fijo se vuelve a pedir la lista. */
watch(() => props.tipoFijo, (nuevo) => {
  tipo.value = nuevo
  abierto.value = null
  pagina.value = 1
  if (sitioUuid.value !== '') void cargarMedios()
})

let ultimaPeticion = 0
async function cargarMedios(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  error.value = null
  try {
    const recibidos = await listarMedios(sitioUuid.value, { q: busqueda.value.trim(), tipo: tipo.value, pagina: pagina.value, porPagina: POR_PAGINA })
    if (peticion !== ultimaPeticion) return
    medios.value = recibidos.data
    meta.value = recibidos.meta
  } catch (e) {
    if (peticion === ultimaPeticion) error.value = mensajeDeError(e, 'No se pudo cargar la mediateca.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    const sitios = await listarSitios()
    sitioUuid.value = (sitios.find((sitio) => !sitio.es_micrositio) ?? sitios[0])?.uuid ?? ''
    if (sitioUuid.value === '') {
      cargando.value = false
      return
    }
    await cargarMedios()
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudo cargar la mediateca.')
    cargando.value = false
  }
}

onMounted(cargar)

function buscar(): void {
  pagina.value = 1
  void cargarMedios()
}

/** Al cambiar de página el foco pasa al título de la lista, para que se anuncie el cambio y se vea desde arriba. */
async function irA(destino: number): Promise<void> {
  pagina.value = destino
  await cargarMedios()
  await nextTick()
  resumen.value?.focus()
}

function abrirFicha(uuid: string): void {
  abierto.value = uuid
}

async function alCambiar(): Promise<void> {
  await cargarMedios()
}

function alSubirse(): void {
  pagina.value = 1
  void cargarMedios()
}

const formatoDeFecha = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium' })
function fecha(iso: string | null): string {
  return iso === null ? '—' : formatoDeFecha.format(new Date(iso))
}
</script>

<template>
  <div class="space-y-5">
    <header>
      <h1 class="text-xl font-semibold text-text">{{ encabezado }}</h1>
      <p class="mt-1 max-w-2xl text-sm text-text-muted">
        Los archivos del sitio: imágenes, documentos, videos y audio que las páginas, las noticias y los bloques pueden usar.
        Cada imagen lleva su texto alternativo.
      </p>
    </header>

    <p v-if="cargando && sitioUuid === ''" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando la mediateca…</p>
    <div v-else-if="error && sitioUuid === ''" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar la mediateca</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-surface ring-1 ring-border">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, su mediateca aparecerá aquí." />
    </div>

    <div v-else class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_26rem] lg:items-start">
      <aside class="space-y-5 lg:sticky lg:top-4 lg:col-start-2 lg:row-start-1" aria-label="Subida y ficha del archivo">
        <SubidaDeMedio v-if="puedeCrear" v-show="!abierto" :sitio-uuid="sitioUuid" @subido="alSubirse" />
        <FichaDeMedio v-if="abierto" :key="abierto" :uuid="abierto" :puede-editar="puedeEditar" :puede-eliminar="puedeEliminar" @cambio="alCambiar" @cerrar="abierto = null" />
      </aside>

      <section aria-labelledby="medios-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border lg:col-start-1 lg:row-start-1">
        <h2 id="medios-lista" ref="resumen" tabindex="-1" class="text-base font-semibold text-text focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue">Archivos del sitio</h2>

        <form class="flex flex-col gap-3 sm:flex-row sm:items-end" role="search" aria-label="Buscar en la mediateca" @submit.prevent="buscar">
          <div class="flex-1">
            <label for="medios-buscar" class="text-sm font-medium text-text">Buscar</label>
            <input id="medios-buscar" v-model="busqueda" type="search" autocomplete="off" class="mt-1.5 h-11 w-full rounded-lg border border-border-strong px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue" aria-describedby="medios-buscar-ayuda">
            <p id="medios-buscar-ayuda" class="mt-1 text-xs text-text-muted">Por nombre o por texto alternativo.</p>
          </div>
          <div v-if="tipoFijo === ''" class="sm:w-52">
            <label for="medios-tipo" class="text-sm font-medium text-text">Tipo</label>
            <select id="medios-tipo" v-model="tipo" class="mt-1.5 h-11 w-full rounded-lg border border-border-strong px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue" @change="buscar">
              <option value="">Todos</option>
              <option v-for="codigo in TIPOS" :key="codigo" :value="codigo">{{ etiquetaDeTipoDeMedio(codigo) }}</option>
            </select>
          </div>
          <BaseButton type="submit" variant="outline" class="sm:mb-5">Buscar</BaseButton>
        </form>

        <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando…</p>
        <div v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
          <p class="text-sm text-red-800">{{ error }}</p>
          <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarMedios">Reintentar</BaseButton>
        </div>
        <EmptyState v-else-if="vacio" :title="hayFiltros ? 'Ningún archivo coincide' : 'Aún no hay archivos'" :subtitle="hayFiltros ? 'Pruebe con otra búsqueda o quite el filtro.' : 'Los archivos que se suban aparecerán aquí.'" />
        <template v-else>
          <p class="text-sm text-text-muted" aria-live="polite">{{ meta?.total ?? medios.length }} {{ (meta?.total ?? medios.length) === 1 ? 'archivo' : 'archivos' }}</p>
          <ul class="grid gap-3 [grid-template-columns:repeat(auto-fill,minmax(13rem,1fr))]" aria-label="Archivos de la mediateca">
            <li v-for="medio in medios" :key="medio.uuid" class="flex min-w-0 flex-col overflow-hidden rounded-xl border bg-surface" :class="abierto === medio.uuid ? 'border-gov-blue ring-2 ring-gov-blue' : 'border-border'">
              <div class="grid aspect-[4/3] place-items-center bg-surface-alt">
                <img v-if="urlDeVistaPrevia(medio)" :src="urlDeVistaPrevia(medio) ?? undefined" :alt="medio.alt_defecto ?? ''" loading="lazy" class="h-full w-full object-contain">
                <span v-else class="text-sm font-medium text-text-muted" aria-hidden="true">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo) }}</span>
              </div>
              <div class="flex flex-1 flex-col gap-2 p-3">
                <div class="min-w-0">
                  <p class="break-words font-medium text-text">{{ medio.nombre }}</p>
                  <p class="break-all text-xs text-text-muted">{{ medio.archivo.nombre_original }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                  <BaseBadge :variant="medio.es_publico ? 'success' : 'neutral'">{{ medio.es_publico ? 'Público' : 'Privado' }}</BaseBadge>
                  <span class="text-xs text-text-muted">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo) }} · {{ bytesLegibles(medio.archivo.bytes) }} · {{ fecha(medio.created_at) }}</span>
                </div>
                <BaseButton class="mt-auto" variant="outline" size="sm" :aria-label="`Abrir la ficha de ${medio.nombre}`" :aria-expanded="abierto === medio.uuid" @click="abrirFicha(medio.uuid)">Ficha</BaseButton>
              </div>
            </li>
          </ul>
        </template>

        <nav v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3" aria-label="Paginación de la mediateca">
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
          <span class="text-sm text-text-muted">Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} archivos</span>
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
        </nav>
      </section>
    </div>
  </div>
</template>
