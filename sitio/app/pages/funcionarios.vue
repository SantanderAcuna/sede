<script setup lang="ts">
/**
 * Quiénes dirigen cada dependencia: Alcalde, secretarios, directores y jefes, con
 * filtros por dependencia, clase de unidad y cargo. Sale de las dependencias de la BD.
 */
import { computed, ref } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { normalizar, type DependenciaPublica } from '~/utils/directorio'
import { superiorDeLasRepetidas } from '~/utils/organigrama'

const api = useClienteApi()
const { data, error } = await useAsyncData('funcionarios-responsables', () =>
  api.leer<{ data?: DependenciaPublica[] }>('/dependencias', { query: { per_page: 100 }, timeout: 4000 }),
)

const dependencia = ref('')
const tipo = ref('')
const cargo = ref('')
const conResponsable = computed(() => (data.value?.data ?? []).filter((d) => d.responsable_nombre))
const superiores = computed(() => superiorDeLasRepetidas(data.value?.data ?? []))
const nombreCompleto = (d: DependenciaPublica): string =>
  superiores.value.has(d.id) ? `${d.nombre} — ${superiores.value.get(d.id)}` : d.nombre
const tipos = computed(() => [...new Map(conResponsable.value.filter((d) => d.tipo).map((d) => [d.tipo as string, d.tipo_etiqueta ?? d.tipo as string]))])
const filas = computed(() => conResponsable.value.filter((d) =>
  (dependencia.value === '' || d.uuid === dependencia.value)
  && (tipo.value === '' || d.tipo === tipo.value)
  && (cargo.value.trim() === '' || normalizar(`${d.responsable_cargo ?? ''} ${d.responsable_nombre ?? ''}`).includes(normalizar(cargo.value))),
))

useHead({ title: 'Directivos y responsables · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Directivos y responsables</h1>
    <p class="lead">Quién dirige cada dependencia. Filtre por dependencia, clase de unidad, cargo o nombre.</p>
    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar la información en este momento.</p>

    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <label for="filtro-dependencia" class="form-label">Dependencia</label>
        <select id="filtro-dependencia" v-model="dependencia" class="form-select">
          <option value="">Todas</option>
          <option v-for="d in conResponsable" :key="d.id" :value="d.uuid">{{ nombreCompleto(d) }}</option>
        </select>
      </div>
      <div class="col-md-4">
        <label for="filtro-tipo" class="form-label">Clase de unidad</label>
        <select id="filtro-tipo" v-model="tipo" class="form-select">
          <option value="">Todas</option>
          <option v-for="[valor, etiqueta] in tipos" :key="valor" :value="valor">{{ etiqueta }}</option>
        </select>
      </div>
      <div class="col-md-4">
        <label for="filtro-cargo" class="form-label">Cargo o nombre</label>
        <input id="filtro-cargo" v-model="cargo" type="search" class="form-control" placeholder="Por ejemplo, Secretario">
      </div>
    </div>
    <p role="status" class="text-muted">{{ filas.length }} {{ filas.length === 1 ? 'responsable' : 'responsables' }}</p>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <caption class="visually-hidden">Responsables de las dependencias</caption>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Cargo</th><th scope="col">Responsable de</th></tr></thead>
        <tbody>
          <tr v-for="fila in filas" :key="fila.id">
            <th scope="row"><NuxtLink :to="`/dependencias/${fila.uuid}/responsable`">{{ fila.responsable_nombre }}</NuxtLink></th>
            <td>{{ fila.responsable_cargo ?? 'Sin publicar' }}</td>
            <td><NuxtLink :to="`/dependencias/${fila.uuid}`">{{ nombreCompleto(fila) }}</NuxtLink></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
