/**
 * F7.6a · Los roles editoriales de una persona, con la API simulada.
 *
 * Se comprueba lo que vive quien administra: la lista de lo otorgado, el alta con su validación y el mensaje del
 * servidor, la revocación con confirmación y que sin permisos no haya botones ni se pidan las páginas.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/usuarios', () => ({
  listarRolesEditoriales: vi.fn(),
  listarSeccionesEditoriales: vi.fn(),
  otorgarSeccionEditorial: vi.fn(),
  revocarSeccionEditorial: vi.fn(),
}))
vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn(), listarPaginas: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { toast } from 'vue3-toastify'
import * as cms from '../src/api/cms'
import * as api from '../src/api/usuarios'
import type { SeccionEditorial } from '../src/api/usuarios'
import SeccionesEditorialesDeUsuario from '../src/views/admin/usuarios/SeccionesEditorialesDeUsuario.vue'
import { conSesion } from './ayudas/sesion'

const a = vi.mocked(api)
const c = vi.mocked(cms)

const ROLES = [{ codigo: 'editor', nombre: 'Editor' }, { codigo: 'revisor', nombre: 'Revisor' }]
const seccion = (id: number, rol: string): SeccionEditorial => ({
  id, type: 'seccion_editorial', pagina: { uuid: 'p1', clave: 'alcaldia' }, rol: { codigo: rol, nombre: rol === 'editor' ? 'Editor' : 'Revisor' }, otorgado_en: null, otorgado_por: 'Admin',
})

let vistaActual: ReturnType<typeof montar> | undefined
function montar(puedeEditar = true) {
  vistaActual = mount(SeccionesEditorialesDeUsuario, { attachTo: document.body, props: { usuarioUuid: 'u1', puedeEditar } })
  return vistaActual
}
async function listo() {
  await flushPromises()
  return vistaActual!
}

beforeEach(() => {
  Object.values(a).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  Object.values(c).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
  conSesion(['usuarios.ver', 'usuarios.editar', 'paginas.ver'])
  a.listarRolesEditoriales.mockResolvedValue(ROLES)
  a.listarSeccionesEditoriales.mockResolvedValue([seccion(1, 'editor')])
  c.listarSitios.mockResolvedValue([{ uuid: 'sitio-1' }] as never)
  c.listarPaginas.mockResolvedValue([{ uuid: 'p1', clave: 'alcaldia', version_actual: { titulo: 'Alcaldía' } }, { uuid: 'p2', clave: 'tramites', version_actual: null }] as never)
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

describe('lista', () => {
  it('muestra lo otorgado con el nombre de la sección y quién lo dio', async () => {
    const vista = await (montar(), listo())
    expect(vista.text()).toContain('Alcaldía (alcaldia)')
    expect(vista.text()).toContain('Editor · otorgado por Admin')
  })

  it('sin roles dice que no tiene ninguno', async () => {
    a.listarSeccionesEditoriales.mockResolvedValue([])
    const vista = await (montar(), listo())
    expect(vista.text()).toContain('no tiene ningún rol editorial')
  })

  it('un fallo al cargar lo dice y permite reintentar', async () => {
    a.listarSeccionesEditoriales.mockRejectedValueOnce(new Error('caído'))
    const vista = await (montar(), listo())
    expect(vista.get('[role=alert]').text()).toContain('No se pudieron cargar los roles editoriales')
    await vista.findAll('button').find((b) => b.text() === 'Reintentar')!.trigger('click')
    await flushPromises()
    expect(vista.text()).toContain('Alcaldía (alcaldia)')
  })
})

describe('otorgar', () => {
  it('sin elegir nada no llama al servidor y señala los campos', async () => {
    const vista = await (montar(), listo())
    await vista.get('form[aria-label="Otorgar un rol editorial"]').trigger('submit')
    await flushPromises()
    expect(a.otorgarSeccionEditorial).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Elija la sección.')
    expect(vista.text()).toContain('Elija el rol editorial.')
  })

  it('un rol que ya tiene no se envía', async () => {
    const vista = await (montar(), listo())
    await vista.get('#seccion-pagina').setValue('p1')
    await vista.get('#seccion-rol').setValue('editor')
    await vista.get('form[aria-label="Otorgar un rol editorial"]').trigger('submit')
    expect(a.otorgarSeccionEditorial).not.toHaveBeenCalled()
    expect(vista.text()).toContain('ya tiene ese rol')
  })

  it('otorga, recarga la lista y limpia el formulario', async () => {
    a.otorgarSeccionEditorial.mockResolvedValue(seccion(2, 'revisor'))
    const vista = await (montar(), listo())
    a.listarSeccionesEditoriales.mockResolvedValue([seccion(1, 'editor'), seccion(2, 'revisor')])
    await vista.get('#seccion-pagina').setValue('p1')
    await vista.get('#seccion-rol').setValue('revisor')
    await vista.get('form[aria-label="Otorgar un rol editorial"]').trigger('submit')
    await flushPromises()
    expect(a.otorgarSeccionEditorial).toHaveBeenCalledWith('u1', 'p1', 'revisor')
    expect(toast.success).toHaveBeenCalledWith('Rol editorial otorgado.')
    expect(vista.text()).toContain('Revisor · otorgado por Admin')
    expect((vista.get('#seccion-rol').element as HTMLSelectElement).value).toBe('')
  })

  it('muestra el mensaje del servidor junto al campo', async () => {
    a.otorgarSeccionEditorial.mockRejectedValue(error422({ pagina_uuid: ['Solo un administrador de contenido de la sección puede otorgar roles en ella.'] }))
    const vista = await (montar(), listo())
    await vista.get('#seccion-pagina').setValue('p2')
    await vista.get('#seccion-rol').setValue('editor')
    await vista.get('form[aria-label="Otorgar un rol editorial"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Solo un administrador de contenido de la sección')
  })
})

describe('revocar', () => {
  it('pide confirmación y no revoca al cancelar', async () => {
    const vista = await (montar(), listo())
    await vista.get('button[aria-label^="Revocar Editor"]').trigger('click')
    expect(document.body.textContent).toContain('¿Revocar este rol editorial?')
    expect(a.revocarSeccionEditorial).not.toHaveBeenCalled()
  })

  it('al confirmar revoca y recarga la lista', async () => {
    a.revocarSeccionEditorial.mockResolvedValue(undefined)
    const vista = await (montar(), listo())
    a.listarSeccionesEditoriales.mockResolvedValue([])
    await vista.get('button[aria-label^="Revocar Editor"]').trigger('click')
    await flushPromises()
    const confirmar = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Sí, revocar'))!
    confirmar.click()
    await flushPromises()
    expect(a.revocarSeccionEditorial).toHaveBeenCalledWith('u1', 1)
    expect(toast.success).toHaveBeenCalledWith('Rol editorial revocado.')
    expect(vista.text()).toContain('no tiene ningún rol editorial')
  })
})

describe('permisos', () => {
  it('sin poder editar ve la lista pero no hay botones ni formulario', async () => {
    const vista = await (montar(false), listo())
    expect(vista.text()).toContain('Alcaldía (alcaldia)')
    expect(vista.findAll('button')).toHaveLength(0)
    expect(vista.find('form').exists()).toBe(false)
  })

  it('sin ver las páginas no las pide y lo dice', async () => {
    conSesion(['usuarios.ver', 'usuarios.editar'])
    const vista = await (montar(), listo())
    expect(c.listarSitios).not.toHaveBeenCalled()
    expect(vista.text()).toContain('necesita el permiso «Ver» en Páginas del sitio')
    expect(vista.find('#seccion-pagina').exists()).toBe(false)
  })
})
