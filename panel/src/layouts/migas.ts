/**
 * Miga de pan de la cabecera.
 *
 * El nombre del último nivel sale del título de la ruta. El de un nivel intermedio, del título
 * de su propia ruta si la tiene (`/contenido/medios` es «Mediateca», no «Medios») y, si no, del
 * segmento de la URL. Un nivel intermedio sólo se enlaza si esa dirección es una ruta de verdad:
 * `/contenidos` no lo es, y enlazarla llevaba a «Página no encontrada».
 */
export interface Miga {
  label: string
  /** `null` = no es una página: se muestra como texto. */
  ruta: string | null
  esActual: boolean
}

/**
 * @param path La dirección actual, por ejemplo `/contenido/medios/imagenes`.
 * @param titulo El nombre del último nivel; sin valor sale del segmento de la URL.
 * @param existe Si una dirección intermedia es una ruta de verdad (solo entonces se enlaza).
 * @param tituloDe Opcional: el título de la ruta de una dirección intermedia, para nombrarla como el menú y no como su segmento.
 */
export function construirMigas(path: string, titulo: string | undefined, existe: (ruta: string) => boolean, tituloDe?: (ruta: string) => string | undefined): Miga[] {
  const segmentos = path.split('/').filter(Boolean)

  return segmentos.map((segmento, indice) => {
    const esActual = indice === segmentos.length - 1
    const ruta = '/' + segmentos.slice(0, indice + 1).join('/')
    return {
      label: (esActual ? titulo : tituloDe?.(ruta)) ?? segmento.charAt(0).toUpperCase() + segmento.slice(1).replace(/-/g, ' '),
      ruta: esActual || existe(ruta) ? ruta : null,
      esActual,
    }
  })
}
