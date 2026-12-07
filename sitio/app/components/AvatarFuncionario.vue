<script setup lang="ts">
/**
 * Foto de un funcionario o de quien dirige una dependencia. Sin foto, o si la imagen no carga,
 * muestra el icono de usuario. Presentacional: el nombre siempre va escrito al lado, por eso la
 * imagen es decorativa (alt vacío) y el icono se oculta a los lectores de pantalla.
 */
import { ref, watch } from 'vue'

const props = defineProps<{
  /** Ruta pública de la foto en la mediateca; null o vacía si no hay. */
  fotoUrl?: string | null
  /** Lado del avatar: la lista usa el pequeño y el perfil el grande. */
  grande?: boolean
}>()

const fallo = ref(false)
watch(() => props.fotoUrl, () => { fallo.value = false })
</script>

<template>
  <span class="avatar-funcionario" :class="{ 'avatar-funcionario--grande': grande }" data-avatar>
    <img v-if="fotoUrl && !fallo" :src="fotoUrl" alt="" loading="lazy" class="avatar-funcionario__foto" @error="fallo = true">
    <svg v-else class="avatar-funcionario__icono" viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-sin-foto>
      <circle cx="12" cy="8" r="4" />
      <path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8z" />
    </svg>
  </span>
</template>

<style scoped>
.avatar-funcionario {
  border: 1px solid var(--govcolor-silver);
  border-radius: 50%;
  height: 3rem;
  width: 3rem;
  flex: none;
  display: inline-grid;
  place-items: center;
  overflow: hidden;
  color: var(--color-texto-sobre-entidad-profunda);
  background: var(--color-superficie-entidad-profunda);
}

.avatar-funcionario--grande {
  height: 9rem;
  width: 9rem;
}

.avatar-funcionario__foto {
  height: 100%;
  width: 100%;
  object-fit: cover;
}

.avatar-funcionario__icono {
  height: 65%;
  width: 65%;
  fill: currentcolor;
}
</style>
