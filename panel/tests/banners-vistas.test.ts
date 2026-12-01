/**
 * Carrusel de la portada (Fase 6): lista ordenable, formulario, permiso y rutas.
 *
 * Lo que vive quien administra: ver el orden real, moverlo con botones (no solo arrastrando),
 * que el estado se diga con palabras, que ninguna imagen se suba sin su descripción y que
 * eliminar pida confirmación.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { conSesion } from './ayudas/sesion'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('../src/api/banners', () => ({
  listar: vi.fn(),
  obtener: vi.fn(),
  crear: vi.fn(),
  actualizar: vi.fn(),
  eliminar: vi.fn(),
  subirImagen: vi.fn(),
  ordenar: vi.fn(),
}))

import { PERMISO_POR_RUTA } from '../src/config/permisos'
import enrutadorReal from '../src/router/index'
import * as servicio from '../src/api/banners'
import type { BannerPanelItem } from '../src/types/api'
import BannerFormularioView from '../src/views/admin/BannerFormularioView.vue'
import BannersListaView from '../src/views/admin/BannersListaView.vue'

const m = vi.mocked(servicio)

const banner = (extra: Partial<BannerPanelItem> = {}): BannerPanelItem => ({
  uuid: '11111111-1111-4111-8111-111111111111',
  titulo: 'Uno',
  descripcion: null,
  enlace: null,
  orden: 1,
  activo: true,
  estado: 'vigente',
  vigente_desde: null,
  vigente_hasta: null,
  imagen: { url: '/api/v1/panel/banners/x/imagen', alt: 'Una foto' },
  problemas: [],
  ...extra,
})

const rutas = () =>
  createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/c', name: 'panel.banners', component: { template: '<i/>' } },
      { path: '/c/nueva', name: 'panel.banners.nuevo', component: { template: '<i/>' } },
      { path: '/c/:uuid', name: 'panel.banners.editar', component: { template: '<i/>' } },
    ],
  })

async function montarLista() {
  const router = rutas()
  await router.push('/c')
  await router.isReady()
  const wrapper = mount(BannersListaView, { global: { plugins: [router], stubs: { FaIcon: true } } })
  await flushPromises()
  return wrapper
}

async function montarForm(uuid?: string) {
  const router = rutas()
  await router.push(uuid ? `/c/${uuid}` : '/c/nueva')
  await router.isReady()
  const wrapper = mount(BannerFormularioView, { global: { plugins: [router], stubs: { FaIcon: true, teleport: true } } })
  await flushPromises()
  return { wrapper, router }
}

beforeEach(() => {
  vi.clearAllMocks()
  conSesion()
})

describe('permiso y rutas', () => {
  it('el módulo se abre con banners.ver', () => {
    expect(PERMISO_POR_RUTA['/contenidos/carrusel']).toBe('banners.ver')
  })
  it('las tres rutas existen: lista y edición piden «ver», y la de nueva pide «crear»', () => {
    const esperado = { 'panel.banners': 'banners.ver', 'panel.banners.nuevo': 'banners.crear', 'panel.banners.editar': 'banners.ver' }
    for (const [nombre, permiso] of Object.entries(esperado)) {
      const r = enrutadorReal.getRoutes().find((x) => x.name === nombre)
      expect(r?.meta.permiso).toBe(permiso)
    }
  })
})

describe('lista', () => {
  it('muestra las diapositivas en orden, con el estado en palabras', async () => {
    m.listar.mockResolvedValue([
      banner({ uuid: 'a', titulo: 'A', estado: 'vigente' }),
      banner({ uuid: 'b', titulo: 'B', estado: 'borrador', activo: false }),
      banner({ uuid: 'c', titulo: 'C', estado: 'programado' }),
      banner({ uuid: 'd', titulo: 'D', estado: 'vencido' }),
    ])
    const w = await montarLista()
    const items = w.findAll('ol > li').map((li) => li.text())
    expect(items).toHaveLength(4)
    expect(items[0]).toContain('Publicada')
    expect(items[1]).toContain('Borrador')
    expect(items[2]).toContain('Programada')
    expect(items[3]).toContain('Vencida')
  })

  it('estado vacío honesto', async () => {
    m.listar.mockResolvedValue([])
    const w = await montarLista()
    expect(w.text()).toContain('Aún no hay diapositivas')
  })

  it('falla la carga: lo dice y deja reintentar', async () => {
    m.listar.mockRejectedValueOnce(new Error('x'))
    const w = await montarLista()
    expect(w.find('[role=alert]').text()).toContain('No se pudieron cargar')
    m.listar.mockResolvedValue([])
    await w.find('[role=alert] button').trigger('click')
    await flushPromises()
    expect(w.text()).toContain('Aún no hay diapositivas')
  })

  it('los extremos no se pueden mover más allá', async () => {
    m.listar.mockResolvedValue([banner({ uuid: 'a', titulo: 'A' }), banner({ uuid: 'b', titulo: 'B' })])
    const w = await montarLista()
    expect(w.find('[aria-label="Subir «A»"]').attributes('disabled')).toBeDefined()
    expect(w.find('[aria-label="Bajar «B»"]').attributes('disabled')).toBeDefined()
    expect(w.find('[aria-label="Bajar «A»"]').attributes('disabled')).toBeUndefined()
  })

  it('«Bajar» pide el nuevo orden completo y anuncia la posición', async () => {
    const a = banner({ uuid: 'a', titulo: 'A' })
    const b = banner({ uuid: 'b', titulo: 'B' })
    m.listar.mockResolvedValue([a, b])
    m.ordenar.mockResolvedValue([b, a])
    const w = await montarLista()
    await w.find('[aria-label="Bajar «A»"]').trigger('click')
    await flushPromises()
    expect(m.ordenar).toHaveBeenCalledWith(['b', 'a'], ['a', 'b'])
    expect(w.findAll('ol > li')[0]!.text()).toContain('B')
    expect(w.find('[data-anuncio]').text()).toBe('«A» quedó en la posición 2 de 2.')
  })

  it('si otra persona cambió el orden (409), recarga la lista real y lo explica', async () => {
    const a = banner({ uuid: 'a', titulo: 'A' })
    const b = banner({ uuid: 'b', titulo: 'B' })
    m.listar.mockResolvedValueOnce([a, b])
    const conflicto = Object.assign(new Error('409'), {
      isAxiosError: true,
      response: { status: 409, data: { message: 'El carrusel cambió mientras usted lo editaba. Se recargó la lista: revise el orden e inténtelo de nuevo.' } },
    })
    m.ordenar.mockRejectedValue(conflicto)
    const w = await montarLista()
    // La lista real ahora es [B, A]: otra persona ya bajó A.
    m.listar.mockResolvedValue([banner({ uuid: 'b', titulo: 'B' }), banner({ uuid: 'a', titulo: 'A' })])
    await w.find('[aria-label="Bajar «A»"]').trigger('click')
    await flushPromises()
    expect(w.find('[role=alert]').text()).toContain('El carrusel cambió mientras usted lo editaba')
    expect(w.findAll('ol > li')[0]!.text()).toContain('B')
    expect(m.listar).toHaveBeenCalledTimes(2)
  })

  it('si guardar el orden falla, lo dice y no cambia la lista', async () => {
    m.listar.mockResolvedValue([banner({ uuid: 'a', titulo: 'A' }), banner({ uuid: 'b', titulo: 'B' })])
    m.ordenar.mockRejectedValue(new Error('x'))
    const w = await montarLista()
    await w.find('[aria-label="Bajar «A»"]').trigger('click')
    await flushPromises()
    expect(w.text()).toContain('No se pudo guardar el nuevo orden')
    expect(w.findAll('ol > li')[0]!.text()).toContain('A')
  })

  it('muestra el aviso de la imagen que no aprovecha la franja y deja sin marca la que sí', async () => {
    const aviso = 'La imagen mide 1024 × 1536 px y se subió antes de la adaptación automática: vuelva a subirla.'
    m.listar.mockResolvedValue([
      banner({ uuid: 'a', titulo: 'Vertical', imagen: { url: '/a', alt: 'x', ancho: 1024, alto: 1536, adecuada: false, aviso } }),
      banner({ uuid: 'b', titulo: 'Apaisada', imagen: { url: '/b', alt: 'x', ancho: 1920, alto: 667, adecuada: true, aviso: null } }),
      banner({ uuid: 'c', titulo: 'Sin leer', imagen: { url: '/c', alt: 'x', ancho: null, alto: null, adecuada: null, aviso: null } }),
    ])
    const w = await montarLista()
    const filas = w.findAll('li')

    expect(filas[0]!.get('[data-aviso-imagen]').text()).toBe(aviso)
    expect(filas[1]!.find('[data-aviso-imagen]').exists()).toBe(false)
    expect(filas[2]!.find('[data-aviso-imagen]').exists()).toBe(false)
  })

  it('muestra lo que le falta a una diapositiva', async () => {
    m.listar.mockResolvedValue([banner({ problemas: ['Falta la imagen.'] })])
    const w = await montarLista()
    expect(w.text()).toContain('Falta la imagen.')
  })
})

describe('formulario', () => {
  it('no promete que el borrador se guarda «sin completarlo»: el título se exige siempre', async () => {
    const { wrapper } = await montarForm()
    const aviso = wrapper.find('[data-checklist] p').text()
    expect(aviso).not.toContain('sin completarlo')
    expect(aviso).toContain('título')
  })

  it('guardar vacío no llama al servidor y dice qué falta', async () => {
    const { wrapper } = await montarForm()
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(m.crear).not.toHaveBeenCalled()
    expect(wrapper.find('[role=alert]').text()).toContain('Falta el título')
  })

  it('crea como borrador por defecto, con fechas y enlace', async () => {
    m.crear.mockResolvedValue(banner({ uuid: '22222222-2222-4222-8222-222222222222', titulo: 'Hola', activo: false, estado: 'borrador', imagen: null }))
    const { wrapper } = await montarForm()
    await wrapper.find('input[type=text], input:not([type])').setValue('Hola')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(m.crear).toHaveBeenCalledWith(expect.objectContaining({ titulo: 'Hola', activo: false }))
    expect(wrapper.text()).toContain('Sigue como borrador')
  })

  it('publicar sin imagen se frena antes de enviar', async () => {
    const { wrapper } = await montarForm()
    await wrapper.find('input[type=text], input:not([type])').setValue('Hola')
    await wrapper.find('input[value=publicar]').setValue(true)
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(m.crear).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('hace falta una imagen')
  })

  it('al editar carga la diapositiva y no envía nada si no hay cambios', async () => {
    m.obtener.mockResolvedValue(banner({ uuid: '11111111-1111-4111-8111-111111111111' }))
    const { wrapper } = await montarForm('11111111-1111-4111-8111-111111111111')
    expect(wrapper.find('h1').text()).toBe('Editar diapositiva')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(m.actualizar).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('No hay cambios que guardar.')
  })

  it('el selector de imagen conoce la franja: pide ancho y proporción y muestra el recorte', async () => {
    const { wrapper } = await montarForm()
    const texto = wrapper.text()

    expect(texto).toContain('1920 × 667')
    expect(texto).toContain('sin recortar')
    expect(texto).toContain('se ajusta sola')
  })

  it('al editar una imagen fuera de la franja, el formulario lo avisa con sus medidas', async () => {
    const aviso = 'La imagen mide 1024 × 1536 px y no cabe en la franja de la portada: debe ser apaisada.'
    m.obtener.mockResolvedValue(banner({ imagen: { url: '/x', alt: 'Cartel', ancho: 1024, alto: 1536, adecuada: false, aviso } }))
    const { wrapper } = await montarForm('11111111-1111-4111-8111-111111111111')

    const caja = wrapper.get('[data-aviso-imagen]')
    expect(caja.text()).toBe(aviso)
    expect(caja.attributes('role')).toBe('status')
  })

  it('un 404 al cargar lo dice', async () => {
    m.obtener.mockRejectedValue({ isAxiosError: true, response: { status: 404 } })
    const { wrapper } = await montarForm('11111111-1111-4111-8111-111111111111')
    expect(wrapper.text()).toContain('No se encontró la diapositiva')
  })

  it('eliminar pide confirmación', async () => {
    m.obtener.mockResolvedValue(banner())
    const { wrapper } = await montarForm('11111111-1111-4111-8111-111111111111')
    const boton = wrapper.findAll('button').find((b) => b.text() === 'Eliminar diapositiva')!
    await boton.trigger('click')
    await flushPromises()
    expect(m.eliminar).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('¿Eliminar esta diapositiva?')
    await wrapper.findAll('button').find((b) => b.text() === 'Sí, eliminar')!.trigger('click')
    await flushPromises()
    expect(m.eliminar).toHaveBeenCalledWith('11111111-1111-4111-8111-111111111111')
  })
})
