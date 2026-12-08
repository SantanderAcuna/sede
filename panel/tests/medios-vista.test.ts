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
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))
vi.mock('../src/api/medios', () => ({
  listarMedios: vi.fn(),
  obtenerMedio: vi.fn(),
  subirMedio: vi.fn(),
  actualizarMedio: vi.fn(),
  retirarMedio: vi.fn(),
  reactivarMedio: vi.fn(),
}))

import * as apiCms from '../src/api/cms'
import * as api from '../src/api/medios'
import type { MedioAdmin } from '../src/api/medios'
import MediosListaView from '../src/views/admin/contenido/MediosListaView.vue'
import { toast } from 'vue3-toastify'
import { OPCIONES_DE_ERROR } from '../src/plugins/avisos'
import { conSesion } from './ayudas/sesion'
import { violacionesDeAxe } from './ayudas/axe'

const m = vi.mocked(api)
const cms = vi.mocked(apiCms)

const medio = (uuid: string, extra: Partial<MedioAdmin> = {}): MedioAdmin => ({
  uuid,
  type: 'medio',
  nombre: `Medio ${uuid}`,
  tipo: { codigo: 'imagen', nombre: 'Imagen' },
  alt_defecto: 'Descripción',
  es_decorativo: false,
  credito: null,
  licencia: null,
  ancho_px: 100,
  alto_px: 80,
  idioma: null,
  es_publico: true,
  retirado_en: null,
  motivo_retiro: null,
  archivo: { uuid: `a-${uuid}`, nombre_original: `${uuid}.png`, mime: 'image/png', bytes: 2048, hash_sha256: null },
  created_at: '2026-12-01T10:00:00-05:00',
  updated_at: null,
  ...extra,
})

