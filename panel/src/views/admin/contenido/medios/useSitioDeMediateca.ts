/**
 * El sitio cuya Mediateca administra el panel: el sitio principal, o el primero si todos son micrositios.
 *
 * Lo comparten la lista y las vistas de subida: las dos empiezan pidiendo los sitios del CMS y esperan a tener uno.
 */
import { ref, type Ref } from 'vue'
import { listarSitios } from '@/api/cms'
import { mensajeDeError } from '@/api/client'

export interface SitioDeMediateca {
  sitioUuid: Ref<string>
  cargando: Ref<boolean>
  error: Ref<string | null>
  /** Pide los sitios y deja el uuid del que corresponde; vacío si no hay ninguno. */
  cargarSitio: () => Promise<void>
}

export function useSitioDeMediateca(): SitioDeMediateca {
  const sitioUuid = ref('')
  const cargando = ref(true)
  const error = ref<string | null>(null)

  async function cargarSitio(): Promise<void> {
    cargando.value = true
    error.value = null
    try {
      const sitios = await listarSitios()
      sitioUuid.value = (sitios.find((sitio) => !sitio.es_micrositio) ?? sitios[0])?.uuid ?? ''
    } catch (e) {
      error.value = mensajeDeError(e, 'No se pudo cargar la mediateca.')
    } finally {
      cargando.value = false
    }
  }

  return { sitioUuid, cargando, error, cargarSitio }
}
