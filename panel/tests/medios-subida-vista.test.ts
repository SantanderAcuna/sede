/**
 * Las vistas de subida de la Mediateca (Imágenes y Documentos) con la API simulada: varios archivos a la vez, solo los de su
 * tipo, cada uno con su nombre y texto alternativo, enviados de uno en uno con su avance y su resultado.
 */
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('../src/api/medios', () => ({ subirMedio: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import * as apiCms from '../src/api/cms'
import * as api from '../src/api/medios'
import type { MedioAdmin } from '../src/api/medios'
import MediosSubidaView from '../src/views/admin/contenido/MediosSubidaView.vue'
import { toast } from 'vue3-toastify'
import { OPCIONES_DE_ERROR } from '../src/plugins/avisos'
import { conSesion } from './ayudas/sesion'
import { violacionesDeAxe } from './ayudas/axe'

const subir = vi.mocked(api.subirMedio)
const cms = vi.mocked(apiCms)

const medio = (nombre: string): MedioAdmin => ({
  uuid: `u-${nombre}`,
  type: 'medio',
  nombre,
  tipo: { codigo: 'imagen', nombre: 'Imagen' },
  alt_defecto: null,
  es_decorativo: false,
  credito: null,
  licencia: null,
  ancho_px: null,
  alto_px: null,
  idioma: null,
  es_publico: true,
  retirado_en: null,
  motivo_retiro: null,
  archivo: { uuid: `a-${nombre}`, nombre_original: nombre, mime: 'image/png', bytes: 10, hash_sha256: null },
  created_at: null,
  updated_at: null,
})

function error422(errors: Record<string, string[]>): AxiosError {
  return new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)
}

let vistaActual: ReturnType<typeof mount> | undefined

/** El botón que envía: «Subir N archivos», o «Reintentar los que fallaron» cuando solo quedan fallidos. */
const botonDeSubir = (vista: ReturnType<typeof mount>) => vista.findAll('button').find((b) => /^(Subir \d+ archivos?|Reintentar los que fallaron)$/.test(b.text()))!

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
  return elegirYDescribir(vista, true, ...nombres)
}

async function elegirSinDescribir(vista: ReturnType<typeof mount>, ...nombres: string[]): Promise<void> {
  return elegirYDescribir(vista, false, ...nombres)
}

async function elegirYDescribir(vista: ReturnType<typeof mount>, conTexto: boolean, ...nombres: string[]): Promise<void> {
  const archivos = nombres.map((nombre) => new File([new Uint8Array(1024)], nombre))
  const campo = vista.get('#subida-archivos')
  Object.defineProperty(campo.element, 'files', { value: archivos, configurable: true })
  await campo.trigger('change')
  await flushPromises()
  // Una imagen no se sube sin texto alternativo (A-1): lo común es describir cada una, salvo en las pruebas que miran justo esa regla.
  if (conTexto) {
    for (const area of vista.findAll('textarea')) if ((area.element as HTMLTextAreaElement).value === '') await area.setValue('Descripción de prueba')
  }
}

beforeEach(() => {
  subir.mockReset()
  cms.listarSitios.mockReset()
  conSesion(['archivos.ver', 'archivos.crear'])
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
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
    await elegirSinDescribir(vista, 'escudo.png', 'plaza.jpg')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas).toHaveLength(2)
    expect(filas[0]!.text()).toContain('escudo.png')
    expect((filas[0]!.find('input[type="text"]').element as HTMLInputElement).value).toBe('escudo')
    expect(filas[0]!.find('textarea').exists()).toBe(true)
    expect(filas[0]!.text()).toContain('Describa la imagen o márquela como decorativa.')
  })

  it('la cola con «Imagen decorativa» y el aviso de texto faltante cumple axe (WCAG 2.2 AA)', async () => {
    const vista = await montar()
    await elegirSinDescribir(vista, 'escudo.png', 'adorno.png')
    await vista.findAll('ul[aria-label="Cola de subida"] input[type="checkbox"]')[1]!.setValue(true)
    expect(await violacionesDeAxe(document.body)).toEqual([])
  })

  it('cada imagen ofrece «Imagen decorativa»; un documento no', async () => {
    const imagenes = await montar('imagen')
    await elegirSinDescribir(imagenes, 'escudo.png')
    expect(imagenes.findAll('ul[aria-label="Cola de subida"] input[type="checkbox"]')).toHaveLength(1)
    expect(imagenes.get('ul[aria-label="Cola de subida"]').text()).toContain('Imagen decorativa')
    imagenes.unmount()
    const documentos = await montar('documento')
    await elegirSinDescribir(documentos, 'acta.pdf')
    expect(documentos.get('ul[aria-label="Cola de subida"]').text()).not.toContain('Imagen decorativa')
  })

  it('una imagen sin texto alternativo ni marca no se envía: lo dice en su fila y no sube nada; con la marca sí, sin texto', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegirSinDescribir(vista, 'escudo.png', 'adorno.png')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    await filas[1]!.get('input[type="checkbox"]').setValue(true)
    expect((filas[1]!.get('textarea').element as HTMLTextAreaElement).disabled).toBe(true)
    await botonDeSubir(vista).trigger('click')
    await flushPromises()

    expect(subir).toHaveBeenCalledTimes(1)
    expect(subir.mock.calls[0]![1].get('nombre')).toBe('adorno')
    expect(subir.mock.calls[0]![1].has('alt_defecto')).toBe(false)
    expect(subir.mock.calls[0]![1].get('es_decorativo')).toBe('1')
    expect(vista.findAll('ul[aria-label="Cola de subida"] > li')[0]!.text()).toContain('Describa la imagen o márquela como decorativa.')
  })

  it('un archivo de otro tipo entra como «No se enviará», con su motivo, y no se sube', async () => {
    const vista = await montar('imagen')
    subir.mockResolvedValue(medio('escudo'))
    await elegir(vista, 'acta.pdf', 'escudo.png')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas[0]!.text()).toContain('No se enviará')
    expect(filas[0]!.text()).toContain('no se acepta')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(subir).toHaveBeenCalledTimes(1)
  })

  it('en documentos también se puede escribir el texto alternativo, con su propia ayuda y sin la advertencia de las imágenes', async () => {
    const vista = await montar('documento')
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'acta.pdf')
    const fila = vista.get('ul[aria-label="Cola de subida"] > li')
    expect(fila.find('textarea').exists()).toBe(true)
    expect(fila.text()).toContain('Texto alternativo')
    expect(fila.text()).toContain('Describa de qué trata el documento')
    expect(fila.text()).not.toContain('Describa la imagen')

    await fila.get('textarea').setValue('Acta de la sesión de diciembre')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(subir.mock.calls[0]![1].get('alt_defecto')).toBe('Acta de la sesión de diciembre')
  })

  it('en imágenes la ayuda habla de lo que lee el lector de pantalla en lugar de la imagen', async () => {
    const vista = await montar('imagen')
    await elegir(vista, 'escudo.png')
    expect(vista.get('ul[aria-label="Cola de subida"] > li').text()).toContain('Lo que lee un lector de pantalla en lugar de la imagen.')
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
    await botonDeSubir(vista).trigger('click')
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
    subir.mockImplementation(
      (_sitio, _datos, alProgreso) =>
        new Promise<MedioAdmin>((resolver) => {
          alProgreso?.(40)
          terminar = resolver
        }),
    )
    await elegir(vista, 'escudo.png')
    await botonDeSubir(vista).trigger('click')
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
    await botonDeSubir(vista).trigger('click')
    await flushPromises()

    expect(subir).toHaveBeenCalledTimes(2)
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas[0]!.text()).toContain('Con error')
    expect(filas[0]!.get('[role="alert"]').text()).toContain('El archivo no es una imagen válida.')
    expect(filas[1]!.text()).toContain('Subido')

    subir.mockResolvedValueOnce(medio('escudo'))
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(subir).toHaveBeenCalledTimes(3)
    expect(subir.mock.calls[2]![1].get('nombre')).toBe('escudo')
    expect(vista.text()).toContain('2 subidos')
  })

  it('quitar los ya subidos deja solo lo que falta', async () => {
    const vista = await montar()
    subir.mockResolvedValueOnce(medio('escudo')).mockRejectedValueOnce(new Error('Sin conexión'))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    await vista
      .findAll('button')
      .find((b) => b.text() === 'Quitar los ya subidos')!
      .trigger('click')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(filas).toHaveLength(1)
    expect(filas[0]!.text()).toContain('plaza.jpg')
  })
})

