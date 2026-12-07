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
  entidad_id?: number | null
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

/** Referencia a otra dependencia dentro de una ficha. */
export interface EnlaceDeDependencia {
  uuid: string
  nombre: string
  tipo: string | null
}

/** Contacto tipado de una dependencia. */
export interface ContactoDeDependencia {
  valor: string
  prefijo_pais: string | null
  tipo?: { codigo: string | null, nombre: string | null }
}

/** Respuesta de `GET /dependencias/{uuid}`. */
export interface FichaDeDependencia {
  uuid: string
  nombre: string
  tipo_etiqueta: string | null
  correo: string | null
  extension: string | null
  funciones: string | null
  responsable_nombre: string | null
  responsable_cargo: string | null
  responsable_perfil: { formacion: string[], experiencia: string[], resumen: string[] }
  mision: string | null
  vision: string | null
  secciones: { titulo: string, parrafos: string[] }[]
  fuente_url: string | null
  tipo?: string | null
  /** Logo o imagen propia de la dependencia; null si no tiene. */
  imagen_url?: string | null
  /** Foto de quien la dirige; null si no tiene. */
  responsable_foto_url?: string | null
  /** Imagen del organigrama de procedimientos, con su texto alternativo; null si no tiene. */
  organigrama?: { url: string, alt: string, formato: string, bytes: number, descripcion: string | null } | null
  ruta: EnlaceDeDependencia[]
  hijas: EnlaceDeDependencia[]
  contactos: ContactoDeDependencia[]
  telefono_entidad: string
}

/** Contactos de un mismo tipo, listos para mostrar. */
export interface GrupoDeContactos {
  codigo: string
  nombre: string
  valores: string[]
}

/**
 * Agrupa los contactos por su tipo, con el indicativo delante cuando lo tienen.
 *
 * @param contactos Contactos vigentes de la dependencia.
 * @return Un grupo por tipo, en el orden en que aparecen; vacío si no hay contactos.
 */
export function contactosPorTipo(contactos: readonly ContactoDeDependencia[]): GrupoDeContactos[]
{
  const grupos = new Map<string, GrupoDeContactos>()

  for (const contacto of contactos) {
    const codigo = contacto.tipo?.codigo ?? 'otro'
    const grupo = grupos.get(codigo) ?? { codigo, nombre: contacto.tipo?.nombre ?? 'Contacto', valores: [] }
    grupo.valores.push(contacto.prefijo_pais ? `${contacto.prefijo_pais} ${contacto.valor}` : contacto.valor)
    grupos.set(codigo, grupo)
  }

  return [...grupos.values()]
}

/**
 * Solo las dependencias de la entidad que encabeza la estructura (la del Despacho):
 * las entidades adscritas tienen su propio canal de peticiones.
 *
 * @param dependencias Listado público, que mezcla la Alcaldía y las adscritas.
 * @return Las de la Alcaldía; todas si no hay un Despacho con el que reconocerla.
 */
export function soloDeLaAlcaldia<T extends DependenciaElegible>(dependencias: readonly T[]): T[]
{
  const alcaldia = dependencias.find((d) => d.tipo === 'despacho')?.entidad_id

  return alcaldia === undefined ? [...dependencias] : dependencias.filter((d) => d.entidad_id === alcaldia)
}

/** Lo que se necesita para decidir qué se muestra en el índice y en la lista de funcionarios. */
export interface UnidadDeIndice {
  id: number
  padre_id: number | null
  tipo?: string | null
  responsable_nombre?: string | null
  responsable_cargo?: string | null
}

/** No son unidades que atiendan: la Alcaldía misma y las agrupaciones del organigrama. */
const SIN_TARJETA: readonly string[] = ['despacho', 'sector', 'consejo']

/**
 * Las dependencias que encabezan una tarjeta del índice, como en santamarta.gov.co/dependencias:
 * las secretarías y las unidades que cuelgan directamente del Despacho o de un sector.
 *
 * @param dependencias Listado completo, ya en su orden.
 * @return Las secretarías primero y después las demás, conservando el orden recibido.
 */
export function dependenciasPrincipales<T extends UnidadDeIndice>(dependencias: readonly T[]): T[]
{
  const tipoPorId = new Map(dependencias.map((d) => [d.id, d.tipo ?? '']))
  const principales = dependencias.filter((d) => {
    const superior = d.padre_id === null ? '' : (tipoPorId.get(d.padre_id) ?? '')

    return !SIN_TARJETA.includes(d.tipo ?? '') && (d.tipo === 'secretaria' || ['', 'despacho', 'sector'].includes(superior))
  })

  return [...principales.filter((d) => d.tipo === 'secretaria'), ...principales.filter((d) => d.tipo !== 'secretaria')]
}

/** Cómo se llama el botón que abre el perfil de quien dirige la unidad. */
export function rotuloDelResponsable(tipo: string | null | undefined): string
{
  return tipo === 'secretaria' ? 'Secretario' : 'Responsable'
}

/**
 * Iniciales para el avatar de una persona (la política de contenido solo admite imágenes
 * propias y no hay fotos cargadas).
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

/** Tamaños de archivo, de menor a mayor, con la base 1024 de los sistemas de archivos. */
const UNIDADES_DE_PESO = ['B', 'KB', 'MB', 'GB'] as const

/**
 * Peso de un archivo en palabras que una persona lee: «147 KB», «1,2 MB».
 *
 * @param bytes Tamaño en bytes; cero o negativo da «0 B».
 * @return El tamaño con la unidad más grande que lo deje en uno o más, y la coma decimal de es-CO.
 */
export function pesoLegible(bytes: number): string
{
  let valor = Math.max(0, bytes)
  let unidad = 0

  while (valor >= 1024 && unidad < UNIDADES_DE_PESO.length - 1) {
    valor /= 1024
    unidad++
  }

  const decimales = unidad === 0 || valor >= 100 ? 0 : 1

  return `${new Intl.NumberFormat('es-CO', { maximumFractionDigits: decimales }).format(valor)} ${UNIDADES_DE_PESO[unidad]}`
}
