import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'

const raiz = resolve(__dirname, '..')
const sitemap = readFileSync(resolve(raiz, 'app/config/sitemap.ts'), 'utf8')
const declaradas = [...new Set([...sitemap.matchAll(/ruta:\s*'([^']+)'/g)].map((m) => m[1]))].sort()
const registro = JSON.parse(
  readFileSync(resolve(raiz, '../backend/resources/rutas-publicas.json'), 'utf8'),
) as string[]

describe('registro de rutas públicas', () => {
  it('coincide con las rutas declaradas en sitemap.ts', () => {
    expect(registro).toEqual(declaradas)
  })

  it('incluye las rutas principales y no publica rutas inventadas', () => {
    expect(registro).toContain('/')
    expect(registro).toContain('/tramites')
    expect(registro).not.toContain('/esta-ruta-no-existe')
  })
})
