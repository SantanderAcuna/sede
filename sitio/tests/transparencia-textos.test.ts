/**
 * Sitio · textos de relleno de Transparencia (Ley 1712).
 *
 * El índice y la página de cada bloque tienen un texto de respaldo cuando el menú no trae descripción. Ese texto no puede
 * prometer «documentos y enlaces oficiales» mientras el bloque no los tenga: en la auditoría del 2026-12-09 los 10 bloques
 * decían eso y ninguno enlazaba un solo documento. La ciudadanía lee una promesa que la página no cumple.
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { describe, expect, it } from 'vitest'

const leer = (ruta: string): string => readFileSync(resolve(__dirname, '..', ruta), 'utf8')

const ARCHIVOS = ['app/pages/transparencia/index.vue', 'app/pages/transparencia/[seccion].vue']

describe('textos de respaldo de Transparencia', () => {
  it.each(ARCHIVOS)('%s no promete documentos que el bloque puede no tener', (archivo) => {
    expect(leer(archivo)).not.toContain('con sus documentos y enlaces oficiales')
  })

  it.each(ARCHIVOS)('%s dice que los documentos se publican cuando la Entidad los carga', (archivo) => {
    expect(leer(archivo)).toContain('cuando la Entidad los carga')
  })
})
