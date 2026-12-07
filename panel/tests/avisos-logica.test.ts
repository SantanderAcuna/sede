/**
 * F7.6b · Lógica de la pantalla de avisos del sitio.
 */
import { describe, expect, it } from 'vitest'
import type { AvisoAdmin } from '../src/api/avisos'
import {
  MAXIMO_DEL_MENSAJE,
  aIso,
  aLocal,
  acciones,
  cuerpoDe,
  etiquetaDeEstado,
  formularioDe,
  formularioVacio,
  resumenDeVigencia,
  validar,
} from '../src/views/admin/contenido/avisos-logica'

const aviso = (extra: Partial<AvisoAdmin> = {}): AvisoAdmin => ({
  uuid: 'a1', type: 'aviso', tipo: { codigo: 'urgente', nombre: 'Urgente' }, mensaje: 'Cierre por obras', url_destino: '/tramites', ubicacion: 'modal',
  vigente_desde: null, vigente_hasta: null, es_visible: true, estado: 'vigente', fecha_publicacion: null, retirado_en: null, motivo_retiro: null,
  created_at: null, updated_at: null, ...extra,
})

describe('validar', () => {
  const completo = { ...formularioVacio(), tipo: 'informacion', mensaje: 'Hola' }

  it('un formulario vacío pide el tipo y el mensaje', () => {
    expect(validar(formularioVacio())).toEqual({ tipo: 'Elija el tipo de aviso.', mensaje: 'Escriba el mensaje del aviso.' })
  })

  it('un aviso mínimo es válido', () => {
    expect(validar(completo)).toEqual({})
  })

  it('el mensaje no puede pasar del máximo', () => {
    expect(validar({ ...completo, mensaje: 'a'.repeat(MAXIMO_DEL_MENSAJE) })).toEqual({})
    expect(validar({ ...completo, mensaje: 'a'.repeat(MAXIMO_DEL_MENSAJE + 1) }).mensaje).toContain('500')
  })

  it('el destino admite https, http y rutas del sitio, y rechaza el resto', () => {
    for (const bueno of ['https://www.gov.co/x', 'http://x.co', '/tramites/licencias', '/']) {
      expect(validar({ ...completo, url_destino: bueno })).toEqual({})
    }
    for (const malo of ['javascript:alert(1)', '//otro.sitio/x', 'tramites', 'ftp://x.co', 'https://con espacio']) {
      expect(validar({ ...completo, url_destino: malo }).url_destino).toBeDefined()
    }
  })

  it('la vigencia final no puede ser anterior a la inicial', () => {
    expect(validar({ ...completo, vigente_desde: '2026-12-10T08:00', vigente_hasta: '2026-12-01T08:00' }).vigente_hasta).toContain('anterior')
    expect(validar({ ...completo, vigente_desde: '2026-12-01T08:00', vigente_hasta: '2026-12-10T08:00' })).toEqual({})
    expect(validar({ ...completo, vigente_hasta: '2026-12-10T08:00' })).toEqual({})
  })
})

describe('fechas', () => {
  it('ida y vuelta entre el campo local y la fecha completa', () => {
    expect(aLocal(aIso('2026-12-10T08:30'))).toBe('2026-12-10T08:30')
  })

  it('lo vacío o inválido no es una fecha', () => {
    expect(aIso('')).toBeNull()
    expect(aIso('no es fecha')).toBeNull()
    expect(aLocal(null)).toBe('')
    expect(aLocal('no es fecha')).toBe('')
  })
})

describe('cuerpoDe y formularioDe', () => {
  it('quita los espacios y manda null en lo vacío', () => {
    const cuerpo = cuerpoDe({ ...formularioVacio(), tipo: 'informacion', mensaje: '  Hola  ', url_destino: '   ' })
    expect(cuerpo).toEqual({ tipo: 'informacion', mensaje: 'Hola', url_destino: null, ubicacion: 'cabecera', vigente_desde: null, vigente_hasta: null, es_visible: true })
  })

  it('un aviso existente llena el formulario', () => {
    expect(formularioDe(aviso())).toMatchObject({ tipo: 'urgente', mensaje: 'Cierre por obras', url_destino: '/tramites', ubicacion: 'modal', vigente_desde: '', es_visible: true })
  })
})

describe('textos y acciones', () => {
  it('dice el estado y la vigencia en palabras', () => {
    expect(etiquetaDeEstado('programado')).toBe('Programado')
    expect(resumenDeVigencia(aviso())).toBe('Sin límite de fechas')
    expect(resumenDeVigencia(aviso({ vigente_desde: '2026-12-10T13:00:00Z' }))).toMatch(/^Desde el /)
    expect(resumenDeVigencia(aviso({ vigente_hasta: '2026-12-10T13:00:00Z' }))).toMatch(/^Hasta el /)
    expect(resumenDeVigencia(aviso({ vigente_desde: '2026-12-01T13:00:00Z', vigente_hasta: '2026-12-10T13:00:00Z' }))).toMatch(/^Del .* al /)
  })

  it('un retirado solo se reactiva; los demás se editan y se retiran', () => {
    expect(acciones(aviso({ estado: 'retirado' }))).toEqual({ editar: false, retirar: false, reactivar: true })
    expect(acciones(aviso({ estado: 'vencido' }))).toEqual({ editar: true, retirar: true, reactivar: false })
  })
})
