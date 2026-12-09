import { describe, expect, it } from 'vitest'

import type { PaginaCms } from '../app/utils/cms'
import { conEvaluacionDeAccesibilidad, usaEvaluacionDeAccesibilidad, type EvaluacionPublica } from '../app/utils/evaluacion-accesibilidad'

const EVALUACION: EvaluacionPublica = {
  resumen: { total: 3, evaluados: 2, cumplen: 1, no_cumplen: 1, ultima_evaluacion: '2026-12-03' },
  criterios: [
    { codigo: 'CC1', nombre: 'Alternativa texto', es_obligatorio: true, estado: 'cumple', nivel_conformidad: 'AA', evaluado_en: '2026-12-01', evidencia: { titulo: 'Informe de la auditoría interna', url: '/api/v1/transparencia/documentos/informe/archivo' } },
    { codigo: 'CC2', nombre: 'Videos', es_obligatorio: true, estado: 'no_cumple', nivel_conformidad: 'no_cumple', evaluado_en: '2026-12-03' },
    { codigo: 'CC3', nombre: 'Guion', es_obligatorio: true, estado: 'sin_evaluar', nivel_conformidad: null, evaluado_en: null },
  ],
  certificado: { version: 2, emisor_nombre: 'Representante', emisor_cargo: 'Representante legal', fecha_emision: '2026-12-02', nivel_wcag: 'AA', url_certificado: 'https://ejemplo.test/c.pdf', vigencia_hasta: null, porcentaje_cumplimiento: 96.5 },
}

function pagina(...bloques: Array<{ tipo: string; contenido: Record<string, unknown> }>): PaginaCms {
  return { regiones: { principal: bloques } } as unknown as PaginaCms
}
const contenido = (p: PaginaCms): Record<string, unknown> => p.regiones.principal![0]!.contenido

describe('usaEvaluacionDeAccesibilidad', () => {
  it('solo cuando la página tiene el bloque', () => {
    expect(usaEvaluacionDeAccesibilidad(pagina({ tipo: 'criterios_accesibilidad', contenido: {} }))).toBe(true)
    expect(usaEvaluacionDeAccesibilidad(pagina({ tipo: 'texto_rico', contenido: { html: '<p>x</p>' } }))).toBe(false)
  })
})

describe('conEvaluacionDeAccesibilidad', () => {
  it('arma la tabla de criterios y el resumen en palabras', () => {
    const bloque = contenido(conEvaluacionDeAccesibilidad(pagina({ tipo: 'criterios_accesibilidad', contenido: {} }), EVALUACION))

    expect(bloque.resumen).toBe('2 de 3 criterios evaluados: 1 cumple y 1 no cumple. Última evaluación: 3 de diciembre de 2026.')
    expect(bloque.tabla).toMatchObject({ leyenda: 'Estado de cada criterio del Anexo 1', columnaEncabezadoFila: 'criterio' })
    const filas = (bloque.tabla as { filas: Array<{ celdas: Record<string, { texto: string }> }> }).filas
    expect(filas.map((f) => f.celdas.estado!.texto)).toEqual(['Cumple (AA)', 'No cumple', 'Sin evaluar'])
    expect(filas[0]!.celdas.criterio!.texto).toBe('CC1 · Alternativa texto')
    expect(filas[2]!.celdas.fecha!.texto).toBe('—')
    expect(filas[0]!.celdas.evidencia).toEqual({ texto: 'Informe de la auditoría interna', enlace: '/api/v1/transparencia/documentos/informe/archivo' })
    expect(filas[1]!.celdas.evidencia).toEqual({ texto: '—' })
    expect(bloque.certificado).toMatchObject({ version: 2, enlace: 'https://ejemplo.test/c.pdf' })
  })

  it('una evidencia con dirección insegura no se enlaza', () => {
    const insegura: EvaluacionPublica = { ...EVALUACION, criterios: [{ ...EVALUACION.criterios[0]!, evidencia: { titulo: 'X', url: 'javascript:alert(1)' } }] }
    const bloque = contenido(conEvaluacionDeAccesibilidad(pagina({ tipo: 'criterios_accesibilidad', contenido: {} }), insegura))

    expect((bloque.tabla as { filas: Array<{ celdas: Record<string, unknown> }> }).filas[0]!.celdas.evidencia).toEqual({ texto: '—' })
  })

  it('sin evaluaciones no declara cumplimiento', () => {
    const vacia: EvaluacionPublica = { ...EVALUACION, resumen: { total: 3, evaluados: 0, cumplen: 0, no_cumplen: 0, ultima_evaluacion: null }, certificado: null }
    const bloque = contenido(conEvaluacionDeAccesibilidad(pagina({ tipo: 'criterios_accesibilidad', contenido: {} }), vacia))

    expect(bloque.resumen).toBe('Todavía no hay criterios evaluados: 0 de 3.')
    expect(bloque.certificado).toBeNull()
  })

  it('si la API no responde deja el bloque sin datos, sin inventar', () => {
    const bloque = contenido(conEvaluacionDeAccesibilidad(pagina({ tipo: 'criterios_accesibilidad', contenido: {} }), null))

    expect(bloque.tabla).toBeNull()
    expect(bloque.resumen).toBeNull()
  })

  it('no toca otros bloques', () => {
    const otra = pagina({ tipo: 'texto_rico', contenido: { html: '<p>x</p>' } })
    expect(conEvaluacionDeAccesibilidad(otra, EVALUACION).regiones.principal![0]!.contenido).toEqual({ html: '<p>x</p>' })
  })
})
