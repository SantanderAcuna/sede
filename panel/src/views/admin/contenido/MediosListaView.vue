<script setup lang="ts">
/**
 * Todos los archivos de la Mediateca del sitio (F7.5d): la lista con búsqueda y filtro por tipo, paginada por el servidor,
 * y la ficha del archivo elegido para editarla o retirarlo.
 *
 * Aquí no se sube nada: se sube desde las vistas por tipo (Imágenes, Documentos), que no repiten esta lista. Quién puede ver,
 * editar o retirar lo decide el servidor (`archivos.ver`, `archivos.editar`, `archivos.eliminar`); aquí solo se oculta lo
 * que no tendría efecto.
 */
import { useForm } from '@tanstack/vue-form'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { listarMedios } from '@/api/medios'
import type { MedioAdmin } from '@/api/medios'
import type { PageMeta } from '@/types/api'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import FichaDeMedio from './medios/FichaDeMedio.vue'
import { useSitioDeMediateca } from './medios/useSitioDeMediateca'
import { esquemaDeBusqueda, mensajeDeCampo, ORDENES_DE_MEDIOS, TIPOS_DE_MEDIO, type BusquedaDeFormulario } from './medios-esquemas'
import { bytesLegibles, etiquetaDeTipoDeMedio, sinTextoAlternativo, urlDeVistaPrevia } from './medios-logica'

const { puedeEditar, puedeEliminar } = usePermisosDeModulo('archivos')
const { sitioUuid, cargando: cargandoSitio, error: errorDeSitio, cargarSitio } = useSitioDeMediateca()

const TAMANOS_DE_PAGINA = [10, 25, 50]
const POR_PAGINA_INICIAL = 10

const medios = ref<MedioAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const cargando = ref(false)
const error = ref<string | null>(null)
/** Los filtros que ya se aplicaron a la lista; lo que se escribe en el formulario solo cuenta al buscar. */
const filtros = ref<BusquedaDeFormulario>({ q: '', tipo: '', orden: 'recientes', estado: 'activos' })
const valoresDeBusqueda: BusquedaDeFormulario = { q: '', tipo: '', orden: 'recientes', estado: 'activos' }
const formularioDeBusqueda = useForm({
  defaultValues: valoresDeBusqueda,
  validators: { onChange: esquemaDeBusqueda, onSubmit: esquemaDeBusqueda },
  onSubmit: ({ value }) => {
    filtros.value = { ...value }
    buscar()
  },
})
const pagina = ref(1)
const porPagina = ref(POR_PAGINA_INICIAL)
const abierto = ref<string | null>(null)
const titulo = ref<HTMLElement | null>(null)

const vacio = computed(() => !cargando.value && error.value === null && medios.value.length === 0)
const hayFiltros = computed(() => filtros.value.q.trim() !== '' || filtros.value.tipo !== '' || filtros.value.estado !== 'activos')
const total = computed(() => meta.value?.total ?? medios.value.length)
const ultimaPagina = computed(() => meta.value?.last_page ?? 1)

