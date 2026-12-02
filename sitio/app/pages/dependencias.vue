<script setup lang="ts">
/**
 * Dependencias de la entidad, cada una con su ficha.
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
  listaDeFunciones,
  recorridoJerarquico,
  type DependenciaPublica,
} from '~/utils/directorio'

interface DependenciaConFunciones extends DependenciaPublica {
  funciones?: string | null
}

const api = useClienteApi()
const { data: entidad, error } = await useAsyncData('entidad-dependencias', () =>
  api.leer<{ data?: { nombre?: string; dependencias?: DependenciaConFunciones[] } }>('/entidad', { timeout: 4000 }),
)

const busqueda = ref('')
const dependencias = computed<DependenciaConFunciones[]>(() => entidad.value?.data?.dependencias ?? [])
const porId = computed(() => new Map(dependencias.value.map((dependencia) => [dependencia.id, dependencia])))
const visibles = computed<DependenciaConFunciones[]>(() => {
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

/**
 * Dependencias adscritas a otra, en el orden del organigrama.
 */
function adscritasDe(dependencia: DependenciaPublica): DependenciaPublica[]
{
  return dependencias.value
    .filter((candidata) => candidata.padre_id === dependencia.id)
    .sort((a, b) => (a.orden ?? 0) - (b.orden ?? 0) || a.nombre.localeCompare(b.nombre, 'es'))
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

      <TarjetaDependencia v-for="dependencia in visibles" :key="dependencia.id" :dependencia="dependencia" :funciones="listaDeFunciones(dependencia.funciones)" :padre="padreDe(dependencia)" :adscritas="adscritasDe(dependencia)" />
    </template>
  </div>
</template>
