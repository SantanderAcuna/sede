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

describe('fila 261 · opciones de la PQRSD', () => {
  it('ofrece «Solicitud de información», que la matriz nombra entre las opciones', () => {
    // «3.2.1 Selección de opción de la PQRSD (Petición, Queja/Reclamo, Solicitud de
    // Información, Denuncia, Sugerencia/ Propuesta).»
    expect(pagina).toMatch(/valor: 'solicitud_informacion', etiqueta: 'Solicitud de información'/)
  })
})

describe('fila 254 · campo trampa contra el spam', () => {
  // Bloque que contiene el campo trampa, con su envoltorio.
  const bloque = plantilla.match(/<div[^>]*class="campo-trampa"[^>]*>[\s\S]*?<\/div>/)?.[0] ?? ''

  it('existe, oculto para las personas y para la tecnología de apoyo', () => {
    expect(bloque, 'no hay bloque .campo-trampa').not.toBe('')
    expect(bloque).toMatch(/aria-hidden="true"/)
  })

  it('no se alcanza con el teclado ni se autocompleta', () => {
    expect(control('sitioWeb')).toMatch(/tabindex="-1"/)
    expect(control('sitioWeb')).toMatch(/autocomplete="off"/)
    expect(control('sitioWeb')).toMatch(/v-model="trampa"/)
  })
})

describe('filas 252 y 257 · el formulario radica de verdad', () => {
  it('envía con el cliente de la API y lee la constancia', () => {
    expect(pagina).toMatch(/api\.leer(<[^>]*>)?\(\s*'\/pqrsd'/)
    expect(pagina).toContain('formularioDeRadicacion(')
    expect(pagina).toContain('leerRadicacion(')
    expect(pagina).toContain('clasificarFalloDeEnvio(')
  })

  it('muestra el radicado y el código de seguimiento al ciudadano', () => {
    expect(plantilla).toContain('constancia.radicado')
    expect(plantilla).toContain('constancia.codigoSeguimiento')
  })

  it('ya no afirma que el formulario no radica', () => {
    expect(plantilla).not.toMatch(/no radica|no se radica ninguna|todavía no radica/i)
  })
})

describe('confirmación del correo, sin depender del canal', () => {
  it('la diferencia entre correos se avisa aunque no se haya escogido canal', () => {
    // Antes el aviso estaba en el `else` del canal: con el canal vacío no aparecía nunca.
    const validar = pagina.match(/function validar\(\)[\s\S]*?\n\}/)?.[0] ?? ''
    expect(validar).toMatch(/errorDeConfirmacionDeCorreo\(/)
    expect(validar).not.toMatch(/\} else if \(datos\.confirmacionCorreo/)
  })
})

describe('página PQRSD · tarjeta de solicitud de información (fila 261)', () => {
  const tipos = readFileSync(resolve(__dirname, '../app/pages/pqrsd.vue'), 'utf8')

  it('ofrece la tarjeta y enlaza al formulario con el tipo puesto', () => {
    expect(tipos).toMatch(/slug: 'solicitud_informacion'/)
    expect(tipos).toMatch(/\| 'solicitud_informacion'/)
  })
})
