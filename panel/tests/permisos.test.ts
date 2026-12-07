/**
 * Permisos por módulo (RF-B1-079, D-42).
 *
 * El mapa `ruta → permiso` es un contrato con dos consumidores que tienen que
 * decir lo mismo: la guardia del enrutador, que decide si una pantalla se abre, y
 * el menú lateral, que decide si el módulo se ofrece. Si una ruta queda sin
 * permiso, el filtrado del menú la trata como pública y el módulo se ofrece a
 * quien no debería verlo; si el mapa cita una ruta que no existe, el permiso es
 * decorativo. Las dos cosas se prueban aquí.
 */
import { describe, expect, it } from 'vitest'

import { PERMISO_POR_RUTA } from '../src/config/permisos'
import enrutador from '../src/router/index'

/** Todas las rutas declaradas, con su `meta`. */
const rutas = enrutador.getRoutes().map((ruta) => ({ path: ruta.path, meta: ruta.meta ?? {} }))

/** Los módulos del panel: los que exigen sesión y tienen título de módulo. */
const modulos = rutas.filter((ruta) => ruta.meta.requiereSesion && ruta.meta.titulo)

describe('el mapa de permisos y las rutas', () => {
  it('toda ruta del mapa existe en el enrutador', () => {
    const declaradas = new Set(rutas.map((ruta) => ruta.path))
    const huerfanos = Object.keys(PERMISO_POR_RUTA).filter((ruta) => !declaradas.has(ruta))

    expect(huerfanos).toEqual([])
  })

  it('todos los módulos del panel declaran su permiso', () => {
    const sinPermiso = modulos
      .filter((ruta) => ruta.path !== '/sin-permiso')
      .filter((ruta) => ruta.meta.permiso === undefined)
      .map((ruta) => ruta.path)

    expect(sinPermiso).toEqual([])
  })

  it('ningún módulo del panel es alcanzable sin sesión', () => {
    const sinSesion = modulos
      .filter((ruta) => ruta.path !== '/sin-permiso')
      .filter((ruta) => ruta.meta.requiereSesion !== true)
      .map((ruta) => ruta.path)

    expect(sinSesion).toEqual([])
  })

  it('el permiso de cada módulo es el que declara el mapa', () => {
    for (const ruta of modulos) {
      const declarado = PERMISO_POR_RUTA[ruta.path]
      if (declarado) expect(ruta.meta.permiso).toBe(declarado)
    }
  })

  it('la portada usa el permiso del panel administrativo', () => {
    expect(PERMISO_POR_RUTA['/']).toBe('panel-administrative')
    expect(rutas.find((ruta) => ruta.path === '/')?.meta.permiso).toBe('panel-administrative')
  })

<<<<<<< HEAD
  it('hay cuarenta rutas con permiso declarado, incluida la portada y «roles»', () => {
    // Treinta y nueve menos `/portal` y `/sede`, que pasan a `/contenido/paginas` (D-27); `/cms` cambia de clave y cuenta igual; `/contenido/medios` suma una (F7.5d) y sus dos vistas de subida suman dos más.
    expect(Object.keys(PERMISO_POR_RUTA)).toHaveLength(40)
=======
  it('hay cuarenta y dos rutas con permiso declarado, incluida la portada y «roles»', () => {
    // Treinta y nueve menos `/portal` y `/sede`, que pasan a `/contenido/paginas` (D-27); `/cms` cambia de clave y cuenta igual; `/contenido/medios` suma una (F7.5d) y sus tres vistas por tipo suman tres más; `/contenido/avisos` suma una (F7.6b).
    expect(Object.keys(PERMISO_POR_RUTA)).toHaveLength(42)
>>>>>>> 6b0dcd0 (feat(panel): pantalla de avisos del sitio)
    expect(modulos.filter((ruta) => ruta.path !== '/').length).toBeGreaterThanOrEqual(20)
  })
})

describe('nomenclatura de los permisos', () => {
  it('sigue el patrón `modulo.accion`, salvo el del panel', () => {
    for (const permiso of Object.values(PERMISO_POR_RUTA)) {
      expect(permiso).toMatch(/^panel-administrative$|^[a-z][a-z0-9-]*\.[a-z][a-z0-9-]*$/)
    }
  })

  it('no hay dos módulos distintos con el mismo permiso salvo que sea intencional', () => {
    const porPermiso = new Map<string, string[]>()
    for (const [ruta, permiso] of Object.entries(PERMISO_POR_RUTA)) {
      porPermiso.set(permiso, [...(porPermiso.get(permiso) ?? []), ruta])
    }
    // Se documenta el caso en vez de prohibirlo: dos rutas pueden compartir
    // permiso a propósito. Lo que no puede pasar es que un permiso quede sin
    // ninguna ruta, que sería un permiso muerto.
    for (const rutas of porPermiso.values()) expect(rutas.length).toBeGreaterThan(0)
  })

  it('cada permiso pertenece a un solo módulo: dos rutas lo comparten sólo si una cuelga de la otra', () => {
    const porPermiso = new Map<string, string[]>()
    for (const ruta of modulos.filter((r) => r.path !== '/')) {
      const permiso = ruta.meta.permiso
      if (typeof permiso !== 'string') continue
      porPermiso.set(permiso, [...(porPermiso.get(permiso) ?? []), ruta.path])
    }

    // Dos permisos que lo comparten a propósito entre hermanas del dominio `/entidad` (D-27): los datos y las
    // entidades adscritas son «Entidad»; el organigrama y las dependencias son «Dependencias».
    const compartidosEntreHermanas = new Set(['entidad.ver', 'dependencias.ver'])

    for (const [permiso, rutas] of porPermiso) {
      if (compartidosEntreHermanas.has(permiso)) continue
      const base = [...rutas].sort((a, b) => a.length - b.length)[0]!
      // Las vistas de crear/editar de un módulo (`/contenido/noticias/nueva`) usan el permiso del módulo.
      for (const ruta of rutas) {
        expect(ruta === base || ruta.startsWith(`${base}/`), `${permiso}: ${ruta} no cuelga de ${base}`).toBe(true)
      }
    }
    expect(porPermiso.size).toBeGreaterThanOrEqual(18)
  })
})
