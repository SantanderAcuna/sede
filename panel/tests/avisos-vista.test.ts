/**
 * F7.6b · Pantalla de avisos del sitio con la API simulada.
 *
 * Se comprueba lo que vive quien edita: la lista y el filtro, el alta con su validación, la edición, el retiro con
 * motivo, la reactivación y que sin permisos no haya botones.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/avisos', () => ({
  listarAvisos: vi.fn(),
  crearAviso: vi.fn(),
  actualizarAviso: vi.fn(),
  retirarAviso: vi.fn(),
  reactivarAviso: vi.fn(),
}))
vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn(), obtenerCatalogosDeBloques: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { toast } from 'vue3-toastify'
import * as avisosApi from '../src/api/avisos'
import type { AvisoAdmin } from '../src/api/avisos'
import * as cms from '../src/api/cms'
import AvisosListaView from '../src/views/admin/contenido/AvisosListaView.vue'
import { conSesion } from './ayudas/sesion'

const a = vi.mocked(avisosApi)
const c = vi.mocked(cms)

const aviso = (uuid: string, extra: Partial<AvisoAdmin> = {}): AvisoAdmin => ({
  uuid,
  type: 'aviso',
  tipo: { codigo: 'informacion', nombre: 'Información' },
  mensaje: `Mensaje ${uuid}`,
  url_destino: null,
  ubicacion: 'cabecera',
  vigente_desde: null,
  vigente_hasta: null,
  es_visible: true,
  estado: 'vigente',
  fecha_publicacion: null,
  retirado_en: null,
  motivo_retiro: null,
  created_at: null,
  updated_at: null,
  ...extra,
})
const pagina = (datos: AvisoAdmin[], ultima = 1) => ({ data: datos, meta: { current_page: 1, from: 1, last_page: ultima, path: '/x', per_page: 15, to: datos.length, total: datos.length } })
const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

let vistaActual: ReturnType<typeof montar> | undefined
function montar() {
  vistaActual = mount(AvisosListaView, { attachTo: document.body })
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
  conSesion(['avisos.ver', 'avisos.crear', 'avisos.editar', 'avisos.publicar'])
  c.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', es_micrositio: false }] as never)
  c.obtenerCatalogosDeBloques.mockResolvedValue({
    tipos_aviso: [
      { codigo: 'informacion', nombre: 'Información' },
      { codigo: 'urgente', nombre: 'Urgente' },
    ],
  } as never)
  a.listarAvisos.mockResolvedValue(pagina([aviso('a1'), aviso('a2', { estado: 'retirado', motivo_retiro: 'Ya no aplica' })]))
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('lista', () => {
  it('muestra los avisos con su estado y el motivo del retiro', async () => {
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Mensaje a1')
    expect(vista.text()).toContain('Retirado')
    expect(vista.text()).toContain('Motivo del retiro: Ya no aplica')
    expect(a.listarAvisos).toHaveBeenCalledWith('sitio-1', { estado: '', pagina: 1, porPagina: 15 })
  })

  it('el filtro vuelve a pedir la lista con el estado y empieza en la primera página', async () => {
    montar()
    const vista = await listo()
    await vista.get('#avisos-estado').setValue('vencido')
    await flushPromises()
    expect(a.listarAvisos).toHaveBeenLastCalledWith('sitio-1', { estado: 'vencido', pagina: 1, porPagina: 15 })
  })

  it('sin avisos lo dice y con filtro sugiere probar otro estado', async () => {
    a.listarAvisos.mockResolvedValue(pagina([]))
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Aún no hay avisos')
    await vista.get('#avisos-estado').setValue('oculto')
    await flushPromises()
    expect(vista.text()).toContain('Ningún aviso en ese estado')
  })

  it('un fallo al cargar lo dice y permite reintentar', async () => {
    a.listarAvisos.mockRejectedValueOnce(new Error('caído'))
    montar()
    const vista = await listo()
    expect(vista.get('[role=alert]').text()).toContain('No se pudieron cargar los avisos')
    await boton(vista, 'Reintentar').trigger('click')
    await flushPromises()
    expect(vista.text()).toContain('Mensaje a1')
  })

  it('sin un sitio dice que aún no hay uno', async () => {
    c.listarSitios.mockResolvedValue([])
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Aún no hay un sitio')
  })
})

describe('alta y edición', () => {
  it('un formulario vacío no llama al servidor y señala los campos', async () => {
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo aviso').trigger('click')
    await vista.get('form[aria-label="Nuevo aviso"]').trigger('submit')
    await flushPromises()
    expect(a.crearAviso).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Elija el tipo de aviso.')
    expect(vista.text()).toContain('Escriba el mensaje del aviso.')
  })

  it('crea el aviso con su cuerpo, cierra el formulario y recarga la lista', async () => {
    a.crearAviso.mockResolvedValue(aviso('a9'))
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo aviso').trigger('click')
    await vista.get('#aviso-tipo').setValue('urgente')
    await vista.get('textarea').setValue('  Cierre por obras  ')
    await vista.get('form[aria-label="Nuevo aviso"]').trigger('submit')
    await flushPromises()
    expect(a.crearAviso).toHaveBeenCalledWith('sitio-1', {
      tipo: 'urgente',
      mensaje: 'Cierre por obras',
      url_destino: null,
      ubicacion: 'cabecera',
      vigente_desde: null,
      vigente_hasta: null,
      es_visible: true,
    })
    expect(toast.success).toHaveBeenCalledWith('Aviso creado.')
    expect(vista.find('form[aria-label="Nuevo aviso"]').exists()).toBe(false)
    expect(a.listarAvisos).toHaveBeenCalledTimes(2)
  })

  it('muestra el mensaje del servidor junto al campo y deja el formulario abierto', async () => {
    a.crearAviso.mockRejectedValue(error422({ url_destino: ['Escriba una dirección completa (https://…) o una ruta del sitio que empiece por «/».'] }))
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo aviso').trigger('click')
    await vista.get('#aviso-tipo').setValue('informacion')
    await vista.get('textarea').setValue('Hola')
    await vista.get('form[aria-label="Nuevo aviso"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('una ruta del sitio')
    expect(vista.find('form[aria-label="Nuevo aviso"]').exists()).toBe(true)
  })

  it('edita un aviso existente con sus datos y lo guarda', async () => {
    a.actualizarAviso.mockResolvedValue(aviso('a1'))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Editar el aviso: Mensaje a1"]').trigger('click')
    expect((vista.get('textarea').element as HTMLTextAreaElement).value).toBe('Mensaje a1')
    await vista.get('textarea').setValue('Mensaje nuevo')
    await vista.get('form[aria-label="Editar aviso"]').trigger('submit')
    await flushPromises()
    expect(a.actualizarAviso).toHaveBeenCalledWith('a1', expect.objectContaining({ mensaje: 'Mensaje nuevo', tipo: 'informacion' }))
    expect(toast.success).toHaveBeenCalledWith('Aviso guardado.')
  })

  it('un aviso retirado no ofrece «Editar»', async () => {
    montar()
    const vista = await listo()
    expect(vista.find('button[aria-label="Editar el aviso: Mensaje a2"]').exists()).toBe(false)
    expect(vista.find('button[aria-label="Reactivar el aviso: Mensaje a2"]').exists()).toBe(true)
  })
})

describe('retirar y reactivar', () => {
  it('el retiro exige motivo y no llama al servidor sin él', async () => {
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Retirar el aviso: Mensaje a1"]').trigger('click')
    await flushPromises()
    const confirmar = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Sí, retirar'))!
    confirmar.click()
    await flushPromises()
    expect(a.retirarAviso).not.toHaveBeenCalled()
    expect(document.body.textContent).toContain('Escriba el motivo del retiro.')
  })

  it('con motivo retira el aviso y recarga la lista', async () => {
    a.retirarAviso.mockResolvedValue(aviso('a1', { estado: 'retirado' }))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Retirar el aviso: Mensaje a1"]').trigger('click')
    await flushPromises()
    const campo = document.body.querySelector('textarea') as HTMLTextAreaElement
    campo.value = ' Se publicó por error '
    campo.dispatchEvent(new Event('input'))
    await flushPromises()
    Array.from(document.body.querySelectorAll('button'))
      .find((b) => b.textContent?.includes('Sí, retirar'))!
      .click()
    await flushPromises()
    expect(a.retirarAviso).toHaveBeenCalledWith('a1', 'Se publicó por error')
    expect(toast.success).toHaveBeenCalledWith('Aviso retirado.')
  })

  it('reactiva un aviso retirado', async () => {
    a.reactivarAviso.mockResolvedValue(aviso('a2'))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Reactivar el aviso: Mensaje a2"]').trigger('click')
    await flushPromises()
    expect(a.reactivarAviso).toHaveBeenCalledWith('a2')
    expect(toast.success).toHaveBeenCalledWith('Aviso reactivado.')
  })
})

describe('permisos', () => {
  it('con solo «ver» no hay botones de acción ni de alta', async () => {
    conSesion(['avisos.ver'])
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Mensaje a1')
    expect(vista.findAll('button').map((b) => b.text())).not.toContain('Nuevo aviso')
    expect(vista.find('button[aria-label^="Editar"]').exists()).toBe(false)
    expect(vista.find('button[aria-label^="Retirar"]').exists()).toBe(false)
    expect(vista.find('button[aria-label^="Reactivar"]').exists()).toBe(false)
  })

  it('si el catálogo no se puede leer usa los tipos sembrados', async () => {
    c.obtenerCatalogosDeBloques.mockRejectedValue(new Error('403'))
    montar()
    const vista = await listo()
    await boton(vista, 'Nuevo aviso').trigger('click')
    expect(vista.findAll('#aviso-tipo option').map((o) => o.text())).toEqual(['Seleccione…', 'Información', 'Advertencia', 'Urgente', 'Mantenimiento'])
  })
})
