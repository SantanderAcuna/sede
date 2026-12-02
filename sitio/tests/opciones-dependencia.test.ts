import { describe, expect, it } from 'vitest'
import { opcionesDeDependencia } from '../app/utils/dependencia'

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
