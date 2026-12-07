/** API de hojas de vida de aspirantes (1.14). */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface HojaVidaPanelItem {
  uuid: string
  persona: { id: number; uuid: string; nombres_apellidos: string } | null
  cargo_aspirado: string
  proceso: string | null
  documento_url: string | null
  correo_comentarios: string
  fecha_publicacion: string | null
  fecha_retiro: string | null
}

export interface HojaVidaInput {
  persona_id: number
  cargo_aspirado: string
  proceso: string | null
  documento_url: string | null
  correo_comentarios: string
  publicar: boolean
}

export async function listar(perPage = 100): Promise<{ data: HojaVidaPanelItem[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<HojaVidaPanelItem>>('/panel/hojas-vida', { params: { per_page: perPage } })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtener(uuid: string): Promise<HojaVidaPanelItem> {
  return desenvolver((await http.get<ApiEnvelope<HojaVidaPanelItem>>(`/panel/hojas-vida/${uuid}`)).data)
}

export async function crear(datos: HojaVidaInput): Promise<HojaVidaPanelItem> {
  return desenvolver((await http.post<ApiEnvelope<HojaVidaPanelItem>>('/panel/hojas-vida', datos)).data)
}

export async function actualizar(uuid: string, datos: HojaVidaInput): Promise<HojaVidaPanelItem> {
  return desenvolver((await http.patch<ApiEnvelope<HojaVidaPanelItem>>(`/panel/hojas-vida/${uuid}`, datos)).data)
}

export async function retirar(uuid: string): Promise<HojaVidaPanelItem> {
  return desenvolver((await http.delete<ApiEnvelope<HojaVidaPanelItem>>(`/panel/hojas-vida/${uuid}`)).data)
}
