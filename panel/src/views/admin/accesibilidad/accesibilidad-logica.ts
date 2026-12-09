/**
 * Lógica de la pantalla de evaluación de accesibilidad y certificado (F7.8), sin pantalla.
 *
 * Las reglas de cada formulario se declaran una vez como esquema de Zod y TanStack Form las aplica por Standard Schema. El
 * servidor valida de nuevo; aquí se valida antes de enviar para decir el problema junto a su campo.
 */
import { z } from 'zod'
import type { CertificadoAdmin, CuerpoDeCertificado, CuerpoDeEvaluacion, EstadoDeCertificado, EvaluacionAdmin, NivelDeConformidad } from '@/api/accesibilidad'

const PATRON_DE_DIRECCION = /^(https?:\/\/\S+|\/(?![/\\])\S*)$/i
const MENSAJE_DE_DIRECCION = 'Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».'
const MENSAJE_DE_FECHA = 'Escriba una fecha válida.'
const NIVELES: [NivelDeConformidad, ...NivelDeConformidad[]] = ['A', 'AA', 'AAA']

export const MAXIMO_DEL_HALLAZGO = 4000
export const MINIMO_DEL_MOTIVO = 5
export const MAXIMO_DEL_MOTIVO = 1000

export const NIVELES_DE_CONFORMIDAD: ReadonlyArray<{ valor: NivelDeConformidad; etiqueta: string }> = [
  { valor: 'A', etiqueta: 'A' },
  { valor: 'AA', etiqueta: 'AA' },
  { valor: 'AAA', etiqueta: 'AAA' },
]

export interface FormularioDeEvaluacion {
  criterio: string
  url_evaluada: string
  /** `si` o `no`: un campo de selección no maneja booleanos. */
  cumple: 'si' | 'no'
  nivel_conformidad: string
  herramienta: string
  hallazgo: string
  /** Uuid del documento de transparencia que respalda la evaluación; vacío si no hay. */
  evidencia_documento_uuid: string
  evaluado_en: string
}

export interface FormularioDeCertificado {
  emisor_nombre: string
  emisor_cargo: string
  fecha_emision: string
  vigencia_hasta: string
  nivel_wcag: string
  url_certificado: string
  porcentaje_cumplimiento: string
}

/** La fecha de hoy como la entiende un campo `date` (año-mes-día, hora local). */
export function hoy(): string {
  const fecha = new Date()
  return `${fecha.getFullYear()}-${String(fecha.getMonth() + 1).padStart(2, '0')}-${String(fecha.getDate()).padStart(2, '0')}`
}

export function evaluacionVacia(): FormularioDeEvaluacion {
  return { criterio: '', url_evaluada: '', cumple: 'si', nivel_conformidad: 'AA', herramienta: '', hallazgo: '', evidencia_documento_uuid: '', evaluado_en: hoy() }
}

export function certificadoVacio(): FormularioDeCertificado {
  return { emisor_nombre: '', emisor_cargo: '', fecha_emision: hoy(), vigencia_hasta: '', nivel_wcag: 'AA', url_certificado: '', porcentaje_cumplimiento: '' }
}

export function certificadoDe(certificado: CertificadoAdmin): FormularioDeCertificado {
  return {
    emisor_nombre: certificado.emisor_nombre,
    emisor_cargo: certificado.emisor_cargo,
    fecha_emision: certificado.fecha_emision,
    vigencia_hasta: certificado.vigencia_hasta ?? '',
    nivel_wcag: certificado.nivel_wcag,
    url_certificado: certificado.url_certificado,
    porcentaje_cumplimiento: certificado.porcentaje_cumplimiento === null ? '' : String(certificado.porcentaje_cumplimiento),
  }
}

const esFecha = (valor: string): boolean => /^\d{4}-\d{2}-\d{2}$/.test(valor) && !Number.isNaN(new Date(valor).getTime())

/** Las reglas de una evaluación: si el criterio cumple, lleva su nivel; la fecha no puede ser futura. */
export const esquemaDeEvaluacion = z
  .object({
    criterio: z.string().min(1, 'Elija el criterio.'),
    url_evaluada: z.string().trim().min(1, 'Escriba la dirección evaluada.').max(1000, MENSAJE_DE_DIRECCION).regex(PATRON_DE_DIRECCION, MENSAJE_DE_DIRECCION),
    cumple: z.enum(['si', 'no']),
    nivel_conformidad: z.string(),
    herramienta: z.string().trim().max(60, 'La herramienta no puede pasar de 60 caracteres.'),
    hallazgo: z.string().trim().max(MAXIMO_DEL_HALLAZGO, `El hallazgo no puede pasar de ${MAXIMO_DEL_HALLAZGO} caracteres.`),
    evidencia_documento_uuid: z.string(),
    evaluado_en: z.string().refine(esFecha, MENSAJE_DE_FECHA),
  })
  .superRefine((evaluacion, contexto) => {
    if (evaluacion.cumple === 'si' && !NIVELES.includes(evaluacion.nivel_conformidad as NivelDeConformidad)) {
      contexto.addIssue({ code: 'custom', path: ['nivel_conformidad'], message: 'Un criterio que cumple lleva su nivel: A, AA o AAA.' })
    }
    if (esFecha(evaluacion.evaluado_en) && evaluacion.evaluado_en > hoy()) {
      contexto.addIssue({ code: 'custom', path: ['evaluado_en'], message: 'La fecha de la evaluación no puede ser futura.' })
    }
  })

