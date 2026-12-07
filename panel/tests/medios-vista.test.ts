/**
 * F7.5d · La pantalla de la mediateca con la API simulada.
 *
 * Lo que vive quien administra los archivos: la lista con su búsqueda y filtro, la subida con su validación antes de
 * enviar, la ficha de un medio, el borrado (un medio en uso no se elimina) y los permisos.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('../src/api/medios', () => ({
  listarMedios: vi.fn(),
  obtenerMedio: vi.fn(),
  subirMedio: vi.fn(),
  actualizarMedio: vi.fn(),
  eliminarMedio: vi.fn(),
}))

import * as apiCms from '../src/api/cms'
import * as api from '../src/api/medios'
import type { MedioAdmin } from '../src/api/medios'
import MediosListaView from '../src/views/admin/contenido/MediosListaView.vue'
import { conSesion } from './ayudas/sesion'

const m = vi.mocked(api)
const cms = vi.mocked(apiCms)

const medio = (uuid: string, extra: Partial<MedioAdmin> = {}): MedioAdmin => ({
  uuid, type: 'medio', nombre: `Medio ${uuid}`, tipo: { codigo: 'imagen', nombre: 'Imagen' }, alt_defecto: 'Descripción', credito: null,
  licencia: null, ancho_px: 100, alto_px: 80, idioma: null, es_publico: true,
  archivo: { uuid: `a-${uuid}`, nombre_original: `${uuid}.png`, mime: 'image/png', bytes: 2048, hash_sha256: null },
  created_at: '2026-12-01T10:00:00-05:00', updated_at: null, ...extra,
})

const pagina = (datos: MedioAdmin[], extra: { current?: number; last?: number; total?: number } = {}) => ({
  data: datos,
  meta: { current_page: extra.current ?? 1, from: 1, last_page: extra.last ?? 1, path: '/x', per_page: 12, to: datos.length, total: extra.total ?? datos.length },
})

function error422(errors: Record<string, string[]>): AxiosError {
  return new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)
}

let vistaActual: ReturnType<typeof mount> | undefined

function montar() {
  cms.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', type: 'sitio', nombre: 'Sede', slug: 'principal', es_micrositio: false, dominio_principal: null, url_base: null, activo: true }])
  m.listarMedios.mockResolvedValue(pagina([medio('uno'), medio('dos', { tipo: { codigo: 'documento', nombre: 'Documento' }, es_publico: false })]))
  vistaActual = mount(MediosListaView, { attachTo: document.body })
  return vistaActual
}

beforeEach(() => {
  Object.values(m).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  cms.listarSitios.mockReset()
  conSesion(['archivos.ver', 'archivos.crear', 'archivos.editar', 'archivos.eliminar'])
})

afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
  document.body.innerHTML = ''
})

describe('lista', () => {
  it('muestra cada archivo con su tipo, tamaño y visibilidad, y la vista previa solo de la imagen pública', async () => {
    const vista = montar()
    await flushPromises()
    expect(m.listarMedios).toHaveBeenCalledWith('sitio-1', { q: '', tipo: '', pagina: 1, porPagina: 12 })
    const filas = vista.findAll('ul[aria-label="Archivos de la mediateca"] > li')
    expect(filas).toHaveLength(2)
    expect(filas[0]!.text()).toContain('Medio uno')
    expect(filas[0]!.text()).toContain('2 KB')
    expect(filas[0]!.text()).toContain('Público')
    expect(filas[0]!.find('img').attributes('src')).toBe('/api/v1/cms/medios/uno/archivo')
    expect(filas[1]!.find('img').exists()).toBe(false)
    expect(filas[1]!.text()).toContain('Privado')
  })

  it('en una vista por tipo la lista nace filtrada, sin selector de tipo, y al cambiar de vista vuelve a pedir', async () => {
    cms.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', type: 'sitio', nombre: 'Sede', slug: 'principal', es_micrositio: false, dominio_principal: null, url_base: null, activo: true }])
    m.listarMedios.mockResolvedValue(pagina([medio('uno')]))
    vistaActual = mount(MediosListaView, { props: { tipoFijo: 'imagen', titulo: 'Imágenes' }, attachTo: document.body })
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: '', tipo: 'imagen', pagina: 1, porPagina: 12 })
    expect(vistaActual.get('h1').text()).toBe('Mediateca: Imágenes')
    expect(vistaActual.find('#medios-tipo').exists()).toBe(false)

    await vistaActual.setProps({ tipoFijo: 'video', titulo: 'Videos' })
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: '', tipo: 'video', pagina: 1, porPagina: 12 })
    expect(vistaActual.get('h1').text()).toBe('Mediateca: Videos')
  })

  it('en la vista «Todos» el selector de tipo sigue y el título es Mediateca', async () => {
    const vista = montar()
    await flushPromises()
    expect(vista.get('h1').text()).toBe('Mediateca')
    expect(vista.find('#medios-tipo').exists()).toBe(true)
  })

  it('al paginar el foco pasa al título de la lista', async () => {
    const vista = montar()
    await flushPromises()
    m.listarMedios.mockResolvedValue(pagina([medio('uno')], { current: 1, last: 3, total: 30 }))
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    await vista.findAll('nav button').find((b) => b.text() === 'Siguiente')!.trigger('click')
    await flushPromises()
    expect(document.activeElement).toBe(vista.get('#medios-lista').element)
  })

  it('buscar y filtrar piden al servidor desde la primera página', async () => {
    const vista = montar()
    await flushPromises()
    await vista.get('#medios-buscar').setValue('escudo')
    await vista.get('#medios-tipo').setValue('documento')
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: 'escudo', tipo: 'documento', pagina: 1, porPagina: 12 })
  })

  it('distingue «no hay archivos» de «ninguno coincide»', async () => {
    const vista = montar()
    m.listarMedios.mockResolvedValue(pagina([]))
    await flushPromises()
    expect(vista.text()).toContain('Aún no hay archivos')

    m.listarMedios.mockResolvedValue(pagina([]))
    await vista.get('#medios-buscar').setValue('nada')
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Ningún archivo coincide')
  })

  it('pagina con anterior y siguiente', async () => {
    const vista = montar()
    await flushPromises()
    m.listarMedios.mockResolvedValue(pagina([medio('uno')], { current: 1, last: 3, total: 30 }))
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Página 1 de 3')
    const siguiente = vista.findAll('nav button').find((b) => b.text() === 'Siguiente')!
    await siguiente.trigger('click')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', expect.objectContaining({ pagina: 2 }))
  })

  it('un fallo de carga se muestra con reintento', async () => {
    cms.listarSitios.mockRejectedValueOnce(new Error('Sin conexión'))
    vistaActual = mount(MediosListaView, { attachTo: document.body })
    await flushPromises()
    expect(vistaActual.get('[role="alert"]').text()).toContain('No se pudo cargar la mediateca')
  })

  it('sin ningún sitio lo dice', async () => {
    cms.listarSitios.mockResolvedValue([])
    vistaActual = mount(MediosListaView, { attachTo: document.body })
    await flushPromises()
    expect(vistaActual.text()).toContain('Aún no hay un sitio')
    expect(m.listarMedios).not.toHaveBeenCalled()
  })
})

describe('subida (MD-1, MD-4, MD-5)', () => {
  async function elegir(vista: ReturnType<typeof montar>, nombre: string, tamano = 1000) {
    const archivo = new File([new Uint8Array(tamano)], nombre, { type: 'application/octet-stream' })
    const entrada = vista.get('#medio-archivo')
    Object.defineProperty(entrada.element, 'files', { value: [archivo], configurable: true })
    await entrada.trigger('change')
    return archivo
  }

  it('soltar un archivo sobre la zona lo elige igual que el campo, y un tipo no permitido se rechaza con aviso', async () => {
    const vista = montar()
    await flushPromises()
    const zona = vista.get('#medio-archivo').element.parentElement!
    const valido = new File([new Uint8Array(1024)], 'escudo.png', { type: 'image/png' })
    zona.dispatchEvent(Object.assign(new Event('drop', { bubbles: true, cancelable: true }), { dataTransfer: { files: [valido] } }))
    await flushPromises()
    expect(vista.text()).toContain('escudo.png · 1 KB')

    const invalido = new File([new Uint8Array(10)], 'virus.exe', { type: 'application/octet-stream' })
    zona.dispatchEvent(Object.assign(new Event('drop', { bubbles: true, cancelable: true }), { dataTransfer: { files: [invalido] } }))
    await flushPromises()
    expect(vista.get('#medio-archivo-error').attributes('role')).toBe('alert')
  })

  it('un tipo no permitido no se envía y lo dice', async () => {
    const vista = montar()
    await flushPromises()
    await elegir(vista, 'programa.exe')
    expect(vista.text()).toContain('Ese tipo de archivo no se acepta')
    await vista.get('section[aria-labelledby="medios-subir"] form').trigger('submit')
    expect(m.subirMedio).not.toHaveBeenCalled()
  })

  it('sin archivo no se envía', async () => {
    const vista = montar()
    await flushPromises()
    await vista.get('section[aria-labelledby="medios-subir"] form').trigger('submit')
    expect(m.subirMedio).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Elija el archivo que quiere subir.')
  })

  it('una imagen sin texto alternativo avisa, pero se puede subir; el nombre se propone desde el archivo', async () => {
    const vista = montar()
    m.subirMedio.mockResolvedValue(medio('nuevo'))
    await flushPromises()
    await elegir(vista, 'escudo.png')
    expect(vista.get('section[aria-labelledby="medios-subir"]').text()).toContain('texto alternativo para quien no la ve')
    expect((vista.get('section[aria-labelledby="medios-subir"] input[type="text"]').element as HTMLInputElement).value).toBe('escudo')

    await vista.get('section[aria-labelledby="medios-subir"] form').trigger('submit')
    await flushPromises()
    expect(m.subirMedio).toHaveBeenCalledTimes(1)
    const [sitio, datos] = m.subirMedio.mock.calls[0]!
    expect(sitio).toBe('sitio-1')
    expect((datos as FormData).get('nombre')).toBe('escudo')
    expect(vista.text()).toContain('se agregó a la mediateca')
    expect(m.listarMedios).toHaveBeenCalledTimes(2)
  })

  it('al cambiar de archivo el nombre propuesto sigue al archivo, pero lo que escribió la persona se respeta', async () => {
    const vista = montar()
    await flushPromises()
    const nombre = () => (vista.get('section[aria-labelledby="medios-subir"] input[type="text"]').element as HTMLInputElement)
    await elegir(vista, 'uno.png')
    expect(nombre().value).toBe('uno')
    await elegir(vista, 'dos.png')
    expect(nombre().value).toBe('dos')

    await vista.get('section[aria-labelledby="medios-subir"] input[type="text"]').setValue('Mi nombre')
    await elegir(vista, 'tres.png')
    expect(nombre().value).toBe('Mi nombre')
  })

  it('un error de validación del servidor sale junto a su campo', async () => {
    const vista = montar()
    m.subirMedio.mockRejectedValue(error422({ licencia: ['La licencia es demasiado larga.'] }))
    await flushPromises()
    await elegir(vista, 'escudo.png')
    await vista.get('section[aria-labelledby="medios-subir"] form').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('La licencia es demasiado larga.')
  })
})

describe('ficha', () => {
  const conUsos = (uuid: string, usos = [] as { tabla: string; columna: string; cantidad: number }[]) => ({ ...medio(uuid), usos })

  it('abre la ficha con sus datos y dónde se usa, y guarda lo editado', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno', [{ tabla: 'bloque_medio', columna: 'medio_id', cantidad: 2 }]))
    m.actualizarMedio.mockResolvedValue(medio('uno'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    expect(vista.get('section[aria-labelledby="medio-ficha"]').text()).toContain('Se usa en 2 lugares.')

    const ficha = vista.get('section[aria-labelledby="medio-ficha"]')
    await ficha.get('input[type="text"]').setValue('  Nombre nuevo  ')
    await ficha.get('form').trigger('submit')
    await flushPromises()
    expect(m.actualizarMedio).toHaveBeenCalledWith('uno', expect.objectContaining({ nombre: 'Nombre nuevo', es_publico: true }))
    expect(ficha.text()).toContain('Ficha guardada.')
  })

  it('eliminar pide confirmación y, si el medio está en uso, muestra el mensaje del servidor', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    m.eliminarMedio.mockRejectedValue(new AxiosError('x', '409', undefined, undefined, { status: 409, data: { message: 'El medio se usa en 1 lugar(es) y no se puede eliminar.' } } as AxiosResponse))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    await vista.findAll('section[aria-labelledby="medio-ficha"] button').find((b) => b.text() === 'Eliminar el medio')!.trigger('click')
    expect(document.body.textContent).toContain('¿Eliminar este medio?')
    expect(m.eliminarMedio).not.toHaveBeenCalled()

    ;[...document.body.querySelectorAll('button')].find((b) => b.textContent?.includes('Sí, eliminar'))!.click()
    await flushPromises()
    expect(m.eliminarMedio).toHaveBeenCalledWith('uno')
    expect(document.body.textContent).toContain('no se puede eliminar')
  })

  it('cerrar la ficha la quita', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    await vista.findAll('button').find((b) => b.text() === 'Cerrar la ficha')!.trigger('click')
    expect(vista.find('section[aria-labelledby="medio-ficha"]').exists()).toBe(false)
  })
})

describe('permisos', () => {
  it('solo con archivos.ver no hay subida ni botones de editar o eliminar', async () => {
    conSesion(['archivos.ver'])
    const vista = montar()
    m.obtenerMedio.mockResolvedValue({ ...medio('uno'), usos: [] })
    await flushPromises()
    expect(vista.find('section[aria-labelledby="medios-subir"]').exists()).toBe(false)

    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    const texto = vista.get('section[aria-labelledby="medio-ficha"]').text()
    expect(texto).not.toContain('Guardar la ficha')
    expect(texto).not.toContain('Eliminar el medio')
    expect(texto).toContain('Solo lectura')
  })
})
