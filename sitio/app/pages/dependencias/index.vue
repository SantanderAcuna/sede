<script setup lang="ts">
/**
 * Índice de las dependencias de la entidad; cada una tiene su propia vista.
 *
 * Toma como referencia «Secretaría y dependencias» de monteria.gov.co: una ficha
 * por dependencia con quién la dirige, qué hace y cómo contactarla. Las fichas se
 * leen en el orden del organigrama (cada dependencia seguida de sus adscritas); al
 * buscar, se ordenan por nombre. Cada ficha es el destino de su nodo del organigrama.
 */
import { computed, ref } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import {
  arbolDependencias,
  filtrarDependencias,
  recorridoJerarquico,
  type DependenciaPublica,
} from '~/utils/directorio'

const api = useClienteApi()
const { data: entidad, error } = await useAsyncData('entidad-dependencias', () =>
  api.leer<{ data?: { nombre?: string; dependencias?: DependenciaPublica[] } }>('/entidad', { timeout: 4000 }),
)

const busqueda = ref('')
const dependencias = computed<DependenciaPublica[]>(() =>
  (entidad.value?.data?.dependencias ?? []).filter((d) => d.tipo !== 'sector'),
)
const porId = computed(() => new Map(dependencias.value.map((dependencia) => [dependencia.id, dependencia])))
const visibles = computed<DependenciaPublica[]>(() => {
  if (busqueda.value.trim() === '') {
    return recorridoJerarquico(arbolDependencias(dependencias.value))
      .map((fila) => porId.value.get(fila.dependencia.id) ?? fila.dependencia)
  }

  return filtrarDependencias(dependencias.value, busqueda.value)
})

/**
 * Dependencia de la que depende otra, si está publicada.
 */
function padreDe(dependencia: DependenciaPublica): DependenciaPublica | null
{
  return dependencia.padre_id === null ? null : (porId.value.get(dependencia.padre_id) ?? null)
}

useHead({ title: 'Dependencias de la entidad · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Dependencias de la entidad</h1>
    <p class="lead">
      Secretarías, oficinas y demás dependencias de {{ entidad?.data?.nombre ?? 'la entidad' }}: quién las dirige,
      qué funciones cumplen y cómo contactarlas.
    </p>
    <p>
      <NuxtLink to="/transparencia/informacion-entidad/organigrama">Ver el organigrama</NuxtLink>
      · <NuxtLink to="/transparencia/informacion-entidad/directorio-institucional">Directorio institucional</NuxtLink>
    </p>

    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar las dependencias en este momento.</p>
    <p v-else-if="dependencias.length === 0" class="alert alert-info" role="status">
      La Entidad todavía no ha publicado sus dependencias.
    </p>

    <template v-else>
      <div class="col-md-6 mb-3">
        <label for="buscar-dependencias" class="form-label">Buscar dependencia</label>
        <input id="buscar-dependencias" v-model="busqueda" type="search" class="form-control" placeholder="Nombre de la dependencia o responsable">
      </div>
      <p role="status" class="text-muted">{{ visibles.length }} de {{ dependencias.length }} dependencias</p>

      <ul class="row g-3 list-unstyled">
        <li v-for="dependencia in visibles" :key="dependencia.id" class="col-12 col-md-6 col-lg-4">
          <TarjetaDependencia :dependencia="dependencia" :padre="padreDe(dependencia)" />
        </li>
      </ul>
    </template>
  </div>
</template>
