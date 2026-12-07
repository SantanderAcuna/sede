/**
 * F7.5a1 · Rutas del panel por dominio (D-27).
 *
 * El panel pasa de rutas mezcladas (`configuracion/`, `contenidos/`, `tramites`…) a cinco dominios:
 * `/contenido`, `/transparencia`, `/entidad`, `/servicios` y `/administracion`. Las rutas anteriores siguen
 * funcionando: redirigen a la nueva conservando parámetros, consulta y ancla. Lo que estas pruebas fijan:
 *
 *  - RD-1  Cada ruta anterior llega a la nueva, con sus parámetros, su consulta y su ancla.
 *  - RD-2  Cada pantalla real conserva su permiso: una ruta renombrada sin su clave de permiso pasaría sin
 *          comprobarlo (la guardia solo comprueba `meta.permiso` si existe).
 *  - RD-3  Ninguna clave de `PERMISO_POR_RUTA` queda huérfana, apuntando a una ruta que ya no existe.
 *  - RD-4  Las rutas anteriores no quedan registradas como pantallas: solo como redirecciones.
 *  - RD-6  Los marcadores `/cms`, `/portal` y `/sede` llevan a la lista de páginas del CMS.
 *  - RD-5  Cada ítem del menú lateral apunta a una ruta que existe y no a una redirección.
 */
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import { PERMISO_POR_RUTA } from '../src/config/permisos'
import enrutador from '../src/router/index'
import { useSesionStore } from '../src/stores/sesion'

const UUID = '0197a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5b'

/** Ruta anterior → ruta nueva, con el nombre de la pantalla a la que debe llegar. */
const CASOS: Array<[string, string, string]> = [
  ['/configuracion/entidad', '/entidad/datos', 'panel.entidad'],
  ['/configuracion/entidad/entes', '/entidad/entes', 'panel.entidades'],
  ['/configuracion/entidad/entes/nueva', '/entidad/entes/nueva', 'panel.entidades.nueva'],
  ['/configuracion/entidad/entes/7/editar', '/entidad/entes/7/editar', 'panel.entidades.editar'],
  ['/configuracion/catalogos/dependencias', '/entidad/dependencias', 'panel.catalogos.dependencias'],
  ['/configuracion/catalogos/dependencias/organigrama', '/entidad/organigrama', 'panel.organigrama'],
  ['/configuracion/catalogos/dependencias/nueva', '/entidad/dependencias/nueva', 'panel.catalogos.dependencias.nueva'],
  ['/configuracion/catalogos/dependencias/12/editar', '/entidad/dependencias/12/editar', 'panel.catalogos.dependencias.editar'],
  ['/configuracion/catalogos/contactos', '/entidad/contactos', 'panel.catalogos.contactos'],
  ['/configuracion/catalogos/contactos/3/editar', '/entidad/contactos/3/editar', 'panel.catalogos.contactos.editar'],
  ['/configuracion/catalogos/sedes', '/entidad/sedes', 'panel.catalogos.sedes'],
  ['/configuracion/catalogos/sedes/nueva', '/entidad/sedes/nueva', 'panel.catalogos.sedes.nueva'],
  ['/configuracion/servidores', '/entidad/servidores', 'panel.servidores'],
  ['/configuracion/servidores/alcaldes', '/entidad/servidores/alcaldes', 'panel.servidores.alcaldes'],
  [`/configuracion/servidores/${UUID}/editar`, `/entidad/servidores/${UUID}/editar`, 'panel.servidores.editar'],
  ['/configuracion/escalas', '/entidad/escalas', 'panel.escalas'],
  ['/configuracion/escalas/5/editar', '/entidad/escalas/5/editar', 'panel.escalas.editar'],
  ['/configuracion/hojas-vida', '/entidad/hojas-vida', 'panel.hojas-vida'],
  [`/configuracion/hojas-vida/${UUID}/editar`, `/entidad/hojas-vida/${UUID}/editar`, 'panel.hojas-vida.editar'],
  ['/configuracion/politicas', '/contenido/politicas', 'panel.politicas'],
  ['/configuracion/politicas/nueva', '/contenido/politicas/nueva', 'panel.politicas.nueva'],
  ['/configuracion/politicas/uso-de-cookies', '/contenido/politicas/uso-de-cookies', 'panel.politicas.editar'],
  ['/contenidos/noticias', '/contenido/noticias', 'panel.noticias'],
  [`/contenidos/noticias/${UUID}`, `/contenido/noticias/${UUID}`, 'panel.noticias.editar'],
  ['/contenidos/carrusel', '/contenido/carrusel', 'panel.banners'],
  [`/contenidos/carrusel/${UUID}`, `/contenido/carrusel/${UUID}`, 'panel.banners.editar'],
  ['/tramites', '/servicios/tramites', 'tramites'],
  ['/tramites/nuevo', '/servicios/tramites/nuevo', 'panel.tramites.nuevo'],
  [`/tramites/${UUID}`, `/servicios/tramites/${UUID}`, 'panel.tramites.editar'],
  ['/pqrsd', '/servicios/pqrsd', 'pqrsd'],
  ['/citas', '/servicios/citas', 'citas'],
  ['/notificaciones', '/servicios/notificaciones', 'notificaciones'],
  ['/usuarios', '/administracion/usuarios', 'usuarios'],
  ['/usuarios/nuevo', '/administracion/usuarios/nuevo', 'panel.usuarios.nuevo'],
  [`/usuarios/${UUID}`, `/administracion/usuarios/${UUID}`, 'panel.usuarios.editar'],
  ['/usuarios/roles', '/administracion/roles', 'panel.roles'],
  ['/usuarios/roles/nuevo', '/administracion/roles/nuevo', 'panel.roles.nuevo'],
  ['/usuarios/roles/4', '/administracion/roles/4', 'panel.roles.editar'],
  ['/auditoria', '/administracion/auditoria', 'auditoria'],
  ['/cms', '/contenido/paginas', 'panel.paginas'],
  ['/portal', '/contenido/paginas', 'panel.paginas'],
  ['/sede', '/contenido/paginas', 'panel.paginas'],
]

