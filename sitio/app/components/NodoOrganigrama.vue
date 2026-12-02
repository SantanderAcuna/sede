<script setup lang="ts">
/**
 * Una caja del organigrama: el nombre de la unidad, enlazado a su vista propia.
 * Un sector solo agrupa y no enlaza.
 */
import type { NodoDependencia } from '~/utils/directorio'

defineProps<{
  /** Unidad que se dibuja. */
  nodo: NodoDependencia
  /** Ids que coinciden con el buscador, para resaltarlos. */
  coincidencias: Set<number>
}>()
</script>

<template>
  <div class="organigrama__caja" :class="[`organigrama__caja--${nodo.tipo ?? 'unidad'}`, { 'organigrama__caja--coincide': coincidencias.has(nodo.id) }]" :data-dependencia="nodo.id">
    <span v-if="nodo.tipo === 'sector'">{{ nodo.nombre }}</span>
    <NuxtLink v-else :to="`/dependencias/${nodo.uuid}`">{{ nodo.nombre }}</NuxtLink>
  </div>
</template>
