/**
 * Lógica pura de las pantallas de catálogos (Fase 1).
 *
 * Cada campo declara su tipo y, si es una lista, la fuente de sus opciones. El
 * panel no teclea ids: los elige de los catálogos que entrega el servidor
 * (`/panel/catalogos/referencias`). Las dependencias hijas se filtran por la
 * entidad elegida y los municipios por el departamento; así no se pueden
 * combinar datos de entidades o territorios distintos.
 */
import { parrafosDesdeTexto, textoDesdeParrafos } from './politicas-logica'

export type RecursoCatalogo = 'dependencias' | 'contactos' | 'sedes'

/** De dónde salen las opciones de un campo de selección. */
export type FuenteOpciones =
  | 'entidades'
  | 'dependencias'
  | 'tiposDependencia'
  | 'tiposContacto'
  | 'sedes'
  | 'departamentos'
  | 'municipios'

export interface CampoCatalogo {
  clave: string
  etiqueta: string
  tipo: 'texto' | 'numero' | 'correo' | 'booleano' | 'seleccion' | 'opcion' | 'area'
  obligatorio: boolean
  fuente?: FuenteOpciones
  ayuda?: string
}

export const CAMPOS: Record<RecursoCatalogo, CampoCatalogo[]> = {
  dependencias: [
    { clave: 'entidad_id', etiqueta: 'Entidad', tipo: 'seleccion', obligatorio: true, fuente: 'entidades' },
    { clave: 'dependencia_padre_id', etiqueta: 'Dependencia padre', tipo: 'seleccion', obligatorio: false, fuente: 'dependencias', ayuda: 'Opcional: déjelo vacío para una dependencia de primer nivel.' },
    { clave: 'nombre', etiqueta: 'Nombre', tipo: 'texto', obligatorio: true },
    { clave: 'tipo', etiqueta: 'Tipo de unidad', tipo: 'opcion', obligatorio: false, fuente: 'tiposDependencia', ayuda: 'Decide dónde aparece en el organigrama.' },
    { clave: 'codigo', etiqueta: 'Código', tipo: 'texto', obligatorio: false },
    { clave: 'orden', etiqueta: 'Orden', tipo: 'numero', obligatorio: true },
    { clave: 'correo', etiqueta: 'Correo', tipo: 'correo', obligatorio: false },
    { clave: 'extension', etiqueta: 'Extensión', tipo: 'texto', obligatorio: false },
    { clave: 'mision', etiqueta: 'Misión', tipo: 'area', obligatorio: false },
    { clave: 'vision', etiqueta: 'Visión', tipo: 'area', obligatorio: false },
    { clave: 'organigrama_descripcion', etiqueta: 'Descripción del organigrama de procedimientos', tipo: 'area', obligatorio: false, ayuda: 'Texto para quien no ve la imagen: quién depende de quién y qué procesos agrupa.' },
    { clave: 'funciones', etiqueta: 'Funciones', tipo: 'area', obligatorio: false },
    { clave: 'fuente_url', etiqueta: 'Fuente oficial (https)', tipo: 'texto', obligatorio: false },
    { clave: 'responsable_nombre', etiqueta: 'Responsable', tipo: 'texto', obligatorio: false },
    { clave: 'responsable_cargo', etiqueta: 'Cargo del responsable', tipo: 'texto', obligatorio: false },
  ],
  contactos: [
    { clave: 'tipo_contacto_id', etiqueta: 'Tipo de contacto', tipo: 'seleccion', obligatorio: true, fuente: 'tiposContacto' },
    { clave: 'valor', etiqueta: 'Valor (teléfono, correo, dirección u horario)', tipo: 'texto', obligatorio: true },
    { clave: 'canal', etiqueta: 'Canal', tipo: 'texto', obligatorio: false },
    { clave: 'prefijo_pais', etiqueta: 'Prefijo del país', tipo: 'texto', obligatorio: false },
    { clave: 'sede_id', etiqueta: 'Sede', tipo: 'seleccion', obligatorio: false, fuente: 'sedes' },
    { clave: 'dependencia_id', etiqueta: 'Dependencia', tipo: 'seleccion', obligatorio: false, fuente: 'dependencias' },
  ],
  sedes: [
    { clave: 'entidad_id', etiqueta: 'Entidad', tipo: 'seleccion', obligatorio: true, fuente: 'entidades' },
    { clave: 'nombre', etiqueta: 'Nombre', tipo: 'texto', obligatorio: false },
    { clave: 'direccion', etiqueta: 'Dirección', tipo: 'texto', obligatorio: true },
    { clave: 'departamento_id', etiqueta: 'Departamento', tipo: 'seleccion', obligatorio: false, fuente: 'departamentos' },
    { clave: 'municipio_id', etiqueta: 'Municipio', tipo: 'seleccion', obligatorio: false, fuente: 'municipios' },
    { clave: 'telefono', etiqueta: 'Teléfono', tipo: 'texto', obligatorio: false },
    { clave: 'correo', etiqueta: 'Correo', tipo: 'correo', obligatorio: false },
    { clave: 'codigo_postal', etiqueta: 'Código postal', tipo: 'texto', obligatorio: false },
    { clave: 'es_principal', etiqueta: 'Es la sede principal', tipo: 'booleano', obligatorio: false },
  ],
}

