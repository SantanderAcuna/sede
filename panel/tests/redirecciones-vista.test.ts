/**
 * F7.6c · Pantalla de redirecciones del sitio con la API simulada.
 *
 * Se comprueba lo que vive quien edita: la lista y los filtros, el alta con su validación, el mensaje del servidor, la
 * edición, apagar y encender, eliminar con confirmación y que sin permisos no haya botones.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/redirecciones', () => ({
  listarRedirecciones: vi.fn(),
  crearRedireccion: vi.fn(),
  actualizarRedireccion: vi.fn(),
  eliminarRedireccion: vi.fn(),
}))
vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { toast } from 'vue3-toastify'
import * as api from '../src/api/redirecciones'
import type { RedireccionAdmin } from '../src/api/redirecciones'
import * as cms from '../src/api/cms'
import RedireccionesListaView from '../src/views/admin/contenido/RedireccionesListaView.vue'
import { conSesion } from './ayudas/sesion'

const a = vi.mocked(api)
const c = vi.mocked(cms)

const redireccion = (uuid: string, extra: Partial<RedireccionAdmin> = {}): RedireccionAdmin => ({
  uuid,
  type: 'redireccion',
  tipo: { codigo: '301', nombre: 'Redirección permanente (301)' },
  origen: `/viejo-${uuid}`,
  destino: `/nuevo-${uuid}`,
  es_activa: true,
  created_at: null,
  updated_at: null,
  ...extra,
})
const pagina = (datos: RedireccionAdmin[], ultima = 1) => ({ data: datos, meta: { current_page: 1, from: 1, last_page: ultima, path: '/x', per_page: 15, to: datos.length, total: datos.length } })
const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

let vistaActual: ReturnType<typeof montar> | undefined
function montar() {
  vistaActual = mount(RedireccionesListaView, { attachTo: document.body })
  return vistaActual
}
async function listo() {
  await flushPromises()
  return vistaActual!
}
const boton = (vista: ReturnType<typeof montar>, texto: string) => vista.findAll('button').find((b) => b.text() === texto)!

beforeEach(() => {
  Object.values(a).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  Object.values(c).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
  conSesion(['redirecciones.ver', 'redirecciones.crear', 'redirecciones.editar', 'redirecciones.eliminar'])
  c.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', es_micrositio: false }] as never)
  a.listarRedirecciones.mockResolvedValue(pagina([redireccion('a1'), redireccion('a2', { tipo: { codigo: '410', nombre: 'Contenido eliminado (410)' }, destino: '', es_activa: false })]))
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('lista', () => {
  it('muestra origen, destino, tipo y estado; una 410 dice que no tiene destino', async () => {
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('/viejo-a1')
    expect(vista.text()).toContain('/nuevo-a1')
    expect(vista.text()).toContain('Sin destino (contenido eliminado)')
    expect(vista.text()).toContain('Apagada')
    expect(a.listarRedirecciones).toHaveBeenCalledWith('sitio-1', { q: '', tipo: '', activa: '', pagina: 1, porPagina: 15 })
  })

  it('los filtros vuelven a pedir la lista desde la primera página', async () => {
    montar()
    const vista = await listo()
    await vista.get('#redirecciones-tipo').setValue('410')
    await flushPromises()
    expect(a.listarRedirecciones).toHaveBeenLastCalledWith('sitio-1', { q: '', tipo: '410', activa: '', pagina: 1, porPagina: 15 })
    await vista.get('#redirecciones-activa').setValue('0')
    await vista.get('#redirecciones-buscar').setValue(' viejo ')
    await vista.get('form[role=search]').trigger('submit')
    await flushPromises()
    expect(a.listarRedirecciones).toHaveBeenLastCalledWith('sitio-1', { q: 'viejo', tipo: '410', activa: '0', pagina: 1, porPagina: 15 })
  })

  it('sin redirecciones lo dice, y con filtros sugiere cambiarlos', async () => {
    a.listarRedirecciones.mockResolvedValue(pagina([]))
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Aún no hay redirecciones')
    await vista.get('#redirecciones-tipo').setValue('302')
    await flushPromises()
    expect(vista.text()).toContain('Ninguna redirección coincide')
  })

  it('un fallo al cargar lo dice y permite reintentar', async () => {
    a.listarRedirecciones.mockRejectedValueOnce(new Error('caído'))
    montar()
    const vista = await listo()
    expect(vista.get('[role=alert]').text()).toContain('No se pudieron cargar las redirecciones')
    await boton(vista, 'Reintentar').trigger('click')
    await flushPromises()
    expect(vista.text()).toContain('/viejo-a1')
  })
})

describe('alta y edición', () => {
  it('un formulario vacío no llama al servidor y señala los campos', async () => {
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva redirección').trigger('click')
    await vista.get('form[aria-label="Nueva redirección"]').trigger('submit')
    await flushPromises()
    expect(a.crearRedireccion).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Escriba la dirección que se redirige.')
    expect(vista.text()).toContain('Escriba a dónde se redirige.')
  })

  it('crea la redirección con su cuerpo y recarga la lista', async () => {
    a.crearRedireccion.mockResolvedValue(redireccion('a9'))
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva redirección').trigger('click')
    await vista.get('input[placeholder="/pagina-vieja"]').setValue('/pagina-vieja')
    await vista.get('input[placeholder="/pagina-nueva o https://…"]').setValue('/pagina-nueva')
    await vista.get('form[aria-label="Nueva redirección"]').trigger('submit')
    await flushPromises()
    expect(a.crearRedireccion).toHaveBeenCalledWith('sitio-1', { tipo: '301', origen: '/pagina-vieja', destino: '/pagina-nueva', es_activa: true })
    expect(toast.success).toHaveBeenCalledWith('Redirección creada.')
    expect(a.listarRedirecciones).toHaveBeenCalledTimes(2)
  })

  it('al elegir 410 desaparece el destino y no se envía', async () => {
    a.crearRedireccion.mockResolvedValue(redireccion('a9'))
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva redirección').trigger('click')
    await vista.get('#redireccion-tipo').setValue('410')
    expect(vista.find('input[placeholder="/pagina-nueva o https://…"]').exists()).toBe(false)
    await vista.get('input[placeholder="/pagina-vieja"]').setValue('/eliminada')
    await vista.get('form[aria-label="Nueva redirección"]').trigger('submit')
    await flushPromises()
    expect(a.crearRedireccion).toHaveBeenCalledWith('sitio-1', { tipo: '410', origen: '/eliminada', destino: null, es_activa: true })
  })

  it('muestra el mensaje del servidor junto al campo y deja el formulario abierto', async () => {
    a.crearRedireccion.mockRejectedValue(error422({ destino: ['Ese destino lleva de vuelta al origen: la redirección formaría un ciclo.'] }))
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva redirección').trigger('click')
    await vista.get('input[placeholder="/pagina-vieja"]').setValue('/a')
    await vista.get('input[placeholder="/pagina-nueva o https://…"]').setValue('/b')
    await vista.get('form[aria-label="Nueva redirección"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('formaría un ciclo')
    expect(vista.find('form[aria-label="Nueva redirección"]').exists()).toBe(true)
  })

  it('edita una existente con sus datos y la guarda', async () => {
    a.actualizarRedireccion.mockResolvedValue(redireccion('a1'))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Editar la redirección de /viejo-a1"]').trigger('click')
    expect((vista.get('input[placeholder="/pagina-vieja"]').element as HTMLInputElement).value).toBe('/viejo-a1')
    await vista.get('input[placeholder="/pagina-nueva o https://…"]').setValue('/mejor')
    await vista.get('form[aria-label="Editar redirección"]').trigger('submit')
    await flushPromises()
    expect(a.actualizarRedireccion).toHaveBeenCalledWith('a1', { tipo: '301', origen: '/viejo-a1', destino: '/mejor', es_activa: true })
    expect(toast.success).toHaveBeenCalledWith('Redirección guardada.')
  })
})

describe('apagar, encender y eliminar', () => {
  it('apaga una activa y enciende una apagada con un solo cambio', async () => {
    a.actualizarRedireccion.mockResolvedValue(redireccion('a1'))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Apagar la redirección de /viejo-a1"]').trigger('click')
    await flushPromises()
    expect(a.actualizarRedireccion).toHaveBeenLastCalledWith('a1', { es_activa: false })
    expect(toast.success).toHaveBeenCalledWith('Redirección apagada.')
    await vista.get('button[aria-label="Encender la redirección de /viejo-a2"]').trigger('click')
    await flushPromises()
    expect(a.actualizarRedireccion).toHaveBeenLastCalledWith('a2', { es_activa: true })
  })

  it('pide confirmación y no elimina al cancelar; al confirmar elimina y recarga', async () => {
    a.eliminarRedireccion.mockResolvedValue(undefined)
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Eliminar la redirección de /viejo-a1"]').trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('¿Eliminar esta redirección?')
    expect(a.eliminarRedireccion).not.toHaveBeenCalled()
    Array.from(document.body.querySelectorAll('button'))
      .find((b) => b.textContent?.includes('Sí, eliminar'))!
      .click()
    await flushPromises()
    expect(a.eliminarRedireccion).toHaveBeenCalledWith('a1')
    expect(toast.success).toHaveBeenCalledWith('Redirección eliminada.')
  })
})

describe('permisos', () => {
  it('con solo «ver» no hay botones de acción ni de alta', async () => {
    conSesion(['redirecciones.ver'])
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('/viejo-a1')
    expect(vista.findAll('button').map((b) => b.text())).not.toContain('Nueva redirección')
    for (const prefijo of ['Editar', 'Apagar', 'Encender', 'Eliminar']) expect(vista.find(`button[aria-label^="${prefijo}"]`).exists()).toBe(false)
  })

  it('sin «eliminar» pero con «editar» se puede apagar y no eliminar', async () => {
    conSesion(['redirecciones.ver', 'redirecciones.editar'])
    montar()
    const vista = await listo()
    expect(vista.find('button[aria-label^="Apagar"]').exists()).toBe(true)
    expect(vista.find('button[aria-label^="Eliminar"]').exists()).toBe(false)
  })
})
