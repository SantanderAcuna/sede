/**
 * Sitio · documentos publicados en cada bloque de transparencia (Ley 1712).
 *
 * Lo que importa a la ciudadanía: que se vea lo publicado con su enlace y su formato, que el
 * documento alojado fuera de la sede se diga como tal y que la caída de la API no rompa la página.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Suspense, h, ref } from 'vue'

import {
  enlaceDelDocumento,
  formatoDelArchivo,
  tamanoLegible,
  type DocumentoTransparencia,
} from '../app/utils/documentos-transparencia'

const leer = vi.fn()
vi.mock('~/composables/useClienteApi', () => ({ useClienteApi: () => ({ leer }) }))

import Seccion from '../app/pages/transparencia/[seccion].vue'

const NuxtLink = { props: ['to'], template: '<a :href="to"><slot /></a>' }

const documento = (extra: Partial<DocumentoTransparencia> = {}): DocumentoTransparencia => ({
  uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
  slug: 'plan-anual',
  titulo: 'Plan anual 2026',
  descripcion: null,
  tipo: { codigo: 'plan', nombre: 'Plan' },
  subseccion: { codigo: 'planeacion', nombre: 'Planeación, Presupuesto e Informes' },
  fecha_documento: '2026-01-31',
  formato_abierto: false,
  archivo: { url: '/api/v1/transparencia/documentos/plan-anual/archivo', nombre: 'plan.pdf', mime_type: 'application/pdf', tamano_bytes: 2_516_582 },
  url_externa: null,
  ...extra,
})

describe('ayudas de presentación', () => {
  it('el tamaño se escribe en KB o MB con coma decimal', () => {
    expect(tamanoLegible(500)).toBe('1 KB')
    expect(tamanoLegible(491_520)).toBe('480 KB')
    expect(tamanoLegible(2_516_582)).toBe('2,4 MB')
  })

  it('el formato sale de la extensión del archivo y un documento externo no tiene formato', () => {
    expect(formatoDelArchivo(documento())).toBe('PDF')
    expect(formatoDelArchivo(documento({ archivo: { url: '/x', nombre: 'sin-extension', mime_type: 'x', tamano_bytes: 1 } }))).toBe('Archivo')
    expect(formatoDelArchivo(documento({ archivo: null, url_externa: 'https://datos.gov.co/x' }))).toBeNull()
  })

  it('el enlace es el del archivo propio o, si no hay, la dirección externa', () => {
    expect(enlaceDelDocumento(documento())).toBe('/api/v1/transparencia/documentos/plan-anual/archivo')
    expect(enlaceDelDocumento(documento({ archivo: null, url_externa: 'https://datos.gov.co/x' }))).toBe('https://datos.gov.co/x')
    expect(enlaceDelDocumento(documento({ archivo: null, url_externa: null }))).toBeNull()
  })
})

const menu = {
  data: [{ slug: 'transparencia', etiqueta: 'Transparencia', descripcion: null, hijos: [
    { slug: 'planeacion', etiqueta: 'Planeación, Presupuesto e Informes', descripcion: null, hijos: [] },
  ] }],
}
const subsecciones = { data: [{ codigo: 'planeacion', url: '/transparencia/planeacion' }] }

async function montar() {
  const w = mount({ render: () => h(Suspense, null, { default: () => h(Seccion) }) }, { global: { stubs: { NuxtLink } } })
  await flushPromises()
  return w
}

function responder(documentos: unknown): void {
  leer.mockImplementation(async (ruta: string) => {
    if (ruta === '/identidad/menu') return menu
    if (ruta === '/transparencia/subsecciones') return subsecciones
    return documentos
  })
}

beforeEach(() => {
  leer.mockReset()
  vi.stubGlobal('useAsyncData', async (_k: string, fn: () => Promise<unknown>) => ({ data: ref(await fn()), pending: ref(false), error: ref(null) }))
  vi.stubGlobal('useHead', vi.fn())
  vi.stubGlobal('useRoute', () => ({ params: { seccion: 'planeacion' }, query: {} }))
  vi.stubGlobal('createError', (e: object) => Object.assign(new Error('error'), e))
})
afterEach(() => vi.unstubAllGlobals())

describe('bloque de transparencia con documentos', () => {
  it('lista lo publicado con su enlace, su fecha, su formato y su tamaño', async () => {
    responder({ data: [documento()] })

    const w = await montar()

    expect(w.find('#documentos-publicados').text()).toBe('Documentos publicados')
    const enlace = w.find('section a')
    expect(enlace.text()).toBe('Plan anual 2026')
    expect(enlace.attributes('href')).toBe('/api/v1/transparencia/documentos/plan-anual/archivo')
    expect(w.find('section').text()).toContain('PDF (2,4 MB)')
    expect(w.find('section').text()).toContain('Plan')
  })

  it('pide los documentos de la subsección que corresponde al bloque', async () => {
    responder({ data: [documento()] })

    await montar()

    const llamada = leer.mock.calls.find(([ruta]) => ruta === '/transparencia/documentos')
    expect(llamada?.[1]).toMatchObject({ query: { subseccion: 'planeacion' } })
  })

  it('un documento externo se dice externo y enlaza a su dirección', async () => {
    responder({ data: [documento({ archivo: null, url_externa: 'https://www.datos.gov.co/doc/1' })] })

    const w = await montar()

    expect(w.find('section a').attributes('href')).toBe('https://www.datos.gov.co/doc/1')
    expect(w.find('section').text()).toContain('Sitio externo')
  })

  it('sin documentos no dibuja la sección', async () => {
    responder({ data: [] })

    const w = await montar()

    expect(w.find('#documentos-publicados').exists()).toBe(false)
  })

  it('si la API de documentos falla, la página se muestra igual', async () => {
    leer.mockImplementation(async (ruta: string) => {
      if (ruta === '/identidad/menu') return menu
      throw new Error('API caída')
    })

    const w = await montar()

    expect(w.find('h1').text()).toBe('Planeación, Presupuesto e Informes')
    expect(w.find('#documentos-publicados').exists()).toBe(false)
  })
})
