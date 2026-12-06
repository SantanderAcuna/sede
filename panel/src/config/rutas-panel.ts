/**
 * Rutas anteriores del panel y su destino por dominio (D-27).
 *
 * El panel organiza sus rutas por dominio: `/contenido`, `/transparencia`, `/entidad`, `/servicios` y
 * `/administracion`. Las direcciones anteriores (`configuracion/`, `contenidos/`, `tramites`…) pueden estar en
 * marcadores, correos o en la memoria de quien administra, así que siguen funcionando: cada una redirige a la
 * nueva conservando lo que sigue al prefijo (parámetros), la consulta y el ancla.
 *
 * Las pantallas viven solo en la ruta nueva. Estas entradas son el único lugar donde aparece la ruta anterior.
 */
import type { RouteLocation, RouteRecordRaw } from 'vue-router'

/** Un prefijo anterior y el prefijo que lo reemplaza, ambos sin la barra inicial. */
interface RedireccionDeRuta {
  desde: string
  hasta: string
  /** Solo la ruta exacta: no se redirige lo que cuelga de ella. */
  exacta?: boolean
}

export const REDIRECCIONES_DE_RUTAS: readonly RedireccionDeRuta[] = [
  { desde: 'configuracion/entidad', hasta: 'entidad/datos', exacta: true },
  { desde: 'configuracion/entidad/entes', hasta: 'entidad/entes' },
  { desde: 'configuracion/catalogos/dependencias/organigrama', hasta: 'entidad/organigrama' },
  { desde: 'configuracion/catalogos/dependencias', hasta: 'entidad/dependencias' },
  { desde: 'configuracion/catalogos/contactos', hasta: 'entidad/contactos' },
  { desde: 'configuracion/catalogos/sedes', hasta: 'entidad/sedes' },
  { desde: 'configuracion/servidores', hasta: 'entidad/servidores' },
  { desde: 'configuracion/escalas', hasta: 'entidad/escalas' },
  { desde: 'configuracion/hojas-vida', hasta: 'entidad/hojas-vida' },
  { desde: 'configuracion/politicas', hasta: 'contenido/politicas' },
  { desde: 'contenidos/noticias', hasta: 'contenido/noticias' },
  { desde: 'contenidos/carrusel', hasta: 'contenido/carrusel' },
  { desde: 'tramites', hasta: 'servicios/tramites' },
  { desde: 'pqrsd', hasta: 'servicios/pqrsd' },
  { desde: 'citas', hasta: 'servicios/citas' },
  { desde: 'notificaciones', hasta: 'servicios/notificaciones' },
  { desde: 'usuarios/roles', hasta: 'administracion/roles' },
  { desde: 'usuarios', hasta: 'administracion/usuarios' },
  { desde: 'auditoria', hasta: 'administracion/auditoria' },
  // Los marcadores del portal anterior pasan al CMS (D-27).
  { desde: 'cms', hasta: 'contenido/paginas', exacta: true },
  { desde: 'portal', hasta: 'contenido/paginas', exacta: true },
  { desde: 'sede', hasta: 'contenido/paginas', exacta: true },
]

/**
 * Registros de redirección para el enrutador.
 *
 * Cada prefijo anterior (`/tramites`) y todo lo que cuelga de él (`/tramites/nuevo`, `/tramites/:uuid`) llegan al
 * mismo lugar del prefijo nuevo. El enrutador prefiere la ruta más específica, así que `/usuarios/roles` gana a
 * `/usuarios` sin depender del orden de esta lista.
 */
export function redireccionesDeRutas(): RouteRecordRaw[] {
  return REDIRECCIONES_DE_RUTAS.map(({ desde, hasta, exacta }): RouteRecordRaw => {
    const prefijoAnterior = `/${desde}`
    return {
      path: exacta === true ? prefijoAnterior : `${prefijoAnterior}/:resto(.*)*`,
      redirect: (destino: RouteLocation) => ({
        path: `/${hasta}${destino.path.slice(prefijoAnterior.length)}`,
        query: destino.query,
        hash: destino.hash,
      }),
    }
  })
}
