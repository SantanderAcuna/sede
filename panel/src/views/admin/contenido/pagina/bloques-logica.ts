/**
 * Lógica pura del editor de bloques de una versión (F7.5c2, tipos sin medios).
 *
 * El servidor valida y decide. Aquí se pasa entre lo que entrega la API y lo que edita cada formulario, se comprueba lo
 * que se puede comprobar antes de enviar y se arma el cuerpo de cada tipo. La forma de entrada coincide con la de lectura
 * del panel (el acordeón recibe y entrega `contenido_html`, el aviso `tipo_aviso`…).
 */
import type { BloqueDetalle } from '@/api/cms'
import { fechaLocalAIso, erroresDeValidacion, etiquetaDeTipoDeBloque } from '../pagina-editor-logica'

export type { BloqueDetalle } from '@/api/cms'

/** Los campos que comparten todos los bloques. */
export interface CamposComunes {
  visible: boolean
  clase_css: string
  ancla: string
}

export type ContenidoDeFormulario = Record<string, unknown>

export interface ItemDeAcordeon {
  titulo: string
  contenido_html: string
  abierto_por_defecto: boolean
}

export interface ItemDeGaleria {
  medio_uuid: string
  alt: string
  pie: string
}

/** El contenido de un bloque de imagen o de portada tal como lo edita su formulario. */
export interface ContenidoDeImagen {
  medio_uuid: string
  es_decorativo: boolean
  alt: string
  pie: string
  enlace_url: string
}

export interface ContenidoDeGaleria {
  titulo: string
  columnas: string
  items: ItemDeGaleria[]
}

export interface ContenidoDeVideo {
  medio_uuid: string
  url_externa: string
  proveedor: string
  tiene_subtitulos: boolean
  subtitulos_url: string
  tiene_audiodescripcion: boolean
  audiodescripcion_url: string
  guion_texto: string
  lengua_senas_url: string
  autoplay: boolean
  duracion_seg: string
}

export interface ContenidoDeDocumento {
  documento_uuid: string
  etiqueta: string
  formato: string
  peso_bytes: string
  es_accesible: boolean
}

/** Los proveedores de video que acepta el servidor, con su nombre para la persona. */
export const PROVEEDORES_DE_VIDEO: ReadonlyArray<{ valor: string; etiqueta: string }> = [
  { valor: '', etiqueta: 'Sin indicar' },
  { valor: 'youtube', etiqueta: 'YouTube' },
  { valor: 'vimeo', etiqueta: 'Vimeo' },
  { valor: 'propio', etiqueta: 'Propio' },
  { valor: 'otro', etiqueta: 'Otro' },
]

const COLUMNAS_MINIMAS = 1
const COLUMNAS_MAXIMAS = 6
const MAXIMO_DE_IMAGENES = 60
const PATRON_DE_URL = /^https?:\/\/\S+$/i

/** Los tipos que se editan; el formulario llega con la gestión de formularios (F7.6). */
const TIPOS_EDITABLES: ReadonlySet<string> = new Set([
  'texto_rico', 'aviso', 'enlace', 'acordeon', 'lista', 'separador', 'imagen', 'hero', 'galeria', 'video', 'documento',
])

/** Los tipos que se ofrecen al agregar un bloque, en el orden en que se muestran. */
export const TIPOS_PARA_AGREGAR: readonly string[] = [
  'texto_rico', 'imagen', 'hero', 'galeria', 'video', 'documento', 'aviso', 'enlace', 'acordeon', 'lista', 'separador',
]

/** Las regiones en el orden en que se leen de arriba abajo. */
export const ORDEN_DE_REGIONES = ['hero', 'superior', 'principal', 'lateral', 'inferior', 'pie'] as const

export const ORDENES_DE_LISTA: ReadonlyArray<{ valor: string; etiqueta: string }> = [
  { valor: 'publicada_en_desc', etiqueta: 'Más recientes primero' },
  { valor: 'publicada_en_asc', etiqueta: 'Más antiguos primero' },
  { valor: 'orden', etiqueta: 'Por orden definido' },
  { valor: 'titulo', etiqueta: 'Por título' },
]

const LARGO_MAXIMO_DE_ANCLA = 80
const LIMITE_MINIMO = 1
const LIMITE_MAXIMO = 50
const MAXIMO_DE_PREGUNTAS = 100
const PATRON_DE_CLASE = /^[A-Za-z0-9 _-]+$/
const PATRON_DE_ANCLA = /^[a-z0-9-]+$/
const RESUMEN_MAXIMO = 80

