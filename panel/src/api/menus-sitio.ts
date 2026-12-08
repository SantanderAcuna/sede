/**
 * Menús del sitio en el CMS (F7.7): menús por ubicación con sus ítems anidados.
 *
 * Reemplaza al módulo de menús anterior (`api/menus.ts`, tabla `public.menus`). Qué puede hacer cada persona lo decide el
 * servidor con los permisos `menus.ver`, `menus.crear`, `menus.editar` y `menus.eliminar` (quitar un ítem).
 */
import { http, desenvolver } from './client'
import type { ApiEnvelope } from '../types/api'

/** Dirección que marca un ítem que solo agrupa a otros, sin enlace propio. */
export const DESTINO_AGRUPADOR = '#'

export type DestinoDeItem = 'pagina' | 'direccion'

export interface ItemDeMenuAdmin {
  uuid: string
  type: 'menu-item'
  padre_uuid: string | null
  etiqueta: string
  pagina: { uuid: string; clave: string } | null
  url_externa: string | null
  orden: number
  icono: string | null
  target: '_self' | '_blank'
  rel: string | null
  es_visible: boolean
  vigente_desde: string | null
  vigente_hasta: string | null
}

export interface MenuAdmin {
  uuid: string
  type: 'menu'
  clave: string
  nombre: string
  descripcion: string | null
  ubicacion: { codigo: string; nombre: string }
  maxima_profundidad: number
  es_visible: boolean
  orden: number
  /** Solo en el listado. */
  items_count?: number | null
  /** Solo en el detalle: planos, con `padre_uuid`. */
  items?: ItemDeMenuAdmin[]
  created_at: string | null
  updated_at: string | null
}

/** Lo que viaja al crear o editar un menú; al editar solo lo que cambia y sin `ubicacion`. */
export interface CuerpoDeMenu {
  clave?: string
  nombre?: string
  ubicacion?: string
  descripcion?: string | null
  maxima_profundidad?: number
  es_visible?: boolean
  orden?: number
}

/** Lo que viaja al crear o editar un ítem; al editar solo lo que cambia. */
export interface CuerpoDeItemDeMenu {
  etiqueta?: string
  pagina_uuid?: string | null
  url_externa?: string | null
  padre_uuid?: string | null
  orden?: number
  icono?: string | null
  target?: '_self' | '_blank'
  rel?: string | null
  es_visible?: boolean
  vigente_desde?: string | null
  vigente_hasta?: string | null
}

export async function listarMenus(sitioUuid: string): Promise<MenuAdmin[]> {
  const respuesta = await http.get<ApiEnvelope<MenuAdmin[]>>(`/panel/cms/sitios/${sitioUuid}/menus`)
  return desenvolver(respuesta.data)
}

export async function verMenu(uuid: string): Promise<MenuAdmin> {
  const respuesta = await http.get<ApiEnvelope<MenuAdmin>>(`/panel/cms/menus/${uuid}`)
  return desenvolver(respuesta.data)
}

export async function crearMenu(sitioUuid: string, cuerpo: CuerpoDeMenu): Promise<MenuAdmin> {
  const respuesta = await http.post<ApiEnvelope<MenuAdmin>>(`/panel/cms/sitios/${sitioUuid}/menus`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarMenu(uuid: string, cuerpo: CuerpoDeMenu): Promise<MenuAdmin> {
  const respuesta = await http.patch<ApiEnvelope<MenuAdmin>>(`/panel/cms/menus/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function agregarItemDeMenu(menuUuid: string, cuerpo: CuerpoDeItemDeMenu): Promise<ItemDeMenuAdmin> {
  const respuesta = await http.post<ApiEnvelope<ItemDeMenuAdmin>>(`/panel/cms/menus/${menuUuid}/items`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarItemDeMenu(uuid: string, cuerpo: CuerpoDeItemDeMenu): Promise<ItemDeMenuAdmin> {
  const respuesta = await http.patch<ApiEnvelope<ItemDeMenuAdmin>>(`/panel/cms/menu-items/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function eliminarItemDeMenu(uuid: string): Promise<void> {
  await http.delete(`/panel/cms/menu-items/${uuid}`)
}
