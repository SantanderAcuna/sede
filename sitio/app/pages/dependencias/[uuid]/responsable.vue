<script setup lang="ts">
/**
 * Perfil de quien dirige una dependencia, con el diseño de los perfiles de
 * santamarta.gov.co: foto (aquí iniciales), nombre, cargo, formación, experiencia,
 * enlace a la dependencia y las otras secretarías. Los datos llegan de la API.
 */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { iniciales, type FichaDeDependencia } from '~/utils/dependencia'
import type { DependenciaPublica } from '~/utils/directorio'

const api = useClienteApi()
const uuid = String(useRoute().params.uuid ?? '')
const { data, error } = await useAsyncData(`responsable-${uuid}`, () =>
  api.leer<{ data?: FichaDeDependencia }>(`/dependencias/${encodeURIComponent(uuid)}`, { timeout: 4000 }),
)
const { data: listado } = await useAsyncData('responsable-otras', () =>
  api.leer<{ data?: DependenciaPublica[] }>('/dependencias', { query: { per_page: 100 }, timeout: 4000 }),
)

const dependencia = computed(() => data.value?.data ?? null)
const otras = computed(() => (listado.value?.data ?? []).filter((d) => d.tipo === 'secretaria' && d.uuid !== uuid))
const apartados = computed(() => [
  { titulo: 'Formación', textos: dependencia.value?.responsable_perfil?.formacion ?? [] },
  { titulo: 'Experiencia', textos: dependencia.value?.responsable_perfil?.experiencia ?? [] },
  { titulo: 'Reseña', textos: dependencia.value?.responsable_perfil?.resumen ?? [] },
].filter((a) => a.textos.length > 0))

useHead({ title: () => `${dependencia.value?.responsable_nombre ?? 'Perfil'} · Sede Electrónica` })
</script>

<template>
  <div class="container py-5">
    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar el perfil en este momento.</p>
    <p v-else-if="!dependencia?.responsable_nombre" class="alert alert-info" role="status">
      La Entidad todavía no ha publicado quién dirige esta dependencia.
      <NuxtLink to="/dependencias">Ver las dependencias</NuxtLink>
    </p>

    <div v-else class="row g-4">
      <article class="col-lg-8">
        <p class="perfil__foto" aria-hidden="true">{{ iniciales(dependencia.responsable_nombre) }}</p>
        <h1>{{ dependencia.responsable_nombre }}</h1>
        <p v-if="dependencia.responsable_cargo" class="lead">{{ dependencia.responsable_cargo }}</p>

        <template v-for="apartado in apartados" :key="apartado.titulo">
          <h2 class="h5">{{ apartado.titulo }}</h2>
          <p v-for="(texto, n) in apartado.textos" :key="n">{{ texto }}</p>
        </template>
        <p v-if="apartados.length === 0" class="text-muted">Formación y experiencia sin publicar.</p>

        <p>
          <NuxtLink :to="`/dependencias/${uuid}`" class="btn btn-primary">Información sobre {{ dependencia.nombre }}</NuxtLink>
        </p>
      </article>

      <nav v-if="otras.length > 0" class="col-lg-4" aria-labelledby="titulo-otras">
        <h2 id="titulo-otras" class="h5">Otras Secretarías</h2>
        <ul class="list-unstyled">
          <li v-for="otra in otras" :key="otra.id" class="mb-2"><NuxtLink :to="`/dependencias/${otra.uuid}`">{{ otra.nombre }}</NuxtLink></li>
        </ul>
      </nav>
    </div>
  </div>
</template>

<style scoped>
.perfil__foto {
  border: 1px solid var(--govcolor-silver);
  border-radius: 50%;
  height: 9rem;
  width: 9rem;
  display: grid;
  place-items: center;
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--color-texto-sobre-entidad-profunda);
  background: var(--color-superficie-entidad-profunda);
}
</style>
