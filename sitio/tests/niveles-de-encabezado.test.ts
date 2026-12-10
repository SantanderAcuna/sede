/**
 * Sitio · jerarquía de encabezados de la portada.
 *
 * La guía de accesibilidad web (§3.1.3, «Respetar la jerarquía») pide encabezados sin saltos: h1, h2, h3. La portada iba de
 * `h1` a `h5` (título de la diapositiva) y de `h2` a `h6` (tarjetas de «Secciones de la Sede»). El aspecto se conserva con
 * CSS propio, no con el nivel del encabezado.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import TarjetaInformacionGovco from '../app/components/govco/TarjetaInformacionGovco.vue'

describe('título de la diapositiva', () => {
  // El carrusel importa `#components` (alias de Nuxt) y no se monta en jsdom: se comprueba la plantilla.
  const fuente = readFileSync(resolve(__dirname, '../app/components/govco/CarruselGovco.vue'), 'utf8')

  it('es un h2 y no un h5: la portada ya tiene su h1', () => {
    expect(fuente).toContain('<h2 v-if="diapositiva.titulo">')
    expect(fuente).not.toMatch(/<h5\b/)
  })

  it('el CSS de la leyenda fija el interlineado, que antes venía del h5 del Kit', () => {
    expect(fuente).toMatch(/\.leyenda-carrusel h2\s*\{[^}]*line-height:/)
  })
})

describe('título de la tarjeta de módulo', () => {
  it('sin nivel pedido conserva el h6 del Kit, para no cambiar otras páginas', () => {
    const montado = mount(TarjetaInformacionGovco, { props: { tipo: 'modulo', titulo: 'Transparencia' } })

    expect(montado.find('.header-tarjeta-govco h6').exists()).toBe(true)
  })

  it('con nivel pedido usa ese encabezado y conserva la clase que fija el aspecto', () => {
    const montado = mount(TarjetaInformacionGovco, { props: { tipo: 'modulo', titulo: 'Transparencia', nivelTitulo: 3 } })

    expect(montado.find('.header-tarjeta-govco h3.titulo-tarjeta-nivel').text()).toBe('Transparencia')
    expect(montado.find('.header-tarjeta-govco h6').exists()).toBe(false)
  })
})
