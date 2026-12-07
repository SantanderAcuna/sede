<script setup lang="ts">
/**
 * Mediateca del sitio (F7.5d): los archivos que las páginas, las noticias y los bloques pueden usar.
 *
 * Lista con búsqueda y filtro por tipo (paginada por el servidor), subida con su ficha y la ficha de cada medio. Quién
 * puede ver, subir o eliminar lo decide el servidor (`archivos.ver`, `archivos.crear`, `archivos.editar`, `archivos.eliminar`); aquí solo se
 * oculta lo que no tendría efecto.
 */
import { computed, onMounted, ref } from 'vue'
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

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('archivos')

const TIPOS = ['imagen', 'documento', 'video', 'audio', 'icono', 'svg']
const POR_PAGINA = 12

const sitioUuid = ref('')
const medios = ref<MedioAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const cargando = ref(true)
const error = ref<string | null>(null)
const busqueda = ref('')
const tipo = ref('')
const pagina = ref(1)
const abierto = ref<string | null>(null)

const vacio = computed(() => !cargando.value && error.value === null && medios.value.length === 0)
const hayFiltros = computed(() => busqueda.value.trim() !== '' || tipo.value !== '')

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

function irA(destino: number): void {
  pagina.value = destino
  void cargarMedios()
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
      <h1 class="text-xl font-semibold text-slate-900">Mediateca</h1>
      <p class="mt-1 max-w-2xl text-sm text-slate-600">
        Los archivos del sitio: imágenes, documentos, videos y audio que las páginas, las noticias y los bloques pueden usar.
        Cada imagen lleva su texto alternativo.
      </p>
    </header>

    <p v-if="cargando && sitioUuid === ''" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200" role="status">Cargando la mediateca…</p>
    <div v-else-if="error && sitioUuid === ''" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar la mediateca</p>
      <p class="mt-1 text-sm text-red-700">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-white ring-1 ring-slate-200">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, su mediateca aparecerá aquí." />
    </div>

    <template v-else>
      <SubidaDeMedio v-if="puedeCrear" :sitio-uuid="sitioUuid" @subido="alSubirse" />

      <FichaDeMedio v-if="abierto" :key="abierto" :uuid="abierto" :puede-editar="puedeEditar" :puede-eliminar="puedeEliminar" @cambio="alCambiar" @cerrar="abierto = null" />

      <section aria-labelledby="medios-lista" class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <h2 id="medios-lista" class="text-base font-semibold text-slate-900">Archivos del sitio</h2>

        <form class="flex flex-col gap-3 sm:flex-row sm:items-end" role="search" aria-label="Buscar en la mediateca" @submit.prevent="buscar">
          <div class="flex-1">
            <label for="medios-buscar" class="text-sm font-medium text-slate-700">Buscar</label>
            <input id="medios-buscar" v-model="busqueda" type="search" autocomplete="off" placeholder="Nombre o texto alternativo" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue">
          </div>
          <div class="sm:w-52">
            <label for="medios-tipo" class="text-sm font-medium text-slate-700">Tipo</label>
            <select id="medios-tipo" v-model="tipo" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue" @change="buscar">
              <option value="">Todos</option>
              <option v-for="codigo in TIPOS" :key="codigo" :value="codigo">{{ etiquetaDeTipoDeMedio(codigo) }}</option>
            </select>
          </div>
          <BaseButton type="submit" variant="outline">Buscar</BaseButton>
        </form>

        <p v-if="cargando" class="text-sm text-slate-600" role="status">Cargando…</p>
        <div v-else-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3" role="alert">
          <p class="text-sm text-red-800">{{ error }}</p>
          <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarMedios">Reintentar</BaseButton>
        </div>
        <EmptyState v-else-if="vacio" :title="hayFiltros ? 'Ningún archivo coincide' : 'Aún no hay archivos'" :subtitle="hayFiltros ? 'Pruebe con otra búsqueda o quite el filtro.' : 'Los archivos que se suban aparecerán aquí.'" />
        <div v-else class="overflow-x-auto">
          <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Archivos de la mediateca</caption>
            <thead class="text-xs uppercase text-slate-600">
              <tr>
                <th scope="col" class="px-3 py-2">Vista previa</th>
                <th scope="col" class="px-3 py-2">Nombre</th>
                <th scope="col" class="px-3 py-2">Tipo</th>
                <th scope="col" class="px-3 py-2">Tamaño</th>
                <th scope="col" class="px-3 py-2">Visibilidad</th>
                <th scope="col" class="px-3 py-2">Subido</th>
                <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr v-for="medio in medios" :key="medio.uuid">
                <td class="px-3 py-2">
                  <img v-if="urlDeVistaPrevia(medio)" :src="urlDeVistaPrevia(medio) ?? undefined" :alt="medio.alt_defecto ?? ''" loading="lazy" class="h-12 w-12 rounded object-contain ring-1 ring-slate-200">
                  <span v-else class="inline-grid h-12 w-12 place-items-center rounded bg-slate-100 text-xs text-slate-600" aria-hidden="true">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo).slice(0, 3) }}</span>
                </td>
                <td class="px-3 py-2"><span class="font-medium text-slate-900">{{ medio.nombre }}</span><br><span class="text-xs text-slate-600">{{ medio.archivo.nombre_original }}</span></td>
                <td class="px-3 py-2 text-slate-700">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo) }}</td>
                <td class="px-3 py-2 text-slate-700">{{ bytesLegibles(medio.archivo.bytes) }}</td>
                <td class="px-3 py-2"><BaseBadge :variant="medio.es_publico ? 'success' : 'neutral'">{{ medio.es_publico ? 'Público' : 'Privado' }}</BaseBadge></td>
                <td class="px-3 py-2 text-slate-700">{{ fecha(medio.created_at) }}</td>
                <td class="px-3 py-2 text-right"><BaseButton variant="outline" size="sm" :aria-label="`Abrir la ficha de ${medio.nombre}`" @click="abrirFicha(medio.uuid)">Ficha</BaseButton></td>
              </tr>
            </tbody>
          </table>
        </div>

        <nav v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3" aria-label="Paginación de la mediateca">
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
          <span class="text-sm text-slate-700">Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} archivos</span>
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
        </nav>
      </section>
    </template>
  </div>
</template>