export function esEditable(tipo: string): boolean {
  return TIPOS_EDITABLES.has(tipo)
}

/** El contenido con el que nace un bloque nuevo de cada tipo; cada llamada devuelve objetos nuevos. */
export function contenidoInicial(tipo: string): ContenidoDeFormulario {
  switch (tipo) {
    case 'texto_rico':
      return { html: '' }
    case 'aviso':
      return { tipo_aviso: '', mensaje: '', vigente_desde: '', vigente_hasta: '', url_destino: '' }
    case 'enlace':
      return { tipo_enlace: '', etiqueta: '', url: '', pagina_destino_uuid: '', target: '_self', descripcion: '' }
    case 'acordeon':
      return { titulo: '', permite_multiples_abiertos: true, items: [{ titulo: '', contenido_html: '', abierto_por_defecto: false }] }
    case 'lista':
      return { titulo: '', tipo_pagina: '', categoria_noticia: '', limite: '5', orden: 'publicada_en_desc', pagina_ver_mas_uuid: '' }
    case 'imagen':
    case 'hero':
      return { medio_uuid: '', es_decorativo: false, alt: '', pie: '', enlace_url: '' }
    case 'galeria':
      return { titulo: '', columnas: '3', items: [{ medio_uuid: '', alt: '', pie: '' }] }
    case 'video':
      return {
        medio_uuid: '', url_externa: '', proveedor: '', tiene_subtitulos: false, subtitulos_url: '', tiene_audiodescripcion: false,
        audiodescripcion_url: '', guion_texto: '', lengua_senas_url: '', autoplay: false, duracion_seg: '',
      }
    case 'documento':
      return { documento_uuid: '', etiqueta: '', formato: '', peso_bytes: '', es_accesible: false }
    default:
      return {}
  }
}

function texto(valor: unknown): string {
  return typeof valor === 'string' ? valor : ''
}

/** De ISO (con zona) al valor de un campo `datetime-local`; vacío si no hay fecha. */
function isoAFechaLocal(valor: unknown): string {
  if (typeof valor !== 'string' || valor === '') return ''
  const fecha = new Date(valor)
  if (Number.isNaN(fecha.getTime())) return ''
  const dos = (n: number): string => String(n).padStart(2, '0')
  return `${fecha.getFullYear()}-${dos(fecha.getMonth() + 1)}-${dos(fecha.getDate())}T${dos(fecha.getHours())}:${dos(fecha.getMinutes())}`
}

