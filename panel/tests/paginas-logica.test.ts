/**
 * F7.5b · Lógica pura de la lista de páginas del CMS y de su resumen en el escritorio.
 *
 * Nada de esto toca la red: son funciones sobre la forma que entrega `GET /panel/cms/sitios/{sitio}/paginas`.
 *
 *  - PG-1  El árbol se aplana en el orden de lectura (cada página tras su padre, por `orden`), con su nivel.
 *  - PG-2  Una página cuyo padre no está en la lista se trata como raíz: no desaparece.
 *  - PG-3  El estado se muestra en español y una variante de color coherente; un estado desconocido no rompe.
 *  - PG-4  El resumen cuenta solo lo que hay: ninguna cifra se estima ni se rellena.
 *  - PG-5  La dirección pública sale de la ruta canónica y actual del idioma por omisión.
 */
import { describe, expect, it } from 'vitest'

import {
  direccionPublica,
  etiquetaDeEstado,
  ordenarEnArbol,
  resumirPaginas,
  variantDeEstado,
  type PaginaAdmin,
} from '../src/views/admin/contenido/paginas-logica'

const pagina = (clave: string, extra: Partial<PaginaAdmin> = {}): PaginaAdmin => ({
  uuid: `uuid-${clave}`,
  type: 'pagina',
  clave,
  tipo: { codigo: 'seccion', nombre: 'Sección' },
  padre_uuid: null,
  es_inicio: false,
  orden: 0,
  requiere_autenticacion: false,
  visible_mapa_sitio: true,
  activa: true,
  rutas: [],
  version_actual: null,
  created_at: null,
  updated_at: null,
  ...extra,
})

const version = (estado: string, titulo = 'Título') => ({
  uuid: `v-${estado}`,
  numero_version: 1,
  titulo,
  estado: { codigo: estado, nombre: estado },
  updated_at: '2026-12-01T10:00:00-05:00',
})

describe('ordenarEnArbol (PG-1, PG-2)', () => {
  it('pone cada página tras su padre y respeta el orden entre hermanas', () => {
    const lista = [
      pagina('hija-b', { padre_uuid: 'uuid-raiz', orden: 2 }),
      pagina('otra', { orden: 2 }),
      pagina('raiz', { orden: 1 }),
      pagina('hija-a', { padre_uuid: 'uuid-raiz', orden: 1 }),
      pagina('nieta', { padre_uuid: 'uuid-hija-a', orden: 1 }),
    ]
    expect(ordenarEnArbol(lista).map((nodo) => [nodo.pagina.clave, nodo.nivel])).toEqual([
      ['raiz', 0],
      ['hija-a', 1],
      ['nieta', 2],
      ['hija-b', 1],
      ['otra', 0],
    ])
  })

  it('una página con padre ausente es raíz y no se pierde', () => {
    const lista = [pagina('huerfana', { padre_uuid: 'uuid-que-no-esta' })]
    expect(ordenarEnArbol(lista).map((nodo) => [nodo.pagina.clave, nodo.nivel])).toEqual([['huerfana', 0]])
  })

  it('una lista vacía da una lista vacía', () => {
    expect(ordenarEnArbol([])).toEqual([])
  })

  it('un ciclo entre padres no cuelga el panel ni pierde páginas', () => {
    const lista = [pagina('a', { padre_uuid: 'uuid-b' }), pagina('b', { padre_uuid: 'uuid-a' })]
    expect(ordenarEnArbol(lista).map((nodo) => nodo.pagina.clave).sort()).toEqual(['a', 'b'])
  })
})

describe('estados (PG-3)', () => {
  it.each([
    ['borrador', 'Borrador', 'neutral'],
    ['en_revision', 'En revisión', 'warning'],
    ['aprobado', 'Aprobado', 'info'],
    ['programado', 'Programado', 'info'],
    ['publicado', 'Publicado', 'success'],
    ['retirado', 'Retirado', 'danger'],
    ['archivado', 'Archivado', 'neutral'],
  ])('%s se muestra «%s» con la variante %s', (codigo, etiqueta, variante) => {
    expect(etiquetaDeEstado(codigo)).toBe(etiqueta)
    expect(variantDeEstado(codigo)).toBe(variante)
  })

  it('un estado desconocido se muestra tal cual y en neutro', () => {
    expect(etiquetaDeEstado('inventado')).toBe('inventado')
    expect(variantDeEstado('inventado')).toBe('neutral')
  })
})

describe('resumirPaginas (PG-4)', () => {
  it('cuenta total, activas, sin versión y por estado', () => {
    const lista = [
      pagina('a', { version_actual: version('publicado') }),
      pagina('b', { version_actual: version('borrador') }),
      pagina('c', { version_actual: version('borrador'), activa: false }),
      pagina('d', { version_actual: version('en_revision') }),
      pagina('e'),
    ]
    expect(resumirPaginas(lista)).toEqual({
      total: 5,
      activas: 4,
      sinVersion: 1,
      porEstado: { publicado: 1, borrador: 2, en_revision: 1 },
    })
  })

  it('una lista vacía da ceros, no cifras inventadas', () => {
    expect(resumirPaginas([])).toEqual({ total: 0, activas: 0, sinVersion: 0, porEstado: {} })
  })
})

describe('direccionPublica (PG-5)', () => {
  const ruta = (slug: string, extra = {}) => ({ uuid: slug, type: 'ruta' as const, idioma: 'es-CO', slug, es_canonica: true, es_actual: true, ...extra })

  it('usa la ruta canónica y actual del idioma por omisión', () => {
    const p = pagina('x', { rutas: [ruta('vieja', { es_actual: false }), ruta('nueva'), ruta('en', { idioma: 'en-US' })] })
    expect(direccionPublica(p)).toBe('/nueva')
  })

  it('la portada es la raíz', () => {
    expect(direccionPublica(pagina('inicio', { es_inicio: true, rutas: [ruta('inicio')] }))).toBe('/')
  })

  it('una página sin ruta vigente no tiene dirección', () => {
    expect(direccionPublica(pagina('x', { rutas: [ruta('vieja', { es_actual: false })] }))).toBeNull()
    expect(direccionPublica(pagina('x'))).toBeNull()
  })
})
