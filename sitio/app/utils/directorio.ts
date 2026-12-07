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
  uuid?: string
  nombre: string
  padre_id: number | null
  orden?: number | null
  codigo?: string | null
  tipo?: string | null
  tipo_etiqueta?: string | null
  correo?: string | null
  extension?: string | null
  telefonos?: string[]
  responsable_nombre?: string | null
  responsable_cargo?: string | null
  /** Ruta pública del logo o imagen propia de la dependencia; null si no tiene. */
  imagen_url?: string | null
  /** Ruta pública de la foto de quien la dirige; null si no tiene. */
  responsable_foto_url?: string | null
}

/** Perfil público de un funcionario, deducido de su cargo por el backend. */
export type PerfilFuncionario = 'alcalde' | 'secretario' | 'directivo' | 'funcionario'

/** Fila de `GET /funcionarios`: quien dirige una dependencia o un servidor publicado. */
export interface FuncionarioPublico {
  origen: 'responsable' | 'servidor'
  uuid: string
  nombre: string
  cargo: string | null
  perfil: PerfilFuncionario
  perfil_etiqueta: string
  dependencia: string
  dependencia_uuid: string
  es_responsable: boolean
  foto_url: string | null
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

/** Fila de la tabla de horarios: un tramo de días y sus franjas en una sola línea. */
export interface FilaHorario {
  dias: string
  horario: string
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
export function normalizar(texto: string): string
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

const FORMATO_HORA = new Intl.DateTimeFormat('es-CO', { hour: 'numeric', minute: '2-digit', hour12: true, timeZone: 'UTC' })

/**
 * Hora «HH:MM» en formato de 12 horas de Colombia («2:00 p. m.»).
 */
function horaLegible(hora: string): string
{
  const [horas = 0, minutos = 0] = hora.split(':').map(Number)

  return FORMATO_HORA.format(new Date(Date.UTC(1970, 0, 1, horas, minutos)))
}

/**
 * Tabla de horarios de una sede, con el formato de la referencia (monteria.gov.co):
 * «Lunes a viernes — 8:00 a. m. a 12:00 p. m., 2:00 p. m. a 6:00 p. m.».
 *
 * @param horarios Franjas publicadas, en cualquier orden.
 * @return Una fila por tramo de días consecutivos con las mismas franjas; vacía si no hay horarios.
 */
export function agruparHorarios(horarios: HorarioPublico[]): FilaHorario[]
{
  const franjasPorDia = new Map<number, HorarioPublico[]>()

  for (const horario of horarios) {
    franjasPorDia.set(horario.dia_semana, [...(franjasPorDia.get(horario.dia_semana) ?? []), horario])
  }

  const dias = [...franjasPorDia.keys()].sort((a, b) => a - b)
  const textoDe = (dia: number): string => (franjasPorDia.get(dia) ?? [])
    .sort((a, b) => a.hora_inicio.localeCompare(b.hora_inicio))
    .map((franja) => `${horaLegible(franja.hora_inicio)} a ${horaLegible(franja.hora_fin)}`)
    .join(', ')
  const filas: FilaHorario[] = []
  let inicio = dias[0] ?? 0

  dias.forEach((dia, indice) => {
    const siguiente = dias[indice + 1]
    const continua = siguiente === dia + 1 && textoDe(siguiente) === textoDe(dia)

    if (!continua) {
      filas.push({ dias: nombreTramo(inicio, dia), horario: textoDe(dia) })
      inicio = siguiente ?? dia
    }
  })

  return filas
}

/** Una dependencia en el orden del organigrama, con su profundidad. */
export interface FilaJerarquica {
  dependencia: NodoDependencia
  nivel: number
}

/**
 * Recorre el organigrama en preorden: cada dependencia va seguida de sus adscritas.
 *
 * @param arbol Raíces del organigrama, ya ordenadas.
 * @return Lista plana en orden de lectura; `nivel` es 0 para las raíces.
 */
export function recorridoJerarquico(arbol: NodoDependencia[]): FilaJerarquica[]
{
  const filas: FilaJerarquica[] = []
  const visitar = (nodo: NodoDependencia, nivel: number): void => {
    filas.push({ dependencia: nodo, nivel })
    nodo.hijas.forEach((hija) => visitar(hija, nivel + 1))
  }

  arbol.forEach((raiz) => visitar(raiz, 0))

  return filas
}

/**
 * Funciones de una dependencia como lista: el panel las guarda en un texto con
 * una función por línea o separadas por viñetas.
 *
 * @param texto Texto de funciones tal como lo publica la API; vacío o nulo da una lista vacía.
 * @return Funciones sin espacios sobrantes ni líneas vacías.
 */
export function listaDeFunciones(texto: string | null | undefined): string[]
{
  return (texto ?? '')
    .split(/\r?\n|•/)
    .map((linea) => linea.trim())
    .filter((linea) => linea.length > 0)
}

/**
 * Teléfono que se muestra de una dependencia: el suyo o, si no tiene, el conmutador
 * de la entidad (dicho como tal), con la extensión cuando la hay.
 *
 * @return Vacío si no hay teléfono propio, conmutador ni extensión.
 */
export function telefonoDeDependencia(dependencia: DependenciaPublica, conmutador: string): string
{
  const propios = (dependencia.telefonos ?? []).join(' / ')
  const base = propios !== '' ? propios : (conmutador === '' ? '' : `Conmutador ${conmutador}`)
  const extension = dependencia.extension ? `Ext. ${dependencia.extension}` : ''

  return [base, extension].filter((parte) => parte !== '').join(' · ')
}
