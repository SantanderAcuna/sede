/**
 * La configuración de los avisos del panel: lo que promete la guía de accesibilidad (tiempo, pausa, anuncio) queda fijado aquí,
 * porque la librería lo aplica a todos los avisos sin que cada pantalla lo repita.
 */
import { describe, expect, it } from 'vitest'

import { DURACION_DEL_AVISO_MS, MAXIMO_DE_AVISOS, OPCIONES_DE_AVISOS, OPCIONES_DE_ERROR } from '../src/plugins/avisos'

describe('opciones de los avisos', () => {
  it('éxito e información se retiran a los ocho segundos, se anuncian sin interrumpir y se pausan al pasar el puntero o perder el foco', () => {
    expect(DURACION_DEL_AVISO_MS).toBe(8_000)
    expect(OPCIONES_DE_AVISOS).toMatchObject({ autoClose: 8_000, role: 'status', pauseOnHover: true, pauseOnFocusLoss: true })
  })

  it('se muestran pocos a la vez y abajo a la derecha, para no tapar el contenido', () => {
    expect(OPCIONES_DE_AVISOS).toMatchObject({ limit: MAXIMO_DE_AVISOS, position: 'bottom-right' })
    expect(MAXIMO_DE_AVISOS).toBe(4)
  })

  it('un error no se retira solo y se anuncia como alerta', () => {
    expect(OPCIONES_DE_ERROR).toEqual({ autoClose: false, role: 'alert' })
  })
})
