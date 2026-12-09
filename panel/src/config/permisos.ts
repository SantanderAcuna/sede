/**
 * Permisos por módulo del panel.
 *
 * Se declaran **una sola vez** aquí porque los consumen dos sitios que tienen
 * que decir lo mismo: `meta.permiso` de cada ruta (`src/router/index.ts`), que
 * decide si la pantalla se puede abrir, y el menú lateral
 * (`src/layouts/AdminLayout.vue`), que decide si el módulo se ofrece. Con dos
 * listas separadas, el día que una cambie la otra miente sin que nadie lo note.
 *
 * La nomenclatura es deliberadamente explícita (`modulo.accion`) porque estos
 * identificadores viajarán al backend: el nombre de un permiso es un contrato,
 * no una etiqueta de interfaz.
 *
 * Los módulos «en construcción» de la matriz (rutas bajo `/transparencia/`) no se
 * listan uno a uno: `permisoDeRuta` les da el permiso de Transparencia.
 *
 * La interfaz **no** es el control de seguridad: ocultar un módulo y bloquear
 * una ruta evitan el error y la confusión, pero es el backend quien vuelve a
 * comprobar el permiso en cada petición.
 */
import { PREFIJO_EN_CONSTRUCCION } from '@/config/navegacion'

export const PERMISO_POR_RUTA: Record<string, string> = {
  '/': 'panel-administrative',

  // Atención al ciudadano
  '/servicios/pqrsd': 'pqrsd.ver',
  '/servicios/tramites': 'tramites.ver',
  '/servicios/citas': 'citas.ver',
  '/servicios/notificaciones': 'notificaciones.ver',

  // Servicios al ciudadano
  '/carpeta': 'carpeta.ver',
  '/autenticacion': 'autenticacion.ver',

  // Contenidos
  '/contenido/paginas': 'paginas.ver',
  '/contenido/avisos': 'avisos.ver',
  '/accesibilidad': 'accesibilidad.ver',
  '/contenido/menus/sitio': 'menus.ver',
  '/contenido/redirecciones': 'redirecciones.ver',
  '/contenido/formularios': 'formularios.ver',
  '/contenido/medios': 'archivos.ver',
  '/contenido/medios/imagenes': 'archivos.ver',
  '/contenido/medios/documentos': 'archivos.ver',
  '/contenido/menus': 'menus.ver',
  '/transparencia': 'transparencia.ver',

  // Contenidos del sitio
  '/contenido/noticias': 'noticias.ver',
  '/contenido/carrusel': 'banners.ver',

  // Gestión documental e integraciones
  '/gestion-documental': 'documental.ver',
  '/sigmi': 'sigmi.ver',
  '/integraciones': 'integraciones.ver',

  // Administración
  '/administracion/usuarios': 'usuarios.ver',
  '/administracion/roles': 'roles.ver',
  '/administracion/auditoria': 'auditoria.ver',
  '/reportes': 'reportes.ver',
  '/asignacion': 'asignacion.ver',
  '/entidad/datos': 'entidad.ver',
  '/entidad/entes': 'entidad.ver',
  '/entidad/dependencias': 'dependencias.ver',
  '/entidad/organigrama': 'dependencias.ver',
  '/entidad/contactos': 'contactos.ver',
  '/entidad/sedes': 'sedes.ver',
  '/contenido/politicas': 'politicas.ver',
  '/entidad/servidores': 'servidores.ver',
  '/entidad/servidores/alcaldes': 'servidores.ver',
  '/entidad/servidores/secretarios': 'servidores.ver',
  '/entidad/servidores/directivos': 'servidores.ver',
  '/entidad/servidores/funcionarios': 'servidores.ver',
  '/entidad/escalas': 'escalas.ver',
  '/entidad/hojas-vida': 'hojasvida.ver',
  '/transparencia/documentos': 'documentos.ver',
  '/configuracion': 'configuracion.ver',

  // Mi cuenta
  '/perfil': 'perfil.ver',
}

/**
 * Permiso declarado para una ruta del panel.
 *
 * Devuelve `undefined` cuando la ruta no exige permiso propio; en tal caso la
 * guardia la deja pasar con sesión iniciada, y el menú la muestra. Es un valor
 * consciente, no un fallo silencioso: `sin-permiso` y las pantallas de acceso
 * son rutas que no pertenecen a ningún módulo.
 */
export function permisoDeRuta(ruta: string): string | undefined {
  if (ruta in PERMISO_POR_RUTA) {
    return PERMISO_POR_RUTA[ruta]
  } else if (ruta.startsWith(PREFIJO_EN_CONSTRUCCION)) {
    // Las subsecciones de la matriz aún sin módulo (`config/navegacion.ts`) son parte de Transparencia / ITA.
    return PERMISO_POR_RUTA['/transparencia']
  } else {
    return undefined
  }
}

/**
 * Permiso de una acción concreta sobre un módulo (`noticias`, `crear` → `noticias.crear`).
 *
 * Abrir una pantalla pide «ver»; los botones de crear, eliminar y publicar piden cada uno el suyo.
 * Así un rol puede mirar sin poder tocar, que es lo que la matriz de roles permite dar.
 */
export function permisoDe(modulo: string, accion: 'ver' | 'crear' | 'editar' | 'eliminar' | 'publicar'): string {
  return `${modulo}.${accion}`
}
