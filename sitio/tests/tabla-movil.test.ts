/**
 * En el teléfono cada fila de la tabla se apila. Apilar con CSS borra la semántica de tabla en algunos navegadores, así
 * que los roles van explícitos, y el título que se repite junto a cada dato no debe leerse dos veces.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import TablaOrdenableGovco from '../app/components/govco/TablaOrdenableGovco.vue'
import { violacionesAxe } from './ayudas/axe'

const montar = (ordenable: boolean) =>
  mount(TablaOrdenableGovco, {
    attachTo: document.body,
    props: {
      leyenda: 'Términos',
      columnas: [{ clave: 'tipo', titulo: 'Tipo', ordenable }, { clave: 'dias', titulo: 'Días' }],
      filas: [{ id: '1', celdas: { tipo: { texto: 'Petición' }, dias: { texto: '15' } } }],
      columnaEncabezadoFila: 'tipo',
    },
  })

describe('TablaOrdenableGovco en el teléfono', () => {
  it('declara los roles de tabla y rotula cada dato sin repetirlo al lector', async () => {
    const tabla = montar(false)

    expect(tabla.find('table').attributes('role')).toBe('table')
    expect(tabla.findAll('[role="row"]')).toHaveLength(2)
    expect(tabla.findAll('[role="columnheader"]')).toHaveLength(2)
    expect(tabla.find('tbody th').attributes('role')).toBe('rowheader')
    const rotulo = tabla.find('td .tabla-rotulo')
    expect(rotulo.text()).toBe('Días')
    expect(rotulo.attributes('aria-hidden')).toBe('true')
    expect(await violacionesAxe(tabla.element)).toEqual([])
    tabla.unmount()
  })

  it('marca las tablas ordenables para conservar sus botones en pantalla', () => {
    const ordenable = montar(true)
    const fija = montar(false)

    expect(ordenable.classes()).toContain('tabla-con-orden')
    expect(fija.classes()).not.toContain('tabla-con-orden')
    ordenable.unmount()
    fija.unmount()
  })
})
