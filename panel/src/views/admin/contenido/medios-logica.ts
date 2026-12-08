/**
 * Lógica pura de la mediateca del panel (F7.5d).
 *
 * El servidor decide qué archivos acepta y valida; aquí se evita el viaje con lo que se puede comprobar antes (tipo y
 * tamaño del archivo), se pasa entre la ficha de la API y el formulario y se arma lo que se envía.
 */
import type { MedioAdmin, UsoDeMedio, CuerpoDeFicha, VarianteDeMedio } from '@/api/medios'

export type { MedioAdmin, UsoDeMedio, CuerpoDeFicha } from '@/api/medios'

export interface FormularioDeFicha {
  nombre: string
  alt_defecto: string
  es_decorativo: boolean
  credito: string
  licencia: string
  es_publico: boolean
}

/** El tamaño máximo de un archivo: el mismo que acepta el servidor (20 MB). */
export const MAXIMO_BYTES = 20 * 1024 * 1024

/** Las extensiones que acepta el servidor (espeja `TiposDeArchivo::EXTENSIONES`, más `jpeg`, el mismo formato que `jpg`). */
export const EXTENSIONES_PERMITIDAS: readonly string[] = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'csv', 'json', 'xml']

/** Las extensiones de la vista «Imágenes» de la Mediateca. */
export const EXTENSIONES_DE_IMAGEN: readonly string[] = ['png', 'jpg', 'jpeg', 'gif', 'webp']

/** Las extensiones de la vista «Documentos»: todo lo que acepta el servidor y no es imagen. */
export const EXTENSIONES_DE_DOCUMENTO: readonly string[] = EXTENSIONES_PERMITIDAS.filter((extension) => !EXTENSIONES_DE_IMAGEN.includes(extension))

const TIPOS_CON_VISTA_PREVIA: ReadonlySet<string> = new Set(['imagen', 'svg', 'icono'])
const KILOBYTE = 1024
const MEGABYTE = KILOBYTE * 1024

const NOMBRES_DE_TIPO: Readonly<Record<string, string>> = {
  imagen: 'Imagen',
  video: 'Video',
  audio: 'Audio',
  documento: 'Documento',
  icono: 'Icono',
  svg: 'Gráfico vectorial',
}

/** El nombre de un tipo de medio; un código desconocido se muestra tal cual. */
export function etiquetaDeTipoDeMedio(codigo: string): string {
  return NOMBRES_DE_TIPO[codigo] ?? codigo
}

/**
 * Por qué un archivo no se puede subir, o cadena vacía si se puede. El servidor vuelve a comprobarlo.
 *
 * @param archivo El archivo elegido; solo importan su nombre y su tamaño.
 * @param extensiones Las extensiones que acepta la pantalla; por omisión, todas las del servidor.
 */
export function mensajeDeArchivo(archivo: { name: string; size: number }, extensiones: readonly string[] = EXTENSIONES_PERMITIDAS): string {
  const punto = archivo.name.lastIndexOf('.')
  const extension = punto > 0 ? archivo.name.slice(punto + 1).toLowerCase() : ''
  if (extension === '' || !extensiones.includes(extension)) {
    return `Ese tipo de archivo no se acepta. Use: ${extensiones.join(', ')}.`
  }
  if (archivo.size === 0) return 'El archivo está vacío.'
  if (archivo.size > MAXIMO_BYTES) return `El archivo pesa más de ${MAXIMO_BYTES / MEGABYTE} MB.`
  return ''
}

const formatoDeNumero = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 1 })

/** Un tamaño en la unidad que se lee mejor (B, KB o MB). */
export function bytesLegibles(bytes: number): string {
  if (bytes < KILOBYTE) return `${bytes} B`
  if (bytes < MEGABYTE) return `${formatoDeNumero.format(bytes / KILOBYTE)} KB`
  return `${formatoDeNumero.format(bytes / MEGABYTE)} MB`
}