/** Una fila del editor de horarios de una sede. */
export interface HorarioFormulario {
  dia_semana: string
  hora_inicio: string
  hora_fin: string
}

export const DIAS = [
  { id: 1, nombre: 'Lunes' },
  { id: 2, nombre: 'Martes' },
  { id: 3, nombre: 'Miércoles' },
  { id: 4, nombre: 'Jueves' },
  { id: 5, nombre: 'Viernes' },
  { id: 6, nombre: 'Sábado' },
  { id: 7, nombre: 'Domingo' },
]

export interface ProblemaCatalogo {
  campo: string
  mensaje: string
}

/** Valida los campos declarados antes de enviar; el servidor vuelve a validar. */
export function validar(
  recurso: RecursoCatalogo,
  datos: Record<string, string | boolean>,
  horarios: HorarioFormulario[] = [],
): ProblemaCatalogo[] {
  const problemas: ProblemaCatalogo[] = []

  for (const campo of CAMPOS[recurso]) {
    const valor = datos[campo.clave]

    if (campo.obligatorio && (valor === undefined || valor === null || valor === '')) {
      problemas.push({ campo: campo.clave, mensaje: `${campo.etiqueta} es obligatorio.` })
      continue
    }

    if (campo.tipo === 'numero' && valor !== '' && valor !== null && valor !== undefined) {
      if (!Number.isInteger(Number(valor))) {
        problemas.push({ campo: campo.clave, mensaje: `${campo.etiqueta} debe ser un número entero.` })
      }
    }

    if (campo.tipo === 'correo' && typeof valor === 'string' && valor !== '' && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(valor)) {
      problemas.push({ campo: campo.clave, mensaje: `${campo.etiqueta} no es un correo válido.` })
    }
  }

  if (recurso === 'sedes') {
    horarios.forEach((horario, indice) => {
      if (!horario.dia_semana || !horario.hora_inicio || !horario.hora_fin) {
        problemas.push({ campo: `horarios.${indice}`, mensaje: 'Cada franja necesita día, hora de inicio y hora de fin.' })
      }
    })
  }

  return problemas
}

/** Convierte el formulario (texto) al cuerpo que espera la API. */
export function cuerpoDesde(
  recurso: RecursoCatalogo,
  datos: Record<string, string | boolean>,
  horarios: HorarioFormulario[] = [],
): Record<string, unknown> {
  const cuerpo: Record<string, unknown> = {}
  for (const campo of CAMPOS[recurso]) {
    const valor = datos[campo.clave]
    if (campo.tipo === 'numero' || campo.tipo === 'seleccion') {
      cuerpo[campo.clave] = valor === '' || valor === undefined || valor === null ? null : Number(valor)
    } else if (campo.tipo === 'booleano') {
      cuerpo[campo.clave] = Boolean(valor)
    } else {
      cuerpo[campo.clave] = valor === '' || valor === undefined ? null : valor
    }
  }
  if (recurso === 'sedes') {
    cuerpo.horarios = horarios
      .filter((h) => h.dia_semana && h.hora_inicio && h.hora_fin)
      .map((h) => ({ dia_semana: Number(h.dia_semana), hora_inicio: h.hora_inicio, hora_fin: h.hora_fin }))
  }
  return cuerpo
}