/** Cada permiso de «ver» del mapa con sus acciones de crear, editar, eliminar y publicar: las pantallas de alta y edición piden las suyas. */
const TODOS_LOS_PERMISOS: string[] = Object.values(PERMISO_POR_RUTA).flatMap((ver) => {
  const modulo = ver.replace(/\.ver$/, '')
  return [ver, ...['crear', 'editar', 'eliminar', 'publicar'].map((accion) => `${modulo}.${accion}`)]
})

/** Inicia una sesión de prueba con todos los permisos del panel, sin llamadas HTTP. */
function iniciarSesionConTodoPermiso(): void {
  const sesion = useSesionStore()
  // @ts-expect-error — estado interno del store, solo para la prueba.
  sesion.usuario = { id: 99, email: 'prueba@santamarta.gov.co', nombre: 'Prueba', permisos: TODOS_LOS_PERMISOS }
  // @ts-expect-error — estado interno del store, solo para la prueba.
  sesion.token = 'token-de-prueba'
  // @ts-expect-error — estado interno del store, solo para la prueba.
  sesion.inicializado = true
}

beforeEach(async () => {
  setActivePinia(createPinia())
  iniciarSesionConTodoPermiso()
  await enrutador.push('/perfil')
})

describe('rutas anteriores redirigen a la nueva (RD-1)', () => {
  it.each(CASOS)('%s → %s', async (vieja, nueva, nombre) => {
    await enrutador.push(vieja)
    const destino = enrutador.currentRoute.value
    expect(destino.fullPath).toBe(nueva)
    expect(destino.name).toBe(nombre)
    expect(destino.redirectedFrom?.fullPath).toBe(vieja)
  })

  it('conserva la consulta y el ancla', async () => {
    await enrutador.push('/contenidos/noticias?pagina=3#lista')
    expect(enrutador.currentRoute.value.fullPath).toBe('/contenido/noticias?pagina=3#lista')
  })

  it('la ruta nueva responde directamente, sin pasar por una redirección', async () => {
    await enrutador.push('/entidad/datos')
    expect(enrutador.currentRoute.value.name).toBe('panel.entidad')
    expect(enrutador.currentRoute.value.redirectedFrom).toBeUndefined()
  })
})

const RUTAS = enrutador.getRoutes()
/** La pantalla de «sin permiso» exige sesión pero no un permiso: es adonde se llega al no tenerlo. */
const SIN_PERMISO_POR_DISEÑO = new Set(['/sin-permiso'])
const PANTALLAS = RUTAS.filter(
  (ruta) => ruta.meta.requiereSesion === true && ruta.redirect === undefined && !SIN_PERMISO_POR_DISEÑO.has(ruta.path),
)

describe('cada pantalla conserva su permiso (RD-2)', () => {
  it.each(PANTALLAS.map((ruta) => [ruta.path, ruta.meta.permiso] as const))('%s tiene permiso', (_ruta, permiso) => {
    expect(permiso).toBeTruthy()
  })
})

describe('el mapa de permisos no tiene claves huérfanas (RD-3)', () => {
  const rutasExistentes = new Set(RUTAS.map((ruta) => ruta.path))
  it.each(Object.keys(PERMISO_POR_RUTA).filter((clave) => clave !== '/'))('%s existe como ruta', (clave) => {
    expect(rutasExistentes.has(clave)).toBe(true)
  })
})

describe('las rutas anteriores son solo redirecciones (RD-4)', () => {
  const ANTERIORES = ['/configuracion/entidad', '/configuracion/catalogos/sedes', '/configuracion/servidores', '/contenidos/noticias', '/tramites', '/usuarios', '/usuarios/roles', '/auditoria', '/pqrsd', '/cms', '/portal', '/sede']
  it.each(ANTERIORES)('%s no es una pantalla', (anterior) => {
    const registros = RUTAS.filter((ruta) => ruta.path === anterior || ruta.path.startsWith(`${anterior}/`))
    expect(registros.length).toBeGreaterThan(0)
    expect(registros.every((ruta) => ruta.redirect !== undefined)).toBe(true)
  })
})

describe('el menú lateral apunta a pantallas reales (RD-5)', () => {
  const items = GRUPOS_NAVEGACION.flatMap((grupo) => grupo.items)
  it.each(items.map((item) => item.ruta))('%s es una pantalla', (ruta) => {
    const registro = RUTAS.find((candidata) => candidata.path === ruta)
    expect(registro).toBeDefined()
    expect(registro?.redirect).toBeUndefined()
  })
})
