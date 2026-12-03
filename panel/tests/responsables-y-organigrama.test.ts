/**
 * Servidores por perfil y estructura orgánica en el panel.
 *
 * Lo que se protege: que el Alcalde, los secretarios, los directivos y los funcionarios tengan cada uno
 * su vista (con foto o icono de usuario y la marca de responsable); que la estructura orgánica deje
 * crear, mover, editar y retirar dependencias con sus datos completos; y que el menú y las rutas
 * respeten el orden de la matriz y los permisos.
 */
import axe from 'axe-core'
import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { conSesion } from './ayudas/sesion'

vi.mock('../src/api/servidores', () => ({ listar: vi.fn(), retirar: vi.fn() }))
vi.mock('../src/api/dependencias', () => ({ listarTodas: vi.fn(), actualizar: vi.fn(), retirar: vi.fn() }))
vi.mock('../src/api/referencias', () => ({ obtener: vi.fn() }))

import * as apiDependencias from '../src/api/dependencias'
import { ErrorApi } from '../src/api/client'
import * as apiReferencias from '../src/api/referencias'
import * as apiServidores from '../src/api/servidores'
import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import { PERMISO_POR_RUTA } from '../src/config/permisos'
import enrutadorReal from '../src/router/index'
import AvatarPersona from '../src/components/AvatarPersona.vue'
import OrganigramaView from '../src/views/admin/OrganigramaView.vue'
import ServidoresListaView from '../src/views/admin/servidores/ServidoresListaView.vue'
import { cambiosAlMover, entradaDe, filasDeEstructura } from '../src/views/admin/organigrama-logica'

const servidores = vi.mocked(apiServidores)
const dependencias = vi.mocked(apiDependencias)
const refs = vi.mocked(apiReferencias)

const dependencia = (extra: Partial<apiDependencias.DependenciaPanelItem>): apiDependencias.DependenciaPanelItem => ({
  id: 1, uuid: 'u-1', nombre: 'Despacho del Alcalde', codigo: null, nivel_jerarquia: 1, tipo: 'despacho', tipo_etiqueta: 'Despacho',
  mision: null, vision: null, fuente_url: null, secciones: [], responsable_perfil: {}, padre_id: null, entidad_id: 1, correo: null,
  extension: null, funciones: null, responsable_nombre: null, responsable_cargo: null, orden: 1,
  imagen_url: null, organigrama_url: null, responsable_foto_url: null, ...extra,
})

const servidor = (extra: Partial<apiServidores.ServidorPanelItem> = {}): apiServidores.ServidorPanelItem => ({
  uuid: 's-1', nombres_apellidos: 'Carlos Pinedo Cuello', numero_documento: null, tipo_documento: null,
  pais_nacimiento_id: null, departamento_nacimiento_id: null, ciudad_nacimiento: null, es_pep: false,
  perfil: 'alcalde', perfil_etiqueta: 'Alcalde', es_responsable: true, foto_url: '/api/v1/panel/servidores/s-1/foto',
  fecha_publicacion: '2026-12-01T00:00:00Z', retirado_en: null,
  vinculacion: { id: 1, dependencia_id: 7, tipo_vinculacion_id: 2, cargo: 'Alcalde Distrital', correo_institucional: null, telefono_institucional: null, escala_salarial_id: null, desde: '2025-01-01', hasta: null, acto: null, fecha_publicacion: null },
  ...extra,
})

const rutas = () => createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/s', name: 'panel.servidores', component: { template: '<i/>' } },
    { path: '/s/nuevo', name: 'panel.servidores.nuevo', component: { template: '<i/>' } },
    { path: '/s/:uuid/editar', name: 'panel.servidores.editar', component: { template: '<i/>' } },
    { path: '/o', name: 'panel.organigrama', component: { template: '<i/>' } },
    { path: '/d/nueva', name: 'panel.catalogos.dependencias.nueva', component: { template: '<i/>' } },
    { path: '/d/:id/editar', name: 'panel.catalogos.dependencias.editar', component: { template: '<i/>' } },
  ],
})

