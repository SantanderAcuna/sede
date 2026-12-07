/**
 * Las vistas de subida de la Mediateca (Imágenes y Documentos) con la API simulada: varios archivos a la vez, solo los de su
 * tipo, cada uno con su nombre y texto alternativo, enviados de uno en uno con su avance y su resultado.
 */
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('../src/api/medios', () => ({ subirMedio: vi.fn() }))

import * as apiCms from '../src/api/cms'
import * as api from '../src/api/medios'
import type { MedioAdmin } from '../src/api/medios'
import MediosSubidaView from '../src/views/admin/contenido/MediosSubidaView.vue'
import { conSesion } from './ayudas/sesion'

const subir = vi.mocked(api.subirMedio)
const cms = vi.mocked(apiCms)

const medio = (nombre: string): MedioAdmin => ({
  uuid: `u-${nombre}`, type: 'medio', nombre, tipo: { codigo: 'imagen', nombre: 'Imagen' }, alt_defecto: null, credito: null, licencia: null,
  ancho_px: null, alto_px: null, idioma: null, es_publico: true,
  archivo: { uuid: `a-${nombre}`, nombre_original: nombre, mime: 'image/png', bytes: 10, hash_sha256: null }, created_at: null, updated_at: null,
})

function error422(errors: Record<string, string[]>): AxiosError {
  return new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)
}

let vistaActual: ReturnType<typeof mount> | undefined

async function montar(tipo: 'imagen' | 'documento' = 'imagen') {
  cms.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', type: 'sitio', nombre: 'Sede', slug: 'principal', es_micrositio: false, dominio_principal: null, url_base: null, activo: true }])
  vistaActual = mount(MediosSubidaView, {
    props: { tipo, titulo: tipo === 'imagen' ? 'Imágenes' : 'Documentos' },
    global: { stubs: { RouterLink: RouterLinkStub } },
    attachTo: document.body,
  })
  await flushPromises()
  return vistaActual
}

async function elegir(vista: ReturnType<typeof mount>, ...nombres: string[]): Promise<void> {
  const archivos = nombres.map((nombre) => new File([new Uint8Array(1024)], nombre))
  const campo = vista.get('#subida-archivos')
  Object.defineProperty(campo.element, 'files', { value: archivos, configurable: true })
  await campo.trigger('change')
}

beforeEach(() => {
  subir.mockReset()
  cms.listarSitios.mockReset()
  conSesion(['archivos.ver', 'archivos.crear'])
})

afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
  document.body.innerHTML = ''
})

describe('la vista', () => {
  it('se titula con su tipo, enlaza a «Todos los archivos» y no repite la lista', async () => {
    const vista = await montar()
    expect(vista.get('h1').text()).toBe('Mediateca: Imágenes')
    expect(vista.getComponent(RouterLinkStub).props('to')).toBe('/contenido/medios')
    expect(vista.find('ul[aria-label="Archivos de la mediateca"]').exists()).toBe(false)
  })

  it('el campo es múltiple y acepta solo las extensiones de su tipo', async () => {
    const imagenes = await montar('imagen')
    expect(imagenes.get('#subida-archivos').attributes('multiple')).toBeDefined()
    expect(imagenes.get('#subida-archivos').attributes('accept')).toBe('.png,.jpg,.jpeg,.gif,.webp')
    imagenes.unmount()
    const documentos = await montar('documento')
    expect(documentos.get('#subida-archivos').attributes('accept')).toContain('.pdf')
    expect(documentos.get('#subida-archivos').attributes('accept')).not.toContain('.png')
  })

  it('con solo archivos.ver lo explica y no ofrece subir', async () => {
    conSesion(['archivos.ver'])
    const vista = await montar()
    expect(vista.text()).toContain('no subir archivos')
    expect(vista.find('#subida-archivos').exists()).toBe(false)
  })

  it('sin ningún sitio lo dice y no ofrece subir', async () => {
    cms.listarSitios.mockResolvedValue([])
    vistaActual = mount(MediosSubidaView, { props: { tipo: 'imagen', titulo: 'Imágenes' }, global: { stubs: { RouterLink: RouterLinkStub } } })
    await flushPromises()
    expect(vistaActual.text()).toContain('Aún no hay un sitio')
    expect(vistaActual.find('#subida-archivos').exists()).toBe(false)
  })
})

