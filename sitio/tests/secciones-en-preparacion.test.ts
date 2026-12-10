/**
 * F7.8 · Las secciones obligatorias que ya salen del CMS tienen respaldo.
 *
 * `/servicios` y `/portales` las enlaza el menú y las exige FUN-013: si la API no contesta o la página no está publicada,
 * el ciudadano debe seguir viendo la sección «en preparación», no un 503 ni un 404.
 */
import { existsSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, expect, it } from 'vitest'

import { seccionDeRespaldo } from '../app/config/secciones-en-preparacion'

const pagina = (ruta: string) => fileURLToPath(new URL(`../app/pages/${ruta}`, import.meta.url))

describe('respaldo de las secciones obligatorias', () => {
  it.each(['servicios', 'portales', 'accesibilidad', 'atencion'])('%s tiene título y propósito, y ya no tiene archivo propio', (slug) => {
    const seccion = seccionDeRespaldo(slug)
    expect(seccion?.titulo).toBeTruthy()
    expect(seccion?.proposito).toBeTruthy()
    expect(existsSync(pagina(`${slug}.vue`))).toBe(false)
  })

  it('una dirección cualquiera no tiene respaldo: sigue respondiendo 404 o 503', () => {
    expect(seccionDeRespaldo('otra-pagina')).toBeNull()
    expect(seccionDeRespaldo('constructor')).toBeNull()
  })
})