/** Del contenido que entrega la API al formulario: sin nulos, que un campo de texto no entiende. */
export function contenidoDeFormulario(tipo: string, contenido: Record<string, unknown>): ContenidoDeFormulario {
  switch (tipo) {
    case 'texto_rico':
      return { html: texto(contenido.html) }
    case 'aviso':
      return {
        tipo_aviso: texto(contenido.tipo_aviso),
        mensaje: texto(contenido.mensaje),
        vigente_desde: isoAFechaLocal(contenido.vigente_desde),
        vigente_hasta: isoAFechaLocal(contenido.vigente_hasta),
        url_destino: texto(contenido.url_destino),
      }
    case 'enlace':
      return {
        tipo_enlace: texto(contenido.tipo_enlace),
        etiqueta: texto(contenido.etiqueta),
        url: texto(contenido.url),
        pagina_destino_uuid: texto(contenido.pagina_destino_uuid),
        target: texto(contenido.target) || '_self',
        descripcion: texto(contenido.descripcion),
      }
    case 'acordeon':
      return {
        titulo: texto(contenido.titulo),
        permite_multiples_abiertos: contenido.permite_multiples_abiertos !== false,
        items: (Array.isArray(contenido.items) ? contenido.items : []).map((item: unknown): ItemDeAcordeon => {
          const dato = (item ?? {}) as Record<string, unknown>
          return { titulo: texto(dato.titulo), contenido_html: texto(dato.contenido_html), abierto_por_defecto: dato.abierto_por_defecto === true }
        }),
      }
    case 'lista':
      return {
        titulo: texto(contenido.titulo),
        tipo_pagina: texto(contenido.tipo_pagina),
        categoria_noticia: texto(contenido.categoria_noticia),
        limite: String(contenido.limite ?? '5'),
        orden: texto(contenido.orden) || 'publicada_en_desc',
        pagina_ver_mas_uuid: texto(contenido.pagina_ver_mas_uuid),
      }
    case 'imagen':
    case 'hero':
      return {
        medio_uuid: texto(contenido.medio_uuid),
        es_decorativo: contenido.es_decorativo === true,
        alt: texto(contenido.alt),
        pie: texto(contenido.pie),
        enlace_url: texto(contenido.enlace_url),
      }
    case 'galeria':
      return {
        titulo: texto(contenido.titulo),
        columnas: String(contenido.columnas ?? '3'),
        items: (Array.isArray(contenido.items) ? contenido.items : []).map((item: unknown): ItemDeGaleria => {
          const dato = (item ?? {}) as Record<string, unknown>
          return { medio_uuid: texto(dato.medio_uuid), alt: texto(dato.alt), pie: texto(dato.pie) }
        }),
      }
    case 'video':
      return {
        medio_uuid: texto(contenido.medio_uuid),
        url_externa: texto(contenido.url_externa),
        proveedor: texto(contenido.proveedor),
        tiene_subtitulos: contenido.tiene_subtitulos === true,
        subtitulos_url: texto(contenido.subtitulos_url),
        tiene_audiodescripcion: contenido.tiene_audiodescripcion === true,
        audiodescripcion_url: texto(contenido.audiodescripcion_url),
        guion_texto: texto(contenido.guion_texto),
        lengua_senas_url: texto(contenido.lengua_senas_url),
        autoplay: contenido.autoplay === true,
        duracion_seg: contenido.duracion_seg == null ? '' : String(contenido.duracion_seg),
      }
    case 'documento':
      return {
        documento_uuid: texto(contenido.documento_uuid),
        etiqueta: texto(contenido.etiqueta),
        formato: texto(contenido.formato),
        peso_bytes: contenido.peso_bytes == null ? '' : String(contenido.peso_bytes),
        es_accesible: contenido.es_accesible === true,
      }
    default:
      return {}
  }
}

function textoONulo(valor: unknown): string | null {
  const recortado = texto(valor).trim()
  return recortado === '' ? null : recortado
}

function fechaONula(valor: unknown): string | null {
  return fechaLocalAIso(texto(valor))
}

function contenidoDeEnvio(tipo: string, f: ContenidoDeFormulario): Record<string, unknown> | undefined {
  switch (tipo) {
    case 'texto_rico':
      return { html: texto(f.html) }
    case 'aviso':
      return {
        tipo_aviso: texto(f.tipo_aviso),
        mensaje: texto(f.mensaje).trim(),
        vigente_desde: fechaONula(f.vigente_desde),
        vigente_hasta: fechaONula(f.vigente_hasta),
        url_destino: textoONulo(f.url_destino),
      }
    case 'enlace':
      return {
        tipo_enlace: texto(f.tipo_enlace),
        etiqueta: texto(f.etiqueta).trim(),
        url: textoONulo(f.url),
        pagina_destino_uuid: textoONulo(f.pagina_destino_uuid),
        target: texto(f.target) || '_self',
        descripcion: textoONulo(f.descripcion),
      }
    case 'acordeon':
      return {
        titulo: textoONulo(f.titulo),
        permite_multiples_abiertos: f.permite_multiples_abiertos !== false,
        items: ((f.items as ItemDeAcordeon[] | undefined) ?? []).map((item) => ({
          titulo: item.titulo.trim(),
          contenido_html: item.contenido_html,
          abierto_por_defecto: item.abierto_por_defecto,
        })),
      }
    case 'lista':
      return {
        titulo: textoONulo(f.titulo),
        tipo_pagina: textoONulo(f.tipo_pagina),
        categoria_noticia: textoONulo(f.categoria_noticia),
        limite: Number.parseInt(texto(f.limite), 10),
        orden: texto(f.orden),
        pagina_ver_mas_uuid: textoONulo(f.pagina_ver_mas_uuid),
      }
    case 'imagen':
    case 'hero': {
      const decorativo = f.es_decorativo === true
      return {
        medio_uuid: texto(f.medio_uuid),
        es_decorativo: decorativo,
        alt: decorativo ? null : textoONulo(f.alt),
        pie: textoONulo(f.pie),
        enlace_url: textoONulo(f.enlace_url),
      }
    }
    case 'galeria':
      return {
        titulo: textoONulo(f.titulo),
        columnas: Number.parseInt(texto(f.columnas), 10),
        items: ((f.items as ItemDeGaleria[] | undefined) ?? []).map((item) => ({
          medio_uuid: item.medio_uuid,
          alt: item.alt.trim(),
          pie: textoONulo(item.pie),
        })),
      }
    case 'video':
      return {
        medio_uuid: textoONulo(f.medio_uuid),
        url_externa: textoONulo(f.url_externa),
        proveedor: textoONulo(f.proveedor),
        tiene_subtitulos: f.tiene_subtitulos === true,
        subtitulos_url: textoONulo(f.subtitulos_url),
        tiene_audiodescripcion: f.tiene_audiodescripcion === true,
        audiodescripcion_url: textoONulo(f.audiodescripcion_url),
        guion_texto: textoONulo(f.guion_texto),
        lengua_senas_url: textoONulo(f.lengua_senas_url),
        autoplay: f.autoplay === true,
        duracion_seg: textoONulo(f.duracion_seg) === null ? null : Number.parseInt(texto(f.duracion_seg), 10),
      }
    case 'documento':
      return {
        documento_uuid: texto(f.documento_uuid),
        etiqueta: texto(f.etiqueta).trim(),
        formato: textoONulo(f.formato),
        peso_bytes: textoONulo(f.peso_bytes) === null ? null : Number.parseInt(texto(f.peso_bytes), 10),
        es_accesible: f.es_accesible === true,
      }
    default:
      return undefined
  }
}

