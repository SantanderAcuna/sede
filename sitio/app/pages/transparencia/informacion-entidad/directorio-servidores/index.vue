<script setup lang="ts">
/** Directorio público 1.5 — índice (F3). */
import { computed, ref } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'

interface ServidorApi {
  uuid: string
  nombres_apellidos: string
  cargo: string
  dependencia: string
  tipo_vinculacion: string
  correo_institucional: string | null
  telefono_institucional: string | null
  desde: string
  escala: { codigo: string; categoria: string | null; grado: string | null; valor: string | null } | null
}

const api = useClienteApi()
const busqueda = ref('')
const pagina = ref(1)
const { data, pending, error } = await useAsyncData('directorio-servidores', async () => {
  try {
    const respuesta = await api.leer<{ data?: ServidorApi[]; meta?: { current_page: number; last_page: number; total: number } }>('/servidores', {
      query: { page: pagina.value, per_page: 25, q: busqueda.value || undefined },
      timeout: 4000,
    })
    return { filas: respuesta.data ?? [], meta: respuesta.meta ?? null }
  } catch {
    return { filas: [], meta: null }
  }
}, { watch: [pagina] })

const filas = computed(() => data.value?.filas ?? [])
const meta = computed(() => data.value?.meta ?? null)
function buscar(): void { pagina.value = 1; refreshNuxtData('directorio-servidores') }
useHead({ title: 'Directorio de servidores públicos · Transparencia' })
</script>

<template>
  <div class="container py-5">
    <h1>Directorio de servidores públicos</h1>
    <p class="lead">Servidores, empleados y contratistas de la entidad, con su cargo, dependencia y vinculación. Los datos de identificación no se publican.</p>
    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar el directorio en este momento.</p>
    <form class="row g-2 my-4" @submit.prevent="buscar">
      <div class="col-sm-8"><label for="buscar-servidor" class="form-label">Buscar por nombre</label><input id="buscar-servidor" v-model="busqueda" type="search" class="form-control" placeholder="Nombre y apellidos"></div>
      <div class="col-sm-4 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100">Buscar</button></div>
    </form>
    <p v-if="pending" class="text-muted">Cargando…</p>
    <div v-else-if="filas.length === 0" class="alert alert-secondary" role="status">No hay servidores publicados con esos criterios.</div>
    <div v-else class="table-responsive">
      <table class="table table-striped align-middle">
        <caption class="visually-hidden">Directorio de servidores públicos</caption>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Cargo</th><th scope="col">Dependencia</th><th scope="col">Vinculación</th><th scope="col">Contacto</th><th scope="col">Ficha</th></tr></thead>
        <tbody>
          <tr v-for="fila in filas" :key="fila.uuid">
            <td>{{ fila.nombres_apellidos }}</td>
            <td>{{ fila.cargo }}</td>
            <td>{{ fila.dependencia }}</td>
            <td>{{ fila.tipo_vinculacion }}</td>
            <td><a v-if="fila.correo_institucional" :href="`mailto:${fila.correo_institucional}`">Correo</a><span v-if="fila.correo_institucional && fila.telefono_institucional"> · </span><a v-if="fila.telefono_institucional" :href="`tel:${fila.telefono_institucional}`">Teléfono</a></td>
            <td><NuxtLink :to="`/transparencia/informacion-entidad/directorio-servidores/${fila.uuid}`">Ver ficha de {{ fila.nombres_apellidos }}</NuxtLink></td>
          </tr>
        </tbody>
      </table>
    </div>
    <nav v-if="meta && meta.last_page > 1" aria-label="Paginación del directorio" class="d-flex gap-2 align-items-center">
      <button type="button" class="btn btn-outline-primary btn-sm" :disabled="pagina <= 1" @click="pagina--">Anterior</button>
      <span>Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} resultados</span>
      <button type="button" class="btn btn-outline-primary btn-sm" :disabled="pagina >= meta.last_page" @click="pagina++">Siguiente</button>
    </nav>
  </div>
</template>
