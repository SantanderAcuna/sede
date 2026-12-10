/**
 * Datos de la entidad dentro de una página del CMS (F7.8).
 *
 * El contenido no copia el nombre, el NIT, el dominio, la dirección, el código postal, el horario ni los contactos: escribe una variable o pone el bloque
 * `contactos_entidad`, y aquí se llenan con lo que publica `GET /entidad`. Así hay un solo lugar donde corregirlos.
 */
import type { BloqueCms, PaginaCms } from './cms'

export interface EntidadPublica {
  nombre?: string | null
  nit?: string | null
  dominio?: string | null
  direccion?: string | null
  codigo_postal?: string | null
  horario?: string | null
  contactos?: ReadonlyArray<{ tipo?: { codigo?: string | null } | null; valor: string; canal?: string | null }>
}

export interface ContactoDeEntidad {
  clase: 'correo' | 'telefono'
  etiqueta: string
  valor: string
}

const VARIABLE = /\{entidad\.(nombre|nit|sede|direccion|codigo_postal|horario)\}/g

/** Lo que se lee si la entidad no responde: palabras neutras, nunca datos supuestos ni llaves a la vista. */
const SIN_DATO = {
  nombre: 'Entidad',
  nit: 'no disponible',
  sede: 'este dominio',
  direccion: 'no disponible',
  codigo_postal: 'no disponible',
  horario: 'no disponible',
} as const

const ETIQUETAS: Record<string, string> = {
  conmutador: 'Teléfono conmutador',
  linea_gratuita: 'Línea gratuita nacional',
  anticorrupcion: 'Línea anticorrupción',
  atencion: 'Correo de atención al ciudadano',
  notificaciones_judiciales: 'Correo de notificaciones judiciales',
}

const ETIQUETA_POR_OMISION = { correo: 'Correo electrónico', telefono: 'Teléfono' } as const

type Reemplazo = (texto: string) => string

function todosLosBloques(pagina: PaginaCms): BloqueCms[] {
  return Object.values(pagina.regiones).flatMap((bloques) => bloques ?? [])
}

export function usaDatosDeEntidad(pagina: PaginaCms): boolean {
  return todosLosBloques(pagina).some((bloque) => bloque.tipo === 'contactos_entidad' || JSON.stringify(bloque.contenido).search(VARIABLE) !== -1)
}

function escaparHtml(texto: string): string {
  return texto.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
}

function reemplazoCon(entidad: EntidadPublica | null, formato: Reemplazo): Reemplazo {
  const valores = {
    nombre: entidad?.nombre,
    nit: entidad?.nit,
    sede: entidad?.dominio,
    direccion: entidad?.direccion,
    codigo_postal: entidad?.codigo_postal,
    horario: entidad?.horario,
  }
  return (texto) => texto.replace(VARIABLE, (_todo, clave: keyof typeof SIN_DATO) => formato(valores[clave] || SIN_DATO[clave]))
}

function contactosDe(entidad: EntidadPublica | null): ContactoDeEntidad[] {
  return (['correo', 'telefono'] as const).flatMap((clase) =>
    (entidad?.contactos ?? [])
      .filter((contacto) => contacto.tipo?.codigo === clase)
      .map((contacto) => ({ clase, etiqueta: ETIQUETAS[contacto.canal ?? ''] ?? ETIQUETA_POR_OMISION[clase], valor: contacto.valor })),
  )
}

function contenidoResuelto(bloque: BloqueCms, entidad: EntidadPublica | null): Record<string, unknown> {
  const contenido = bloque.contenido
  const plano = reemplazoCon(entidad, (valor) => valor)
  const enTexto = (valor: unknown): unknown => (typeof valor === 'string' ? plano(valor) : valor)

  if (bloque.tipo === 'contactos_entidad') return { ...contenido, contactos: contactosDe(entidad) }
  if (bloque.tipo === 'texto_rico' && typeof contenido.html === 'string') return { ...contenido, html: reemplazoCon(entidad, escaparHtml)(contenido.html) }
  if (bloque.tipo === 'aviso') return { ...contenido, mensaje: enTexto(contenido.mensaje) }
  if (bloque.tipo === 'tabla' && Array.isArray(contenido.filas)) {
    return { ...contenido, leyenda: enTexto(contenido.leyenda), filas: contenido.filas.map((fila: unknown) => (Array.isArray(fila) ? fila.map(enTexto) : fila)) }
  }
  return contenido
}

/** La página con las variables y los contactos llenos. Se llama después de sanear el HTML: los valores van escapados. */
export function conDatosDeEntidad(pagina: PaginaCms, entidad: EntidadPublica | null): PaginaCms {
  const regiones: PaginaCms['regiones'] = {}
  for (const [region, bloques] of Object.entries(pagina.regiones)) {
    regiones[region] = (bloques ?? []).map((bloque) => ({ ...bloque, contenido: contenidoResuelto(bloque, entidad) }))
  }
  return { ...pagina, regiones }
}
