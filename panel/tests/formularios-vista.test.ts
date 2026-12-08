/**
 * F7.6d · Pantallas de formularios del sitio con la API simulada: la lista y el editor de campos.
 *
 * Los formularios se construyen con TanStack Form y Zod de verdad (no se simulan): se prueba que el esquema bloquee el envío
 * con mensajes junto a cada campo, que el cuerpo sea el esperado, que el servidor pueda rechazar y que sin permisos no
 * haya botones.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('../src/api/formularios', () => ({
  listarFormularios: vi.fn(),
  obtenerFormulario: vi.fn(),
  crearFormulario: vi.fn(),
  actualizarFormulario: vi.fn(),
  agregarCampo: vi.fn(),
  actualizarCampo: vi.fn(),
  quitarCampo: vi.fn(),
  ordenarCampos: vi.fn(),
}))
vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { toast } from 'vue3-toastify'
import * as api from '../src/api/formularios'
import type { CampoAdmin, FormularioAdmin } from '../src/api/formularios'
import * as cms from '../src/api/cms'
import FormularioEditorView from '../src/views/admin/contenido/FormularioEditorView.vue'
import FormulariosListaView from '../src/views/admin/contenido/FormulariosListaView.vue'
import { conSesion } from './ayudas/sesion'

const a = vi.mocked(api)
const c = vi.mocked(cms)

const UUID = '33333333-3333-4333-8333-333333333333'
const formulario = (uuid: string, extra: Partial<FormularioAdmin> = {}): FormularioAdmin => ({
  uuid,
  type: 'formulario',
  clave: `clave-${uuid}`,
  nombre: `Formulario ${uuid}`,
  accion: '/api/v1/contacto',
  metodo: 'POST',
  mensaje_exito: 'Gracias.',
  mensaje_error: 'Falló.',
  activo: true,
  total_campos: 2,
  created_at: null,
  updated_at: null,
  ...extra,
})
const campo = (id: number, extra: Partial<CampoAdmin> = {}): CampoAdmin => ({
  id,
  type: 'campo_formulario',
  tipo: { codigo: 'texto', nombre: 'Texto corto' },
  nombre: `campo${id}`,
  etiqueta: `Campo ${id}`,
  ayuda: null,
  requerido: false,
  orden: id,
  patron_validacion: null,
  mensaje_error: null,
  valor_defecto: null,
  opciones: [],
  ...extra,
})
const pagina = (datos: FormularioAdmin[]) => ({ data: datos, meta: { current_page: 1, from: 1, last_page: 1, path: '/x', per_page: 15, to: datos.length, total: datos.length } })
const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

function enrutador() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/formularios', name: 'panel.formularios', component: { template: '<i/>' } },
      { path: '/formularios/:uuid', name: 'panel.formularios.editar', component: { template: '<i/>' } },
    ],
  })
}

let vistaActual: ReturnType<typeof mount> | undefined
async function montar(componente: typeof FormulariosListaView | typeof FormularioEditorView, ruta = '/formularios') {
  const router = enrutador()
  await router.push(ruta)
  await router.isReady()
  vistaActual = mount(componente, { attachTo: document.body, global: { plugins: [router] } })
  await flushPromises()
  return vistaActual
}
const boton = (vista: ReturnType<typeof mount>, texto: string) => vista.findAll('button').find((b) => b.text() === texto)!
const escribir = async (vista: ReturnType<typeof mount>, etiqueta: string, valor: string) => {
  const entrada = vista.findAll('label').find((l) => l.text().startsWith(etiqueta))
  const id = entrada?.attributes('for') ?? ''
  await vista.get(`#${CSS.escape(id)}`).setValue(valor)
}

beforeEach(() => {
  Object.values(a).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  Object.values(c).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
  conSesion(['formularios.ver', 'formularios.crear', 'formularios.editar'])
  c.listarSitios.mockResolvedValue([{ uuid: 'sitio-1', es_micrositio: false }] as never)
  a.listarFormularios.mockResolvedValue(pagina([formulario('a1'), formulario('a2', { activo: false, total_campos: 1 })]))
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('lista', () => {
  it('muestra nombre, clave, campos, ruta y estado', async () => {
    const vista = await montar(FormulariosListaView)
    expect(vista.text()).toContain('Formulario a1')
    expect(vista.text()).toContain('clave-a1 · 2 campos')
    expect(vista.text()).toContain('clave-a2 · 1 campo')
    expect(vista.text()).toContain('Desactivado')
    expect(a.listarFormularios).toHaveBeenCalledWith('sitio-1', { q: '', activo: '', pagina: 1, porPagina: 15 })
  })

  it('el filtro de estado vuelve a pedir la lista', async () => {
    const vista = await montar(FormulariosListaView)
    await vista.get('#formularios-activo').setValue('0')
    await flushPromises()
    expect(a.listarFormularios).toHaveBeenLastCalledWith('sitio-1', { q: '', activo: '0', pagina: 1, porPagina: 15 })
  })

  it('sin formularios lo dice', async () => {
    a.listarFormularios.mockResolvedValue(pagina([]))
    const vista = await montar(FormulariosListaView)
    expect(vista.text()).toContain('Aún no hay formularios')
  })

  it('un fallo al cargar lo dice y permite reintentar', async () => {
    a.listarFormularios.mockRejectedValueOnce(new Error('caído'))
    const vista = await montar(FormulariosListaView)
    expect(vista.get('[role=alert]').text()).toContain('No se pudieron cargar los formularios')
    await boton(vista, 'Reintentar').trigger('click')
    await flushPromises()
    expect(vista.text()).toContain('Formulario a1')
  })
})

describe('alta y edición de los datos (TanStack Form + Zod)', () => {
  it('un formulario vacío no llama al servidor y señala los campos con los mensajes del esquema', async () => {
    const vista = await montar(FormulariosListaView)
    await boton(vista, 'Nuevo formulario').trigger('click')
    await vista.get('form[aria-label="Nuevo formulario"]').trigger('submit')
    await flushPromises()
    expect(a.crearFormulario).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Escriba la clave del formulario.')
    expect(vista.text()).toContain('Escriba el nombre del formulario.')
    expect(vista.text()).toContain('Escriba la ruta a la que se envía el formulario.')
  })

  it('una acción de otro dominio la rechaza el esquema antes de enviar', async () => {
    const vista = await montar(FormulariosListaView)
    await boton(vista, 'Nuevo formulario').trigger('click')
    await escribir(vista, 'Clave', 'contacto')
    await escribir(vista, 'Nombre', 'Contacto')
    await escribir(vista, 'Ruta a la que se envía', 'https://otro.sitio/enviar')
    await escribir(vista, 'Mensaje cuando se envía bien', 'Gracias.')
    await escribir(vista, 'Mensaje cuando falla el envío', 'Falló.')
    await vista.get('form[aria-label="Nuevo formulario"]').trigger('submit')
    await flushPromises()
    expect(a.crearFormulario).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Debe ser una ruta propia del sitio')
  })

  it('crea el formulario con su cuerpo y recarga la lista', async () => {
    a.crearFormulario.mockResolvedValue(formulario('a9'))
    const vista = await montar(FormulariosListaView)
    await boton(vista, 'Nuevo formulario').trigger('click')
    await escribir(vista, 'Clave', 'contacto')
    await escribir(vista, 'Nombre', '  Contacto  ')
    await escribir(vista, 'Ruta a la que se envía', '/api/v1/contacto')
    await escribir(vista, 'Mensaje cuando se envía bien', 'Gracias.')
    await escribir(vista, 'Mensaje cuando falla el envío', 'Falló.')
    await vista.get('form[aria-label="Nuevo formulario"]').trigger('submit')
    await flushPromises()
    expect(a.crearFormulario).toHaveBeenCalledWith('sitio-1', {
      clave: 'contacto',
      nombre: 'Contacto',
      accion: '/api/v1/contacto',
      mensaje_exito: 'Gracias.',
      mensaje_error: 'Falló.',
      activo: true,
    })
    expect(toast.success).toHaveBeenCalledWith('Formulario creado.')
    expect(a.listarFormularios).toHaveBeenCalledTimes(2)
  })

  it('muestra el mensaje del servidor junto al campo y deja el formulario abierto', async () => {
    a.crearFormulario.mockRejectedValue(error422({ clave: ['Ya hay un formulario con esa clave en este sitio.'] }))
    const vista = await montar(FormulariosListaView)
    await boton(vista, 'Nuevo formulario').trigger('click')
    await escribir(vista, 'Clave', 'contacto')
    await escribir(vista, 'Nombre', 'Contacto')
    await escribir(vista, 'Ruta a la que se envía', '/api/v1/contacto')
    await escribir(vista, 'Mensaje cuando se envía bien', 'Gracias.')
    await escribir(vista, 'Mensaje cuando falla el envío', 'Falló.')
    await vista.get('form[aria-label="Nuevo formulario"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Ya hay un formulario con esa clave en este sitio.')
    expect(vista.find('form[aria-label="Nuevo formulario"]').exists()).toBe(true)
  })

  it('al editar los datos no hay campo de clave y la clave no viaja', async () => {
    a.actualizarFormulario.mockResolvedValue(formulario('a1'))
    const vista = await montar(FormulariosListaView)
    await vista.get('button[aria-label="Editar los datos de Formulario a1"]').trigger('click')
    expect(vista.findAll('label').some((l) => l.text().startsWith('Clave'))).toBe(false)
    await escribir(vista, 'Nombre', 'Nuevo nombre')
    await vista.get('form[aria-label="Editar los datos del formulario"]').trigger('submit')
    await flushPromises()
    expect(a.actualizarFormulario).toHaveBeenCalledWith('a1', expect.not.objectContaining({ clave: expect.anything() }))
    expect(a.actualizarFormulario).toHaveBeenCalledWith('a1', expect.objectContaining({ nombre: 'Nuevo nombre', activo: true }))
  })

  it('desactiva y activa con un solo cambio', async () => {
    a.actualizarFormulario.mockResolvedValue(formulario('a1'))
    const vista = await montar(FormulariosListaView)
    await vista.get('button[aria-label="Desactivar el formulario Formulario a1"]').trigger('click')
    await flushPromises()
    expect(a.actualizarFormulario).toHaveBeenLastCalledWith('a1', { activo: false })
    await vista.get('button[aria-label="Activar el formulario Formulario a2"]').trigger('click')
    await flushPromises()
    expect(a.actualizarFormulario).toHaveBeenLastCalledWith('a2', { activo: true })
  })

  it('con solo «ver» no hay botones de alta ni de edición pero sí el enlace a los campos', async () => {
    conSesion(['formularios.ver'])
    const vista = await montar(FormulariosListaView)
    expect(vista.findAll('button').map((b) => b.text())).not.toContain('Nuevo formulario')
    expect(vista.find('button[aria-label^="Editar"]').exists()).toBe(false)
    expect(vista.find('button[aria-label^="Desactivar"]').exists()).toBe(false)
    expect(vista.find('a[aria-label^="Ver los campos"]').exists()).toBe(true)
  })
})

describe('editor de campos', () => {
  const detalle = (campos: CampoAdmin[]) => formulario(UUID, { campos, total_campos: campos.length })

  beforeEach(() => {
    a.obtenerFormulario.mockResolvedValue(detalle([campo(1), campo(2, { tipo: { codigo: 'seleccion', nombre: 'Selección' }, requerido: true, opciones: [{ valor: 'a', etiqueta: 'A' }] })]))
  })

  it('muestra los campos con su tipo y detalle', async () => {
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    expect(vista.text()).toContain('Campo 1')
    expect(vista.text()).toContain('Selección única')
    expect(vista.text()).toContain('Obligatorio')
    expect(vista.text()).toContain('1 opción')
    expect(a.obtenerFormulario).toHaveBeenCalledWith(UUID)
  })

  it('sin campos lo dice', async () => {
    a.obtenerFormulario.mockResolvedValue(detalle([]))
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    expect(vista.text()).toContain('Este formulario aún no tiene campos')
  })

  it('un campo vacío no llama al servidor y señala el nombre y la etiqueta', async () => {
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await boton(vista, 'Agregar un campo').trigger('click')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(a.agregarCampo).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Escriba el nombre técnico del campo.')
    expect(vista.text()).toContain('Escriba lo que ve la persona junto al campo.')
  })

  it('una selección sin opciones no se envía y con opciones viaja completa', async () => {
    a.agregarCampo.mockResolvedValue(campo(9))
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await boton(vista, 'Agregar un campo').trigger('click')
    await vista.get('#campo-tipo').setValue('seleccion')
    await escribir(vista, 'Nombre técnico', 'asunto')
    await escribir(vista, 'Etiqueta', 'Asunto')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(a.agregarCampo).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Agregue al menos una opción para la selección.')

    await boton(vista, 'Agregar una opción').trigger('click')
    await escribir(vista, 'Valor de la opción 1', 'queja')
    await escribir(vista, 'Texto de la opción 1', 'Queja')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(a.agregarCampo).toHaveBeenCalledWith(UUID, expect.objectContaining({ tipo: 'seleccion', nombre: 'asunto', etiqueta: 'Asunto', opciones: [{ valor: 'queja', etiqueta: 'Queja' }] }))
    expect(toast.success).toHaveBeenCalledWith('Campo agregado.')
  })

  it('un error de selección sin opciones no bloquea el envío si luego se cambia el tipo', async () => {
    a.agregarCampo.mockResolvedValue(campo(9))
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await boton(vista, 'Agregar un campo').trigger('click')
    await vista.get('#campo-tipo').setValue('seleccion')
    await escribir(vista, 'Nombre técnico', 'asunto')
    await escribir(vista, 'Etiqueta', 'Asunto')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Agregue al menos una opción para la selección.')

    await vista.get('#campo-tipo').setValue('texto')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(a.agregarCampo).toHaveBeenCalledWith(UUID, expect.objectContaining({ tipo: 'texto', nombre: 'asunto', opciones: [] }))
  })

  it('un patrón inseguro lo rechaza el esquema', async () => {
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await boton(vista, 'Agregar un campo').trigger('click')
    await escribir(vista, 'Nombre técnico', 'documento')
    await escribir(vista, 'Etiqueta', 'Documento')
    await escribir(vista, 'Patrón de validación', '(a+)+$')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(a.agregarCampo).not.toHaveBeenCalled()
    expect(vista.text()).toContain('repite grupos que ya se repiten')
  })

  it('muestra el mensaje del servidor junto al campo', async () => {
    a.agregarCampo.mockRejectedValue(error422({ nombre: ['Ya hay un campo con ese nombre en este formulario.'] }))
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await boton(vista, 'Agregar un campo').trigger('click')
    await escribir(vista, 'Nombre técnico', 'campo1')
    await escribir(vista, 'Etiqueta', 'Otro')
    await vista.get('form[aria-label="Nuevo campo"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('Ya hay un campo con ese nombre en este formulario.')
  })

  it('edita un campo existente con sus datos', async () => {
    a.actualizarCampo.mockResolvedValue(campo(1))
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await vista.get('button[aria-label="Editar el campo Campo 1"]').trigger('click')
    await escribir(vista, 'Etiqueta', 'Su nombre')
    await vista.get('form[aria-label="Editar campo"]').trigger('submit')
    await flushPromises()
    expect(a.actualizarCampo).toHaveBeenCalledWith(UUID, 1, expect.objectContaining({ etiqueta: 'Su nombre', nombre: 'campo1' }))
  })

  it('sube y baja con la lista completa de ids y no ofrece salirse de los extremos', async () => {
    a.ordenarCampos.mockResolvedValue(undefined)
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    expect(vista.get('button[aria-label="Subir el campo Campo 1"]').attributes('disabled')).toBeDefined()
    expect(vista.get('button[aria-label="Bajar el campo Campo 2"]').attributes('disabled')).toBeDefined()
    await vista.get('button[aria-label="Subir el campo Campo 2"]').trigger('click')
    await flushPromises()
    expect(a.ordenarCampos).toHaveBeenCalledWith(UUID, [2, 1])
  })

  it('quitar pide confirmación y no quita al cancelar', async () => {
    a.quitarCampo.mockResolvedValue(undefined)
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    await vista.get('button[aria-label="Quitar el campo Campo 1"]').trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('¿Quitar este campo?')
    expect(a.quitarCampo).not.toHaveBeenCalled()
    Array.from(document.body.querySelectorAll('button'))
      .find((b) => b.textContent?.includes('Sí, quitar'))!
      .click()
    await flushPromises()
    expect(a.quitarCampo).toHaveBeenCalledWith(UUID, 1)
    expect(toast.success).toHaveBeenCalledWith('Campo quitado.')
  })

  it('un fallo al cargar lo dice y con solo «ver» no hay botones de edición', async () => {
    conSesion(['formularios.ver'])
    const vista = await montar(FormularioEditorView, `/formularios/${UUID}`)
    expect(vista.findAll('button').map((b) => b.text())).not.toContain('Agregar un campo')
    expect(vista.find('button[aria-label^="Subir"]').exists()).toBe(false)
    expect(vista.find('button[aria-label^="Quitar"]').exists()).toBe(false)
    a.obtenerFormulario.mockRejectedValue(new Error('caído'))
    vistaActual?.unmount()
    const fallida = await montar(FormularioEditorView, `/formularios/${UUID}`)
    expect(fallida.get('[role=alert]').text()).toContain('No se pudo cargar el formulario')
  })
})
