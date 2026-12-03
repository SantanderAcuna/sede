/**
 * F3 · Panel: servidores (con formación y experiencia), escalas salariales y hojas de vida (1.14).
 *
 * Lo que importa: que formación y experiencia se precarguen y se reenvíen completas (el servidor
 * reemplaza las listas, así que un envío parcial borraría datos), que los errores por fila lleguen
 * al campo, y que cada pantalla diga la verdad en vacío, error y permisos.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { conSesion } from './ayudas/sesion'

vi.mock('../src/api/servidores', () => ({ listar: vi.fn(), obtener: vi.fn(), retirarContrato: vi.fn(), obtenerContrato: vi.fn(), guardarContrato: vi.fn(), crear: vi.fn(), actualizar: vi.fn(), retirar: vi.fn(), listarResponsables: vi.fn().mockResolvedValue([]) }))
vi.mock('../src/api/escalas', () => ({ listar: vi.fn(), crear: vi.fn(), actualizar: vi.fn(), retirar: vi.fn() }))
vi.mock('../src/api/hojas', () => ({ listar: vi.fn(), crear: vi.fn(), actualizar: vi.fn(), retirar: vi.fn() }))
vi.mock('../src/api/referencias', () => ({ obtener: vi.fn() }))

import * as apiServidores from '../src/api/servidores'
import * as apiEscalas from '../src/api/escalas'
import * as apiHojas from '../src/api/hojas'
import * as apiReferencias from '../src/api/referencias'
import { PERMISO_POR_RUTA } from '../src/config/permisos'
import enrutadorReal from '../src/router/index'
import EscalaFormularioView from '../src/views/admin/escalas/EscalaFormularioView.vue'
import EscalasListaView from '../src/views/admin/escalas/EscalasListaView.vue'
import HojasVidaListaView from '../src/views/admin/hojas-vida/HojasVidaListaView.vue'
import ServidorFormularioView from '../src/views/admin/servidores/ServidorFormularioView.vue'
import ServidoresListaView from '../src/views/admin/servidores/ServidoresListaView.vue'
import {
  experienciasDeFilas, filasDeExperiencias, filasDeFormaciones, formacionesDeFilas,
} from '../src/views/admin/servidores/servidores-logica'

const servidores = vi.mocked(apiServidores)
const escalas = vi.mocked(apiEscalas)
const hojas = vi.mocked(apiHojas)
const refs = vi.mocked(apiReferencias)

const UUID = '11111111-1111-4111-8111-111111111111'

const referencias = {
  entidades: [], sedes: [], municipios: [], tipos_contacto: [], ubicaciones_menu: [], roles: [], personas: [],
  dependencias: [{ id: 7, nombre: 'Despacho', entidad_id: 1, dependencia_padre_id: null, nivel_jerarquia: 1 }],
  departamentos: [{ id: 1, codigo: '47', nombre: 'Magdalena' }],
  tipos_documento: [{ id: 1, codigo: 'CC', nombre: 'Cédula' }],
  tipos_vinculacion: [{ id: 2, codigo: 'servidor_publico', nombre: 'Servidor público' }],
  niveles_educativos: [{ id: 5, codigo: 'pro', nombre: 'Profesional' }, { id: 6, codigo: 'esp', nombre: 'Especialización' }],
  escalas: [{ id: 9, codigo: 'E1', grado: '01', categoria: null }],
} as unknown as Awaited<ReturnType<typeof apiReferencias.obtener>>

const servidor = (extra: Partial<apiServidores.ServidorPanelItem> = {}): apiServidores.ServidorPanelItem => ({
  uuid: UUID, nombres_apellidos: 'Ana Pérez', numero_documento: '123', tipo_documento: { id: 1, codigo: 'CC', nombre: 'Cédula' },
  departamento_nacimiento_id: null, ciudad_nacimiento: null, es_pep: false, fecha_publicacion: '2026-12-01T00:00:00Z', retirado_en: null,
  vinculacion: { id: 1, dependencia_id: 7, tipo_vinculacion_id: 2, cargo: 'Asesora', correo_institucional: null, telefono_institucional: null, escala_salarial_id: null, desde: '2025-01-01', hasta: null, acto: null, fecha_publicacion: null },
  formaciones: [{ nivel_educativo_id: 5, titulo: 'Ingeniería', institucion: 'U. del Magdalena', anio: 2015 }],
  experiencias: [{ entidad: 'Alcaldía', cargo: 'Asesor', desde: '2010-01-01T00:00:00.000000Z', hasta: null }],
  ...extra,
})

const rutas = () => createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/s', name: 'panel.servidores', component: { template: '<i/>' } },
    { path: '/s/nuevo', name: 'panel.servidores.nuevo', component: { template: '<i/>' } },
    { path: '/s/:uuid/editar', name: 'panel.servidores.editar', component: { template: '<i/>' } },
    { path: '/e', name: 'panel.escalas', component: { template: '<i/>' } },
    { path: '/e/nuevo', name: 'panel.escalas.nuevo', component: { template: '<i/>' } },
    { path: '/e/:id/editar', name: 'panel.escalas.editar', component: { template: '<i/>' } },
    { path: '/h', name: 'panel.hojas-vida', component: { template: '<i/>' } },
    { path: '/h/nueva', name: 'panel.hojas-vida.nueva', component: { template: '<i/>' } },
    { path: '/h/:uuid/editar', name: 'panel.hojas-vida.editar', component: { template: '<i/>' } },
  ],
})

async function montar(componente: object, ruta: string) {
  const router = rutas()
  await router.push(ruta)
  await router.isReady()
  const w = mount(componente, { global: { plugins: [router], stubs: { FaIcon: true, teleport: true } } })
  await flushPromises()
  return { w, router }
}

beforeEach(() => {
  vi.clearAllMocks()
  conSesion()
  refs.obtener.mockResolvedValue(referencias)
  servidores.obtenerContrato.mockResolvedValue(null)
  servidores.listarResponsables.mockResolvedValue([])
})

describe('permisos y rutas', () => {
  it('cada módulo se abre con su permiso «ver»', () => {
    expect(PERMISO_POR_RUTA['/configuracion/servidores']).toBe('servidores.ver')
    expect(PERMISO_POR_RUTA['/configuracion/escalas']).toBe('escalas.ver')
    expect(PERMISO_POR_RUTA['/configuracion/hojas-vida']).toBe('hojasvida.ver')
  })
  it('crear y editar piden su permiso propio', () => {
    const esperado: Record<string, string> = {
      'panel.servidores.nuevo': 'servidores.crear', 'panel.servidores.editar': 'servidores.editar',
      'panel.escalas.nuevo': 'escalas.crear', 'panel.escalas.editar': 'escalas.editar',
      'panel.hojas-vida.nueva': 'hojasvida.crear', 'panel.hojas-vida.editar': 'hojasvida.editar',
    }
    for (const [nombre, permiso] of Object.entries(esperado)) {
      expect(enrutadorReal.getRoutes().find((r) => r.name === nombre)?.meta.permiso).toBe(permiso)
    }
  })
})

describe('lógica de formación y experiencia', () => {
  it('ida y vuelta sin pérdida; la fecha ISO se recorta a día', () => {
    const s = servidor()
    expect(formacionesDeFilas(filasDeFormaciones(s.formaciones))).toEqual(s.formaciones)
    expect(experienciasDeFilas(filasDeExperiencias(s.experiencias))).toEqual([{ entidad: 'Alcaldía', cargo: 'Asesor', desde: '2010-01-01', hasta: null }])
  })
  it('descarta las filas totalmente vacías, pero no las a medias', () => {
    expect(formacionesDeFilas([{ nivel_educativo_id: '', titulo: '', institucion: '', anio: '' }])).toEqual([])
    expect(formacionesDeFilas([{ nivel_educativo_id: '', titulo: 'X', institucion: '', anio: '' }])).toEqual([
      { nivel_educativo_id: null, titulo: 'X', institucion: null, anio: null },
    ])
    expect(experienciasDeFilas([{ entidad: ' ', cargo: '', desde: '', hasta: '' }])).toEqual([])
  })
  it('sin listas (respuesta antigua) devuelve vacío en vez de fallar', () => {
    expect(filasDeFormaciones(undefined)).toEqual([])
    expect(filasDeExperiencias(undefined)).toEqual([])
  })
})

describe('formulario de servidor', () => {
  it('precarga formación y experiencia y las reenvía completas al guardar', async () => {
    servidores.obtener.mockResolvedValue(servidor())
    servidores.actualizar.mockResolvedValue(servidor())
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    expect(w.text()).toContain('Formación académica')
    expect((w.find('input[value="Ingeniería"]').element as HTMLInputElement).value).toBe('Ingeniería')
    expect((w.find('input[value="Alcaldía"]').element as HTMLInputElement).value).toBe('Alcaldía')
    await w.find('form').trigger('submit')
    await flushPromises()
    const enviado = servidores.actualizar.mock.calls[0]?.[1]
    expect(enviado?.formaciones).toEqual([{ nivel_educativo_id: 5, titulo: 'Ingeniería', institucion: 'U. del Magdalena', anio: 2015 }])
    expect(enviado?.experiencias).toEqual([{ entidad: 'Alcaldía', cargo: 'Asesor', desde: '2010-01-01', hasta: null }])
  })

  it('el error de una fila llega a su campo', async () => {
    servidores.obtener.mockResolvedValue(servidor())
    servidores.actualizar.mockRejectedValue({ response: { data: { errors: { 'formaciones.0.nivel_educativo_id': ['Elija un nivel.'] } } } })
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.text()).toContain('Revise los campos marcados.')
    expect(w.text()).toContain('Elija un nivel.')
  })

  it('un servidor nuevo parte con las dos listas vacías', async () => {
    const { w } = await montar(ServidorFormularioView, '/s/nuevo')
    expect(w.text()).toContain('Sin formación registrada.')
    expect(w.text()).toContain('Sin experiencia registrada.')
  })

  it('precarga el contrato y lo guarda con el servidor', async () => {
    servidores.obtener.mockResolvedValue(servidor())
    servidores.actualizar.mockResolvedValue(servidor())
    servidores.obtenerContrato.mockResolvedValue({ uuid: 'c1', objeto: 'Asesoría jurídica', valor_total: '12000000', fecha_inicio: '2026-01-01', fecha_fin: '2026-12-31', fecha_publicacion: '2026-01-02T00:00:00Z', retirado_en: null })
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    expect((w.find('input[value="Asesoría jurídica"]').element as HTMLInputElement).value).toBe('Asesoría jurídica')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(servidores.guardarContrato).toHaveBeenCalledWith(UUID, { objeto: 'Asesoría jurídica', valor_total: 12000000, fecha_inicio: '2026-01-01', fecha_fin: '2026-12-31', publicar: true })
  })

  it('sin objeto de contrato no llama al endpoint de contrato', async () => {
    servidores.obtener.mockResolvedValue(servidor())
    servidores.actualizar.mockResolvedValue(servidor())
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(servidores.guardarContrato).not.toHaveBeenCalled()
  })

  it('lo pide por su uuid, sin depender de la página del listado', async () => {
    servidores.obtener.mockResolvedValue(servidor())
    await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    expect(servidores.obtener).toHaveBeenCalledWith(UUID)
    expect(servidores.listar).not.toHaveBeenCalled()
  })

  it('si no existe (404), lo dice', async () => {
    servidores.obtener.mockRejectedValue(new Error('Request failed with status code 404'))
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    expect(w.find('[role=alert]').text()).toContain('404')
  })
})

describe('retiro lógico del contrato', () => {
  const contrato = { uuid: 'c1', objeto: 'Asesoría jurídica', valor_total: '12000000', fecha_inicio: '2026-01-01', fecha_fin: '2026-12-31', fecha_publicacion: '2026-01-02T00:00:00Z', retirado_en: null }
  const botonRetirar = (w: Awaited<ReturnType<typeof montar>>['w']) => w.findAll('button').find((b) => b.text() === 'Retirar contrato')
  const confirmar = (w: Awaited<ReturnType<typeof montar>>['w']) => w.findAll('button').find((b) => b.text() === 'Sí, retirar')

  beforeEach(() => {
    servidores.obtener.mockResolvedValue(servidor())
    servidores.obtenerContrato.mockResolvedValue(contrato)
  })

  it('con contrato publicado y permiso, ofrece «Retirar contrato»', async () => {
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    expect(botonRetirar(w)).toBeDefined()
  })

  it('sin permiso «eliminar» no lo ofrece', async () => {
    conSesion(['servidores.ver', 'servidores.editar'])
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    expect(botonRetirar(w)).toBeUndefined()
  })

  it('sin contrato o con el contrato ya retirado no lo ofrece', async () => {
    servidores.obtenerContrato.mockResolvedValue(null)
    expect(botonRetirar((await montar(ServidorFormularioView, `/s/${UUID}/editar`)).w)).toBeUndefined()
    servidores.obtenerContrato.mockResolvedValue({ ...contrato, retirado_en: '2026-12-02T00:00:00Z' })
    expect(botonRetirar((await montar(ServidorFormularioView, `/s/${UUID}/editar`)).w)).toBeUndefined()
  })

  it('el motivo es obligatorio: sin él no se llama a la API', async () => {
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    await botonRetirar(w)!.trigger('click')
    await confirmar(w)!.trigger('click')
    await flushPromises()
    expect(servidores.retirarContrato).not.toHaveBeenCalled()
    expect(w.text()).toContain('Escriba el motivo del retiro')
  })

  it('con motivo lo retira, lo dice y deja de ofrecer el botón', async () => {
    servidores.retirarContrato.mockResolvedValue(undefined)
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    await botonRetirar(w)!.trigger('click')
    await w.find('textarea').setValue('Cargado por error')
    await confirmar(w)!.trigger('click')
    await flushPromises()
    expect(servidores.retirarContrato).toHaveBeenCalledWith(UUID, 'Cargado por error')
    expect(w.text()).toContain('Contrato retirado')
    expect(botonRetirar(w)).toBeUndefined()
  })

  it('si el servidor rechaza el retiro, lo muestra y conserva el contrato', async () => {
    servidores.retirarContrato.mockRejectedValue(new Error('No autorizado'))
    const { w } = await montar(ServidorFormularioView, `/s/${UUID}/editar`)
    await botonRetirar(w)!.trigger('click')
    await w.find('textarea').setValue('Motivo válido')
    await confirmar(w)!.trigger('click')
    await flushPromises()
    expect(w.text()).toContain('No autorizado')
    expect(botonRetirar(w)).toBeDefined()
  })
})

describe('listas', () => {
  it('servidores: muestra cargo y dependencia legibles', async () => {
    servidores.listar.mockResolvedValue({ data: [servidor()], meta: {} as never })
    const { w } = await montar(ServidoresListaView, '/s')
    expect(w.text()).toContain('Ana Pérez')
    expect(w.text()).toContain('Asesora')
    expect(w.text()).toContain('Despacho')
  })
  it('servidores: falla la carga y lo dice', async () => {
    servidores.listar.mockRejectedValue(new Error('caído'))
    const { w } = await montar(ServidoresListaView, '/s')
    expect(w.find('[role=alert]').text()).toContain('caído')
  })
  it('escalas: vacío honesto y, con datos, la fila', async () => {
    escalas.listar.mockResolvedValueOnce({ data: [], meta: {} as never })
    expect((await montar(EscalasListaView, '/e')).w.text()).toContain('Aún no hay escalas')
    escalas.listar.mockResolvedValueOnce({ data: [{ id: 1, codigo: 'E1', grado: '01', categoria: 'Profesional', valor: '100', fecha_publicacion: null, retirado_en: null }], meta: {} as never })
    const { w } = await montar(EscalasListaView, '/e')
    expect(w.text()).toContain('Profesional')
  })
  it('hojas de vida: vacío honesto', async () => {
    hojas.listar.mockResolvedValue({ data: [], meta: {} as never })
    const { w } = await montar(HojasVidaListaView, '/h')
    expect(w.text()).toMatch(/Aún no hay|No hay/)
  })
})

describe('formulario de escala', () => {
  it('envía el valor como número y el código sin espacios', async () => {
    escalas.crear.mockResolvedValue({} as never)
    const { w } = await montar(EscalaFormularioView, '/e/nuevo')
    const campos = w.findAll('input:not([type=checkbox])')
    await campos[0]!.setValue(' E2 ')
    await w.find('input[type=number]').setValue('2500000')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(escalas.crear).toHaveBeenCalledWith(expect.objectContaining({ codigo: 'E2', valor: 2500000, publicar: true }))
  })
})