async function montar(componente: object, ruta: string, props: Record<string, unknown> = {}) {
  const router = rutas()
  await router.push(ruta)
  await router.isReady()
  const w = mount(componente, { props, global: { plugins: [router], stubs: { FaIcon: true, teleport: true } } })
  await flushPromises()
  return w
}

beforeEach(() => {
  vi.clearAllMocks()
  conSesion()
  refs.obtener.mockResolvedValue({ dependencias: [{ id: 7, nombre: 'Despacho', entidad_id: 1, dependencia_padre_id: null, nivel_jerarquia: 1 }] } as unknown as Awaited<ReturnType<typeof apiReferencias.obtener>>)
})

describe('AvatarPersona', () => {
  it('con foto la muestra decorativa; sin foto o si falla muestra el icono de usuario', async () => {
    const con = mount(AvatarPersona, { props: { url: '/foto.jpg' } })
    expect(con.get('img').attributes('alt')).toBe('')
    await con.get('img').trigger('error')
    expect(con.find('img').exists()).toBe(false)
    expect(con.get('[data-sin-foto]').attributes('aria-hidden')).toBe('true')

    expect(mount(AvatarPersona, { props: { url: null } }).find('[data-sin-foto]').exists()).toBe(true)
  })
})

describe('servidores por perfil', () => {
  const lista = [
    servidor(),
    servidor({ uuid: 's-2', nombres_apellidos: 'Luz Duarte', perfil: 'secretario', perfil_etiqueta: 'Secretario', foto_url: null, vinculacion: { ...servidor().vinculacion!, cargo: 'Secretario' } }),
    servidor({ uuid: 's-3', nombres_apellidos: 'Liliana Caicedo', perfil: 'directivo', perfil_etiqueta: 'Directivo', es_responsable: true, foto_url: null }),
    servidor({ uuid: 's-4', nombres_apellidos: 'Joaquín Charris', perfil: 'funcionario', perfil_etiqueta: 'Funcionario', es_responsable: false, foto_url: null, numero_documento: '1084737132' }),
  ]
  const nombres = (w: Awaited<ReturnType<typeof montar>>) => w.findAll('tbody tr').map((fila) => fila.text())

  beforeEach(() => servidores.listar.mockResolvedValue({ data: lista, meta: {} as never }))

  it('sin perfil lista a todos, con su perfil, la marca de responsable y «Sin documento»', async () => {
    const w = await montar(ServidoresListaView, '/s')

    expect(w.get('h1').text()).toBe('Servidores públicos')
    expect(nombres(w)).toHaveLength(4)
    expect(w.text()).toContain('Sin documento')
    expect(w.text()).toContain('1084737132')
    expect(w.findAll('tbody tr')[0]!.text()).toContain('Responsable')
    expect(w.findAll('tbody tr')[3]!.text()).not.toContain('Responsable')
  })

  it.each([
    ['alcalde', 'Alcaldes', ['Carlos Pinedo Cuello']],
    ['secretario', 'Secretarios', ['Luz Duarte']],
    ['directivo', 'Directivos', ['Liliana Caicedo']],
    ['funcionario', 'Funcionarios', ['Joaquín Charris']],
  ] as const)('el perfil %s muestra solo a quienes le corresponden', async (perfil, titulo, esperados) => {
    const w = await montar(ServidoresListaView, '/s', { perfil })

    expect(w.get('h1').text()).toBe(titulo)
    expect(w.findAll('tbody tr').map((fila) => esperados.some((n) => fila.text().includes(n)))).toEqual([true])
  })

  it('cada fila lleva su foto o el icono de usuario', async () => {
    const w = await montar(ServidoresListaView, '/s', { perfil: 'alcalde' })
    expect(w.get('tbody [data-avatar] img').attributes('src')).toBe('/api/v1/panel/servidores/s-1/foto')

    const sin = await montar(ServidoresListaView, '/s', { perfil: 'secretario' })
    expect(sin.find('tbody [data-avatar] img').exists()).toBe(false)
    expect(sin.find('tbody [data-avatar] svg').exists()).toBe(true)
  })

  it('un perfil sin nadie dice que aún no hay registros de ese perfil', async () => {
    servidores.listar.mockResolvedValue({ data: [servidor({ perfil: 'directivo' })], meta: {} as never })
    const w = await montar(ServidoresListaView, '/s', { perfil: 'alcalde' })

    expect(w.text()).toContain('Aún no hay alcaldes registrados')
    expect(w.find('tbody').exists()).toBe(false)
  })
})

