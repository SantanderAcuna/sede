/**
 * Avisos breves del panel: lo que una acción terminó y la persona debe ver aunque haya mirado a otro lado.
 *
 * Es una lista compartida por toda la aplicación; `AvisosHost` la dibuja y la anuncia a los lectores de pantalla. Un aviso de
 * éxito o de información se retira solo; uno de error se queda hasta que se cierra, porque quien lo lee puede necesitar tiempo.
 */
import { readonly, ref, type Ref } from 'vue'

export type TipoDeAviso = 'exito' | 'error' | 'info'

export interface Aviso {
  /** Identificador único mientras la aplicación vive; sirve de clave y para cerrarlo. */
  id: number
  tipo: TipoDeAviso
  texto: string
}

/** Cuántos avisos se muestran a la vez: con más, el más antiguo se retira. */
export const MAXIMO_DE_AVISOS = 4

/** Cuánto dura un aviso de éxito o de información antes de retirarse solo, en milisegundos. */
export const DURACION_DEL_AVISO_MS = 8_000

const avisos = ref<Aviso[]>([])
let siguienteId = 1

export interface UsoDeAvisos {
  avisos: Readonly<Ref<readonly Aviso[]>>
  /** Agrega un aviso y devuelve su identificador. */
  avisar: (tipo: TipoDeAviso, texto: string) => number
  exito: (texto: string) => number
  error: (texto: string) => number
  info: (texto: string) => number
  /** Retira un aviso; si ya no está, no hace nada. */
  cerrar: (id: number) => void
}

export function useAvisos(): UsoDeAvisos {
  function avisar(tipo: TipoDeAviso, texto: string): number {
    const id = siguienteId++
    avisos.value = [...avisos.value, { id, tipo, texto }].slice(-MAXIMO_DE_AVISOS)
    return id
  }

  function cerrar(id: number): void {
    avisos.value = avisos.value.filter((aviso) => aviso.id !== id)
  }

  return {
    avisos: readonly(avisos),
    avisar,
    exito: (texto) => avisar('exito', texto),
    error: (texto) => avisar('error', texto),
    info: (texto) => avisar('info', texto),
    cerrar,
  }
}

/** Vacía la lista; lo usan las pruebas para empezar cada caso sin avisos de otro. */
export function reiniciarAvisos(): void {
  avisos.value = []
  siguienteId = 1
}
