/**
 * Lógica de la pantalla de menús del sitio (F7.7), sin pantalla.
 *
 * Un menú tiene ítems anidados que el servidor entrega planos con `padre_uuid`; aquí se arman en filas con su nivel, se
 * calcula a qué ítems se puede mover otro sin romper la profundidad ni crear ciclos, y se declaran con Zod las reglas
 * de los formularios. El servidor valida de nuevo.
 */
import { z } from 'zod'
import type { CuerpoDeItemDeMenu, CuerpoDeMenu, ItemDeMenuAdmin, MenuAdmin } from '@/api/menus-sitio'
import { DESTINO_AGRUPADOR } from '@/api/menus-sitio'

export const PROFUNDIDAD_MINIMA = 1
export const PROFUNDIDAD_MAXIMA = 5
const PROFUNDIDAD_POR_OMISION = 3
const MAXIMO_DE_LA_CLAVE = 80
const MAXIMO_DEL_NOMBRE = 150
const MAXIMO_DE_LA_DESCRIPCION = 1000
const MAXIMO_DE_LA_ETIQUETA = 200
const MAXIMO_DEL_DESTINO = 1000
const MAXIMO_DEL_ORDEN = 32000
const PATRON_DE_CLAVE = /^[a-z0-9]+(?:[-_][a-z0-9]+)*$/
const PATRON_DE_DESTINO = /^(https?:\/\/\S+|\/(?!\/)\S*|#\S*)$/i
const MENSAJE_DE_DESTINO = 'Escriba una dirección completa (https://…), una ruta del sitio que empiece por «/» o un ancla.'

export type TipoDeDestino = 'direccion' | 'agrupador'

export const UBICACIONES_DE_MENU: ReadonlyArray<{ codigo: string; nombre: string }> = [
  { codigo: 'principal', nombre: 'Menú principal del encabezado' },
  { codigo: 'topbar', nombre: 'Barra superior con enlace a GOV.CO' },
  { codigo: 'menu_destacado', nombre: 'Menú destacado del encabezado' },
  { codigo: 'lateral', nombre: 'Menú lateral de la sección' },
  { codigo: 'migas', nombre: 'Migas de pan' },
  { codigo: 'mapa_sitio', nombre: 'Índice del mapa del sitio' },
  { codigo: 'pie', nombre: 'Enlaces del pie de página' },
]

export interface FormularioDeMenu {
  clave: string
  nombre: string
  ubicacion: string
  descripcion: string
  maxima_profundidad: number
  es_visible: boolean
}

export interface FormularioDeItem {
  etiqueta: string
  tipo_de_destino: TipoDeDestino
  url_externa: string
  padre_uuid: string
  orden: string
  abrir_en_otra_ventana: boolean
  es_visible: boolean
}

export function menuVacio(): FormularioDeMenu {
  return { clave: '', nombre: '', ubicacion: 'principal', descripcion: '', maxima_profundidad: PROFUNDIDAD_POR_OMISION, es_visible: true }
}

export function menuDe(menu: MenuAdmin): FormularioDeMenu {
  return {
    clave: menu.clave,
    nombre: menu.nombre,
    ubicacion: menu.ubicacion.codigo,
    descripcion: menu.descripcion ?? '',
    maxima_profundidad: menu.maxima_profundidad,
    es_visible: menu.es_visible,
  }
}

export function itemVacio(padreUuid = ''): FormularioDeItem {
  return { etiqueta: '', tipo_de_destino: 'direccion', url_externa: '', padre_uuid: padreUuid, orden: '', abrir_en_otra_ventana: false, es_visible: true }
}

export function itemDe(item: ItemDeMenuAdmin): FormularioDeItem {
  const agrupa = item.url_externa === DESTINO_AGRUPADOR
  return {
    etiqueta: item.etiqueta,
    tipo_de_destino: agrupa ? 'agrupador' : 'direccion',
    url_externa: agrupa ? '' : (item.url_externa ?? ''),
    padre_uuid: item.padre_uuid ?? '',
    orden: String(item.orden),
    abrir_en_otra_ventana: item.target === '_blank',
    es_visible: item.es_visible,
  }
}

/** Las reglas del formulario de un menú; TanStack Form las aplica por Standard Schema. */
export const esquemaDeMenu = z.object({
  clave: z
    .string()
    .trim()
    .min(1, 'Escriba la clave del menú.')
    .max(MAXIMO_DE_LA_CLAVE, `La clave no puede pasar de ${MAXIMO_DE_LA_CLAVE} caracteres.`)
    .regex(PATRON_DE_CLAVE, 'Use minúsculas, números y guiones, por ejemplo «menu-principal».'),
  nombre: z.string().trim().min(1, 'Escriba el nombre del menú.').max(MAXIMO_DEL_NOMBRE, `El nombre no puede pasar de ${MAXIMO_DEL_NOMBRE} caracteres.`),
  ubicacion: z.string().min(1, 'Elija dónde se muestra el menú.'),
  descripcion: z.string().trim().max(MAXIMO_DE_LA_DESCRIPCION, `La descripción no puede pasar de ${MAXIMO_DE_LA_DESCRIPCION} caracteres.`),
  maxima_profundidad: z.number().int().min(PROFUNDIDAD_MINIMA, 'La profundidad va de 1 a 5 niveles.').max(PROFUNDIDAD_MAXIMA, 'La profundidad va de 1 a 5 niveles.'),
  es_visible: z.boolean(),
})

/** Las reglas del formulario de un ítem: con dirección, esta es obligatoria; si solo agrupa, no lleva enlace. */
export const esquemaDeItem = z
  .object({
    etiqueta: z.string().trim().min(1, 'Escriba el texto del ítem.').max(MAXIMO_DE_LA_ETIQUETA, `El texto no puede pasar de ${MAXIMO_DE_LA_ETIQUETA} caracteres.`),
    tipo_de_destino: z.enum(['direccion', 'agrupador']),
    url_externa: z.string().trim().max(MAXIMO_DEL_DESTINO, MENSAJE_DE_DESTINO),
    padre_uuid: z.string(),
    orden: z
      .string()
      .trim()
      .refine((valor) => valor === '' || (/^\d+$/.test(valor) && Number(valor) <= MAXIMO_DEL_ORDEN), `Escriba un número entero de 0 a ${MAXIMO_DEL_ORDEN}, o déjelo vacío para ponerlo al final.`),
    abrir_en_otra_ventana: z.boolean(),
    es_visible: z.boolean(),
  })
  .superRefine((item, contexto) => {
    if (item.tipo_de_destino !== 'direccion') return
    if (item.url_externa === '') {
      contexto.addIssue({ code: 'custom', path: ['url_externa'], message: 'Escriba la dirección a la que lleva el ítem.' })
    } else if (!PATRON_DE_DESTINO.test(item.url_externa)) {
      contexto.addIssue({ code: 'custom', path: ['url_externa'], message: MENSAJE_DE_DESTINO })
    }
  })

/** El cuerpo de un menú; la ubicación solo viaja al crear, porque no se cambia después. */
export function cuerpoDeMenu(formulario: FormularioDeMenu, alCrear: boolean): CuerpoDeMenu {
  const descripcion = formulario.descripcion.trim()
  return {
    clave: formulario.clave.trim(),
    nombre: formulario.nombre.trim(),
    ...(alCrear ? { ubicacion: formulario.ubicacion } : {}),
    descripcion: descripcion === '' ? null : descripcion,
    maxima_profundidad: formulario.maxima_profundidad,
    es_visible: formulario.es_visible,
  }
}

/** El cuerpo de un ítem; un ítem que solo agrupa lleva la marca `#` y sin orden queda al final de sus hermanos. */
export function cuerpoDeItem(formulario: FormularioDeItem): CuerpoDeItemDeMenu {
  const orden = formulario.orden.trim()
  return {
    etiqueta: formulario.etiqueta.trim(),
    pagina_uuid: null,
    url_externa: formulario.tipo_de_destino === 'agrupador' ? DESTINO_AGRUPADOR : formulario.url_externa.trim(),
    padre_uuid: formulario.padre_uuid === '' ? null : formulario.padre_uuid,
    ...(orden === '' ? {} : { orden: Number(orden) }),
    target: formulario.abrir_en_otra_ventana ? '_blank' : '_self',
    es_visible: formulario.es_visible,
  }
}

export interface FilaDeItem {
  item: ItemDeMenuAdmin
  nivel: number
}

/** Pone los ítems en el orden en que se leen (cada padre seguido de sus hijos) y les da su nivel, de 1 en adelante. */
export function filasDelArbol(items: readonly ItemDeMenuAdmin[]): FilaDeItem[] {
  const hijosDe = new Map<string | null, ItemDeMenuAdmin[]>()
  for (const item of items) {
    const lista = hijosDe.get(item.padre_uuid) ?? []
    lista.push(item)
    hijosDe.set(item.padre_uuid, lista)
  }
  const filas: FilaDeItem[] = []
  const recorrer = (padre: string | null, nivel: number): void => {
    const hijos = [...(hijosDe.get(padre) ?? [])].sort((a, b) => a.orden - b.orden)
    for (const item of hijos) {
      filas.push({ item, nivel })
      recorrer(item.uuid, nivel + 1)
    }
  }
  recorrer(null, 1)
  return filas
}

/** Uuid del ítem y de todos sus descendientes. */
function ramaDe(items: readonly ItemDeMenuAdmin[], uuid: string): Set<string> {
  const rama = new Set<string>([uuid])
  let crecio = true
  while (crecio) {
    crecio = false
    for (const item of items) {
      if (item.padre_uuid !== null && rama.has(item.padre_uuid) && !rama.has(item.uuid)) {
        rama.add(item.uuid)
        crecio = true
      }
    }
  }
  return rama
}

/** Niveles que ocupa el ítem con toda su rama; 1 si no tiene hijos. */
function alturaDeRama(filas: readonly FilaDeItem[], uuid: string, rama: Set<string>): number {
  const nivelDelItem = filas.find((fila) => fila.item.uuid === uuid)?.nivel ?? 1
  return filas.filter((fila) => rama.has(fila.item.uuid)).reduce((maximo, fila) => Math.max(maximo, fila.nivel - nivelDelItem + 1), 1)
}

export interface OpcionDePadre {
  uuid: string
  etiqueta: string
}

/**
 * Los ítems bajo los que se puede poner otro: no él mismo ni su rama, y solo donde él con sus hijos todavía quepa en la
 * profundidad del menú. Con `uuid` vacío (ítem nuevo) solo cuenta que haya un nivel libre.
 */
export function candidatosAPadre(items: readonly ItemDeMenuAdmin[], maximaProfundidad: number, uuid: string): OpcionDePadre[] {
  const filas = filasDelArbol(items)
  const rama = uuid === '' ? new Set<string>() : ramaDe(items, uuid)
  const altura = uuid === '' ? 1 : alturaDeRama(filas, uuid, rama)
  return filas
    .filter((fila) => !rama.has(fila.item.uuid) && fila.nivel + altura <= maximaProfundidad)
    .map((fila) => ({ uuid: fila.item.uuid, etiqueta: `${'— '.repeat(fila.nivel - 1)}${fila.item.etiqueta}` }))
}

/** Lo que lee una persona de a dónde lleva un ítem. */
export function descripcionDelDestino(item: ItemDeMenuAdmin): string {
  if (item.pagina !== null) return `Página «${item.pagina.clave}»`
  if (item.url_externa === DESTINO_AGRUPADOR) return 'Solo agrupa (sin enlace)'
  return item.url_externa ?? ''
}
