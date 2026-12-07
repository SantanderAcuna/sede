/**
 * Catálogos que alimentan los selectores de los formularios del panel.
 *
 * El panel no teclea ids: elige de una lista que viene del servidor.
 */
import { http, desenvolver } from './client'
import type { ApiEnvelope } from '@/types/api'

export interface Referencia {
  id: number
  nombre: string | null
}

export interface EntidadReferencia extends Referencia {
  entidad_padre_id: number | null
}

export interface DependenciaReferencia extends Referencia {
  entidad_id: number | null
  dependencia_padre_id: number | null
  nivel_jerarquia: number
}

export interface TipoContactoReferencia {
  id: number
  codigo: string
  nombre: string
}

export interface DepartamentoReferencia {
  id: number
  codigo: string
  nombre: string
}

export interface MunicipioReferencia {
  id: number
  codigo: string
  nombre: string
  departamento_id: number
}

export interface Referencias {
  entidades: EntidadReferencia[]
  dependencias: DependenciaReferencia[]
  tipos_contacto: TipoContactoReferencia[]
  tipos_dependencia: Array<{ codigo: string; nombre: string }>
  sedes: Referencia[]
  departamentos: DepartamentoReferencia[]
  municipios: MunicipioReferencia[]
  ubicaciones_menu: Array<{ id: number; codigo: string; nombre: string }>
  roles: Array<{ id: number; name: string }>
  tipos_documento: Array<{ id: number; codigo: string; nombre: string }>
  tipos_vinculacion: Array<{ id: number; codigo: string; nombre: string }>
  niveles_educativos: Array<{ id: number; codigo: string; nombre: string }>
  tipos_documento_publicable: Array<{ id: number; codigo: string; nombre: string }>
  escalas: Array<{ id: number; codigo: string; grado: string | null; categoria: string | null }>
  personas: Array<{ id: number; uuid: string; nombres_apellidos: string }>
  paises: Array<{ id: number; codigo: string; nombre: string }>
}

export async function obtener(): Promise<Referencias> {
  const respuesta = await http.get<ApiEnvelope<Referencias>>('/panel/catalogos/referencias')
  return desenvolver(respuesta.data)
}
