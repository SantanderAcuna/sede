/**
 * Catálogo de dependencias de la entidad (T11, Fase 1).
 *
 * GET   /api/v1/panel/catalogos/dependencias          → listar()
 * POST  /api/v1/panel/catalogos/dependencias          → crear()
 * PATCH /api/v1/panel/catalogos/dependencias/{id}     → actualizar()
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface DependenciaPanelItem {
  id: number
  uuid: string
  nombre: string
  codigo: string | null
  nivel_jerarquia: number
  tipo: string | null
  mision: string | null
  vision: string | null
  fuente_url: string | null
  secciones: { titulo: string; parrafos: string[] }[]
  responsable_perfil: { formacion?: string[]; experiencia?: string[]; resumen?: string[] }
  padre_id: number | null
  entidad_id: number | null
  correo: string | null
  extension: string | null
  funciones: string | null
  responsable_nombre: string | null
  responsable_cargo: string | null
  orden: number
}

export interface DependenciaInput {
  nombre: string
  codigo: string | null
  entidad_id: number
  dependencia_padre_id: number | null
  tipo?: string | null
  mision?: string | null
  vision?: string | null
  fuente_url?: string | null
  extension: string | null
  correo: string | null
  funciones: string | null
  responsable_nombre: string | null
  responsable_cargo: string | null
  orden: number
}

interface PaginaDependencias {
  data: DependenciaPanelItem[]
  meta: PageMeta
}

export async function listar(perPage = 50): Promise<PaginaDependencias> {
  const respuesta = await http.get<PaginatedEnvelope<DependenciaPanelItem>>(
    '/panel/catalogos/dependencias',
    { params: { per_page: perPage } },
  )
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtener(id: number): Promise<DependenciaPanelItem> {
  const respuesta = await http.get<ApiEnvelope<DependenciaPanelItem>>(`/panel/catalogos/dependencias/${id}`)
  return desenvolver(respuesta.data)
}

export async function crear(datos: DependenciaInput): Promise<DependenciaPanelItem> {
  const respuesta = await http.post<ApiEnvelope<DependenciaPanelItem>>('/panel/catalogos/dependencias', datos)
  return desenvolver(respuesta.data)
}

export async function actualizar(id: number, datos: DependenciaInput): Promise<DependenciaPanelItem> {
  const respuesta = await http.patch<ApiEnvelope<DependenciaPanelItem>>(`/panel/catalogos/dependencias/${id}`, datos)
  return desenvolver(respuesta.data)
}

export async function retirar(id: number, motivo: string | null = null): Promise<void> {
  await http.delete(`/panel/catalogos/dependencias/${id}`, { data: { motivo_retiro: motivo } })
}
