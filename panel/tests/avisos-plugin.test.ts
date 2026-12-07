/**
 * La configuración de los avisos del panel: lo que promete la guía de accesibilidad (tiempo, pausa, anuncio) queda fijado aquí,
 * porque la librería lo aplica a todos los avisos sin que cada pantalla lo repita.
 */
import { describe, expect, it, vi } from 'vitest'

import { DURACION_DEL_AVISO_MS, ETIQUETA_DE_CIERRE, MAXIMO_DE_AVISOS, OPCIONES_DE_AVISOS, OPCIONES_DE_ERROR, botonDeCierre } from '../src/plugins/avisos'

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

  it('el botón de cierre se llama en español, cierra el aviso y no muestra la barra de avance en inglés', () => {
    const cerrar = vi.fn()
    const boton = botonDeCierre({ closeToast: cerrar, type: 'default', theme: 'light' })
    expect(boton.type).toBe('button')
    expect(boton.props?.['aria-label']).toBe(ETIQUETA_DE_CIERRE)
    expect(ETIQUETA_DE_CIERRE).toBe('Cerrar el aviso')
    ;(boton.props?.onClick as () => void)()
    expect(cerrar).toHaveBeenCalledOnce()
    expect(OPCIONES_DE_AVISOS.hideProgressBar).toBe(true)
  })
})
