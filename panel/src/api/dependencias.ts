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
  /** Rótulo visible del tipo, en singular (por ejemplo «Secretaría»); null si no tiene tipo. */
  tipo_etiqueta: string | null
  mision: string | null
  vision: string | null
  organigrama_descripcion: string | null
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
  /** Rutas de las imágenes guardadas en la mediateca; null si no hay. */
  imagen_url: string | null
  organigrama_url: string | null
  responsable_foto_url: string | null
}

/** Qué imagen de la dependencia se sube: su logo, el organigrama de procedimientos o la foto de quien la dirige. */
export type CampoDeImagen = 'imagen' | 'organigrama' | 'responsable-foto'

export interface DependenciaInput {
  nombre: string
  codigo: string | null
  entidad_id: number
  dependencia_padre_id: number | null
  tipo?: string | null
  mision?: string | null
  vision?: string | null
  organigrama_descripcion?: string | null
  fuente_url?: string | null
  secciones?: { titulo: string; parrafos: string[] }[]
  responsable_perfil?: { formacion?: string[]; experiencia?: string[]; resumen?: string[] }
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

/** Máximo de filas por página que acepta la API (`per_page` mayor da 422). */
export const MAXIMO_POR_PAGINA = 100

/** Tope de páginas que se recorren, para no pedir sin fin si el servidor responde algo inesperado. */
const MAXIMO_DE_PAGINAS = 50

/**
 * Trae todas las dependencias activas, página por página.
 *
 * La estructura orgánica necesita verlas todas para armar la jerarquía; pedirlas de una vez con un
 * `per_page` mayor al máximo de la API da 422, así que se recorren las páginas de a 100.
 *
 * @return Todas las dependencias en el orden en que las entrega la API; vacío si no hay ninguna.
 */
export async function listarTodas(): Promise<DependenciaPanelItem[]> {
  const todas: DependenciaPanelItem[] = []

  for (let numero = 1; numero <= MAXIMO_DE_PAGINAS; numero++) {
    const respuesta = await http.get<PaginatedEnvelope<DependenciaPanelItem>>(
      '/panel/catalogos/dependencias',
      { params: { per_page: MAXIMO_POR_PAGINA, page: numero } },
    )
    const pagina = desenvolverPagina(respuesta.data)
    todas.push(...pagina.datos)

    if (numero >= pagina.meta.last_page) {
      break
    }
  }

  return todas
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

/**
 * Guarda o reemplaza una imagen de la dependencia en la mediateca.
 *
 * @param id Id de la dependencia.
 * @param campo Cuál de sus imágenes se sube.
 * @param archivo PNG, JPG o WebP de hasta 5 MB.
 */
export async function guardarImagen(id: number, campo: CampoDeImagen, archivo: File): Promise<void> {
  const datos = new FormData()
  datos.append('imagen', archivo)
  await http.post(`/panel/catalogos/dependencias/${id}/media/${campo}`, datos, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
}

/** Quita una imagen de la dependencia y la borra de la mediateca. */
export async function quitarImagen(id: number, campo: CampoDeImagen): Promise<void> {
  await http.delete(`/panel/catalogos/dependencias/${id}/media/${campo}`)
}
