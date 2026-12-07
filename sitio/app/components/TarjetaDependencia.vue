<script setup lang="ts">
/**
 * Tarjeta del índice, con el diseño de santamarta.gov.co/dependencias: logo, nombre y
 * los accesos al perfil de quien la dirige y a la dependencia. Presentacional.
 */
import type { DependenciaPublica } from '~/utils/directorio'
import { rotuloDelResponsable } from '~/utils/dependencia'

defineProps<{
  /** Dependencia que se presenta. */
  dependencia: DependenciaPublica
  /** Imagen de la entidad que encabeza la tarjeta cuando la dependencia no tiene la suya. */
  logo: string
}>()
</script>

<template>
  <article class="tarjeta-dependencia">
    <img :src="dependencia.imagen_url ?? logo" alt="" width="240" height="135" loading="lazy" class="tarjeta-dependencia__logo">
    <h2 class="tarjeta-dependencia__nombre">{{ dependencia.nombre }}</h2>
    <p class="tarjeta-dependencia__acciones">
      <NuxtLink v-if="dependencia.responsable_nombre" :to="`/dependencias/${dependencia.uuid}/responsable`" class="btn btn-primary" data-responsable>
        {{ rotuloDelResponsable(dependencia.tipo) }}<span class="visually-hidden"> de {{ dependencia.nombre }}</span>
      </NuxtLink>
      <NuxtLink :to="`/dependencias/${dependencia.uuid}`" class="btn btn-primary" data-dependencia>
        Dependencia<span class="visually-hidden">: {{ dependencia.nombre }}</span>
      </NuxtLink>
    </p>
  </article>
</template>

<style scoped>
.tarjeta-dependencia {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--espacio-3);
  text-align: center;
}

.tarjeta-dependencia__logo {
  border: 1px solid var(--govcolor-silver);
  aspect-ratio: 1;
  width: 100%;
  max-width: 15rem;
  height: auto;
  padding: var(--espacio-4);
  object-fit: contain;
  background: var(--govcolor-white);
}

.tarjeta-dependencia__nombre {
  margin: 0;
  font-size: 1.125rem;
  color: var(--color-superficie-entidad-profunda);
}

.tarjeta-dependencia__acciones {
  margin-block-start: auto;
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: var(--espacio-3);
}
</style>
