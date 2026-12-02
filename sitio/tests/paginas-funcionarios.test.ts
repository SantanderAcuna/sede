/**
 * Perfil de quien dirige una dependencia y lista de directivos y responsables.
 *
 * Los auto-imports de Nuxt se sustituyen por dobles mínimos. Se comprueba lo que ve la
 * ciudadanía: lo publicado, lo que falta dicho con palabras, la caída de la API y los filtros.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { Suspense, h, ref } from 'vue'
import { violacionesAxe } from './ayudas/axe'

const leer = vi.fn()
vi.mock('~/composables/useClienteApi', () => ({ useClienteApi: () => ({ leer }) }))

import Perfil from '../app/pages/dependencias/[uuid]/responsable.vue'
import Funcionarios from '../app/pages/funcionarios.vue'

const NuxtLink = { props: ['to'], template: '<a :href="to"><slot /></a>' }

async function montar(pagina: object) {
  const w = mount(
    { render: () => h('div', [h(Suspense, null, { default: () => h(pagina) })]) },
    { attachTo: document.body, global: { stubs: { NuxtLink } } },
  )
  await flushPromises()
  return w
}

const dependencias = [
  { id: 1, uuid: 'u-gob', nombre: 'Secretaría de Gobierno', padre_id: null, tipo: 'secretaria', tipo_etiqueta: 'Secretaría', responsable_nombre: 'Luz Duarte Rivas', responsable_cargo: 'Secretaria de Gobierno' },
  { id: 2, uuid: 'u-jur', nombre: 'Dirección Jurídica', padre_id: null, tipo: 'direccion', tipo_etiqueta: 'Dirección', responsable_nombre: 'José Martínez', responsable_cargo: 'Director Jurídico' },
  { id: 3, uuid: 'u-sal', nombre: 'Secretaría de Salud', padre_id: null, tipo: 'secretaria', tipo_etiqueta: 'Secretaría', responsable_nombre: null },
]

const ficha = (extra: Record<string, unknown> = {}) => ({
  uuid: 'u-gob', nombre: 'Secretaría de Gobierno', responsable_nombre: 'Luz Duarte Rivas',
  responsable_cargo: 'Secretaria de Gobierno',
  responsable_perfil: { formacion: ['Abogada.'], experiencia: ['Dirección Jurídica.'], resumen: [] },
  ...extra,
})

let falla = false

beforeEach(() => {
  falla = false
  leer.mockReset()
  vi.stubGlobal('useAsyncData', async (_k: string, fn: () => Promise<unknown>) => (
    falla
      ? { data: ref(null), error: ref(new Error('caída')) }
      : { data: ref(await fn()), error: ref(null) }
  ))
  vi.stubGlobal('useHead', vi.fn())
  vi.stubGlobal('useRoute', () => ({ params: { uuid: 'u-gob' }, query: {} }))
})
afterEach(() => {
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

const responder = (laFicha: unknown) => {
  leer.mockImplementation(async (ruta: string) => ruta === '/dependencias' ? { data: dependencias } : { data: laFicha })
}

describe('perfil del responsable', () => {
  it('muestra nombre, cargo, formación, experiencia, la dependencia y las otras secretarías', async () => {
    responder(ficha())
    const w = await montar(Perfil)

    expect(w.get('h1').text()).toBe('Luz Duarte Rivas')
    expect(w.text()).toContain('Secretaria de Gobierno')
    expect(w.findAll('h2').map((t) => t.text())).toEqual(['Formación', 'Experiencia', 'Otras Secretarías'])
    expect(w.find('a[href="/dependencias/u-gob"]').text()).toContain('Información sobre Secretaría de Gobierno')
    // Las otras secretarías no incluyen la propia ni unidades que no son secretarías.
    expect(w.findAll('nav a').map((a) => a.text())).toEqual(['Secretaría de Salud'])
  })

  it('dice con palabras que la formación y la experiencia no están publicadas', async () => {
    responder(ficha({ responsable_perfil: { formacion: [], experiencia: [], resumen: [] } }))
    const w = await montar(Perfil)

    expect(w.text()).toContain('Formación y experiencia sin publicar.')
  })

  it('sin responsable publicado no inventa un perfil y ofrece volver', async () => {
    responder(ficha({ responsable_nombre: null }))
    const w = await montar(Perfil)

    expect(w.find('h1').exists()).toBe(false)
    expect(w.get('[role="status"]').text()).toContain('todavía no ha publicado')
    expect(w.find('a[href="/dependencias"]').exists()).toBe(true)
  })

  it('avisa cuando la API no responde', async () => {
    falla = true
    const w = await montar(Perfil)

    expect(w.get('[role="alert"]').text()).toContain('No fue posible cargar el perfil')
  })

  it('no tiene violaciones de accesibilidad', async () => {
    responder(ficha())
    const w = await montar(Perfil)

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
  })
})

describe('directivos y responsables', () => {
  const nombres = (w: Awaited<ReturnType<typeof montar>>) => w.findAll('tbody th').map((c) => c.text())

  it('lista solo las dependencias con responsable y enlaza al perfil y a la dependencia', async () => {
    responder(null)
    const w = await montar(Funcionarios)

    expect(nombres(w)).toEqual(['Luz Duarte Rivas', 'José Martínez'])
    expect(w.find('tbody a[href="/dependencias/u-gob/responsable"]').exists()).toBe(true)
    expect(w.find('tbody a[href="/dependencias/u-gob"]').text()).toBe('Secretaría de Gobierno')
    expect(w.get('[role="status"]').text()).toBe('2 responsables')
  })

  it('filtra por dependencia, por clase de unidad y por cargo sin distinguir tildes', async () => {
    responder(null)
    const w = await montar(Funcionarios)

    await w.get('#filtro-dependencia').setValue('u-jur')
    expect(nombres(w)).toEqual(['José Martínez'])
    await w.get('#filtro-dependencia').setValue('')

    await w.get('#filtro-tipo').setValue('secretaria')
    expect(nombres(w)).toEqual(['Luz Duarte Rivas'])
    await w.get('#filtro-tipo').setValue('')

    await w.get('#filtro-cargo').setValue('juridico')
    expect(nombres(w)).toEqual(['José Martínez'])
    expect(w.get('[role="status"]').text()).toBe('1 responsable')
  })

  it('no tiene violaciones de accesibilidad', async () => {
    responder(null)
    const w = await montar(Funcionarios)

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
  })
})
