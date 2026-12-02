/** API de escalas salariales (F3). */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface EscalaSalarialItem {
  id: number
  codigo: string
  grado: string | null
  categoria: string | null
  valor: string | null
  fecha_publicacion: string | null
  retirado_en: string | null
}

export interface EscalaInput {
  codigo: string
  grado: string | null
  categoria: string | null
  valor: number | null
  publicar: boolean
}

export async function listar(perPage = 100): Promise<{ data: EscalaSalarialItem[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<EscalaSalarialItem>>('/panel/escalas', { params: { per_page: perPage } })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtener(id: number): Promise<EscalaSalarialItem> {
  return desenvolver((await http.get<ApiEnvelope<EscalaSalarialItem>>(`/panel/escalas/${id}`)).data)
}

export async function crear(datos: EscalaInput): Promise<EscalaSalarialItem> {
  return desenvolver((await http.post<ApiEnvelope<EscalaSalarialItem>>('/panel/escalas', datos)).data)
}

export async function actualizar(id: number, datos: EscalaInput): Promise<EscalaSalarialItem> {
  return desenvolver((await http.patch<ApiEnvelope<EscalaSalarialItem>>(`/panel/escalas/${id}`, datos)).data)
}

export async function retirar(id: number, motivo: string | null = null): Promise<EscalaSalarialItem> {
  return desenvolver((await http.delete<ApiEnvelope<EscalaSalarialItem>>(`/panel/escalas/${id}`, { data: { motivo_retiro: motivo } })).data)
}
