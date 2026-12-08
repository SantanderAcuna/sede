/**
 * Mediateca del sitio desde el panel (F7.5d): listar, subir, editar la ficha y eliminar.
 *
 * Los medios son del sitio; el panel pide los de un sitio por su uuid. Qué puede hacer cada persona lo decide el servidor
 * (`archivos.ver`, `archivos.crear`, `archivos.editar`, `archivos.eliminar`).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface TipoDeMedio {
  codigo: string
  nombre: string
}

export interface ArchivoDeMedio {
  uuid: string
  nombre_original: string
  mime: string
  bytes: number
  hash_sha256: string | null
}

/** Una variante responsiva de una imagen: la misma imagen más angosta y en WebP. */
export interface VarianteDeMedio {
  sufijo: string
  formato: string
  ancho_px: number | null
  alto_px: number | null
  bytes: number | null
}

export interface MedioAdmin {
  uuid: string
  type: 'medio'
  nombre: string
  tipo: TipoDeMedio
  alt_defecto: string | null
  /** La imagen es decorativa: su texto alternativo va vacío a propósito (WCAG 1.1.1). */
  es_decorativo: boolean
  credito: string | null
  licencia: string | null
  ancho_px: number | null
  alto_px: number | null
  idioma: string | null
  es_publico: boolean
  /** Cuándo se retiró; `null` si está activo. Un medio retirado no se sirve al público. */
  retirado_en: string | null
  motivo_retiro: string | null
  /** Solo las imágenes grandes tienen variantes; vacía en documentos, GIF e imágenes pequeñas. */
  variantes?: VarianteDeMedio[]
  archivo: ArchivoDeMedio
  created_at: string | null
  updated_at: string | null
}

/** Un lugar donde se usa un medio: la tabla y la columna que lo referencian, y cuántas veces. */
export interface UsoDeMedio {
  tabla: string
  columna: string
  cantidad: number
}

export interface MedioConUsos extends MedioAdmin {
  usos: UsoDeMedio[]
}

/** Cómo se ordena la lista; el servidor rechaza cualquier otro valor (ver `OrdenDeMedios` en el backend). */
export type OrdenDeMedios = 'recientes' | 'antiguos' | 'nombre' | 'nombre_desc'

export interface FiltrosDeMedios {
  q?: string
  tipo?: string
  orden?: OrdenDeMedios
  /** `true` lista solo los retirados; por omisión, los activos. */
  retirados?: boolean
  pagina?: number
  porPagina?: number
}

export interface CuerpoDeFicha {
  nombre: string | null
  alt_defecto: string | null
  es_decorativo: boolean
  credito: string | null
  licencia: string | null
  es_publico: boolean
}

export async function listarMedios(sitioUuid: string, filtros: FiltrosDeMedios = {}): Promise<{ data: MedioAdmin[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<MedioAdmin>>(`/panel/cms/sitios/${sitioUuid}/medios`, {
    params: { q: filtros.q || undefined, tipo: filtros.tipo || undefined, orden: filtros.orden, retirados: filtros.retirados ? true : undefined, page: filtros.pagina, por_pagina: filtros.porPagina },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtenerMedio(uuid: string): Promise<MedioConUsos> {
  const respuesta = await http.get<ApiEnvelope<MedioConUsos>>(`/panel/cms/medios/${uuid}`)
  return desenvolver(respuesta.data)
}

const TIEMPO_DE_SUBIDA_MS = 60_000

/**
 * Sube un archivo con su ficha; el cuerpo es `multipart/form-data` (ver `datosDeSubida`). `alProgreso` recibe el avance del envío de 0 a 100.
 *
 * El cliente envía JSON por omisión: sin indicar `multipart/form-data` el archivo no viaja y el servidor responde
 * «El campo archivo es obligatorio.».
 */
export async function subirMedio(sitioUuid: string, datos: FormData, alProgreso?: (porcentaje: number) => void): Promise<MedioAdmin> {
  const respuesta = await http.post<ApiEnvelope<MedioAdmin>>(`/panel/cms/sitios/${sitioUuid}/medios`, datos, {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: TIEMPO_DE_SUBIDA_MS,
    onUploadProgress: (evento) => {
      if (alProgreso !== undefined && evento.total !== undefined && evento.total > 0) alProgreso(Math.round((evento.loaded * 100) / evento.total))
    },
  })
  return desenvolver(respuesta.data)
}

export async function actualizarMedio(uuid: string, cuerpo: CuerpoDeFicha): Promise<MedioAdmin> {
  const respuesta = await http.patch<ApiEnvelope<MedioAdmin>>(`/panel/cms/medios/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

/** Retira el medio (no lo borra): deja de servirse al público y se puede reactivar. El servidor lo rechaza con 409 si algo lo usa. */
export async function retirarMedio(uuid: string, motivo: string): Promise<MedioAdmin> {
  const respuesta = await http.post<ApiEnvelope<MedioAdmin>>(`/panel/cms/medios/${uuid}/retirar`, { motivo_retiro: motivo })
  return desenvolver(respuesta.data)
}

export async function reactivarMedio(uuid: string): Promise<MedioAdmin> {
  const respuesta = await http.post<ApiEnvelope<MedioAdmin>>(`/panel/cms/medios/${uuid}/reactivar`)
  return desenvolver(respuesta.data)
}
