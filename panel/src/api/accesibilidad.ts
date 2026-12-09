/**
 * Evaluación de accesibilidad y certificado desde el panel (F7.8): registrar y retirar evaluaciones, y llevar el certificado
 * del representante legal de borrador a publicado y, si hace falta, a retirado.
 *
 * Qué puede hacer cada persona lo decide el servidor (`accesibilidad.ver`, `crear`, `editar` y `publicar`, este último para
 * retirar una evaluación y publicar o retirar el certificado).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export type EstadoDeEvaluacion = 'vigente' | 'retirada'

export type EstadoDeCertificado = 'borrador' | 'publicado' | 'retirado'

export type NivelDeConformidad = 'A' | 'AA' | 'AAA'

export interface EvaluacionAdmin {
  uuid: string
  type: 'evaluacion_accesibilidad'
  criterio: { codigo: string; nombre: string }
  url_evaluada: string
  cumple: boolean
  nivel_conformidad: NivelDeConformidad | 'no_cumple' | null
  herramienta: string | null
  hallazgo: string | null
  /** Documento público que respalda la evaluación; el sitio lo enlaza junto al criterio. */
  evidencia: { uuid: string; titulo: string } | null
  evaluado_en: string
  evaluador: string | null
  estado: EstadoDeEvaluacion
  retirado_en: string | null
  motivo_retiro: string | null
  created_at: string | null
}

export interface CuerpoDeEvaluacion {
  criterio: string
  url_evaluada: string
  cumple: boolean
  nivel_conformidad: NivelDeConformidad | 'no_cumple'
  herramienta: string | null
  hallazgo: string | null
  evidencia_documento_uuid: string | null
  evaluado_en: string
}

export interface CertificadoAdmin {
  uuid: string
  type: 'certificado_accesibilidad'
  version: number
  emisor_nombre: string
  emisor_cargo: string
  fecha_emision: string
  vigencia_hasta: string | null
  nivel_wcag: NivelDeConformidad
  url_certificado: string
  porcentaje_cumplimiento: number | null
  estado: EstadoDeCertificado
  fecha_publicacion: string | null
  retirado_en: string | null
  motivo_retiro: string | null
}

export interface CuerpoDeCertificado {
  emisor_nombre: string
  emisor_cargo: string
  fecha_emision: string
  vigencia_hasta: string | null
  nivel_wcag: NivelDeConformidad
  url_certificado: string
  porcentaje_cumplimiento: number | null
}

export interface CriterioDeAccesibilidad {
  codigo: string
  nombre: string
}

export interface FiltrosDeEvaluaciones {
  criterio?: string
  estado?: EstadoDeEvaluacion | ''
  pagina?: number
  porPagina?: number
}

export async function listarEvaluaciones(filtros: FiltrosDeEvaluaciones = {}): Promise<{ data: EvaluacionAdmin[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<EvaluacionAdmin>>('/panel/accesibilidad/evaluaciones', {
    params: { criterio: filtros.criterio || undefined, estado: filtros.estado || undefined, page: filtros.pagina, por_pagina: filtros.porPagina },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function crearEvaluacion(cuerpo: CuerpoDeEvaluacion): Promise<EvaluacionAdmin> {
  const respuesta = await http.post<ApiEnvelope<EvaluacionAdmin>>('/panel/accesibilidad/evaluaciones', cuerpo)
  return desenvolver(respuesta.data)
}

export async function retirarEvaluacion(uuid: string, motivo: string): Promise<EvaluacionAdmin> {
  const respuesta = await http.post<ApiEnvelope<EvaluacionAdmin>>(`/panel/accesibilidad/evaluaciones/${uuid}/retirar`, { motivo })
  return desenvolver(respuesta.data)
}

export async function listarCertificados(): Promise<CertificadoAdmin[]> {
  const respuesta = await http.get<ApiEnvelope<CertificadoAdmin[]>>('/panel/accesibilidad/certificados')
  return desenvolver(respuesta.data)
}

export async function crearCertificado(cuerpo: CuerpoDeCertificado): Promise<CertificadoAdmin> {
  const respuesta = await http.post<ApiEnvelope<CertificadoAdmin>>('/panel/accesibilidad/certificados', cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarCertificado(uuid: string, cuerpo: CuerpoDeCertificado): Promise<CertificadoAdmin> {
  const respuesta = await http.patch<ApiEnvelope<CertificadoAdmin>>(`/panel/accesibilidad/certificados/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function publicarCertificado(uuid: string): Promise<CertificadoAdmin> {
  const respuesta = await http.post<ApiEnvelope<CertificadoAdmin>>(`/panel/accesibilidad/certificados/${uuid}/publicar`)
  return desenvolver(respuesta.data)
}

export async function retirarCertificado(uuid: string, motivo: string): Promise<CertificadoAdmin> {
  const respuesta = await http.post<ApiEnvelope<CertificadoAdmin>>(`/panel/accesibilidad/certificados/${uuid}/retirar`, { motivo })
  return desenvolver(respuesta.data)
}

/** Los 32 criterios del Anexo 1 con su nombre, para elegir al registrar una evaluación; los publica el sitio. */
export async function listarCriterios(): Promise<CriterioDeAccesibilidad[]> {
  const respuesta = await http.get<ApiEnvelope<{ criterios: CriterioDeAccesibilidad[] }>>('/accesibilidad/evaluacion')
  return desenvolver(respuesta.data).criterios.map((criterio) => ({ codigo: criterio.codigo, nombre: criterio.nombre }))
}
