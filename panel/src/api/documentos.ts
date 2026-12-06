/**
 * Documentos de transparencia (Ley 1712) desde el panel.
 *
 * GET    /api/v1/panel/transparencia/documentos          → listar()
 * GET    /api/v1/panel/transparencia/documentos/{uuid}   → obtener()
 * POST   /api/v1/panel/transparencia/documentos          → crear()
 * POST   /api/v1/panel/transparencia/documentos/{uuid}   → actualizar()  (con `_method=PATCH`)
 * DELETE /api/v1/panel/transparencia/documentos/{uuid}   → retirar()
 *
 * El archivo viaja como `multipart/form-data`. PHP no lee archivos en una petición `PATCH`, así que la
 * edición se envía con `POST` y el campo `_method=PATCH`, que Laravel enruta como `PATCH`.
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export type EstadoDocumento = 'borrador' | 'publicado' | 'retirado'

export interface DocumentoPanelItem {
  uuid: string
  slug: string
  titulo: string
  descripcion: string | null
  tipo_id: number
  tipo: { codigo: string; nombre: string } | null
  subseccion: number
  subseccion_nombre: string
  fecha_documento: string | null
  formato_abierto: boolean
  url_externa: string | null
  archivo: { uuid: string; nombre: string; mime_type: string; tamano_bytes: number } | null
  estado: EstadoDocumento
  publicado_en: string | null
  retirado_en: string | null
  motivo_retiro: string | null
}

/** Lo que el formulario envía. `archivo` solo va si la persona eligió uno nuevo. */
export interface DocumentoEntrada {
  titulo: string
  descripcion: string
  tipo_id: number
  subseccion: number
  fecha_documento: string
  formato_abierto: boolean
  url_externa: string
  archivo: File | null
  publicar: boolean
}

const RUTA = '/panel/transparencia/documentos'
const TIEMPO_DE_SUBIDA_MS = 60_000

/** Convierte la entrada en el cuerpo multipart, sin enviar los campos vacíos opcionales. */
export function cuerpoDe(datos: DocumentoEntrada): FormData {
  const cuerpo = new FormData()
  cuerpo.append('titulo', datos.titulo)
  cuerpo.append('tipo_id', String(datos.tipo_id))
  cuerpo.append('subseccion', String(datos.subseccion))
  cuerpo.append('formato_abierto', datos.formato_abierto ? '1' : '0')
  cuerpo.append('publicar', datos.publicar ? '1' : '0')
  if (datos.descripcion !== '') cuerpo.append('descripcion', datos.descripcion)
  if (datos.fecha_documento !== '') cuerpo.append('fecha_documento', datos.fecha_documento)
  if (datos.url_externa !== '') cuerpo.append('url_externa', datos.url_externa)
  if (datos.archivo !== null) cuerpo.append('archivo', datos.archivo)
  return cuerpo
}

export async function listar(
  parametros: { q?: string; subseccion?: number; per_page?: number } = {},
): Promise<{ data: DocumentoPanelItem[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<DocumentoPanelItem>>(RUTA, {
    params: { per_page: 100, ...parametros },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtener(uuid: string): Promise<DocumentoPanelItem> {
  return desenvolver((await http.get<ApiEnvelope<DocumentoPanelItem>>(`${RUTA}/${uuid}`)).data)
}

export async function crear(datos: DocumentoEntrada): Promise<DocumentoPanelItem> {
  const respuesta = await http.post<ApiEnvelope<DocumentoPanelItem>>(RUTA, cuerpoDe(datos), {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: TIEMPO_DE_SUBIDA_MS,
  })
  return desenvolver(respuesta.data)
}

export async function actualizar(uuid: string, datos: DocumentoEntrada): Promise<DocumentoPanelItem> {
  const cuerpo = cuerpoDe(datos)
  cuerpo.append('_method', 'PATCH')
  const respuesta = await http.post<ApiEnvelope<DocumentoPanelItem>>(`${RUTA}/${uuid}`, cuerpo, {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: TIEMPO_DE_SUBIDA_MS,
  })
  return desenvolver(respuesta.data)
}

/** El retiro es lógico y pide el motivo: el documento deja de ser público pero se conserva. */
export async function retirar(uuid: string, motivo: string): Promise<DocumentoPanelItem> {
  const respuesta = await http.delete<ApiEnvelope<DocumentoPanelItem>>(`${RUTA}/${uuid}`, { data: { motivo } })
  return desenvolver(respuesta.data)
}
