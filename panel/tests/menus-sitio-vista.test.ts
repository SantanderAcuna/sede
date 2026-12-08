/**
 * F7.7 · Pantalla de menús del sitio con la API simulada.
 *
 * Se comprueba lo que vive quien edita: la lista de menús, el alta con su validación, el árbol de ítems, agregar y
 * mover un ítem, retirarlo, el error del servidor junto a su campo y que sin permisos no haya botones.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/menus-sitio', async (original) => ({
  ...(await original<typeof import('../src/api/menus-sitio')>()),
  listarMenus: vi.fn(),
  verMenu: vi.fn(),
  crearMenu: vi.fn(),
  actualizarMenu: vi.fn(),
  agregarItemDeMenu: vi.fn(),
  actualizarItemDeMenu: vi.fn(),
  eliminarItemDeMenu: vi.fn(),
}))
vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { toast } from 'vue3-toastify'
import * as cms from '../src/api/cms'
import * as menusApi from '../src/api/menus-sitio'
import type { ItemDeMenuAdmin, MenuAdmin } from '../src/api/menus-sitio'
import MenusSitioView from '../src/views/admin/contenido/MenusSitioView.vue'
import { conSesion } from './ayudas/sesion'

const m = vi.mocked(menusApi)
const c = vi.mocked(cms)

const menu = (uuid: string, extra: Partial<MenuAdmin> = {}): MenuAdmin => ({
  uuid,
  type: 'menu',
  clave: `menu-${uuid}`,
  nombre: `Menú ${uuid}`,
  descripcion: null,
  ubicacion: { codigo: 'principal', nombre: 'Menú principal del encabezado' },
  maxima_profundidad: 2,
  es_visible: true,
  orden: 0,
  items_count: 2,
  created_at: null,
  updated_at: null,
  ...extra,
})
const item = (uuid: string, extra: Partial<ItemDeMenuAdmin> = {}): ItemDeMenuAdmin => ({
  uuid,
  type: 'menu-item',
  padre_uuid: null,
  etiqueta: `Ítem ${uuid}`,
  pagina: null,
  url_externa: `/${uuid}`,
  orden: 1,
  icono: null,
  target: '_self',
  rel: null,
  es_visible: true,
  vigente_desde: null,
  vigente_hasta: null,
  ...extra,
})
const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

let vistaActual: ReturnType<typeof montar> | undefined
function montar() {
  vistaActual = mount(MenusSitioView, { attachTo: document.body })
  return vistaActual
}
async function listo() {
  await flushPromises()
  return vistaActual!
}
const boton = (vista: ReturnType<typeof montar>, texto: string) => vista.findAll('button').find((b) => b.text() === texto)!
const botonPorEtiqueta = (vista: ReturnType<typeof montar>, etiqueta: string) => vista.findAll('button').find((b) => b.attributes('aria-label') === etiqueta)!

async function abrirMenuElegido() {
  const vista = await listo()
  await boton(vista, 'Ver ítems').trigger('click')
  await flushPromises()
  return vista
}

beforeEach(() => {
  Object.values(m).forEach((f) => typeof f === 'function' && 'mockReset' in f && (f as ReturnType<typeof vi.fn>).mockReset())
  Object.values(c).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
  conSesion(['menus.ver', 'menus.crear', 'menus.editar', 'menus.eliminar'])
  c.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', es_micrositio: false }] as never)
  m.listarMenus.mockResolvedValue([menu('m1')])
  m.verMenu.mockResolvedValue(menu('m1', { items: [item('a'), item('b', { padre_uuid: 'a', orden: 1 })] }))
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('lista y árbol', () => {
  it('muestra los menús con su ubicación y cantidad de ítems', async () => {
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Menú m1')
    expect(vista.text()).toContain('Menú principal del encabezado')
    expect(m.listarMenus).toHaveBeenCalledWith('sitio-1')
  })

  it('al elegir un menú muestra sus ítems con el nivel', async () => {
    montar()
    const vista = await abrirMenuElegido()
    expect(m.verMenu).toHaveBeenCalledWith('m1')
    expect(vista.text()).toContain('Ítem a')
    expect(vista.text()).toContain('Nivel 2 · posición 1')
  })

  it('un ítem que solo agrupa se lee como «sin enlace»', async () => {
    m.verMenu.mockResolvedValue(menu('m1', { items: [item('a', { url_externa: '#' })] }))
    montar()
    const vista = await abrirMenuElegido()
    expect(vista.text()).toContain('Solo agrupa (sin enlace)')
  })

  it('sin menús muestra el estado vacío', async () => {
    m.listarMenus.mockResolvedValue([])
    montar()
    expect((await listo()).text()).toContain('Aún no hay menús')
  })

  it('si falla la carga ofrece reintentar', async () => {
    c.listarSitios.mockRejectedValue(new Error('caído'))
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('No se pudieron cargar los menús')
    expect(boton(vista, 'Reintentar')).toBeTruthy()
  })
})

describe('alta de un menú', () => {
  it('valida antes de enviar y dice el problema junto al campo', async () => {
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo menú').trigger('click')
    await boton(vista, 'Crear el menú').trigger('submit')
    await vista.find('form').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Escriba el nombre del menú.')
    expect(vista.text()).toContain('Escriba la clave del menú.')
    expect(m.crearMenu).not.toHaveBeenCalled()
  })

  it('crea el menú con su ubicación y avisa', async () => {
    m.crearMenu.mockResolvedValue(menu('m2'))
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo menú').trigger('click')
    await vista.find('input').setValue('Menú del pie')
    await vista.findAll('input')[1]!.setValue('menu-del-pie')
    await vista.find('form').trigger('submit')
    await flushPromises()
    expect(m.crearMenu).toHaveBeenCalledWith('sitio-1', expect.objectContaining({ clave: 'menu-del-pie', nombre: 'Menú del pie', ubicacion: 'principal', maxima_profundidad: 3 }))
    expect(toast.success).toHaveBeenCalledWith('Menú creado.')
  })

  it('muestra junto al campo el error de clave repetida del servidor', async () => {
    m.crearMenu.mockRejectedValue(error422({ clave: ['Ya existe un menú con esa clave en el sitio.'] }))
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo menú').trigger('click')
    await vista.find('input').setValue('Menú')
    await vista.findAll('input')[1]!.setValue('repetida')
    await vista.find('form').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Ya existe un menú con esa clave en el sitio.')
    expect(toast.error).not.toHaveBeenCalled()
  })
})

describe('ítems', () => {
  it('agrega un ítem con dirección y recarga el menú', async () => {
    m.agregarItemDeMenu.mockResolvedValue(item('c'))
    montar()
    const vista = await abrirMenuElegido()
    await boton(vista, 'Agregar un ítem').trigger('click')
    const formulario = vista.find('form[aria-label="Agregar un ítem"]')
    await formulario.find('input').setValue('Normativa')
    await formulario.findAll('input')[1]!.setValue('/normativa')
    await formulario.trigger('submit')
    await flushPromises()
    expect(m.agregarItemDeMenu).toHaveBeenCalledWith('m1', expect.objectContaining({ etiqueta: 'Normativa', url_externa: '/normativa', padre_uuid: null, target: '_self' }))
    expect(toast.success).toHaveBeenCalledWith('Ítem agregado.')
    expect(m.verMenu).toHaveBeenCalledTimes(2)
  })

  it('«Agregar dentro» deja el ítem elegido como padre', async () => {
    m.agregarItemDeMenu.mockResolvedValue(item('c'))
    m.verMenu.mockResolvedValue(menu('m1', { maxima_profundidad: 3, items: [item('a')] }))
    montar()
    const vista = await abrirMenuElegido()
    await botonPorEtiqueta(vista, 'Agregar dentro de Ítem a').trigger('click')
    const formulario = vista.find('form[aria-label="Agregar un ítem"]')
    await formulario.find('input').setValue('Hijo')
    await formulario.findAll('input')[1]!.setValue('/hijo')
    await formulario.trigger('submit')
    await flushPromises()
    expect(m.agregarItemDeMenu).toHaveBeenCalledWith('m1', expect.objectContaining({ padre_uuid: 'a' }))
  })

  it('no ofrece «Agregar dentro» en el último nivel', async () => {
    montar()
    const vista = await abrirMenuElegido()
    expect(botonPorEtiqueta(vista, 'Agregar dentro de Ítem a')).toBeTruthy()
    expect(botonPorEtiqueta(vista, 'Agregar dentro de Ítem b')).toBeUndefined()
  })

  it('el error de posición ocupada del servidor sale junto al campo', async () => {
    m.agregarItemDeMenu.mockRejectedValue(error422({ orden: ['Ya hay otro ítem en esa posición.'] }))
    montar()
    const vista = await abrirMenuElegido()
    await boton(vista, 'Agregar un ítem').trigger('click')
    const formulario = vista.find('form[aria-label="Agregar un ítem"]')
    await formulario.find('input').setValue('X')
    await formulario.findAll('input')[1]!.setValue('/x')
    await formulario.trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Ya hay otro ítem en esa posición.')
  })

  it('retira un ítem tras confirmar', async () => {
    m.eliminarItemDeMenu.mockResolvedValue(undefined)
    montar()
    const vista = await abrirMenuElegido()
    await botonPorEtiqueta(vista, 'Retirar el ítem Ítem b').trigger('click')
    await flushPromises()
    const confirmar = [...document.body.querySelectorAll('button')].find((b) => b.textContent?.trim() === 'Sí, retirar')!
    confirmar.click()
    await flushPromises()
    expect(m.eliminarItemDeMenu).toHaveBeenCalledWith('b')
    expect(toast.success).toHaveBeenCalledWith('Ítem retirado del menú.')
  })

  it('si el ítem tiene hijos, el mensaje del servidor sale en el diálogo', async () => {
    m.eliminarItemDeMenu.mockRejectedValue(error422({ item: ['El ítem tiene hijos: muévalos o retírelos antes.'] }))
    montar()
    const vista = await abrirMenuElegido()
    await botonPorEtiqueta(vista, 'Retirar el ítem Ítem a').trigger('click')
    await flushPromises()
    const confirmar = [...document.body.querySelectorAll('button')].find((b) => b.textContent?.trim() === 'Sí, retirar')!
    confirmar.click()
    await flushPromises()
    expect(document.body.textContent).toContain('El ítem tiene hijos: muévalos o retírelos antes.')
  })
})

describe('permisos', () => {
  it('con solo «ver» no hay botones de crear, editar ni retirar', async () => {
    conSesion(['menus.ver'])
    montar()
    const vista = await abrirMenuElegido()
    expect(vista.findAll('button').map((b) => b.text())).not.toEqual(expect.arrayContaining(['Nuevo menú', 'Agregar un ítem']))
    expect(vista.findAll('button').some((b) => b.attributes('aria-label')?.startsWith('Retirar el ítem'))).toBe(false)
    expect(vista.findAll('button').some((b) => b.attributes('aria-label')?.startsWith('Editar'))).toBe(false)
  })
})
