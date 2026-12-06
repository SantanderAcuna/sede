/**
 * CMS del sitio desde el panel (F7.5b): sitios y páginas.
 *
 * Solo lectura por ahora: la lista de páginas con su versión más reciente. El alta, la edición y el flujo editorial
 * llegan con el editor de páginas.
 */
import { http, desenvolver } from './client'
import type { ApiEnvelope } from '../types/api'

export interface CatalogoItem {
  codigo: string
  nombre: string
}

export interface RutaAdmin {
  uuid: string
  type: 'ruta'
  idioma: string
  slug: string
  es_canonica: boolean
  es_actual: boolean
}

/** Resumen de la versión más reciente que trae la lista; `null` si la página aún no tiene ninguna. */
export interface VersionResumen {
  uuid: string
  numero_version: number
  titulo: string
  estado: CatalogoItem
  updated_at: string | null
}

export interface PaginaAdmin {
  uuid: string
  type: 'pagina'
  clave: string
  tipo: CatalogoItem
  padre_uuid: string | null
  es_inicio: boolean
  orden: number
  requiere_autenticacion: boolean
  visible_mapa_sitio: boolean
  activa: boolean
  rutas: RutaAdmin[]
  version_actual: VersionResumen | null
  created_at: string | null
  updated_at: string | null
}

export interface SitioCms {
  uuid: string
  type: 'sitio'
  nombre: string
  slug: string
  es_micrositio: boolean
  dominio_principal: string | null
  url_base: string | null
  activo: boolean
}

export async function listarSitios(): Promise<SitioCms[]> {
  const respuesta = await http.get<ApiEnvelope<SitioCms[]>>('/panel/cms/sitios')
  return desenvolver(respuesta.data)
}

/** Las páginas de un sitio, cada una con su versión más reciente. */
export async function listarPaginas(sitioUuid: string): Promise<PaginaAdmin[]> {
  const respuesta = await http.get<ApiEnvelope<PaginaAdmin[]>>(`/panel/cms/sitios/${sitioUuid}/paginas`)
  return desenvolver(respuesta.data)
}
