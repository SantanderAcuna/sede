import { describe, expect, it } from 'vitest'

import { fechaEsCo, nombrePropio } from '../app/utils/formato-es-co'

describe('fechaEsCo', () => {
  it('una fecha sin hora no se corre un día por la zona horaria', () => {
    expect(fechaEsCo('2026-12-02')).toBe('2 de diciembre de 2026')
    expect(fechaEsCo('2026-01-01')).toBe('1 de enero de 2026')
  })
  it('una fecha con hora se muestra en la hora de Colombia', () => {
    // 2026-12-02 03:00 UTC es todavía el 1 de diciembre en Bogotá (UTC-5).
    expect(fechaEsCo('2026-12-02T03:00:00Z')).toBe('1 de diciembre de 2026')
  })
  it('vacío o ausente es null; lo ilegible se devuelve tal cual', () => {
    expect(fechaEsCo(null)).toBeNull()
    expect(fechaEsCo(undefined)).toBeNull()
    expect(fechaEsCo('  ')).toBeNull()
    expect(fechaEsCo('pronto')).toBe('pronto')
  })
})

describe('nombrePropio', () => {
  it('pasa de mayúsculas sostenidas a nombre propio', () => {
    expect(nombrePropio('SANTA MARTA')).toBe('Santa Marta')
    expect(nombrePropio('MAGDALENA')).toBe('Magdalena')
  })
  it('deja las partículas en minúscula salvo al inicio', () => {
    expect(nombrePropio('PUEBLO DE LA SIERRA')).toBe('Pueblo de la Sierra')
    expect(nombrePropio('DE LA CRUZ')).toBe('De la Cruz')
  })
  it('vacío o ausente es null', () => {
    expect(nombrePropio(null)).toBeNull()
    expect(nombrePropio('')).toBeNull()
  })
})
