/**
 * WCAG 1.4.11: el anillo de foco debe contrastar al menos 3:1. Un anillo al 40 % de opacidad
 * sobre blanco queda cerca de 2:1, así que ningún componente base lo usa translúcido.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const fuentes: string[] = [
  'src/components/base/BaseButton.vue',
  'src/components/base/SubirImagen.vue',
  'src/views/admin/OrganigramaView.vue',
]

describe('anillo de foco', () => {
  it.each(fuentes)('%s no usa anillos de foco translúcidos', (ruta: string) => {
    const texto: string = readFileSync(resolve(__dirname, '..', ruta), 'utf8')
    expect(texto).not.toMatch(/focus(-visible|-within)?:ring-[a-z]+(-\d+)?\/\d+/)
  })
})
