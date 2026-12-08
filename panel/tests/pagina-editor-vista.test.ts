/**
 * F7.5c1 · El editor de una página del CMS con la API simulada.
 *
 * Se comprueba lo que vive quien edita: que la pantalla cargue la página y su versión más reciente, que solo un borrador
 * se edite, que los pasos del flujo sean los que el servidor ofrece y que los errores del servidor salgan en su campo.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))
vi.mock('../src/api/cms', () => ({
  obtenerPagina: vi.fn(),
  actualizarPagina: vi.fn(),
  listarVersiones: vi.fn(),
  obtenerVersion: vi.fn(),
  crearVersion: vi.fn(),
  actualizarVersion: vi.fn(),
  transicionarVersion: vi.fn(),
  listarBloques: vi.fn(),
  listarPaginas: vi.fn(),
  obtenerCatalogosDeBloques: vi.fn(),
  crearBloque: vi.fn(),
  actualizarBloque: vi.fn(),
  eliminarBloque: vi.fn(),
  ordenarBloques: vi.fn(),
  crearRuta: vi.fn(),
  actualizarRuta: vi.fn(),
  eliminarRuta: vi.fn(),
}))

import { AxiosError, type AxiosResponse } from 'axios'
import { toast } from 'vue3-toastify'
import * as api from '../src/api/cms'
import type { PaginaAdmin, VersionDetalle } from '../src/api/cms'
import PaginaEditorView from '../src/views/admin/contenido/PaginaEditorView.vue'
import { conSesion } from './ayudas/sesion'

const m = vi.mocked(api)
const UUID = '11111111-1111-4111-8111-111111111111'

const pagina = (extra: Partial<PaginaAdmin> = {}): PaginaAdmin => ({
  uuid: UUID, type: 'pagina', sitio_uuid: 'sitio-1', clave: 'transparencia', tipo: { codigo: 'seccion', nombre: 'Sección de primer nivel' }, padre_uuid: null,
  es_inicio: false, orden: 1, requiere_autenticacion: false, visible_mapa_sitio: true, activa: true,
  rutas: [{ uuid: 'r1', type: 'ruta', idioma: 'es-CO', slug: 'transparencia', es_canonica: true, es_actual: true }],
  version_actual: null, created_at: null, updated_at: null, ...extra,
})

const version = (numero: number, estado: string, extra: Partial<VersionDetalle> = {}): VersionDetalle => ({
  uuid: `v${numero}`, type: 'version_pagina', pagina_uuid: UUID, idioma: 'es-CO', estado: { codigo: estado, nombre: estado },
  numero_version: numero, titulo: `Título ${numero}`, resumen: null, seo_titulo: null, seo_descripcion: null, seo_canonical: null,
  seo_robots: 'index,follow', motivo_cambio: null, programada_para: null, publicada_en: null, es_publicada: false,
  retirado_en: null, motivo_retiro: null, transiciones_disponibles: [], created_at: null, updated_at: '2026-12-01T10:00:00-05:00', ...extra,
})

function error422(errors: Record<string, string[]>): AxiosError {
  return new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)
}

async function montar() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: { template: '<div />' } },
      { path: '/paginas', name: 'panel.paginas', component: { template: '<div />' } },
      { path: '/paginas/:uuid', name: 'panel.paginas.editar', component: PaginaEditorView },
    ],
  })
  await router.push(`/paginas/${UUID}`)
  const vista = mount(PaginaEditorView, { attachTo: document.body, global: { plugins: [router] } })
  await flushPromises()
  return vista
}

function prepararCarga(versiones: VersionDetalle[], pag: PaginaAdmin = pagina()) {
  m.obtenerPagina.mockResolvedValue(pag)
  m.listarVersiones.mockResolvedValue(versiones)
  m.obtenerVersion.mockImplementation(async (uuid) => versiones.find((v) => v.uuid === uuid) ?? versiones[0]!)
  m.listarBloques.mockResolvedValue([
    { uuid: 'b1', tipo: 'texto_rico', region: 'principal', orden: 1, visible: true, clase_css: null, ancla: null, contenido: { html: '<p>Texto</p>' } },
    { uuid: 'b2', tipo: 'aviso', region: 'superior', orden: 1, visible: true, clase_css: null, ancla: null, contenido: { tipo_aviso: 'informacion', mensaje: 'Aviso' } },
  ])
  m.obtenerCatalogosDeBloques.mockResolvedValue({ tipos_bloque: [], regiones: [], tipos_aviso: [], tipos_enlace: [], categorias_noticia: [], tipos_pagina: [] })
  m.listarPaginas.mockResolvedValue([])
}

let vistaActual: Awaited<ReturnType<typeof montar>> | undefined

beforeEach(() => {
  Object.values(m).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  conSesion(['paginas.ver', 'paginas.editar'])
})

afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
  document.body.innerHTML = ''
})

describe('carga', () => {
  it('abre la página con su versión más reciente, sus direcciones y sus bloques por región', async () => {
    prepararCarga([version(2, 'borrador'), version(1, 'publicado')])
    vistaActual = await montar()

    expect(m.obtenerVersion).toHaveBeenCalledWith('v2')
    const texto = vistaActual.text()
    expect(texto).toContain('Título 2')
    expect(texto).toContain('Versión 2')
    expect(texto).toContain('/transparencia')
    expect(texto).toContain('Canónica')
    expect(texto).toContain('Texto enriquecido')
    expect(texto).toContain('Aviso')
  })

  it('una página que no existe lo dice', async () => {
    m.obtenerPagina.mockRejectedValue(Object.assign(new Error('x'), { response: { status: 404 } }))
    m.listarVersiones.mockResolvedValue([])
    vistaActual = await montar()
    expect(vistaActual.text()).toContain('La página no existe')
  })

  it('un fallo de carga se muestra con un botón para reintentar', async () => {
    m.obtenerPagina.mockRejectedValueOnce(new Error('Sin conexión'))
    m.listarVersiones.mockResolvedValue([])
    vistaActual = await montar()
    expect(vistaActual.get('[role="alert"]').text()).toContain('No se pudo cargar la página')

    prepararCarga([version(1, 'borrador')])
    await vistaActual.get('[role="alert"] button').trigger('click')
    await flushPromises()
    expect(vistaActual.text()).toContain('Título 1')
  })

  it('una página sin versiones lo dice y deja crear la primera', async () => {
    prepararCarga([])
    vistaActual = await montar()
    expect(vistaActual.text()).toContain('aún no tiene ninguna versión')
    expect(vistaActual.text()).toContain('Crear versión en borrador')
  })
})

describe('versión: solo un borrador se edita (ED-1)', () => {
  it('en borrador los campos se pueden editar y se guarda lo escrito', async () => {
    prepararCarga([version(1, 'borrador')])
    m.actualizarVersion.mockResolvedValue(version(1, 'borrador', { titulo: 'Nuevo título' }))
    vistaActual = await montar()

    const titulo = vistaActual.get('input[id]:not([type=checkbox])[required]')
    expect(titulo.element.matches(':disabled')).toBe(false)
    await titulo.setValue('  Nuevo título  ')
    await vistaActual.findAll('form').find((f) => f.text().includes('Guardar la versión'))!.trigger('submit')
    await flushPromises()

    expect(m.actualizarVersion).toHaveBeenCalledWith('v1', expect.objectContaining({ titulo: 'Nuevo título', resumen: null }))
    expect(toast.success).toHaveBeenCalledWith('Versión guardada.')
  })

  it('una versión publicada no se edita y lo explica', async () => {
    prepararCarga([version(1, 'publicado')])
    vistaActual = await montar()
    const titulo = vistaActual.get('input[id]:not([type=checkbox])[required]')
    // El campo queda deshabilitado por su `fieldset`: se comprueba con la pseudoclase, no con la propiedad.
    expect(titulo.element.matches(':disabled')).toBe(true)
    expect(vistaActual.text()).toContain('no está en borrador')
    expect(vistaActual.text()).not.toContain('Guardar la versión')
  })

  it('un error de validación del servidor sale en su campo', async () => {
    prepararCarga([version(1, 'borrador')])
    m.actualizarVersion.mockRejectedValue(error422({ seo_canonical: ['La dirección no es válida.'] }))
    vistaActual = await montar()
    await vistaActual.findAll('form').find((f) => f.text().includes('Guardar la versión'))!.trigger('submit')
    await flushPromises()
    expect(vistaActual.text()).toContain('La dirección no es válida.')
  })
})

describe('flujo editorial (ED-2, ED-3)', () => {
  it('ofrece solo los pasos que el servidor dice, en palabras', async () => {
    prepararCarga([version(1, 'borrador', { transiciones_disponibles: ['en_revision', 'archivado'] })])
    vistaActual = await montar()
    const botones = vistaActual.findAll('button').map((b) => b.text())
    expect(botones).toContain('Enviar a revisión')
    expect(botones).toContain('Archivar')
    expect(botones).not.toContain('Publicar')
  })

  it('sin pasos disponibles lo explica', async () => {
    prepararCarga([version(1, 'publicado', { transiciones_disponibles: [] })])
    vistaActual = await montar()
    expect(vistaActual.text()).toContain('No tiene ningún paso disponible')
  })

  it('confirmar un paso lo envía con el motivo y recarga la versión', async () => {
    prepararCarga([version(1, 'borrador', { transiciones_disponibles: ['en_revision'] })])
    m.transicionarVersion.mockResolvedValue(version(1, 'en_revision', { transiciones_disponibles: ['aprobado'] }))
    vistaActual = await montar()

    await vistaActual.findAll('button').find((b) => b.text() === 'Enviar a revisión')!.trigger('click')
    const formularioDelPaso = vistaActual.findAll('form').find((f) => f.text().includes('Confirmar'))!
    await formularioDelPaso.get('textarea').setValue('Listo para revisar')
    await formularioDelPaso.trigger('submit')
    await flushPromises()

    expect(m.transicionarVersion).toHaveBeenCalledWith('v1', { estado: 'en_revision', motivo: 'Listo para revisar', programada_para: null })
    expect(vistaActual.text()).toContain('Aprobar')
  })

  it('programar sin fecha no llama al servidor; con fecha la envía en ISO', async () => {
    prepararCarga([version(1, 'aprobado', { transiciones_disponibles: ['programado'] })])
    m.transicionarVersion.mockResolvedValue(version(1, 'programado'))
    vistaActual = await montar()

    await vistaActual.findAll('button').find((b) => b.text() === 'Programar publicación')!.trigger('click')
    await vistaActual.findAll('form').at(-1)!.trigger('submit')
    await flushPromises()
    expect(m.transicionarVersion).not.toHaveBeenCalled()
    expect(vistaActual.text()).toContain('Escriba una fecha y hora futuras.')

    await vistaActual.get('input[type="datetime-local"]').setValue('2027-03-04T09:30')
    await vistaActual.findAll('form').at(-1)!.trigger('submit')
    await flushPromises()
    expect(m.transicionarVersion).toHaveBeenCalledWith('v1', { estado: 'programado', motivo: null, programada_para: new Date(2027, 2, 4, 9, 30).toISOString() })
  })

  it('si el servidor exige un motivo, el mensaje sale junto al campo', async () => {
    prepararCarga([version(1, 'publicado', { transiciones_disponibles: ['retirado'] })])
    m.transicionarVersion.mockRejectedValue(error422({ motivo: ['Ese cambio de estado exige un motivo.'] }))
    vistaActual = await montar()

    await vistaActual.findAll('button').find((b) => b.text() === 'Retirar')!.trigger('click')
    await vistaActual.findAll('form').at(-1)!.trigger('submit')
    await flushPromises()
    expect(vistaActual.text()).toContain('Ese cambio de estado exige un motivo.')
  })
})

describe('direcciones', () => {
  it('una dirección con formato inválido no llama al servidor', async () => {
    prepararCarga([version(1, 'borrador')])
    vistaActual = await montar()
    await vistaActual.get('#pagina-rutas').element.closest('section')!.querySelector('input')
    const seccion = vistaActual.get('section[aria-labelledby="pagina-rutas"]')
    await seccion.get('input[type="text"]').setValue('Con Espacios')
    await seccion.get('form').trigger('submit')
    await flushPromises()
    expect(m.crearRuta).not.toHaveBeenCalled()
    expect(seccion.text()).toContain('minúsculas')
  })

  it('una dirección válida se crea para el idioma por omisión y recarga la página', async () => {
    prepararCarga([version(1, 'borrador')])
    m.crearRuta.mockResolvedValue({ uuid: 'r2', type: 'ruta', idioma: 'es-CO', slug: 'nueva-direccion', es_canonica: false, es_actual: true })
    vistaActual = await montar()
    const seccion = vistaActual.get('section[aria-labelledby="pagina-rutas"]')
    await seccion.get('input[type="text"]').setValue('nueva-direccion')
    await seccion.get('form').trigger('submit')
    await flushPromises()
    expect(m.crearRuta).toHaveBeenCalledWith(UUID, { idioma: 'es-CO', slug: 'nueva-direccion', es_canonica: false })
    expect(m.obtenerPagina).toHaveBeenCalledTimes(2)
  })

  it('la canónica no ofrece eliminarse ni hacerse canónica; la otra sí', async () => {
    prepararCarga([version(1, 'borrador')], pagina({
      rutas: [
        { uuid: 'r1', type: 'ruta', idioma: 'es-CO', slug: 'actual', es_canonica: true, es_actual: true },
        { uuid: 'r0', type: 'ruta', idioma: 'es-CO', slug: 'antigua', es_canonica: false, es_actual: true },
      ],
    }))
    vistaActual = await montar()
    const filas = vistaActual.findAll('section[aria-labelledby="pagina-rutas"] li')
    expect(filas[0]!.text()).toContain('/actual')
    expect(filas[0]!.findAll('button')).toHaveLength(0)
    expect(filas[1]!.text()).toContain('Hacer canónica')
    expect(filas[1]!.text()).toContain('Eliminar')
  })
})

describe('consistencia de la interfaz', () => {
  it('hacer canónica no envía dos peticiones con dos clics seguidos', async () => {
    prepararCarga([version(1, 'borrador')], pagina({
      rutas: [
        { uuid: 'r1', type: 'ruta', idioma: 'es-CO', slug: 'actual', es_canonica: true, es_actual: true },
        { uuid: 'r0', type: 'ruta', idioma: 'es-CO', slug: 'antigua', es_canonica: false, es_actual: true },
      ],
    }))
    let terminar: () => void = () => undefined
    m.actualizarRuta.mockImplementation(() => new Promise((resolver) => { terminar = () => resolver({ uuid: 'r0', type: 'ruta', idioma: 'es-CO', slug: 'antigua', es_canonica: true, es_actual: true }) }))
    vistaActual = await montar()

    const boton = vistaActual.findAll('section[aria-labelledby="pagina-rutas"] button').find((b) => b.text() === 'Hacer canónica')!
    await boton.trigger('click')
    await boton.trigger('click')
    expect(m.actualizarRuta).toHaveBeenCalledTimes(1)
    terminar()
    await flushPromises()
  })

  it('crear una versión confirma la acción', async () => {
    prepararCarga([version(1, 'publicado')])
    m.crearVersion.mockResolvedValue(version(2, 'borrador'))
    vistaActual = await montar()
    const seccion = vistaActual.get('section[aria-labelledby="pagina-versiones"]')
    await seccion.get('input[type="text"]').setValue('Segunda')
    await seccion.get('form').trigger('submit')
    await flushPromises()
    expect(toast.success).toHaveBeenCalledWith('Versión creada en borrador.')
  })

  it('desmarcar la portada avisa de que el sitio quedará sin portada', async () => {
    prepararCarga([version(1, 'borrador')], pagina({ es_inicio: true }))
    vistaActual = await montar()
    const seccion = vistaActual.get('section[aria-labelledby="pagina-datos"]')
    expect(seccion.text()).not.toContain('sin portada')

    const casilla = seccion.findAll('input[type="checkbox"]').at(-1)!
    await casilla.setValue(false)
    expect(seccion.get('[role="status"]').text()).toContain('sin portada')
    await casilla.setValue(true)
    expect(seccion.text()).not.toContain('sin portada')
  })
})

describe('versiones', () => {
  it('crear una versión copia la elegida y la deja elegida', async () => {
    prepararCarga([version(1, 'publicado')])
    const nueva = version(2, 'borrador')
    m.crearVersion.mockResolvedValue(nueva)
    vistaActual = await montar()

    const seccion = vistaActual.get('section[aria-labelledby="pagina-versiones"]')
    await seccion.get('input[type="text"]').setValue('Segunda versión')
    prepararCarga([nueva, version(1, 'publicado')])
    await seccion.get('form').trigger('submit')
    await flushPromises()

    expect(m.crearVersion).toHaveBeenCalledWith(UUID, { idioma: 'es-CO', titulo: 'Segunda versión', copiar_de: 'v1' })
    expect(m.obtenerVersion).toHaveBeenLastCalledWith('v2')
  })

  it('elegir otra versión la carga', async () => {
    prepararCarga([version(2, 'borrador'), version(1, 'publicado')])
    vistaActual = await montar()
    const botones = vistaActual.findAll('section[aria-labelledby="pagina-versiones"] ul button')
    await botones[1]!.trigger('click')
    await flushPromises()
    expect(m.obtenerVersion).toHaveBeenLastCalledWith('v1')
    expect(botones[1]!.attributes('aria-current')).toBe('true')
  })

  it('una versión sin título no se crea', async () => {
    prepararCarga([version(1, 'publicado')])
    vistaActual = await montar()
    const seccion = vistaActual.get('section[aria-labelledby="pagina-versiones"]')
    await seccion.get('form').trigger('submit')
    await flushPromises()
    expect(m.crearVersion).not.toHaveBeenCalled()
    expect(seccion.text()).toContain('Escriba el título')
  })
})

describe('permisos', () => {
  it('sin paginas.editar todo es de solo lectura', async () => {
    conSesion(['paginas.ver'])
    prepararCarga([version(1, 'borrador', { transiciones_disponibles: ['en_revision'] })])
    vistaActual = await montar()
    const texto = vistaActual.text()
    expect(texto).not.toContain('Guardar los datos')
    expect(texto).not.toContain('Guardar la versión')
    expect(texto).not.toContain('Agregar dirección')
    expect(texto).not.toContain('Crear versión en borrador')
    expect(vistaActual.findAll('button').map((b) => b.text())).not.toContain('Enviar a revisión')
    expect(texto).toContain('Solo lectura')
  })
})
