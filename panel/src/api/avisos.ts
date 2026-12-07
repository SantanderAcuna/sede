/**
 * Avisos del sitio desde el panel (F7.6b): listar, crear, editar, retirar y reactivar.
 *
 * Los avisos son del sitio; el panel pide los de un sitio por su uuid. Qué puede hacer cada persona lo decide el servidor
 * (`avisos.ver`, `avisos.crear`, `avisos.editar` y `avisos.publicar`, este último para retirar o reactivar).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export type EstadoDeAviso = 'vigente' | 'programado' | 'vencido' | 'oculto' | 'retirado'

export type UbicacionDeAviso = 'cabecera' | 'pie' | 'modal'

export interface AvisoAdmin {
  uuid: string
  type: 'aviso'
  tipo: { codigo: string; nombre: string }
  mensaje: string
  url_destino: string | null
  ubicacion: UbicacionDeAviso
  vigente_desde: string | null
  vigente_hasta: string | null
  es_visible: boolean
  estado: EstadoDeAviso
  fecha_publicacion: string | null
  retirado_en: string | null
  motivo_retiro: string | null
  created_at: string | null
  updated_at: string | null
}

/** Lo que viaja al crear o editar; al editar solo lo que cambia. */
export interface CuerpoDeAviso {
  tipo?: string
  mensaje?: string
  url_destino?: string | null
  ubicacion?: UbicacionDeAviso
  vigente_desde?: string | null
  vigente_hasta?: string | null
  es_visible?: boolean
}

export interface FiltrosDeAvisos {
  estado?: EstadoDeAviso | ''
  pagina?: number
  porPagina?: number
}

export async function listarAvisos(sitioUuid: string, filtros: FiltrosDeAvisos = {}): Promise<{ data: AvisoAdmin[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<AvisoAdmin>>(`/panel/cms/sitios/${sitioUuid}/avisos`, {
    params: { estado: filtros.estado || undefined, page: filtros.pagina, por_pagina: filtros.porPagina },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function crearAviso(sitioUuid: string, cuerpo: CuerpoDeAviso): Promise<AvisoAdmin> {
  const respuesta = await http.post<ApiEnvelope<AvisoAdmin>>(`/panel/cms/sitios/${sitioUuid}/avisos`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarAviso(uuid: string, cuerpo: CuerpoDeAviso): Promise<AvisoAdmin> {
  const respuesta = await http.patch<ApiEnvelope<AvisoAdmin>>(`/panel/cms/avisos/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function retirarAviso(uuid: string, motivo: string): Promise<AvisoAdmin> {
  const respuesta = await http.post<ApiEnvelope<AvisoAdmin>>(`/panel/cms/avisos/${uuid}/retirar`, { motivo })
  return desenvolver(respuesta.data)
}

export async function reactivarAviso(uuid: string): Promise<AvisoAdmin> {
  const respuesta = await http.post<ApiEnvelope<AvisoAdmin>>(`/panel/cms/avisos/${uuid}/reactivar`)
  return desenvolver(respuesta.data)
}