describe('lógica de la estructura orgánica', () => {
  const arbol = () => [
    dependencia({ id: 4, nombre: 'Tesorería', padre_id: 2, orden: 1 }),
    dependencia({ id: 3, nombre: 'Salud', padre_id: null, orden: 2 }),
    dependencia({ id: 2, nombre: 'Hacienda', padre_id: 1, orden: 1 }),
    dependencia({ id: 1, nombre: 'Despacho', padre_id: null, orden: 1 }),
    dependencia({ id: 9, nombre: 'Huérfana', padre_id: 77, orden: 3 }),
  ]

  it('ordena cada dependencia antes de sus adscritas, por orden y nombre, y no pierde una sin padre', () => {
    expect(filasDeEstructura(arbol()).map((f) => [f.dependencia.nombre, f.nivel])).toEqual([
      ['Despacho', 0], ['Hacienda', 1], ['Tesorería', 2], ['Salud', 0], ['Huérfana', 0],
    ])
  })

  it('al bajar o subir renumera a las hermanas y devuelve solo los cambios', () => {
    const filas = filasDeEstructura(arbol())

    expect(cambiosAlMover(filas, 1, 1)).toEqual([{ id: 3, orden: 1 }, { id: 1, orden: 2 }])
    expect(cambiosAlMover(filas, 3, -1)).toEqual([{ id: 3, orden: 1 }, { id: 1, orden: 2 }])
  })

  it('no hace nada en los extremos ni con una dependencia que no existe', () => {
    const filas = filasDeEstructura(arbol())

    expect(cambiosAlMover(filas, 1, -1)).toEqual([])
    expect(cambiosAlMover(filas, 9, 1)).toEqual([])
    expect(cambiosAlMover(filas, 999, 1)).toEqual([])
  })

  it('con órdenes repetidos igual logra mover, porque renumera de 1 a n', () => {
    const filas = filasDeEstructura([dependencia({ id: 1, nombre: 'A', orden: 0 }), dependencia({ id: 2, nombre: 'B', orden: 0 })])

    expect(cambiosAlMover(filas, 1, 1)).toEqual([{ id: 2, orden: 1 }, { id: 1, orden: 2 }])
  })

  it('reenvía la dependencia completa al guardar un cambio, para no borrar lo que no se toca', () => {
    const d = dependencia({ id: 5, nombre: 'Cultura', mision: 'Texto', funciones: 'F1', responsable_nombre: 'Ana', secciones: [{ titulo: 'T', parrafos: ['p'] }] })

    expect(entradaDe(d, { orden: 7 })).toMatchObject({ nombre: 'Cultura', entidad_id: 1, mision: 'Texto', funciones: 'F1', responsable_nombre: 'Ana', orden: 7, secciones: [{ titulo: 'T', parrafos: ['p'] }] })
  })
})