export interface CuerpoDeBloque {
  tipo?: string
  /** Al editar solo viaja si la región cambió. */
  region?: string
  orden?: number
  visible: boolean
  clase_css: string | null
  ancla: string | null
  contenido?: Record<string, unknown>
}

/**
 * El cuerpo que se envía al crear o editar un bloque.
 *
 * Al crear lleva el `tipo` y, si se indica, el `orden`; lo que se dejó vacío viaja como `null`. Un tipo sin contenido (el
 * separador) no lleva `contenido`.
 *
 * @param orden Posición en la región, o `null` para dejar que el servidor lo ponga al final.
 */
export function cuerpoDeBloque(
  tipo: string,
  region: string,
  contenido: ContenidoDeFormulario,
  comunes: CamposComunes,
  orden: number | null,
  alCrear = true,
): CuerpoDeBloque {
  const cuerpo: CuerpoDeBloque = {
    region,
    visible: comunes.visible,
    clase_css: textoONulo(comunes.clase_css),
    ancla: textoONulo(comunes.ancla),
  }
  if (alCrear) cuerpo.tipo = tipo
  if (orden !== null) cuerpo.orden = orden
  const datos = contenidoDeEnvio(tipo, contenido)
  if (datos !== undefined) cuerpo.contenido = datos
  return cuerpo
}

function sinEtiquetas(html: string): string {
  return html.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim()
}