describe('el resultado y los avisos', () => {
  it('el botón dice cuántos archivos va a subir y desaparece cuando ya no queda nada por enviar', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    expect(botonDeSubir(vista).text()).toBe('Subir 2 archivos')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(vista.findAll('button').some((b) => /^Subir \d+ archivos?$/.test(b.text()))).toBe(false)
  })

  it('al terminar bien muestra el resultado con el enlace a Todos los archivos y avisa con un aviso de éxito', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()

    const resultado = vista.get('[data-resultado]')
    expect(resultado.text()).toContain('Listo: 2 archivos subidos a la mediateca.')
    expect(resultado.findAllComponents(RouterLinkStub).some((enlace) => enlace.props('to') === '/contenido/medios')).toBe(true)
    expect(toast.success).toHaveBeenCalledWith('2 archivos subidos a la mediateca.')
    expect(toast.error).not.toHaveBeenCalled()
  })

  it('«Subir más archivos» deja la cola sin lo ya subido y devuelve el foco al campo de archivos', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'escudo.png')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    await vista
      .findAll('button')
      .find((b) => b.text() === 'Subir más archivos')!
      .trigger('click')
    await flushPromises()
    expect(vista.find('ul[aria-label="Cola de subida"]').exists()).toBe(false)
    expect(vista.find('[data-resultado]').exists()).toBe(false)
    expect(document.activeElement).toBe(vista.get('#subida-archivos').element)
  })

  it('si algo falla el resultado lo dice y hay un aviso de error además del de éxito', async () => {
    const vista = await montar()
    subir.mockResolvedValueOnce(medio('escudo')).mockRejectedValueOnce(error422({ archivo: ['Este archivo ya está en la mediateca como «x».'] }))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(vista.get('[data-resultado]').text()).toContain('1 archivo subido y 1 con error')
    expect(toast.success).toHaveBeenCalledWith('1 archivo subido a la mediateca.')
    expect(toast.error).toHaveBeenCalledWith('1 archivo no se pudo subir. Revise la lista.', OPCIONES_DE_ERROR)
  })

  it('mientras sube dice qué archivo va y cuántos faltan, y distingue enviar de esperar al servidor', async () => {
    const vista = await montar()
    let terminar: (m: MedioAdmin) => void = () => undefined
    let avance: (porcentaje: number) => void = () => undefined
    subir.mockImplementation(
      (_sitio, _datos, alProgreso) =>
        new Promise<MedioAdmin>((resolver) => {
          avance = alProgreso ?? (() => undefined)
          terminar = resolver
        }),
    )
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(vista.get('[data-enviando]').text()).toContain('Subiendo el archivo 1 de 2: escudo.png')
    const ocupado = vista.findAll('button').find((b) => b.text() === 'Subiendo…')!
    expect(ocupado.attributes('aria-busy')).toBe('true')

    avance(40)
    await flushPromises()
    expect(vista.text()).toContain('Enviando… 40 %')
    avance(100)
    await flushPromises()
    expect(vista.text()).toContain('Esperando respuesta del servidor')
    terminar(medio('escudo'))
    await flushPromises()
  })

  it('si el servidor no responde lo dice y avisa que el archivo pudo haberse subido', async () => {
    const vista = await montar()
    subir.mockRejectedValueOnce(new AxiosError('timeout of 60000ms exceeded', 'ECONNABORTED'))
    await elegir(vista, 'escudo.png')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    const fila = vista.get('ul[aria-label="Cola de subida"] > li')
    expect(fila.get('[role="alert"]').text()).toContain('El servidor no respondió a tiempo')
    expect(fila.get('[role="alert"]').text()).toContain('revíselo en «Todos los archivos» antes de reintentar')
  })

  it('aunque el envío termine con error el botón no se queda cargando', async () => {
    const vista = await montar()
    subir.mockRejectedValue(new Error('Sin conexión'))
    await elegir(vista, 'escudo.png')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(botonDeSubir(vista).text()).toBe('Reintentar los que fallaron')
    expect(botonDeSubir(vista).attributes('disabled')).toBeUndefined()
    expect(botonDeSubir(vista).attributes('aria-busy')).toBeUndefined()
  })
})

