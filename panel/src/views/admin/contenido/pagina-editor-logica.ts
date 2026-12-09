/**
 * Lógica pura del editor de una página del CMS (F7.5c1).
 *
 * Qué se puede hacer con una versión lo decide el servidor (`transiciones_disponibles`, según el estado y el rol
 * editorial de quien consulta). Aquí solo se traduce a palabras, se comprueba lo que se puede comprobar antes de enviar
 * y se pasa entre lo que entrega la API y lo que edita el formulario. Nada de esto toca la red.
 */
import axios from 'axios'
import { z } from 'zod'
import { TITULO_MAXIMO_DE_VERSION } from './paginas-logica'

export interface VersionEditable {
  uuid: string
  numero_version: number
  titulo: string
  resumen: string | null
  seo_titulo: string | null
  seo_descripcion: string | null
  seo_canonical: string | null
  seo_robots: string
  motivo_cambio: string | null
  estado: { codigo: string; nombre: string }
}

export interface FormularioDeVersion {
  titulo: string
  resumen: string
  seo_titulo: string
  seo_descripcion: string
  seo_canonical: string
  seo_robots: string
  motivo_cambio: string
}

export interface CuerpoDeVersion {
  titulo: string
  resumen: string | null
  seo_titulo: string | null
  seo_descripcion: string | null
  seo_canonical: string | null
  seo_robots: string
  motivo_cambio: string | null
}

/** Valores de `seo_robots` que acepta el servidor, con su nombre para la persona. */
export const OPCIONES_ROBOTS: ReadonlyArray<{ valor: string; etiqueta: string }> = [
  { valor: 'index,follow', etiqueta: 'Indexar y seguir enlaces' },
  { valor: 'noindex,follow', etiqueta: 'No indexar, seguir enlaces' },
  { valor: 'index,nofollow', etiqueta: 'Indexar, no seguir enlaces' },
  { valor: 'noindex,nofollow', etiqueta: 'No indexar ni seguir enlaces' },
]

const ESTADO_BORRADOR = 'borrador'
const ESTADO_PROGRAMADO = 'programado'
const LARGO_MAXIMO_DE_SLUG = 200
/** El mismo patrón que valida el servidor para las direcciones de una página. */
const PATRON_DE_SLUG = /^[a-z0-9]+(?:-[a-z0-9]+)*$/

const ACCIONES_DE_TRANSICION: Readonly<Record<string, string>> = {
  borrador: 'Devolver a borrador',
  en_revision: 'Enviar a revisión',
  aprobado: 'Aprobar',
  programado: 'Programar publicación',
  publicado: 'Publicar',
  retirado: 'Retirar',
  archivado: 'Archivar',
}

/** Solo una versión en borrador se edita; las demás son historial o están en el flujo. */
export function esBorrador(version: Pick<VersionEditable, 'estado'>): boolean {
  return version.estado.codigo === ESTADO_BORRADOR
}

/** La acción en palabras de pasar a un estado; un destino que el panel no conoce se muestra tal cual. */
export function accionDeTransicion(destino: string): string {
  return ACCIONES_DE_TRANSICION[destino] ?? destino
}

/** Programar una publicación exige una fecha y hora futuras; el resto de las transiciones, no. */
export function requiereFecha(destino: string): boolean {
  return destino === ESTADO_PROGRAMADO
}

/**
 * El mensaje de por qué una dirección no sirve, o cadena vacía si sirve.
 *
 * Minúsculas, números y guiones sueltos, sin espacios ni barras. El servidor vuelve a comprobarlo; esto evita el viaje.
 */
export function mensajeDeSlug(slug: string): string {
  const texto = slug.trim()
  if (texto === '') return 'Escriba la dirección.'
  if (texto.length > LARGO_MAXIMO_DE_SLUG) return `La dirección no puede pasar de ${LARGO_MAXIMO_DE_SLUG} caracteres.`
  if (!PATRON_DE_SLUG.test(texto)) {
    return 'Use solo minúsculas sin tildes, números y guiones sueltos (por ejemplo, atencion-ciudadana).'
  }
  return ''
}

/** De la versión que entrega la API al formulario: sin nulos, que un campo de texto no entiende. */
export function versionDeFormulario(version: VersionEditable): FormularioDeVersion {
  return {
    titulo: version.titulo,
    resumen: version.resumen ?? '',
    seo_titulo: version.seo_titulo ?? '',
    seo_descripcion: version.seo_descripcion ?? '',
    seo_canonical: version.seo_canonical ?? '',
    seo_robots: version.seo_robots,
    motivo_cambio: version.motivo_cambio ?? '',
  }
}

function textoOnulo(valor: string): string | null {
  const texto = valor.trim()
  return texto === '' ? null : texto
}

/** Del formulario al cuerpo del envío: lo que se dejó vacío viaja como `null` y se recortan los espacios. */
export function cuerpoDeVersion(formulario: FormularioDeVersion): CuerpoDeVersion {
  return {
    titulo: formulario.titulo.trim(),
    resumen: textoOnulo(formulario.resumen),
    seo_titulo: textoOnulo(formulario.seo_titulo),
    seo_descripcion: textoOnulo(formulario.seo_descripcion),
    seo_canonical: textoOnulo(formulario.seo_canonical),
    seo_robots: formulario.seo_robots,
    motivo_cambio: textoOnulo(formulario.motivo_cambio),
  }
}