/** De la ficha que entrega la API al formulario: sin nulos, que un campo de texto no entiende. */
export function formularioDeFicha(medio: MedioAdmin): FormularioDeFicha {
  return {
    nombre: medio.nombre,
    alt_defecto: medio.alt_defecto ?? '',
    es_decorativo: medio.es_decorativo,
    credito: medio.credito ?? '',
    licencia: medio.licencia ?? '',
    es_publico: medio.es_publico,
  }
}

function textoONulo(valor: string): string | null {
  const recortado = valor.trim()
  return recortado === '' ? null : recortado
}

/** Del formulario al cuerpo de la edición: lo que se dejó vacío viaja como `null`. */
export function cuerpoDeFicha(formulario: FormularioDeFicha): CuerpoDeFicha {
  return {
    nombre: textoONulo(formulario.nombre),
    alt_defecto: formulario.es_decorativo ? null : textoONulo(formulario.alt_defecto),
    es_decorativo: formulario.es_decorativo,
    credito: textoONulo(formulario.credito),
    licencia: textoONulo(formulario.licencia),
    es_publico: formulario.es_publico,
  }
}

/** El `FormData` de una subida: el archivo y solo los campos de la ficha que se llenaron. */
export function datosDeSubida(archivo: File, formulario: FormularioDeFicha): FormData {
  const datos = new FormData()
  datos.append('archivo', archivo)
  for (const campo of ['nombre', 'alt_defecto', 'credito', 'licencia'] as const) {
    const valor = campo === 'alt_defecto' && formulario.es_decorativo ? null : textoONulo(formulario[campo])
    if (valor !== null) datos.append(campo, valor)
  }
  datos.append('es_decorativo', formulario.es_decorativo ? '1' : '0')
  datos.append('es_publico', formulario.es_publico ? '1' : '0')
  return datos
}

export const MENSAJE_SIN_ALT = 'Describa la imagen o márquela como decorativa.'

/**
 * El error cuando una imagen quedaría sin texto alternativo y sin marcarse decorativa (WCAG 1.1.1); es la misma regla que aplica el servidor.
 *
 * @param tipoCodigo El tipo del medio: solo las imágenes lo necesitan, los documentos no.
 * @param alt Lo que hay escrito en el texto alternativo.
 * @param decorativo Si la imagen se marcó como decorativa.
 * @returns El mensaje para mostrar bajo el campo, o `''` si cumple.
 */
export function errorPorAlt(tipoCodigo: string, alt: string, decorativo: boolean): string {
  if (tipoCodigo !== 'imagen' || decorativo || alt.trim() !== '') return ''
  return MENSAJE_SIN_ALT
}

/** Las variantes de una imagen en una frase: sus anchos, o por qué no hay ninguna. */
export function resumenDeVariantes(variantes: readonly Pick<VarianteDeMedio, 'sufijo'>[]): string {
  if (variantes.length === 0) return 'ninguna (la imagen es pequeña o no se pudo procesar)'
  return variantes.map((variante) => variante.sufijo.replace('w', ' px')).join(', ')
}

/** Una imagen anterior a la regla: ni tiene texto alternativo ni se declaró decorativa. La lista y la ficha la marcan. */
export function sinTextoAlternativo(medio: Pick<MedioAdmin, 'tipo' | 'alt_defecto' | 'es_decorativo'>): boolean {
  return errorPorAlt(medio.tipo.codigo, medio.alt_defecto ?? '', medio.es_decorativo) !== ''
}

/** La dirección para mostrar el medio en el panel: solo una imagen pública, que es lo que el sitio sirve sin sesión. */
export function urlDeVistaPrevia(medio: Pick<MedioAdmin, 'uuid' | 'tipo' | 'es_publico'>): string | null {
  return medio.es_publico && TIPOS_CON_VISTA_PREVIA.has(medio.tipo.codigo) ? `/api/v1/cms/medios/${medio.uuid}/archivo` : null
}

/** Dónde se usa un medio, en una frase. */
export function resumenDeUsos(usos: readonly UsoDeMedio[]): string {
  const lugares = usos.reduce((suma, uso) => suma + uso.cantidad, 0)
  if (lugares === 0) return 'No se usa en ningún lugar.'
  return `Se usa en ${lugares} ${lugares === 1 ? 'lugar' : 'lugares'}.`
}
