/**
 * `obtenerContrato()` ante un servidor sin contrato.
 *
 * El servidor responde `{ success: true, data: null }` cuando la persona no tiene contrato de
 * prestación de servicios: es la respuesta normal de casi todos los servidores de planta. Antes
 * se desempaquetaba con `desenvolver()`, que trata `data: null` como fallo, y la pantalla de
 * edición del servidor mostraba «La operación no se pudo completar.» sin dejar editar nada.
 *
 * Solo se sustituye `http.get`; `desenvolver()` y el resto del cliente son los reales, para que
 * la prueba falle si la función vuelve a usar el desempaquetado que no admite `null`.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest'

const get = vi.fn()

vi.mock('../src/api/client', async (importOriginal) => {
  const real = await importOriginal<typeof import('../src/api/client')>()
  return { ...real, http: { ...real.http, get } }
})

const { obtenerContrato } = await import('../src/api/servidores')
const { ErrorApi } = await import('../src/api/client')

const UUID = '950e4874-13d5-4ff4-ae43-f741342d72d8'

describe('obtenerContrato', () => {
  beforeEach(() => get.mockReset())

  it('devuelve null cuando el servidor no tiene contrato', async () => {
    // Respuesta real medida en la pila local: 200 con data null.
    get.mockResolvedValue({ data: { success: true, message: null, data: null, errors: null } })

    await expect(obtenerContrato(UUID)).resolves.toBeNull()
    expect(get).toHaveBeenCalledWith(`/panel/servidores/${UUID}/contrato`)
  })

  it('devuelve el contrato cuando existe', async () => {
    const contrato = {
      uuid: 'c0a8f7a2-0000-4000-8000-000000000001',
      objeto: 'Apoyo a la gestión',
      valor_total: '12000000.00',
      fecha_inicio: '2026-01-01',
      fecha_fin: null,
      fecha_publicacion: null,
      retirado_en: null,
    }
    get.mockResolvedValue({ data: { success: true, message: null, data: contrato, errors: null } })

    await expect(obtenerContrato(UUID)).resolves.toEqual(contrato)
  })

  it('sigue rechazando un sobre con success false', async () => {
    // Que null sea válido no debe ocultar un fallo declarado por el servidor.
    get.mockResolvedValue({ data: { success: false, message: 'No disponible.', data: null, errors: null } })

    await expect(obtenerContrato(UUID)).rejects.toBeInstanceOf(ErrorApi)
    await expect(obtenerContrato(UUID)).rejects.toThrow('No disponible.')
  })
})
