/**
 * Redirecciones del sitio desde el panel (F7.6c): listar, crear, editar y eliminar.
 *
 * Una redirección lleva una dirección anterior a la nueva para no romper enlaces, o marca un contenido eliminado (410). Qué
 * puede hacer cada persona lo decide el servidor (`redirecciones.ver`, `crear`, `editar` y `eliminar`).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export type TipoDeRedireccion = '301' | '302' | '410'

export interface RedireccionAdmin {
  uuid: string
  type: 'redireccion'
  tipo: { codigo: TipoDeRedireccion; nombre: string }
  origen: string
  destino: string
  es_activa: boolean
  created_at: string | null
  updated_at: string | null
}

/** Lo que viaja al crear o editar; al editar solo lo que cambia. */
export interface CuerpoDeRedireccion {
  tipo?: TipoDeRedireccion
  origen?: string
  destino?: string | null
  es_activa?: boolean
}

export interface FiltrosDeRedirecciones {
  q?: string
  tipo?: TipoDeRedireccion | ''
  /** `'1'` solo activas, `'0'` solo apagadas, vacío todas. */
  activa?: '0' | '1' | ''
  pagina?: number
  porPagina?: number
}

export async function listarRedirecciones(sitioUuid: string, filtros: FiltrosDeRedirecciones = {}): Promise<{ data: RedireccionAdmin[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<RedireccionAdmin>>(`/panel/cms/sitios/${sitioUuid}/redirecciones`, {
    params: { q: filtros.q || undefined, tipo: filtros.tipo || undefined, activa: filtros.activa || undefined, page: filtros.pagina, por_pagina: filtros.porPagina },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function crearRedireccion(sitioUuid: string, cuerpo: CuerpoDeRedireccion): Promise<RedireccionAdmin> {
  const respuesta = await http.post<ApiEnvelope<RedireccionAdmin>>(`/panel/cms/sitios/${sitioUuid}/redirecciones`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarRedireccion(uuid: string, cuerpo: CuerpoDeRedireccion): Promise<RedireccionAdmin> {
  const respuesta = await http.patch<ApiEnvelope<RedireccionAdmin>>(`/panel/cms/redirecciones/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function eliminarRedireccion(uuid: string): Promise<void> {
  await http.delete(`/panel/cms/redirecciones/${uuid}`)
}
