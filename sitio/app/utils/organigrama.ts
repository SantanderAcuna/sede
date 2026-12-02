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
 * Iniciales para el avatar de una persona (no se enlazan fotos de otro dominio: CSP).
 *
 * @param nombre Nombre completo.
 * @return Una o dos letras en mayúscula; vacío si no hay nombre.
 */
export function iniciales(nombre: string): string
{
  const palabras = nombre.trim().split(/\s+/).filter((p) => p.length > 2)

  return [palabras[0], palabras.length > 2 ? palabras[2] : palabras[1]]
    .map((p) => p?.charAt(0).toUpperCase() ?? '')
    .join('')
}

/**
 * Ids de todas las dependencias que tienen otras a cargo, para «Expandir todo».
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
