/**
 * Lógica pura del bloque `formulario` del CMS (H-5).
 *
 * El CMS no guarda envíos: el sitio dibuja el formulario y lo envía a la `accion` que el editor configuró. Como esa
 * `accion` viaja por la API pública y es texto libre, aquí se decide qué formularios se pueden dibujar con
 * seguridad. La estructura falla cerrada: un formulario con acción ajena, método distinto de POST o un campo inválido
 * no se dibuja, nunca se dibuja a medias. La única excepción es el patrón de validación del editor: si no es seguro se
 * descarta y el campo se dibuja sin esa validación del navegador (el destino debe validar igual).
 */
import { texto } from '~/utils/cms'

/** Tipos de campo del catálogo `cms.tipo_campo` y el control de HTML que los dibuja. */
export const CONTROL_POR_TIPO = {
  texto: 'text',
  texto_largo: 'textarea',
  correo: 'email',
  telefono: 'tel',
  fecha: 'date',
  numero: 'number',
  seleccion: 'select',
  casilla: 'checkbox',
  archivo: 'file',
} as const

export type TipoCampo = keyof typeof CONTROL_POR_TIPO

export interface CampoSeguro {
  nombre: string
  tipo: TipoCampo
  etiqueta: string
  ayuda: string | null
  requerido: boolean
  /** Patrón del editor ya compilado, o `null` si no había o no era seguro. */
  patron: RegExp | null
  mensajeError: string | null
  valorDefecto: string | null
  opciones: { valor: string; etiqueta: string }[]
}

export interface FormularioSeguro {
  clave: string
  nombre: string
  accion: string
  mensajeExito: string
  mensajeError: string
  campos: CampoSeguro[]
}

