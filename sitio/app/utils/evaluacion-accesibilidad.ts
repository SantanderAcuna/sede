/**
 * La evaluación de accesibilidad dentro de una página del CMS (F7.8).
 *
 * El bloque `criterios_accesibilidad` no guarda datos: aquí se llena con lo que publica `GET /accesibilidad/evaluacion`, el
 * estado de cada criterio del Anexo 1 y el certificado vigente. Lo que nadie ha evaluado sale como «Sin evaluar»; la sede no
 * declara cumplimiento de lo que no se ha comprobado.
 */
import { urlSegura, type BloqueCms, type PaginaCms } from './cms'
import type { CeldaTabla, FilaTabla, TablaDeBloque } from './tabla-ordenable'

export type EstadoDeCriterio = 'cumple' | 'no_cumple' | 'sin_evaluar'

export interface CriterioPublico {
  codigo: string
  nombre: string
  es_obligatorio: boolean
  estado: EstadoDeCriterio
  nivel_conformidad: string | null
  evaluado_en: string | null
  /** Documento público que respalda la evaluación, si lo hay. */
  evidencia?: { titulo: string; url: string } | null
}

export interface CertificadoPublico {
  version: number
  emisor_nombre: string
  emisor_cargo: string
  fecha_emision: string
  nivel_wcag: string
  url_certificado: string
  vigencia_hasta: string | null
  porcentaje_cumplimiento: number | null
}

export interface EvaluacionPublica {
  resumen: { total: number; evaluados: number; cumplen: number; no_cumplen: number; ultima_evaluacion: string | null }
  criterios: CriterioPublico[]
  certificado: CertificadoPublico | null
}

export interface CertificadoParaMostrar {
  version: number
  emisor: string
  fecha: string
  nivel: string
  porcentaje: string | null
  enlace: string
}

const TIPO_DE_BLOQUE = 'criterios_accesibilidad'
const SIN_FECHA = '—'

function todosLosBloques(pagina: PaginaCms): BloqueCms[] {
  return Object.values(pagina.regiones).flatMap((bloques) => bloques ?? [])
}

export function usaEvaluacionDeAccesibilidad(pagina: PaginaCms): boolean {
  return todosLosBloques(pagina).some((bloque) => bloque.tipo === TIPO_DE_BLOQUE)
}

/** Una fecha `año-mes-día` como la lee una persona («3 de diciembre de 2026»); sin ella, un guion. */
export function fechaLegible(fecha: string | null): string {
  if (fecha === null) return SIN_FECHA
  const [anio, mes, dia] = fecha.split('-').map(Number)
  return new Intl.DateTimeFormat('es-CO', { dateStyle: 'long' }).format(new Date(anio ?? 0, (mes ?? 1) - 1, dia ?? 1))
}

function estadoLegible(criterio: CriterioPublico): string {
  if (criterio.estado === 'sin_evaluar') return 'Sin evaluar'
  if (criterio.estado === 'no_cumple') return 'No cumple'
  return criterio.nivel_conformidad === null ? 'Cumple' : `Cumple (${criterio.nivel_conformidad})`
}

function resumenLegible(resumen: EvaluacionPublica['resumen']): string {
  if (resumen.evaluados === 0) return `Todavía no hay criterios evaluados: 0 de ${resumen.total}.`
  const cumple = resumen.cumplen === 1 ? '1 cumple' : `${resumen.cumplen} cumplen`
  const noCumple = resumen.no_cumplen === 1 ? '1 no cumple' : `${resumen.no_cumplen} no cumplen`
  return `${resumen.evaluados} de ${resumen.total} criterios evaluados: ${cumple} y ${noCumple}. Última evaluación: ${fechaLegible(resumen.ultima_evaluacion)}.`
}

/** La evidencia como enlace con el nombre del documento; si no hay (o su dirección no es segura), un guion. */
function celdaDeEvidencia(criterio: CriterioPublico): CeldaTabla {
  const direccion = criterio.evidencia ? urlSegura(criterio.evidencia.url) : null
  if (criterio.evidencia === null || criterio.evidencia === undefined || direccion === null) return { texto: SIN_FECHA }
  return { texto: criterio.evidencia.titulo, enlace: direccion }
}

function tablaDeCriterios(criterios: CriterioPublico[]): TablaDeBloque {
  const filas: FilaTabla[] = criterios.map((criterio) => ({
    id: criterio.codigo,
    celdas: {
      criterio: { texto: `${criterio.codigo} · ${criterio.nombre}` },
      estado: { texto: estadoLegible(criterio) },
      fecha: { texto: fechaLegible(criterio.evaluado_en) },
      evidencia: celdaDeEvidencia(criterio),
    },
  }))
  return {
    leyenda: 'Estado de cada criterio del Anexo 1',
    columnas: [
      { clave: 'criterio', titulo: 'Criterio' },
      { clave: 'estado', titulo: 'Estado' },
      { clave: 'fecha', titulo: 'Última evaluación' },
      { clave: 'evidencia', titulo: 'Evidencia' },
    ],
    filas,
    columnaEncabezadoFila: 'criterio',
  }
}

function certificadoParaMostrar(certificado: CertificadoPublico | null): CertificadoParaMostrar | null {
  if (certificado === null) return null
  return {
    version: certificado.version,
    emisor: `${certificado.emisor_nombre}, ${certificado.emisor_cargo}`,
    fecha: fechaLegible(certificado.fecha_emision),
    nivel: certificado.nivel_wcag,
    porcentaje: certificado.porcentaje_cumplimiento === null ? null : `${certificado.porcentaje_cumplimiento} %`,
    enlace: certificado.url_certificado,
  }
}

/** La página con el bloque lleno; sin datos (la API no respondió) queda sin tabla ni resumen. */
export function conEvaluacionDeAccesibilidad(pagina: PaginaCms, evaluacion: EvaluacionPublica | null): PaginaCms {
  const regiones: PaginaCms['regiones'] = {}
  for (const [region, bloques] of Object.entries(pagina.regiones)) {
    regiones[region] = (bloques ?? []).map((bloque) => {
      if (bloque.tipo !== TIPO_DE_BLOQUE) return bloque
      const contenido =
        evaluacion === null
          ? { ...bloque.contenido, tabla: null, resumen: null, certificado: null }
          : { ...bloque.contenido, tabla: tablaDeCriterios(evaluacion.criterios), resumen: resumenLegible(evaluacion.resumen), certificado: certificadoParaMostrar(evaluacion.certificado) }
      return { ...bloque, contenido }
    })
  }
  return { ...pagina, regiones }
}
