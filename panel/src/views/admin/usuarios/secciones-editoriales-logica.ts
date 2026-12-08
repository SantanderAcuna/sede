/**
 * Lógica de los roles editoriales por sección de una persona (F7.6a), sin pantalla.
 *
 * Un rol editorial se da sobre la página raíz de una sección y alcanza a todas sus descendientes. Las páginas se
 * ofrecen con el título de su versión más reciente; si una página aún no tiene versión se usa su clave.
 */
import { z } from 'zod'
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

/**
 * Las reglas del formulario para otorgar un rol editorial: hay que elegir sección y rol, y la persona no puede tener ya
 * ese rol en esa sección. Depende de lo que ya tiene, por eso recibe una función que lo lee cuando se valida.
 */
export function esquemaDeOtorgamiento(secciones: () => SeccionEditorial[]) {
  return z.object({ pagina_uuid: z.string().min(1, 'Elija la sección.'), rol: z.string().min(1, 'Elija el rol editorial.') }).superRefine((valores, contexto) => {
    if (valores.pagina_uuid !== '' && valores.rol !== '' && yaTieneElRol(secciones(), valores.pagina_uuid, valores.rol)) {
      contexto.addIssue({ code: 'custom', path: ['rol'], message: 'La persona ya tiene ese rol en esa sección.' })
    }
  })
}
