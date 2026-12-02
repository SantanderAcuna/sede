<script setup lang="ts">
/**
 * Organigrama en texto: lista anidada de dependencias (Res. 1519, Anexo 1).
 *
 * Se llama a sí mismo para cada nivel de dependencias adscritas, de modo que la
 * jerarquía llega a los lectores de pantalla como listas dentro de listas.
 */
import type { NodoDependencia } from '~/utils/directorio'

defineProps<{
  /** Dependencias de este nivel, ya ordenadas y con sus hijas. */
  nodos: NodoDependencia[]
}>()
</script>

<template>
  <ul class="arbol-dependencias">
    <li v-for="nodo in nodos" :key="nodo.id" class="arbol-dependencias__nodo">
      <span class="fw-semibold">{{ nodo.nombre }}</span>
      <small v-if="nodo.codigo" class="text-muted"> ({{ nodo.codigo }})</small>
      <span v-if="nodo.responsable_nombre">
        — Responsable: {{ nodo.responsable_nombre }}<span v-if="nodo.responsable_cargo">, {{ nodo.responsable_cargo }}</span>
      </span>
      <span v-if="nodo.extension"> — Ext. {{ nodo.extension }}</span>
      <span v-if="nodo.correo"> — <a :href="`mailto:${nodo.correo}`">{{ nodo.correo }}</a></span>
      <ArbolDependencias v-if="nodo.hijas.length > 0" :nodos="nodo.hijas" />
    </li>
  </ul>
</template>

<style scoped>
.arbol-dependencias {
  margin-block: 0.25rem;
  padding-inline-start: 1.5rem;
}

.arbol-dependencias__nodo {
  margin-block: 0.5rem;
}
</style>
