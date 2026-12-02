/**
 * Lógica pura del organigrama (1.2) y del directorio institucional (1.4).
 *
 * Las dos páginas leen `GET /entidad`; aquí se arma lo que no depende de Nuxt:
 * el árbol de dependencias, el buscador, el orden de las sedes y la tabla de
 * horarios. Convención de días: 1 = lunes … 7 = domingo, la misma de `sedes.vue`.
 */

/** Dependencia tal como la publica `GET /entidad` (campos opcionales: el panel puede no tenerlos). */
export interface DependenciaPublica {
  id: number
  nombre: string
  padre_id: number | null
  orden?: number | null
  codigo?: string | null
  correo?: string | null
  extension?: string | null
  responsable_nombre?: string | null
  responsable_cargo?: string | null
}

/** Nodo del organigrama: la dependencia con sus dependencias adscritas ya ordenadas. */
export interface NodoDependencia extends DependenciaPublica {
  hijas: NodoDependencia[]
}

/** Franja de atención de una sede. */
export interface HorarioPublico {
  dia_semana: number
  hora_inicio: string
  hora_fin: string
}

/** Sede tal como la publica `GET /entidad`. */
export interface SedePublica {
  id: number
  nombre?: string | null
  direccion: string
  municipio?: string | null
  departamento?: string | null
  telefono?: string | null
  correo?: string | null
  es_principal: boolean
  horarios?: HorarioPublico[]
}

/** Fila de la tabla de horarios: días agrupados y la franja común. */
export interface FilaHorario {
  dias: string
  desde: string
  hasta: string
}

const DIAS: Record<number, string> = {
  1: 'Lunes', 2: 'Martes', 3: 'Miércoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sábado', 7: 'Domingo',
}

/**
 * Compara dos dependencias por su orden declarado y, a igual orden, por nombre.
 */
function compararDependencias(a: DependenciaPublica, b: DependenciaPublica): number
{
  const orden = (a.orden ?? Number.MAX_SAFE_INTEGER) - (b.orden ?? Number.MAX_SAFE_INTEGER)

  return orden !== 0 ? orden : a.nombre.localeCompare(b.nombre, 'es')
}

/**
 * Árbol de la estructura orgánica, que es la versión accesible del organigrama.
 *
 * @param dependencias Lista plana publicada; el orden de entrada no importa.
 * @return Raíces del árbol. Una dependencia cuyo padre no está publicado se
 *         muestra como raíz: retirarle el padre no debe ocultarla.
 */
export function arbolDependencias(dependencias: DependenciaPublica[]): NodoDependencia[]
{
  const nodos = new Map<number, NodoDependencia>()

  for (const dependencia of dependencias) {
    nodos.set(dependencia.id, { ...dependencia, hijas: [] })
  }

  const raices: NodoDependencia[] = []

  for (const nodo of nodos.values()) {
    const padre = nodo.padre_id === null ? undefined : nodos.get(nodo.padre_id)

    if (padre === undefined) {
      raices.push(nodo)
    } else {
      padre.hijas.push(nodo)
    }
  }

  for (const nodo of nodos.values()) {
    nodo.hijas.sort(compararDependencias)
  }

  return raices.sort(compararDependencias)
}

/**
 * Texto en minúsculas y sin tildes, para que «planeacion» encuentre «Planeación».
 */
function normalizar(texto: string): string
{
  return texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim()
}

/**
 * Dependencias que coinciden con el buscador del directorio institucional.
 *
 * @param dependencias Lista plana publicada.
 * @param texto        Lo que escribió el ciudadano; busca en nombre, código y responsable.
 * @return Coincidencias ordenadas por nombre; con el buscador vacío, todas.
 */
export function filtrarDependencias(dependencias: DependenciaPublica[], texto: string): DependenciaPublica[]
{
  const buscado = normalizar(texto)
  const ordenadas = [...dependencias].sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'))

  if (buscado === '') {
    return ordenadas
  }

  return ordenadas.filter((dependencia) => {
    const campos = [dependencia.nombre, dependencia.codigo ?? '', dependencia.responsable_nombre ?? '']

    return campos.some((campo) => normalizar(campo).includes(buscado))
  })
}

/**
 * Sedes con la principal primero (diseño-01 §5.4); el resto conserva su orden.
 */
export function ordenarSedes(sedes: SedePublica[]): SedePublica[]
{
  return [...sedes].sort((a, b) => Number(b.es_principal) - Number(a.es_principal))
}

/**
 * Nombre visible de un tramo de días: «Lunes» o «Lunes a viernes».
 */
function nombreTramo(desde: number, hasta: number): string
{
  const inicio = DIAS[desde] ?? String(desde)

  if (desde === hasta) {
    return inicio
  }

  return `${inicio} a ${(DIAS[hasta] ?? String(hasta)).toLowerCase()}`
}

/**
 * Tabla de horarios de una sede, agrupando días consecutivos con la misma franja.
 *
 * @param horarios Franjas publicadas, en cualquier orden.
 * @return Una fila por tramo de días consecutivos y franja; vacía si no hay horarios.
 */
export function agruparHorarios(horarios: HorarioPublico[]): FilaHorario[]
{
  const porFranja = new Map<string, number[]>()

  for (const horario of horarios) {
    const clave = `${horario.hora_inicio}|${horario.hora_fin}`
    porFranja.set(clave, [...(porFranja.get(clave) ?? []), horario.dia_semana])
  }

  const tramos: Array<FilaHorario & { primerDia: number }> = []

  for (const [clave, dias] of porFranja) {
    const [desde = '', hasta = ''] = clave.split('|')
    const ordenados = [...new Set(dias)].sort((a, b) => a - b)
    let inicio = ordenados[0] ?? 0

    ordenados.forEach((dia, indice) => {
      const siguiente = ordenados[indice + 1]

      if (siguiente !== dia + 1) {
        tramos.push({ dias: nombreTramo(inicio, dia), desde, hasta, primerDia: inicio })
        inicio = siguiente ?? dia
      }
    })
  }

  tramos.sort((a, b) => a.primerDia - b.primerDia || a.desde.localeCompare(b.desde))

  return tramos.map(({ dias, desde, hasta }) => ({ dias, desde, hasta }))
}
