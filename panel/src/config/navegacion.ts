/**
 * Árbol del menú lateral del panel, ordenado como la matriz de trazabilidad.
 *
 * Un solo nivel de agrupación: cada sección de la matriz (columna B, «Nivel I») es un grupo plegable y dentro
 * van, en el orden de la matriz (columna C, «Nivel II»), los módulos del panel que la atienden. Las
 * etiquetas no llevan la numeración de la matriz: el sidebar ordena, no cita.
 *
 * Una subsección de la matriz que aún no tiene módulo sigue visible como un módulo «pendiente» con ruta
 * propia bajo `/transparencia/`, para que exista y se pueda abrir; el enrutador genera esas rutas desde
 * `MODULOS_EN_CONSTRUCCION`, así que menú y rutas salen de esta misma lista y no pueden divergir.
 *
 * Los módulos que el Excel no nombra (usuarios, auditoría, reportes, CMS…) no se quitan ni se renombran: van
 * al final de la sección de la matriz más afín. Una sección con un solo módulo se dibuja como enlace directo,
 * sin collapse, para que su nombre no aparezca dos veces.
 */

/** Un enlace del menú: un módulo del panel. */
export interface ItemNavegacion {
  label: string
  /** Ruta del panel; única en todo el árbol. */
  ruta: string
  /** Nombre del icono de Font Awesome (registrado en `plugins/fontawesome.ts`). */
  icono: string
  /** El módulo todavía muestra la pantalla «En construcción» (en el menú se marca «Pendiente»). */
  enConstruccion?: boolean
  /**
   * Permiso que el menú pide además del que abre la ruta. Las vistas de subida de la Mediateca abren con `archivos.ver` (como toda
   * pantalla del módulo) pero solo sirven a quien puede crear: el menú las ofrece con `archivos.ver` y `archivos.crear` a la vez.
   */
  permiso?: string
}

/** Sección de la matriz: el único nivel plegable del menú. */
export interface GrupoNavegacion {
  id: string
  label: string
  items: ItemNavegacion[]
}

/** Prefijo de las rutas de los módulos en construcción de la matriz. */
export const PREFIJO_EN_CONSTRUCCION = '/transparencia/'

/** Icono común de los módulos en construcción (ya registrado). */
const ICONO_EN_CONSTRUCCION = 'file-lines'

const modulo = (label: string, ruta: string, icono: string, permiso?: string): ItemNavegacion =>
  permiso === undefined ? { label, ruta, icono } : { label, ruta, icono, permiso }

/**
 * Subsección de la matriz sin módulo todavía: un módulo «pendiente» con el nombre de la subsección y su ruta propia.
 *
 * @param id Identificador estable; es la última parte de la ruta.
 * @param label Nombre de la subsección, sin numeración.
 */
const pendiente = (id: string, label: string): ItemNavegacion => ({
  label,
  ruta: `${PREFIJO_EN_CONSTRUCCION}${id}`,
  icono: ICONO_EN_CONSTRUCCION,
  enConstruccion: true,
})