/** Las reglas del borrador de un certificado. */
export const esquemaDeCertificado = z
  .object({
    emisor_nombre: z.string().trim().min(1, 'Escriba el nombre de quien firma.').max(200, 'El nombre no puede pasar de 200 caracteres.'),
    emisor_cargo: z.string().trim().min(1, 'Escriba el cargo de quien firma.').max(200, 'El cargo no puede pasar de 200 caracteres.'),
    fecha_emision: z.string().refine(esFecha, MENSAJE_DE_FECHA),
    vigencia_hasta: z.string().refine((valor) => valor === '' || esFecha(valor), MENSAJE_DE_FECHA),
    nivel_wcag: z.enum(NIVELES, { error: 'Elija el nivel de conformidad.' }),
    url_certificado: z.string().trim().min(1, 'Escriba la dirección del certificado.').max(1000, MENSAJE_DE_DIRECCION).regex(PATRON_DE_DIRECCION, MENSAJE_DE_DIRECCION),
    porcentaje_cumplimiento: z
      .string()
      .trim()
      .refine((valor) => valor === '' || (/^\d{1,3}(\.\d{1,2})?$/.test(valor) && Number(valor) <= 100), 'Escriba un porcentaje entre 0 y 100.'),
  })
  .superRefine((certificado, contexto) => {
    if (esFecha(certificado.fecha_emision) && certificado.fecha_emision > hoy()) {
      contexto.addIssue({ code: 'custom', path: ['fecha_emision'], message: 'La fecha de emisión no puede ser futura.' })
    }
    if (certificado.vigencia_hasta !== '' && esFecha(certificado.fecha_emision) && certificado.vigencia_hasta < certificado.fecha_emision) {
      contexto.addIssue({ code: 'custom', path: ['vigencia_hasta'], message: 'La vigencia no puede ser anterior a la emisión.' })
    }
  })

/** El motivo de un retiro: obligatorio, para que quede constancia. */
export const esquemaDeRetiro = z.object({
  motivo: z.string().trim().min(MINIMO_DEL_MOTIVO, `Escriba el motivo del retiro (al menos ${MINIMO_DEL_MOTIVO} caracteres).`).max(MAXIMO_DEL_MOTIVO, `El motivo no puede pasar de ${MAXIMO_DEL_MOTIVO} caracteres.`),
})

/** El cuerpo de una evaluación; un criterio que no cumple viaja como `no_cumple`, sin nivel. */
export function cuerpoDeEvaluacion(formulario: FormularioDeEvaluacion): CuerpoDeEvaluacion {
  const cumple = formulario.cumple === 'si'
  const herramienta = formulario.herramienta.trim()
  const hallazgo = formulario.hallazgo.trim()
  return {
    criterio: formulario.criterio,
    url_evaluada: formulario.url_evaluada.trim(),
    cumple,
    nivel_conformidad: cumple ? (formulario.nivel_conformidad as NivelDeConformidad) : 'no_cumple',
    herramienta: herramienta === '' ? null : herramienta,
    hallazgo: hallazgo === '' ? null : hallazgo,
    evidencia_documento_uuid: formulario.evidencia_documento_uuid === '' ? null : formulario.evidencia_documento_uuid,
    evaluado_en: formulario.evaluado_en,
  }
}

/** El cuerpo de un certificado; lo vacío viaja como `null`. */
export function cuerpoDeCertificado(formulario: FormularioDeCertificado): CuerpoDeCertificado {
  const porcentaje = formulario.porcentaje_cumplimiento.trim()
  return {
    emisor_nombre: formulario.emisor_nombre.trim(),
    emisor_cargo: formulario.emisor_cargo.trim(),
    fecha_emision: formulario.fecha_emision,
    vigencia_hasta: formulario.vigencia_hasta === '' ? null : formulario.vigencia_hasta,
    nivel_wcag: formulario.nivel_wcag as NivelDeConformidad,
    url_certificado: formulario.url_certificado.trim(),
    porcentaje_cumplimiento: porcentaje === '' ? null : Number(porcentaje),
  }
}

/** Cómo se ve el resultado de una evaluación: «Cumple (AA)» o «No cumple». */
export function resultadoDe(evaluacion: Pick<EvaluacionAdmin, 'cumple' | 'nivel_conformidad'>): string {
  if (!evaluacion.cumple) return 'No cumple'
  return evaluacion.nivel_conformidad === null ? 'Cumple' : `Cumple (${evaluacion.nivel_conformidad})`
}

export const ETIQUETAS_DE_CERTIFICADO: Readonly<Record<EstadoDeCertificado, string>> = { borrador: 'Borrador', publicado: 'Publicado', retirado: 'Retirado' }

/** Qué se puede hacer con un certificado según su estado: editar y publicar el borrador, retirar el publicado. */
export function accionesDeCertificado(certificado: Pick<CertificadoAdmin, 'estado'>): { editar: boolean; publicar: boolean; retirar: boolean } {
  return { editar: certificado.estado === 'borrador', publicar: certificado.estado === 'borrador', retirar: certificado.estado === 'publicado' }
}

/** Una fecha `año-mes-día` como la lee una persona: «2 dic 2026». */
export function fechaLegible(fecha: string): string {
  const [anio, mes, dia] = fecha.split('-').map(Number)
  return new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium' }).format(new Date(anio ?? 0, (mes ?? 1) - 1, dia ?? 1))
}
