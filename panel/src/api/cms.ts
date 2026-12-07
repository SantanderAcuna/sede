/**
 * CMS del sitio desde el panel (F7.5b y F7.5c1): sitios, páginas, direcciones, versiones y flujo editorial.
 *
 * Qué puede hacer cada persona con una versión lo decide el servidor (rol editorial por sección): el cliente solo
 * muestra y envía. Los bloques de una versión se leen aquí; su edición llega en el corte siguiente.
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
  /** El sitio al que pertenece; con él se piden sus medios y sus demás páginas. */
  sitio_uuid: string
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

export interface VersionDetalle {
  uuid: string
  type: 'version_pagina'
  pagina_uuid: string
  idioma: string
  estado: CatalogoItem
  numero_version: number
  titulo: string
  resumen: string | null
  seo_titulo: string | null
  seo_descripcion: string | null
  seo_canonical: string | null
  seo_robots: string
  motivo_cambio: string | null
  programada_para: string | null
  publicada_en: string | null
  es_publicada: boolean
  retirado_en: string | null
  motivo_retiro: string | null
  /** Códigos de los estados a los que quien consulta puede pasar esta versión; solo viene en el detalle. */
  transiciones_disponibles?: string[]
  created_at: string | null
  updated_at: string | null
}

/** Un bloque de una versión tal como lo entrega el panel; `tipo` y `region` son los códigos del catálogo. */
export interface BloqueDetalle {
  uuid: string
  tipo: string
  region: string
  orden: number
  visible: boolean
  clase_css: string | null
  ancla: string | null
  contenido: Record<string, unknown>
}

export interface CatalogosDeBloques {
  tipos_bloque: CatalogoItem[]
  regiones: CatalogoItem[]
  tipos_aviso: CatalogoItem[]
  tipos_enlace: CatalogoItem[]
  categorias_noticia: CatalogoItem[]
  tipos_pagina: CatalogoItem[]
}

/** Lo que se envía al crear o editar un bloque; el contenido depende del tipo. */
export interface CuerpoDeBloqueEnvio {
  tipo?: string
  region?: string
  orden?: number
  visible?: boolean
  clase_css?: string | null
  ancla?: string | null
  contenido?: Record<string, unknown>
}

export interface CuerpoDePagina {
  es_inicio?: boolean
  orden?: number
  requiere_autenticacion?: boolean
  visible_mapa_sitio?: boolean
  activa?: boolean
}

export interface CuerpoDeVersionNueva {
  idioma: string
  titulo: string
  copiar_de?: string | null
}

export interface CuerpoDeVersionEditada {
  titulo: string
  resumen: string | null
  seo_titulo: string | null
  seo_descripcion: string | null
  seo_canonical: string | null
  seo_robots: string
  motivo_cambio: string | null
}

export interface CuerpoDeTransicion {
  estado: string
  motivo?: string | null
  programada_para?: string | null
}

export interface CuerpoDeRuta {
  idioma: string
  slug: string
  es_canonica?: boolean
}

export async function obtenerPagina(uuid: string): Promise<PaginaAdmin> {
  const respuesta = await http.get<ApiEnvelope<PaginaAdmin>>(`/panel/cms/paginas/${uuid}`)
  return desenvolver(respuesta.data)
}

export async function actualizarPagina(uuid: string, cuerpo: CuerpoDePagina): Promise<PaginaAdmin> {
  const respuesta = await http.patch<ApiEnvelope<PaginaAdmin>>(`/panel/cms/paginas/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function listarVersiones(paginaUuid: string): Promise<VersionDetalle[]> {
  const respuesta = await http.get<ApiEnvelope<VersionDetalle[]>>(`/panel/cms/paginas/${paginaUuid}/versiones`)
  return desenvolver(respuesta.data)
}

export async function obtenerVersion(uuid: string): Promise<VersionDetalle> {
  const respuesta = await http.get<ApiEnvelope<VersionDetalle>>(`/panel/cms/versiones/${uuid}`)
  return desenvolver(respuesta.data)
}

export async function crearVersion(paginaUuid: string, cuerpo: CuerpoDeVersionNueva): Promise<VersionDetalle> {
  const respuesta = await http.post<ApiEnvelope<VersionDetalle>>(`/panel/cms/paginas/${paginaUuid}/versiones`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarVersion(uuid: string, cuerpo: CuerpoDeVersionEditada): Promise<VersionDetalle> {
  const respuesta = await http.patch<ApiEnvelope<VersionDetalle>>(`/panel/cms/versiones/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function transicionarVersion(uuid: string, cuerpo: CuerpoDeTransicion): Promise<VersionDetalle> {
  const respuesta = await http.post<ApiEnvelope<VersionDetalle>>(`/panel/cms/versiones/${uuid}/transiciones`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function listarBloques(versionUuid: string): Promise<BloqueDetalle[]> {
  const respuesta = await http.get<ApiEnvelope<BloqueDetalle[]>>(`/panel/cms/versiones/${versionUuid}/bloques`)
  return desenvolver(respuesta.data)
}

export async function obtenerCatalogosDeBloques(): Promise<CatalogosDeBloques> {
  const respuesta = await http.get<ApiEnvelope<CatalogosDeBloques>>('/panel/cms/catalogos/bloques')
  return desenvolver(respuesta.data)
}

export async function crearBloque(versionUuid: string, cuerpo: CuerpoDeBloqueEnvio): Promise<BloqueDetalle> {
  const respuesta = await http.post<ApiEnvelope<BloqueDetalle>>(`/panel/cms/versiones/${versionUuid}/bloques`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarBloque(uuid: string, cuerpo: CuerpoDeBloqueEnvio): Promise<BloqueDetalle> {
  const respuesta = await http.patch<ApiEnvelope<BloqueDetalle>>(`/panel/cms/bloques/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function eliminarBloque(uuid: string): Promise<void> {
  await http.delete(`/panel/cms/bloques/${uuid}`)
}

/** Fija el orden de los bloques de una región: `uuids` lista todos los de la región en el orden deseado. */
export async function ordenarBloques(versionUuid: string, region: string, uuids: string[]): Promise<void> {
  await http.put(`/panel/cms/versiones/${versionUuid}/bloques/orden`, { region, bloques: uuids })
}

export async function crearRuta(paginaUuid: string, cuerpo: CuerpoDeRuta): Promise<RutaAdmin> {
  const respuesta = await http.post<ApiEnvelope<RutaAdmin>>(`/panel/cms/paginas/${paginaUuid}/rutas`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarRuta(rutaUuid: string, cuerpo: CuerpoDeRuta): Promise<RutaAdmin> {
  const respuesta = await http.patch<ApiEnvelope<RutaAdmin>>(`/panel/cms/rutas/${rutaUuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function eliminarRuta(rutaUuid: string): Promise<void> {
  await http.delete(`/panel/cms/rutas/${rutaUuid}`)
}
