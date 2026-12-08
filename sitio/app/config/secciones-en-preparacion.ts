/**
 * Respaldo de las secciones obligatorias (FUN-013) que ya salen del CMS (F7.8).
 *
 * Se dibuja solo cuando el CMS no entrega la página: la API no contesta o nadie la tiene publicada. Así esas direcciones,
 * que el menú enlaza, nunca responden 404 ni 503. El texto que ve el ciudadano en condiciones normales es el del CMS.
 */
export interface SeccionEnPreparacionDeRespaldo {
  titulo: string
  proposito: string
}

const SECCIONES = new Map<string, SeccionEnPreparacionDeRespaldo>([
  [
    'servicios',
    {
      titulo: 'Servicios a la Ciudadanía',
      proposito:
        'Trámites y servicios que presta la Alcaldía Distrital de Santa Marta, con su modalidad, su costo, su tiempo de solución y el canal para iniciarlos.',
    },
  ],
  ['portales', { titulo: 'Portales de programas transversales', proposito: 'Portales de los programas transversales a cargo de la Entidad.' }],
])

/** La sección de respaldo de ese slug, o `null` si la dirección no es una sección obligatoria. */
export function seccionDeRespaldo(slug: string): SeccionEnPreparacionDeRespaldo | null {
  return SECCIONES.get(slug) ?? null
}
