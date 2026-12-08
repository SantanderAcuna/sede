/**
 * Decide qué error de un campo de TanStack Form se muestra.
 *
 * Primero el que devolvió el servidor (p. ej. «ya existe»); el del esquema de Zod solo después de que la persona tocó el
 * campo o intentó guardar, para no llenar de rojo un formulario recién abierto.
 */
import { ref, type Ref } from 'vue'
import { primerMensaje } from '@/views/admin/contenido/formularios-logica'

export interface ErrorDeCampo {
  /** Se vuelve `true` al intentar guardar; desde entonces se muestran los errores de todos los campos. */
  intentado: Ref<boolean>
  marcarIntento: () => void
  reiniciar: () => void
  /** El mensaje de un campo, o cadena vacía si no hay nada que mostrar. */
  errorDe: (campo: string, locales: readonly unknown[], tocado: boolean) => string
}

export function useErrorDeCampo(delServidor: () => Record<string, string | undefined>): ErrorDeCampo {
  const intentado = ref(false)

  return {
    intentado,
    marcarIntento: () => {
      intentado.value = true
    },
    reiniciar: () => {
      intentado.value = false
    },
    errorDe: (campo, locales, tocado) => {
      const servidor = delServidor()[campo]
      if (servidor !== undefined) return servidor
      return intentado.value || tocado ? primerMensaje(locales) : ''
    },
  }
}
