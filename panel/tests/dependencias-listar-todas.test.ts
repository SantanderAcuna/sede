/**
 * `listarTodas`: la estructura orgánica trae todas las dependencias página por página.
 *
 * Lo que se protege: que nunca pida más del máximo que acepta la API (`per_page` mayor da 422, que fue
 * lo que rompió la pantalla en staging), que recorra todas las páginas y que se detenga en la última.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest'

const { get } = vi.hoisted(() => ({ get: vi.fn() }))
vi.mock('../src/api/client', async (original) => ({
  ...(await original<typeof import('../src/api/client')>()),
  http: { get },
}))

import { MAXIMO_POR_PAGINA, listarTodas } from '../src/api/dependencias'

const pagina = (filas: { id: number }[], numero: number, ultima: number) => ({
  data: { success: true, message: null, data: filas, meta: { current_page: numero, last_page: ultima, per_page: MAXIMO_POR_PAGINA, total: 0 }, links: {}, errors: null },
})

beforeEach(() => get.mockReset())

describe('listarTodas', () => {
  it('pide de a 100 y nunca más, y junta todas las páginas en orden', async () => {
    get.mockResolvedValueOnce(pagina([{ id: 1 }, { id: 2 }], 1, 2)).mockResolvedValueOnce(pagina([{ id: 3 }], 2, 2))

    const todas = await listarTodas()

    expect(todas.map((d) => d.id)).toEqual([1, 2, 3])
    expect(get).toHaveBeenCalledTimes(2)
    expect(get.mock.calls.map(([, opciones]) => opciones.params)).toEqual([
      { per_page: 100, page: 1 },
      { per_page: 100, page: 2 },
    ])
    expect(MAXIMO_POR_PAGINA).toBeLessThanOrEqual(100)
  })

  it('con una sola página hace una sola petición', async () => {
    get.mockResolvedValueOnce(pagina([{ id: 1 }], 1, 1))

    expect(await listarTodas()).toHaveLength(1)
    expect(get).toHaveBeenCalledTimes(1)
  })

  it('sin dependencias devuelve una lista vacía', async () => {
    get.mockResolvedValueOnce(pagina([], 1, 1))

    expect(await listarTodas()).toEqual([])
  })

  it('un error de la API se propaga para que la pantalla lo muestre', async () => {
    get.mockRejectedValueOnce(new Error('422'))

    await expect(listarTodas()).rejects.toThrow('422')
  })
})
