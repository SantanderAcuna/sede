/**
 * F3 · Sitio: directorio de servidores (1.5) y hojas de vida (1.14).
 *
 * Las páginas usan los auto-imports de Nuxt (`useAsyncData`, `useHead`, `useRoute`…), que aquí se
 * sustituyen por dobles mínimos. Lo que se comprueba es lo que le importa a la ciudadanía y a la
 * ley: que se muestre lo publicado, que **no aparezca el documento de identidad**, que la falta de
 * datos o la caída de la API se digan con palabras y que una ficha inexistente sea un 404.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Suspense, h, ref } from 'vue'

const leer = vi.fn()
vi.mock('~/composables/useClienteApi', () => ({ useClienteApi: () => ({ leer }) }))
const precargada = { value: null as null | { clave: string; respuesta: unknown } }
vi.mock('~/composables/useFichaPrecargada', () => ({ useFichaPrecargada: () => precargada }))

import Ficha from '../app/pages/transparencia/informacion-entidad/directorio-servidores/[uuid].vue'
import Indice from '../app/pages/transparencia/informacion-entidad/directorio-servidores/index.vue'
import Hojas from '../app/pages/transparencia/informacion-entidad/hojas-de-vida/index.vue'

const NuxtLink = { props: ['to'], template: '<a :href="to"><slot /></a>' }
const cabeceras: unknown[] = []

async function montar(pagina: object) {
  const w = mount({ render: () => h(Suspense, null, { default: () => h(pagina) }) }, { global: { stubs: { NuxtLink } } })
  await flushPromises()
  return w
}

const servidor = (extra: Record<string, unknown> = {}) => ({
  uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', nombres_apellidos: 'Ana Pérez', cargo: 'Asesora', dependencia: 'Despacho',
  tipo_vinculacion: 'Servidor público', correo_institucional: 'ana@ejemplo.gov.co', telefono_institucional: '6054380000',
  desde: '2025-01-01', escala: { codigo: 'E1', categoria: 'Profesional', grado: '01', valor: '4500000' }, ...extra,
})

beforeEach(() => {
  leer.mockReset()
  precargada.value = null
  cabeceras.length = 0
  vi.stubGlobal('useAsyncData', async (_k: string, fn: () => Promise<unknown>) => ({ data: ref(await fn()), pending: ref(false), error: ref(null) }))
  vi.stubGlobal('useHead', (c: unknown) => cabeceras.push(c))
  vi.stubGlobal('refreshNuxtData', vi.fn())
  vi.stubGlobal('useRoute', () => ({ params: { uuid: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa' }, query: {} }))
  vi.stubGlobal('createError', (e: object) => Object.assign(new Error('error'), e))
})
afterEach(() => vi.unstubAllGlobals())

describe('índice del directorio', () => {
  it('lista lo publicado, con enlace a la ficha y contacto', async () => {
    leer.mockResolvedValue({ data: [servidor()], meta: { current_page: 1, last_page: 1, total: 1 } })
    const w = await montar(Indice)
    expect(w.find('h1').text()).toBe('Directorio de servidores públicos')
    expect(w.find('table caption').exists()).toBe(true)
    expect(w.findAll('th[scope=col]').length).toBeGreaterThan(3)
    expect(w.text()).toContain('Ana Pérez')
    expect(w.text()).toContain('Despacho')
    expect(w.find('a[href^="mailto:ana@"]').exists()).toBe(true)
    expect(w.find('a[href$="/directorio-servidores/aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa"]').text()).toContain('Ver ficha de Ana Pérez')
  })

  it('no muestra ningún documento de identidad aunque la API lo trajera por error', async () => {
    leer.mockResolvedValue({ data: [servidor({ numero_documento: '12345678', documento: '12345678' })], meta: null })
    const w = await montar(Indice)
    expect(w.html()).not.toContain('12345678')
  })

  it('sin resultados lo dice, y sin paginación si hay una sola página', async () => {
    leer.mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } })
    const w = await montar(Indice)
    expect(w.find('[role=status]').text()).toContain('No hay servidores publicados')
    expect(w.find('nav[aria-label]').exists()).toBe(false)
  })

  it('con varias páginas ofrece paginación; «Anterior» está deshabilitado en la primera', async () => {
    leer.mockResolvedValue({ data: [servidor()], meta: { current_page: 1, last_page: 3, total: 60 } })
    const w = await montar(Indice)
    const botones = w.findAll('nav button')
    expect(botones[0]!.attributes('disabled')).toBeDefined()
    expect(botones[1]!.attributes('disabled')).toBeUndefined()
    expect(w.find('nav').text()).toContain('Página 1 de 3')
  })

  it('si la API cae, la página no se rompe: muestra el estado vacío', async () => {
    leer.mockRejectedValue(new Error('timeout'))
    const w = await montar(Indice)
    expect(w.find('[role=status]').exists()).toBe(true)
  })

  it('llega filtrado por dependencia desde la ficha de /dependencias (?dependencia=)', async () => {
    // La ficha de cada dependencia enlaza aquí con su nombre en la consulta: el filtro
    // ya debe estar elegido y la primera lectura de la API debe ir filtrada.
    vi.stubGlobal('useRoute', () => ({ params: {}, query: { dependencia: 'Despacho' } }))
    leer.mockImplementation(async (ruta: string) =>
      ruta === '/dependencias' ? { data: [{ id: 1, nombre: 'Despacho' }] } : { data: [servidor()], meta: null },
    )
    const w = await montar(Indice)
    const consulta = leer.mock.calls.find(([ruta]) => ruta === '/servidores')?.[1] as { query: Record<string, unknown> }

    expect(consulta.query.dependencia).toBe('Despacho')
    expect((w.find('#dependencia-servidor').element as HTMLSelectElement).value).toBe('Despacho')
  })

  it('el campo de búsqueda tiene su etiqueta', async () => {
    leer.mockResolvedValue({ data: [], meta: null })
    const w = await montar(Indice)
    expect(w.find('label[for="buscar-servidor"]').exists()).toBe(true)
    expect(w.find('#buscar-servidor').exists()).toBe(true)
  })
})

describe('ficha del servidor', () => {
  it('muestra cargo, vinculación, contacto y escala, y pide no indexarla', async () => {
    leer.mockResolvedValue({ data: servidor() })
    const w = await montar(Ficha)
    expect(w.find('h1').text()).toBe('Ana Pérez')
    expect(w.text()).toContain('Asesora')
    expect(w.text()).toContain('Profesional · grado 01 · E1')
    expect(w.find('a[href="mailto:ana@ejemplo.gov.co"]').exists()).toBe(true)
    expect(JSON.stringify(cabeceras)).toContain('noindex')
  })

  it('muestra las fechas en es-CO y el lugar de nacimiento con mayúsculas normales', async () => {
    leer.mockResolvedValue({ data: servidor({ desde: '2026-12-02', lugar_nacimiento: { ciudad: 'SANTA MARTA', departamento: 'MAGDALENA', pais: 'COLOMBIA' } }) })
    const w = await montar(Ficha)
    expect(w.text()).toContain('2 de diciembre de 2026')
    expect(w.text()).not.toContain('2026-12-02')
    expect(w.text()).toContain('Santa Marta, Magdalena, Colombia')
  })

  it('reutiliza la lectura que el middleware dejó para la miga, sin otra consulta', async () => {
    precargada.value = { clave: 'servidor-aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', respuesta: { data: servidor() } }
    const w = await montar(Ficha)
    expect(leer).not.toHaveBeenCalled()
    expect(w.find('h1').text()).toBe('Ana Pérez')
  })

  it('sin correo, teléfono ni escala dice «No reportado» en vez de dejar huecos', async () => {
    leer.mockResolvedValue({ data: servidor({ correo_institucional: null, telefono_institucional: null, escala: null }) })
    const w = await montar(Ficha)
    expect(w.text()).toContain('No reportado')
    expect(w.text()).toContain('No reportada')
  })

  it('un servidor inexistente es un 404', async () => {
    leer.mockRejectedValue(new Error('404'))
    const errores: unknown[] = []
    mount(
      { render: () => h(Suspense, null, { default: () => h(Ficha) }) },
      { global: { stubs: { NuxtLink }, config: { errorHandler: (e: unknown) => errores.push(e) } } },
    )
    await flushPromises()
    expect(errores[0]).toMatchObject({ statusCode: 404 })
  })
})

describe('hojas de vida de aspirantes (1.14)', () => {
  const hoja = (extra: Record<string, unknown> = {}) => ({
    uuid: 'h1', aspirante: 'Luis Gómez', cargo_aspirado: 'Secretario', proceso: 'Convocatoria 1',
    publicada_en: '2026-12-01', documento_url: 'https://ejemplo.gov.co/hv.pdf', correo_comentarios: 'comentarios@ejemplo.gov.co', ...extra,
  })

  it('lista la hoja, el correo para comentarios y avisa que el documento abre en pestaña nueva', async () => {
    leer.mockResolvedValue({ data: [hoja()] })
    const w = await montar(Hojas)
    expect(w.text()).toContain('Luis Gómez')
    expect(w.find('a[href^="mailto:comentarios@ejemplo.gov.co"]').exists()).toBe(true)
    const doc = w.find('a[href="https://ejemplo.gov.co/hv.pdf"]')
    expect(doc.attributes('rel')).toContain('noopener')
    expect(w.find('a[href^="mailto:comentarios@ejemplo.gov.co"]').attributes('href')).toContain('subject=Comentario%20sobre%20aspirante%20a%20Secretario')
    expect(w.text()).toContain('1 de diciembre de 2026')
    expect(doc.text()).toContain('abre en pestaña nueva')
  })

  it('sin documento dice «No disponible»; sin proceso pone un guion', async () => {
    leer.mockResolvedValue({ data: [hoja({ documento_url: null, proceso: null })] })
    const w = await montar(Hojas)
    expect(w.text()).toContain('No disponible')
    expect(w.find('a[target=_blank]').exists()).toBe(false)
  })

  it('vacío o API caída: lo dice con palabras', async () => {
    leer.mockResolvedValue({ data: [] })
    expect((await montar(Hojas)).find('[role=status]').text()).toContain('No hay hojas de vida publicadas')
    leer.mockRejectedValue(new Error('x'))
    expect((await montar(Hojas)).find('[role=status]').exists()).toBe(true)
  })
})
