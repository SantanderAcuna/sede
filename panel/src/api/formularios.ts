/**
 * Formularios del sitio desde el panel (F7.6d): listar, crear, editar sus datos y administrar sus campos.
 *
 * Un formulario no se borra: se desactiva con `activo`. Los campos se identifican por su `id` (la tabla no tiene uuid) y se
 * ordenan enviando la lista completa de ids. Qué puede hacer cada persona lo decide el servidor (`formularios.ver`,
 * `formularios.crear` y `formularios.editar`, que cubre los campos).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export type TipoDeCampo = 'texto' | 'texto_largo' | 'correo' | 'telefono' | 'fecha' | 'numero' | 'seleccion' | 'casilla' | 'archivo'

export interface OpcionDeCampo {
  valor: string
  etiqueta: string
}

export interface CampoAdmin {
  id: number
  type: 'campo_formulario'
  tipo: { codigo: TipoDeCampo; nombre: string }
  nombre: string
  etiqueta: string
  ayuda: string | null
  requerido: boolean
  orden: number
  patron_validacion: string | null
  mensaje_error: string | null
  valor_defecto: string | null
  opciones: OpcionDeCampo[]
}

export interface FormularioAdmin {
  uuid: string
  type: 'formulario'
  clave: string
  nombre: string
  accion: string
  metodo: 'POST'
  mensaje_exito: string
  mensaje_error: string
  activo: boolean
  total_campos: number
  /** Solo en el detalle. */
  campos?: CampoAdmin[]
  created_at: string | null
  updated_at: string | null
}

/** Lo que viaja al crear o editar un formulario; al editar solo lo que cambia y sin la clave. */
export interface CuerpoDeFormulario {
  clave?: string
  nombre?: string
  accion?: string
  mensaje_exito?: string
  mensaje_error?: string
  activo?: boolean
}

/** Lo que viaja al crear o editar un campo; al editar solo lo que cambia. */
export interface CuerpoDeCampo {
  tipo?: TipoDeCampo
  nombre?: string
  etiqueta?: string
  ayuda?: string | null
  requerido?: boolean
  patron_validacion?: string | null
  mensaje_error?: string | null
  valor_defecto?: string | null
  opciones?: OpcionDeCampo[]
}

export interface FiltrosDeFormularios {
  q?: string
  /** `'1'` solo activos, `'0'` solo desactivados, vacío todos. */
  activo?: '0' | '1' | ''
  pagina?: number
  porPagina?: number
}

export async function listarFormularios(sitioUuid: string, filtros: FiltrosDeFormularios = {}): Promise<{ data: FormularioAdmin[]; meta: PageMeta }> {
  const respuesta = await http.get<PaginatedEnvelope<FormularioAdmin>>(`/panel/cms/sitios/${sitioUuid}/formularios`, {
    params: { q: filtros.q || undefined, activo: filtros.activo || undefined, page: filtros.pagina, por_pagina: filtros.porPagina },
  })
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function obtenerFormulario(uuid: string): Promise<FormularioAdmin> {
  const respuesta = await http.get<ApiEnvelope<FormularioAdmin>>(`/panel/cms/formularios/${uuid}`)
  return desenvolver(respuesta.data)
}

export async function crearFormulario(sitioUuid: string, cuerpo: CuerpoDeFormulario): Promise<FormularioAdmin> {
  const respuesta = await http.post<ApiEnvelope<FormularioAdmin>>(`/panel/cms/sitios/${sitioUuid}/formularios`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarFormulario(uuid: string, cuerpo: CuerpoDeFormulario): Promise<FormularioAdmin> {
  const respuesta = await http.patch<ApiEnvelope<FormularioAdmin>>(`/panel/cms/formularios/${uuid}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function agregarCampo(formularioUuid: string, cuerpo: CuerpoDeCampo): Promise<CampoAdmin> {
  const respuesta = await http.post<ApiEnvelope<CampoAdmin>>(`/panel/cms/formularios/${formularioUuid}/campos`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function actualizarCampo(formularioUuid: string, campoId: number, cuerpo: CuerpoDeCampo): Promise<CampoAdmin> {
  const respuesta = await http.patch<ApiEnvelope<CampoAdmin>>(`/panel/cms/formularios/${formularioUuid}/campos/${campoId}`, cuerpo)
  return desenvolver(respuesta.data)
}

export async function quitarCampo(formularioUuid: string, campoId: number): Promise<void> {
  await http.delete(`/panel/cms/formularios/${formularioUuid}/campos/${campoId}`)
}

export async function ordenarCampos(formularioUuid: string, ids: number[]): Promise<void> {
  await http.put(`/panel/cms/formularios/${formularioUuid}/campos/orden`, { campos: ids })
}
