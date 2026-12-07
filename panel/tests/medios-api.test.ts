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

import { http } from '../src/api/client'
import { subirMedio } from '../src/api/medios'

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
    })
  })
})
