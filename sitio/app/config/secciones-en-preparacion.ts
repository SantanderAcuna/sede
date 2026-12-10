/**
 * Respaldo de las secciones obligatorias (FUN-013) que ya salen del CMS (F7.8).
 *
 * Se dibuja solo cuando el CMS no entrega la página: la API no contesta o nadie la tiene publicada. Así esas direcciones,
 * que el menú enlaza, nunca responden 404 ni 503. El texto que ve el ciudadano en condiciones normales es el del CMS.
 */
export interface SeccionEnPreparacionDeRespaldo {
  titulo: string
  proposito: string
  /** Reemplaza el aviso de «en preparación» cuando la sección sí tiene contenido y lo que falla es cargarlo. */
  aviso?: string
  enlace?: { a: string; texto: string }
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
  [
    'accesibilidad',
    {
      titulo: 'Declaración de accesibilidad',
      proposito:
        'Si encuentra una barrera de accesibilidad, repórtela a la Entidad por cualquiera de sus canales de atención e indique qué página estaba usando, qué intentaba hacer y con qué navegador o producto de apoyo.',
      aviso: 'No fue posible cargar la declaración de accesibilidad. Vuelva a intentarlo más tarde.',
      enlace: { a: '/atencion', texto: 'Canales de atención y sedes' },
    },
  ],
  [
    'atencion',
    {
      titulo: 'Canales de atención y sedes',
      proposito:
        'Los teléfonos, los correos y la dirección de la Entidad también están en el pie de esta página. Puede presentar una petición, queja, reclamo, sugerencia o denuncia por el servicio de PQRSD.',
      aviso: 'No fue posible cargar los canales de atención. Vuelva a intentarlo más tarde.',
      enlace: { a: '/pqrsd', texto: 'PQRSD' },
    },
  ],
])

/** La sección de respaldo de ese slug, o `null` si la dirección no es una sección obligatoria. */
export function seccionDeRespaldo(slug: string): SeccionEnPreparacionDeRespaldo | null {
  return SECCIONES.get(slug) ?? null
}
