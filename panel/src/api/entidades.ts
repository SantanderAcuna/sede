/**
 * Entidades de la sede desde el panel: la raíz y los entes adscritos.
 */
import { http, desenvolver } from './client'
import type { ApiEnvelope } from '@/types/api'

export interface EntidadPanelItem {
  id: number
  uuid: string
  nombre: string
  sigla: string | null
  nit: string | null
  entidad_padre_id: number | null
  mision: string | null
  vision: string | null
  retirado_en: string | null
}

export interface EntidadPanelInput {
  nombre: string
  sigla?: string | null
  nit?: string | null
  mision?: string | null
  vision?: string | null
  entidad_padre_id?: number | null
}

export async function listar(): Promise<{ data: EntidadPanelItem[]; meta: unknown }> {
  const respuesta = await http.get<ApiEnvelope<EntidadPanelItem[]>>('/panel/entidades', {
    params: { per_page: 100 },
  })
  return { data: desenvolver(respuesta.data), meta: (respuesta.data as { meta?: unknown }).meta }
}

export async function crear(datos: EntidadPanelInput): Promise<EntidadPanelItem> {
  const respuesta = await http.post<ApiEnvelope<EntidadPanelItem>>('/panel/entidades', datos)
  return desenvolver(respuesta.data)
}

export async function actualizar(id: number, datos: EntidadPanelInput): Promise<EntidadPanelItem> {
  const respuesta = await http.patch<ApiEnvelope<EntidadPanelItem>>(`/panel/entidades/${id}`, datos)
  return desenvolver(respuesta.data)
}

export async function retirar(id: number, motivo: string | null): Promise<EntidadPanelItem> {
  const respuesta = await http.delete<ApiEnvelope<EntidadPanelItem>>(`/panel/entidades/${id}`, {
    data: { motivo_retiro: motivo },
  })
  return desenvolver(respuesta.data)
}
