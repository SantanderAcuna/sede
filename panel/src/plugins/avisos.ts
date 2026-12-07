/**
 * Configuración de los avisos del panel (`vue3-toastify`).
 *
 * Éxito e información se anuncian como `status` y se retiran solos a los ocho segundos, con pausa mientras el puntero está
 * encima (WCAG 2.2.1); un error se anuncia como `alert` y se queda hasta que se cierra, porque quien lo lee puede necesitar
 * tiempo. Cada aviso se dispara con `toast.success(...)` o `toast.error(texto, OPCIONES_DE_ERROR)`.
 */
import { h } from 'vue'
import Vue3Toastify, { type CloseButtonProps, type ToastContainerOptions, type ToastOptions } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

/** Cuánto dura un aviso de éxito o de información antes de retirarse solo, en milisegundos. */
export const DURACION_DEL_AVISO_MS = 8_000

/** Cuántos avisos se muestran a la vez. */
export const MAXIMO_DE_AVISOS = 4

/** Texto del botón que cierra un aviso; la librería trae «close» en inglés. */
export const ETIQUETA_DE_CIERRE = 'Cerrar el aviso'

/** Botón de cierre con nombre en español (WCAG 3.1.2 y 4.1.2); conserva las clases de la librería para no cambiar su aspecto. */
export function botonDeCierre(props: CloseButtonProps) {
  return h('button', { class: `Toastify__close-button Toastify__close-button--${props.theme}`, type: 'button', 'aria-label': ETIQUETA_DE_CIERRE, onClick: props.closeToast }, '×')
}

export const OPCIONES_DE_AVISOS: ToastContainerOptions = {
  autoClose: DURACION_DEL_AVISO_MS,
  position: 'bottom-right',
  pauseOnHover: true,
  pauseOnFocusLoss: true,
  limit: MAXIMO_DE_AVISOS,
  theme: 'light',
  role: 'status',
  // La barra de avance se anuncia como «notification timer» en inglés y no aporta nada a quien usa lector de pantalla.
  hideProgressBar: true,
  closeButton: botonDeCierre,
}

/** Opciones de un aviso de error: no se retira solo y se anuncia de inmediato. */
export const OPCIONES_DE_ERROR: ToastOptions = { autoClose: false, role: 'alert' }

export { Vue3Toastify }
