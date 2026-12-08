/**
 * F7.5 · Esquemas de Zod de los formularios de una página: datos, direcciones, versiones y pasos del flujo editorial.
 */
import { describe, expect, it } from 'vitest'
import { esquemaDeDatosDePagina, esquemaDeNuevaVersion, ORDEN_MAXIMO_DE_PAGINA, TITULO_MAXIMO_DE_VERSION } from '../src/views/admin/contenido/paginas-logica'
import { esquemaDeNuevaRuta, esquemaDePaso, esquemaDeVersion } from '../src/views/admin/contenido/pagina-editor-logica'

const mensajes = (resultado: { success: boolean; error?: { issues: { message: string; path: PropertyKey[] }[] } }): Record<string, string> =>
  resultado.success ? {} : Object.fromEntries((resultado.error?.issues ?? []).map((i) => [String(i.path[0]), i.message]).reverse())

describe('esquemaDeDatosDePagina', () => {
  const datos = { activa: true, visible_mapa_sitio: true, requiere_autenticacion: false, es_inicio: false, orden: '3' }

  it('acepta un orden entero desde cero hasta el máximo del servidor', () => {
    for (const bueno of ['0', '7', String(ORDEN_MAXIMO_DE_PAGINA)]) expect(esquemaDeDatosDePagina.safeParse({ ...datos, orden: bueno }).success, bueno).toBe(true)
  })

  it('rechaza lo que no es un entero, negativo o más grande que el máximo', () => {
    for (const malo of ['', 'a', '-1', '1.5', String(ORDEN_MAXIMO_DE_PAGINA + 1)]) expect(esquemaDeDatosDePagina.safeParse({ ...datos, orden: malo }).success, malo).toBe(false)
    expect(mensajes(esquemaDeDatosDePagina.safeParse({ ...datos, orden: 'x' })).orden).toBe('El orden es un número entero desde 0.')
  })
})

describe('esquemaDeNuevaRuta', () => {
  it('acepta direcciones en minúsculas sin tildes con guiones sueltos', () => {
    for (const buena of ['atencion', 'atencion-ciudadana', 'a1-b2']) expect(esquemaDeNuevaRuta.safeParse({ slug: buena, es_canonica: false }).success, buena).toBe(true)
  })

  it('rechaza vacío, mayúsculas, tildes, barras, espacios y guiones sobrantes', () => {
    expect(mensajes(esquemaDeNuevaRuta.safeParse({ slug: '  ', es_canonica: false })).slug).toBe('Escriba la dirección.')
    for (const mala of ['Atencion', 'atención', 'a/b', 'a b', '-a', 'a--b', 'a'.repeat(201)]) expect(esquemaDeNuevaRuta.safeParse({ slug: mala, es_canonica: false }).success, mala).toBe(false)
  })
})

describe('esquemaDeNuevaVersion', () => {
  it('exige título y le pone tope', () => {
    expect(mensajes(esquemaDeNuevaVersion.safeParse({ titulo: '   ', copiar: true })).titulo).toBe('Escriba el título de la versión.')
    expect(esquemaDeNuevaVersion.safeParse({ titulo: 'a'.repeat(TITULO_MAXIMO_DE_VERSION), copiar: false }).success).toBe(true)
    expect(esquemaDeNuevaVersion.safeParse({ titulo: 'a'.repeat(TITULO_MAXIMO_DE_VERSION + 1), copiar: false }).success).toBe(false)
  })
})

describe('esquemaDeVersion', () => {
  const version = { titulo: 'Inicio', resumen: '', seo_titulo: '', seo_descripcion: '', seo_canonical: '', seo_robots: 'index,follow', motivo_cambio: '' }

  it('una versión mínima es válida y el título es obligatorio', () => {
    expect(esquemaDeVersion.safeParse(version).success).toBe(true)
    expect(mensajes(esquemaDeVersion.safeParse({ ...version, titulo: ' ' })).titulo).toBe('Escriba el título de la versión.')
  })

  it('respeta los topes del servidor', () => {
    expect(esquemaDeVersion.safeParse({ ...version, resumen: 'a'.repeat(501) }).success).toBe(false)
    expect(esquemaDeVersion.safeParse({ ...version, seo_titulo: 'a'.repeat(201) }).success).toBe(false)
    expect(esquemaDeVersion.safeParse({ ...version, seo_descripcion: 'a'.repeat(321) }).success).toBe(false)
    expect(esquemaDeVersion.safeParse({ ...version, motivo_cambio: 'a'.repeat(2001) }).success).toBe(false)
  })

  it('la dirección canónica externa es vacía o una dirección completa', () => {
    expect(esquemaDeVersion.safeParse({ ...version, seo_canonical: 'https://www.gov.co/x' }).success).toBe(true)
    for (const mala of ['/x', 'www.gov.co', 'javascript:alert(1)']) expect(esquemaDeVersion.safeParse({ ...version, seo_canonical: mala }).success, mala).toBe(false)
  })
})

describe('esquemaDePaso', () => {
  it('un paso sin fecha solo limita el motivo', () => {
    expect(esquemaDePaso(false).safeParse({ motivo: '', programada: '' }).success).toBe(true)
    expect(esquemaDePaso(false).safeParse({ motivo: 'a'.repeat(501), programada: '' }).success).toBe(false)
  })

  it('programar exige una fecha y hora válidas', () => {
    expect(mensajes(esquemaDePaso(true).safeParse({ motivo: '', programada: '' })).programada).toBe('Escriba una fecha y hora futuras.')
    expect(esquemaDePaso(true).safeParse({ motivo: '', programada: '2030-03-04T09:30' }).success).toBe(true)
  })
})
