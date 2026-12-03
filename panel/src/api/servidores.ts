/** API del directorio de servidores públicos (F3). */
import { http, desenvolver, desenvolverOpcional, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

/** Perfil público de un servidor, deducido de su cargo por el backend. */
export type PerfilServidor = 'alcalde' | 'secretario' | 'directivo' | 'funcionario'

export interface ServidorPanelItem {
  uuid: string
  nombres_apellidos: string
  numero_documento: string | null
  tipo_documento: { id: number; codigo: string; nombre: string } | null
  pais_nacimiento_id: number | null
  departamento_nacimiento_id: number | null
  ciudad_nacimiento: string | null
  es_pep: boolean
  /** Perfil deducido del cargo: alcalde, secretario, directivo o funcionario. */
  perfil: PerfilServidor
  perfil_etiqueta: string
  /** Dirige la dependencia de su vínculo; a lo sumo uno vigente por dependencia. */
  es_responsable: boolean
  /** Ruta del panel para ver la foto, publicada o no; null si no tiene. */
  foto_url: string | null
  fecha_publicacion: string | null
  retirado_en: string | null
  vinculacion: {
    id: number
    dependencia_id: number
    tipo_vinculacion_id: number
    cargo: string
    correo_institucional: string | null
    telefono_institucional: string | null
    escala_salarial_id: number | null
    desde: string
    hasta: string | null
    acto: string | null
    fecha_publicacion: string | null
  } | null
  formaciones?: FormacionServidor[]
  experiencias?: ExperienciaServidor[]
}

export interface FormacionServidor {
  nivel_educativo_id: number | null
  titulo: string | null
  institucion: string | null
  anio: number | null
}

export interface ExperienciaServidor {
  entidad: string | null
  cargo: string | null
  desde: string | null
  hasta: string | null
}

export interface ContratoPanelItem {
  uuid: string
  objeto: string
  valor_total: string | null
  fecha_inicio: string
  fecha_fin: string | null
  fecha_publicacion: string | null
  retirado_en: string | null
}

export interface ContratoInput {
  objeto: string
  valor_total: number | null
  fecha_inicio: string
  fecha_fin: string | null
  publicar: boolean
}

export interface ServidorInput {
  /** Obligatorio al crear; al editar puede faltar (el responsable cargado del portal oficial no tiene documento). */
  tipo_documento_id?: number
  numero_documento?: string
  nombres_apellidos: string
  pais_nacimiento_id: number | null
  departamento_nacimiento_id: number | null
  ciudad_nacimiento: string | null
  es_pep: boolean
  /** Marca al servidor como responsable de su dependencia; ausente conserva lo que había. */
  es_responsable?: boolean
  dependencia_id: number
  tipo_vinculacion_id: number
  cargo: string
  correo_institucional: string | null
  telefono_institucional: string | null
  escala_salarial_id: number | null
  desde: string
  hasta: string | null
  acto: string | null
  publicar: boolean
  formaciones?: FormacionServidor[]
  experiencias?: ExperienciaServidor[]
}

export async function listar(perPage = 100): Promise<{ data: ServidorPanelItem[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<ServidorPanelItem>>('/panel/servidores', { params: { per_page: perPage } })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtener(uuid: string): Promise<ServidorPanelItem> {
  return desenvolver((await http.get<ApiEnvelope<ServidorPanelItem>>(`/panel/servidores/${uuid}`)).data)
}

export async function obtenerContrato(uuid: string): Promise<ContratoPanelItem | null> {
  return desenvolverOpcional((await http.get<ApiEnvelope<ContratoPanelItem | null>>(`/panel/servidores/${uuid}/contrato`)).data)
}

export async function guardarContrato(uuid: string, datos: ContratoInput): Promise<ContratoPanelItem> {
  return desenvolver((await http.patch<ApiEnvelope<ContratoPanelItem>>(`/panel/servidores/${uuid}/contrato`, datos)).data)
}

export async function retirarContrato(uuid: string, motivo: string): Promise<void> {
  await http.delete(`/panel/servidores/${uuid}/contrato`, { data: { motivo_retiro: motivo } })
}

export async function crear(datos: ServidorInput): Promise<ServidorPanelItem> {
  return desenvolver((await http.post<ApiEnvelope<ServidorPanelItem>>('/panel/servidores', datos)).data)
}

export async function actualizar(uuid: string, datos: ServidorInput): Promise<ServidorPanelItem> {
  return desenvolver((await http.patch<ApiEnvelope<ServidorPanelItem>>(`/panel/servidores/${uuid}`, datos)).data)
}

export async function retirar(uuid: string, motivo: string | null = null): Promise<ServidorPanelItem> {
  return desenvolver((await http.delete<ApiEnvelope<ServidorPanelItem>>(`/panel/servidores/${uuid}`, { data: { motivo_retiro: motivo } })).data)
}

/** Guarda o reemplaza la foto de un servidor en la mediateca (PNG, JPG o WebP, hasta 5 MB). */
export async function guardarFoto(uuid: string, archivo: File): Promise<void> {
  const datos = new FormData()
  datos.append('imagen', archivo)
  await http.post(`/panel/servidores/${uuid}/foto`, datos, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
}

/** Quita la foto de un servidor y la borra de la mediateca. */
export async function quitarFoto(uuid: string): Promise<void> {
  await http.delete(`/panel/servidores/${uuid}/foto`)
}
