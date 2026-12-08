/**
 * F7.5c2 · El editor de bloques de una versión con la API simulada.
 *
 * Se comprueba lo que vive quien edita: la lista por región, el alta y la edición de cada tipo con su validación, el
 * orden con subir y bajar, el borrado con confirmación y que sin borrador o sin permiso todo sea de solo lectura.
 * El editor de texto enriquecido se reemplaza por un área de texto: lo que se prueba es el bloque, no Tiptap.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'

vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))
vi.mock('../src/api/cms', () => ({
  listarBloques: vi.fn(),
  listarPaginas: vi.fn(),
  obtenerCatalogosDeBloques: vi.fn(),
  crearBloque: vi.fn(),
  actualizarBloque: vi.fn(),
  eliminarBloque: vi.fn(),
  ordenarBloques: vi.fn(),
}))

import { toast } from 'vue3-toastify'
import * as api from '../src/api/cms'
import type { BloqueDetalle } from '../src/api/cms'
import BloquesEditor from '../src/views/admin/contenido/pagina/BloquesEditor.vue'

const m = vi.mocked(api)

const EditorTextoSimulado = defineComponent({
  props: { modelValue: { type: String, default: '' }, label: { type: String, default: '' }, error: { type: String, default: '' } },
  emits: ['update:modelValue'],
  setup(props, { emit }) {
    return () =>
      h('div', [
        h('label', { for: `et-${props.label}` }, props.label),
        h('textarea', { id: `et-${props.label}`, 'data-editor': props.label, value: props.modelValue, onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLTextAreaElement).value) }),
        props.error ? h('p', props.error) : null,
      ])
  },
})

const bloque = (uuid: string, tipo: string, region: string, orden: number, contenido: Record<string, unknown> = {}, extra: Partial<BloqueDetalle> = {}): BloqueDetalle => ({
  uuid,
  tipo,
  region,
  orden,
  visible: true,
  clase_css: null,
  ancla: null,
  contenido,
  ...extra,
})

const CATALOGOS = {
  tipos_bloque: [],
  regiones: [],
  tipos_aviso: [
    { codigo: 'informacion', nombre: 'Información' },
    { codigo: 'urgente', nombre: 'Urgente' },
  ],
  tipos_enlace: [{ codigo: 'boton', nombre: 'Botón' }],
  categorias_noticia: [{ codigo: 'prensa', nombre: 'Prensa' }],
  tipos_pagina: [{ codigo: 'seccion', nombre: 'Sección' }],
}

function error422(errors: Record<string, string[]>): AxiosError {
  return new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)
}

const BLOQUES = [
  bloque('b1', 'texto_rico', 'principal', 1, { html: '<p>Primer texto</p>' }),
  bloque('b2', 'aviso', 'principal', 2, { tipo_aviso: 'informacion', mensaje: 'Segundo bloque' }),
  bloque('b3', 'separador', 'superior', 1),
]

function montar(editable = true, bloques = BLOQUES) {
  m.listarBloques.mockResolvedValue(bloques)
  m.obtenerCatalogosDeBloques.mockResolvedValue(CATALOGOS)
  m.listarPaginas.mockResolvedValue([])
  const vista = mount(BloquesEditor, {
    attachTo: document.body,
    props: { versionUuid: 'v1', sitioUuid: 'sitio-1', editable },
    global: { stubs: { EditorTexto: EditorTextoSimulado } },
  })
  return vista
}

let vistaActual: ReturnType<typeof montar> | undefined

beforeEach(() => {
  Object.values(m).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  vi.mocked(toast.success).mockReset()
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
  document.body.innerHTML = ''
})

async function listo() {
  await flushPromises()
  return vistaActual!
}

describe('lista', () => {
  it('agrupa por región en el orden de lectura y resume cada bloque', async () => {
    vistaActual = montar()
    const vista = await listo()
    const texto = vista.text()
    expect(texto.indexOf('Superior')).toBeLessThan(texto.indexOf('Principal'))
    expect(texto).toContain('Primer texto')
    expect(texto).toContain('Segundo bloque')
    expect(texto).toContain('Línea separadora')
  })

  it('una versión sin bloques lo dice', async () => {
    vistaActual = montar(true, [])
    expect((await listo()).text()).toContain('aún no tiene bloques')
  })

  it('un fallo de carga se muestra', async () => {
    m.listarBloques.mockRejectedValue(new Error('Sin conexión'))
    m.obtenerCatalogosDeBloques.mockResolvedValue(CATALOGOS)
    m.listarPaginas.mockResolvedValue([])
    vistaActual = mount(BloquesEditor, { attachTo: document.body, props: { versionUuid: 'v1', sitioUuid: 's', editable: true }, global: { stubs: { EditorTexto: EditorTextoSimulado } } })
    expect((await listo()).get('[role="alert"]').text()).toContain('No se pudieron cargar los bloques')
  })

  it('un oculto se marca y un tipo sin edición todavía no ofrece «Editar»', async () => {
    vistaActual = montar(true, [bloque('b1', 'formulario', 'hero', 1, {}, { visible: false })])
    const vista = await listo()
    expect(vista.text()).toContain('Oculto')
    expect(vista.text()).toContain('Formulario')
    const botones = vista.findAll('li button').map((b) => b.text())
    expect(botones).toContain('Eliminar')
    expect(botones).not.toContain('Editar')
  })
})

describe('solo lectura', () => {
  it('sin borrador o sin permiso no hay botones ni formulario de alta', async () => {
    vistaActual = montar(false)
    const vista = await listo()
    expect(vista.findAll('button')).toHaveLength(0)
    expect(vista.find('form').exists()).toBe(false)
    expect(vista.text()).toContain('solo se editan en una versión en borrador')
    expect(m.obtenerCatalogosDeBloques).not.toHaveBeenCalled()
  })
})

describe('alta (BL-4)', () => {
  async function comenzar(vista: Awaited<ReturnType<typeof listo>>, tipo: string, region = 'principal') {
    await vista.get('#bloque-tipo-nuevo').setValue(tipo)
    await vista.get('#bloque-region-nueva').setValue(region)
    await vista.get('form[aria-label="Agregar un bloque"]').trigger('submit')
    await flushPromises()
  }

  it('«Agregar» exige elegir un tipo', async () => {
    vistaActual = montar()
    const vista = await listo()
    expect(vista.get('form[aria-label="Agregar un bloque"] button[type="submit"]').attributes('disabled')).toBeDefined()
  })

  it('el formulario desactiva la validación del navegador: los mensajes son los del formulario', async () => {
    vistaActual = montar()
    const vista = await listo()
    await comenzar(vista, 'aviso')
    expect(vista.get('form[aria-label^="Nuevo bloque"]').attributes('novalidate')).toBeDefined()
  })

  it('un aviso con campos vacíos no llama al servidor y señala cada campo', async () => {
    vistaActual = montar()
    const vista = await listo()
    await comenzar(vista, 'aviso')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Elija el tipo de aviso.')
    expect(vista.text()).toContain('Escriba el mensaje.')
  })

  it('un aviso completo se crea con su cuerpo y se recarga la lista', async () => {
    vistaActual = montar()
    m.crearBloque.mockResolvedValue(bloque('b9', 'aviso', 'superior', 1))
    const vista = await listo()
    await comenzar(vista, 'aviso', 'superior')
    await vista.get('#aviso-tipo').setValue('urgente')
    await vista.get('textarea').setValue('  Cierre por obras  ')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()

    expect(m.crearBloque).toHaveBeenCalledWith('v1', {
      tipo: 'aviso',
      region: 'superior',
      visible: true,
      clase_css: null,
      ancla: null,
      contenido: { tipo_aviso: 'urgente', mensaje: 'Cierre por obras', vigente_desde: null, vigente_hasta: null, url_destino: null },
    })
    expect(m.listarBloques).toHaveBeenCalledTimes(2)
    expect(toast.success).toHaveBeenCalledWith('Bloque agregado.')
  })

  it('el texto enriquecido exige contenido y se envía tal cual', async () => {
    vistaActual = montar()
    m.crearBloque.mockResolvedValue(bloque('b9', 'texto_rico', 'principal', 3))
    const vista = await listo()
    await comenzar(vista, 'texto_rico')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Escriba el texto.')

    await vista.get('[data-editor="Texto"]').setValue('<p>Hola</p>')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).toHaveBeenCalledWith('v1', expect.objectContaining({ tipo: 'texto_rico', contenido: { html: '<p>Hola</p>' } }))
  })

  it('el enlace exige un destino y acepta una dirección', async () => {
    vistaActual = montar()
    m.crearBloque.mockResolvedValue(bloque('b9', 'enlace', 'principal', 3))
    const vista = await listo()
    await comenzar(vista, 'enlace')
    await vista.get('#enlace-tipo').setValue('boton')
    await vista.get('input[type="text"]').setValue('Ir a trámites')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Indique una dirección o elija una página de destino.')

    await vista.findAll('input[type="text"]')[1]!.setValue('/tramites')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).toHaveBeenCalledWith(
      'v1',
      expect.objectContaining({ contenido: expect.objectContaining({ etiqueta: 'Ir a trámites', url: '/tramites', pagina_destino_uuid: null, target: '_self' }) }),
    )
  })

  it('el acordeón agrega, sube y quita preguntas', async () => {
    vistaActual = montar()
    const vista = await listo()
    await comenzar(vista, 'acordeon')
    expect(vista.findAll('fieldset')).toHaveLength(1)
    await vista
      .findAll('button')
      .find((b) => b.text() === 'Agregar una pregunta')!
      .trigger('click')
    expect(vista.findAll('fieldset')).toHaveLength(2)

    const preguntas = vista.findAll('fieldset input[type="text"]')
    await preguntas[0]!.setValue('Primera')
    await preguntas[1]!.setValue('Segunda')
    await vista
      .findAll('button')
      .find((b) => b.attributes('aria-label') === 'Subir la pregunta 2')!
      .trigger('click')
    expect((vista.findAll('fieldset input[type="text"]')[0]!.element as HTMLInputElement).value).toBe('Segunda')

    await vista
      .findAll('button')
      .find((b) => b.attributes('aria-label') === 'Quitar la pregunta 1')!
      .trigger('click')
    expect(vista.findAll('fieldset')).toHaveLength(1)
  })

  it('el acordeón sin respuestas no se envía y señala la pregunta', async () => {
    vistaActual = montar()
    const vista = await listo()
    await comenzar(vista, 'acordeon')
    await vista.get('fieldset input[type="text"]').setValue('Solo la pregunta')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Escriba la respuesta.')
  })

  it('la lista valida el límite y lo envía como número', async () => {
    vistaActual = montar()
    m.crearBloque.mockResolvedValue(bloque('b9', 'lista', 'principal', 3))
    const vista = await listo()
    await comenzar(vista, 'lista')
    await vista.get('input[type="number"]').setValue('99')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('entre 1 y 50')
    await vista.get('input[type="number"]').setValue('8')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).toHaveBeenCalledWith('v1', expect.objectContaining({ contenido: expect.objectContaining({ limite: 8 }) }))
  })

  it('el separador se agrega sin contenido', async () => {
    vistaActual = montar()
    m.crearBloque.mockResolvedValue(bloque('b9', 'separador', 'principal', 3))
    const vista = await listo()
    await comenzar(vista, 'separador')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).toHaveBeenCalledWith('v1', { tipo: 'separador', region: 'principal', visible: true, clase_css: null, ancla: null })
  })

  it('una clase CSS o un ancla inválidos no se envían', async () => {
    vistaActual = montar()
    const vista = await listo()
    await comenzar(vista, 'separador')
    await vista.get('details input[type="text"]').setValue('<script>')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(m.crearBloque).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Use solo letras sin tildes')
  })

  it('un error de validación del servidor sale junto a su campo, sin el prefijo contenido.', async () => {
    vistaActual = montar()
    m.crearBloque.mockRejectedValue(error422({ 'contenido.tipo_aviso': ['El valor no existe o no está activo.'] }))
    const vista = await listo()
    await comenzar(vista, 'aviso')
    await vista.get('#aviso-tipo').setValue('urgente')
    await vista.get('textarea').setValue('Mensaje')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('El valor no existe o no está activo.')
    expect(vista.find('form[aria-label^="Nuevo bloque"]').exists()).toBe(true)
  })

  it('un conflicto (la versión ya no es borrador) se muestra tal cual', async () => {
    vistaActual = montar()
    m.crearBloque.mockRejectedValue(Object.assign(new AxiosError('x', '409', undefined, undefined, { status: 409, data: { message: 'Solo una versión en borrador se edita.' } } as AxiosResponse)))
    const vista = await listo()
    await comenzar(vista, 'separador')
    await vista.get('form[aria-label^="Nuevo bloque"]').trigger('submit')
    await flushPromises()
    expect(vista.get('[role="alert"]').text()).toContain('Solo una versión en borrador se edita.')
  })

  it('cancelar cierra el formulario sin enviar nada', async () => {
    vistaActual = montar()
    const vista = await listo()
    await comenzar(vista, 'aviso')
    await vista
      .findAll('button')
      .find((b) => b.text() === 'Cancelar')!
      .trigger('click')
    expect(vista.find('form[aria-label^="Nuevo bloque"]').exists()).toBe(false)
    expect(m.crearBloque).not.toHaveBeenCalled()
  })
})

describe('edición', () => {
  it('abre el bloque con sus valores y guarda sin tipo ni región si no cambió', async () => {
    vistaActual = montar()
    m.actualizarBloque.mockResolvedValue(bloque('b2', 'aviso', 'principal', 2))
    const vista = await listo()
    const editar = vista.findAll('li button').find((b) => b.attributes('aria-label')?.startsWith('Editar el bloque Aviso'))!
    await editar.trigger('click')
    expect((vista.get('textarea').element as HTMLTextAreaElement).value).toBe('Segundo bloque')

    await vista.get('textarea').setValue('Mensaje nuevo')
    await vista.get('form[aria-label^="Editar bloque"]').trigger('submit')
    await flushPromises()
    expect(m.actualizarBloque).toHaveBeenCalledTimes(1)
    const [uuid, cuerpo] = m.actualizarBloque.mock.calls[0]!
    expect(uuid).toBe('b2')
    expect(cuerpo).not.toHaveProperty('tipo')
    expect(cuerpo).not.toHaveProperty('region')
    expect(cuerpo.contenido).toMatchObject({ tipo_aviso: 'informacion', mensaje: 'Mensaje nuevo' })
    expect(toast.success).toHaveBeenCalledWith('Bloque guardado.')
  })

  it('cambiar de región la envía', async () => {
    vistaActual = montar()
    m.actualizarBloque.mockResolvedValue(bloque('b3', 'separador', 'inferior', 1))
    const vista = await listo()
    await vista
      .findAll('li button')
      .find((b) => b.attributes('aria-label')?.startsWith('Editar el bloque Separador'))!
      .trigger('click')
    await vista.get('#bloque-region').setValue('inferior')
    await vista.get('form[aria-label^="Editar bloque"]').trigger('submit')
    await flushPromises()
    expect(m.actualizarBloque).toHaveBeenCalledWith('b3', expect.objectContaining({ region: 'inferior' }))
  })
})

describe('orden (BL-7)', () => {
  it('bajar el primero de una región envía el orden nuevo de esa región', async () => {
    vistaActual = montar()
    m.ordenarBloques.mockResolvedValue(undefined)
    const vista = await listo()
    const bajar = vista.findAll('li button').find((b) => b.attributes('aria-label')?.startsWith('Bajar el bloque Texto enriquecido'))!
    await bajar.trigger('click')
    await flushPromises()
    expect(m.ordenarBloques).toHaveBeenCalledWith('v1', 'principal', ['b2', 'b1'])
    expect(toast.success).toHaveBeenCalledWith('Orden guardado.')
  })

  it('los extremos de cada región no se mueven hacia afuera', async () => {
    vistaActual = montar()
    const vista = await listo()
    const subirPrimero = vista.findAll('li button').find((b) => b.attributes('aria-label')?.startsWith('Subir el bloque Texto enriquecido'))!
    const bajarUltimo = vista.findAll('li button').find((b) => b.attributes('aria-label')?.startsWith('Bajar el bloque Aviso'))!
    expect(subirPrimero.attributes('disabled')).toBeDefined()
    expect(bajarUltimo.attributes('disabled')).toBeDefined()
  })

  it('un fallo al ordenar se muestra', async () => {
    vistaActual = montar()
    m.ordenarBloques.mockRejectedValue(new Error('Sin conexión'))
    const vista = await listo()
    await vista
      .findAll('li button')
      .find((b) => b.attributes('aria-label')?.startsWith('Bajar el bloque Texto enriquecido'))!
      .trigger('click')
    await flushPromises()
    expect(vista.get('[role="alert"]').text()).toContain('No se pudo cambiar el orden.')
  })
})

describe('borrado', () => {
  it('pide confirmación antes de eliminar y recarga la lista', async () => {
    vistaActual = montar()
    m.eliminarBloque.mockResolvedValue(undefined)
    const vista = await listo()
    await vista
      .findAll('li button')
      .find((b) => b.attributes('aria-label')?.startsWith('Eliminar el bloque Aviso'))!
      .trigger('click')
    expect(document.body.textContent).toContain('¿Eliminar este bloque?')
    expect(m.eliminarBloque).not.toHaveBeenCalled()

    const confirmar = [...document.body.querySelectorAll('button')].find((b) => b.textContent?.includes('Sí, eliminar'))!
    confirmar.click()
    await flushPromises()
    expect(m.eliminarBloque).toHaveBeenCalledWith('b2')
    expect(toast.success).toHaveBeenCalledWith('Bloque eliminado.')
  })
})

describe('apoyo', () => {
  it('si no se pueden leer los tipos de aviso y las páginas, lo dice y deja reintentar', async () => {
    m.listarBloques.mockResolvedValue(BLOQUES)
    m.obtenerCatalogosDeBloques.mockRejectedValueOnce(new Error('Sin conexión'))
    m.listarPaginas.mockResolvedValue([])
    vistaActual = mount(BloquesEditor, { attachTo: document.body, props: { versionUuid: 'v1', sitioUuid: 's', editable: true }, global: { stubs: { EditorTexto: EditorTextoSimulado } } })
    const vista = await listo()
    expect(vista.text()).toContain('No se pudieron cargar los tipos de aviso')

    m.obtenerCatalogosDeBloques.mockResolvedValue(CATALOGOS)
    await vista
      .findAll('button')
      .find((b) => b.text() === 'Reintentar')!
      .trigger('click')
    await flushPromises()
    expect(vista.text()).not.toContain('No se pudieron cargar los tipos de aviso')
  })
})
