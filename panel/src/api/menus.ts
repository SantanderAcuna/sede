/**
 * Menú del sitio desde el panel (Fase 2).
 *
 * La lista y el formulario administran el menú público; el menú del panel sigue
 * en código y se filtra por `PERMISO_POR_RUTA`.
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface MenuPanelItem {
  id: number
  uuid: string
  slug: string
  etiqueta: string
  ruta: string | null
  descripcion: string | null
  ambito: 'sitio' | 'panel'
  ubicacion: { id: number; codigo: string } | null
  menu_id: number | null
  orden: number
  tipo: 'interno' | 'externo' | 'ancla' | 'modal'
  activo: boolean
  en_sitemap: boolean
  en_mapa_sitio: boolean
  icono: string | null
  permiso: string | null
  roles: Array<{ id: number; name: string }>
  retirado_en: string | null
}

export interface MenuInput {
  slug: string
  etiqueta: string
  ruta: string | null
  descripcion?: string | null
  ambito: 'sitio' | 'panel'
  ubicacion_id: number
  menu_id: number | null
  orden: number
  tipo: 'interno' | 'externo' | 'ancla' | 'modal'
  activo: boolean
  en_sitemap: boolean
  en_mapa_sitio: boolean
  icono?: string | null
  permiso?: string | null
  role_ids: number[]
}

export async function listar(perPage = 100): Promise<{ data: MenuPanelItem[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<MenuPanelItem>>('/panel/menus', {
    params: { per_page: perPage },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function crear(datos: MenuInput): Promise<MenuPanelItem> {
  const respuesta = await http.post<ApiEnvelope<MenuPanelItem>>('/panel/menus', datos)
  return desenvolver(respuesta.data)
}

export async function actualizar(id: number, datos: MenuInput): Promise<MenuPanelItem> {
  const respuesta = await http.patch<ApiEnvelope<MenuPanelItem>>(`/panel/menus/${id}`, datos)
  return desenvolver(respuesta.data)
}

export async function retirar(id: number, motivo: string | null = null): Promise<MenuPanelItem> {
  const respuesta = await http.delete<ApiEnvelope<MenuPanelItem>>(`/panel/menus/${id}`, {
    data: { motivo_retiro: motivo },
  })
  return desenvolver(respuesta.data)
}
