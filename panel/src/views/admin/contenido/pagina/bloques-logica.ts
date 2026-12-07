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

/** Los tipos que se editan en este corte; los de medios, documentos y formularios llegan después. */
const TIPOS_EDITABLES: ReadonlySet<string> = new Set(['texto_rico', 'aviso', 'enlace', 'acordeon', 'lista', 'separador'])

/** Los tipos que se ofrecen al agregar un bloque, en el orden en que se muestran. */
export const TIPOS_PARA_AGREGAR: readonly string[] = ['texto_rico', 'aviso', 'enlace', 'acordeon', 'lista', 'separador']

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
    default:
      return etiquetaDeTipoDeBloque(bloque.tipo)
  }
}
