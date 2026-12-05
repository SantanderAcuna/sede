/**
 * Panel · documentos de transparencia (Ley 1712).
 *
 * Lo que importa: que el cuerpo multipart mande solo lo que la persona llenó (un campo vacío no debe
 * borrar nada en el servidor), que la edición use `POST` con `_method=PATCH` (PHP no lee archivos en un
 * `PATCH`), que el retiro pida un motivo y que cada pantalla respete los permisos y diga la verdad en
 * vacío y en error.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { conSesion } from './ayudas/sesion'

vi.mock('../src/api/client', async (importarOriginal) => ({
  ...(await importarOriginal<typeof import('../src/api/client')>()),
  http: { get: vi.fn(), post: vi.fn(), delete: vi.fn() },
}))
vi.mock('../src/api/referencias', () => ({ obtener: vi.fn() }))

import * as apiDocumentos from '../src/api/documentos'
import * as apiReferencias from '../src/api/referencias'
import { http } from '../src/api/client'
import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import { PERMISO_POR_RUTA } from '../src/config/permisos'
import { SUBSECCIONES } from '../src/config/subsecciones'
import enrutadorReal from '../src/router/index'
import DocumentoFormularioView from '../src/views/admin/documentos/DocumentoFormularioView.vue'
import DocumentosListaView from '../src/views/admin/documentos/DocumentosListaView.vue'

const cliente = vi.mocked(http)
const refs = vi.mocked(apiReferencias)

const UUID = '22222222-2222-4222-8222-222222222222'

const referencias = {
  tipos_documento_publicable: [
    { id: 1, codigo: 'informe', nombre: 'Informe' },
    { id: 2, codigo: 'plan', nombre: 'Plan' },
  ],
} as unknown as Awaited<ReturnType<typeof apiReferencias.obtener>>

const documento = (extra: Partial<apiDocumentos.DocumentoPanelItem> = {}): apiDocumentos.DocumentoPanelItem => ({
  uuid: UUID,
  slug: 'plan-anual',
  titulo: 'Plan anual 2026',
  descripcion: null,
  tipo_id: 2,
  tipo: { codigo: 'plan', nombre: 'Plan' },
  subseccion: 4,
  subseccion_nombre: 'Planeación, Presupuesto e Informes',
  fecha_documento: '2026-01-31',
  formato_abierto: false,
  url_externa: null,
  archivo: { uuid: 'a', nombre: 'plan.pdf', mime_type: 'application/pdf', tamano_bytes: 100 },
  estado: 'publicado',
  publicado_en: '2026-02-01T00:00:00Z',
  retirado_en: null,
  motivo_retiro: null,
  ...extra,
})

const pagina = (datos: apiDocumentos.DocumentoPanelItem[]) => ({
  data: { success: true, message: null, data: datos, meta: { total: datos.length }, links: {}, errors: null },
})

const entrada = (extra: Partial<apiDocumentos.DocumentoEntrada> = {}): apiDocumentos.DocumentoEntrada => ({
  titulo: 'Plan',
  descripcion: '',
  tipo_id: 2,
  subseccion: 4,
  fecha_documento: '',
  formato_abierto: false,
  url_externa: '',
  archivo: null,
  publicar: true,
  ...extra,
})

const rutas = () =>
  createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/d', name: 'panel.documentos', component: { template: '<i/>' } },
      { path: '/d/nuevo', name: 'panel.documentos.nuevo', component: { template: '<i/>' } },
      { path: '/d/:uuid/editar', name: 'panel.documentos.editar', component: { template: '<i/>' } },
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
})

describe('permisos, rutas y menú', () => {
  it('abrir el módulo pide «documentos.ver» y el menú lo ofrece', () => {
    expect(PERMISO_POR_RUTA['/transparencia/documentos']).toBe('documentos.ver')
    const rutasDelMenu = GRUPOS_NAVEGACION.flatMap((g) => g.items.map((i) => i.ruta))
    expect(rutasDelMenu).toContain('/transparencia/documentos')
  })

  it('crear y editar piden su permiso propio', () => {
    const esperado: Record<string, string> = {
      'panel.documentos.nuevo': 'documentos.crear',
      'panel.documentos.editar': 'documentos.editar',
    }
    for (const [nombre, permiso] of Object.entries(esperado)) {
      expect(enrutadorReal.getRoutes().find((r) => r.name === nombre)?.meta.permiso).toBe(permiso)
    }
  })

  it('las subsecciones son las diez de la ley, numeradas del 1 al 10', () => {
    expect(SUBSECCIONES.map((s) => s.numero)).toEqual([1, 2, 3, 4, 5, 6, 7, 8, 9, 10])
  })
})

describe('cliente de la API', () => {
  it('el cuerpo omite los campos opcionales vacíos y lleva el archivo si hay uno', () => {
    const sinNada = apiDocumentos.cuerpoDe(entrada())
    expect(sinNada.get('titulo')).toBe('Plan')
    expect(sinNada.get('subseccion')).toBe('4')
    expect(sinNada.get('publicar')).toBe('1')
    expect(sinNada.has('descripcion')).toBe(false)
    expect(sinNada.has('url_externa')).toBe(false)
    expect(sinNada.has('archivo')).toBe(false)

    const archivo = new File(['x'], 'plan.pdf', { type: 'application/pdf' })
    const completo = apiDocumentos.cuerpoDe(entrada({ archivo, fecha_documento: '2026-01-31', formato_abierto: true }))
    expect((completo.get('archivo') as File).name).toBe('plan.pdf')
    expect(completo.get('fecha_documento')).toBe('2026-01-31')
    expect(completo.get('formato_abierto')).toBe('1')
  })

  it('crear envía POST multipart y actualizar usa POST con _method=PATCH', async () => {
    cliente.post.mockResolvedValue({ data: { success: true, message: null, data: documento(), errors: null } })

    await apiDocumentos.crear(entrada())
    expect(cliente.post.mock.calls[0]?.[0]).toBe('/panel/transparencia/documentos')

    await apiDocumentos.actualizar(UUID, entrada())
    const [ruta, cuerpo] = cliente.post.mock.calls[1] ?? []
    expect(ruta).toBe(`/panel/transparencia/documentos/${UUID}`)
    expect((cuerpo as FormData).get('_method')).toBe('PATCH')
  })

  it('retirar manda el motivo en el cuerpo del DELETE', async () => {
    cliente.delete.mockResolvedValue({ data: { success: true, message: null, data: documento({ estado: 'retirado' }), errors: null } })

    await apiDocumentos.retirar(UUID, 'Reemplazado')

    expect(cliente.delete).toHaveBeenCalledWith(`/panel/transparencia/documentos/${UUID}`, { data: { motivo: 'Reemplazado' } })
  })
})

describe('lista', () => {
  it('muestra los documentos con su estado y el filtro por subsección', async () => {
    cliente.get.mockResolvedValue(pagina([documento(), documento({ uuid: 'b', titulo: 'Borrador', estado: 'borrador' })]))

    const { w } = await montar(DocumentosListaView, '/d')

    expect(w.text()).toContain('Plan anual 2026')
    expect(w.text()).toContain('Borrador')
    expect(w.find('select').exists()).toBe(true)
  })

  it('al elegir una subsección vuelve a pedir la lista con su número', async () => {
    cliente.get.mockResolvedValue(pagina([documento()]))
    const { w } = await montar(DocumentosListaView, '/d')

    await w.find('select').setValue('4')
    await flushPromises()

    expect(cliente.get.mock.calls.at(-1)?.[1]).toMatchObject({ params: { subseccion: 4 } })
  })

  it('sin documentos dice que aún no hay y ofrece crear el primero a quien puede', async () => {
    cliente.get.mockResolvedValue(pagina([]))

    const { w } = await montar(DocumentosListaView, '/d')

    expect(w.text()).toContain('Aún no hay documentos')
    expect(w.text()).toContain('Nuevo documento')
  })

  it('sin permiso de crear no ofrece el botón', async () => {
    conSesion(['documentos.ver'])
    cliente.get.mockResolvedValue(pagina([]))

    const { w } = await montar(DocumentosListaView, '/d')

    expect(w.text()).not.toContain('Nuevo documento')
  })

  it('un error de carga se anuncia con opción de reintentar', async () => {
    cliente.get.mockRejectedValue(new Error('Sin conexión'))

    const { w } = await montar(DocumentosListaView, '/d')

    expect(w.find('[role="alert"]').text()).toContain('Sin conexión')
    expect(w.text()).toContain('Reintentar')
  })

  it('retirar pide el motivo y no hace nada si se cancela', async () => {
    cliente.get.mockResolvedValue(pagina([documento()]))
    const { w } = await montar(DocumentosListaView, '/d')
    vi.spyOn(window, 'prompt').mockReturnValue(null)

    await w.findAll('button').find((b) => b.text() === 'Retirar')?.trigger('click')
    await flushPromises()

    expect(cliente.delete).not.toHaveBeenCalled()
  })

  it('retirar con motivo llama a la API y recarga', async () => {
    cliente.get.mockResolvedValue(pagina([documento()]))
    cliente.delete.mockResolvedValue({ data: { success: true, message: null, data: documento({ estado: 'retirado' }), errors: null } })
    const { w } = await montar(DocumentosListaView, '/d')
    vi.spyOn(window, 'prompt').mockReturnValue('Obsoleto')

    await w.findAll('button').find((b) => b.text() === 'Retirar')?.trigger('click')
    await flushPromises()

    expect(cliente.delete).toHaveBeenCalledWith(`/panel/transparencia/documentos/${UUID}`, { data: { motivo: 'Obsoleto' } })
    expect(w.text()).toContain('Documento retirado.')
  })
})

describe('formulario', () => {
  it('en edición precarga los datos del documento', async () => {
    cliente.get.mockResolvedValue({ data: { success: true, message: null, data: documento(), errors: null } })

    const { w } = await montar(DocumentoFormularioView, `/d/${UUID}/editar`)

    expect(w.text()).toContain('Editar documento')
    expect(w.text()).toContain('plan.pdf')
    expect((w.find('input[type="text"]').element as HTMLInputElement).value).toBe('Plan anual 2026')
  })

  it('un error de validación llega al campo y no deja la pantalla', async () => {
    cliente.post.mockRejectedValue({ response: { data: { errors: { url_externa: ['Indique un archivo o la dirección.'] } } } })
    const { w, router } = await montar(DocumentoFormularioView, '/d/nuevo')

    await w.find('form').trigger('submit')
    await flushPromises()

    expect(w.text()).toContain('Indique un archivo o la dirección.')
    expect(router.currentRoute.value.path).toBe('/d/nuevo')
  })
})
