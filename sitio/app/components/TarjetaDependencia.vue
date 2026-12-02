<script setup lang="ts">
/**
 * Resumen de una dependencia en el índice: qué es, de quién depende y quién la dirige.
 * El detalle está en su propia vista. Presentacional: la página le entrega los datos.
 */
import type { DependenciaPublica } from '~/utils/directorio'

defineProps<{
  /** Dependencia que se presenta. */
  dependencia: DependenciaPublica
  /** Dependencia de la que depende, o `null` si es de primer nivel o no está publicada. */
  padre: DependenciaPublica | null
}>()
</script>

<template>
  <article class="tarjeta-dependencia card h-100">
    <div class="card-body">
      <p v-if="dependencia.tipo_etiqueta" class="badge text-bg-light mb-2">{{ dependencia.tipo_etiqueta }}</p>
      <h2 class="h5 mb-1">
        <NuxtLink :to="`/dependencias/${dependencia.uuid}`">{{ dependencia.nombre }}</NuxtLink>
      </h2>
      <p v-if="padre" class="text-muted mb-2" data-padre>Depende de {{ padre.nombre }}</p>
      <p v-if="dependencia.responsable_nombre" class="mb-0">{{ dependencia.responsable_nombre }}</p>
    </div>
  </article>
</template>

<style scoped>
.tarjeta-dependencia {
  border-block-start: var(--grosor-filete-menu) solid var(--color-enlace);
}
</style>