export const GRUPOS_NAVEGACION: GrupoNavegacion[] = [
  // El Dashboard no es una sección de la matriz: es la portada del panel y queda arriba, como enlace directo.
  { id: 'panel', label: 'Dashboard', items: [modulo('Dashboard', '/', 'gauge-high')] },
  {
    id: 'accesibilidad',
    label: 'Accesibilidad web',
    items: [modulo('Directrices de accesibilidad web', '/accesibilidad', 'universal-access')],
  },
  {
    id: 'identidad-visual',
    label: 'Identidad visual y Portal Único del Estado',
    items: [
      pendiente('identidad-top-bar', 'Barra superior GOV.CO'),
      pendiente('identidad-pie-de-pagina', 'Pie de página'),
      modulo('Políticas del sitio', '/contenido/politicas', 'file-contract'),
      pendiente('identidad-menu-destacado', 'Menú destacado'),
      // Fuera del Excel: gestionan el sitio público.
      modulo('Páginas', '/contenido/paginas', 'pen-to-square'),
      modulo('Menús del sitio', '/contenido/menus/sitio', 'bars-staggered'),
      modulo('Avisos', '/contenido/avisos', 'bullhorn'),
      modulo('Redirecciones', '/contenido/redirecciones', 'right-left'),
      modulo('Formularios', '/contenido/formularios', 'file-lines'),
    ],
  },
  {
    // Fuera de la matriz, como Páginas y Menús: gestiona los archivos del sitio. «Todos los archivos» lista, edita y elimina;
    // «Imágenes» y «Documentos» solo suben varios archivos de su tipo. Video y audio esperan a que el servidor los acepte.
    id: 'mediateca',
    label: 'Mediateca',
    items: [
      modulo('Todos los archivos', '/contenido/medios', 'folder-open'),
      modulo('Imágenes', '/contenido/medios/imagenes', 'image', 'archivos.crear'),
      modulo('Documentos', '/contenido/medios/documentos', 'file-lines', 'archivos.crear'),
    ],
  },
  {
    id: 'entidad',
    label: 'Información de la entidad',
    items: [
      modulo('Entidad', '/entidad/datos', 'building'),
      modulo('Estructura orgánica - organigrama', '/entidad/organigrama', 'sitemap'),
      pendiente('entidad-procesos', 'Mapas y cartas descriptivas de los procesos'),
      modulo('Dependencias', '/entidad/dependencias', 'sitemap'),
      modulo('Contactos', '/entidad/contactos', 'address-book'),
      modulo('Sedes', '/entidad/sedes', 'location-dot'),
      modulo('Servidores públicos', '/entidad/servidores', 'users'),
      modulo('Alcaldes', '/entidad/servidores/alcaldes', 'landmark'),
      modulo('Secretarios', '/entidad/servidores/secretarios', 'user-shield'),
      modulo('Directivos', '/entidad/servidores/directivos', 'briefcase'),
      modulo('Funcionarios', '/entidad/servidores/funcionarios', 'user'),
      modulo('Escalas salariales', '/entidad/escalas', 'money-bill'),
      modulo('Entidades adscritas', '/entidad/entes', 'building-columns'),
      pendiente('entidad-agremiaciones', 'Directorio de agremiaciones, asociaciones y grupos de interés'),
      pendiente('entidad-servicio-publico', 'Servicio al público, normas, formularios y protocolos de atención'),
      pendiente('entidad-decisiones', 'Procedimientos para tomar decisiones'),
      pendiente('entidad-solicitudes', 'Presentación directa de solicitudes, quejas y reclamos'),
      pendiente('entidad-calendario', 'Calendario de actividades'),
      pendiente('entidad-decisiones-publico', 'Decisiones que pueden afectar al público'),
      pendiente('entidad-entes-control', 'Entes y autoridades que la vigilan'),
      modulo('Hojas de vida', '/entidad/hojas-vida', 'id-card-clip'),
      modulo('Documentos de transparencia', '/transparencia/documentos', 'file-lines'),
      // Fuera del Excel: parámetros de la sede.
      modulo('Configuración', '/configuracion', 'gear'),
    ],
  },
  {
    id: 'normativa',
    label: 'Normativa',
    items: [
      pendiente('normativa-entidad', 'Normativa de la entidad'),
      pendiente('normativa-busqueda', 'Búsqueda de normas'),
      pendiente('normativa-proyectos', 'Proyectos de normas para comentarios'),
    ],
  },
  {
    id: 'contratacion',
    label: 'Contratación',
    items: [
      pendiente('contratacion-plan', 'Plan Anual de Adquisiciones'),
      pendiente('contratacion-publicacion', 'Publicación de la información contractual'),
      pendiente('contratacion-ejecucion', 'Publicación de la ejecución de los contratos'),
      pendiente('contratacion-manual', 'Manual de contratación, adquisición y compras'),
      pendiente('contratacion-formatos', 'Formatos o modelos de contratos o pliegos tipo'),
    ],
  },
  {
    id: 'planeacion',
    label: 'Planeación, presupuesto e informes',
    items: [
      pendiente('planeacion-presupuesto', 'Presupuesto general de ingresos, gastos e inversión'),
      pendiente('planeacion-ejecucion', 'Ejecución presupuestal'),
      pendiente('planeacion-accion', 'Plan de Acción'),
      pendiente('planeacion-proyectos', 'Proyectos de inversión'),
      pendiente('planeacion-empalme', 'Informes de empalme'),
      pendiente('planeacion-informacion-relevante', 'Información pública y/o relevante'),
      pendiente('planeacion-gestion', 'Informes de gestión, evaluación y auditoría'),
      pendiente('planeacion-control-interno', 'Informes de la Oficina de Control Interno'),
      pendiente('planeacion-defensa', 'Defensa pública y prevención del daño antijurídico'),
      pendiente('planeacion-trimestrales', 'Informes trimestrales de acceso a información, quejas y reclamos'),
      // Fuera del Excel: informes y exportaciones.
      modulo('Reportes', '/reportes', 'chart-line'),
    ],
  },
  {
    id: 'tramites',
    label: 'Trámites',
    items: [modulo('Trámites', '/servicios/tramites', 'file-lines')],
  },
  {
    id: 'participa',
    label: 'Participa',
    items: [
      pendiente('participa-general', 'Descripción general'),
      pendiente('participa-estructura', 'Estructura y secciones del menú Participa'),
    ],
  },
  {
    id: 'datos-abiertos',
    label: 'Datos abiertos',
    items: [
      pendiente('datos-instrumentos', 'Instrumentos de gestión de la información'),
      pendiente('datos-seccion', 'Sección de datos abiertos'),
      // Fuera del Excel: el programa de gestión documental y las TRD son un instrumento de esta sección.
      modulo('Gestión Documental', '/gestion-documental', 'folder-open'),
      // Fuera del Excel: el índice de transparencia (ITA) es otro instrumento de información de esta sección.
      modulo('Transparencia', '/transparencia', 'landmark'),
    ],
  },
  {
    id: 'grupos-interes',
    label: 'Información para grupos de interés',
    items: [pendiente('grupos-especificos', 'Información para grupos específicos')],
  },
  {
    id: 'reporte-informacion',
    label: 'Reporte de información específica',
    items: [
      pendiente('reporte-normatividad', 'Normatividad especial'),
      // Fuera del Excel: intercambio con otros sistemas.
      modulo('Interoperabilidad SIGMI', '/sigmi', 'link'),
      modulo('Conectores externos', '/integraciones', 'plug'),
    ],
  },
  {
    id: 'tributaria',
    label: 'Información tributaria',
    items: [
      pendiente('tributaria-recaudo', 'Procesos de recaudo de rentas locales'),
      pendiente('tributaria-ica', 'Tarifas del impuesto de industria y comercio (ICA)'),
    ],
  },
  {
    id: 'atencion-servicios',
    label: 'Atención y servicios a la ciudadanía',
    items: [
      pendiente('atencion-tramites', 'Trámites, otros procedimientos y consultas'),
      modulo('Citas y turnos', '/servicios/citas', 'calendar-check'),
      modulo('Notificaciones', '/servicios/notificaciones', 'bell'),
      modulo('PQRSD', '/servicios/pqrsd', 'inbox'),
      // Fuera del Excel: atención y expediente del ciudadano.
      modulo('Motor de asignación', '/asignacion', 'sliders'),
      modulo('Carpeta Ciudadana', '/carpeta', 'briefcase'),
    ],
  },
  {
    id: 'noticias',
    label: 'Sección de noticias',
    items: [
      modulo('Noticias', '/contenido/noticias', 'newspaper'),
      modulo('Carrusel de la portada', '/contenido/carrusel', 'image'),
    ],
  },
  {
    id: 'anexo-3',
    label: 'Condiciones técnicas y de seguridad digital',
    items: [
      pendiente('anexo-3-condiciones', 'Condiciones de seguridad digital'),
      // Fuera del Excel: control de acceso y trazabilidad del propio sistema.
      modulo('Usuarios', '/administracion/usuarios', 'users'),
      modulo('Roles y permisos', '/administracion/roles', 'shield-halved'),
      modulo('Auditoría', '/administracion/auditoria', 'magnifying-glass'),
      modulo('Autenticación Digital', '/autenticacion', 'key'),
    ],
  },
  {
    id: 'informes-solicitudes',
    label: 'Informes de solicitudes de acceso a información',
    items: [
      pendiente('informes-solicitudes-acceso', 'Informes de solicitudes de acceso a información'),
    ],
  },
]

/** Módulo en construcción de la matriz, con la sección a la que pertenece. */
export interface ModuloEnConstruccion {
  /** Ruta del panel, bajo `PREFIJO_EN_CONSTRUCCION`. */
  ruta: string
  /** Nombre de la subsección; es el título de su pantalla. */
  titulo: string
  /** Nombre de la sección de la matriz; es el subtítulo de su pantalla. */
  seccion: string
}

/** Todos los módulos en construcción del árbol, para que el enrutador les dé ruta. */
export const MODULOS_EN_CONSTRUCCION: ModuloEnConstruccion[] = GRUPOS_NAVEGACION.flatMap((grupo) =>
  grupo.items
    .filter((item) => item.enConstruccion === true)
    .map((item) => ({ ruta: item.ruta, titulo: item.label, seccion: grupo.label })),
)
