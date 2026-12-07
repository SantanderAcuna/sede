/**
 * La Mediateca en el menú: un grupo propio con «Todos los archivos» (lista, edita y elimina) y las vistas de subida por tipo.
 */
import { describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import { permisoDeRuta } from '../src/config/permisos'
import enrutador from '../src/router/index'

const VISTAS = [
  { ruta: '/contenido/medios', etiqueta: 'Todos los archivos', permiso: 'archivos.ver', tipo: undefined },
  { ruta: '/contenido/medios/imagenes', etiqueta: 'Imágenes', permiso: 'archivos.ver', tipo: 'imagen' },
  { ruta: '/contenido/medios/documentos', etiqueta: 'Documentos', permiso: 'archivos.ver', tipo: 'documento' },
] as const

describe('Mediateca en el sidebar', () => {
  it('es un grupo plegable con Todos los archivos, Imágenes y Documentos, en ese orden', () => {
    const grupo = GRUPOS_NAVEGACION.find((g) => g.id === 'mediateca')
    expect(grupo?.label).toBe('Mediateca')
    expect(grupo?.items.map((item) => [item.ruta, item.label])).toEqual(VISTAS.map((v) => [v.ruta, v.etiqueta]))
  })

  it('no ofrece Videos ni Audio: el servidor todavía no acepta esos archivos', () => {
    const rutas = GRUPOS_NAVEGACION.flatMap((g) => g.items.map((item) => item.ruta))
    expect(rutas.some((ruta) => ruta.endsWith('/videos') || ruta.endsWith('/audio'))).toBe(false)
  })

  it('ya no cuelga del grupo de identidad visual', () => {
    const identidad = GRUPOS_NAVEGACION.find((g) => g.id === 'identidad-visual')
    expect(identidad?.items.some((item) => item.ruta.startsWith('/contenido/medios'))).toBe(false)
  })

  it.each(VISTAS)('$ruta pide $permiso', ({ ruta, permiso, tipo }) => {
    expect(permisoDeRuta(ruta)).toBe(permiso)
    const registro = enrutador.resolve(ruta).matched.at(-1)
    expect(registro?.meta.permiso).toBe(permiso)
    const props = registro?.props.default
    const recibido = typeof props === 'object' && props !== null ? (props as { tipo?: string }).tipo : undefined
    expect(recibido).toBe(tipo)
  })
})
