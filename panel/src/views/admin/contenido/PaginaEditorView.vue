<script setup lang="ts">
/**
 * Editor de una página del CMS (F7.5c1): sus datos, direcciones, versiones y el flujo editorial de la versión elegida.
 *
 * Reúne las cinco partes y se ocupa de cargar y recargar: cada parte guarda lo suyo y avisa. Qué puede hacer cada persona
 * lo decide el servidor (permiso `paginas.editar` y rol editorial por sección); aquí solo se oculta lo que no tendría efecto.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { listarVersiones, obtenerPagina, obtenerVersion } from '@/api/cms'
import type { PaginaAdmin, VersionDetalle } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import BloquesEditor from './pagina/BloquesEditor.vue'
import PaginaDatos from './pagina/PaginaDatos.vue'
import PaginaRutas from './pagina/PaginaRutas.vue'
import PaginaVersiones from './pagina/PaginaVersiones.vue'
import VersionEditor from './pagina/VersionEditor.vue'
import { esBorrador } from './pagina-editor-logica'
import { direccionPublica } from './paginas-logica'

const ruta = useRoute()
const { puedeEditar } = usePermisosDeModulo('paginas')

const pagina = ref<PaginaAdmin | null>(null)
const versiones = ref<VersionDetalle[]>([])
const seleccionada = ref<string | null>(null)
const detalle = ref<VersionDetalle | null>(null)
const cargando = ref(true)
const error = ref<string | null>(null)
const noExiste = ref(false)
const cargandoVersion = ref(false)
const errorDeVersion = ref<string | null>(null)

const uuid = computed(() => String(ruta.params.uuid))
const titulo = computed(() => detalle.value?.titulo ?? versiones.value[0]?.titulo ?? pagina.value?.clave ?? 'Página')

let ultimaVersion = 0
async function elegirVersion(versionUuid: string | null): Promise<void> {
  seleccionada.value = versionUuid
  detalle.value = null
  errorDeVersion.value = null
  if (versionUuid === null) return
  const peticion = ++ultimaVersion
  cargandoVersion.value = true
  try {
    const recibida = await obtenerVersion(versionUuid)
    if (peticion === ultimaVersion) detalle.value = recibida
  } catch (e) {
    if (peticion === ultimaVersion) errorDeVersion.value = mensajeDeError(e, 'No se pudo cargar la versión.')
  } finally {
    if (peticion === ultimaVersion) cargandoVersion.value = false
  }
}

async function recargarVersiones(elegir: string | null = seleccionada.value): Promise<void> {
  versiones.value = await listarVersiones(uuid.value)
  const existe = elegir !== null && versiones.value.some((version) => version.uuid === elegir)
  await elegirVersion(existe ? elegir : (versiones.value[0]?.uuid ?? null))
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  noExiste.value = false
  try {
    const [recibida] = await Promise.all([obtenerPagina(uuid.value), recargarVersiones(null)])
    pagina.value = recibida
  } catch (e) {
    noExiste.value = (e as { response?: { status?: number } }).response?.status === 404
    error.value = noExiste.value ? null : mensajeDeError(e, 'No se pudo cargar la página.')
  } finally {
    cargando.value = false
  }
}

async function recargarPagina(): Promise<void> {
  pagina.value = await obtenerPagina(uuid.value)
}

async function alCrearseVersion(nueva: VersionDetalle): Promise<void> {
  await recargarVersiones(nueva.uuid)
}

async function alCambiarVersion(actualizada: VersionDetalle): Promise<void> {
  detalle.value = actualizada
  versiones.value = await listarVersiones(uuid.value)
}

onMounted(cargar)
</script>

<template>
  <div class="space-y-5">
    <RouterLink :to="{ name: 'panel.paginas' }" class="inline-block text-sm font-medium text-gov-blue underline">← Volver a las páginas</RouterLink>

    <p v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200" role="status">Cargando la página…</p>
    <div v-else-if="noExiste" class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
      <h1 class="text-xl font-semibold text-slate-900">La página no existe</h1>
      <p class="mt-1 text-sm text-slate-600">Puede que se haya movido o que la dirección esté mal escrita.</p>
    </div>
    <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar la página</p>
      <p class="mt-1 text-sm text-red-700">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>

    <template v-else-if="pagina">
      <header class="space-y-1">
        <h1 class="text-xl font-semibold text-slate-900">{{ titulo }}</h1>
        <p class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
          <span class="font-mono">{{ pagina.clave }}</span>
          <span>· {{ pagina.tipo.nombre }}</span>
          <span v-if="direccionPublica(pagina)">· <span class="font-mono">{{ direccionPublica(pagina) }}</span></span>
          <BaseBadge v-if="!pagina.activa" variant="danger">Inactiva</BaseBadge>
        </p>
      </header>

      <PaginaDatos :pagina="pagina" :puede-editar="puedeEditar" @guardada="pagina = $event" />
      <PaginaRutas :pagina="pagina" :puede-editar="puedeEditar" @cambio="recargarPagina" />
      <PaginaVersiones :pagina-uuid="pagina.uuid" :versiones="versiones" :seleccionada="seleccionada" :puede-editar="puedeEditar" @seleccionar="elegirVersion" @creada="alCrearseVersion" />

      <p v-if="cargandoVersion" class="text-sm text-slate-600" role="status">Cargando la versión…</p>
      <p v-else-if="errorDeVersion" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ errorDeVersion }}</p>
      <template v-else-if="detalle">
        <VersionEditor :version="detalle" :puede-editar="puedeEditar" @cambio="alCambiarVersion" />
        <BloquesEditor :version-uuid="detalle.uuid" :sitio-uuid="pagina.sitio_uuid" :editable="puedeEditar && esBorrador(detalle)" />
      </template>
    </template>
  </div>
</template>