/** Las reglas del servidor para cada tipo, comprobadas antes de enviar. El servidor las vuelve a comprobar. */
export function validarContenido(tipo: string, f: ContenidoDeFormulario): Record<string, string> {
  const errores: Record<string, string> = {}
  switch (tipo) {
    case 'texto_rico':
      if (sinEtiquetas(texto(f.html)) === '') errores.html = 'Escriba el texto.'
      break
    case 'aviso': {
      if (texto(f.tipo_aviso) === '') errores.tipo_aviso = 'Elija el tipo de aviso.'
      if (texto(f.mensaje).trim() === '') errores.mensaje = 'Escriba el mensaje.'
      const desde = fechaONula(f.vigente_desde)
      const hasta = fechaONula(f.vigente_hasta)
      if (desde !== null && hasta !== null && hasta < desde) errores.vigente_hasta = 'La fecha final no puede ser anterior a la inicial.'
      break
    }
    case 'enlace':
      if (texto(f.tipo_enlace) === '') errores.tipo_enlace = 'Elija el tipo de enlace.'
      if (texto(f.etiqueta).trim() === '') errores.etiqueta = 'Escriba el texto del enlace.'
      if (texto(f.url).trim() === '' && texto(f.pagina_destino_uuid) === '') errores.destino = 'Indique una dirección o elija una página de destino.'
      break
    case 'acordeon': {
      const items = (f.items as ItemDeAcordeon[] | undefined) ?? []
      if (items.length === 0) errores.items = 'Agregue al menos una pregunta.'
      if (items.length > MAXIMO_DE_PREGUNTAS) errores.items = `No puede pasar de ${MAXIMO_DE_PREGUNTAS} preguntas.`
      items.forEach((item, indice) => {
        if (item.titulo.trim() === '') errores[`items.${indice}.titulo`] = 'Escriba la pregunta.'
        if (sinEtiquetas(item.contenido_html) === '') errores[`items.${indice}.contenido_html`] = 'Escriba la respuesta.'
      })
      break
    }
    case 'lista': {
      const limite = Number.parseInt(texto(f.limite), 10)
      if (!/^\d+$/.test(texto(f.limite)) || limite < LIMITE_MINIMO || limite > LIMITE_MAXIMO) {
        errores.limite = `El límite debe ser un número entre ${LIMITE_MINIMO} y ${LIMITE_MAXIMO}.`
      }
      break
    }
    case 'imagen':
    case 'hero':
      if (texto(f.medio_uuid) === '') errores.medio_uuid = 'Elija la imagen de la mediateca.'
      if (f.es_decorativo !== true && texto(f.alt).trim() === '') errores.alt = 'Describa la imagen o márquela como decorativa.'
      break
    case 'galeria': {
      const items = (f.items as ItemDeGaleria[] | undefined) ?? []
      const columnas = Number.parseInt(texto(f.columnas), 10)
      if (!/^\d+$/.test(texto(f.columnas)) || columnas < COLUMNAS_MINIMAS || columnas > COLUMNAS_MAXIMAS) {
        errores.columnas = `Las columnas deben ser un número entre ${COLUMNAS_MINIMAS} y ${COLUMNAS_MAXIMAS}.`
      }
      if (items.length === 0) errores.items = 'Agregue al menos una imagen.'
      if (items.length > MAXIMO_DE_IMAGENES) errores.items = `No puede pasar de ${MAXIMO_DE_IMAGENES} imágenes.`
      items.forEach((item, indice) => {
        if (item.medio_uuid === '') errores[`items.${indice}.medio_uuid`] = 'Elija la imagen.'
        if (item.alt.trim() === '') errores[`items.${indice}.alt`] = 'Describa la imagen.'
      })
      break
    }
    case 'video': {
      const externa = texto(f.url_externa).trim()
      if (texto(f.medio_uuid) === '' && externa === '') errores.origen = 'Elija un archivo de video de la mediateca o indique la dirección externa.'
      if (externa !== '' && !PATRON_DE_URL.test(externa)) errores.url_externa = 'Escriba una dirección completa que empiece por https://.'
      if (f.tiene_subtitulos === true && texto(f.subtitulos_url).trim() === '') errores.subtitulos_url = 'Indique la dirección de los subtítulos.'
      if (f.tiene_audiodescripcion === true && texto(f.audiodescripcion_url).trim() === '') errores.audiodescripcion_url = 'Indique la dirección de la audiodescripción.'
      const duracion = texto(f.duracion_seg).trim()
      if (duracion !== '' && (!/^\d+$/.test(duracion) || Number.parseInt(duracion, 10) < 1)) errores.duracion_seg = 'La duración debe ser un número de segundos mayor que cero.'
      break
    }
    case 'documento':
      if (texto(f.documento_uuid) === '') errores.documento_uuid = 'Elija el documento.'
      if (texto(f.etiqueta).trim() === '') errores.etiqueta = 'Escriba el texto del enlace al documento.'
      break
    default:
      break
  }
  return errores
}

/** Valida la clase CSS y el ancla, que tienen todos los bloques. */
export function validarComunes(comunes: Pick<CamposComunes, 'clase_css' | 'ancla'>): Record<string, string> {
  const errores: Record<string, string> = {}
  const clase = comunes.clase_css.trim()
  const ancla = comunes.ancla.trim()
  if (clase !== '' && !PATRON_DE_CLASE.test(clase)) errores.clase_css = 'Use solo letras sin tildes, números, espacios, guiones y guiones bajos.'
  if (ancla !== '' && (!PATRON_DE_ANCLA.test(ancla) || ancla.length > LARGO_MAXIMO_DE_ANCLA)) {
    errores.ancla = `Use solo minúsculas sin tildes, números y guiones, hasta ${LARGO_MAXIMO_DE_ANCLA} caracteres.`
  }
  return errores
}

