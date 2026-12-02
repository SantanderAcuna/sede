/**
 * Presentación de las dependencias (`/dependencias`), tomando como referencia la
 * ficha por dependencia de monteria.gov.co: nombre, a quién está adscrita,
 * responsable, funciones, contacto y enlaces a lo que la dependencia atiende.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import TarjetaDependencia from '../app/components/TarjetaDependencia.vue'
import { arbolDependencias, recorridoJerarquico, type DependenciaPublica } from '../app/utils/directorio'
import { contactosPorTipo } from '../app/utils/dependencia'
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
  it('resume la dependencia y enlaza a su propia vista', () => {
    const w = montar({ dependencia: hacienda, padre: { id: 1, nombre: 'Despacho', padre_id: null } })

    expect(w.get('h2 a').attributes('href')).toBe('/dependencias/u-2')
    expect(w.text()).toContain('Ana Pérez')
    expect(w.text()).toContain('Depende de Despacho')
    // Los datos de contacto viven en la vista propia, no en el índice.
    expect(w.find('a[href^="mailto:"]').exists()).toBe(false)
    w.unmount()
  })

  it('no tiene violaciones de accesibilidad', async () => {
    const w = montar({ dependencia: hacienda, padre: null })

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
    w.unmount()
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
