/**
 * Lógica de la pantalla de avisos del sitio (F7.6b), sin pantalla.
 *
 * Un aviso es un mensaje corto con su tipo, su ubicación y su vigencia. Las fechas se editan en hora local
 * (`datetime-local`) y viajan como fecha completa con su zona. El servidor valida de nuevo; aquí se valida antes de enviar
 * para decir el problema junto a su campo.
 */
import { z } from 'zod'
import type { AvisoAdmin, CuerpoDeAviso, EstadoDeAviso, UbicacionDeAviso } from '@/api/avisos'

export const MAXIMO_DEL_MENSAJE = 500

const MAXIMO_DEL_DESTINO = 1000
const PATRON_DE_DESTINO = /^(https?:\/\/\S+|\/(?!\/)\S*)$/i

export const ESTADOS: ReadonlyArray<{ valor: EstadoDeAviso; etiqueta: string; ayuda: string }> = [
  { valor: 'vigente', etiqueta: 'Vigente', ayuda: 'Se está mostrando en el sitio.' },
  { valor: 'programado', etiqueta: 'Programado', ayuda: 'Empieza más adelante.' },
  { valor: 'vencido', etiqueta: 'Vencido', ayuda: 'Su vigencia ya terminó.' },
  { valor: 'oculto', etiqueta: 'Oculto', ayuda: 'No se muestra porque no está marcado como visible.' },
  { valor: 'retirado', etiqueta: 'Retirado', ayuda: 'Se retiró del sitio; queda el motivo.' },
]

export const UBICACIONES: ReadonlyArray<{ valor: UbicacionDeAviso; etiqueta: string }> = [
  { valor: 'cabecera', etiqueta: 'Cabecera del sitio' },
  { valor: 'pie', etiqueta: 'Pie del sitio' },
  { valor: 'modal', etiqueta: 'Ventana emergente' },
]

/** Los tipos que siembra el catálogo; se usan solo si el catálogo del servidor no se puede leer. */
export const TIPOS_DE_AVISO_POR_OMISION: ReadonlyArray<{ codigo: string; nombre: string }> = [
  { codigo: 'informacion', nombre: 'Información' },
  { codigo: 'advertencia', nombre: 'Advertencia' },
  { codigo: 'urgente', nombre: 'Urgente' },
  { codigo: 'mantenimiento', nombre: 'Mantenimiento' },
]

export interface FormularioDeAviso {
  tipo: string
  mensaje: string
  url_destino: string
  ubicacion: UbicacionDeAviso
  vigente_desde: string
  vigente_hasta: string
  es_visible: boolean
}

export function formularioVacio(): FormularioDeAviso {
  return { tipo: '', mensaje: '', url_destino: '', ubicacion: 'cabecera', vigente_desde: '', vigente_hasta: '', es_visible: true }
}

export function formularioDe(aviso: AvisoAdmin): FormularioDeAviso {
  return {
    tipo: aviso.tipo.codigo,
    mensaje: aviso.mensaje,
    url_destino: aviso.url_destino ?? '',
    ubicacion: aviso.ubicacion,
    vigente_desde: aLocal(aviso.vigente_desde),
    vigente_hasta: aLocal(aviso.vigente_hasta),
    es_visible: aviso.es_visible,
  }
}

function dosDigitos(numero: number): string {
  return String(numero).padStart(2, '0')
}

/** De una fecha con zona al valor de un `datetime-local` (hora local, sin segundos); vacío si no hay fecha. */
export function aLocal(iso: string | null): string {
  if (iso === null || iso === '') return ''
  const fecha = new Date(iso)
  if (Number.isNaN(fecha.getTime())) return ''
  return `${fecha.getFullYear()}-${dosDigitos(fecha.getMonth() + 1)}-${dosDigitos(fecha.getDate())}T${dosDigitos(fecha.getHours())}:${dosDigitos(fecha.getMinutes())}`
}

/** Del valor de un `datetime-local` a una fecha completa con zona; `null` si está vacío o no es una fecha. */
export function aIso(local: string): string | null {
  if (local.trim() === '') return null
  const fecha = new Date(local)
  return Number.isNaN(fecha.getTime()) ? null : fecha.toISOString()
}