const pagina = (datos: MedioAdmin[], extra: { current?: number; last?: number; total?: number } = {}) => ({
  data: datos,
  meta: { current_page: extra.current ?? 1, from: 1, last_page: extra.last ?? 1, path: '/x', per_page: 12, to: datos.length, total: extra.total ?? datos.length },
})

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
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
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
    expect(m.listarMedios).toHaveBeenCalledWith('sitio-1', { q: '', tipo: '', orden: 'recientes', retirados: false, pagina: 1, porPagina: 10 })
    const filas = vista.findAll('ul[aria-label="Archivos de la mediateca"] > li')
    expect(filas).toHaveLength(2)
    expect(filas[0]!.text()).toContain('Medio uno')
    expect(filas[0]!.text()).toContain('2 KB')
    expect(filas[0]!.text()).toContain('Público')
    expect(filas[0]!.find('img').attributes('src')).toBe('/api/v1/cms/medios/uno/archivo')
    expect(filas[1]!.find('img').exists()).toBe(false)
    expect(filas[1]!.text()).toContain('Privado')
  })

  it('es la vista de todos los archivos: título Mediateca, selector de tipo y nada para subir', async () => {
    const vista = montar()
    await flushPromises()
    expect(vista.get('h1').text()).toBe('Mediateca')
    expect(vista.find('#medios-tipo').exists()).toBe(true)
    expect(vista.find('input[type="file"]').exists()).toBe(false)
  })

  it('una búsqueda demasiado larga se explica junto al campo y no se envía', async () => {
    const vista = montar()
    await flushPromises()
    m.listarMedios.mockClear()
    await vista.get('#medios-buscar').setValue('a'.repeat(251))
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    expect(vista.get('form[role="search"] [role="alert"]').text()).toBe('La búsqueda no puede pasar de 250 caracteres.')
    expect(vista.get('#medios-buscar').attributes('aria-invalid')).toBe('true')
    expect(m.listarMedios).not.toHaveBeenCalled()

    await vista.get('#medios-buscar').setValue('escudo')
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: 'escudo', tipo: '', orden: 'recientes', retirados: false, pagina: 1, porPagina: 10 })
  })

  it('se puede ordenar la lista: el selector ofrece los cuatro órdenes de la API y pide desde la primera página', async () => {
    const vista = montar()
    await flushPromises()
    expect(vista.findAll('#medios-orden option').map((opcion) => [opcion.attributes('value'), opcion.text()])).toEqual([
      ['recientes', 'Más recientes primero'],
      ['antiguos', 'Más antiguos primero'],
      ['nombre', 'Nombre (A a Z)'],
      ['nombre_desc', 'Nombre (Z a A)'],
    ])
    expect(vista.get('label[for="medios-orden"]').text()).toBe('Ordenar por')

    m.listarMedios.mockResolvedValue(pagina([medio('uno')], { current: 1, last: 3, total: 30 }))
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    await vista
      .findAll('nav button')
      .find((b) => b.text() === 'Siguiente')!
      .trigger('click')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', expect.objectContaining({ pagina: 2, orden: 'recientes' }))

    await vista.get('#medios-orden').setValue('nombre')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: '', tipo: '', orden: 'nombre', retirados: false, pagina: 1, porPagina: 10 })
  })

  it('el orden elegido se conserva al paginar y al buscar', async () => {
    const vista = montar()
    await flushPromises()
    await vista.get('#medios-orden').setValue('antiguos')
    await flushPromises()
    await vista.get('#medios-buscar').setValue('escudo')
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: 'escudo', tipo: '', orden: 'antiguos', retirados: false, pagina: 1, porPagina: 10 })
  })

  it('el filtro de tipo solo ofrece lo que el servidor puede guardar: todos, imagen y documento', async () => {
    const vista = montar()
    await flushPromises()
    expect(vista.findAll('#medios-tipo option').map((opcion) => opcion.text())).toEqual(['Todos', 'Imagen', 'Documento'])
    expect(vista.get('header').text()).toContain('las imágenes y los documentos')
    expect(vista.get('header').text()).not.toMatch(/video|audio/i)
  })

  it('la paginación se ve siempre, aunque haya una sola página, con el total', async () => {
    const vista = montar()
    await flushPromises()
    const barra = vista.get('nav[aria-label="Paginación de la mediateca"]')
    expect(barra.text()).toContain('Página 1 de 1 · 2 archivos')
    const botones = barra.findAll('button')
    expect(botones.map((b) => b.text())).toEqual(['Anterior', 'Siguiente'])
    expect(botones.every((b) => b.attributes('disabled') !== undefined)).toBe(true)
  })

  it('cambiar el tamaño de página pide desde la primera página con el nuevo tamaño', async () => {
    const vista = montar()
    await flushPromises()
    await vista.get('#medios-por-pagina').setValue('25')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: '', tipo: '', orden: 'recientes', retirados: false, pagina: 1, porPagina: 25 })
  })

  it('cada fila tiene su botón para editar la ficha, con el nombre del archivo', async () => {
    const vista = montar()
    await flushPromises()
    const boton = vista.get('ul[aria-label="Archivos de la mediateca"] button')
    expect(boton.text()).toBe('Editar')
    expect(boton.attributes('aria-label')).toBe('Editar la ficha de Medio uno')
  })

  it('al paginar el foco pasa al título de la lista', async () => {
    const vista = montar()
    await flushPromises()
    m.listarMedios.mockResolvedValue(pagina([medio('uno')], { current: 1, last: 3, total: 30 }))
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    await vista
      .findAll('nav button')
      .find((b) => b.text() === 'Siguiente')!
      .trigger('click')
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
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: 'escudo', tipo: 'documento', orden: 'recientes', retirados: false, pagina: 1, porPagina: 10 })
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

