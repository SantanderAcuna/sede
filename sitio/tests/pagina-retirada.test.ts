/**
 * F7.8 · Una página retirada (410) se trata en el sitio como inexistente: 404 al visitante, no 503.
 */
import { describe, expect, it } from 'vitest'

import { clasificarFallo } from '../app/utils/cliente-api'
import { esPaginaRetirada } from '../app/utils/cms'

describe('esPaginaRetirada', () => {
  it('reconoce el 410 tal como lo entrega el cliente de la API', () => {
    expect(esPaginaRetirada(clasificarFallo({ statusCode: 410 }))).toBe(true)
  })

  it.each([404, 429, 500])('un %i no es un retiro', (estado) => {
    expect(esPaginaRetirada(clasificarFallo({ statusCode: estado }))).toBe(false)
  })
})
