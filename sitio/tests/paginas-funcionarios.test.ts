/**
 * Perfil de quien dirige una dependencia y directorio de funcionarios (Alcalde, secretarios,
 * directivos y servidores), con foto o el icono de usuario.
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
  uuid: 'u-gob', nombre: 'Secretaría de Gobierno', tipo: 'secretaria', responsable_nombre: 'Luz Duarte Rivas',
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

const funcionarios = [
  { origen: 'responsable', uuid: 'u-alc', nombre: 'Carlos Pinedo', cargo: 'Alcalde Distrital', perfil: 'alcalde', perfil_etiqueta: 'Alcalde', dependencia: 'Despacho del Alcalde', dependencia_uuid: 'u-alc', es_responsable: true, foto_url: '/api/v1/dependencias/u-alc/responsable/foto' },
  { origen: 'responsable', uuid: 'u-gob', nombre: 'Luz Duarte Rivas', cargo: 'Secretario', perfil: 'secretario', perfil_etiqueta: 'Secretario', dependencia: 'Secretaría de Gobierno', dependencia_uuid: 'u-gob', es_responsable: true, foto_url: null },
  { origen: 'responsable', uuid: 'u-jur', nombre: 'José Martínez', cargo: 'Director Jurídico', perfil: 'directivo', perfil_etiqueta: 'Directivo', dependencia: 'Dirección Jurídica', dependencia_uuid: 'u-jur', es_responsable: true, foto_url: null },
  { origen: 'servidor', uuid: 'p-1', nombre: 'Joaquín Charris', cargo: 'Técnico Operativo', perfil: 'funcionario', perfil_etiqueta: 'Funcionario', dependencia: 'Secretaría de Gobierno', dependencia_uuid: 'u-gob', es_responsable: false, foto_url: null },
]

const responder = (laFicha: unknown) => {
  leer.mockImplementation(async (ruta: string) => {
    if (ruta === '/dependencias') {
      return { data: dependencias }
    }

    return ruta === '/funcionarios' ? { data: funcionarios, meta: { last_page: 1 } } : { data: laFicha }
  })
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

  it('sin foto muestra el icono de usuario y con foto muestra la imagen de la mediateca', async () => {
    responder(ficha())
    const sinFoto = await montar(Perfil)
    expect(sinFoto.find('[data-avatar] img').exists()).toBe(false)
    expect(sinFoto.find('[data-avatar] svg[aria-hidden="true"]').exists()).toBe(true)
    sinFoto.unmount()

    responder(ficha({ responsable_foto_url: '/api/v1/dependencias/u-gob/responsable/foto' }))
    const conFoto = await montar(Perfil)
    expect(conFoto.get('[data-avatar] img').attributes()).toMatchObject({ src: '/api/v1/dependencias/u-gob/responsable/foto', alt: '' })
  })

  it('quien dirige una Dirección no ve «Otras Secretarías» sino «Secretarías»', async () => {
    responder(ficha({ tipo: 'direccion' }))
    const w = await montar(Perfil)

    expect(w.findAll('h2').map((t) => t.text())).toContain('Secretarías')
    expect(w.findAll('h2').map((t) => t.text())).not.toContain('Otras Secretarías')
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

describe('directorio de funcionarios', () => {
  const nombres = (w: Awaited<ReturnType<typeof montar>>) => w.findAll('tbody th').map((c) => c.text())

  it('lista al Alcalde, secretarios, directivos y servidores juntos y enlaza al perfil y a la dependencia', async () => {
    responder(null)
    const w = await montar(Funcionarios)

    expect(nombres(w)).toEqual(['Carlos Pinedo', 'Luz Duarte Rivas', 'José Martínez', 'Joaquín Charris'])
    expect(w.find('tbody a[href="/dependencias/u-gob/responsable"]').exists()).toBe(true)
    expect(w.find('tbody a[href="/transparencia/informacion-entidad/directorio-servidores/p-1"]').exists()).toBe(true)
    expect(w.find('tbody a[href="/dependencias/u-gob"]').text()).toBe('Secretaría de Gobierno')
    expect(w.get('[role="status"]').text()).toBe('4 funcionarios')
  })

  it('cada fila lleva su foto o el icono de usuario y marca a quien es responsable', async () => {
    responder(null)
    const w = await montar(Funcionarios)
    const avatares = w.findAll('[data-avatar]')

    expect(avatares).toHaveLength(4)
    expect(avatares[0]!.get('img').attributes('src')).toBe('/api/v1/dependencias/u-alc/responsable/foto')
    expect(avatares[1]!.find('img').exists()).toBe(false)
    expect(avatares[1]!.find('svg').exists()).toBe(true)
    expect(w.findAll('.badge').map((b) => b.text())).toEqual(['Responsable', 'Responsable', 'Responsable'])
  })

  it('filtra por perfil, dependencia, responsabilidad y cargo o nombre sin distinguir tildes', async () => {
    responder(null)
    const w = await montar(Funcionarios)

    await w.get('#filtro-perfil').setValue('secretario')
    expect(nombres(w)).toEqual(['Luz Duarte Rivas'])
    await w.get('#filtro-perfil').setValue('')

    await w.get('#filtro-dependencia').setValue('u-gob')
    expect(nombres(w)).toEqual(['Luz Duarte Rivas', 'Joaquín Charris'])
    await w.get('#filtro-responsable').setValue('no')
    expect(nombres(w)).toEqual(['Joaquín Charris'])
    await w.get('#filtro-dependencia').setValue('')
    await w.get('#filtro-responsable').setValue('')

    await w.get('#filtro-cargo').setValue('juridico')
    expect(nombres(w)).toEqual(['José Martínez'])
    expect(w.get('[role="status"]').text()).toBe('1 funcionario')
  })

  it('pide todas las páginas del directorio', async () => {
    leer.mockImplementation(async (_ruta: string, opciones: { query: { page: number } }) => ({
      data: [funcionarios[opciones.query.page - 1]],
      meta: { last_page: 2 },
    }))
    const w = await montar(Funcionarios)

    expect(nombres(w)).toEqual(['Carlos Pinedo', 'Luz Duarte Rivas'])
    expect(leer).toHaveBeenCalledTimes(2)
  })

  it('avisa cuando la API no responde', async () => {
    falla = true
    const w = await montar(Funcionarios)

    expect(w.get('[role="alert"]').text()).toContain('No fue posible cargar la información')
  })

  it('no tiene violaciones de accesibilidad', async () => {
    responder(null)
    const w = await montar(Funcionarios)

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
  })
})
