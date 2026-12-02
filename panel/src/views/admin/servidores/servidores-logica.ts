/**
 * Formación académica y experiencia laboral del servidor (F3), como filas de `ListaEditable`.
 *
 * El servidor **reemplaza** las listas completas cuando las recibe, así que el formulario siempre
 * envía lo que cargó más lo que el usuario cambió; nunca una lista parcial.
 */
import type { CampoLista } from '@/components/base/ListaEditable.vue'
import type { ExperienciaServidor, FormacionServidor } from '@/api/servidores'

type Fila = Record<string, unknown>

export function camposFormacion(niveles: Array<{ id: number; nombre: string }>): CampoLista[] {
  return [
    { clave: 'nivel_educativo_id', etiqueta: 'Nivel educativo', tipo: 'select', requerido: true, opciones: niveles.map((n) => ({ valor: String(n.id), etiqueta: n.nombre })) },
    { clave: 'titulo', etiqueta: 'Título obtenido', tipo: 'texto' },
    { clave: 'institucion', etiqueta: 'Institución', tipo: 'texto' },
    { clave: 'anio', etiqueta: 'Año', tipo: 'numero', ayuda: 'Cuatro cifras, por ejemplo 2015.' },
  ]
}

export const CAMPOS_EXPERIENCIA: CampoLista[] = [
  { clave: 'entidad', etiqueta: 'Entidad o empresa', tipo: 'texto' },
  { clave: 'cargo', etiqueta: 'Cargo', tipo: 'texto' },
  { clave: 'desde', etiqueta: 'Desde', tipo: 'fecha' },
  { clave: 'hasta', etiqueta: 'Hasta', tipo: 'fecha' },
]

const texto = (v: unknown): string | null => {
  const t = typeof v === 'string' ? v.trim() : ''
  return t === '' ? null : t
}

const vacia = (f: Fila): boolean => Object.values(f).every((v) => v === null || v === undefined || (typeof v === 'string' && v.trim() === ''))

export function filasDeFormaciones(lista: FormacionServidor[] | undefined): Fila[] {
  return (lista ?? []).map((f) => ({
    nivel_educativo_id: f.nivel_educativo_id === null ? '' : String(f.nivel_educativo_id),
    titulo: f.titulo ?? '',
    institucion: f.institucion ?? '',
    anio: f.anio ?? '',
  }))
}

/** Descarta las filas totalmente vacías; una fila a medias se envía y el servidor dice qué falta. */
export function formacionesDeFilas(filas: Fila[]): FormacionServidor[] {
  return filas.filter((f) => !vacia(f)).map((f) => ({
    nivel_educativo_id: f.nivel_educativo_id === '' || f.nivel_educativo_id == null ? null : Number(f.nivel_educativo_id),
    titulo: texto(f.titulo),
    institucion: texto(f.institucion),
    anio: typeof f.anio === 'number' ? f.anio : f.anio === '' || f.anio == null ? null : Number(f.anio),
  }))
}

export function filasDeExperiencias(lista: ExperienciaServidor[] | undefined): Fila[] {
  return (lista ?? []).map((e) => ({
    entidad: e.entidad ?? '',
    cargo: e.cargo ?? '',
    desde: e.desde ? e.desde.slice(0, 10) : '',
    hasta: e.hasta ? e.hasta.slice(0, 10) : '',
  }))
}

export function experienciasDeFilas(filas: Fila[]): ExperienciaServidor[] {
  return filas.filter((f) => !vacia(f)).map((f) => ({
    entidad: texto(f.entidad),
    cargo: texto(f.cargo),
    desde: texto(f.desde),
    hasta: texto(f.hasta),
  }))
}