const LARGO_MAXIMO_ACCION = 500
const LARGO_MAXIMO_PATRON = 200
const NOMBRE_DE_CAMPO = /^[a-z][a-z0-9_]*$/
/** Un grupo con cuantificador seguido de otro cuantificador, como `(a+)+`: tiempo exponencial en el navegador. */
const CUANTIFICADOR_ANIDADO = /\([^)]*[+*][^)]*\)[+*{]/
const CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
const ORIGEN_DE_REFERENCIA = 'http://sede.invalid'

export const MENSAJE_OBLIGATORIO = 'Este campo es obligatorio.'
export const MENSAJE_CORREO = 'Escriba un correo electrónico válido.'
export const MENSAJE_FORMATO = 'El valor no tiene el formato esperado.'

/**
 * Devuelve la ruta si es una ruta del propio sitio y `null` si no.
 *
 * Una dirección que cambie de origen (otro dominio, `//host`, `/\host`, `javascript:`) enviaría los datos del
 * ciudadano a un tercero; no se dibuja el formulario.
 */
export function accionSegura(valor: unknown): string | null {
  if (typeof valor !== 'string' || valor.length === 0 || valor.length > LARGO_MAXIMO_ACCION) return null
  if (!valor.startsWith('/') || valor.startsWith('//') || /[\s\\]/.test(valor)) return null
  try {
    return new URL(valor, ORIGEN_DE_REFERENCIA).origin === ORIGEN_DE_REFERENCIA ? valor : null
  } catch {
    return null
  }
}

/** Compila el patrón del editor, o `null` si falta, es largo, está roto o puede tardar tiempo exponencial. */
export function patronSeguro(valor: unknown): RegExp | null {
  if (typeof valor !== 'string' || valor === '' || valor.length > LARGO_MAXIMO_PATRON) return null
  if (CUANTIFICADOR_ANIDADO.test(valor)) return null
  try {
    return new RegExp(valor)
  } catch {
    return null
  }
}

function opcionesDe(crudo: unknown): { valor: string; etiqueta: string }[] {
  if (!Array.isArray(crudo)) return []
  return crudo.flatMap((opcion: unknown) => {
    const dato = (opcion ?? {}) as Record<string, unknown>
    const valor = texto(dato.valor)
    const etiqueta = texto(dato.etiqueta)
    return valor !== null && etiqueta !== null ? [{ valor, etiqueta }] : []
  })
}

function campoSeguro(crudo: unknown): CampoSeguro | null {
  if (typeof crudo !== 'object' || crudo === null) return null
  const dato = crudo as Record<string, unknown>
  const nombre = texto(dato.nombre)
  const etiqueta = texto(dato.etiqueta)
  const tipo = typeof dato.tipo === 'string' && dato.tipo in CONTROL_POR_TIPO ? (dato.tipo as TipoCampo) : null
  if (nombre === null || !NOMBRE_DE_CAMPO.test(nombre) || etiqueta === null || tipo === null) return null

  const opciones = opcionesDe(dato.opciones)
  if (tipo === 'seleccion' && opciones.length === 0) return null

  return {
    nombre,
    tipo,
    etiqueta,
    ayuda: texto(dato.ayuda),
    requerido: dato.requerido === true,
    patron: patronSeguro(dato.patron_validacion),
    mensajeError: texto(dato.mensaje_error),
    valorDefecto: texto(dato.valor_defecto),
    opciones,
  }
}

/**
 * El formulario listo para dibujar, o `null` si no se puede dibujar con seguridad.
 *
 * Exige acción propia, método `POST` y que todos sus campos sean válidos y de nombre único.
 */
export function formularioSeguro(crudo: unknown): FormularioSeguro | null {
  if (typeof crudo !== 'object' || crudo === null) return null
  const dato = crudo as Record<string, unknown>

  const accion = accionSegura(dato.accion)
  const metodo = typeof dato.metodo === 'string' ? dato.metodo.toUpperCase() : ''
  const clave = texto(dato.clave)
  const crudos = Array.isArray(dato.campos) ? dato.campos : []
  if (accion === null || metodo !== 'POST' || clave === null || crudos.length === 0) return null

  const campos: CampoSeguro[] = []
  const nombres = new Set<string>()
  for (const item of crudos) {
    const campo = campoSeguro(item)
    if (campo === null || nombres.has(campo.nombre)) return null
    nombres.add(campo.nombre)
    campos.push(campo)
  }

  return {
    clave,
    nombre: texto(dato.nombre) ?? clave,
    accion,
    mensajeExito: texto(dato.mensaje_exito) ?? 'Enviado.',
    mensajeError: texto(dato.mensaje_error) ?? 'No se pudo enviar el formulario.',
    campos,
  }
}

/** El mensaje de error de un campo para el valor dado, o cadena vacía si es válido. */
export function errorDeCampo(campo: CampoSeguro, valor: string): string {
  const mensaje = (porDefecto: string): string => campo.mensajeError ?? porDefecto
  const vacio = valor.trim() === ''

  if (vacio) return campo.requerido ? mensaje(MENSAJE_OBLIGATORIO) : ''
  if (campo.tipo === 'correo' && !CORREO.test(valor.trim())) return campo.mensajeError ?? MENSAJE_CORREO
  if (campo.patron !== null && !campo.patron.test(valor)) return mensaje(MENSAJE_FORMATO)
  return ''
}

/**
 * ¿El destino aceptó el envío?
 *
 * Un 2xx no basta: una `accion` que apunte a una página del sitio responde 200 con HTML, y una redirección a un
 * inicio de sesión también termina en 2xx. Solo cuenta como enviado un 2xx de JSON, sin redirección de por medio.
 * El destino debe señalar el rechazo con un estado distinto de 2xx.
 */
export function envioAceptado(respuesta: Pick<Response, 'ok' | 'redirected' | 'type' | 'headers'>): boolean {
  if (!respuesta.ok || respuesta.redirected || respuesta.type === 'opaqueredirect') return false
  return (respuesta.headers.get('content-type') ?? '').toLowerCase().includes('json')
}

/** Valores de `valor_defecto` que dejan una casilla marcada de entrada. */
const VALORES_MARCADOS = new Set(['1', 'true', 'on', 'si'])

export function estaMarcadaPorDefecto(valor: string | null): boolean {
  return valor !== null && VALORES_MARCADOS.has(valor.trim().toLowerCase())
}
