/**
 * F7.8 · El bloque de tabla en el panel.
 *
 * El formulario guarda las celdas por identificador de columna, no por posición: así, al quitar o mover una columna, cada
 * dato se va con la suya. Lo que viaja a la API vuelve a ser posicional (una celda por columna, en orden).
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import BloqueFormulario from '../src/views/admin/contenido/pagina/BloqueFormulario.vue'
import { TIPOS_PARA_AGREGAR, contenidoDeFormulario, contenidoInicial, cuerpoDeBloque, esEditable, resumenDeBloque, validarContenido } from '../src/views/admin/contenido/pagina/bloques-logica'

const comunes = { visible: true, clase_css: '', ancla: '' }
const DE_LA_API = {
  leyenda: 'Términos de respuesta',
  columnas: ['Petición', 'Término'],
  encabezado_de_fila: true,
  ordenable: false,
  filas: [
    ['Información', '10 días'],
    ['Consulta', ''],
  ],
}

describe('lógica del bloque de tabla', () => {
  it('se puede agregar y editar', () => {
    expect(TIPOS_PARA_AGREGAR).toContain('tabla')
    expect(esEditable('tabla')).toBe(true)
  })

  it('lo que llega de la API vuelve a salir igual', () => {
    const formulario = contenidoDeFormulario('tabla', DE_LA_API)
    expect(cuerpoDeBloque('tabla', 'principal', formulario, comunes, null).contenido).toEqual(DE_LA_API)
  })

  it('cada celda sigue a su columna cuando las columnas cambian de orden', () => {
    const formulario = contenidoDeFormulario('tabla', DE_LA_API) as { columnas: unknown[] }
    formulario.columnas.reverse()
    expect(cuerpoDeBloque('tabla', 'principal', formulario as Record<string, unknown>, comunes, null).contenido).toMatchObject({
      columnas: ['Término', 'Petición'],
      filas: [
        ['10 días', 'Información'],
        ['', 'Consulta'],
      ],
    })
  })

  it('exige leyenda, títulos de columna y la celda que encabeza cada fila', () => {
    const errores = validarContenido('tabla', contenidoInicial('tabla'))
    expect(Object.keys(errores)).toEqual(expect.arrayContaining(['leyenda', 'columnas.0.titulo', 'columnas.1.titulo', 'filas.0.c0']))
  })

  it('exige al menos dos columnas y una fila', () => {
    const errores = validarContenido('tabla', { leyenda: 'L', columnas: [{ id: 'c0', titulo: 'A' }], filas: [], encabezado_de_fila: false, ordenable: false })
    expect(Object.keys(errores)).toEqual(expect.arrayContaining(['columnas', 'filas']))
  })

  it('se reconoce en la lista de bloques por su leyenda', () => {
    expect(resumenDeBloque({ tipo: 'tabla', contenido: DE_LA_API } as never)).toBe('Términos de respuesta')
  })
})

let vista: ReturnType<typeof montar> | undefined
function montar(errores: Record<string, string> = {}) {
  return mount(BloqueFormulario, {
    attachTo: document.body,
    global: { stubs: { FaIcon: true } },
    props: {
      tipo: 'tabla',
      sitioUuid: 'sitio-1',
      modo: 'editar',
      catalogos: null,
      paginas: [],
      guardando: false,
      errores,
      inicial: { region: 'principal', comunes, contenido: contenidoDeFormulario('tabla', DE_LA_API) },
    },
  })
}

afterEach(() => {
  vista?.unmount()
  vista = undefined
})

describe('formulario del bloque de tabla', () => {
  it('cada celda se etiqueta con el título de su columna y se envía lo escrito', async () => {
    vista = montar()
    const etiqueta = vista.findAll('label').find((l) => l.text().startsWith('Término'))
    expect(etiqueta).toBeDefined()
    await vista.get(`[id="${etiqueta!.attributes('for')}"]`).setValue('15 días')
    await vista.get('form').trigger('submit')
    await flushPromises()
    const guardado = vista.emitted('guardar')?.[0]?.[0] as { contenido: Record<string, unknown> }
    expect(cuerpoDeBloque('tabla', 'principal', guardado.contenido, comunes, null).contenido).toMatchObject({
      filas: [
        ['Información', '15 días'],
        ['Consulta', ''],
      ],
    })
  })

  it('muestra junto a la celda el error que el servidor da por posición', () => {
    vista = montar({ 'filas.1.0': 'La primera celda encabeza la fila y no puede quedar vacía.' })
    expect(vista.text()).toContain('La primera celda encabeza la fila')
  })
})