describe('pantalla de estructura orgánica', () => {
  const datos = () => [
    dependencia({ id: 1, nombre: 'Despacho del Alcalde', responsable_nombre: 'Carlos Pinedo Cuello', responsable_cargo: 'Alcalde Distrital', correo: 'alcalde@santamarta.gov.co', extension: '101', mision: 'M' }),
    dependencia({ id: 2, nombre: 'Secretaría de Gobierno', padre_id: 1, organigrama_url: '/api/v1/dependencias/u-2/organigrama', orden: 1 }),
    dependencia({ id: 3, nombre: 'Secretaría de Cultura', padre_id: 1, orden: 2 }),
  ]
  const listar = () => dependencias.listarTodas.mockResolvedValue(datos())

  it('muestra la jerarquía con los datos completos de cada dependencia', async () => {
    listar()
    const w = await montar(OrganigramaView, '/o')
    const filas = w.findAll('[data-dependencia]')

    expect(filas).toHaveLength(3)
    expect(filas[0]!.text()).toContain('Carlos Pinedo Cuello')
    expect(filas[0]!.text()).toContain('Alcalde Distrital')
    expect(filas[0]!.text()).toContain('alcalde@santamarta.gov.co · ext. 101')
    expect(filas[1]!.find('[data-nivel="1"]').exists()).toBe(true)
    expect(filas[1]!.text()).toContain('Sin responsable publicado')
    expect(w.text()).not.toContain('Contenido')
    expect(w.find('[data-apartado]').exists()).toBe(false)
    expect(w.get('[role="status"]').text()).toBe('3 dependencias, 1 con organigrama de procedimientos.')
  })

  it('ofrece crear, editar, crear una adscrita y retirar, con enlaces a los formularios existentes', async () => {
    listar()
    const w = await montar(OrganigramaView, '/o')

    expect(w.findAll('a').some((a) => a.text() === 'Nueva dependencia' && a.attributes('href') === '/d/nueva')).toBe(true)
    expect(w.findAll('[data-dependencia]')[1]!.get('[data-editar]').attributes('href')).toBe('/d/2/editar')
    expect(w.findAll('[data-dependencia]')[1]!.get('[data-adscrita]').attributes('href')).toBe('/d/nueva?padre=2')
    expect(w.findAll('[data-retirar]')).toHaveLength(3)
  })

  it('subir una dependencia guarda solo los órdenes que cambian, con el cuerpo completo, y recarga', async () => {
    listar()
    dependencias.actualizar.mockResolvedValue(dependencia({}))
    const w = await montar(OrganigramaView, '/o')

    await w.findAll('[data-dependencia]')[2]!.get('[data-subir]').trigger('click')
    await flushPromises()

    expect(dependencias.actualizar).toHaveBeenCalledTimes(2)
    expect(dependencias.actualizar).toHaveBeenCalledWith(3, expect.objectContaining({ nombre: 'Secretaría de Cultura', orden: 1, dependencia_padre_id: 1, entidad_id: 1 }))
    expect(dependencias.actualizar).toHaveBeenCalledWith(2, expect.objectContaining({ nombre: 'Secretaría de Gobierno', orden: 2 }))
    expect(dependencias.listarTodas).toHaveBeenCalledTimes(2)
    expect(w.text()).toContain('«Secretaría de Cultura» subió en la estructura.')
  })

  it('subir la primera de sus hermanas no llama al servidor', async () => {
    listar()
    const w = await montar(OrganigramaView, '/o')

    await w.findAll('[data-dependencia]')[1]!.get('[data-subir]').trigger('click')
    await flushPromises()

    expect(dependencias.actualizar).not.toHaveBeenCalled()
  })

  it('si el servidor rechaza el cambio de orden lo dice y no avisa éxito', async () => {
    listar()
    dependencias.actualizar.mockRejectedValue(new ErrorApi('Ya existe una dependencia con ese nombre', 422))
    const w = await montar(OrganigramaView, '/o')

    await w.findAll('[data-dependencia]')[2]!.get('[data-subir]').trigger('click')
    await flushPromises()

    expect(w.get('[role="alert"]').text()).toContain('Ya existe una dependencia')
    expect(w.text()).not.toContain('subió en la estructura')
  })

  it('retirar pide confirmación con motivo y recarga la estructura', async () => {
    listar()
    dependencias.retirar.mockResolvedValue()
    const w = await montar(OrganigramaView, '/o')

    await w.findAll('[data-dependencia]')[2]!.get('[data-retirar]').trigger('click')
    await flushPromises()
    expect(dependencias.retirar).not.toHaveBeenCalled()
    await w.get('textarea').setValue('Se fusiona con otra')
    const confirmar = w.findAll('button').find((b) => b.text().includes('Sí, retirar'))!
    await confirmar.trigger('click')
    await flushPromises()

    expect(dependencias.retirar).toHaveBeenCalledWith(3, 'Se fusiona con otra')
    expect(dependencias.listarTodas).toHaveBeenCalledTimes(2)
    expect(w.text()).toContain('«Secretaría de Cultura» se retiró de la estructura.')
  })

  it('es una lista de tarjetas que se adapta al ancho, no una tabla, con rótulos que el lector de pantalla anuncia', async () => {
    listar()
    const w = await montar(OrganigramaView, '/o')

    expect(w.find('table').exists()).toBe(false)
    expect(w.get('ul[aria-label="Estructura orgánica de la Alcaldía"]').findAll('li')).toHaveLength(3)
    const tarjeta = w.findAll('[data-dependencia]')[0]!
    expect(tarjeta.findAll('dt').map((t) => t.text())).toEqual(['Dependencia', 'Responsable', 'Contacto', 'Acciones'])
    // En pantallas anchas los rótulos se ven en una cabecera común; el lector de pantalla los oye en cada tarjeta.
    expect(tarjeta.findAll('dt').filter((t) => t.classes().includes('xl:sr-only')).map((t) => t.text())).toEqual(['Responsable', 'Contacto'])
    expect(w.find('[aria-hidden="true"].xl\\:grid').exists()).toBe(true)
  })

  it('cada nivel de la jerarquía se sangra, hasta un tope, y la raíz lleva otro acento que sus adscritas', async () => {
    dependencias.listarTodas.mockResolvedValue([
      dependencia({ id: 1, nombre: 'Raíz', padre_id: null }),
      dependencia({ id: 2, nombre: 'Hija', padre_id: 1 }),
      dependencia({ id: 3, nombre: 'Nieta', padre_id: 2 }),
      dependencia({ id: 4, nombre: 'Bisnieta', padre_id: 3 }),
      dependencia({ id: 5, nombre: 'Tataranieta', padre_id: 4 }),
      dependencia({ id: 6, nombre: 'Quinta', padre_id: 5 }),
    ])
    const w = await montar(OrganigramaView, '/o')
    const tarjetas = w.findAll('[data-dependencia]')

    expect(tarjetas.map((t) => (t.element as HTMLElement).style.getPropertyValue('--nivel'))).toEqual(['0', '1', '2', '3', '4', '4'])
    expect(tarjetas[0]!.classes()).toContain('border-gov-blue')
    expect(tarjetas[1]!.classes()).toContain('border-sky-400')
    expect(tarjetas[2]!.classes()).toContain('border-slate-300')
  })

  it('al subir o bajar la lista se queda a la vista mientras recarga, sin volver a «Cargando…»', async () => {
    listar()
    dependencias.actualizar.mockResolvedValue({} as never)
    const w = await montar(OrganigramaView, '/o')
    let terminar: (filas: ReturnType<typeof datos>) => void = () => undefined
    dependencias.listarTodas.mockReturnValueOnce(new Promise((resolver) => { terminar = resolver }))

    await w.findAll('[data-dependencia]')[2]!.get('[data-subir]').trigger('click')
    await flushPromises()

    expect(w.text()).not.toContain('Cargando…')
    expect(w.findAll('[data-dependencia]')).toHaveLength(3)
    terminar(datos())
    await flushPromises()
    expect(w.findAll('[data-dependencia]')).toHaveLength(3)
  })

  it('no tiene violaciones de accesibilidad detectables sin diseño (WCAG 2 A y AA, sin contraste)', async () => {
    listar()
    const w = await montar(OrganigramaView, '/o')
    document.body.appendChild(w.element)

    const resultado = await axe.run(w.element as HTMLElement, {
      runOnly: ['wcag2a', 'wcag2aa'],
      rules: { 'color-contrast': { enabled: false } },
    })

    expect(resultado.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([])
  })

  it('sin permisos de crear, editar y eliminar solo se ve la estructura', async () => {
    conSesion(['dependencias.ver'])
    listar()
    const w = await montar(OrganigramaView, '/o')

    expect(w.findAll('[data-dependencia]')).toHaveLength(3)
    expect(w.find('[data-subir]').exists()).toBe(false)
    expect(w.find('[data-editar]').exists()).toBe(false)
    expect(w.find('[data-adscrita]').exists()).toBe(false)
    expect(w.find('[data-retirar]').exists()).toBe(false)
    expect(w.findAll('a').some((a) => a.text() === 'Nueva dependencia')).toBe(false)
  })

  it('dice la verdad en vacío y en error, y permite reintentar', async () => {
    dependencias.listarTodas.mockResolvedValue([])
    expect((await montar(OrganigramaView, '/o')).text()).toContain('Aún no hay dependencias')

    dependencias.listarTodas.mockRejectedValue(new ErrorApi('El servidor no pudo listar las dependencias.', 422, null))
    const w = await montar(OrganigramaView, '/o')
    expect(w.get('[role="alert"]').text()).toContain('El servidor no pudo listar las dependencias.')
    dependencias.listarTodas.mockResolvedValue([dependencia({})])
    await w.get('[role="alert"] button').trigger('click')
    await flushPromises()
    expect(w.findAll('[data-dependencia]')).toHaveLength(1)
  })
})

describe('menú y rutas', () => {
  const items = GRUPOS_NAVEGACION.flatMap((g) => g.items)

  it('«Estructura orgánica» es un módulo (ya no «pendiente») con su ruta y su permiso', () => {
    const item = items.find((i) => i.label === 'Estructura orgánica - organigrama')

    expect(item?.ruta).toBe('/configuracion/catalogos/dependencias/organigrama')
    expect(item?.enConstruccion).toBeUndefined()
    expect(PERMISO_POR_RUTA['/configuracion/catalogos/dependencias/organigrama']).toBe('dependencias.ver')
    expect(enrutadorReal.getRoutes().find((r) => r.name === 'panel.organigrama')?.meta.permiso).toBe('dependencias.ver')
  })

  it('Alcaldes, Secretarios, Directivos y Funcionarios van uno tras otro justo después de «Servidores públicos»', () => {
    const etiquetas = items.map((i) => i.label)
    const inicio = etiquetas.indexOf('Servidores públicos')

    expect(etiquetas.slice(inicio, inicio + 5)).toEqual(['Servidores públicos', 'Alcaldes', 'Secretarios', 'Directivos', 'Funcionarios'])
  })

  it.each([
    ['alcaldes', 'alcalde'], ['secretarios', 'secretario'], ['directivos', 'directivo'], ['funcionarios', 'funcionario'],
  ])('la ruta de %s abre la lista del perfil %s con el permiso de ver servidores', (ruta, perfil) => {
    const registrada = enrutadorReal.getRoutes().find((r) => r.name === `panel.servidores.${ruta}`)

    expect(registrada?.path).toBe(`/configuracion/servidores/${ruta}`)
    expect(registrada?.meta.permiso).toBe('servidores.ver')
    expect(PERMISO_POR_RUTA[`/configuracion/servidores/${ruta}`]).toBe('servidores.ver')
    expect(items.find((i) => i.ruta === `/configuracion/servidores/${ruta}`)).toBeDefined()
    const props = registrada?.props.default
    expect(typeof props === 'function' ? props(registrada as never) : props).toEqual({ perfil })
  })
})