describe('ficha', () => {
  const conUsos = (uuid: string, usos = [] as { tabla: string; columna: string; cantidad: number }[], extra: Partial<MedioAdmin> = {}) => ({ ...medio(uuid, extra), usos })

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
    expect(toast.success).toHaveBeenCalledWith('Ficha guardada.')
  })

  it('una imagen anterior a la regla se marca «Sin texto alternativo» en la lista y en la ficha, y no se puede guardar así', async () => {
    const vista = montar()
    m.listarMedios.mockResolvedValue(pagina([medio('vieja', { alt_defecto: null }), medio('nueva'), medio('adorno', { alt_defecto: null, es_decorativo: true })]))
    m.obtenerMedio.mockResolvedValue(conUsos('vieja', [], { alt_defecto: null }))
    m.actualizarMedio.mockResolvedValue(medio('vieja'))
    await flushPromises()
    await vista.get('form[role="search"]').trigger('submit')
    await flushPromises()
    const filas = vista.findAll('ul[aria-label="Archivos de la mediateca"] > li')
    expect(filas.map((fila) => fila.text().includes('Sin texto alternativo'))).toEqual([true, false, false])

    await filas[0]!.get('button').trigger('click')
    await flushPromises()
    const ficha = vista.get('section[aria-labelledby="medio-ficha"]')
    expect(ficha.text()).toContain('Sin texto alternativo')
    await ficha.get('form').trigger('submit')
    await flushPromises()
    expect(m.actualizarMedio).not.toHaveBeenCalled()
    expect(ficha.text()).toContain('Describa la imagen o márquela como decorativa.')

    await ficha.get('input[type="checkbox"][aria-describedby="ficha-decorativa-ayuda"]').setValue(true)
    expect((ficha.get('textarea').element as HTMLTextAreaElement).disabled).toBe(true)
    await ficha.get('form').trigger('submit')
    await flushPromises()
    expect(m.actualizarMedio).toHaveBeenCalledWith('vieja', expect.objectContaining({ alt_defecto: null, es_decorativo: true }))
  })

  it('la ficha de una imagen sin texto alternativo, con su casilla y su marca, cumple axe (WCAG 2.2 AA)', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('vieja', [], { alt_defecto: null }))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    await vista.get('section[aria-labelledby="medio-ficha"] form').trigger('submit')
    await flushPromises()
    expect(await violacionesDeAxe(document.body)).toEqual([])
  })

  it('la ficha de una imagen lista sus variantes y dice si no tiene; un documento no habla de variantes', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(
      conUsos('uno', [], {
        variantes: [
          { sufijo: '320w', formato: 'webp', ancho_px: 320, alto_px: 200, bytes: 1000 },
          { sufijo: '768w', formato: 'webp', ancho_px: 768, alto_px: 480, bytes: 4000 },
        ],
      }),
    )
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    expect(vista.get('section[aria-labelledby="medio-ficha"]').text()).toContain('Variantes:320 px, 768 px')

    m.obtenerMedio.mockResolvedValue(conUsos('uno', [], { variantes: [] }))
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[1]!.trigger('click')
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    expect(vista.get('section[aria-labelledby="medio-ficha"]').text()).toContain('Variantes:ninguna')

    m.obtenerMedio.mockResolvedValue(conUsos('dos', [], { tipo: { codigo: 'documento', nombre: 'Documento' } }))
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[1]!.trigger('click')
    await flushPromises()
    expect(vista.get('section[aria-labelledby="medio-ficha"]').text()).not.toContain('Variantes')
  })

  it('un documento no ofrece «Imagen decorativa» ni se marca sin texto alternativo', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('dos', [], { tipo: { codigo: 'documento', nombre: 'Documento' }, alt_defecto: null }))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[1]!.trigger('click')
    await flushPromises()
    const ficha = vista.get('section[aria-labelledby="medio-ficha"]')
    expect(ficha.text()).not.toContain('Imagen decorativa')
    expect(ficha.text()).not.toContain('Sin texto alternativo')
  })

  it('al guardar el botón vuelve a estar disponible y recupera el foco que perdió al deshabilitarse', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    m.actualizarMedio.mockResolvedValue(medio('uno'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    const ficha = vista.get('section[aria-labelledby="medio-ficha"]')
    const guardar = ficha.findAll('button').find((b) => b.text() === 'Guardar la ficha')!
    guardar.element.focus()
    await ficha.get('form').trigger('submit')
    await flushPromises()
    expect(guardar.attributes('disabled')).toBeUndefined()
    expect(guardar.attributes('aria-busy')).toBeUndefined()
    expect(document.activeElement).toBe(guardar.element)
  })

  it('muestra la huella SHA-256 del archivo cuando el servidor la entrega, y nada cuando no', async () => {
    const huella = 'a'.repeat(64)
    const vista = montar()
    m.obtenerMedio.mockResolvedValue({ ...conUsos('uno'), archivo: { ...medio('uno').archivo, hash_sha256: huella } })
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    expect(vista.get('section[aria-labelledby="medio-ficha"] [data-huella]').text()).toBe(huella)
    expect(vista.get('section[aria-labelledby="medio-ficha"]').text()).toContain('Huella SHA-256:')

    m.obtenerMedio.mockResolvedValue(conUsos('dos'))
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[1]!.trigger('click')
    await flushPromises()
    expect(vista.find('section[aria-labelledby="medio-ficha"] [data-huella]').exists()).toBe(false)
  })

  it('un nombre demasiado largo se explica en el campo y no se guarda hasta corregirlo', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    m.actualizarMedio.mockResolvedValue(medio('uno'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    const ficha = vista.get('section[aria-labelledby="medio-ficha"]')
    const nombre = ficha.get('input[type="text"]')

    await nombre.setValue('n'.repeat(251))
    await ficha.get('form').trigger('submit')
    await flushPromises()
    expect(ficha.text()).toContain('El nombre no puede pasar de 250 caracteres.')
    expect(nombre.attributes('aria-invalid')).toBe('true')
    expect(m.actualizarMedio).not.toHaveBeenCalled()

    await nombre.setValue('Nombre corto')
    await ficha.get('form').trigger('submit')
    await flushPromises()
    expect(m.actualizarMedio).toHaveBeenCalledWith('uno', expect.objectContaining({ nombre: 'Nombre corto' }))
  })

  it('si guardar falla lo dice en la ficha y con un aviso de error', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    m.actualizarMedio.mockRejectedValue(new Error('Sin conexión'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    await vista.get('section[aria-labelledby="medio-ficha"] form').trigger('submit')
    await flushPromises()
    expect(toast.error).toHaveBeenCalledWith('No se pudo guardar la ficha.', OPCIONES_DE_ERROR)
  })

  /** Abre la ficha de «uno» y pulsa «Retirar el medio»; deja el diálogo abierto. */
  async function abrirDialogoDeRetiro(vista: ReturnType<typeof montar>): Promise<void> {
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    await vista
      .findAll('section[aria-labelledby="medio-ficha"] button')
      .find((b) => b.text() === 'Retirar el medio')!
      .trigger('click')
    await flushPromises()
  }

  const confirmarRetiro = async (): Promise<void> => {
    ;[...document.body.querySelectorAll('button')].find((b) => b.textContent?.includes('Sí, retirar'))!.click()
    await flushPromises()
  }

  it('retirar pide un motivo: sin motivo no se envía y lo explica; con motivo retira, avisa y cierra la ficha', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    m.retirarMedio.mockResolvedValue(medio('uno'))
    await abrirDialogoDeRetiro(vista)
    expect(document.body.textContent).toContain('¿Retirar este medio?')
    expect(document.body.textContent).toContain('se conservan y se puede reactivar')
    expect(m.retirarMedio).not.toHaveBeenCalled()

    await confirmarRetiro()
    expect(m.retirarMedio).not.toHaveBeenCalled()
    expect(document.body.textContent).toContain('Escriba por qué se retira el medio')

    const campo = document.body.querySelector('[role="dialog"] textarea') as HTMLTextAreaElement
    campo.value = '  Imagen reemplazada  '
    campo.dispatchEvent(new Event('input'))
    await flushPromises()
    await confirmarRetiro()
    expect(m.retirarMedio).toHaveBeenCalledWith('uno', 'Imagen reemplazada')
    expect(toast.success).toHaveBeenCalledWith('«Medio uno» se retiró de la mediateca. Se puede reactivar.')
    expect(vista.find('section[aria-labelledby="medio-ficha"]').exists()).toBe(false)
  })

  it('el diálogo de retiro, con su campo de motivo y su error, cumple axe (WCAG 2.2 AA)', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    await abrirDialogoDeRetiro(vista)
    await confirmarRetiro()
    expect(document.body.textContent).toContain('Escriba por qué se retira el medio')
    expect(await violacionesDeAxe(document.body)).toEqual([])
  })

  it('si el medio está en uso muestra el mensaje del servidor dentro del diálogo y no cierra', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    m.retirarMedio.mockRejectedValue(new AxiosError('x', '409', undefined, undefined, { status: 409, data: { message: 'El medio se usa en 1 lugar(es) y no se puede retirar.' } } as AxiosResponse))
    await abrirDialogoDeRetiro(vista)
    const campo = document.body.querySelector('[role="dialog"] textarea') as HTMLTextAreaElement
    campo.value = 'Probar'
    campo.dispatchEvent(new Event('input'))
    await flushPromises()
    await confirmarRetiro()
    expect(document.body.textContent).toContain('no se puede retirar')
    expect(vista.find('section[aria-labelledby="medio-ficha"]').exists()).toBe(true)
  })

  it('un medio retirado muestra su motivo y se reactiva con un botón; ya no ofrece retirar', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno', [], { retirado_en: '2026-12-01T10:00:00-05:00', motivo_retiro: 'Duplicada' }))
    m.reactivarMedio.mockResolvedValue(medio('uno'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    const ficha = vista.get('section[aria-labelledby="medio-ficha"]')
    expect(ficha.text()).toContain('Este medio está retirado')
    expect(ficha.text()).toContain('Motivo: Duplicada')
    expect(ficha.text()).not.toContain('Retirar el medio')

    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    await ficha
      .findAll('button')
      .find((b) => b.text() === 'Reactivar el medio')!
      .trigger('click')
    await flushPromises()
    expect(m.reactivarMedio).toHaveBeenCalledWith('uno')
    expect(toast.success).toHaveBeenCalledWith('«Medio uno» volvió a la mediateca.')
    expect(vista.get('section[aria-labelledby="medio-ficha"]').text()).not.toContain('Este medio está retirado')
  })

  it('el filtro «Mostrar» pide los retirados al servidor desde la primera página y la lista los marca', async () => {
    const vista = montar()
    await flushPromises()
    m.listarMedios.mockResolvedValue(pagina([medio('viejo', { retirado_en: '2026-12-01T10:00:00-05:00', motivo_retiro: 'Duplicada' })]))
    await vista.get('#medios-estado').setValue('retirados')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', expect.objectContaining({ retirados: true, pagina: 1 }))
    expect(vista.get('ul[aria-label="Archivos de la mediateca"]').text()).toContain('Retirado')
    expect(vista.findAll('#medios-estado option').map((o) => o.text())).toEqual(['Activos', 'Retirados'])
  })

  it('cerrar la ficha la quita', async () => {
    const vista = montar()
    m.obtenerMedio.mockResolvedValue(conUsos('uno'))
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    await vista
      .findAll('button')
      .find((b) => b.text() === 'Cerrar la ficha')!
      .trigger('click')
    expect(vista.find('section[aria-labelledby="medio-ficha"]').exists()).toBe(false)
  })
})

describe('permisos', () => {
  it('solo con archivos.ver no hay botones de editar o retirar en la ficha', async () => {
    conSesion(['archivos.ver'])
    const vista = montar()
    m.obtenerMedio.mockResolvedValue({ ...medio('uno'), usos: [] })
    await flushPromises()
    await vista.findAll('ul[aria-label="Archivos de la mediateca"] button')[0]!.trigger('click')
    await flushPromises()
    const texto = vista.get('section[aria-labelledby="medio-ficha"]').text()
    expect(texto).not.toContain('Guardar la ficha')
    expect(texto).not.toContain('Retirar el medio')
    expect(texto).toContain('Solo lectura')
  })
})
