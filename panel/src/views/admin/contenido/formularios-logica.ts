/**
 * Lógica de la pantalla de formularios del sitio (F7.6d), sin pantalla.
 *
 * Las reglas se declaran una sola vez como esquemas de Zod y TanStack Form las aplica por Standard Schema. Son las mismas
 * que el servidor impone al guardar y que el sitio público aplica al dibujar: acción propia del sitio, nombres de campo
 * válidos, patrones de validación seguros y opciones para las selecciones. El servidor valida de nuevo.
 */
import { z } from 'zod'
import type { CampoAdmin, CuerpoDeCampo, CuerpoDeFormulario, FormularioAdmin, TipoDeCampo } from '@/api/formularios'

const MAXIMO_DEL_PATRON = 200
const MAXIMO_DE_OPCIONES = 100
const TIPO_SELECCION: TipoDeCampo = 'seleccion'

/** Una cuantificación dentro de un grupo que a su vez se repite, como (a+)+: puede dejar colgada la página. */
const PATRON_ANIDADO = /(?:[+*]|\{\d+,?\d*\})\s*\)\s*(?:[+*?]|\{\d)/

export const TIPOS_DE_CAMPO: ReadonlyArray<{ valor: TipoDeCampo; etiqueta: string }> = [
  { valor: 'texto', etiqueta: 'Texto corto' },
  { valor: 'texto_largo', etiqueta: 'Texto largo' },
  { valor: 'correo', etiqueta: 'Correo electrónico' },
  { valor: 'telefono', etiqueta: 'Teléfono' },
  { valor: 'fecha', etiqueta: 'Fecha' },
  { valor: 'numero', etiqueta: 'Número' },
  { valor: 'seleccion', etiqueta: 'Selección única' },
  { valor: 'casilla', etiqueta: 'Casilla de verificación' },
  { valor: 'archivo', etiqueta: 'Archivo adjunto' },
]

const CODIGOS_DE_TIPO = TIPOS_DE_CAMPO.map((t) => t.valor) as [TipoDeCampo, ...TipoDeCampo[]]

const texto = (obligatorio: string, maximo: number) => z.string().trim().min(1, obligatorio).max(maximo, `No puede pasar de ${maximo} caracteres.`)

/** Datos de un formulario. La clave solo se escribe al crearlo. */
export const esquemaDeFormulario = z.object({
  clave: z
    .string()
    .trim()
    .min(1, 'Escriba la clave del formulario.')
    .max(80, 'La clave no puede pasar de 80 caracteres.')
    .regex(/^[a-z][a-z0-9_-]*$/, 'La clave usa minúsculas, números, guion y guion bajo, y empieza por una letra.'),
  nombre: texto('Escriba el nombre del formulario.', 200),
  accion: texto('Escriba la ruta a la que se envía el formulario.', 500).regex(
    /^\/(?![/\\])\S*$/,
    'Debe ser una ruta propia del sitio que empiece por «/»; no se admiten otros dominios, «//» ni espacios.',
  ),
  mensaje_exito: texto('Escriba el mensaje que ve la persona al enviar.', 500),
  mensaje_error: texto('Escriba el mensaje que ve la persona si el envío falla.', 500),
  activo: z.boolean(),
})

export type ValoresDeFormulario = z.infer<typeof esquemaDeFormulario>

const esquemaDeOpcion = z.object({
  valor: texto('Cada opción necesita su valor.', 200),
  etiqueta: texto('Cada opción necesita su texto.', 200),
})

/** ¿El patrón es una expresión regular que compila y no repite grupos que ya se repiten? */
export function patronEsSeguro(patron: string): boolean {
  if (patron === '') return true
  if (PATRON_ANIDADO.test(patron)) return false
  try {
    new RegExp(patron, 'u')
    return true
  } catch {
    return false
  }
}

/** Datos de un campo. Una selección lleva opciones sin repetir; los demás tipos no llevan. */
export const esquemaDeCampo = z
  .object({
    tipo: z.enum(CODIGOS_DE_TIPO),
    nombre: texto('Escriba el nombre técnico del campo.', 80).regex(/^[a-z][a-z0-9_]*$/, 'El nombre técnico usa minúsculas, números y guion bajo, y empieza por una letra.'),
    etiqueta: texto('Escriba lo que ve la persona junto al campo.', 200),
    ayuda: z.string().trim().max(500, 'No puede pasar de 500 caracteres.'),
    requerido: z.boolean(),
    patron_validacion: z
      .string()
      .max(MAXIMO_DEL_PATRON, `El patrón no puede pasar de ${MAXIMO_DEL_PATRON} caracteres.`)
      .refine(patronEsSeguro, 'No es una expresión regular válida o repite grupos que ya se repiten, como (a+)+.'),
    mensaje_error: z.string().trim().max(300, 'No puede pasar de 300 caracteres.'),
    valor_defecto: z.string().trim().max(500, 'No puede pasar de 500 caracteres.'),
    opciones: z.array(esquemaDeOpcion).max(MAXIMO_DE_OPCIONES, `No puede pasar de ${MAXIMO_DE_OPCIONES} opciones.`),
  })
  .superRefine((campo, contexto) => {
    // Solo una selección lleva opciones. Si la persona cambió el tipo y quedaron opciones, no se envían (`cuerpoDeCampo`):
    // no es un error, y no habría dónde mostrarlo porque el campo de opciones solo existe en la selección.
    if (campo.tipo !== TIPO_SELECCION) return
    if (campo.opciones.length === 0) {
      contexto.addIssue({ code: 'custom', path: ['opciones'], message: 'Agregue al menos una opción para la selección.' })
      return
    }
    const valores = campo.opciones.map((o) => o.valor.trim())
    if (new Set(valores).size !== valores.length) {
      contexto.addIssue({ code: 'custom', path: ['opciones'], message: 'Los valores de las opciones no se pueden repetir.' })
    }
  })

export type ValoresDeCampo = z.infer<typeof esquemaDeCampo>

export function valoresVaciosDeFormulario(): ValoresDeFormulario {
  return { clave: '', nombre: '', accion: '', mensaje_exito: '', mensaje_error: '', activo: true }
}

export function valoresDeFormulario(formulario: FormularioAdmin): ValoresDeFormulario {
  return {
    clave: formulario.clave,
    nombre: formulario.nombre,
    accion: formulario.accion,
    mensaje_exito: formulario.mensaje_exito,
    mensaje_error: formulario.mensaje_error,
    activo: formulario.activo,
  }
}

/** El cuerpo que se envía; al editar no viaja la clave, que no cambia. */
export function cuerpoDeFormulario(valores: ValoresDeFormulario, alCrear: boolean): CuerpoDeFormulario {
  const cuerpo: CuerpoDeFormulario = {
    nombre: valores.nombre.trim(),
    accion: valores.accion.trim(),
    mensaje_exito: valores.mensaje_exito.trim(),
    mensaje_error: valores.mensaje_error.trim(),
    activo: valores.activo,
  }
  return alCrear ? { clave: valores.clave.trim(), ...cuerpo } : cuerpo
}

export function valoresVaciosDeCampo(): ValoresDeCampo {
  return { tipo: 'texto', nombre: '', etiqueta: '', ayuda: '', requerido: false, patron_validacion: '', mensaje_error: '', valor_defecto: '', opciones: [] }
}

export function valoresDeCampo(campo: CampoAdmin): ValoresDeCampo {
  return {
    tipo: campo.tipo.codigo,
    nombre: campo.nombre,
    etiqueta: campo.etiqueta,
    ayuda: campo.ayuda ?? '',
    requerido: campo.requerido,
    patron_validacion: campo.patron_validacion ?? '',
    mensaje_error: campo.mensaje_error ?? '',
    valor_defecto: campo.valor_defecto ?? '',
    opciones: campo.opciones.map((o) => ({ ...o })),
  }
}

const vacioANulo = (valor: string): string | null => (valor.trim() === '' ? null : valor.trim())

/** El cuerpo que se envía; el texto vacío viaja como `null` y solo una selección manda opciones. */
export function cuerpoDeCampo(valores: ValoresDeCampo): CuerpoDeCampo {
  return {
    tipo: valores.tipo,
    nombre: valores.nombre.trim(),
    etiqueta: valores.etiqueta.trim(),
    ayuda: vacioANulo(valores.ayuda),
    requerido: valores.requerido,
    patron_validacion: valores.patron_validacion === '' ? null : valores.patron_validacion,
    mensaje_error: vacioANulo(valores.mensaje_error),
    valor_defecto: vacioANulo(valores.valor_defecto),
    opciones: valores.tipo === TIPO_SELECCION ? valores.opciones.map((o) => ({ valor: o.valor.trim(), etiqueta: o.etiqueta.trim() })) : [],
  }
}

export function etiquetaDeTipoDeCampo(tipo: TipoDeCampo): string {
  return TIPOS_DE_CAMPO.find((t) => t.valor === tipo)?.etiqueta ?? tipo
}

/** El primer mensaje de los errores de un campo de TanStack Form (texto o problema de Standard Schema), o vacío. */
export function primerMensaje(errores: readonly unknown[]): string {
  for (const error of errores) {
    if (typeof error === 'string' && error !== '') return error
    if (typeof error === 'object' && error !== null && 'message' in error && typeof error.message === 'string') return error.message
  }
  return ''
}

/** Mueve un id una posición hacia arriba (`-1`) o abajo (`1`); fuera de los extremos no cambia nada. */
export function moverId(ids: readonly number[], id: number, hacia: -1 | 1): number[] {
  const indice = ids.indexOf(id)
  const destino = indice + hacia
  if (indice < 0 || destino < 0 || destino >= ids.length) return [...ids]
  const copia = [...ids]
  const movido = copia[indice] as number
  copia[indice] = copia[destino] as number
  copia[destino] = movido
  return copia
}
