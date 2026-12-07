<script setup lang="ts">
/**
 * Dibuja los avisos de `useAvisos` en una esquina de la pantalla y los anuncia a los lectores de pantalla.
 *
 * Éxito e información son `role="status"` (se anuncian sin interrumpir); un error es `role="alert"`. Cada uno dice su tipo con
 * texto además de con color. Los de éxito e información se retiran solos a los ocho segundos, y el temporizador se detiene
 * mientras el puntero o el foco están sobre ellos, para que dé tiempo de leerlos (WCAG 2.2.1). Los errores no se retiran solos.
 */
import { onBeforeUnmount, watch } from 'vue'
import { DURACION_DEL_AVISO_MS, useAvisos, type Aviso, type TipoDeAviso } from '@/composables/useAvisos'

const { avisos, cerrar } = useAvisos()

const ETIQUETA: Readonly<Record<TipoDeAviso, string>> = { exito: 'Listo', error: 'Error', info: 'Aviso' }
const BORDE: Readonly<Record<TipoDeAviso, string>> = { exito: 'border-state-green', error: 'border-state-red', info: 'border-gov-blue' }

const temporizadores = new Map<number, ReturnType<typeof setTimeout>>()

function seRetiraSolo(aviso: Aviso): boolean {
  return aviso.tipo !== 'error'
}

function detener(id: number): void {
  const temporizador = temporizadores.get(id)
  if (temporizador !== undefined) clearTimeout(temporizador)
  temporizadores.delete(id)
}

function programar(aviso: Aviso): void {
  detener(aviso.id)
  if (!seRetiraSolo(aviso)) return
  temporizadores.set(aviso.id, setTimeout(() => cerrar(aviso.id), DURACION_DEL_AVISO_MS))
}

watch(
  () => [...avisos.value],
  (actuales) => {
    for (const aviso of actuales) {
      if (!temporizadores.has(aviso.id) && seRetiraSolo(aviso)) programar(aviso)
    }
    for (const id of [...temporizadores.keys()]) {
      if (!actuales.some((aviso) => aviso.id === id)) detener(id)
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  for (const id of [...temporizadores.keys()]) detener(id)
})
</script>

<template>
  <section aria-label="Avisos" class="pointer-events-none fixed inset-x-4 bottom-4 z-[60] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-4 sm:w-96">
    <div
      v-for="aviso in avisos"
      :key="aviso.id"
      :role="aviso.tipo === 'error' ? 'alert' : 'status'"
      class="pointer-events-auto flex w-full items-start gap-3 rounded-lg border-l-4 bg-surface p-3 text-sm text-text shadow-lg ring-1 ring-border"
      :class="BORDE[aviso.tipo]"
      @mouseenter="detener(aviso.id)"
      @mouseleave="programar(aviso)"
      @focusin="detener(aviso.id)"
      @focusout="programar(aviso)"
    >
      <p class="min-w-0 flex-1 break-words"><strong class="font-semibold">{{ ETIQUETA[aviso.tipo] }}.</strong> {{ aviso.texto }}</p>
      <button type="button" class="-m-1 grid h-11 w-11 shrink-0 place-items-center rounded-lg text-text-muted hover:bg-surface-alt focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue" aria-label="Cerrar el aviso" @click="cerrar(aviso.id)">
        <span aria-hidden="true">×</span>
      </button>
    </div>
  </section>
</template>
