/**
 * Lógica pura de la cola de subida de la Mediateca: varios archivos de un mismo tipo que se envían de uno en uno.
 *
 * Cada archivo de la cola lleva su nombre y, si es imagen, su texto alternativo. Un archivo que la pantalla no acepta
 * entra a la cola ya marcado como rechazado, para que la persona vea por qué no se enviará en vez de perderlo en silencio.
 */
import { mensajeDeArchivo, type FormularioDeFicha } from './medios-logica'

/** Dónde va un archivo de la cola: `rechazado` no se enviará; `error` se puede reintentar. */
export type EstadoDeSubida = 'pendiente' | 'subiendo' | 'subido' | 'error' | 'rechazado'

export interface ElementoDeCola {
  /** Identificador estable dentro de la cola; sirve de clave al dibujarla. */
  id: number
  archivo: File
  nombre: string
  alt_defecto: string
  estado: EstadoDeSubida
  /** Avance del envío, de 0 a 100. */
  progreso: number
  /** Por qué se rechazó o falló; vacío en los demás estados. */
  mensaje: string
}

export interface ResumenDeCola {
  pendientes: number
  subidos: number
  errores: number
  rechazados: number
}

/** El nombre propuesto para un archivo: el del archivo sin su extensión. */
export function nombreSugerido(archivo: { name: string }): string {
  return archivo.name.replace(/\.[^.]+$/, '')
}

/**
 * Un archivo recién elegido como elemento de la cola.
 *
 * @param id Identificador único dentro de la cola.
 * @param archivo El archivo elegido o soltado.
 * @param extensiones Las extensiones que acepta la pantalla; un archivo de otra entra como rechazado.
 */
export function elementoDeCola(id: number, archivo: File, extensiones: readonly string[]): ElementoDeCola {
  const motivo = mensajeDeArchivo(archivo, extensiones)
  return {
    id,
    archivo,
    nombre: nombreSugerido(archivo),
    alt_defecto: '',
    estado: motivo === '' ? 'pendiente' : 'rechazado',
    progreso: 0,
    mensaje: motivo,
  }
}

/** Los que `Subir` enviará: los pendientes y los que fallaron antes. Los rechazados y los ya subidos no. */
export function porEnviar(cola: readonly ElementoDeCola[]): ElementoDeCola[] {
  return cola.filter((elemento) => elemento.estado === 'pendiente' || elemento.estado === 'error')
}

export function resumenDeCola(cola: readonly ElementoDeCola[]): ResumenDeCola {
  return {
    pendientes: cola.filter((elemento) => elemento.estado === 'pendiente' || elemento.estado === 'subiendo').length,
    subidos: cola.filter((elemento) => elemento.estado === 'subido').length,
    errores: cola.filter((elemento) => elemento.estado === 'error').length,
    rechazados: cola.filter((elemento) => elemento.estado === 'rechazado').length,
  }
}

/** La ficha de un archivo de la cola: lo propio de cada uno más lo que se comparte en todo el lote. */
export function fichaDeElemento(elemento: ElementoDeCola, comun: Pick<FormularioDeFicha, 'credito' | 'licencia' | 'es_publico'>): FormularioDeFicha {
  return { nombre: elemento.nombre, alt_defecto: elemento.alt_defecto, credito: comun.credito, licencia: comun.licencia, es_publico: comun.es_publico }
}

/** Una frase con el estado de la cola, para anunciarla a quien usa lector de pantalla. */
export function frasePorResumen(resumen: ResumenDeCola): string {
  const partes: string[] = []
  if (resumen.subidos > 0) partes.push(`${resumen.subidos} ${resumen.subidos === 1 ? 'subido' : 'subidos'}`)
  if (resumen.pendientes > 0) partes.push(`${resumen.pendientes} por subir`)
  if (resumen.errores > 0) partes.push(`${resumen.errores} con error`)
  if (resumen.rechazados > 0) partes.push(`${resumen.rechazados} no se enviarán`)
  return partes.join(' · ')
}
