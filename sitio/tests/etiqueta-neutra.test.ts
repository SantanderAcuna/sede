/**
 * Regresión: la insignia "Responsable" era invisible (texto blanco sobre fondo transparente)
 * porque usaba `text-bg-light`, clase que Bootstrap 5.0.2 no incluye.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const leer = (ruta: string): string => readFileSync(resolve(__dirname, '..', ruta), 'utf8')

describe('insignia neutra', () => {
  it('ninguna página usa la clase inexistente text-bg-light', () => {
    expect(leer('app/pages/funcionarios.vue')).not.toContain('text-bg-light')
    expect(leer('app/pages/dependencias/[uuid]/index.vue')).not.toContain('text-bg-light')
  })

  it('la hoja define fondo y color con tokens, sin hex sueltos', () => {
    const css = leer('app/assets/css/sitio.css')
    const regla = css.slice(css.indexOf('.etiqueta-neutra {'))
    expect(regla).toContain('background-color: var(--color-superficie-neutra)')
    expect(regla).toContain('color: var(--color-texto-fuerte)')
    expect(regla.slice(0, regla.indexOf('}'))).not.toMatch(/#[0-9a-f]{3,6}/i)
  })
})

describe('descripción textual del organigrama de procedimientos', () => {
  it('la ficha la muestra y la enlaza a la imagen con aria-describedby solo si existe', () => {
    const ficha = leer('app/pages/dependencias/[uuid]/index.vue')

    expect(ficha).toContain('dependencia.organigrama.descripcion')
    expect(ficha).toContain('id="descripcion-organigrama"')
    expect(ficha).toContain(":aria-describedby=\"dependencia.organigrama.descripcion ? 'descripcion-organigrama' : undefined\"")
  })
})
