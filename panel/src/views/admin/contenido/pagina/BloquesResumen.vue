<script setup lang="ts">
/**
 * Los bloques de la versión elegida, por región, en el orden en que se leen. Solo lectura.
 */
import { computed, ref, watch } from 'vue'
import { listarBloques } from '@/api/cms'
import type { BloqueResumen } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import { etiquetaDeRegion, etiquetaDeTipoDeBloque } from '../pagina-editor-logica'

const props = defineProps<{ versionUuid: string }>()

/** Las regiones en el orden en que se leen de arriba abajo. */
const ORDEN_DE_REGIONES = ['hero', 'superior', 'principal', 'lateral', 'inferior', 'pie']

const bloques = ref<BloqueResumen[]>([])
const cargando = ref(true)
const error = ref<string | null>(null)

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

watch(() => props.versionUuid, cargar, { immediate: true })

const porRegion = computed(() =>
  ORDEN_DE_REGIONES.map((region) => ({
    region,
    bloques: bloques.value.filter((bloque) => bloque.region === region).sort((a, b) => a.orden - b.orden),
  })).filter((grupo) => grupo.bloques.length > 0),
)
</script>

<template>
  <section aria-labelledby="pagina-bloques" class="space-y-3 rounded-xl bg-white p-5 ring-1 ring-slate-200">
    <h2 id="pagina-bloques" class="text-base font-semibold text-slate-900">Bloques de la versión</h2>
    <p class="text-sm text-slate-600">Aquí se listan los bloques por región. Su edición todavía no está disponible en el panel.</p>

    <p v-if="cargando" class="text-sm text-slate-600" role="status">Cargando los bloques…</p>
    <p v-else-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
    <p v-else-if="porRegion.length === 0" class="text-sm text-slate-600">Esta versión aún no tiene bloques.</p>
    <div v-else class="space-y-3">
      <div v-for="grupo in porRegion" :key="grupo.region">
        <h3 class="text-sm font-semibold text-slate-800">{{ etiquetaDeRegion(grupo.region) }}</h3>
        <ol class="mt-1 list-decimal space-y-0.5 pl-6 text-sm text-slate-700">
          <li v-for="bloque in grupo.bloques" :key="bloque.uuid">{{ etiquetaDeTipoDeBloque(bloque.tipo) }}</li>
        </ol>
      </div>
    </div>
  </section>
</template>
