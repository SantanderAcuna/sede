<script setup lang="ts">
/**
 * Foto de una persona en una lista del panel. Sin foto, o si la imagen no carga, muestra el icono
 * de usuario. El nombre siempre va escrito al lado: la imagen es decorativa y el icono se oculta a
 * los lectores de pantalla.
 */
import { ref, watch } from 'vue'

const props = defineProps<{
  /** Ruta de la foto; null si la persona no tiene. */
  url: string | null
}>()

const fallo = ref(false)
watch(() => props.url, () => { fallo.value = false })
</script>

<template>
  <span class="inline-grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-slate-200 text-slate-500" data-avatar>
    <img v-if="url && !fallo" :src="url" alt="" loading="lazy" class="h-full w-full object-cover" @error="fallo = true">
    <svg v-else class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false" data-sin-foto>
      <circle cx="12" cy="8" r="4" />
      <path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8z" />
    </svg>
  </span>
</template>
