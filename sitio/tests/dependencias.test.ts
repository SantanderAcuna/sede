/**
 * Presentación de las dependencias (`/dependencias`), tomando como referencia la
 * ficha por dependencia de monteria.gov.co: nombre, a quién está adscrita,
 * responsable, funciones, contacto y enlaces a lo que la dependencia atiende.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import TarjetaDependencia from '../app/components/TarjetaDependencia.vue'
import { arbolDependencias, recorridoJerarquico, type DependenciaPublica } from '../app/utils/directorio'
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
  it('es el destino del enlace del organigrama y muestra responsable y contacto', () => {
    const w = montar({ dependencia: hacienda, funciones: [], padre: null, adscritas: [] })

    expect(w.get('article').attributes('id')).toBe('dependencia-u-2')
    expect(w.get('h2').text()).toBe('Secretaría de Hacienda')
    expect(w.text()).toContain('Ana Pérez')
    expect(w.text()).toContain('Secretaria de despacho')
    expect(w.get('a[href^="mailto:"]').attributes('href')).toBe('mailto:hacienda@santamarta.gov.co')
    expect(w.text()).toContain('Ext. 123')
    w.unmount()
  })

  it('dice a qué dependencia está adscrita y enlaza a ella', () => {
    const padre = { id: 1, uuid: 'u-1', nombre: 'Despacho del Alcalde', padre_id: null }
    const w = montar({ dependencia: hacienda, funciones: [], padre, adscritas: [] })

    const enlace = w.get('[data-padre] a')
    expect(enlace.text()).toBe('Despacho del Alcalde')
    expect(enlace.attributes('href')).toBe('#dependencia-u-1')
    w.unmount()
  })

  it('lista sus funciones y sus dependencias adscritas', () => {
    const adscritas = [{ id: 3, uuid: 'u-3', nombre: 'Tesorería', padre_id: 2 }]
    const w = montar({ dependencia: hacienda, funciones: ['Recaudar los tributos', 'Administrar el presupuesto'], padre: null, adscritas })

    expect(w.findAll('[data-funciones] li').map((li) => li.text())).toEqual(['Recaudar los tributos', 'Administrar el presupuesto'])
    expect(w.get('[data-adscritas] a').attributes('href')).toBe('#dependencia-u-3')
    w.unmount()
  })

  it('enlaza al directorio de servidores filtrado por la dependencia', () => {
    const w = montar({ dependencia: hacienda, funciones: [], padre: null, adscritas: [] })

    expect(w.get('[data-servidores]').attributes('href')).toBe(
      '/transparencia/informacion-entidad/directorio-servidores?dependencia=Secretar%C3%ADa%20de%20Hacienda',
    )
    w.unmount()
  })

  it('sin datos publicados lo dice en lugar de dejar huecos', () => {
    const w = montar({ dependencia: { id: 9, nombre: 'Oficina sin datos', padre_id: null }, funciones: [], padre: null, adscritas: [] })

    expect(w.text()).toContain('Responsable sin publicar')
    expect(w.text()).toContain('Funciones sin publicar')
    expect(w.find('[data-adscritas]').exists()).toBe(false)
    w.unmount()
  })

  it('no tiene violaciones de accesibilidad', async () => {
    const w = montar({ dependencia: hacienda, funciones: ['Recaudar los tributos'], padre: null, adscritas: [] })

    expect(await violacionesAxe(w.element)).toEqual([])
    w.unmount()
  })
})
