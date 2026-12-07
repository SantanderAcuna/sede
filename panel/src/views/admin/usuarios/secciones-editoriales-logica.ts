/**
 * Lógica de los roles editoriales por sección de una persona (F7.6a), sin pantalla.
 *
 * Un rol editorial se da sobre la página raíz de una sección y alcanza a todas sus descendientes. Las páginas se
 * ofrecen con el título de su versión más reciente; si una página aún no tiene versión se usa su clave.
 */
import type { PaginaAdmin } from '@/api/cms'
import type { SeccionEditorial } from '@/api/usuarios'

export interface OpcionDeSeccion {
  uuid: string
  etiqueta: string
}

/** Las páginas ordenadas por nombre como opciones de sección: «Título (clave)», o solo la clave si no hay título. */
export function opcionesDeSeccion(paginas: PaginaAdmin[]): OpcionDeSeccion[] {
  return paginas
    .map((pagina): OpcionDeSeccion => {
      const titulo = pagina.version_actual?.titulo?.trim() ?? ''
      return { uuid: pagina.uuid, etiqueta: titulo === '' ? pagina.clave : `${titulo} (${pagina.clave})` }
    })
    .sort((a, b) => a.etiqueta.localeCompare(b.etiqueta, 'es-CO'))
}

/** Lo que se muestra de una sección: su nombre legible si la página está en la lista, o su clave. */
export function nombreDeSeccion(seccion: SeccionEditorial, opciones: OpcionDeSeccion[]): string {
  return opciones.find((opcion) => opcion.uuid === seccion.pagina.uuid)?.etiqueta ?? seccion.pagina.clave
}

/** ¿La persona ya tiene este rol en esta sección? Evita enviar un duplicado que el servidor rechazaría. */
export function yaTieneElRol(secciones: SeccionEditorial[], paginaUuid: string, rol: string): boolean {
  return secciones.some((seccion) => seccion.pagina.uuid === paginaUuid && seccion.rol.codigo === rol)
}

/** Valida el alta de un rol editorial antes de enviarla; devuelve un mensaje por campo con problema. */
export function validarOtorgamiento(secciones: SeccionEditorial[], paginaUuid: string, rol: string): Record<string, string> {
  const errores: Record<string, string> = {}
  if (paginaUuid === '') errores.pagina_uuid = 'Elija la sección.'
  if (rol === '') errores.rol = 'Elija el rol editorial.'
  if (paginaUuid !== '' && rol !== '' && yaTieneElRol(secciones, paginaUuid, rol)) {
    errores.rol = 'La persona ya tiene ese rol en esa sección.'
  }
  return errores
}
