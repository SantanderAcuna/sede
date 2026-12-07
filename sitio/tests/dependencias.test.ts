/**
 * Presentación de las dependencias (`/dependencias`), tomando como referencia la
 * ficha por dependencia de monteria.gov.co: nombre, a quién está adscrita,
 * responsable, funciones, contacto y enlaces a lo que la dependencia atiende.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import TarjetaDependencia from '../app/components/TarjetaDependencia.vue'
import { arbolDependencias, recorridoJerarquico, type DependenciaPublica } from '../app/utils/directorio'
import { contactosPorTipo, dependenciasPrincipales, pesoLegible } from '../app/utils/dependencia'
import { violacionesAxe } from './ayudas/axe'

const NuxtLink = { props: ['to'], template: '<a :href="to"><slot /></a>' }

const hacienda: DependenciaPublica = {
  id: 2,
  uuid: 'u-2',
  nombre: 'Secretaría de Hacienda',
  padre_id: 1,
  correo: 'hacienda@santamarta.gov.co',
  extension: '123',
  responsable_nombre: 'Ana Pérez',
  responsable_cargo: 'Secretaria de despacho',
}

const montar = (props: Record<string, unknown>) =>
  mount(TarjetaDependencia, { attachTo: document.body, props, global: { stubs: { NuxtLink } } })

describe('recorridoJerarquico', () => {
  it('lista padre antes que hijas, con su nivel, respetando el orden declarado', () => {
    const filas = recorridoJerarquico(arbolDependencias([
      { id: 1, nombre: 'Despacho', padre_id: null, orden: 1 },
      { id: 3, nombre: 'Tesorería', padre_id: 2, orden: 1 },
      { id: 2, nombre: 'Hacienda', padre_id: 1, orden: 1 },
      { id: 4, nombre: 'Salud', padre_id: null, orden: 2 },
    ]))

    expect(filas.map((fila) => [fila.dependencia.nombre, fila.nivel])).toEqual([
      ['Despacho', 0],
      ['Hacienda', 1],
      ['Tesorería', 2],
      ['Salud', 0],
    ])
  })
})

describe('TarjetaDependencia', () => {
  it('muestra el logo, el nombre y los accesos al responsable y a la dependencia', () => {
    const w = montar({ dependencia: { ...hacienda, tipo: 'secretaria' }, logo: '/logo.png' })

    expect(w.get('img').attributes()).toMatchObject({ src: '/logo.png', alt: '' })
    expect(w.get('h2').text()).toBe('Secretaría de Hacienda')
    expect(w.get('[data-responsable]').attributes('href')).toBe('/dependencias/u-2/responsable')
    expect(w.get('[data-responsable]').text()).toContain('Secretario')
    expect(w.get('[data-dependencia]').attributes('href')).toBe('/dependencias/u-2')
    w.unmount()
  })

  it('usa el logo propio de la dependencia cuando lo tiene y el de la entidad cuando no', () => {
    const propio = montar({ dependencia: { ...hacienda, imagen_url: '/api/v1/dependencias/u-2/imagen' }, logo: '/logo.png' })
    expect(propio.get('img').attributes('src')).toBe('/api/v1/dependencias/u-2/imagen')
    propio.unmount()

    const entidad = montar({ dependencia: hacienda, logo: '/logo.png' })
    expect(entidad.get('img').attributes('src')).toBe('/logo.png')
    entidad.unmount()
  })

  it('sin responsable publicado solo ofrece la dependencia y no tiene violaciones de accesibilidad', async () => {
    const w = montar({ dependencia: { ...hacienda, responsable_nombre: null }, logo: '/logo.png' })

    expect(w.find('[data-responsable]').exists()).toBe(false)
    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
    w.unmount()
  })
})

describe('dependenciasPrincipales', () => {
  it('deja secretarías y unidades del Despacho o de un sector, no las direcciones internas', () => {
    const lista = [
      { id: 1, uuid: 'a', nombre: 'Despacho', padre_id: null, tipo: 'despacho' },
      { id: 2, uuid: 'b', nombre: 'Oficina Privada', padre_id: 1, tipo: 'oficina' },
      { id: 3, uuid: 'c', nombre: 'Sector Salud', padre_id: 1, tipo: 'sector' },
      { id: 4, uuid: 'd', nombre: 'Secretaría de Salud', padre_id: 3, tipo: 'secretaria' },
      { id: 5, uuid: 'e', nombre: 'Dirección de Salud Pública', padre_id: 4, tipo: 'direccion' },
    ]

    expect(dependenciasPrincipales(lista).map((d) => d.nombre)).toEqual(['Secretaría de Salud', 'Oficina Privada'])
  })
})

describe('contactosPorTipo', () => {
  it('agrupa por tipo y antepone el indicativo', () => {
    const grupos = contactosPorTipo([
      { valor: '605 111', prefijo_pais: '+57', tipo: { codigo: 'telefono', nombre: 'Teléfono' } },
      { valor: 'Calle 22 # 16-14', prefijo_pais: null, tipo: { codigo: 'direccion', nombre: 'Dirección' } },
    ])

    expect(grupos.map((g) => [g.nombre, g.valores])).toEqual([['Teléfono', ['+57 605 111']], ['Dirección', ['Calle 22 # 16-14']]])
  })
})

describe('pesoLegible', () => {
  it.each([
    [0, '0 B'], [-5, '0 B'], [512, '512 B'], [1024, '1 KB'], [150901, '147 KB'], [1536, '1,5 KB'], [1258291, '1,2 MB'], [5 * 1024 ** 3, '5 GB'],
  ])('%i bytes se lee «%s»', (bytes, esperado) => {
    expect(pesoLegible(bytes)).toBe(esperado)
  })
})
