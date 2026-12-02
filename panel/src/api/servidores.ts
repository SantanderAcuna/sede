/** API del directorio de servidores públicos (F3). */
import { http, desenvolver, desenvolverOpcional, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface ServidorPanelItem {
  uuid: string
  nombres_apellidos: string
  numero_documento: string | null
  tipo_documento: { id: number; codigo: string; nombre: string } | null
  pais_nacimiento_id: number | null
  departamento_nacimiento_id: number | null
  ciudad_nacimiento: string | null
  es_pep: boolean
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
  tipo_documento_id: number
  numero_documento?: string
  nombres_apellidos: string
  pais_nacimiento_id: number | null
  departamento_nacimiento_id: number | null
  ciudad_nacimiento: string | null
  es_pep: boolean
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
