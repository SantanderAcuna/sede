/**
 * Lógica pura de la lista de páginas del CMS y de su resumen en el escritorio (F7.5b).
 *
 * Trabaja sobre la forma que entrega `GET /panel/cms/sitios/{sitio}/paginas`. No toca la red ni inventa datos: si algo
 * no viene (una versión, una ruta), se declara ausente.
 */

import type { PaginaAdmin } from '@/api/cms'

export type { CatalogoItem, PaginaAdmin, RutaAdmin, SitioCms, VersionResumen } from '@/api/cms'

/** Código del idioma que el panel muestra por omisión; el único activo en F7 (D-34). */
export const IDIOMA_POR_OMISION = 'es-CO'

export interface NodoDeArbol {
  pagina: PaginaAdmin
  nivel: number
}

export interface ResumenDePaginas {
  total: number
  activas: number
  sinVersion: number
  /** Cuántas páginas hay en cada estado de su versión más reciente; solo aparecen los estados que existen. */
  porEstado: Record<string, number>
}

type VarianteDeEstado = 'neutral' | 'info' | 'success' | 'warning' | 'danger'

const ESTADOS: Record<string, { etiqueta: string; variante: VarianteDeEstado }> = {
  borrador: { etiqueta: 'Borrador', variante: 'neutral' },
  en_revision: { etiqueta: 'En revisión', variante: 'warning' },
  aprobado: { etiqueta: 'Aprobado', variante: 'info' },
  programado: { etiqueta: 'Programado', variante: 'info' },
  publicado: { etiqueta: 'Publicado', variante: 'success' },
  retirado: { etiqueta: 'Retirado', variante: 'danger' },
  archivado: { etiqueta: 'Archivado', variante: 'neutral' },
}

/** Nombre del estado para mostrar; un código que el panel no conoce se muestra tal cual. */
export function etiquetaDeEstado(codigo: string): string {
  return ESTADOS[codigo]?.etiqueta ?? codigo
}

/** Variante de color del estado; un código desconocido se muestra en neutro. */
export function variantDeEstado(codigo: string): VarianteDeEstado {
  return ESTADOS[codigo]?.variante ?? 'neutral'
}

function porOrden(a: PaginaAdmin, b: PaginaAdmin): number {
  return a.orden - b.orden
}

/**
 * Aplana el árbol de páginas en orden de lectura: cada página va justo tras su padre y las hermanas por `orden`.
 *
 * Una página cuyo padre no está en la lista se trata como raíz, y las que queden atrapadas en un ciclo de padres se
 * añaden al final como raíces: ninguna página desaparece de la lista ni cuelga el panel.
 */
export function ordenarEnArbol(paginas: readonly PaginaAdmin[]): NodoDeArbol[] {
  const existentes = new Set(paginas.map((pagina) => pagina.uuid))
  const hijas = new Map<string | null, PaginaAdmin[]>()
  for (const pagina of paginas) {
    const clave = pagina.padre_uuid !== null && existentes.has(pagina.padre_uuid) ? pagina.padre_uuid : null
    hijas.set(clave, [...(hijas.get(clave) ?? []), pagina])
  }

  const visitadas = new Set<string>()
  const resultado: NodoDeArbol[] = []
  const recorrer = (padre: string | null, nivel: number): void => {
    for (const pagina of [...(hijas.get(padre) ?? [])].sort(porOrden)) {
      if (visitadas.has(pagina.uuid)) continue
      visitadas.add(pagina.uuid)
      resultado.push({ pagina, nivel })
      recorrer(pagina.uuid, nivel + 1)
    }
  }

  recorrer(null, 0)
  for (const pagina of paginas) {
    if (visitadas.has(pagina.uuid)) continue
    visitadas.add(pagina.uuid)
    resultado.push({ pagina, nivel: 0 })
    recorrer(pagina.uuid, 1)
  }

  return resultado
}

/** Cuenta lo que hay, sin estimar nada: una lista vacía da ceros. */
export function resumirPaginas(paginas: readonly PaginaAdmin[]): ResumenDePaginas {
  const porEstado: Record<string, number> = {}
  let sinVersion = 0
  for (const pagina of paginas) {
    const version = pagina.version_actual
    if (version === null) {
      sinVersion += 1
      continue
    }
    porEstado[version.estado.codigo] = (porEstado[version.estado.codigo] ?? 0) + 1
  }

  return { total: paginas.length, activas: paginas.filter((pagina) => pagina.activa).length, sinVersion, porEstado }
}

/** Dirección pública de la página (`/slug`), o `null` si no tiene una ruta vigente en el idioma por omisión. */
export function direccionPublica(pagina: PaginaAdmin): string | null {
  const ruta = pagina.rutas.find(
    (candidata) => candidata.idioma === IDIOMA_POR_OMISION && candidata.es_canonica && candidata.es_actual,
  )
  if (ruta === undefined) return null
  return pagina.es_inicio ? '/' : `/${ruta.slug}`
}
