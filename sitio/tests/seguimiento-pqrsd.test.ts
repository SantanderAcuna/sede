/**
 * Seguimiento en línea de una PQRSD (matriz ITA, fila 255: «3.1.4. Mecanismo de
 * seguimiento en línea»). La lectura de la respuesta se prueba en
 * `pqrsd-envio.test.ts`; aquí, que la página la use y no exponga más de lo debido.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { describe, expect, it } from 'vitest'

const pagina = readFileSync(resolve(__dirname, '../app/pages/seguimiento.vue'), 'utf8')
const plantilla = pagina.match(/<template>([\s\S]*)<\/template>/)?.[1] ?? ''

describe('página de seguimiento', () => {
  it('ya no está «en preparación»', () => {
    expect(pagina).not.toContain('SeccionEnPreparacion')
  })

  it('pide el código con una etiqueta visible asociada', () => {
    expect(plantilla).toMatch(/<label[^>]*for="codigoSeguimiento"[^>]*>[\s\S]*?Código de seguimiento/)
    expect(plantilla).toMatch(/<input[^>]*id="codigoSeguimiento"/)
  })

  it('consulta el endpoint público y lee la respuesta con la utilidad compartida', () => {
    expect(pagina).toMatch(/\/pqrsd\/seguimiento\//)
    expect(pagina).toContain('encodeURIComponent(')
    expect(pagina).toContain('leerSeguimiento(')
  })

  it('un código desconocido da un mensaje que no revela si existe', () => {
    expect(plantilla).toContain('No encontramos una solicitud con ese código')
  })

  it('anuncia el resultado sin mover el foco (guía de accesibilidad, Rob. 1.3)', () => {
    expect(plantilla).toMatch(/role="status"/)
  })
})
