<script setup lang="ts">
/**
 * Una unidad del organigrama oficial y las que dependen de ella, como lista anidada.
 * Cada una enlaza a su propia vista; un sector es solo una agrupación y no enlaza.
 */
import type { NodoDependencia } from '~/utils/directorio'

defineProps<{
  /** Unidad de este nodo, con sus hijas ya ordenadas. */
  nodo: NodoDependencia
  /** Ids que coinciden con el buscador, para resaltarlos. */
  coincidencias: Set<number>
}>()
</script>

<template>
  <li class="organigrama__nodo">
    <div class="organigrama__tarjeta" :class="[`organigrama__tarjeta--${nodo.tipo ?? 'unidad'}`, { 'organigrama__tarjeta--coincide': coincidencias.has(nodo.id) }]" :data-dependencia="nodo.id">
      <span v-if="nodo.tipo === 'sector'" class="organigrama__nombre">{{ nodo.nombre }}</span>
      <NuxtLink v-else :to="`/dependencias/${nodo.uuid}`" class="organigrama__nombre">{{ nodo.nombre }}</NuxtLink>
    </div>
    <ul v-if="nodo.hijas.length > 0" class="organigrama__hijas">
      <NodoOrganigrama v-for="hija in nodo.hijas" :key="hija.id" :nodo="hija" :coincidencias="coincidencias" />
    </ul>
  </li>
</template>
