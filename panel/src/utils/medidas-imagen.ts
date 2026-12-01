/**
 * Cómo quedará una imagen al adaptarla a un lugar del sitio y cómo leer sus medidas en el navegador.
 *
 * Es el espejo en el cliente de `App\Support\Imagenes\AdaptadorDeBanner` del servidor, que es quien
 * adapta de verdad: escala la imagen COMPLETA hasta que quepa en la franja y rellena lo que sobre con
 * una versión difuminada de ella. Nunca se recorta. El panel solo anticipa el resultado para que quien
 * publica lo vea antes de subir.
 */

/** Lo que se espera de una imagen para su lugar en el sitio. */
export interface MedidasEsperadas {
  /** Ancho de la franja donde se mostrará, en píxeles. */
  anchoFranja: number
  /** Alto de la franja donde se mostrará, en píxeles. */
  altoFranja: number
  /** Medidas de la franja escritas como «1920 × 667». */
  ejemplo: string
  /** Dónde se mostrará, en palabras de quien publica (p. ej. «la franja de la portada»). */
  lugar: string
}

/** Ancho y alto de una imagen en píxeles. */
export interface MedidasLeidas {
  ancho: number
  alto: number
}

/** Cómo quedará una imagen tras adaptarla. */
export interface Adaptacion {
  /** Ancho del archivo final: el de la franja; 0 si no se pudieron leer las medidas. */
  ancho: number
  /** Alto del archivo final: el de la franja; 0 si no se pudieron leer las medidas. */
  alto: number
  /** Ancho con que se ve la imagen completa dentro de la franja. */
  primerPlanoAncho: number
  /** Alto con que se ve la imagen completa dentro de la franja. */
  primerPlanoAlto: number
  /** `true` si la imagen no llena la franja y lo que sobra se rellena con su versión difuminada. */
  rellena: boolean
  /** `true` si hay que ampliarla para que llene la franja (puede verse borrosa). */
  amplia: boolean
  /** Aviso (que puede verse borrosa); `null` si no hay nada que advertir. */
  aviso: string | null
}

/**
 * Anticipa el resultado de adaptar una imagen a la franja, sin recortarla: se escala hasta que quepa
 * entera y se centra.
 *
 * @param esperadas Medidas de la franja donde se mostrará.
 * @param ancho Ancho de la imagen elegida, en píxeles.
 * @param alto Alto de la imagen elegida, en píxeles.
 * @returns Cómo se ve la imagen dentro de la franja; si no hay medidas que juzgar, un resultado vacío.
 */
export function adaptarAFranja(esperadas: MedidasEsperadas, ancho: number, alto: number): Adaptacion {
  if (ancho <= 0 || alto <= 0) {
    return { ancho: 0, alto: 0, primerPlanoAncho: 0, primerPlanoAlto: 0, rellena: false, amplia: false, aviso: null }
  }

  const escala = Math.min(esperadas.anchoFranja / ancho, esperadas.altoFranja / alto)
  const primerPlanoAncho = Math.max(1, Math.min(esperadas.anchoFranja, Math.round(ancho * escala)))
  const primerPlanoAlto = Math.max(1, Math.min(esperadas.altoFranja, Math.round(alto * escala)))
  const amplia = escala > 1
  const aviso = amplia
    ? `Se ampliará al ${Math.round(escala * 100)} % para llenar la franja y puede verse borrosa. Conviene una imagen de ${esperadas.ejemplo} px o mayor.`
    : null

  return {
    ancho: esperadas.anchoFranja,
    alto: esperadas.altoFranja,
    primerPlanoAncho,
    primerPlanoAlto,
    rellena: primerPlanoAncho < esperadas.anchoFranja || primerPlanoAlto < esperadas.altoFranja,
    amplia,
    aviso,
  }
}

/**
 * Lee el ancho y el alto de un archivo de imagen decodificándolo en el navegador.
 *
 * @param archivo Imagen elegida por la persona.
 * @returns Las medidas; `null` si el navegador no pudo decodificarla (el servidor decide entonces).
 */
export function medirImagen(archivo: File): Promise<MedidasLeidas | null> {
  return new Promise((resolver) => {
    const url = URL.createObjectURL(archivo)
    const imagen = new Image()
    const terminar = (medidas: MedidasLeidas | null) => {
      URL.revokeObjectURL(url)
      resolver(medidas)
    }
    imagen.onload = () => terminar({ ancho: imagen.naturalWidth, alto: imagen.naturalHeight })
    imagen.onerror = () => terminar(null)
    imagen.src = url
  })
}
