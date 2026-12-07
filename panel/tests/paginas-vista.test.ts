/**
 * F7.5b · La lista de páginas del CMS y su resumen en el escritorio, con la API simulada.
 *
 * Lo que se verifica es lo que ve la persona que edita: el árbol con título y estado, que cada situación diga la verdad
 * (sin sitio ≠ sitio sin páginas ≠ falló la carga) y que el resumen del escritorio cuente solo lo que hay.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('../src/api/cms', () => ({
  listarSitios: vi.fn(),
  listarPaginas: vi.fn(),
}))

import * as api from '../src/api/cms'
import type { PaginaAdmin, SitioCms } from '../src/api/cms'
import PaginasListaView from '../src/views/admin/contenido/PaginasListaView.vue'
import ResumenDePaginasCms from '../src/views/admin/contenido/ResumenDePaginasCms.vue'
import { conSesion } from './ayudas/sesion'

const m = vi.mocked(api)

const sitio = (extra: Partial<SitioCms> = {}): SitioCms => ({
  uuid: 'sitio-1', type: 'sitio', nombre: 'Sede electrónica', slug: 'principal', es_micrositio: false,
  dominio_principal: null, url_base: null, activo: true, ...extra,
})

const pagina = (clave: string, extra: Partial<PaginaAdmin> = {}): PaginaAdmin => ({
  uuid: `uuid-${clave}`, type: 'pagina', sitio_uuid: 'sitio-1', clave, tipo: { codigo: 'seccion', nombre: 'Sección' }, padre_uuid: null,
  es_inicio: false, orden: 0, requiere_autenticacion: false, visible_mapa_sitio: true, activa: true,
  rutas: [{ uuid: `r-${clave}`, type: 'ruta', idioma: 'es-CO', slug: clave, es_canonica: true, es_actual: true }],
  version_actual: { uuid: `v-${clave}`, numero_version: 1, titulo: `Título de ${clave}`, estado: { codigo: 'borrador', nombre: 'Borrador' }, updated_at: '2026-12-01T10:00:00-05:00' },
  created_at: null, updated_at: null, ...extra,
})

function montar(componente: typeof PaginasListaView | typeof ResumenDePaginasCms) {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { template: '<div />' } }, { path: '/paginas', name: 'panel.paginas', component: { template: '<div />' } }, { path: '/paginas/:uuid', name: 'panel.paginas.editar', component: { template: '<div />' } }] })
  return mount(componente, { global: { plugins: [router] } })
}

beforeEach(() => {
  conSesion(['paginas.ver'])
  m.listarSitios.mockReset()
  m.listarPaginas.mockReset()
})

afterEach(() => vi.clearAllMocks())

describe('PaginasListaView', () => {
  it('dibuja el árbol con título, clave, dirección y estado de cada página', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([
      pagina('transparencia', { orden: 1, version_actual: { uuid: 'v', numero_version: 2, titulo: 'Transparencia', estado: { codigo: 'publicado', nombre: 'Publicado' }, updated_at: null } }),
      pagina('informes', { padre_uuid: 'uuid-transparencia', orden: 1 }),
      pagina('nueva', { orden: 2, version_actual: null }),
    ])
    const vista = montar(PaginasListaView)
    await flushPromises()

    expect(m.listarPaginas).toHaveBeenCalledWith('sitio-1')
    const texto = vista.text()
    expect(texto).toContain('Transparencia')
    expect(texto).toContain('Título de informes')
    expect(texto).toContain('/informes')
    expect(texto).toContain('Publicado')
    expect(texto).toContain('Borrador')
    expect(texto).toContain('Sin versión')
    // La subpágina se lee tras su padre y avisa de su nivel a un lector de pantalla.
    expect(texto.indexOf('Título de informes')).toBeGreaterThan(texto.indexOf('Transparencia'))
    expect(texto).toContain('Subpágina, nivel 2')
  })

  it('cada título abre el editor de su página', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([pagina('atencion'), pagina('tramites')])
    const vista = montar(PaginasListaView)
    await flushPromises()

    const enlaces = vista.findAll('table a')
    expect(enlaces.map((a) => a.text())).toEqual(['Título de atencion', 'Título de tramites'])
    expect(enlaces[0]!.attributes('href')).toBe('/paginas/uuid-atencion')
  })

  it('marca como inactiva una página desactivada', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([pagina('vieja', { activa: false })])
    const vista = montar(PaginasListaView)
    await flushPromises()
    expect(vista.text()).toContain('Inactiva')
  })

  it('un sitio sin páginas lo dice, y no es un error', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([])
    const vista = montar(PaginasListaView)
    await flushPromises()
    expect(vista.text()).toContain('Este sitio aún no tiene páginas')
    expect(vista.find('[role="alert"]').exists()).toBe(false)
  })

  it('sin ningún sitio registrado lo dice', async () => {
    m.listarSitios.mockResolvedValue([])
    const vista = montar(PaginasListaView)
    await flushPromises()
    expect(vista.text()).toContain('Aún no hay un sitio')
    expect(m.listarPaginas).not.toHaveBeenCalled()
  })

  it('si falla la carga muestra el error con un botón para reintentar', async () => {
    m.listarSitios.mockRejectedValueOnce(new Error('Sin conexión'))
    const vista = montar(PaginasListaView)
    await flushPromises()
    expect(vista.get('[role="alert"]').text()).toContain('Sin conexión')

    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([pagina('a')])
    await vista.get('[role="alert"] button').trigger('click')
    await flushPromises()
    expect(vista.text()).toContain('Título de a')
  })

  it('con varios sitios ofrece elegir y trae las páginas del elegido', async () => {
    m.listarSitios.mockResolvedValue([sitio(), sitio({ uuid: 'sitio-2', nombre: 'Micrositio', es_micrositio: true })])
    m.listarPaginas.mockResolvedValue([])
    const vista = montar(PaginasListaView)
    await flushPromises()
    expect(m.listarPaginas).toHaveBeenLastCalledWith('sitio-1')

    await vista.get('#paginas-sitio').setValue('sitio-2')
    await flushPromises()
    expect(m.listarPaginas).toHaveBeenLastCalledWith('sitio-2')
  })

  it('si se cambia de sitio dos veces seguidas, gana la última elección y no la respuesta más lenta', async () => {
    m.listarSitios.mockResolvedValue([
      sitio(),
      sitio({ uuid: 'sitio-2', nombre: 'Segundo', es_micrositio: true }),
      sitio({ uuid: 'sitio-3', nombre: 'Tercero', es_micrositio: true }),
    ])
    m.listarPaginas.mockResolvedValueOnce([])
    const vista = montar(PaginasListaView)
    await flushPromises()

    // El segundo sitio responde tarde; el tercero, enseguida.
    let responderSegundo: (paginas: PaginaAdmin[]) => void = () => undefined
    m.listarPaginas.mockImplementationOnce(() => new Promise<PaginaAdmin[]>((resolver) => { responderSegundo = resolver }))
    m.listarPaginas.mockResolvedValueOnce([pagina('del-tercero')])
    await vista.get('#paginas-sitio').setValue('sitio-2')
    await vista.get('#paginas-sitio').setValue('sitio-3')
    await flushPromises()
    responderSegundo([pagina('del-segundo')])
    await flushPromises()

    expect(vista.text()).toContain('Título de del-tercero')
    expect(vista.text()).not.toContain('Título de del-segundo')
  })

  it('con un solo sitio no muestra el selector de sitio', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([pagina('a')])
    const vista = montar(PaginasListaView)
    await flushPromises()
    expect(vista.find('#paginas-sitio').exists()).toBe(false)
  })

  it('buscar filtra por título, clave o dirección', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([pagina('atencion'), pagina('tramites')])
    const vista = montar(PaginasListaView)
    await flushPromises()

    await vista.get('#paginas-buscar').setValue('tramites')
    await flushPromises()
    expect(vista.text()).toContain('Título de tramites')
    expect(vista.text()).not.toContain('Título de atencion')
  })
})

describe('ResumenDePaginasCms', () => {
  it('cuenta las páginas por estado y las activas', async () => {
    m.listarSitios.mockResolvedValue([sitio()])
    m.listarPaginas.mockResolvedValue([
      pagina('a', { version_actual: { uuid: 'v', numero_version: 1, titulo: 'A', estado: { codigo: 'publicado', nombre: 'Publicado' }, updated_at: null } }),
      pagina('b'),
      pagina('c', { version_actual: { uuid: 'v', numero_version: 1, titulo: 'C', estado: { codigo: 'en_revision', nombre: 'En revisión' }, updated_at: null } }),
      pagina('d', { activa: false }),
    ])
    const vista = montar(ResumenDePaginasCms)
    await flushPromises()

    const texto = vista.text()
    expect(texto).toContain('Páginas')
    expect(texto).toContain('3 activas')
    expect(vista.findAll('p').some((p) => p.text() === '2')).toBe(true)
  })

  it('sin sitio muestra ceros y no inventa nada', async () => {
    m.listarSitios.mockResolvedValue([])
    const vista = montar(ResumenDePaginasCms)
    await flushPromises()
    expect(vista.text()).toContain('0 activas')
  })

  it('si falla la lectura lo dice en vez de mostrar cifras', async () => {
    m.listarSitios.mockRejectedValue(new Error('Servidor caído'))
    const vista = montar(ResumenDePaginasCms)
    await flushPromises()
    expect(vista.get('[role="alert"]').text()).toContain('Servidor caído')
    expect(vista.text()).not.toContain('activas')
  })
})
