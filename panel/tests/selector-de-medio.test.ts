/**
 * F7.5d · El selector reutilizable de medios con la API simulada.
 *
 * Lo que se comprueba: muestra el medio elegido, el diálogo busca y elige, se puede limitar por tipo, se puede quitar, y
 * sin `archivos.ver` lo dice en lugar de mostrar una lista vacía.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/medios', () => ({ listarMedios: vi.fn(), obtenerMedio: vi.fn() }))

import * as api from '../src/api/medios'
import type { MedioAdmin } from '../src/api/medios'
import SelectorDeMedio from '../src/views/admin/contenido/medios/SelectorDeMedio.vue'
import { conSesion } from './ayudas/sesion'

const m = vi.mocked(api)

const medio = (uuid: string, extra: Partial<MedioAdmin> = {}): MedioAdmin => ({
  uuid, type: 'medio', nombre: `Medio ${uuid}`, tipo: { codigo: 'imagen', nombre: 'Imagen' }, alt_defecto: 'Alt', es_decorativo: false, credito: null, licencia: null,
  ancho_px: 10, alto_px: 10, idioma: null, es_publico: true, retirado_en: null, motivo_retiro: null,
  archivo: { uuid: `a-${uuid}`, nombre_original: `${uuid}.png`, mime: 'image/png', bytes: 100, hash_sha256: null },
  created_at: null, updated_at: null, ...extra,
})

const pagina = (datos: MedioAdmin[], last = 1) => ({ data: datos, meta: { current_page: 1, from: 1, last_page: last, path: '/x', per_page: 8, to: datos.length, total: datos.length } })

let vistaActual: ReturnType<typeof mount> | undefined
function montar(props: Record<string, unknown> = {}) {
  vistaActual = mount(SelectorDeMedio, { attachTo: document.body, props: { sitioUuid: 'sitio-1', modelValue: '', label: 'Imagen principal', ...props } })
  return vistaActual
}

beforeEach(() => {
  Object.values(m).forEach((f) => (f as ReturnType<typeof vi.fn>).mockReset())
  conSesion(['archivos.ver'])
})
afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
  document.body.innerHTML = ''
})

describe('SelectorDeMedio', () => {
  it('sin elección ofrece elegir y no hay nada que quitar', async () => {
    const vista = montar()
    await flushPromises()
    expect(vista.text()).toContain('Ningún archivo elegido.')
    expect(vista.text()).toContain('Elegir de la mediateca')
    expect(vista.findAll('button').map((b) => b.text())).not.toContain('Quitar')
  })

  it('con un medio elegido lo muestra y permite cambiarlo o quitarlo', async () => {
    m.obtenerMedio.mockResolvedValue({ ...medio('uno'), usos: [] })
    const vista = montar({ modelValue: 'uno' })
    await flushPromises()
    expect(m.obtenerMedio).toHaveBeenCalledWith('uno')
    expect(vista.text()).toContain('Medio uno')
    expect(vista.text()).toContain('Cambiar el archivo')

    await vista.findAll('button').find((b) => b.text() === 'Quitar')!.trigger('click')
    expect(vista.emitted('update:modelValue')?.[0]).toEqual([''])
    expect(vista.emitted('elegido')?.[0]).toEqual([null])
  })

  it('el diálogo busca, lista y elige un medio', async () => {
    m.listarMedios.mockResolvedValue(pagina([medio('uno'), medio('dos')]))
    const vista = montar()
    await flushPromises()
    await vista.findAll('button').find((b) => b.text() === 'Elegir de la mediateca')!.trigger('click')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenCalledWith('sitio-1', { q: '', tipo: '', pagina: 1, porPagina: 8 })

    const buscar = document.body.querySelector('#selector-buscar') as HTMLInputElement
    buscar.value = 'escudo'
    buscar.dispatchEvent(new Event('input'))
    document.body.querySelector('form[role="search"]')!.dispatchEvent(new Event('submit'))
    await flushPromises()
    expect(m.listarMedios).toHaveBeenLastCalledWith('sitio-1', { q: 'escudo', tipo: '', pagina: 1, porPagina: 8 })

    ;(document.body.querySelector('button[aria-label="Elegir Medio dos"]') as HTMLButtonElement).click()
    await flushPromises()
    expect(vista.emitted('update:modelValue')?.[0]).toEqual(['dos'])
    expect((vista.emitted('elegido')?.[0] as MedioAdmin[])[0]!.uuid).toBe('dos')
  })

  it('con un solo tipo lo pide al servidor; con varios filtra la página', async () => {
    m.listarMedios.mockResolvedValue(pagina([medio('foto'), medio('doc', { tipo: { codigo: 'documento', nombre: 'Documento' } })]))
    const solo = montar({ tipos: ['imagen'] })
    await flushPromises()
    await solo.findAll('button').find((b) => b.text() === 'Elegir de la mediateca')!.trigger('click')
    await flushPromises()
    expect(m.listarMedios).toHaveBeenCalledWith('sitio-1', expect.objectContaining({ tipo: 'imagen' }))
    solo.unmount()

    const varios = montar({ tipos: ['imagen', 'video'] })
    await flushPromises()
    await varios.findAll('button').find((b) => b.text() === 'Elegir de la mediateca')!.trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('Medio foto')
    expect(document.body.textContent).not.toContain('Medio doc')
  })

  it('una mediateca sin resultados dice que se suba primero', async () => {
    m.listarMedios.mockResolvedValue(pagina([]))
    const vista = montar()
    await flushPromises()
    await vista.findAll('button').find((b) => b.text() === 'Elegir de la mediateca')!.trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('Súbalo primero en la mediateca')
  })

  it('sin archivos.ver lo dice y no ofrece elegir', async () => {
    conSesion(['paginas.editar'])
    const vista = montar()
    await flushPromises()
    expect(vista.text()).toContain('No tiene permiso para ver la mediateca')
    expect(vista.text()).toContain('archivos.ver')
    expect(vista.findAll('button')).toHaveLength(0)
    expect(m.obtenerMedio).not.toHaveBeenCalled()
  })

  it('un fallo al leer el medio elegido se muestra', async () => {
    m.obtenerMedio.mockRejectedValue(new Error('Sin conexión'))
    const vista = montar({ modelValue: 'uno' })
    await flushPromises()
    expect(vista.get('[role="alert"]').text()).toContain('No se pudo leer el medio elegido')
  })

  it('muestra el error que le pasa el formulario', async () => {
    const vista = montar({ error: 'Elija una imagen.' })
    await flushPromises()
    expect(vista.text()).toContain('Elija una imagen.')
  })
})
