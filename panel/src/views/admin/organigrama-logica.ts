/**
 * Orden y presentación de la estructura orgánica en el panel.
 */
import type { DependenciaInput, DependenciaPanelItem } from '@/api/dependencias'

/** Una fila de la estructura: la dependencia y a qué profundidad cuelga. */
export interface FilaDeEstructura {
  dependencia: DependenciaPanelItem
  nivel: number
}

/**
 * Ordena las dependencias como el organigrama: cada una justo antes de sus dependencias adscritas.
 *
 * Los hermanos van por `orden` y luego por nombre. Una dependencia cuyo padre no está en la lista
 * (por ejemplo, si se retiró) se trata como de primer nivel, así nunca se pierde una fila.
 *
 * @param dependencias Dependencias activas, en cualquier orden.
 * @return Las filas en orden jerárquico, con su nivel desde 0; vacío si no hay dependencias.
 */
export function filasDeEstructura(dependencias: readonly DependenciaPanelItem[]): FilaDeEstructura[] {
  const ids = new Set(dependencias.map((d) => d.id))
  const hijas = new Map<number | null, DependenciaPanelItem[]>()

  for (const dependencia of dependencias) {
    const padre = dependencia.padre_id !== null && ids.has(dependencia.padre_id) ? dependencia.padre_id : null
    hijas.set(padre, [...(hijas.get(padre) ?? []), dependencia])
  }

  const filas: FilaDeEstructura[] = []
  const recorrer = (padre: number | null, nivel: number): void => {
    const hermanas = [...(hijas.get(padre) ?? [])].sort((a, b) => (a.orden - b.orden) || a.nombre.localeCompare(b.nombre, 'es'))
    for (const dependencia of hermanas) {
      filas.push({ dependencia, nivel })
      recorrer(dependencia.id, nivel + 1)
    }
  }
  recorrer(null, 0)

  return filas
}

/** Un apartado de contenido de la dependencia y si ya está cargado. */
export interface ApartadoDeContenido {
  etiqueta: string
  cargado: boolean
}

/**
 * Qué contenido propio tiene una dependencia, para ver de un vistazo qué le falta.
 *
 * @param dependencia Dependencia tal como la entrega el panel.
 * @return Un apartado por cada pieza que el sitio puede mostrar: misión, visión, funciones, logo y organigrama.
 */
export function apartadosDe(dependencia: DependenciaPanelItem): ApartadoDeContenido[] {
  return [
    { etiqueta: 'Misión', cargado: (dependencia.mision ?? '').trim() !== '' },
    { etiqueta: 'Visión', cargado: (dependencia.vision ?? '').trim() !== '' },
    { etiqueta: 'Funciones', cargado: (dependencia.funciones ?? '').trim() !== '' },
    { etiqueta: 'Logo', cargado: dependencia.imagen_url !== null },
    { etiqueta: 'Organigrama', cargado: dependencia.organigrama_url !== null },
  ]
}

/** Un cambio de orden: la dependencia queda con ese número entre sus hermanas. */
export interface CambioDeOrden {
  id: number
  orden: number
}

/**
 * Calcula los cambios de orden al subir o bajar una dependencia entre sus hermanas.
 *
 * Renumera a las hermanas de 1 a n (el orden guardado puede tener huecos o repetidos, y un simple
 * intercambio no movería nada) y devuelve solo las que cambian de número.
 *
 * @param filas Estructura en orden jerárquico (`filasDeEstructura`).
 * @param id Dependencia que se mueve.
 * @param direccion `-1` para subir, `1` para bajar.
 * @return Los cambios a guardar; vacío si ya está en el extremo o no existe.
 */
export function cambiosAlMover(filas: readonly FilaDeEstructura[], id: number, direccion: -1 | 1): CambioDeOrden[] {
  const mover = filas.find((fila) => fila.dependencia.id === id)?.dependencia
  if (mover === undefined) {
    return []
  }

  const ids = new Set(filas.map((fila) => fila.dependencia.id))
  const padreDe = (d: DependenciaPanelItem): number | null => (d.padre_id !== null && ids.has(d.padre_id) ? d.padre_id : null)
  const hermanas = filas.map((fila) => fila.dependencia).filter((d) => padreDe(d) === padreDe(mover))
  const posicion = hermanas.findIndex((d) => d.id === id)
  const destino = posicion + direccion
  if (destino < 0 || destino >= hermanas.length) {
    return []
  }

  const reordenadas = [...hermanas]
  reordenadas.splice(posicion, 1)
  reordenadas.splice(destino, 0, mover)

  return reordenadas
    .map((d, indice): CambioDeOrden => ({ id: d.id, orden: indice + 1 }))
    .filter((cambio) => hermanas.find((d) => d.id === cambio.id)?.orden !== cambio.orden)
}

/**
 * Arma lo que el servidor exige para guardar una dependencia, con los cambios indicados encima.
 *
 * El servidor valida el cuerpo completo (nombre, entidad, orden…), así que para cambiar un solo dato
 * hay que reenviar el resto tal como está guardado.
 *
 * @param dependencia Dependencia con su estado actual.
 * @param cambios Campos que cambian.
 */
export function entradaDe(dependencia: DependenciaPanelItem, cambios: Partial<DependenciaInput>): DependenciaInput {
  return {
    nombre: dependencia.nombre,
    codigo: dependencia.codigo,
    entidad_id: dependencia.entidad_id ?? 0,
    dependencia_padre_id: dependencia.padre_id,
    tipo: dependencia.tipo,
    mision: dependencia.mision,
    vision: dependencia.vision,
    fuente_url: dependencia.fuente_url,
    secciones: dependencia.secciones,
    responsable_perfil: dependencia.responsable_perfil,
    extension: dependencia.extension,
    correo: dependencia.correo,
    funciones: dependencia.funciones,
    responsable_nombre: dependencia.responsable_nombre,
    responsable_cargo: dependencia.responsable_cargo,
    orden: dependencia.orden,
    ...cambios,
  }
}
