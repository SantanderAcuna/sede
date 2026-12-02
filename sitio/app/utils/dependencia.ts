/**
 * Lógica pura sobre dependencias que comparten el formulario de petición y las fichas.
 */

/** Dependencia tal como la necesita un selector. */
export interface DependenciaElegible {
  id: number
  uuid: string
  nombre: string
  padre_id: number | null
  tipo?: string | null
}

/** Opción de un selector: se envía el `uuid`, se lee la etiqueta. */
export interface OpcionDeDependencia {
  uuid: string
  etiqueta: string
}

/** Agrupaciones del organigrama a las que no se dirige una petición. */
const SIN_ATENCION: readonly string[] = ['sector', 'consejo']

/**
 * Opciones para elegir una dependencia. Un nombre que se repite lleva el de su superior,
 * porque «Oficina de Apoyo a la Gestión» existe en tres secretarías.
 *
 * @param dependencias Dependencias publicadas.
 * @return Opciones ordenadas por etiqueta; vacía si no hay dependencias.
 */
export function opcionesDeDependencia(dependencias: readonly DependenciaElegible[]): OpcionDeDependencia[]
{
  const porId = new Map(dependencias.map((d) => [d.id, d]))
  const veces = new Map<string, number>()
  dependencias.forEach((d) => veces.set(d.nombre, (veces.get(d.nombre) ?? 0) + 1))

  return dependencias
    .filter((d) => !SIN_ATENCION.includes(d.tipo ?? ''))
    .map((d) => {
      const padre = d.padre_id === null ? undefined : porId.get(d.padre_id)
      const repetida = (veces.get(d.nombre) ?? 0) > 1 && padre !== undefined

      return { uuid: d.uuid, etiqueta: repetida ? `${d.nombre} — ${padre.nombre}` : d.nombre }
    })
    .sort((a, b) => a.etiqueta.localeCompare(b.etiqueta, 'es'))
}
