/**
 * Lógica pura del render de páginas del CMS (F7.4b).
 *
 * Está fuera de la página y del componente para probarla sin montar Nuxt. Nada de aquí inventa contenido: el sitio
 * dibuja lo que `GET /cms/{sitio}/paginas/{slug}` entrega y descarta lo que no puede dibujar con seguridad.
 */

/** Regiones en el orden en que se leen de arriba abajo; `lateral` es la columna junto a `principal`. */
export const REGIONES_CMS = ['hero', 'superior', 'principal', 'lateral', 'inferior', 'pie'] as const

export type RegionCms = (typeof REGIONES_CMS)[number]

export interface BloqueCms {
  tipo: string
  orden: number
  ancla: string | null
  clase_css: string | null
  contenido: Record<string, unknown>
}

export interface PaginaCms {
  slug: string
  idioma: string
  titulo: string
  resumen?: string | null
  tipo_pagina: string
  es_inicio: boolean
  publicada_en?: string | null
  seo: { titulo?: string | null; descripcion?: string | null; canonical?: string | null; robots?: string }
  regiones: Partial<Record<string, BloqueCms[]>>
}

/** Esquemas que un enlace del CMS puede tener; todo lo demás (`javascript:`, `data:`…) se descarta. */
const ESQUEMAS_PERMITIDOS = new Set(['https:', 'http:', 'mailto:', 'tel:'])

/** Identificador de video de un proveedor: solo letras, dígitos, guion y guion bajo. */
const ID_DE_VIDEO = /^[A-Za-z0-9_-]{6,64}$/

/**
 * Devuelve la dirección si es segura de enlazar y `null` si no.
 *
 * Se aceptan rutas del propio sitio (`/algo`) y direcciones absolutas de los esquemas permitidos. Una dirección
 * relativa al protocolo (`//otro.sitio`) no es una ruta propia y se descarta.
 */
export function urlSegura(valor: unknown): string | null {
  if (typeof valor !== 'string') return null
  const url = valor.trim()
  if (url === '') return null
  if (url.startsWith('/') && !url.startsWith('//')) return url
  try {
    return ESQUEMAS_PERMITIDOS.has(new URL(url).protocol) ? url : null
  } catch {
    return null
  }
}

/** Una entrada de `srcset` de la API: una ruta de medios del propio sitio (archivo o variante) y su ancho en píxeles. */
const ENTRADA_DE_SRCSET = /^\/api\/v1\/cms\/medios\/[0-9a-f-]{36}\/(?:archivo|variantes\/\d{2,5}w) \d{1,5}w$/i

/**
 * El `srcset` que entrega la API para una imagen con variantes, o `null` si falta o no tiene la forma esperada.
 *
 * Solo se aceptan rutas de medios del propio sitio, cada una con su ancho; cualquier otra cosa se descarta y la imagen se muestra con su
 * dirección normal.
 */
export function srcsetSeguro(valor: unknown): string | null {
  if (typeof valor !== 'string') return null
  const entradas = valor.split(',').map((entrada) => entrada.trim())
  return entradas.length > 0 && entradas.every((entrada) => ENTRADA_DE_SRCSET.test(entrada)) ? entradas.join(', ') : null
}

/** La región pedida de una página, siempre como lista (vacía si la página no tiene bloques allí). */
export function bloquesDeRegion(pagina: PaginaCms, region: RegionCms): BloqueCms[] {
  return pagina.regiones[region] ?? []
}

/**
 * Dirección incrustable de un video externo, solo de los proveedores conocidos.
 *
 * Un video de otro origen no se incrusta (un `iframe` ajeno puede traer rastreadores o contenido no revisado): el
 * bloque ofrece el enlace. YouTube se sirve por `youtube-nocookie.com`, sin cookies hasta que la persona reproduce.
 */
export function embedDeVideo(valor: unknown): string | null {
  const url = urlSegura(valor)
  if (url === null || url.startsWith('/')) return null
  const direccion = new URL(url)
  const host = direccion.hostname.replace(/^www\./, '')
  if (host === 'youtu.be') {
    const id = direccion.pathname.slice(1)
    return ID_DE_VIDEO.test(id) ? `https://www.youtube-nocookie.com/embed/${id}` : null
  }
  if (host === 'youtube.com' || host === 'youtube-nocookie.com') {
    const id = direccion.pathname.startsWith('/embed/') ? direccion.pathname.slice('/embed/'.length) : direccion.searchParams.get('v') ?? ''
    return ID_DE_VIDEO.test(id) ? `https://www.youtube-nocookie.com/embed/${id}` : null
  }
  if (host === 'vimeo.com' || host === 'player.vimeo.com') {
    const id = direccion.pathname.split('/').filter(Boolean).pop() ?? ''
    return /^\d{4,12}$/.test(id) ? `https://player.vimeo.com/video/${id}` : null
  }
  return null
}