/** Los errores de validación del servidor por campo, sin el prefijo `contenido.` que lleva el contenido del bloque. */
export function erroresDeBloque(error: unknown): Record<string, string> {
  const resultado: Record<string, string> = {}
  for (const [campo, mensaje] of Object.entries(erroresDeValidacion(error))) {
    resultado[campo.replace(/^contenido\./, '')] = mensaje
  }
  return resultado
}

/**
 * El orden nuevo de una región tras subir o bajar un bloque, o `null` si no hay nada que mover (un extremo, o un bloque
 * que no está). No modifica la lista recibida.
 */
export function moverEnRegion(uuids: readonly string[], uuid: string, direccion: 'subir' | 'bajar'): string[] | null {
  const indice = uuids.indexOf(uuid)
  const destino = direccion === 'subir' ? indice - 1 : indice + 1
  if (indice === -1 || destino < 0 || destino >= uuids.length) return null
  const nueva = [...uuids]
  const movido = nueva[indice] as string
  nueva[indice] = nueva[destino] as string
  nueva[destino] = movido
  return nueva
}

export interface GrupoDeRegion {
  region: string
  bloques: BloqueDetalle[]
}

/** Los bloques agrupados por región en el orden de lectura, cada una por su `orden`; las regiones sin bloques no salen. */
export function agruparPorRegion(bloques: readonly BloqueDetalle[]): GrupoDeRegion[] {
  return ORDEN_DE_REGIONES.map((region) => ({
    region,
    bloques: bloques.filter((bloque) => bloque.region === region).sort((a, b) => a.orden - b.orden),
  })).filter((grupo) => grupo.bloques.length > 0)
}

/** Una línea para reconocer el bloque en la lista. */
export function resumenDeBloque(bloque: BloqueDetalle): string {
  const c = bloque.contenido
  switch (bloque.tipo) {
    case 'texto_rico': {
      const plano = sinEtiquetas(texto(c.html))
      if (plano === '') return 'Sin contenido'
      return plano.length > RESUMEN_MAXIMO ? `${plano.slice(0, RESUMEN_MAXIMO)}…` : plano
    }
    case 'aviso':
      return texto(c.mensaje) || 'Sin mensaje'
    case 'enlace':
      return texto(c.etiqueta) || 'Sin texto'
    case 'acordeon': {
      const titulo = texto(c.titulo)
      if (titulo !== '') return titulo
      const preguntas = Array.isArray(c.items) ? c.items.length : 0
      return `${preguntas} ${preguntas === 1 ? 'pregunta' : 'preguntas'}`
    }
    case 'lista':
      return texto(c.titulo) || 'Lista de contenidos'
    case 'separador':
      return 'Línea separadora'
    case 'imagen':
    case 'hero': {
      if (c.es_decorativo === true) return bloque.tipo === 'hero' ? 'Portada decorativa' : 'Imagen decorativa'
      return texto(c.alt) || (bloque.tipo === 'hero' ? 'Portada sin texto alternativo' : 'Imagen sin texto alternativo')
    }
    case 'galeria': {
      const titulo = texto(c.titulo)
      if (titulo !== '') return titulo
      const imagenes = Array.isArray(c.items) ? c.items.length : 0
      return `${imagenes} ${imagenes === 1 ? 'imagen' : 'imágenes'}`
    }
    case 'video':
      return texto(c.url_externa) || 'Video de la mediateca'
    case 'documento':
      return texto(c.etiqueta) || 'Documento sin texto'
    default:
      return etiquetaDeTipoDeBloque(bloque.tipo)
  }
}

/**
 * Lo que un bloque de documento toma del documento elegido: su título como texto del enlace, su formato y su peso.
 *
 * El formato sale de la extensión del archivo; un documento sin archivo (solo enlace externo) no tiene peso.
 */
export function datosDeDocumento(documento: { titulo: string; archivo: { nombre: string; tamano_bytes: number } | null }): { etiqueta: string; formato: string; peso_bytes: string } {
  const nombre = documento.archivo?.nombre ?? ''
  const punto = nombre.lastIndexOf('.')
  return {
    etiqueta: documento.titulo,
    formato: punto > 0 ? nombre.slice(punto + 1).toLowerCase() : '',
    peso_bytes: documento.archivo === null ? '' : String(documento.archivo.tamano_bytes),
  }
}
