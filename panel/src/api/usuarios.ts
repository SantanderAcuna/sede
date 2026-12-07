/**
 * Servicio de los usuarios del panel.
 *
 * GET   /api/v1/panel/usuarios         → listar()
 * GET   /api/v1/panel/usuarios/{uuid}  → obtener()
 * POST  /api/v1/panel/usuarios         → crear()
 * PATCH /api/v1/panel/usuarios/{uuid}  → actualizar()
 *
 * Roles editoriales por sección (F7.6a):
 * GET    /api/v1/panel/roles-editoriales                          → listarRolesEditoriales()
 * GET    /api/v1/panel/usuarios/{uuid}/secciones-editoriales      → listarSeccionesEditoriales()
 * POST   /api/v1/panel/usuarios/{uuid}/secciones-editoriales      → otorgarSeccionEditorial()
 * DELETE /api/v1/panel/usuarios/{uuid}/secciones-editoriales/{id} → revocarSeccionEditorial()
 */
import { http, desenvolver, desenvolverPagina, type Pagina } from './client'
import type { ApiEnvelope, PaginatedEnvelope, UsuarioPanelEntrada, UsuarioPanelItem } from '@/types/api'

export const POR_PAGINA = 20

export interface ConsultaUsuarios {
  pagina?: number
  porPagina?: number
  q?: string
  estado?: string
  rol?: string
}

/** Solo viajan los filtros con valor. */
export async function listar(consulta: ConsultaUsuarios = {}): Promise<Pagina<UsuarioPanelItem>> {
  const params: Record<string, string | number> = {
    page: consulta.pagina ?? 1,
    per_page: consulta.porPagina ?? POR_PAGINA,
  }
  const q = consulta.q?.trim() ?? ''
  if (q !== '') params.q = q
  if (consulta.estado) params.estado = consulta.estado
  if (consulta.rol) params.rol = consulta.rol

  const respuesta = await http.get<PaginatedEnvelope<UsuarioPanelItem>>('/panel/usuarios', { params })
  return desenvolverPagina(respuesta.data)
}

export async function obtener(uuid: string): Promise<UsuarioPanelItem> {
  const respuesta = await http.get<ApiEnvelope<UsuarioPanelItem>>(`/panel/usuarios/${uuid}`)
  return desenvolver(respuesta.data)
}

export async function crear(datos: UsuarioPanelEntrada): Promise<UsuarioPanelItem> {
  const respuesta = await http.post<ApiEnvelope<UsuarioPanelItem>>('/panel/usuarios', datos)
  return desenvolver(respuesta.data)
}

export async function actualizar(uuid: string, datos: UsuarioPanelEntrada): Promise<UsuarioPanelItem> {
  const respuesta = await http.patch<ApiEnvelope<UsuarioPanelItem>>(`/panel/usuarios/${uuid}`, datos)
  return desenvolver(respuesta.data)
}

/** Un rol editorial que se puede dar en una sección (`editor`, `revisor`, `aprobador`, `administrador_contenido`). */
export interface RolEditorial {
  codigo: string
  nombre: string
}

/** Un rol editorial que una persona tiene en una sección: la página raíz y todas sus descendientes. */
export interface SeccionEditorial {
  id: number
  type: 'seccion_editorial'
  pagina: { uuid: string; clave: string }
  rol: RolEditorial
  otorgado_en: string | null
  otorgado_por: string | null
}

export async function listarRolesEditoriales(): Promise<RolEditorial[]> {
  const respuesta = await http.get<ApiEnvelope<RolEditorial[]>>('/panel/roles-editoriales')
  return desenvolver(respuesta.data)
}

export async function listarSeccionesEditoriales(usuarioUuid: string): Promise<SeccionEditorial[]> {
  const respuesta = await http.get<ApiEnvelope<SeccionEditorial[]>>(`/panel/usuarios/${usuarioUuid}/secciones-editoriales`)
  return desenvolver(respuesta.data)
}

export async function otorgarSeccionEditorial(usuarioUuid: string, paginaUuid: string, rol: string): Promise<SeccionEditorial> {
  const respuesta = await http.post<ApiEnvelope<SeccionEditorial>>(`/panel/usuarios/${usuarioUuid}/secciones-editoriales`, { pagina_uuid: paginaUuid, rol })
  return desenvolver(respuesta.data)
}

export async function revocarSeccionEditorial(usuarioUuid: string, permisoId: number): Promise<void> {
  await http.delete(`/panel/usuarios/${usuarioUuid}/secciones-editoriales/${permisoId}`)
}