/**
 * Clase de Bootstrap para un tipo de aviso; un tipo desconocido se dibuja como informativo.
 *
 * Los códigos son los de `cms.tipo_aviso`: `informacion`, `advertencia`, `urgente` y `mantenimiento`.
 */
export function claseDeAviso(tipo: unknown): string {
  if (tipo === 'urgente') return 'alert alert-danger'
  if (tipo === 'advertencia' || tipo === 'mantenimiento') return 'alert alert-warning'
  return 'alert alert-info'
}

/** Los avisos urgentes interrumpen al lector de pantalla; el resto se anuncia con calma. */
export function rolDeAviso(tipo: unknown): 'alert' | 'status' {
  return tipo === 'urgente' ? 'alert' : 'status'
}

/** Texto o `null`: un valor que no es cadena no se pinta. */
export function texto(valor: unknown): string | null {
  return typeof valor === 'string' && valor.trim() !== '' ? valor : null
}

/**
 * Devuelve una copia de la página con todo el HTML de los bloques pasado por `sanear`.
 *
 * El servidor ya sanea al guardar; este es el segundo control (defensa en profundidad) y ocurre antes de que el dato
 * entre al estado de la página, de modo que la biblioteca de saneado no viaja al navegador.
 */
export function conHtmlSaneado(pagina: PaginaCms, sanear: (html: string) => string): PaginaCms {
  const regiones: PaginaCms['regiones'] = {}
  for (const [region, bloques] of Object.entries(pagina.regiones)) {
    regiones[region] = (bloques ?? []).map((bloque) => ({ ...bloque, contenido: contenidoSaneado(bloque, sanear) }))
  }
  return { ...pagina, regiones }
}

function contenidoSaneado(bloque: BloqueCms, sanear: (html: string) => string): Record<string, unknown> {
  const contenido = bloque.contenido
  if (typeof contenido.html === 'string') return { ...contenido, html: sanear(contenido.html) }
  if (bloque.tipo === 'acordeon' && Array.isArray(contenido.items)) {
    const items = contenido.items.map((item: unknown) => {
      const dato = item as Record<string, unknown>
      return typeof dato.html === 'string' ? { ...dato, html: sanear(dato.html) } : dato
    })
    return { ...contenido, items }
  }
  return contenido
}

/** Patrón del slug de una página del CMS: el mismo que valida la página y el backend. */
const SLUG_DE_PAGINA = /^[a-z0-9]+(?:-[a-z0-9]+)*$/

/**
 * El slug canónico al que la API redirige una página cuya dirección cambió, o `null` si la respuesta es una página.
 *
 * La API contesta 301 con `Location` y un cuerpo `{ data: { slug_canonico } }`. En el navegador el transporte sigue la
 * redirección y llegan los datos de la canónica; en el servidor del sitio no la sigue y `ofetch` solo lanza error en
 * 4xx y 5xx, así que el cuerpo de la redirección llega como si fuera la página. Se reconoce porque trae
 * `slug_canonico` y no trae `regiones`. Un slug con forma inválida no se acepta: nunca se redirige hacia él.
 *
 * @param respuesta El cuerpo `{ data }` de `GET /cms/{sitio}/paginas/{slug}`.
 */
export function slugCanonicoDeRespuesta(respuesta: { data?: unknown }): string | null {
  const datos = respuesta.data as { slug_canonico?: unknown; regiones?: unknown } | null | undefined
  if (typeof datos !== 'object' || datos === null || datos.regiones !== undefined) return null
  const slug = datos.slug_canonico
  return typeof slug === 'string' && SLUG_DE_PAGINA.test(slug) ? slug : null
}

/** Si el fallo es el 410 con el que la API marca una página retirada: para el visitante es como si no existiera. */
export function esPaginaRetirada(fallo: unknown): boolean {
  return typeof fallo === 'object' && fallo !== null && (fallo as { statusCode?: unknown }).statusCode === 410
}
