/**
 * Documentos de transparencia: tipos de la API pública y ayudas de presentación.
 *
 * `GET /transparencia/documentos` devuelve solo lo publicado y no retirado. Cada documento trae un
 * archivo propio (`archivo`) o una dirección externa (`url_externa`); la página enlaza el que exista.
 */
export interface DocumentoTransparencia {
  uuid: string
  slug: string
  titulo: string
  descripcion: string | null
  tipo: { codigo: string; nombre: string }
  subseccion: { codigo: string; nombre: string }
  fecha_documento: string | null
  formato_abierto: boolean
  archivo: { url: string; nombre: string; mime_type: string; tamano_bytes: number } | null
  url_externa: string | null
}

const BYTES_POR_KB = 1024
const BYTES_POR_MB = BYTES_POR_KB * 1024

/** Tamaño legible en español de Colombia: «480 KB» o «2,4 MB». */
export function tamanoLegible(bytes: number): string {
  if (bytes >= BYTES_POR_MB) {
    return `${(bytes / BYTES_POR_MB).toLocaleString('es-CO', { maximumFractionDigits: 1 })} MB`
  }
  return `${Math.max(1, Math.round(bytes / BYTES_POR_KB))} KB`
}

/** Formato del archivo para mostrar junto al enlace («PDF», «DOCX»…), o `null` si el documento es externo. */
export function formatoDelArchivo(documento: DocumentoTransparencia): string | null {
  if (documento.archivo === null) return null
  const extension = documento.archivo.nombre.split('.').pop() ?? ''
  return extension === '' || extension === documento.archivo.nombre ? 'Archivo' : extension.toUpperCase()
}

/** Dirección a la que apunta el documento, o `null` si no tiene ninguna (no debería ocurrir). */
export function enlaceDelDocumento(documento: DocumentoTransparencia): string | null {
  return documento.archivo?.url ?? documento.url_externa
}