describe('el formulario de la subida (TanStack Form + Zod)', () => {
  it('lo que se escribe en el nombre y el texto alternativo de cada archivo es lo que se envía', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'escudo.png', 'plaza.jpg')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    await filas[1]!.get('input[type="text"]').setValue('Plaza principal')
    await filas[1]!.get('textarea').setValue('Vista de la plaza')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(subir.mock.calls[1]![1].get('nombre')).toBe('Plaza principal')
    expect(subir.mock.calls[1]![1].get('alt_defecto')).toBe('Vista de la plaza')
    expect(subir.mock.calls[0]![1].get('nombre')).toBe('escudo')
  })

  it('quitar un archivo no desacomoda lo escrito en los demás', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'uno.png', 'dos.png', 'tres.png')
    const filas = vista.findAll('ul[aria-label="Cola de subida"] > li')
    await filas[1]!.get('input[type="text"]').setValue('Segundo editado')
    await filas[2]!.get('input[type="text"]').setValue('Tercero editado')

    await vista.get('button[aria-label="Quitar uno.png de la lista"]').trigger('click')
    await flushPromises()
    const quedan = vista.findAll('ul[aria-label="Cola de subida"] > li')
    expect(quedan).toHaveLength(2)
    expect((quedan[0]!.get('input[type="text"]').element as HTMLInputElement).value).toBe('Segundo editado')
    expect((quedan[1]!.get('input[type="text"]').element as HTMLInputElement).value).toBe('Tercero editado')

    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(subir.mock.calls.map((llamada) => llamada[1].get('nombre'))).toEqual(['Segundo editado', 'Tercero editado'])
  })

  it('un nombre demasiado largo se explica en su fila y no se sube nada hasta corregirlo', async () => {
    const vista = await montar()
    subir.mockImplementation(async (_sitio, datos) => medio(String(datos.get('nombre'))))
    await elegir(vista, 'escudo.png')
    await vista.get('ul[aria-label="Cola de subida"] input[type="text"]').setValue('n'.repeat(251))
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(vista.get('ul[aria-label="Cola de subida"]').text()).toContain('El nombre no puede pasar de 250 caracteres.')
    expect(subir).not.toHaveBeenCalled()

    await vista.get('ul[aria-label="Cola de subida"] input[type="text"]').setValue('Escudo')
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(subir).toHaveBeenCalledTimes(1)
  })

  it('un crédito demasiado largo se explica y no se sube', async () => {
    const vista = await montar()
    await elegir(vista, 'escudo.png')
    const campos = vista.findAll('section[aria-labelledby="subida-zona"] input[type="text"]')
    await campos[0]!.setValue('c'.repeat(301))
    await botonDeSubir(vista).trigger('click')
    await flushPromises()
    expect(vista.get('section[aria-labelledby="subida-zona"]').text()).toContain('El crédito no puede pasar de 300 caracteres.')
    expect(subir).not.toHaveBeenCalled()
  })
})
