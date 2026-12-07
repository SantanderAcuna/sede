/**
 * Lógica pura del organigrama interactivo (1.2): qué ramas se pueden abrir y qué
 * dependencias coinciden con el buscador. El dibujo vive en `OrganigramaInteractivo.vue`.
 */
import { normalizar, type NodoDependencia } from '~/utils/directorio'

/** Resultado del buscador: lo que se resalta y las ramas que hay que abrir para verlo. */
export interface ResultadoBusquedaArbol {
  coincidencias: Set<number>
  abrir: Set<number>
}

/**
 * Busca en nombre, código, responsable y cargo, sin distinguir tildes ni mayúsculas.
 *
 * @param arbol Raíces del organigrama.
 * @param texto Lo que escribió el ciudadano; vacío no marca nada.
 * @return Las coincidencias y los ancestros de cada una, que hay que abrir para mostrarla.
 */
export function buscarEnArbol(arbol: NodoDependencia[], texto: string): ResultadoBusquedaArbol
{
  const buscado = normalizar(texto)
  const resultado: ResultadoBusquedaArbol = { coincidencias: new Set(), abrir: new Set() }

  if (buscado === '') {
    return resultado
  }

  const recorrer = (nodo: NodoDependencia, ancestros: number[]): void => {
    const campos = [nodo.nombre, nodo.codigo ?? '', nodo.responsable_nombre ?? '', nodo.responsable_cargo ?? '']

    if (campos.some((campo) => normalizar(campo).includes(buscado))) {
      resultado.coincidencias.add(nodo.id)
      ancestros.forEach((id) => resultado.abrir.add(id))
    }

    nodo.hijas.forEach((hija) => recorrer(hija, [...ancestros, nodo.id]))
  }

  arbol.forEach((raiz) => recorrer(raiz, []))

  return resultado
}

/** El organigrama repartido en las bandas del oficial de la Alcaldía. */
export interface BandasDelOrganigrama {
  /** Oficinas que apoyan directamente al Despacho. */
  apoyo: NodoDependencia[]
  /** Secretarías que cuelgan del Despacho sin sector (General y Hacienda). */
  centrales: NodoDependencia[]
  /** Nivel de Coordinación; las secretarías de cada sector son sus hijas. */
  sectores: NodoDependencia[]
}

/**
 * Reparte las dependencias en las bandas del organigrama oficial según su `tipo`, sin
 * nombres en el código: lo que cambie en la BD cambia el dibujo.
 *
 * @param arbol Raíces ya anidadas.
 * @return Las tres bandas; las raíces que no son el Despacho se tratan como apoyo.
 */
export function bandasDelOrganigrama(arbol: NodoDependencia[]): BandasDelOrganigrama
{
  const nivelUno = arbol.flatMap((raiz) => (raiz.tipo === 'despacho' ? raiz.hijas : [raiz]))

  return {
    apoyo: nivelUno.filter((n) => n.tipo !== 'secretaria' && n.tipo !== 'sector'),
    centrales: nivelUno.filter((n) => n.tipo === 'secretaria'),
    sectores: nivelUno.filter((n) => n.tipo === 'sector'),
  }
}

/**
 * Reparte las oficinas de apoyo a los lados del tronco como el oficial: en su orden,
 * la primera columna (izquierda) es la más corta (5 de 12 en la estructura actual).
 *
 * @param apoyo Oficinas de apoyo, ya ordenadas.
 * @return Las dos columnas; ambas vacías si no hay oficinas.
 */
export function columnasDeApoyo(apoyo: NodoDependencia[]): { izquierda: NodoDependencia[], derecha: NodoDependencia[] }
{
  const corte = Math.max(0, Math.floor((apoyo.length - 1) / 2))

  return { izquierda: apoyo.slice(0, corte), derecha: apoyo.slice(corte) }
}

/**
 * Para cada unidad cuyo nombre se repite, el de la unidad de la que depende: sin él,
 * un lector de pantalla anuncia enlaces idénticos que llevan a sitios distintos.
 *
 * @param dependencias Lista plana publicada.
 * @return Id de la unidad repetida y nombre de su superior; vacío si no hay repetidos.
 */
export function superiorDeLasRepetidas(
  dependencias: readonly { id: number, nombre: string, padre_id: number | null }[],
): Map<number, string>
{
  const porId = new Map(dependencias.map((d) => [d.id, d.nombre]))
  const veces = new Map<string, number>()
  dependencias.forEach((d) => veces.set(d.nombre, (veces.get(d.nombre) ?? 0) + 1))

  return new Map(dependencias
    .filter((d) => (veces.get(d.nombre) ?? 0) > 1 && d.padre_id !== null && porId.has(d.padre_id))
    .map((d) => [d.id, porId.get(d.padre_id as number) as string]))
}
