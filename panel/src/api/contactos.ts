/**
 * Catálogo de contactos de la entidad (T11, Fase 1).
 */
import { http, desenvolver, desenvolverPagina } from './client'
import type { ApiEnvelope, PageMeta, PaginatedEnvelope } from '../types/api'

export interface ContactoPanelItem {
  id: number
  uuid: string
  tipo: { id: number | null; codigo: string | null; nombre: string | null }
  valor: string
  prefijo_pais: string | null
  canal: string | null
  sede_id: number | null
  dependencia_id: number | null
}

export interface ContactoInput {
  tipo_contacto_id: number
  valor: string
  prefijo_pais: string | null
  canal: string | null
  sede_id: number | null
  dependencia_id: number | null
}

interface PaginaContactos {
  data: ContactoPanelItem[]
  meta: PageMeta
}

export async function listar(perPage = 50): Promise<PaginaContactos> {
  const respuesta = await http.get<PaginatedEnvelope<ContactoPanelItem>>(
    '/panel/catalogos/contactos',
    { params: { per_page: perPage } },
  )
  const pagina = desenvolverPagina(respuesta.data)
  return { data: pagina.datos, meta: pagina.meta }
}

export async function crear(datos: ContactoInput): Promise<ContactoPanelItem> {
  const respuesta = await http.post<ApiEnvelope<ContactoPanelItem>>('/panel/catalogos/contactos', datos)
  return desenvolver(respuesta.data)
}

export async function actualizar(id: number, datos: ContactoInput): Promise<ContactoPanelItem> {
  const respuesta = await http.patch<ApiEnvelope<ContactoPanelItem>>(`/panel/catalogos/contactos/${id}`, datos)
  return desenvolver(respuesta.data)
}

export async function retirar(id: number, motivo: string | null = null): Promise<void> {
  await http.delete(`/panel/catalogos/contactos/${id}`, { data: { motivo_retiro: motivo } })
}
