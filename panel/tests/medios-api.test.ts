/**
 * F7.5d · El cliente de la mediateca envía la subida como `multipart/form-data`.
 *
 * El cliente HTTP manda JSON por omisión; una subida sin su encabezado propio llega al servidor sin el archivo y se rechaza
 * con «El campo archivo es obligatorio.». Esta prueba fija ese encabezado.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/client', () => ({
  http: { post: vi.fn(), get: vi.fn(), patch: vi.fn(), delete: vi.fn() },
  desenvolver: (cuerpo: { data: unknown }) => cuerpo.data,
  desenvolverPagina: vi.fn(),
}))

import { desenvolverPagina, http } from '../src/api/client'
import { listarMedios, reactivarMedio, retirarMedio, subirMedio } from '../src/api/medios'

const m = vi.mocked(http)

beforeEach(() => {
  m.post.mockReset()
})

describe('subirMedio', () => {
  it('envía el formulario como multipart y con un plazo largo', async () => {
    m.post.mockResolvedValue({ data: { data: { uuid: 'm1' } } })
    const datos = new FormData()
    datos.append('archivo', new File(['x'], 'escudo.png', { type: 'image/png' }))

    await subirMedio('sitio-1', datos)

    expect(m.post).toHaveBeenCalledWith('/panel/cms/sitios/sitio-1/medios', datos, {
      headers: { 'Content-Type': 'multipart/form-data' },
      timeout: 60_000,
      onUploadProgress: expect.any(Function),
    })
  })

  it('informa el avance del envío como porcentaje entero y ignora un total desconocido', async () => {
    m.post.mockResolvedValue({ data: { data: { uuid: 'm1' } } })
    const avances: number[] = []

    await subirMedio('sitio-1', new FormData(), (porcentaje) => avances.push(porcentaje))
    const alProgreso = (m.post.mock.calls[0]![2] as { onUploadProgress: (e: { loaded: number; total?: number }) => void }).onUploadProgress
    alProgreso({ loaded: 1, total: 3 })
    alProgreso({ loaded: 3, total: 3 })
    alProgreso({ loaded: 5 })
    alProgreso({ loaded: 5, total: 0 })

    expect(avances).toEqual([33, 100])
  })

  it('sin quien escuche el avance no falla', async () => {
    m.post.mockResolvedValue({ data: { data: { uuid: 'm1' } } })
    await subirMedio('sitio-1', new FormData())
    const alProgreso = (m.post.mock.calls[0]![2] as { onUploadProgress: (e: { loaded: number; total: number }) => void }).onUploadProgress
    expect(() => alProgreso({ loaded: 1, total: 2 })).not.toThrow()
  })
})

describe('listarMedios', () => {
  it('manda el orden elegido al servidor y no manda lo que está vacío', async () => {
    m.get.mockResolvedValue({ data: {} })
    vi.mocked(desenvolverPagina).mockReturnValue({ datos: [], meta: { current_page: 1, from: 1, last_page: 1, path: '/x', per_page: 10, to: 1, total: 0 }, enlaces: {} } as never)
    await listarMedios('sitio-1', { q: '', tipo: '', orden: 'nombre_desc', pagina: 2, porPagina: 10 })
    expect(m.get).toHaveBeenCalledWith('/panel/cms/sitios/sitio-1/medios', { params: { q: undefined, tipo: undefined, orden: 'nombre_desc', page: 2, por_pagina: 10 } })
  })
})

describe('retirar y reactivar', () => {
  it('retira con el motivo y reactiva sin cuerpo; el listado pide los retirados solo si se piden', async () => {
    m.post.mockResolvedValue({ data: { data: { uuid: 'u' } } })
    await retirarMedio('u', 'Duplicada')
    expect(m.post).toHaveBeenCalledWith('/panel/cms/medios/u/retirar', { motivo_retiro: 'Duplicada' })
    await reactivarMedio('u')
    expect(m.post).toHaveBeenLastCalledWith('/panel/cms/medios/u/reactivar')

    m.get.mockResolvedValue({ data: {} })
    vi.mocked(desenvolverPagina).mockReturnValue({ datos: [], meta: { current_page: 1, from: 1, last_page: 1, path: '/x', per_page: 10, to: 1, total: 0 }, enlaces: {} } as never)
    await listarMedios('s', { retirados: true })
    expect(m.get).toHaveBeenLastCalledWith('/panel/cms/sitios/s/medios', { params: expect.objectContaining({ retirados: true }) })
    await listarMedios('s', {})
    expect(m.get).toHaveBeenLastCalledWith('/panel/cms/sitios/s/medios', { params: expect.objectContaining({ retirados: undefined }) })
  })
})