let ultimaPeticion = 0
async function cargarMedios(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  error.value = null
  try {
    const recibidos = await listarMedios(sitioUuid.value, {
      q: filtros.value.q.trim(),
      tipo: filtros.value.tipo,
      orden: filtros.value.orden,
      retirados: filtros.value.estado === 'retirados',
      pagina: pagina.value,
      porPagina: porPagina.value,
    })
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
  await cargarSitio()
  if (sitioUuid.value !== '') await cargarMedios()
}

onMounted(cargar)

/** Una búsqueda, un filtro o un tamaño de página nuevos vuelven a la primera página. */
function buscar(): void {
  pagina.value = 1
  void cargarMedios()
}

watch(porPagina, buscar)

/** Al cambiar de página el foco pasa al título de la lista, para que se anuncie el cambio y se vea desde arriba. */
async function irA(destino: number): Promise<void> {
  pagina.value = destino
  await cargarMedios()
  await nextTick()
  titulo.value?.focus()
}

function abrirFicha(uuid: string): void {
  abierto.value = uuid
}

async function alCambiar(): Promise<void> {
  await cargarMedios()
}

const formatoDeFecha = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium' })
function fecha(iso: string | null): string {
  return iso === null ? '—' : formatoDeFecha.format(new Date(iso))
}
</script>

<template>
  <div class="space-y-5">
    <header>
      <h1 class="text-xl font-semibold text-text">Mediateca</h1>
      <p class="mt-1 max-w-2xl text-sm text-text-muted">
        Todos los archivos del sitio: las imágenes y los documentos que las páginas, las noticias y los bloques pueden usar. Para subir archivos nuevos use «Imágenes» o «Documentos».
      </p>
    </header>

    <p v-if="cargandoSitio" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando la mediateca…</p>
    <div v-else-if="errorDeSitio" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-state-red-text">No se pudo cargar la mediateca</p>
      <p class="mt-1 text-sm text-state-red-text">{{ errorDeSitio }}</p>
      <BaseButton class="mt-3 min-h-11" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-surface ring-1 ring-border">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, su mediateca aparecerá aquí." />
    </div>

    <div v-else class="grid gap-5" :class="abierto ? 'lg:grid-cols-[minmax(0,1fr)_26rem] lg:items-start' : ''">
      <aside v-if="abierto" class="max-lg:order-first lg:sticky lg:top-4 lg:col-start-2 lg:row-start-1" aria-label="Ficha del archivo">
        <FichaDeMedio :key="abierto" :uuid="abierto" :puede-editar="puedeEditar" :puede-eliminar="puedeEliminar" @cambio="alCambiar" @cerrar="abierto = null" />
      </aside>

      <section aria-labelledby="medios-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border lg:col-start-1 lg:row-start-1">
        <h2
          id="medios-lista"
          ref="titulo"
          tabindex="-1"
          class="text-base font-semibold text-text focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
        >
          Archivos del sitio
        </h2>

        <form class="flex flex-col gap-3 sm:flex-row sm:items-start" role="search" aria-label="Buscar en la mediateca" novalidate @submit.prevent.stop="formularioDeBusqueda.handleSubmit()">
          <formularioDeBusqueda.Field name="q">
            <template #default="{ field }">
              <div class="flex-1">
                <label for="medios-buscar" class="text-sm font-medium text-text">Buscar</label>
                <input
                  id="medios-buscar"
                  :value="field.state.value"
                  type="search"
                  autocomplete="off"
                  class="mt-1.5 h-11 w-full rounded-lg border border-border-strong px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
                  :aria-invalid="mensajeDeCampo(field.state.meta.errors) ? 'true' : undefined"
                  aria-describedby="medios-buscar-ayuda"
                  @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)"
                  @blur="field.handleBlur"
                />
                <p v-if="mensajeDeCampo(field.state.meta.errors)" class="mt-1 text-xs text-state-red-text" role="alert">{{ mensajeDeCampo(field.state.meta.errors) }}</p>
                <p id="medios-buscar-ayuda" class="mt-1 text-xs text-text-muted">Por nombre o por texto alternativo.</p>
              </div>
            </template>
          </formularioDeBusqueda.Field>
          <formularioDeBusqueda.Field name="tipo">
            <template #default="{ field }">
              <div class="sm:w-52">
                <label for="medios-tipo" class="text-sm font-medium text-text">Tipo</label>
                <select
                  id="medios-tipo"
                  :value="field.state.value"
                  class="mt-1.5 h-11 w-full rounded-lg border border-border-strong px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
                  @change="
                    (evento) => {
                      field.handleChange((evento.target as HTMLSelectElement).value as BusquedaDeFormulario['tipo'])
                      formularioDeBusqueda.handleSubmit()
                    }
                  "
                >
                  <option value="">Todos</option>
                  <option v-for="codigo in TIPOS_DE_MEDIO" :key="codigo" :value="codigo">{{ etiquetaDeTipoDeMedio(codigo) }}</option>
                </select>
              </div>
            </template>
          </formularioDeBusqueda.Field>
          <formularioDeBusqueda.Field name="estado">
            <template #default="{ field }">
              <div class="sm:w-44">
                <label for="medios-estado" class="text-sm font-medium text-text">Mostrar</label>
                <select
                  id="medios-estado"
                  :value="field.state.value"
                  class="mt-1.5 h-11 w-full rounded-lg border border-border-strong px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
                  @change="
                    (evento) => {
                      field.handleChange((evento.target as HTMLSelectElement).value as BusquedaDeFormulario['estado'])
                      formularioDeBusqueda.handleSubmit()
                    }
                  "
                >
                  <option value="activos">Activos</option>
                  <option value="retirados">Retirados</option>
                </select>
              </div>
            </template>
          </formularioDeBusqueda.Field>
          <formularioDeBusqueda.Field name="orden">
            <template #default="{ field }">
              <div class="sm:w-56">
                <label for="medios-orden" class="text-sm font-medium text-text">Ordenar por</label>
                <select
                  id="medios-orden"
                  :value="field.state.value"
                  class="mt-1.5 h-11 w-full rounded-lg border border-border-strong px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
                  @change="
                    (evento) => {
                      field.handleChange((evento.target as HTMLSelectElement).value as BusquedaDeFormulario['orden'])
                      formularioDeBusqueda.handleSubmit()
                    }
                  "
                >
                  <option v-for="orden in ORDENES_DE_MEDIOS" :key="orden.codigo" :value="orden.codigo">{{ orden.etiqueta }}</option>
                </select>
              </div>
            </template>
          </formularioDeBusqueda.Field>
          <BaseButton type="submit" variant="outline" class="min-h-11 sm:mt-[1.625rem]">Buscar</BaseButton>
        </form>

        <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando…</p>
        <div v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
          <p class="text-sm text-state-red-text">{{ error }}</p>
          <BaseButton class="mt-2 min-h-11" variant="outline" size="sm" @click="cargarMedios">Reintentar</BaseButton>
        </div>
        <EmptyState
          v-else-if="vacio"
          :title="hayFiltros ? 'Ningún archivo coincide' : 'Aún no hay archivos'"
          :subtitle="hayFiltros ? 'Pruebe con otra búsqueda o quite el filtro.' : 'Los archivos que se suban aparecerán aquí.'"
        />
        <ul v-else class="divide-y divide-border rounded-xl border border-border" aria-label="Archivos de la mediateca">
          <li v-for="medio in medios" :key="medio.uuid" class="flex flex-wrap items-center gap-3 p-3" :class="abierto === medio.uuid ? 'bg-gov-blue-50' : ''">
            <div class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-surface-alt">
              <img v-if="urlDeVistaPrevia(medio)" :src="urlDeVistaPrevia(medio) ?? undefined" :alt="medio.alt_defecto ?? ''" loading="lazy" class="h-full w-full object-contain" />
              <span v-else class="text-[0.65rem] font-medium uppercase text-text" aria-hidden="true">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo).slice(0, 3) }}</span>
            </div>
            <div class="min-w-0 flex-1 basis-48">
              <p class="break-words font-medium text-text">{{ medio.nombre }}</p>
              <p class="break-all text-xs text-text-muted">{{ medio.archivo.nombre_original }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <BaseBadge :variant="medio.es_publico ? 'success' : 'neutral'">{{ medio.es_publico ? 'Público' : 'Privado' }}</BaseBadge>
              <BaseBadge v-if="medio.retirado_en" variant="neutral">Retirado</BaseBadge>
              <BaseBadge v-if="sinTextoAlternativo(medio)" variant="warning">Sin texto alternativo</BaseBadge>
              <span class="text-xs text-text-muted">{{ etiquetaDeTipoDeMedio(medio.tipo.codigo) }} · {{ bytesLegibles(medio.archivo.bytes) }} · {{ fecha(medio.created_at) }}</span>
            </div>
            <BaseButton class="min-h-11" variant="outline" size="sm" :aria-label="`Editar la ficha de ${medio.nombre}`" :aria-expanded="abierto === medio.uuid" @click="abrirFicha(medio.uuid)"
              >Editar</BaseButton
            >
          </li>
        </ul>

        <nav v-if="meta && !error" class="flex flex-wrap items-center justify-between gap-3" aria-label="Paginación de la mediateca">
          <BaseButton class="min-h-11" variant="outline" size="sm" :disabled="cargando || meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
          <span class="text-sm text-text-muted" aria-live="polite">Página {{ meta.current_page }} de {{ ultimaPagina }} · {{ total }} {{ total === 1 ? 'archivo' : 'archivos' }}</span>
          <BaseButton class="min-h-11" variant="outline" size="sm" :disabled="cargando || meta.current_page >= ultimaPagina" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
          <div class="flex items-center gap-2">
            <label for="medios-por-pagina" class="text-sm text-text-muted">Resultados por página</label>
            <select
              id="medios-por-pagina"
              v-model.number="porPagina"
              class="h-11 rounded-lg border border-border-strong px-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
            >
              <option v-for="tamano in TAMANOS_DE_PAGINA" :key="tamano" :value="tamano">{{ tamano }}</option>
            </select>
          </div>
        </nav>
      </section>
    </div>
  </div>
</template>
