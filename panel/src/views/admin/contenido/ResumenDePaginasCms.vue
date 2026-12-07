<script setup lang="ts">
/**
 * Resumen del contenido del sitio para el escritorio (F7.5b): cuántas páginas hay y en qué estado.
 *
 * Solo muestra lo que la API devuelve. Si no se puede leer, lo dice; nunca rellena una cifra.
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import KpiCard from '@/components/base/KpiCard.vue'
import * as apiCms from '@/api/cms'
import { resumirPaginas, type ResumenDePaginas } from './paginas-logica'

const resumen = ref<ResumenDePaginas | null>(null)
const cargando = ref(true)
const errorCarga = ref<string | null>(null)

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    const sitios = await apiCms.listarSitios()
    const principal = sitios.find((sitio) => !sitio.es_micrositio) ?? sitios[0]
    resumen.value = resumirPaginas(principal === undefined ? [] : await apiCms.listarPaginas(principal.uuid))
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo leer el contenido del sitio.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

const indicadores = computed(() => {
  const datos = resumen.value
  if (datos === null) return []
  return [
    { label: 'Páginas', value: datos.total, hint: `${datos.activas} activas` },
    { label: 'Borradores', value: datos.porEstado.borrador ?? 0, hint: 'Versión más reciente en borrador' },
    { label: 'En revisión', value: datos.porEstado.en_revision ?? 0, hint: 'Esperan revisión' },
    { label: 'Publicadas', value: datos.porEstado.publicado ?? 0, hint: 'Visibles en el sitio' },
  ]
})
</script>

<template>
  <section aria-labelledby="resumen-contenido" class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="resumen-contenido" class="text-base font-semibold text-slate-900">Contenido del sitio</h2>
      <RouterLink :to="{ name: 'panel.paginas' }" class="text-sm font-medium text-gov-blue underline">Ver las páginas</RouterLink>
    </div>

    <p v-if="cargando" class="text-sm text-slate-600" role="status">Cargando el contenido…</p>
    <p v-else-if="errorCarga !== null" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
      No se pudo leer el contenido del sitio: {{ errorCarga }}
    </p>
    <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <KpiCard v-for="indicador in indicadores" :key="indicador.label" :label="indicador.label" :value="indicador.value" :hint="indicador.hint" />
    </div>
  </section>
</template>
