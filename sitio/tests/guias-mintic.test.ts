/**
 * Hallazgos de la auditoría contra las guías de MinTIC y el Kit UI 9.2.
 *
 * jsdom no aplica hojas de estilo, así que aquí se comprueba lo mismo que en
 * `kit-estados-css.test.ts`: que **la regla existe en la hoja o el componente que
 * se sirve**, para que nadie la borre sin que una prueba falle. Que se vea bien lo
 * comprueba el navegador real (captura visual y axe).
 *
 * Cada bloque cita el hallazgo (A-, K-, U-) y la línea de la guía que lo exige.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { describe, expect, it } from 'vitest'

function leer(ruta: string): string
{
  return readFileSync(resolve(__dirname, '..', ruta), 'utf8')
}

/** El CSS sin comentarios, para que una cita en un comentario no cuente como regla. */
function sinComentarios(css: string): string
{
  return css.replace(/\/\*[\s\S]*?\*\//g, '')
}

/** El bloque `<style>` de un componente Vue, sin comentarios. */
function estiloDe(vue: string): string
{
  const bloque = vue.match(/<style[^>]*>([\s\S]*?)<\/style>/)
  return sinComentarios(bloque?.[1] ?? '')
}

/** El cuerpo de la primera regla cuyo selector coincide exactamente. */
function cuerpoDeRegla(css: string, selector: string): string
{
  const escapado = selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  const m = css.match(new RegExp(`(?:^|[}\\s])${escapado}\\s*\\{([^}]*)\\}`))
  return m?.[1] ?? ''
}

const tokens = sinComentarios(leer('app/assets/css/tokens.css'))
const sitio = sinComentarios(leer('app/assets/css/sitio.css'))

describe('A-01 · propósito del enlace (guía de accesibilidad L1121-1122)', () => {
  it('la ficha de trámite no usa «Ver más» como texto de enlace', () => {
    // La guía prohíbe «Aquí», «Ver más», «Leer más» y «Más información»: fuera de
    // contexto, el lector de pantalla anuncia varios enlaces iguales sin destino.
    const ficha = leer('app/pages/tramites/[slug].vue')
    expect(ficha).not.toMatch(/>\s*Ver más\s*</)
  })
})

describe('A-03 · espaciado del texto (guía de accesibilidad L745-752)', () => {
  it('el modo de espaciado separa los párrafos al menos 2 veces el tamaño de la fuente', () => {
    // La guía fija cuatro factores; interlínea, letras y palabras ya estaban. Faltaba
    // el espacio entre párrafos: «al menos 2 veces el tamaño de la fuente».
    const regla = cuerpoDeRegla(sitio, '.espaciado-govco p')
    expect(regla).toMatch(/margin-block-end:\s*2em/)
  })
})

describe('A-04 · foco visible del buscador (guía de accesibilidad L1176-1178)', () => {
  const buscador = estiloDe(leer('app/components/govco/BuscadorGovco.vue'))

  it('el foco del campo y del botón limpiar usa el token de foco, no el celeste', () => {
    // El celeste #00ADE7 da 2,58:1 sobre blanco; la guía pide 3:1 para el foco.
    expect(cuerpoDeRegla(buscador, '.input-search-basic-govco:focus')).toMatch(/var\(--buscador-foco\)/)
    expect(cuerpoDeRegla(buscador, '.btn-clean-basic-govco:focus-visible')).toMatch(/var\(--buscador-foco\)/)
  })

  it('la lupa usa el cobalto: el celeste daba 2,58:1 y un icono necesita 3:1 (guía, Perc. 4.7)', () => {
    expect(cuerpoDeRegla(buscador, '.btn-search-basic-govco')).toMatch(/color:\s*var\(--buscador-icono\)/)
    expect(tokens).toMatch(/--buscador-icono:\s*var\(--color-enlace\)/)
  })

  it('el token de foco es el cobalto del Kit', () => {
    expect(tokens).toMatch(/--buscador-foco:\s*var\(--color-enlace\)/)
  })

  it('el componente no escribe colores en crudo (AGENTS.md §3)', () => {
    // Solo se admiten dentro de un var() como respaldo del token del Kit.
    const sinRespaldos = buscador.replace(/var\([^)]*\)/g, '')
    expect(sinRespaldos).not.toMatch(/#[0-9a-fA-F]{3,6}\b/)
  })
})

describe('K-02 · tipografía del Kit (K:1315-1316)', () => {
  it('declara Verdana para el cuerpo y Nunito Sans para los títulos', () => {
    expect(tokens).toMatch(/--fuente-cuerpo:[^;]*Verdana[^;]*sans-serif/)
    expect(tokens).toMatch(/--fuente-titulos:[^;]*Nunito/)
  })

  it('los párrafos, leyendas y pies de foto del contenido usan la fuente de cuerpo', () => {
    const regla = cuerpoDeRegla(sitio, 'main figcaption')
    expect(regla).toMatch(/font-family:\s*var\(--fuente-cuerpo\)/)
    expect(sitio).toMatch(/main p,\s*main caption,\s*main figcaption\s*\{/)
  })
})

describe('K-04 · colores de estado del Kit (K:2523-2524)', () => {
  it('error y éxito usan el rojo y el verde informativos del Kit', () => {
    expect(tokens).toMatch(/--color-error:\s*var\(--govcolor-red,\s*#a80521\)/i)
    expect(tokens).toMatch(/--color-exito:\s*var\(--govcolor-green,\s*#158361\)/i)
  })
})

describe('U-04 · hoja de impresión (guía de usabilidad 4.7)', () => {
  it('existe una regla @media print que oculta la navegación del sitio', () => {
    const impresion = sitio.match(/@media print\s*\{([\s\S]*?)\n\}/)?.[1] ?? ''
    expect(impresion).not.toBe('')
    for (const selector of ['.barra-superior-govco', 'nav', '.pie-pagina-govco']) {
      expect(impresion, `la impresión no oculta ${selector}`).toContain(selector)
    }
  })
})
