/**
 * Catálogo de sedes físicas (T11, Fase 1).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface SedePanelItem {
  id: number
  uuid: string
  nombre: string | null
  direccion: string
  departamento: string | null
  departamento_id: number | null
  municipio: string | null
  municipio_id: number | null
  telefono: string | null
  correo: string | null
  es_principal: boolean
  horarios: Array<{ dia_semana: number; hora_inicio: string; hora_fin: string }>
}

export interface SedeInput {
  entidad_id: number
  nombre: string | null
  direccion: string
  departamento_id: number | null
  municipio_id: number | null
  corregimiento: string | null
  telefono: string | null
  correo: string | null
  codigo_postal: string | null
  es_principal: boolean
  horarios: Array<{ dia_semana: number; hora_inicio: string; hora_fin: string }>
}

interface PaginaSedes {
  data: SedePanelItem[]
  meta: PageMeta
}

export async function listar(perPage = 50): Promise<PaginaSedes> {
  const respuesta = await http.get<PaginatedEnvelope<SedePanelItem>>(
    '/panel/catalogos/sedes',
    { params: { per_page: perPage } },
  )
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function crear(datos: SedeInput): Promise<SedePanelItem> {
  const respuesta = await http.post<ApiEnvelope<SedePanelItem>>('/panel/catalogos/sedes', datos)
  return desenvolver(respuesta.data)
}

export async function actualizar(id: number, datos: SedeInput): Promise<SedePanelItem> {
  const respuesta = await http.patch<ApiEnvelope<SedePanelItem>>(`/panel/catalogos/sedes/${id}`, datos)
  return desenvolver(respuesta.data)
}

export async function retirar(id: number, motivo: string | null = null): Promise<void> {
  await http.delete(`/panel/catalogos/sedes/${id}`, { data: { motivo_retiro: motivo } })
}
