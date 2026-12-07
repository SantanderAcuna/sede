<script setup lang="ts">
/** Hojas de vida de aspirantes publicadas (1.14). */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { fechaEsCo } from '~/utils/formato-es-co'

const asuntoComentario = (cargo: string): string => `Comentario sobre aspirante a ${cargo}`

interface HojaApi {
  uuid: string
  aspirante: string
  cargo_aspirado: string
  proceso: string | null
  publicada_en: string | null
  documento_url: string | null
  correo_comentarios: string
}

const api = useClienteApi()
const { data } = await useAsyncData('hojas-vida-publicas', async () => {
  try {
    const respuesta = await api.leer<{ data?: HojaApi[] }>('/hojas-vida', { query: { per_page: 50 }, timeout: 4000 })
    return respuesta.data ?? []
  } catch { return [] }
})
const filas = computed(() => data.value ?? [])
useHead({ title: 'Hojas de vida de aspirantes · Transparencia' })
</script>

<template>
  <div class="container py-5">
    <h1>Hojas de vida de aspirantes</h1>
    <p class="lead">Aspirantes a cargos publicados, con el correo para comentarios de la ciudadanía.</p>
    <p v-if="filas.length === 0" class="alert alert-secondary" role="status">No hay hojas de vida publicadas en este momento.</p>
    <div v-else class="table-responsive">
      <table class="table table-striped">
        <caption class="visually-hidden">Hojas de vida de aspirantes publicadas</caption>
        <thead><tr><th scope="col">Aspirante</th><th scope="col">Cargo</th><th scope="col">Proceso</th><th scope="col">Publicada</th><th scope="col">Hoja de vida</th><th scope="col">Comentarios</th></tr></thead>
        <tbody>
          <tr v-for="fila in filas" :key="fila.uuid">
            <td>{{ fila.aspirante }}</td><td>{{ fila.cargo_aspirado }}</td><td>{{ fila.proceso ?? '—' }}</td><td>{{ fechaEsCo(fila.publicada_en) ?? '—' }}</td>
            <td><a v-if="fila.documento_url" :href="fila.documento_url" target="_blank" rel="noopener">Ver hoja de vida (abre en pestaña nueva)</a><span v-else>No disponible</span></td>
            <td><a :href="`mailto:${fila.correo_comentarios}?subject=${encodeURIComponent(asuntoComentario(fila.cargo_aspirado))}`">Enviar comentario</a></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
