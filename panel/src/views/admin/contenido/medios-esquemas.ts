/**
 * Esquemas Zod de los formularios de la Mediateca (TanStack Form los usa por Standard Schema).
 *
 * Los límites espejan lo que valida el servidor (`GuardarMedioRequest`); aquí se avisa antes del viaje y el servidor vuelve a
 * comprobarlo. Un campo de texto vacío es válido: el servidor lo toma como «sin valor» (nombre y texto alternativo opcionales).
 */
import { z } from 'zod'

/** Los límites de largo de cada campo de la ficha de un medio. */
export const LIMITES_DE_FICHA = { nombre: 250, alt_defecto: 1000, credito: 300, licencia: 120 } as const

/**
 * Los tipos por los que se filtra la lista; el vacío es «todos».
 *
 * Son los que el servidor puede guardar hoy: acepta imágenes y documentos (`TiposDeArchivo`), y el tipo sale del contenido del
 * archivo. Cuando acepte video o audio se agregan aquí; ofrecer un tipo que no puede existir daría un filtro que nunca encuentra nada.
 */
export const TIPOS_DE_MEDIO = ['imagen', 'documento'] as const

/** Los órdenes que acepta la API de la lista, con el nombre que ve la persona; el primero es el orden por omisión. */
export const ORDENES_DE_MEDIOS = [
  { codigo: 'recientes', etiqueta: 'Más recientes primero' },
  { codigo: 'antiguos', etiqueta: 'Más antiguos primero' },
  { codigo: 'nombre', etiqueta: 'Nombre (A a Z)' },
  { codigo: 'nombre_desc', etiqueta: 'Nombre (Z a A)' },
] as const

/** Lo máximo que se acepta al buscar por nombre o texto alternativo. */
export const LIMITE_DE_BUSQUEDA = 250

function texto(limite: number, campo: string) {
  return z.string().max(limite, `${campo} no puede pasar de ${limite} caracteres.`)
}

const nombre = texto(LIMITES_DE_FICHA.nombre, 'El nombre')
const altDefecto = texto(LIMITES_DE_FICHA.alt_defecto, 'El texto alternativo')
const credito = texto(LIMITES_DE_FICHA.credito, 'El crédito')
const licencia = texto(LIMITES_DE_FICHA.licencia, 'La licencia')

/** La ficha de un medio: la que se edita en «Todos los archivos». */
export const esquemaDeFicha = z.object({ nombre, alt_defecto: altDefecto, es_decorativo: z.boolean(), credito, licencia, es_publico: z.boolean() })

/** Los filtros de la lista. */
export const esquemaDeBusqueda = z.object({
  q: texto(LIMITE_DE_BUSQUEDA, 'La búsqueda'),
  tipo: z.enum(['', ...TIPOS_DE_MEDIO], { error: 'Elija uno de los tipos de la lista.' }),
  orden: z.enum(['recientes', 'antiguos', 'nombre', 'nombre_desc'], { error: 'Elija uno de los órdenes de la lista.' }),
  estado: z.enum(['activos', 'retirados'], { error: 'Elija activos o retirados.' }),
})

/** El diálogo de retiro: el motivo es obligatorio (el servidor pide entre 3 y 500 caracteres). */
export const LIMITES_DE_MOTIVO = { minimo: 3, maximo: 500 } as const
export const esquemaDeRetiro = z.object({
  motivo_retiro: z
    .string()
    .trim()
    .min(LIMITES_DE_MOTIVO.minimo, 'Escriba por qué se retira el medio (al menos 3 caracteres).')
    .max(LIMITES_DE_MOTIVO.maximo, `El motivo admite hasta ${LIMITES_DE_MOTIVO.maximo} caracteres.`),
})

/** Un archivo de la cola de subida: lo único que la persona puede escribir de cada uno. */
export const esquemaDeArchivoEnCola = z.object({ id: z.number(), nombre, alt_defecto: altDefecto, es_decorativo: z.boolean() })

/** Una subida de varios archivos: lo común del lote y lo propio de cada archivo. */
export const esquemaDeLote = z.object({ credito, licencia, es_publico: z.boolean(), archivos: z.array(esquemaDeArchivoEnCola) })

export type FichaDeFormulario = z.infer<typeof esquemaDeFicha>
export type RetiroDeFormulario = z.infer<typeof esquemaDeRetiro>
export type BusquedaDeFormulario = z.infer<typeof esquemaDeBusqueda>
export type LoteDeFormulario = z.infer<typeof esquemaDeLote>

/**
 * El primer mensaje de los errores de un campo de TanStack Form.
 *
 * @param errores Lo que guarda el campo: cadenas, o los avisos que entrega Standard Schema (objetos con `message`).
 * @returns El mensaje que se muestra bajo el campo, o `undefined` si no hay error.
 */
export function mensajeDeCampo(errores: readonly unknown[]): string | undefined {
  for (const error of errores) {
    if (typeof error === 'string' && error !== '') return error
    if (typeof error === 'object' && error !== null && 'message' in error && typeof error.message === 'string') return error.message
  }
  return undefined
}
