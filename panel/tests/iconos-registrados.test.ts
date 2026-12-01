/**
 * Los íconos que la interfaz nombra tienen que estar registrados.
 *
 * `plugins/fontawesome.ts` registra los íconos de uno en uno (no la colección entera, que arrastraría unos 2.000 al
 * bundle). La consecuencia es que escribir `icono: 'sitemap'` en un ítem del menú NO falla en ningún sitio: Font
 * Awesome no encuentra el ícono, escribe un aviso en la consola del navegador y dibuja un hueco. El ítem aparece en el
 * sidebar sin ícono y ninguna otra prueba lo nota, porque todas las comprobaciones de la navegación miran etiquetas,
 * rutas y permisos, no el dibujo.
 *
 * Esta prueba cierra ese hueco: lee los nombres de ícono escritos en el código del panel y exige que cada uno esté en
 * el registro. Es una prueba de texto sobre el código fuente a propósito: el menú está declarado dentro de
 * `AdminLayout.vue` y no se exporta, y sacarlo a otro módulo solo para probarlo sería un refactor ajeno a este
 * cambio.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join, relative, resolve } from 'node:path'

import { findIconDefinition } from '@fortawesome/fontawesome-svg-core'
import type { IconName } from '@fortawesome/fontawesome-svg-core'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import '../src/plugins/fontawesome'

const RAIZ_SRC = resolve(__dirname, '../src')
const ARCHIVO_DEL_REGISTRO = join(RAIZ_SRC, 'plugins', 'fontawesome.ts')
const ARCHIVO_DEL_MENU = join(RAIZ_SRC, 'layouts', 'AdminLayout.vue')

/**
 * Formas en que el código nombra un ícono:
 *   icono: 'x'      (ítems del menú)       icon: 'x'      (comandos de la paleta)
 *   icon="x"  icon='x'  (atributo de <FaIcon>)    :icon="'x'"  (atributo enlazado a un literal)
 */
const PATRONES_DE_ICONO: readonly RegExp[] = [
  /\bicono:\s*'([a-z0-9-]+)'/g,
  /\bicon:\s*'([a-z0-9-]+)'/g,
  /\bicon=["']([a-z0-9-]+)["']/g,
  /:icon="'([a-z0-9-]+)'"/g,
  // `modulo('Etiqueta', '/ruta', 'icono')` es la forma que usa el árbol B/C del sidebar.
  /\bmodulo\(\s*'[^']+',\s*'[^']+',\s*'([a-z0-9-]+)'\s*\)/g,
]

function archivosDeCodigo(carpeta: string): string[] {
  return readdirSync(carpeta).flatMap((nombre) => {
    const ruta = join(carpeta, nombre)
    if (statSync(ruta).isDirectory()) return archivosDeCodigo(ruta)
    return /\.(vue|ts)$/.test(nombre) ? [ruta] : []
  })
}

/** Los nombres de ícono que cada archivo del panel escribe, salvo el propio registro. */
function nombresPorArchivo(): Map<string, Set<string>> {
  const resultado = new Map<string, Set<string>>()
  for (const archivo of archivosDeCodigo(RAIZ_SRC)) {
    if (archivo === ARCHIVO_DEL_REGISTRO) continue
    const texto = readFileSync(archivo, 'utf8')
    for (const patron of PATRONES_DE_ICONO) {
      for (const coincidencia of texto.matchAll(patron)) {
        const nombre = coincidencia[1] ?? ''
        const conjunto = resultado.get(archivo) ?? new Set<string>()
        conjunto.add(nombre)
        resultado.set(archivo, conjunto)
      }
    }
  }
  return resultado
}

/** ¿Está el ícono en el registro? El nombre viene de texto del código: justo lo que esta prueba comprueba. */
function estaRegistrado(nombre: string): boolean {
  return findIconDefinition({ prefix: 'fas', iconName: nombre as IconName }) !== undefined
}

describe('íconos del panel', () => {
  it('encuentra los nombres de ícono del menú (la prueba no se queda ciega)', () => {
    // Una prueba que no lee nada pasa siempre: si el menú cambiara de forma y el lector dejara de verlo, esto avisa.
    const delMenu = nombresPorArchivo().get(ARCHIVO_DEL_MENU) ?? new Set<string>()
    expect(delMenu.has('gauge-high')).toBe(true)
    expect(delMenu.size).toBeGreaterThan(20)
  })

  it('cada ítem del sidebar tiene un ícono registrado', () => {
    const texto = readFileSync(ARCHIVO_DEL_MENU, 'utf8')
    const items = [
      ...texto.matchAll(/label:\s*'([^']+)',\s*ruta:\s*'[^']+',\s*icono:\s*'([a-z0-9-]+)'/g),
      ...texto.matchAll(/\bmodulo\(\s*'([^']+)',\s*'[^']+',\s*'([a-z0-9-]+)'\s*\)/g),
    ]
    expect(items.length).toBeGreaterThan(20)

    const sinIcono = items
      .filter((item) => !estaRegistrado(item[2] ?? ''))
      .map((item) => `«${item[1]}» pide el ícono «${item[2]}», que no está en plugins/fontawesome.ts`)

    expect(sinIcono, `Ítems del sidebar que se dibujan sin ícono:\n  ${sinIcono.join('\n  ')}`).toEqual([])
  })

  it('todo ícono que el panel nombra está registrado', () => {
    const faltantes: string[] = []
    for (const [archivo, nombres] of nombresPorArchivo()) {
      for (const nombre of nombres) {
        if (!estaRegistrado(nombre)) faltantes.push(`${relative(RAIZ_SRC, archivo)}: «${nombre}»`)
      }
    }

    expect(faltantes, `Íconos sin registrar en plugins/fontawesome.ts:\n  ${faltantes.join('\n  ')}`).toEqual([])
  })

  it('el componente dibuja un svg para cada ícono del sidebar', () => {
    // Estar en el registro no basta si el componente no lo resuelve: se monta `<FaIcon>` de verdad.
    const texto = readFileSync(ARCHIVO_DEL_MENU, 'utf8')
    const nombres = [
      ...texto.matchAll(/ruta:\s*'[^']+',\s*icono:\s*'([a-z0-9-]+)'/g),
      ...texto.matchAll(/\bmodulo\(\s*'[^']+',\s*'[^']+',\s*'([a-z0-9-]+)'\s*\)/g),
    ].map((m) => m[1] ?? '')
    expect(nombres.length).toBeGreaterThan(20)

    const sinDibujo = nombres.filter((nombre) => {
      const envoltorio = mount(FontAwesomeIcon, { props: { icon: nombre } })
      return envoltorio.find('svg').exists() === false
    })

    expect(sinDibujo, `Íconos que el componente no dibuja: ${sinDibujo.join(', ')}`).toEqual([])
  })
})
