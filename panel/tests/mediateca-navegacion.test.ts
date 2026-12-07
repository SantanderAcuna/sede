/**
 * La Mediateca en el menú: un grupo propio con sus cuatro vistas. Cada vista es la misma pantalla de la lista, con el
 * tipo ya filtrado, y todas piden el mismo permiso que la lista general.
 */
import { describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import { permisoDeRuta } from '../src/config/permisos'
import enrutador from '../src/router/index'

const VISTAS = [
  { ruta: '/contenido/medios', etiqueta: 'Todos los archivos', tipo: undefined },
  { ruta: '/contenido/medios/imagenes', etiqueta: 'Imágenes', tipo: 'imagen' },
  { ruta: '/contenido/medios/videos', etiqueta: 'Videos', tipo: 'video' },
  { ruta: '/contenido/medios/documentos', etiqueta: 'Documentos', tipo: 'documento' },
] as const

describe('Mediateca en el sidebar', () => {
  it('es un grupo plegable con las cuatro vistas, en ese orden', () => {
    const grupo = GRUPOS_NAVEGACION.find((g) => g.id === 'mediateca')
    expect(grupo?.label).toBe('Mediateca')
    expect(grupo?.items.map((item) => [item.ruta, item.label])).toEqual(VISTAS.map((v) => [v.ruta, v.etiqueta]))
  })

  it('ya no cuelga del grupo de identidad visual', () => {
    const identidad = GRUPOS_NAVEGACION.find((g) => g.id === 'identidad-visual')
    expect(identidad?.items.some((item) => item.ruta.startsWith('/contenido/medios'))).toBe(false)
  })

  it.each(VISTAS)('$ruta pide archivos.ver y abre la lista con el tipo $tipo', ({ ruta, tipo }) => {
    expect(permisoDeRuta(ruta)).toBe('archivos.ver')
    const registro = enrutador.resolve(ruta).matched.at(-1)
    expect(registro?.meta.permiso).toBe('archivos.ver')
    const props = registro?.props.default
    expect(typeof props === 'object' && props !== null ? (props as { tipoFijo?: string }).tipoFijo : undefined).toBe(tipo)
  })
})
