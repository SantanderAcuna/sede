/**
 * Lógica de la pantalla de redirecciones del sitio (F7.6c), sin pantalla.
 *
 * El origen es siempre una ruta del propio sitio; el destino, una ruta del sitio o una dirección completa. Una 410
 * (contenido eliminado) no tiene destino. El servidor valida de nuevo y además impide repetidos y ciclos; aquí se valida
 * antes de enviar para decir el problema junto a su campo.
 */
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

/** Valida el formulario y devuelve un mensaje por campo con problema; vacío si todo está bien. */
export function validar(formulario: FormularioDeRedireccion): Record<string, string> {
  const errores: Record<string, string> = {}
  const origen = formulario.origen.trim()
  const destino = formulario.destino.trim()
  if (origen === '') errores.origen = 'Escriba la dirección que se redirige.'
  else if (origen.length > MAXIMO_DE_LA_DIRECCION || !PATRON_DE_ORIGEN.test(origen)) {
    errores.origen = 'Debe ser una ruta del sitio que empiece por «/», sin espacios, «?» ni «#».'
  }
  if (!llevaDestino(formulario.tipo)) return errores
  if (destino === '') errores.destino = 'Escriba a dónde se redirige.'
  else if (destino.length > MAXIMO_DE_LA_DIRECCION || !PATRON_DE_DESTINO.test(destino)) {
    errores.destino = 'Escriba una ruta del sitio que empiece por «/» o una dirección completa (https://…).'
  } else if (destino === origen) errores.destino = 'El destino no puede ser igual al origen.'
  return errores
}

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
