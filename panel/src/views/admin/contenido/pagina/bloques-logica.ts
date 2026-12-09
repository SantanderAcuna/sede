/**
 * Lógica pura del editor de bloques de una versión (F7.5c2, tipos sin medios).
 *
 * El servidor valida y decide. Aquí se pasa entre lo que entrega la API y lo que edita cada formulario, se comprueba lo
 * que se puede comprobar antes de enviar y se arma el cuerpo de cada tipo. La forma de entrada coincide con la de lectura
 * del panel (el acordeón recibe y entrega `contenido_html`, el aviso `tipo_aviso`…).
 */
import { z } from 'zod'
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

export interface ColumnaDeTabla {
  /** Identificador estable dentro del formulario; las celdas se guardan bajo él y no por posición. */
  id: string
  titulo: string
}

export interface ContenidoDeTabla {
  leyenda: string
  columnas: ColumnaDeTabla[]
  filas: Array<Record<string, string>>
  encabezado_de_fila: boolean
  ordenable: boolean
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
export const COLUMNAS_DE_TABLA_MINIMAS = 2
export const COLUMNAS_DE_TABLA_MAXIMAS = 8
export const FILAS_DE_TABLA_MAXIMAS = 100
const LARGO_MAXIMO_DE_LEYENDA = 250
const LARGO_MAXIMO_DE_TITULO_DE_COLUMNA = 150
const LARGO_MAXIMO_DE_CELDA = 1000
const PATRON_DE_URL = /^https?:\/\/\S+$/i

/** Los tipos que se editan; el formulario llega con la gestión de formularios (F7.6). */
const TIPOS_EDITABLES: ReadonlySet<string> = new Set(['texto_rico', 'aviso', 'enlace', 'acordeon', 'lista', 'separador', 'imagen', 'hero', 'galeria', 'video', 'documento', 'tabla', 'contactos_entidad', 'criterios_accesibilidad'])

/** Los tipos donde el sitio reemplaza las variables de la entidad. */
export const TIPOS_CON_VARIABLES: ReadonlySet<string> = new Set(['texto_rico', 'aviso', 'tabla'])

/** Los tipos que se ofrecen al agregar un bloque, en el orden en que se muestran. */
export const TIPOS_PARA_AGREGAR: readonly string[] = ['texto_rico', 'imagen', 'hero', 'galeria', 'video', 'documento', 'aviso', 'enlace', 'acordeon', 'lista', 'tabla', 'contactos_entidad', 'criterios_accesibilidad', 'separador']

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
        medio_uuid: '',
        url_externa: '',
        proveedor: '',
        tiene_subtitulos: false,
        subtitulos_url: '',
        tiene_audiodescripcion: false,
        audiodescripcion_url: '',
        guion_texto: '',
        lengua_senas_url: '',
        autoplay: false,
        duracion_seg: '',
      }
    case 'documento':
      return { documento_uuid: '', etiqueta: '', formato: '', peso_bytes: '', es_accesible: false }
    case 'tabla':
      return {
        leyenda: '',
        columnas: [
          { id: 'c0', titulo: '' },
          { id: 'c1', titulo: '' },
        ],
        filas: [{ c0: '', c1: '' }],
        encabezado_de_fila: true,
        ordenable: false,
      }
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
    case 'tabla': {
      const titulos = Array.isArray(contenido.columnas) ? contenido.columnas : []
      return {
        leyenda: texto(contenido.leyenda),
        columnas: titulos.map((titulo: unknown, i: number): ColumnaDeTabla => ({ id: `c${i}`, titulo: texto(titulo) })),
        filas: (Array.isArray(contenido.filas) ? contenido.filas : []).map((fila: unknown) => Object.fromEntries(titulos.map((_, i) => [`c${i}`, texto(Array.isArray(fila) ? fila[i] : '')]))),
        encabezado_de_fila: contenido.encabezado_de_fila !== false,
        ordenable: contenido.ordenable === true,
      }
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
        // El servidor no admite un video que se reproduzca solo (WCAG 1.4.2, 2.2.2): nunca se envía verdadero.
        autoplay: false,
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
    case 'tabla': {
      const tabla = f as unknown as ContenidoDeTabla // el esquema de Zod ya comprobó esta forma
      return {
        leyenda: tabla.leyenda,
        columnas: tabla.columnas.map((columna) => columna.titulo),
        filas: tabla.filas.map((fila) => tabla.columnas.map((columna) => texto(fila[columna.id]))),
        encabezado_de_fila: tabla.encabezado_de_fila,
        ordenable: tabla.ordenable,
      }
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
export function cuerpoDeBloque(tipo: string, region: string, contenido: ContenidoDeFormulario, comunes: CamposComunes, orden: number | null, alCrear = true): CuerpoDeBloque {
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
  return html
    .replace(/<[^>]*>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

const cadena = z.string()
const obligatoria = (mensaje: string) => z.string().trim().min(1, mensaje)
const conTexto = (mensaje: string) => z.string().refine((html) => sinEtiquetas(html) !== '', mensaje)
const enteroEntre = (minimo: number, maximo: number, mensaje: string) =>
  z.string().refine((valor) => /^\d+$/.test(valor) && Number.parseInt(valor, 10) >= minimo && Number.parseInt(valor, 10) <= maximo, mensaje)

const itemDeAcordeon = z.object({
  titulo: obligatoria('Escriba la pregunta.'),
  contenido_html: conTexto('Escriba la respuesta.'),
  abierto_por_defecto: z.boolean(),
})

const itemDeGaleria = z.object({ medio_uuid: z.string().min(1, 'Elija la imagen.'), alt: obligatoria('Describa la imagen.'), pie: cadena })

const esquemaDeTabla = z
  .looseObject({
    leyenda: obligatoria('Escriba la leyenda de la tabla.').max(LARGO_MAXIMO_DE_LEYENDA, `La leyenda no puede pasar de ${LARGO_MAXIMO_DE_LEYENDA} caracteres.`),
    columnas: z
      .array(
        z.object({
          id: cadena,
          titulo: obligatoria('Escriba el título de la columna.').max(LARGO_MAXIMO_DE_TITULO_DE_COLUMNA, `El título no puede pasar de ${LARGO_MAXIMO_DE_TITULO_DE_COLUMNA} caracteres.`),
        }),
      )
      .min(COLUMNAS_DE_TABLA_MINIMAS, `La tabla necesita al menos ${COLUMNAS_DE_TABLA_MINIMAS} columnas.`)
      .max(COLUMNAS_DE_TABLA_MAXIMAS, `No puede pasar de ${COLUMNAS_DE_TABLA_MAXIMAS} columnas.`),
    filas: z
      .array(z.record(z.string(), z.string().max(LARGO_MAXIMO_DE_CELDA, `La celda no puede pasar de ${LARGO_MAXIMO_DE_CELDA} caracteres.`)))
      .min(1, 'Agregue al menos una fila.')
      .max(FILAS_DE_TABLA_MAXIMAS, `No puede pasar de ${FILAS_DE_TABLA_MAXIMAS} filas.`),
    encabezado_de_fila: z.boolean(),
  })
  .superRefine((tabla, contexto) => {
    const primera = tabla.columnas[0]
    if (!tabla.encabezado_de_fila || primera === undefined) return
    tabla.filas.forEach((fila, i) => {
      if ((fila[primera.id] ?? '').trim() === '') {
        contexto.addIssue({ code: 'custom', path: ['filas', i, primera.id], message: 'Esta celda encabeza la fila y no puede quedar vacía.' })
      }
    })
  })

/**
 * Las reglas del servidor para el contenido de cada tipo, declaradas una vez como esquema de Zod; TanStack Form las aplica
 * por Standard Schema antes de enviar. El servidor las vuelve a comprobar. Los errores salen con la ruta del campo
 * (`items.0.alt`), la misma que usan los subformularios.
 */
export function esquemaDeContenido(tipo: string) {
  switch (tipo) {
    case 'texto_rico':
      return z.looseObject({ html: conTexto('Escriba el texto.') })
    case 'aviso':
      return z
        .looseObject({
          tipo_aviso: z.string().min(1, 'Elija el tipo de aviso.'),
          mensaje: obligatoria('Escriba el mensaje.'),
          vigente_desde: cadena,
          vigente_hasta: cadena,
        })
        .superRefine((aviso, contexto) => {
          const desde = fechaONula(aviso.vigente_desde)
          const hasta = fechaONula(aviso.vigente_hasta)
          if (desde !== null && hasta !== null && hasta < desde) {
            contexto.addIssue({ code: 'custom', path: ['vigente_hasta'], message: 'La fecha final no puede ser anterior a la inicial.' })
          }
        })
    case 'enlace':
      return z
        .looseObject({
          tipo_enlace: z.string().min(1, 'Elija el tipo de enlace.'),
          etiqueta: obligatoria('Escriba el texto del enlace.'),
          url: cadena,
          pagina_destino_uuid: cadena,
        })
        .superRefine((enlace, contexto) => {
          if (enlace.url.trim() === '' && enlace.pagina_destino_uuid === '') {
            contexto.addIssue({ code: 'custom', path: ['destino'], message: 'Indique una dirección o elija una página de destino.' })
          }
        })
    case 'acordeon':
      return z.looseObject({
        items: z.array(itemDeAcordeon).min(1, 'Agregue al menos una pregunta.').max(MAXIMO_DE_PREGUNTAS, `No puede pasar de ${MAXIMO_DE_PREGUNTAS} preguntas.`),
      })
    case 'lista':
      return z.looseObject({ limite: enteroEntre(LIMITE_MINIMO, LIMITE_MAXIMO, `El límite debe ser un número entre ${LIMITE_MINIMO} y ${LIMITE_MAXIMO}.`) })
    case 'imagen':
    case 'hero':
      return z.looseObject({ medio_uuid: z.string().min(1, 'Elija la imagen de la mediateca.'), es_decorativo: z.boolean(), alt: cadena }).superRefine((imagen, contexto) => {
        if (!imagen.es_decorativo && imagen.alt.trim() === '') {
          contexto.addIssue({ code: 'custom', path: ['alt'], message: 'Describa la imagen o márquela como decorativa.' })
        }
      })
    case 'galeria':
      return z.looseObject({
        columnas: enteroEntre(COLUMNAS_MINIMAS, COLUMNAS_MAXIMAS, `Las columnas deben ser un número entre ${COLUMNAS_MINIMAS} y ${COLUMNAS_MAXIMAS}.`),
        items: z.array(itemDeGaleria).min(1, 'Agregue al menos una imagen.').max(MAXIMO_DE_IMAGENES, `No puede pasar de ${MAXIMO_DE_IMAGENES} imágenes.`),
      })
    case 'video':
      return z
        .looseObject({
          medio_uuid: cadena,
          url_externa: cadena,
          tiene_subtitulos: z.boolean(),
          subtitulos_url: cadena,
          tiene_audiodescripcion: z.boolean(),
          audiodescripcion_url: cadena,
          guion_texto: cadena,
          duracion_seg: z
            .string()
            .refine((valor) => valor.trim() === '' || (/^\d+$/.test(valor.trim()) && Number.parseInt(valor, 10) >= 1), 'La duración debe ser un número de segundos mayor que cero.'),
        })
        .superRefine((video, contexto) => {
          const externa = video.url_externa.trim()
          const agregar = (campo: string, mensaje: string) => contexto.addIssue({ code: 'custom', path: [campo], message: mensaje })
          if (video.medio_uuid === '' && externa === '') agregar('origen', 'Elija un archivo de video de la mediateca o indique la dirección externa.')
          if (externa !== '' && !PATRON_DE_URL.test(externa)) agregar('url_externa', 'Escriba una dirección completa que empiece por https://.')
          if (video.tiene_subtitulos && video.subtitulos_url.trim() === '') agregar('subtitulos_url', 'Indique la dirección de los subtítulos.')
          if (video.tiene_audiodescripcion && video.audiodescripcion_url.trim() === '') agregar('audiodescripcion_url', 'Indique la dirección de la audiodescripción.')
          if (video.guion_texto.trim() === '') agregar('guion_texto', MENSAJE_SIN_GUION)
        })
    case 'tabla':
      return esquemaDeTabla
    case 'documento':
      return z.looseObject({ documento_uuid: z.string().min(1, 'Elija el documento.'), etiqueta: obligatoria('Escriba el texto del enlace al documento.') })
    default:
      return z.looseObject({})
  }
}

/** Las opciones comunes a todos los bloques: clase CSS y ancla. */
export const esquemaDeComunes = z.object({
  visible: z.boolean(),
  clase_css: z
    .string()
    .trim()
    .refine((clase) => clase === '' || PATRON_DE_CLASE.test(clase), 'Use solo letras sin tildes, números, espacios, guiones y guiones bajos.'),
  ancla: z
    .string()
    .trim()
    .refine(
      (ancla) => ancla === '' || (PATRON_DE_ANCLA.test(ancla) && ancla.length <= LARGO_MAXIMO_DE_ANCLA),
      `Use solo minúsculas sin tildes, números y guiones, hasta ${LARGO_MAXIMO_DE_ANCLA} caracteres.`,
    ),
})

/** Todo el formulario de un bloque: región, opciones comunes y contenido del tipo. */
export function esquemaDeBloque(tipo: string) {
  return z.object({ region: z.string().min(1, 'Elija la región.'), comunes: esquemaDeComunes, contenido: esquemaDeContenido(tipo) })
}

/** Las regiones de la página donde se puede poner un bloque nuevo. */
export const REGIONES_PARA_AGREGAR = ['hero', 'superior', 'principal', 'lateral', 'inferior', 'pie'] as const

/** El primer paso de agregar un bloque: elegir su tipo y su región. */
export const esquemaDeNuevoBloque = z.object({
  tipo: z.enum(TIPOS_PARA_AGREGAR as unknown as [string, ...string[]], { error: 'Elija el tipo de bloque.' }),
  region: z.enum(REGIONES_PARA_AGREGAR, { error: 'Elija la región.' }),
})

/** Pasa los problemas de un esquema a un mensaje por ruta de campo (`items.0.alt`); gana el primero de cada ruta. */
export function erroresDeEsquema(resultado: { success: boolean; error?: { issues: ReadonlyArray<{ message: string; path: ReadonlyArray<PropertyKey> }> } }): Record<string, string> {
  const errores: Record<string, string> = {}
  if (resultado.success) return errores
  for (const problema of resultado.error?.issues ?? []) {
    const ruta = problema.path.map(String).join('.')
    if (errores[ruta] === undefined) errores[ruta] = problema.message
  }
  return errores
}

/** Lo que el servidor exige a todo video (WCAG 1.2.1 y 1.2.8): su guion o transcripción en texto. Los subtítulos son opcionales. */
export const MENSAJE_SIN_GUION = 'El video lleva su guion o transcripción en texto.'

/**
 * Avisos de accesibilidad de un video que no impiden guardarlo: lo que le falta para llegar a WCAG 2.2 AA (el guion ya se exige al guardar).
 *
 * @param video Lo que hay en el formulario del bloque.
 * @returns Una frase por cada ayuda que falta; vacío si el video está completo.
 */
export function avisosDeVideo(video: Pick<ContenidoDeVideo, 'tiene_audiodescripcion'>): string[] {
  const avisos: string[] = []
  if (!video.tiene_audiodescripcion) {
    avisos.push('Sin audiodescripción: el video institucional la necesita en el nivel AA (WCAG 1.2.5), salvo que el audio ya diga todo lo que se ve.')
  }
  return avisos
}

/** Las reglas de cada tipo aplicadas a un contenido, como mensajes por campo. */
export function validarContenido(tipo: string, f: ContenidoDeFormulario): Record<string, string> {
  return erroresDeEsquema(esquemaDeContenido(tipo).safeParse(f))
}

/** Valida la clase CSS y el ancla, que tienen todos los bloques. */
export function validarComunes(comunes: Pick<CamposComunes, 'clase_css' | 'ancla'>): Record<string, string> {
  return erroresDeEsquema(esquemaDeComunes.pick({ clase_css: true, ancla: true }).safeParse(comunes))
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
    case 'contactos_entidad':
      return 'Teléfonos y correos de la entidad'
    case 'criterios_accesibilidad':
      return 'Estado de los 32 criterios de accesibilidad'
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
    case 'tabla':
      return texto(c.leyenda) || 'Tabla sin leyenda'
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

/** La lista de preguntas con una movida una posición hacia arriba (`-1`) o abajo (`1`); en los extremos no cambia nada. */
export function moverPregunta<T>(preguntas: readonly T[], indice: number, hacia: -1 | 1): T[] {
  const destino = indice + hacia
  if (indice < 0 || indice >= preguntas.length || destino < 0 || destino >= preguntas.length) return [...preguntas]
  const copia = [...preguntas]
  const movida = copia[indice] as T
  copia[indice] = copia[destino] as T
  copia[destino] = movida
  return copia
}