const CODIGOS_DE_UBICACION = UBICACIONES.map((u) => u.valor) as [UbicacionDeAviso, ...UbicacionDeAviso[]]

/** Las reglas del formulario de un aviso, declaradas una vez; TanStack Form las aplica por Standard Schema. */
export const esquemaDeAviso = z
  .object({
    tipo: z.string().min(1, 'Elija el tipo de aviso.'),
    mensaje: z.string().trim().min(1, 'Escriba el mensaje del aviso.').max(MAXIMO_DEL_MENSAJE, `El mensaje no puede pasar de ${MAXIMO_DEL_MENSAJE} caracteres.`),
    url_destino: z
      .string()
      .trim()
      .max(MAXIMO_DEL_DESTINO, 'Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».')
      .refine((destino) => destino === '' || PATRON_DE_DESTINO.test(destino), 'Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».'),
    ubicacion: z.enum(CODIGOS_DE_UBICACION),
    vigente_desde: z.string().refine((valor) => valor.trim() === '' || aIso(valor) !== null, 'Escriba una fecha válida.'),
    vigente_hasta: z.string().refine((valor) => valor.trim() === '' || aIso(valor) !== null, 'Escriba una fecha válida.'),
    es_visible: z.boolean(),
  })
  .superRefine((aviso, contexto) => {
    const desde = aIso(aviso.vigente_desde)
    const hasta = aIso(aviso.vigente_hasta)
    if (desde !== null && hasta !== null && hasta < desde) {
      contexto.addIssue({ code: 'custom', path: ['vigente_hasta'], message: 'La vigencia final no puede ser anterior a la inicial.' })
    }
  })

/** El motivo del retiro de un aviso: obligatorio, para que quede constancia. */
export const esquemaDeRetiro = z.object({
  motivo: z.string().trim().min(1, 'Escriba el motivo del retiro.').max(500, 'El motivo no puede pasar de 500 caracteres.'),
})

/** El cuerpo que se envía; texto vacío viaja como `null` para que el servidor lo quite. */
export function cuerpoDe(formulario: FormularioDeAviso): CuerpoDeAviso {
  const destino = formulario.url_destino.trim()
  return {
    tipo: formulario.tipo,
    mensaje: formulario.mensaje.trim(),
    url_destino: destino === '' ? null : destino,
    ubicacion: formulario.ubicacion,
    vigente_desde: aIso(formulario.vigente_desde),
    vigente_hasta: aIso(formulario.vigente_hasta),
    es_visible: formulario.es_visible,
  }
}

export function etiquetaDeEstado(estado: EstadoDeAviso): string {
  return ESTADOS.find((e) => e.valor === estado)?.etiqueta ?? estado
}

export function etiquetaDeUbicacion(ubicacion: UbicacionDeAviso): string {
  return UBICACIONES.find((u) => u.valor === ubicacion)?.etiqueta ?? ubicacion
}

/** Una persona lee la vigencia como «Desde … hasta …»; sin fechas, «Sin límite de fechas». */
export function resumenDeVigencia(aviso: AvisoAdmin): string {
  const formato = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'short' })
  const desde = aviso.vigente_desde === null ? null : formato.format(new Date(aviso.vigente_desde))
  const hasta = aviso.vigente_hasta === null ? null : formato.format(new Date(aviso.vigente_hasta))
  if (desde === null && hasta === null) return 'Sin límite de fechas'
  if (desde !== null && hasta !== null) return `Del ${desde} al ${hasta}`
  return desde !== null ? `Desde el ${desde}` : `Hasta el ${hasta}`
}

/** Solo un aviso retirado se puede reactivar y solo uno que no lo está se puede editar o retirar. */
export function acciones(aviso: AvisoAdmin): { editar: boolean; retirar: boolean; reactivar: boolean } {
  const retirado = aviso.estado === 'retirado'
  return { editar: !retirado, retirar: !retirado, reactivar: retirado }
}
