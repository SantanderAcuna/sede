/**
 * Formulario de PQRSD frente a la matriz ITA (filas 254 y 267).
 *
 * La página no se monta en jsdom: depende de las autoimportaciones de Nuxt y el
 * proyecto no usa `@nuxt/test-utils` (ver `vitest.config.ts`). Igual que en
 * `kit-estados-css.test.ts`, aquí se comprueba que **el campo, su etiqueta y su
 * regla existen en el código que se sirve**; que el formulario funcione en un
 * navegador lo comprueba la puerta de accesibilidad (`tests/accesibilidad.mjs`).
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { describe, expect, it } from 'vitest'

const pagina = readFileSync(resolve(__dirname, '../app/pages/realizar-una-peticion.vue'), 'utf8')
const plantilla = pagina.match(/<template>([\s\S]*)<\/template>/)?.[1] ?? ''

/** La etiqueta `<input>` o `<select>` completa cuyo `id` es el indicado. */
function control(id: string): string
{
  return plantilla.match(new RegExp(`<(?:input|select)[^>]*\\bid="${id}"[^>]*>`))?.[0] ?? ''
}

describe('fila 267 · dirección de correspondencia', () => {
  // «3.2.7. Dirección de correspondencia (Dirección, Barrio/ Vereda / Corregimiento,
  // Municipio/ Distrito, País - en caso que sea diferente al de Colombia).»
  const campos: Array<[string, RegExp]> = [
    ['barrioVereda', /Barrio, vereda o corregimiento/],
    ['municipio', /Municipio o distrito/],
    ['pais', /País/],
  ]

  for (const [id, rotulo] of campos) {
    it(`el campo ${id} existe y tiene una etiqueta visible asociada`, () => {
      expect(control(id), `no hay control con id="${id}"`).not.toBe('')
      const etiqueta = plantilla.match(new RegExp(`<label[^>]*for="${id}"[^>]*>([\\s\\S]*?)</label>`))?.[1] ?? ''
      expect(etiqueta).toMatch(rotulo)
    })
  }

  it('el país viene en Colombia, porque la fila solo lo pide si es otro', () => {
    expect(pagina).toMatch(/pais:\s*'Colombia'/)
  })

  it('los campos se envían con el autocompletado de dirección (guía de accesibilidad, Perc. 3.5)', () => {
    expect(control('municipio')).toMatch(/autocomplete="address-level2"/)
    expect(control('pais')).toMatch(/autocomplete="country-name"/)
  })

  it('con notificación física o certificada, dirección, municipio y país son obligatorios', () => {
    // Sin dirección completa no hay a dónde enviar la respuesta por correo físico.
    expect(pagina).toMatch(/CANALES_CON_DIRECCION[\s\S]*'fisico'[\s\S]*'certificado'/)
    for (const mensaje of ['Escriba la dirección', 'Escriba el municipio o distrito', 'Escriba el país']) {
      expect(pagina).toContain(mensaje)
    }
  })
})