/**
 * Pasa la fecha de un campo `datetime-local` (`2027-03-04T09:30`, sin zona) a ISO con la zona de quien la escribió.
 *
 * @returns `null` si el valor no es una fecha y hora válidas.
 */
export function fechaLocalAIso(valor: string): string | null {
  const partes = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(valor)
  if (partes === null) return null
  const [anio, mes, dia, hora, minuto] = partes.slice(1).map(Number) as [number, number, number, number, number]
  const fecha = new Date(anio, mes - 1, dia, hora, minuto)
  const coincide = fecha.getFullYear() === anio && fecha.getMonth() === mes - 1 && fecha.getDate() === dia
    && fecha.getHours() === hora && fecha.getMinutes() === minuto
  return coincide ? fecha.toISOString() : null
}

/** Los errores de validación del servidor (422), el primer mensaje de cada campo; cualquier otro error no trae ninguno. */
export function erroresDeValidacion(error: unknown): Record<string, string> {
  if (!axios.isAxiosError(error) || error.response?.status !== 422) return {}
  const errores = (error.response.data as { errors?: Record<string, unknown> } | undefined)?.errors ?? {}
  const resultado: Record<string, string> = {}
  for (const [campo, mensajes] of Object.entries(errores)) {
    const primero = Array.isArray(mensajes) ? mensajes[0] : undefined
    if (typeof primero === 'string') resultado[campo] = primero
  }
  return resultado
}

const REGIONES: Readonly<Record<string, string>> = {
  hero: 'Portada',
  superior: 'Superior',
  principal: 'Principal',
  lateral: 'Lateral',
  inferior: 'Inferior',
  pie: 'Pie',
}

const TIPOS_DE_BLOQUE: Readonly<Record<string, string>> = {
  hero: 'Portada con imagen',
  texto_rico: 'Texto enriquecido',
  imagen: 'Imagen',
  video: 'Video',
  galeria: 'Galería',
  enlace: 'Enlace',
  acordeon: 'Acordeón',
  lista: 'Lista',
  aviso: 'Aviso',
  documento: 'Documento',
  formulario: 'Formulario',
  separador: 'Separador',
  tabla: 'Tabla',
  contactos_entidad: 'Contactos de la entidad',
  criterios_accesibilidad: 'Criterios de accesibilidad',
}

/** El nombre de una región de la página; un código desconocido se muestra tal cual. */
export function etiquetaDeRegion(codigo: string): string {
  return REGIONES[codigo] ?? codigo
}

/** El nombre de un tipo de bloque; un código desconocido se muestra tal cual. */
export function etiquetaDeTipoDeBloque(codigo: string): string {
  return TIPOS_DE_BLOQUE[codigo] ?? codigo
}

/** Una dirección nueva de una página y si pasa a ser la canónica. */
export const esquemaDeNuevaRuta = z.object({
  slug: z
    .string()
    .trim()
    .min(1, 'Escriba la dirección.')
    .max(LARGO_MAXIMO_DE_SLUG, `La dirección no puede pasar de ${LARGO_MAXIMO_DE_SLUG} caracteres.`)
    .regex(PATRON_DE_SLUG, 'Use solo minúsculas sin tildes, números y guiones sueltos (por ejemplo, atencion-ciudadana).'),
  es_canonica: z.boolean(),
})

const textoDeVersion = (maximo: number) => z.string().max(maximo, `No puede pasar de ${maximo} caracteres.`)

/** El contenido de una versión en borrador: título, resumen, SEO y motivo del cambio. */
export const esquemaDeVersion = z.object({
  titulo: z.string().trim().min(1, 'Escriba el título de la versión.').max(TITULO_MAXIMO_DE_VERSION, `El título no puede pasar de ${TITULO_MAXIMO_DE_VERSION} caracteres.`),
  resumen: textoDeVersion(500),
  seo_titulo: textoDeVersion(200),
  seo_descripcion: textoDeVersion(320),
  seo_canonical: z
    .string()
    .trim()
    .max(500, 'No puede pasar de 500 caracteres.')
    .refine((valor) => valor === '' || /^https?:\/\/\S+$/i.test(valor), 'Escriba una dirección completa que empiece por https://.'),
  seo_robots: z.string().min(1, 'Elija cómo se indexa.'),
  motivo_cambio: textoDeVersion(2000),
})

/** Los datos de un paso del flujo editorial: motivo y, al programar, la fecha y hora futuras (hora local). */
export function esquemaDePaso(programa: boolean) {
  return z
    .object({ motivo: textoDeVersion(500), programada: z.string() })
    .superRefine((paso, contexto) => {
      if (programa && fechaLocalAIso(paso.programada) === null) {
        contexto.addIssue({ code: 'custom', path: ['programada'], message: 'Escriba una fecha y hora futuras.' })
      }
    })
}
