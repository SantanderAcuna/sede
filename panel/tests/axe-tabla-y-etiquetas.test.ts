/**
 * Hallazgos de axe sobre el panel en staging (2026-12-04):
 *
 *  - `scrollable-region-focusable` (WCAG 2.1.1): el contenedor con desplazamiento horizontal de
 *    `DataTable` no recibía foco, así que con teclado no se llegaba a las columnas ocultas.
 *  - `label-content-name-mismatch` (WCAG 2.5.3): el enlace «Ver PDF» de Políticas se llamaba
 *    «Ver el PDF de …»; quien dicta «Ver PDF» por voz no lo activaba, porque el texto visible
 *    no estaba contenido en el nombre accesible.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import DataTable from '../src/components/base/DataTable.vue'

const columnas = [{ accessorKey: 'fecha', header: 'Fecha', enableSorting: false }]
const filas = [{ fecha: '2026-12-04' }]

describe('DataTable: región con desplazamiento accesible', () => {
  it('el contenedor se alcanza con teclado y se anuncia con el nombre de la tabla', () => {
    const tabla = mount(DataTable, { props: { data: filas, columns: columnas, caption: 'Registro de auditoría' } })
    const region = tabla.find('[role="region"]')

    expect(region.exists()).toBe(true)
    expect(region.attributes('tabindex')).toBe('0')
    expect(region.attributes('aria-label')).toBe('Registro de auditoría')
    // El contenedor que se desplaza es el mismo que recibe el foco.
    expect(region.classes()).toContain('overflow-x-auto')
    tabla.unmount()
  })

  it('sin `caption` la región conserva un nombre en vez de quedar sin etiqueta', () => {
    const tabla = mount(DataTable, { props: { data: filas, columns: columnas } })

    expect(tabla.find('[role="region"]').attributes('aria-label')).toBe('Tabla de datos')
    tabla.unmount()
  })

  it('sigue dibujando las filas y la cabecera de antes', () => {
    const tabla = mount(DataTable, { props: { data: filas, columns: columnas, caption: 'Registro' } })

    expect(tabla.text()).toContain('Fecha')
    expect(tabla.text()).toContain('2026-12-04')
    tabla.unmount()
  })
})
