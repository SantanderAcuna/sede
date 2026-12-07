import { describe, expect, it } from 'vitest'
import { opcionesDeDependencia, soloDeLaAlcaldia } from '../app/utils/dependencia'

describe('opcionesDeDependencia', () => {
  const lista = [
    { id: 1, uuid: 'a', nombre: 'Secretaría de Salud', padre_id: null, tipo: 'secretaria' },
    { id: 2, uuid: 'b', nombre: 'Secretaría de Cultura', padre_id: null, tipo: 'secretaria' },
    { id: 3, uuid: 'c', nombre: 'Oficina de Apoyo a la Gestión', padre_id: 1, tipo: 'oficina' },
    { id: 4, uuid: 'd', nombre: 'Oficina de Apoyo a la Gestión', padre_id: 2, tipo: 'oficina' },
    { id: 5, uuid: 'e', nombre: 'Sector Salud', padre_id: null, tipo: 'sector' },
  ]

  it('distingue los nombres repetidos con su superior y envía el uuid', () => {
    const opciones = opcionesDeDependencia(lista)

    expect(opciones).toContainEqual({ uuid: 'c', etiqueta: 'Oficina de Apoyo a la Gestión — Secretaría de Salud' })
    expect(opciones).toContainEqual({ uuid: 'd', etiqueta: 'Oficina de Apoyo a la Gestión — Secretaría de Cultura' })
  })

  it('no ofrece sectores, que no atienden peticiones', () => {
    expect(opcionesDeDependencia(lista).map((o) => o.uuid)).not.toContain('e')
  })
})

describe('soloDeLaAlcaldia', () => {
  it('deja fuera las dependencias de las entidades adscritas', () => {
    const lista = [
      { id: 1, uuid: 'a', nombre: 'Despacho del Alcalde', padre_id: null, tipo: 'despacho', entidad_id: 1 },
      { id: 2, uuid: 'b', nombre: 'INRED', padre_id: null, tipo: 'instituto', entidad_id: 7 },
    ]

    expect(soloDeLaAlcaldia(lista).map((d) => d.uuid)).toEqual(['a'])
  })
})
