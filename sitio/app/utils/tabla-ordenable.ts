/**
 * Tipos de la tabla ordenable del Kit UI (`TablaOrdenableGovco`, RF-B3-076).
 *
 * Viven aparte del componente porque los usan también las páginas que arman sus
 * filas, y un `.vue` no es lugar para importar tipos desde fuera de él.
 */

export interface ColumnaTabla {
  clave: string
  titulo: string
  ordenable?: boolean
}

export interface CeldaTabla {
  texto: string
  /** Valor para ordenar cuando el texto no lo expresa (un número, una fecha ISO). */
  orden?: number | string
  /** Si lo trae, el texto se dibuja como enlace a esta dirección. */
  enlace?: string
}

export interface FilaTabla {
  id: string | number
  celdas: Record<string, CeldaTabla>
}

export interface TablaDeBloque {
  leyenda: string
  columnas: ColumnaTabla[]
  filas: FilaTabla[]
  columnaEncabezadoFila: string | undefined
}

/**
 * Convierte el contenido de un bloque de tabla del CMS (columnas y filas por posición) en lo que dibuja `TablaOrdenableGovco`.
 *
 * Devuelve `null` si no hay leyenda o columnas: una tabla que no se puede nombrar no se dibuja.
 */
export function tablaDeBloque(contenido: Record<string, unknown>): TablaDeBloque | null {
  const { leyenda, columnas, filas } = contenido
  if (typeof leyenda !== 'string' || leyenda === '' || !Array.isArray(columnas) || columnas.length === 0) return null
  const ordenable = contenido.ordenable === true
  return {
    leyenda,
    columnas: columnas.map((titulo: unknown, i) => ({ clave: `c${i}`, titulo: String(titulo), ordenable })),
    filas: (Array.isArray(filas) ? filas : []).map((fila: unknown, n) => ({
      id: n,
      celdas: Object.fromEntries(columnas.map((_, i) => [`c${i}`, { texto: String((Array.isArray(fila) ? fila[i] : '') ?? '') }])),
    })),
    columnaEncabezadoFila: contenido.encabezado_de_fila === false ? undefined : 'c0',
  }
}
