<script setup lang="ts">
/**
 * El organigrama propio de una dependencia: ella y todo lo que depende de ella, como
 * lista anidada con las mismas cajas del organigrama general.
 */
import NodoOrganigrama from '~/components/NodoOrganigrama.vue'
import type { NodoDependencia } from '~/utils/directorio'

defineOptions({ name: 'OrganigramaDeDependencia' })

defineProps<{
  /** Unidad que encabeza esta rama, con sus hijas. */
  nodo: NodoDependencia
}>()
</script>

<template>
  <ul class="rama">
    <li>
      <NodoOrganigrama :nodo="nodo" :coincidencias="new Set()" />
      <OrganigramaDeDependencia v-for="hija in nodo.hijas" :key="hija.id" :nodo="hija" />
    </li>
  </ul>
</template>

<style scoped>
.rama {
  margin: var(--espacio-2) 0 0;
  padding: 0;
  list-style: none;
}

.rama .rama {
  margin-inline-start: var(--espacio-4);
  border-inline-start: 2px dashed var(--color-enlace);
  padding-inline-start: var(--espacio-4);
}

.rama :deep(.organigrama__caja) {
  border-radius: 1.25rem;
  max-width: 28rem;
  padding: var(--espacio-2) var(--espacio-4);
  background: var(--color-superficie-neutra);
}

.rama :deep(.organigrama__caja--secretaria) {
  font-weight: 700;
  color: var(--color-texto-sobre-entidad);
  background: var(--color-superficie-entidad);
}

.rama :deep(.organigrama__caja a) {
  color: inherit;
}
</style>
