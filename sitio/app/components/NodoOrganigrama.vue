<script setup lang="ts">
/**
 * Una caja del organigrama: el nombre de la unidad, enlazado a su vista propia.
 * Un sector solo agrupa y no enlaza.
 */
import { computed, inject, type ComputedRef } from 'vue'
import type { NodoDependencia } from '~/utils/directorio'

const props = defineProps<{
  /** Unidad que se dibuja. */
  nodo: NodoDependencia
  /** Ids que coinciden con el buscador, para resaltarlos. */
  coincidencias: Set<number>
}>()

const superiores = inject<ComputedRef<Map<number, string>> | null>('superiores-repetidas', null)
const superior = computed(() => superiores?.value.get(props.nodo.id) ?? '')
</script>

<template>
  <div class="organigrama__caja" :class="[`organigrama__caja--${nodo.tipo ?? 'unidad'}`, { 'organigrama__caja--coincide': coincidencias.has(nodo.id) }]" :data-dependencia="nodo.id">
    <span v-if="nodo.tipo === 'sector'">{{ nodo.nombre }}</span>
    <NuxtLink v-else :to="`/dependencias/${nodo.uuid}`">{{ nodo.nombre }}<span v-if="superior" class="visually-hidden">{{ ` de ${superior}` }}</span></NuxtLink>
  </div>
</template>