describe('la cola', () => {
  it('varios archivos entran juntos, cada uno con su nombre propuesto y su texto alternativo', async () => {
    const vista = await montar()
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas).toHaveLength(2)
    expect(filas[0]!.text()).toContain('escudo.png')
    expect((filas[0]!.find('input[type="text"]').element as HTMLInputElement).value).toBe('escudo')
    expect(filas[0]!.find('textarea').exists()).toBe(true)
    expect(filas[0]!.text()).toContain('texto alternativo para quien no la ve')
  })

  it('un archivo de otro tipo entra como «No se enviará», con su motivo, y no se sube', async () => {
    const vista = await montar('imagen')
    subir.mockResolvedValue(medio('escudo'))
    await elegir(vista, 'acta.pdf', 'escudo.png')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas[0]!.text()).toContain('No se enviará')
    expect(filas[0]!.text()).toContain('no se acepta')
    await vista.findAll('button').find((b) => b.text() === 'Subir los archivos')!.trigger('click')
    await flushPromises()
    expect(subir).toHaveBeenCalledTimes(1)
  })

  it('en documentos no se pide texto alternativo', async () => {
    const vista = await montar('documento')
    await elegir(vista, 'acta.pdf')
    expect(vista.find('ul[aria-label="Cola de subida"] textarea').exists()).toBe(false)
  })

  it('soltar archivos sobre la zona los agrega igual que elegirlos', async () => {
    const vista = await montar()
    const zona = vista.get('#subida-archivos').element.parentElement!
    const soltado = new File([new Uint8Array(10)], 'plaza.jpg')
    zona.dispatchEvent(Object.assign(new Event('drop', { bubbles: true, cancelable: true }), { dataTransfer: { files: [soltado] } }))
    await flushPromises()
    expect(vista.findAll('ul[aria-label="Cola de subida"] > li')).toHaveLength(1)
  })

  it('quitar un archivo lo saca de la cola', async () => {
    const vista = await montar()
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await vista.get('button[aria-label="Quitar escudo.png de la lista"]').trigger('click')
    expect(vista.findAll('ul[aria-label="Cola de subida"] > li')).toHaveLength(1)
  })
})

describe('el envío', () => {
  it('envía de uno en uno, en orden, con la ficha de cada uno y lo común del lote', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos, alProgreso) => {
      alProgreso?.(50)
      return medio(String(datos.get('nombre')))
    })
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await vista.findAll('textarea')[0]!.setValue('El escudo')
    await vista.get('input[type="checkbox"]').setValue(false)
    await vista.findAll('button').find((b) => b.text() === 'Subir los archivos')!.trigger('click')
    await flushPromises()

    expect(subir).toHaveBeenCalledTimes(2)
    const primero = subir.mock.calls[0]![1]
    expect(subir.mock.calls[0]![0]).toBe('sitio-1')
    expect(primero.get('nombre')).toBe('escudo')
    expect(primero.get('alt_defecto')).toBe('El escudo')
    expect(primero.get('es_publico')).toBe('0')
    expect((primero.get('archivo') as File).name).toBe('escudo.png')
    expect(subir.mock.calls[1]![1].get('nombre')).toBe('plaza')
    expect(vista.text()).toContain('2 subidos')
    expect(vista.findAll('[data-estado="subido"]')).toHaveLength(2)
  })

  it('el avance se muestra mientras sube', async () => {
    const vista = await montar()
    let terminar: (m: MedioAdmin) => void = () => undefined
    subir.mockImplementation((_sitio, _datos, alProgreso) => new Promise<MedioAdmin>((resolver) => {
      alProgreso?.(40)
      terminar = resolver
    }))
    await elegir(vista, 'escudo.png')
    await vista.findAll('button').find((b) => b.text() === 'Subir los archivos')!.trigger('click')
    await flushPromises()
    const barra = vista.get('progress')
    expect(barra.attributes('value')).toBe('40')
    expect(barra.attributes('aria-label')).toBe('Avance de escudo.png')
    terminar(medio('escudo'))
    await flushPromises()
    expect(vista.find('progress').exists()).toBe(false)
  })

  it('un fallo de un archivo no frena a los demás y se puede reintentar solo ese', async () => {
    const vista = await montar()
    subir.mockRejectedValueOnce(error422({ archivo: ['El archivo no es una imagen válida.'] })).mockResolvedValueOnce(medio('plaza'))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await vista.findAll('button').find((b) => b.text() === 'Subir los archivos')!.trigger('click')
    await flushPromises()

    expect(subir).toHaveBeenCalledTimes(2)
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas[0]!.text()).toContain('Con error')
    expect(filas[0]!.get('[role="alert"]').text()).toContain('El archivo no es una imagen válida.')
    expect(filas[1]!.text()).toContain('Subido')

    subir.mockResolvedValueOnce(medio('escudo'))
    await vista.findAll('button').find((b) => b.text() === 'Reintentar los que fallaron')!.trigger('click')
    await flushPromises()
    expect(subir).toHaveBeenCalledTimes(3)
    expect(subir.mock.calls[2]![1].get('nombre')).toBe('escudo')
    expect(vista.text()).toContain('2 subidos')
  })

  it('quitar los ya subidos deja solo lo que falta', async () => {
    const vista = await montar()
    subir.mockResolvedValueOnce(medio('escudo')).mockRejectedValueOnce(new Error('Sin conexión'))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await vista.findAll('button').find((b) => b.text() === 'Subir los archivos')!.trigger('click')
    await flushPromises()
    await vista.findAll('button').find((b) => b.text() === 'Quitar los ya subidos')!.trigger('click')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas).toHaveLength(1)
    expect(filas[0]!.text()).toContain('plaza.jpg')
  })
})
