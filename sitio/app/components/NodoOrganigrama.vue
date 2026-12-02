<script setup lang="ts">
/**
 * Una unidad del organigrama y, si está abierta, las que dependen de ella.
 *
 * Anatomía del nodo de referencia: banda de título, ficha de la persona responsable
 * (iniciales, nombre y cargo) y botón con flecha para abrir o cerrar la rama.
 */
import { computed } from 'vue'
import type { NodoDependencia } from '~/utils/directorio'
import { iniciales } from '~/utils/organigrama'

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
  `${cantidad.value === 1 ? 'dependencia a cargo' : 'dependencias a cargo'} de ${props.nodo.nombre}`,
)
</script>

<template>
  <li class="organigrama__nodo">
    <div class="organigrama__tarjeta" :class="[`organigrama__tarjeta--${nodo.tipo ?? 'unidad'}`, { 'organigrama__tarjeta--coincide': coincidencias.has(nodo.id) }]" :data-dependencia="nodo.id">
      <div class="organigrama__titulo">
        <span v-if="nodo.tipo === 'sector'" class="organigrama__nombre">{{ nodo.nombre }}</span>
        <NuxtLink v-else :to="`/dependencias/${nodo.uuid}`" class="organigrama__nombre">{{ nodo.nombre }}</NuxtLink>
      </div>
      <div v-if="nodo.responsable_nombre" class="organigrama__persona">
        <span class="organigrama__avatar" aria-hidden="true">{{ iniciales(nodo.responsable_nombre) }}</span>
        <span class="organigrama__datos">
          <span class="organigrama__responsable">{{ nodo.responsable_nombre }}</span>
          <span v-if="nodo.responsable_cargo" class="organigrama__cargo">{{ nodo.responsable_cargo }}</span>
        </span>
      </div>
      <button v-if="cantidad > 0" type="button" class="organigrama__alternar" :data-alternar="nodo.id" :aria-expanded="abierto ? 'true' : 'false'" :aria-controls="abierto ? idHijas : undefined" @click="emit('alternar', nodo.id)">
        <span aria-hidden="true">{{ abierto ? '▴' : '▾' }}</span> {{ cantidad }}<span class="visually-hidden">{{ ` ${descripcion}` }}</span>
      </button>
    </div>
    <ul v-if="abierto && cantidad > 0" :id="idHijas" class="organigrama__nivel">
      <NodoOrganigrama v-for="hija in nodo.hijas" :key="hija.id" :nodo="hija" :abiertos="abiertos" :coincidencias="coincidencias" @alternar="(id: number) => emit('alternar', id)" />
    </ul>
  </li>
</template>
