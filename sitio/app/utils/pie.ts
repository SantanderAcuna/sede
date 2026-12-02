/**
 * Datos del pie de página a partir de `GET /identidad/footer`, la fila de la entidad en la BD.
 *
 * El componente `PiePaginaGovco` conserva un respaldo escrito para cuando la API no responde
 * (excepción permanente D-0.4); con la API disponible, lo que se ve es lo que la Entidad editó.
 */

/** Un dato de contacto del bloque de la sede. */
export interface DatoContacto {
  /** Etiqueta visible, con el nombre que le da la Resolución 1519 de 2020. */
  etiqueta: string
  /**
   * Valor. Si es `null` el dato no se publica: es preferible omitir un canal a
   * publicar uno falso, o a dejar «xxx xxx» como hace el ejemplo del Kit.
   */
  valor: string | null
  /** Cuando el valor es un correo, aquí va la dirección y el dato se vuelve enlace. */
  correo?: string
}

/** Una sede del pie. La variante A admite de una a tres; hoy hay una. */
export interface SedePie {
  /** Rótulo del bloque, p. ej. «Sede principal». */
  nombre: string
  /** Dirección con departamento y municipio, como exige el Anexo 2 §2.2.1.2. */
  direccion: string
  codigoPostal: string | null
  /** Horario, en una o varias frases que el pie une con un punto. */
  horario: readonly string[] | null
  /** Teléfonos de la sede, en el orden en que deben aparecer. */
  telefonos: DatoContacto[]
  /** Correos de la sede. */
  correos: DatoContacto[]
}

/** Respuesta de `GET /identidad/footer` (`data`); cualquier campo puede faltar. */
export interface FooterApi {
  nombre_autoridad?: string | null
  direccion?: string | null
  codigo_postal?: string | null
  municipio?: string | null
  departamento?: string | null
  horario?: string | null
  commutador?: string | null
  linea_gratuita?: string | null
  linea_anticorrupcion?: string | null
  correo_institucional?: string | null
  correo_notificaciones?: string | null
}

/**
 * Valor publicable: texto con contenido, o `null` si la Entidad no lo publicó.
 */
function publicable(valor: string | null | undefined): string | null
{
  return typeof valor === 'string' && valor.trim() !== '' ? valor.trim() : null
}

/**
 * Sede principal del pie con los datos de la BD.
 *
 * @param footer Respuesta de la API; `null` si no respondió.
 * @return La sede lista para el pie, o `null` si no hay dirección: entonces el pie usa su respaldo.
 */
export function sedeDesdeFooter(footer: FooterApi | null | undefined): SedePie | null
{
  const direccion = publicable(footer?.direccion)

  if (footer === null || footer === undefined || direccion === null) {
    return null
  }

  const lugar = [publicable(footer.municipio), publicable(footer.departamento)].filter((parte) => parte !== null).join(', ')
  const horario = publicable(footer.horario)
  const telefonos: DatoContacto[] = [
    { etiqueta: 'Teléfono conmutador', valor: publicable(footer.commutador) },
    { etiqueta: 'Línea gratuita', valor: publicable(footer.linea_gratuita) },
    { etiqueta: 'Línea anticorrupción', valor: publicable(footer.linea_anticorrupcion) },
  ]
  const correos: DatoContacto[] = [
    { etiqueta: 'Correo institucional', valor: publicable(footer.correo_institucional) },
    { etiqueta: 'Correo de notificaciones judiciales', valor: publicable(footer.correo_notificaciones) },
  ]

  return {
    nombre: 'Sede principal',
    direccion: lugar === '' ? direccion : `${direccion}. ${lugar}`,
    codigoPostal: publicable(footer.codigo_postal),
    horario: horario === null ? null : [horario],
    telefonos: telefonos.filter((dato) => dato.valor !== null),
    correos: correos
      .filter((dato) => dato.valor !== null)
      .map((dato) => ({ ...dato, correo: dato.valor ?? undefined })),
  }
}
