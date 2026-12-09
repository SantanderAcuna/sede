/**
 * F7.8 · Reglas de los formularios de evaluación de accesibilidad y certificado.
 *
 * Las mismas que aplica el servidor: aquí se comprueban antes de enviar para decir el problema junto a su campo.
 */
import { describe, expect, it } from 'vitest'
import {
  accionesDeCertificado,
  certificadoDe,
  certificadoVacio,
  cuerpoDeCertificado,
  cuerpoDeEvaluacion,
  esquemaDeCertificado,
  esquemaDeEvaluacion,
  esquemaDeRetiro,
  evaluacionVacia,
  fechaLegible,
  hoy,
  resultadoDe,
} from '../src/views/admin/accesibilidad/accesibilidad-logica'

const evaluacion = (extra = {}) => ({ ...evaluacionVacia(), criterio: 'CC1', url_evaluada: 'https://ejemplo.test/', evaluado_en: '2026-12-01', ...extra })
const certificado = (extra = {}) => ({ ...certificadoVacio(), emisor_nombre: 'Representante', emisor_cargo: 'Representante legal', fecha_emision: '2026-12-02', url_certificado: '/documentos/c.pdf', ...extra })
const mensajes = (resultado: { success: boolean; error?: { issues: Array<{ message: string }> } }) => (resultado.success ? [] : (resultado.error?.issues.map((i) => i.message) ?? []))

describe('esquemaDeEvaluacion', () => {
  it('acepta una evaluación completa y una que no cumple', () => {
    expect(esquemaDeEvaluacion.safeParse(evaluacion()).success).toBe(true)
    expect(esquemaDeEvaluacion.safeParse(evaluacion({ cumple: 'no', nivel_conformidad: '' })).success).toBe(true)
  })

  it('pide criterio, dirección válida y fecha que no sea futura', () => {
    expect(mensajes(esquemaDeEvaluacion.safeParse(evaluacion({ criterio: '' })))).toContain('Elija el criterio.')
    expect(mensajes(esquemaDeEvaluacion.safeParse(evaluacion({ url_evaluada: 'javascript:alert(1)' })))).toHaveLength(1)
    expect(mensajes(esquemaDeEvaluacion.safeParse(evaluacion({ evaluado_en: '2999-01-01' })))).toContain('La fecha de la evaluación no puede ser futura.')
    expect(mensajes(esquemaDeEvaluacion.safeParse(evaluacion({ evaluado_en: 'ayer' })))).toContain('Escriba una fecha válida.')
  })

  it('un criterio que cumple lleva su nivel', () => {
    expect(mensajes(esquemaDeEvaluacion.safeParse(evaluacion({ nivel_conformidad: '' })))).toContain('Un criterio que cumple lleva su nivel: A, AA o AAA.')
  })
})

describe('cuerpoDeEvaluacion', () => {
  it('lo que no cumple viaja como no_cumple y lo vacío como null', () => {
    expect(cuerpoDeEvaluacion(evaluacion({ cumple: 'no', nivel_conformidad: 'AA', herramienta: '  ', hallazgo: '' }))).toEqual({
      criterio: 'CC1',
      url_evaluada: 'https://ejemplo.test/',
      cumple: false,
      nivel_conformidad: 'no_cumple',
      herramienta: null,
      hallazgo: null,
      evidencia_documento_uuid: null,
      evaluado_en: '2026-12-01',
    })
    expect(cuerpoDeEvaluacion(evaluacion({ evidencia_documento_uuid: '11111111-1111-4111-8111-111111111111' })).evidencia_documento_uuid).toBe('11111111-1111-4111-8111-111111111111')
    expect(cuerpoDeEvaluacion(evaluacion({ herramienta: ' axe-core ' })).nivel_conformidad).toBe('AA')
  })
})

describe('esquemaDeCertificado', () => {
  it('acepta un borrador completo', () => {
    expect(esquemaDeCertificado.safeParse(certificado({ porcentaje_cumplimiento: '96.5', vigencia_hasta: '2027-12-02' })).success).toBe(true)
  })

  it('valida fechas, porcentaje y dirección', () => {
    expect(mensajes(esquemaDeCertificado.safeParse(certificado({ vigencia_hasta: '2026-01-01' })))).toContain('La vigencia no puede ser anterior a la emisión.')
    expect(mensajes(esquemaDeCertificado.safeParse(certificado({ fecha_emision: '2999-01-01' })))).toContain('La fecha de emisión no puede ser futura.')
    expect(mensajes(esquemaDeCertificado.safeParse(certificado({ porcentaje_cumplimiento: '120' })))).toContain('Escriba un porcentaje entre 0 y 100.')
    expect(mensajes(esquemaDeCertificado.safeParse(certificado({ url_certificado: 'ftp://x' })))).toHaveLength(1)
    expect(mensajes(esquemaDeCertificado.safeParse(certificado({ emisor_nombre: ' ' })))).toContain('Escriba el nombre de quien firma.')
  })

  it('el cuerpo lleva números y null donde no hay dato, y el borrador se vuelve a abrir igual', () => {
    expect(cuerpoDeCertificado(certificado({ porcentaje_cumplimiento: '96.5' })).porcentaje_cumplimiento).toBe(96.5)
    expect(cuerpoDeCertificado(certificado()).vigencia_hasta).toBeNull()
    const abierto = certificadoDe({
      uuid: 'u', type: 'certificado_accesibilidad', version: 2, emisor_nombre: 'A', emisor_cargo: 'B', fecha_emision: '2026-12-02', vigencia_hasta: null,
      nivel_wcag: 'AAA', url_certificado: '/c.pdf', porcentaje_cumplimiento: 80, estado: 'borrador', fecha_publicacion: null, retirado_en: null, motivo_retiro: null,
    })
    expect(abierto).toMatchObject({ vigencia_hasta: '', porcentaje_cumplimiento: '80', nivel_wcag: 'AAA' })
  })
})

describe('retiro y ayudas', () => {
  it('el motivo de un retiro lleva al menos 5 caracteres', () => {
    expect(esquemaDeRetiro.safeParse({ motivo: 'corto' }).success).toBe(true)
    expect(mensajes(esquemaDeRetiro.safeParse({ motivo: ' ab ' }))).toHaveLength(1)
  })

  it('cada estado del certificado ofrece lo que corresponde', () => {
    expect(accionesDeCertificado({ estado: 'borrador' })).toEqual({ editar: true, publicar: true, retirar: false })
    expect(accionesDeCertificado({ estado: 'publicado' })).toEqual({ editar: false, publicar: false, retirar: true })
    expect(accionesDeCertificado({ estado: 'retirado' })).toEqual({ editar: false, publicar: false, retirar: false })
  })

  it('el resultado y las fechas se leen como las lee una persona', () => {
    expect(resultadoDe({ cumple: true, nivel_conformidad: 'AA' })).toBe('Cumple (AA)')
    expect(resultadoDe({ cumple: false, nivel_conformidad: 'no_cumple' })).toBe('No cumple')
    expect(fechaLegible('2026-12-02')).toContain('2026')
    expect(hoy()).toMatch(/^\d{4}-\d{2}-\d{2}$/)
  })
})
