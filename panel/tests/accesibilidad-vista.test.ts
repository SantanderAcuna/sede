/**
 * F7.8 · Pantalla de evaluación de accesibilidad y certificado con la API simulada.
 *
 * Se comprueba lo que vive quien edita: las listas, el alta con su validación, el retiro con motivo, la publicación del
 * certificado y que sin permisos no haya botones.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { AxiosError, type AxiosResponse } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/accesibilidad', () => ({
  listarEvaluaciones: vi.fn(),
  crearEvaluacion: vi.fn(),
  retirarEvaluacion: vi.fn(),
  listarCertificados: vi.fn(),
  crearCertificado: vi.fn(),
  actualizarCertificado: vi.fn(),
  publicarCertificado: vi.fn(),
  retirarCertificado: vi.fn(),
  listarCriterios: vi.fn(),
}))
vi.mock('../src/api/documentos', () => ({ listar: vi.fn().mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } }), obtener: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import { toast } from 'vue3-toastify'
import * as api from '../src/api/accesibilidad'
import type { CertificadoAdmin, EvaluacionAdmin } from '../src/api/accesibilidad'
import AccesibilidadView from '../src/views/admin/accesibilidad/AccesibilidadView.vue'
import { violacionesDeAxe } from './ayudas/axe'
import { conSesion } from './ayudas/sesion'

const a = vi.mocked(api)

const evaluacion = (uuid: string, extra: Partial<EvaluacionAdmin> = {}): EvaluacionAdmin => ({
  uuid, type: 'evaluacion_accesibilidad', criterio: { codigo: 'CC1', nombre: 'Alternativa texto' }, url_evaluada: 'https://ejemplo.test/', cumple: true,
  nivel_conformidad: 'AA', herramienta: 'axe-core', hallazgo: null, evidencia: null, evaluado_en: '2026-12-01', evaluador: 'Oficina TIC', estado: 'vigente', retirado_en: null,
  motivo_retiro: null, created_at: null, ...extra,
})
const certificado = (uuid: string, extra: Partial<CertificadoAdmin> = {}): CertificadoAdmin => ({
  uuid, type: 'certificado_accesibilidad', version: 1, emisor_nombre: 'Representante', emisor_cargo: 'Representante legal', fecha_emision: '2026-12-02', vigencia_hasta: null,
  nivel_wcag: 'AA', url_certificado: '/c.pdf', porcentaje_cumplimiento: null, estado: 'borrador', fecha_publicacion: null, retirado_en: null, motivo_retiro: null, ...extra,
})
const pagina = (datos: EvaluacionAdmin[]) => ({ data: datos, meta: { current_page: 1, from: 1, last_page: 1, path: '/x', per_page: 15, to: datos.length, total: datos.length } })
const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

let vistaActual: ReturnType<typeof montar> | undefined
function montar() {
  vistaActual = mount(AccesibilidadView, { attachTo: document.body })
  return vistaActual
}
async function listo() {
  await flushPromises()
  return vistaActual!
}
const boton = (vista: ReturnType<typeof montar>, texto: string) => vista.findAll('button').find((b) => b.text() === texto)!

beforeEach(() => {
  Object.values(a).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  vi.mocked(toast.success).mockReset()
  vi.mocked(toast.error).mockReset()
  conSesion(['accesibilidad.ver', 'accesibilidad.crear', 'accesibilidad.editar', 'accesibilidad.publicar'])
  a.listarCriterios.mockResolvedValue([{ codigo: 'CC1', nombre: 'Alternativa texto' }, { codigo: 'CC2', nombre: 'Videos' }])
  a.listarEvaluaciones.mockResolvedValue(pagina([evaluacion('e1'), evaluacion('e2', { estado: 'retirada', motivo_retiro: 'Página equivocada', cumple: false, nivel_conformidad: 'no_cumple' })]))
  a.listarCertificados.mockResolvedValue([certificado('c1'), certificado('c2', { version: 2, estado: 'publicado' })])
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('listas', () => {
  it('muestra evaluaciones y certificados con su estado y el motivo del retiro', async () => {
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('CC1 · Alternativa texto')
    expect(vista.text()).toContain('Cumple (AA)')
    expect(vista.text()).toContain('Retirada')
    expect(vista.text()).toContain('Motivo del retiro: Página equivocada')
    expect(vista.text()).toContain('Versión 2')
    expect(vista.text()).toContain('Publicado')
    expect(await violacionesDeAxe(vista.element)).toEqual([])
  })

  it('muestra la evidencia de una evaluación', async () => {
    a.listarEvaluaciones.mockResolvedValueOnce(pagina([evaluacion('e1', { evidencia: { uuid: 'd1', titulo: 'Informe de la auditoría interna' } })]))
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Evidencia: Informe de la auditoría interna')
  })

  it('el filtro vuelve a pedir la lista desde la primera página', async () => {
    montar()
    const vista = await listo()
    await vista.get('#evaluaciones-criterio').setValue('CC2')
    await flushPromises()
    expect(a.listarEvaluaciones).toHaveBeenLastCalledWith({ criterio: 'CC2', estado: '', pagina: 1, porPagina: 15 })
  })

  it('sin registros lo dice, y un fallo permite reintentar', async () => {
    a.listarEvaluaciones.mockResolvedValueOnce(pagina([]))
    a.listarCertificados.mockResolvedValueOnce([])
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('Aún no hay evaluaciones')
    expect(vista.text()).toContain('Aún no hay certificados')

    a.listarEvaluaciones.mockRejectedValueOnce(new Error('caído'))
    await vista.get('#evaluaciones-estado').setValue('vigente')
    await flushPromises()
    expect(vista.get('[role=alert]').text()).toContain('No se pudieron cargar las evaluaciones')
  })
})

describe('evaluaciones', () => {
  it('un formulario vacío no llama al servidor y señala los campos', async () => {
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva evaluación').trigger('click')
    await vista.get('form[aria-label="Nueva evaluación"]').trigger('submit')
    await flushPromises()
    expect(a.crearEvaluacion).not.toHaveBeenCalled()
    expect(vista.text()).toContain('Elija el criterio.')
    expect(vista.text()).toContain('Escriba la dirección evaluada.')
  })

  it('registra una evaluación y recarga la lista', async () => {
    a.crearEvaluacion.mockResolvedValue(evaluacion('nueva'))
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva evaluación').trigger('click')
    await vista.get('#evaluacion-criterio').setValue('CC2')
    await vista.get('input[placeholder^="/transparencia"]').setValue('/transparencia')
    await vista.get('form[aria-label="Nueva evaluación"]').trigger('submit')
    await flushPromises()
    expect(a.crearEvaluacion).toHaveBeenCalledWith(expect.objectContaining({ criterio: 'CC2', url_evaluada: '/transparencia', cumple: true, nivel_conformidad: 'AA' }))
    expect(toast.success).toHaveBeenCalledWith('Evaluación registrada.')
    expect(a.listarEvaluaciones).toHaveBeenCalledTimes(2)
  })

  it('un error del servidor sale junto a su campo', async () => {
    a.crearEvaluacion.mockRejectedValue(error422({ criterio: ['El criterio no existe.'] }))
    montar()
    const vista = await listo()
    await boton(vista, 'Nueva evaluación').trigger('click')
    await vista.get('#evaluacion-criterio').setValue('CC1')
    await vista.get('input[placeholder^="/transparencia"]').setValue('/x')
    await vista.get('form[aria-label="Nueva evaluación"]').trigger('submit')
    await flushPromises()
    expect(vista.text()).toContain('El criterio no existe.')
  })

  it('retira con motivo y no deja retirar sin él', async () => {
    a.retirarEvaluacion.mockResolvedValue(evaluacion('e1', { estado: 'retirada' }))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label^="Retirar la evaluación de CC1"]').trigger('click')
    await flushPromises()
    const confirmar = (): HTMLButtonElement => Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Sí, retirar')) as HTMLButtonElement
    confirmar().click()
    await flushPromises()
    expect(a.retirarEvaluacion).not.toHaveBeenCalled()
    expect(document.body.textContent).toContain('Escriba el motivo del retiro')

    const campo = document.body.querySelector('textarea') as HTMLTextAreaElement
    campo.value = ' Se registró sobre otra página '
    campo.dispatchEvent(new Event('input'))
    await flushPromises()
    confirmar().click()
    await flushPromises()
    expect(a.retirarEvaluacion).toHaveBeenCalledWith('e1', 'Se registró sobre otra página')
  })
})

describe('certificado', () => {
  it('publica un borrador y avisa cuando el servidor lo rechaza', async () => {
    a.publicarCertificado.mockRejectedValueOnce(error422({ certificado: ['No se emite un certificado sin evaluaciones registradas por la Oficina TIC.'] }))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label="Publicar el certificado versión 1"]').trigger('click')
    await flushPromises()
    expect(toast.error).toHaveBeenCalled()

    a.publicarCertificado.mockResolvedValueOnce(certificado('c1', { estado: 'publicado' }))
    await vista.get('button[aria-label="Publicar el certificado versión 1"]').trigger('click')
    await flushPromises()
    expect(a.publicarCertificado).toHaveBeenLastCalledWith('c1')
    expect(toast.success).toHaveBeenCalledWith('Certificado publicado.')
  })

  it('solo el borrador se edita o publica y solo el publicado se retira', async () => {
    montar()
    const vista = await listo()
    expect(vista.find('button[aria-label="Editar el certificado versión 1"]').exists()).toBe(true)
    expect(vista.find('button[aria-label="Retirar el certificado versión 1"]').exists()).toBe(false)
    expect(vista.find('button[aria-label="Retirar el certificado versión 2"]').exists()).toBe(true)
    expect(vista.find('button[aria-label="Editar el certificado versión 2"]').exists()).toBe(false)
  })
})

describe('permisos', () => {
  it('sin crear, editar ni publicar no hay botones de acción', async () => {
    conSesion(['accesibilidad.ver'])
    montar()
    const vista = await listo()
    expect(vista.text()).toContain('CC1 · Alternativa texto')
    for (const texto of ['Nueva evaluación', 'Nuevo certificado', 'Retirar', 'Publicar', 'Editar']) {
      expect(vista.findAll('button').some((b) => b.text() === texto)).toBe(false)
    }
  })
})

describe('diálogo de retiro', () => {
  it('después de un retiro que salió bien, el siguiente diálogo empieza sin el motivo anterior', async () => {
    a.retirarEvaluacion.mockResolvedValue(evaluacion('e1', { estado: 'retirada' }))
    montar()
    const vista = await listo()
    await vista.get('button[aria-label^="Retirar la evaluación de CC1"]').trigger('click')
    await flushPromises()
    const campo = document.body.querySelector('textarea') as HTMLTextAreaElement
    campo.value = 'Se registró sobre otra página'
    campo.dispatchEvent(new Event('input'))
    await flushPromises()
    ;(Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Sí, retirar')) as HTMLButtonElement).click()
    await flushPromises()
    expect(a.retirarEvaluacion).toHaveBeenCalledTimes(1)

    await vista.get('button[aria-label^="Retirar el certificado versión 2"]').trigger('click')
    await flushPromises()
    expect((document.body.querySelector('textarea') as HTMLTextAreaElement).value).toBe('')
    expect(document.body.textContent).not.toContain('Escriba el motivo del retiro')
  })
})
