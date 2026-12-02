<script setup lang="ts">
/**
 * Imagen de una ficha (logo, organigrama de procedimientos o foto) que se guarda en la mediateca.
 *
 * Muestra la imagen actual, deja elegir otra y la sube con «Guardar imagen»; «Quitar imagen» la
 * borra. Sin permiso de edición solo se ve. Quien la contiene pasa las dos operaciones, así el
 * componente no sabe de dependencias ni de servidores.
 */
import { computed, ref } from 'vue'
import { mensajeDeError } from '@/api/client'
import BaseButton from '@/components/base/BaseButton.vue'
import SubirImagen from '@/components/base/SubirImagen.vue'

const props = defineProps<{
  /** Título del bloque, por ejemplo «Foto del responsable». */
  titulo: string
  /** Ruta de la imagen guardada; null si la ficha no tiene. */
  url: string | null
  /** Texto que describe la imagen para quien no la ve. */
  descripcion: string
  /** Con false la imagen solo se ve. */
  puedeEditar: boolean
  /** Sube el archivo elegido; si falla, lanza el error de la petición. */
  guardar: (archivo: File) => Promise<void>
  /** Borra la imagen guardada; si falla, lanza el error de la petición. */
  quitar: () => Promise<void>
}>()

const emit = defineEmits<{ cambiada: [] }>()

const elegida = ref<File | null>(null)
const trabajando = ref(false)
const error = ref('')
const selector = ref<InstanceType<typeof SubirImagen> | null>(null)
const version = ref(0)

/** La ruta pública se cachea cinco minutos: tras un cambio se pide con otra marca para verla al instante. */
const actual = computed(() => (props.url === null ? null : { url: `${props.url}?v=${version.value}`, alt: props.descripcion }))

async function ejecutar(accion: () => Promise<void>): Promise<void> {
  trabajando.value = true
  error.value = ''
  try {
    await accion()
    version.value = Date.now()
    elegida.value = null
    selector.value?.reiniciar()
    emit('cambiada')
  } catch (causa) {
    error.value = mensajeDeError(causa, 'No se pudo completar la operación.')
  } finally {
    trabajando.value = false
  }
}
</script>

<template>
  <div class="space-y-3">
    <h3 class="text-sm font-medium text-slate-900">{{ titulo }}</h3>
    <SubirImagen v-if="puedeEditar" ref="selector" :actual="actual" :error="error" @seleccionada="(f: File) => (elegida = f)" />
    <img v-else-if="actual" :src="actual.url" :alt="descripcion" class="max-h-56 max-w-full rounded-lg border border-slate-200">
    <p v-else class="text-sm text-slate-600">Sin imagen. El sitio muestra el icono o el logo de respaldo.</p>

    <div v-if="puedeEditar" class="flex flex-wrap gap-2">
      <BaseButton type="button" size="sm" :loading="trabajando" :disabled="trabajando || elegida === null" @click="ejecutar(() => guardar(elegida as File))">
        Guardar imagen
      </BaseButton>
      <BaseButton v-if="url !== null" type="button" variant="ghost" size="sm" :disabled="trabajando" @click="ejecutar(quitar)">
        Quitar imagen
      </BaseButton>
    </div>
  </div>
</template>
