/**
 * Lógica de la pantalla de redirecciones del sitio (F7.6c), sin pantalla.
 *
 * El origen es siempre una ruta del propio sitio; el destino, una ruta del sitio o una dirección completa. Una 410
 * (contenido eliminado) no tiene destino. El servidor valida de nuevo y además impide repetidos y ciclos; aquí se valida
 * antes de enviar para decir el problema junto a su campo.
 */
import { z } from 'zod'
import type { CuerpoDeRedireccion, RedireccionAdmin, TipoDeRedireccion } from '@/api/redirecciones'

const MAXIMO_DE_LA_DIRECCION = 1000
const PATRON_DE_ORIGEN = /^\/(?!\/)[^\s?#]*$/
const PATRON_DE_DESTINO = /^(https?:\/\/\S+|\/(?!\/)\S*)$/i

export const TIPOS: ReadonlyArray<{ valor: TipoDeRedireccion; etiqueta: string; ayuda: string }> = [
  { valor: '301', etiqueta: 'Permanente (301)', ayuda: 'La página cambió de lugar para siempre; los buscadores se llevan la nueva dirección.' },
  { valor: '302', etiqueta: 'Temporal (302)', ayuda: 'Es un desvío por un tiempo; los buscadores conservan la dirección anterior.' },
  { valor: '410', etiqueta: 'Contenido eliminado (410)', ayuda: 'La página ya no existe y no se va a reemplazar; no lleva destino.' },
]

export interface FormularioDeRedireccion {
  tipo: TipoDeRedireccion
  origen: string
  destino: string
  es_activa: boolean
}

export function formularioVacio(): FormularioDeRedireccion {
  return { tipo: '301', origen: '', destino: '', es_activa: true }
}

export function formularioDe(redireccion: RedireccionAdmin): FormularioDeRedireccion {
  return { tipo: redireccion.tipo.codigo, origen: redireccion.origen, destino: redireccion.destino, es_activa: redireccion.es_activa }
}

/** ¿Este tipo lleva destino? Una 410 no. */
export function llevaDestino(tipo: TipoDeRedireccion): boolean {
  return tipo !== '410'
}

const CODIGOS_DE_TIPO = TIPOS.map((t) => t.valor) as [TipoDeRedireccion, ...TipoDeRedireccion[]]

/** Las reglas del formulario de una redirección, declaradas una vez; TanStack Form las aplica por Standard Schema. */
export const esquemaDeRedireccion = z
  .object({
    tipo: z.enum(CODIGOS_DE_TIPO),
    origen: z
      .string()
      .trim()
      .min(1, 'Escriba la dirección que se redirige.')
      .max(MAXIMO_DE_LA_DIRECCION, 'La dirección es demasiado larga.')
      .regex(PATRON_DE_ORIGEN, 'Debe ser una ruta del sitio que empiece por «/», sin espacios, «?» ni «#».'),
    destino: z.string().trim().max(MAXIMO_DE_LA_DIRECCION, 'La dirección es demasiado larga.'),
    es_activa: z.boolean(),
  })
  .superRefine((redireccion, contexto) => {
    if (!llevaDestino(redireccion.tipo)) return
    if (redireccion.destino === '') {
      contexto.addIssue({ code: 'custom', path: ['destino'], message: 'Escriba a dónde se redirige.' })
    } else if (!PATRON_DE_DESTINO.test(redireccion.destino)) {
      contexto.addIssue({ code: 'custom', path: ['destino'], message: 'Escriba una ruta del sitio que empiece por «/» o una dirección completa (https://…).' })
    } else if (redireccion.destino === redireccion.origen) {
      contexto.addIssue({ code: 'custom', path: ['destino'], message: 'El destino no puede ser igual al origen.' })
    }
  })

/** Los filtros de la lista: texto a buscar, tipo y estado; el vacío es «todos». */
export const esquemaDeBusqueda = z.object({
  q: z.string().max(MAXIMO_DE_LA_DIRECCION, 'La búsqueda es demasiado larga.'),
  tipo: z.enum(['', ...CODIGOS_DE_TIPO], { error: 'Elija uno de los tipos de la lista.' }),
  activa: z.enum(['', '0', '1'], { error: 'Elija uno de los estados de la lista.' }),
})

export type FiltrosDeBusqueda = z.infer<typeof esquemaDeBusqueda>

/** El cuerpo que se envía; en una 410 no viaja destino. */
export function cuerpoDe(formulario: FormularioDeRedireccion): CuerpoDeRedireccion {
  return {
    tipo: formulario.tipo,
    origen: formulario.origen.trim(),
    destino: llevaDestino(formulario.tipo) ? formulario.destino.trim() : null,
    es_activa: formulario.es_activa,
  }
}

export function etiquetaDeTipo(tipo: TipoDeRedireccion): string {
  return TIPOS.find((t) => t.valor === tipo)?.etiqueta ?? tipo
}
