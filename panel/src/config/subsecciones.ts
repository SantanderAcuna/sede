/**
 * Las diez subsecciones de transparencia de la Ley 1712, en el orden de la matriz ITA.
 *
 * El número es el que guarda y devuelve el servidor (`subseccion`, de 1 a 10); el nombre es el mismo
 * que publica `GET /transparencia/subsecciones`.
 */
export interface Subseccion {
  numero: number
  nombre: string
}

export const SUBSECCIONES: readonly Subseccion[] = [
  { numero: 1, nombre: 'Información de la Entidad' },
  { numero: 2, nombre: 'Normativa' },
  { numero: 3, nombre: 'Contratación' },
  { numero: 4, nombre: 'Planeación, Presupuesto e Informes' },
  { numero: 5, nombre: 'Trámites' },
  { numero: 6, nombre: 'Participa' },
  { numero: 7, nombre: 'Datos Abiertos' },
  { numero: 8, nombre: 'Información específica para grupos de interés' },
  { numero: 9, nombre: 'Obligación de reporte de información' },
  { numero: 10, nombre: 'Información Tributaria en Entidades Territoriales Locales' },
]