/**
 * Filtra las opciones que dependen de otro campo: las dependencias hijas por la
 * entidad elegida y los municipios por el departamento.
 */
export function opcionesDependientes<T extends { id: number }>(
  fuente: FuenteOpciones,
  opciones: { tiposDependencia?: T[]; entidades: T[]; dependencias: (T & { entidad_id: number | null })[]; municipios: (T & { departamento_id: number })[]; departamentos: T[]; tiposContacto: T[]; sedes: T[] },
  datos: Record<string, string | boolean>,
  clave: string,
): T[] {
  if (fuente === 'dependencias' && clave === 'dependencia_padre_id') {
    const entidad = Number(datos.entidad_id)
    return entidad ? (opciones.dependencias.filter((d) => d.entidad_id === entidad) as unknown as T[]) : (opciones.dependencias as unknown as T[])
  }
  if (fuente === 'municipios' && clave === 'municipio_id') {
    const departamento = Number(datos.departamento_id)
    return departamento ? (opciones.municipios.filter((m) => m.departamento_id === departamento) as unknown as T[]) : (opciones.municipios as unknown as T[])
  }
  return (opciones[fuente] ?? []) as T[]
}

/** Lo mínimo de una dependencia para ofrecerla en un selector. */
export interface DependenciaElegible {
  id: number
  nombre: string | null
  dependencia_padre_id: number | null
}

/** Dependencias que pueden ser padre de la que se edita: ni ella ni las que cuelgan de ella. */
export function padresPosibles<T extends DependenciaElegible>(dependencias: T[], editada: number | null): T[] {
  if (editada === null) return dependencias
  const excluidas = new Set<number>([editada])
  let crecio = true
  while (crecio) {
    crecio = false
    for (const d of dependencias) {
      if (d.dependencia_padre_id !== null && excluidas.has(d.dependencia_padre_id) && !excluidas.has(d.id)) {
        excluidas.add(d.id)
        crecio = true
      }
    }
  }
  return dependencias.filter((d) => !excluidas.has(d.id))
}

/** Nombre para un selector: si se repite, lleva el de su superior. */
export function etiquetaDeDependencia(dependencia: DependenciaElegible, todas: DependenciaElegible[]): string {
  const nombre = dependencia.nombre ?? `Dependencia ${dependencia.id}`
  const repetida = todas.filter((d) => d.nombre === dependencia.nombre).length > 1
  const padre = todas.find((d) => d.id === dependencia.dependencia_padre_id)
  return repetida && padre?.nombre ? `${nombre} — ${padre.nombre}` : nombre
}

/** Secciones y perfil del responsable tal como se editan: texto con párrafos separados por una línea en blanco. */
export interface ContenidoFormulario {
  secciones: { titulo: string; texto: string }[]
  formacion: string
  experiencia: string
  resumen: string
}

/** Lo guardado, para precargar los editores. */
export function formularioDeContenido(fila: {
  secciones?: { titulo: string; parrafos: string[] }[] | null
  responsable_perfil?: { formacion?: string[]; experiencia?: string[]; resumen?: string[] } | null
}): ContenidoFormulario {
  return {
    secciones: (fila.secciones ?? []).map((s) => ({ titulo: s.titulo, texto: textoDesdeParrafos(s.parrafos ?? []) })),
    formacion: textoDesdeParrafos(fila.responsable_perfil?.formacion ?? []),
    experiencia: textoDesdeParrafos(fila.responsable_perfil?.experiencia ?? []),
    resumen: textoDesdeParrafos(fila.responsable_perfil?.resumen ?? []),
  }
}

/** Lo que se envía: las secciones sin título ni texto se descartan. */
export function contenidoDeDependencia(contenido: ContenidoFormulario): Record<string, unknown> {
  return {
    secciones: contenido.secciones
      .filter((s) => s.titulo.trim() !== '' || s.texto.trim() !== '')
      .map((s) => ({ titulo: s.titulo.trim(), parrafos: parrafosDesdeTexto(s.texto) })),
    responsable_perfil: {
      formacion: parrafosDesdeTexto(contenido.formacion),
      experiencia: parrafosDesdeTexto(contenido.experiencia),
      resumen: parrafosDesdeTexto(contenido.resumen),
    },
  }
}
