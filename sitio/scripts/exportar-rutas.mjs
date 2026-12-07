/**
 * Exporta las rutas públicas declaradas en `app/config/sitemap.ts` al registro
 * que valida el backend. Así el panel no puede publicar un menú hacia una ruta
 * que el sitio no conoce.
 *
 * Uso: node scripts/exportar-rutas.mjs
 */
import { readFileSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'

const raiz = resolve(import.meta.dirname, '..')
const fuente = readFileSync(resolve(raiz, 'app/config/sitemap.ts'), 'utf8')
const rutas = [...new Set([...fuente.matchAll(/ruta:\s*'([^']+)'/g)].map((m) => m[1]))].sort()

writeFileSync(
  resolve(raiz, '../backend/resources/rutas-publicas.json'),
  `${JSON.stringify(rutas, null, 2)}\n`,
  'utf8',
)
console.log(`Rutas exportadas: ${rutas.length}`)
