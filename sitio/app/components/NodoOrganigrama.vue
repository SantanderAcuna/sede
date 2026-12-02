<script setup lang="ts">
/**
 * Una dependencia del organigrama y, si está abierta, sus adscritas.
 *
 * Se llama a sí mismo por cada nivel (como el nodo de vue3-org-chart). La rama se
 * abre con un botón nativo que expone `aria-expanded`, de modo que la estructura
 * llega igual a un lector de pantalla que a quien mira las cajas conectadas.
 */
import { computed } from 'vue'
import type { NodoDependencia } from '~/utils/directorio'

const props = defineProps<{
  /** Dependencia de este nodo, con sus hijas ya ordenadas. */
  nodo: NodoDependencia
  /** Ids de las ramas abiertas; lo administra el organigrama. */
  abiertos: Set<number>
  /** Ids que coinciden con el buscador, para resaltarlos. */
  coincidencias: Set<number>
}>()

const emit = defineEmits<{
  /** Pide abrir o cerrar la rama de la dependencia con este id. */
  alternar: [id: number]
}>()

const abierto = computed(() => props.abiertos.has(props.nodo.id))
const cantidad = computed(() => props.nodo.hijas.length)
const idHijas = computed(() => `organigrama-hijas-${props.nodo.id}`)
const descripcion = computed(() =>
  `${cantidad.value === 1 ? 'dependencia adscrita' : 'dependencias adscritas'} a ${props.nodo.nombre}`,
)
</script>

<template>
  <li class="organigrama__nodo">
    <div class="organigrama__tarjeta" :class="{ 'organigrama__tarjeta--coincide': coincidencias.has(nodo.id) }" :data-dependencia="nodo.id">
      <NuxtLink :to="`/dependencias#dependencia-${nodo.uuid ?? nodo.id}`" class="organigrama__nombre">{{ nodo.nombre }}</NuxtLink>
      <span v-if="nodo.responsable_nombre" class="organigrama__responsable">
        {{ nodo.responsable_nombre }}<span v-if="nodo.responsable_cargo"> · {{ nodo.responsable_cargo }}</span>
      </span>
      <button v-if="cantidad > 0" type="button" class="organigrama__alternar" :data-alternar="nodo.id" :aria-expanded="abierto ? 'true' : 'false'" :aria-controls="abierto ? idHijas : undefined" @click="emit('alternar', nodo.id)">
        <span aria-hidden="true">{{ abierto ? '−' : '+' }}</span> {{ cantidad }}<span class="visually-hidden">{{ ` ${descripcion}` }}</span>
      </button>
    </div>
    <ul v-if="abierto && cantidad > 0" :id="idHijas" class="organigrama__nivel">
      <NodoOrganigrama v-for="hija in nodo.hijas" :key="hija.id" :nodo="hija" :abiertos="abiertos" :coincidencias="coincidencias" @alternar="(id: number) => emit('alternar', id)" />
    </ul>
  </li>
</template>
