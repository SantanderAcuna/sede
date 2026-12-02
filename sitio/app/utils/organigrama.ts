/**
 * Lógica pura del organigrama interactivo (1.2): qué ramas se pueden abrir y qué
 * dependencias coinciden con el buscador. El dibujo vive en `OrganigramaInteractivo.vue`.
 */
import { normalizar, type NodoDependencia } from '~/utils/directorio'

/** Resultado del buscador: lo que se resalta y las ramas que hay que abrir para verlo. */
export interface ResultadoBusqueda {
  coincidencias: Set<number>
  abrir: Set<number>
}

/**
 * Ids de todas las dependencias que tienen adscritas, para «Expandir todo».
 *
 * @param arbol Raíces del organigrama, ya anidadas.
 * @return Conjunto de ids con al menos una hija; vacío si el árbol es plano.
 */
export function idsConRamas(arbol: NodoDependencia[]): Set<number>
{
  const ids = new Set<number>()
  const pendientes = [...arbol]

  while (pendientes.length > 0) {
    const nodo = pendientes.pop()

    if (nodo !== undefined && nodo.hijas.length > 0) {
      ids.add(nodo.id)
      pendientes.push(...nodo.hijas)
    }
  }

  return ids
}

/**
 * Busca en nombre, código, responsable y cargo, sin distinguir tildes ni mayúsculas.
 *
 * @param arbol Raíces del organigrama.
 * @param texto Lo que escribió el ciudadano; vacío no marca nada.
 * @return Las coincidencias y los ancestros de cada una, que hay que abrir para mostrarla.
 */
export function buscarEnArbol(arbol: NodoDependencia[], texto: string): ResultadoBusqueda
{
  const buscado = normalizar(texto)
  const resultado: ResultadoBusqueda = { coincidencias: new Set(), abrir: new Set() }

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
