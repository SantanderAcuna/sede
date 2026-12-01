/**
 * Árbol del menú lateral del panel, ordenado como la matriz de trazabilidad.
 *
 * Cada sección de la matriz (columna A: menú nivel I) es un grupo plegable; cada
 * subsección (columna B: nivel II) es un subgrupo plegable, y dentro van los
 * módulos del panel que la atienden. Las etiquetas no llevan la numeración de la
 * matriz: el sidebar ordena, no cita.
 *
 * Una subsección que aún no tiene módulo recibe uno «en construcción» con ruta
 * propia bajo `/transparencia/`, para que exista y se pueda abrir; el enrutador
 * genera esas rutas desde `MODULOS_EN_CONSTRUCCION`, así que menú y rutas salen
 * de esta misma lista y no pueden divergir. Los módulos que la matriz no nombra
 * se conservan en «Sistema y administración»: organizar no es borrar.
 */

/** Un enlace del menú: un módulo del panel. */
export interface ItemNavegacion {
  label: string
  /** Ruta del panel; única en todo el árbol. */
  ruta: string
  /** Nombre del icono de Font Awesome (registrado en `plugins/fontawesome.ts`). */
  icono: string
  /** El módulo todavía muestra la pantalla «En construcción». */
  enConstruccion?: boolean
}

/** Subsección de la matriz (o agrupación de sistema) con sus módulos. */
export interface SubgrupoNavegacion {
  id: string
  label: string
  items: ItemNavegacion[]
}

/** Sección de la matriz: el primer nivel plegable del menú. */
export interface GrupoNavegacion {
  id: string
  label: string
  subgrupos: SubgrupoNavegacion[]
}

/** Prefijo de las rutas de los módulos en construcción de la matriz. */
export const PREFIJO_EN_CONSTRUCCION = '/transparencia/'

/** Icono común de los módulos en construcción (ya registrado). */
const ICONO_EN_CONSTRUCCION = 'file-lines'

const modulo = (label: string, ruta: string, icono: string): ItemNavegacion => ({ label, ruta, icono })

/**
 * Subsección de la matriz sin módulo todavía: un único módulo en construcción
 * con el mismo nombre y su ruta propia.
 *
 * @param id Identificador estable del subgrupo; también es la última parte de la ruta.
 * @param label Nombre de la subsección, sin numeración.
 */
const subseccionEnConstruccion = (id: string, label: string): SubgrupoNavegacion => ({
  id,
  label,
  items: [{ label, ruta: `${PREFIJO_EN_CONSTRUCCION}${id}`, icono: ICONO_EN_CONSTRUCCION, enConstruccion: true }],
})

export const GRUPOS_NAVEGACION: GrupoNavegacion[] = [
  {
    id: 'accesibilidad',
    label: 'Accesibilidad web',
    subgrupos: [subseccionEnConstruccion('accesibilidad-web', 'Directrices de accesibilidad web')],
  },
  {
    id: 'identidad-visual',
    label: 'Identidad visual y Portal Único del Estado',
    subgrupos: [
      subseccionEnConstruccion('identidad-top-bar', 'Barra superior GOV.CO'),
      subseccionEnConstruccion('identidad-pie-de-pagina', 'Pie de página'),
      { id: 'identidad-politicas', label: 'Políticas y cumplimiento legal', items: [
        modulo('Políticas del sitio', '/configuracion/politicas', 'file-contract'),
      ] },
      subseccionEnConstruccion('identidad-menu-destacado', 'Menú destacado'),
    ],
  },
  {
    id: 'entidad',
    label: 'Información de la entidad',
    subgrupos: [
      { id: 'entidad-mision', label: 'Misión, visión, funciones y deberes', items: [
        modulo('Entidad', '/configuracion/entidad', 'building'),
      ] },
      subseccionEnConstruccion('entidad-organigrama', 'Estructura orgánica - organigrama'),
      subseccionEnConstruccion('entidad-procesos', 'Mapas y cartas descriptivas de los procesos'),
      { id: 'entidad-directorio', label: 'Directorio institucional', items: [
        modulo('Dependencias', '/configuracion/catalogos/dependencias', 'sitemap'),
        modulo('Contactos', '/configuracion/catalogos/contactos', 'address-book'),
        modulo('Sedes', '/configuracion/catalogos/sedes', 'location-dot'),
      ] },
      { id: 'entidad-servidores', label: 'Directorio de servidores públicos, empleados o contratistas', items: [
        modulo('Servidores públicos', '/configuracion/servidores', 'users'),
        modulo('Escalas salariales', '/configuracion/escalas', 'money-bill'),
      ] },
      { id: 'entidad-directorio-entidades', label: 'Directorio de entidades', items: [
        modulo('Entidades adscritas', '/configuracion/entidad/entes', 'building-columns'),
      ] },
      subseccionEnConstruccion('entidad-agremiaciones', 'Directorio de agremiaciones, asociaciones y grupos de interés'),
      subseccionEnConstruccion('entidad-servicio-publico', 'Servicio al público, normas, formularios y protocolos de atención'),
      subseccionEnConstruccion('entidad-decisiones', 'Procedimientos para tomar decisiones'),
      subseccionEnConstruccion('entidad-solicitudes', 'Presentación directa de solicitudes, quejas y reclamos'),
      subseccionEnConstruccion('entidad-calendario', 'Calendario de actividades'),
      subseccionEnConstruccion('entidad-decisiones-publico', 'Decisiones que pueden afectar al público'),
      subseccionEnConstruccion('entidad-entes-control', 'Entes y autoridades que la vigilan'),
      { id: 'entidad-hojas-vida', label: 'Publicación de hojas de vida', items: [
        modulo('Hojas de vida', '/configuracion/hojas-vida', 'id-card-clip'),
      ] },
    ],
  },
  {
    id: 'normativa',
    label: 'Normativa',
    subgrupos: [
      subseccionEnConstruccion('normativa-entidad', 'Normativa de la entidad'),
      subseccionEnConstruccion('normativa-busqueda', 'Búsqueda de normas'),
      subseccionEnConstruccion('normativa-proyectos', 'Proyectos de normas para comentarios'),
    ],
  },
  {
    id: 'contratacion',
    label: 'Contratación',
    subgrupos: [
      subseccionEnConstruccion('contratacion-plan', 'Plan Anual de Adquisiciones'),
      subseccionEnConstruccion('contratacion-publicacion', 'Publicación de la información contractual'),
      subseccionEnConstruccion('contratacion-ejecucion', 'Publicación de la ejecución de los contratos'),
      subseccionEnConstruccion('contratacion-manual', 'Manual de contratación, adquisición y compras'),
      subseccionEnConstruccion('contratacion-formatos', 'Formatos o modelos de contratos o pliegos tipo'),
    ],
  },
  {
    id: 'planeacion',
    label: 'Planeación, presupuesto e informes',
    subgrupos: [
      subseccionEnConstruccion('planeacion-presupuesto', 'Presupuesto general de ingresos, gastos e inversión'),
      subseccionEnConstruccion('planeacion-ejecucion', 'Ejecución presupuestal'),
      subseccionEnConstruccion('planeacion-accion', 'Plan de Acción'),
      subseccionEnConstruccion('planeacion-proyectos', 'Proyectos de inversión'),
      subseccionEnConstruccion('planeacion-empalme', 'Informes de empalme'),
      subseccionEnConstruccion('planeacion-informacion-relevante', 'Información pública y/o relevante'),
      subseccionEnConstruccion('planeacion-gestion', 'Informes de gestión, evaluación y auditoría'),
      subseccionEnConstruccion('planeacion-control-interno', 'Informes de la Oficina de Control Interno'),
      subseccionEnConstruccion('planeacion-defensa', 'Defensa pública y prevención del daño antijurídico'),
      subseccionEnConstruccion('planeacion-trimestrales', 'Informes trimestrales de acceso a información, quejas y reclamos'),
    ],
  },
  {
    id: 'tramites',
    label: 'Trámites',
    subgrupos: [
      { id: 'tramites-catalogo', label: 'Trámites', items: [modulo('Trámites', '/tramites', 'file-lines')] },
    ],
  },
  {
    id: 'participa',
    label: 'Participa',
    subgrupos: [
      subseccionEnConstruccion('participa-general', 'Descripción general'),
      subseccionEnConstruccion('participa-estructura', 'Estructura y secciones del menú Participa'),
    ],
  },
  {
    id: 'datos-abiertos',
    label: 'Datos abiertos',
    subgrupos: [
      subseccionEnConstruccion('datos-instrumentos', 'Instrumentos de gestión de la información'),
      subseccionEnConstruccion('datos-seccion', 'Sección de datos abiertos'),
    ],
  },
  {
    id: 'grupos-interes',
    label: 'Información para grupos de interés',
    subgrupos: [subseccionEnConstruccion('grupos-especificos', 'Información para grupos específicos')],
  },
  {
    id: 'reporte-informacion',
    label: 'Reporte de información específica',
    subgrupos: [subseccionEnConstruccion('reporte-normatividad', 'Normatividad especial')],
  },
  {
    id: 'tributaria',
    label: 'Información tributaria',
    subgrupos: [
      subseccionEnConstruccion('tributaria-recaudo', 'Procesos de recaudo de rentas locales'),
      subseccionEnConstruccion('tributaria-ica', 'Tarifas del impuesto de industria y comercio (ICA)'),
    ],
  },
  {
    id: 'atencion-servicios',
    label: 'Atención y servicios a la ciudadanía',
    subgrupos: [
      subseccionEnConstruccion('atencion-tramites', 'Trámites, otros procedimientos y consultas'),
      { id: 'atencion-canales', label: 'Canales de atención y pida una cita', items: [
        modulo('Citas y turnos', '/citas', 'calendar-check'),
        modulo('Notificaciones', '/notificaciones', 'bell'),
      ] },
      { id: 'atencion-pqrsd', label: 'PQRSD', items: [modulo('PQRSD', '/pqrsd', 'inbox')] },
    ],
  },
  {
    id: 'noticias',
    label: 'Noticias',
    subgrupos: [
      { id: 'noticias-seccion', label: 'Sección de noticias', items: [
        modulo('Noticias', '/contenidos/noticias', 'newspaper'),
        modulo('Carrusel de la portada', '/contenidos/carrusel', 'image'),
      ] },
    ],
  },
  {
    id: 'anexo-3',
    label: 'Condiciones técnicas y de seguridad digital',
    subgrupos: [subseccionEnConstruccion('anexo-3-condiciones', 'Condiciones de seguridad digital')],
  },
  {
    id: 'informes-solicitudes',
    label: 'Informes de solicitudes de acceso a información',
    subgrupos: [subseccionEnConstruccion('informes-solicitudes-acceso', 'Informes de solicitudes de acceso a información')],
  },
  {
    id: 'sistema',
    label: 'Sistema y administración',
    subgrupos: [
      { id: 'sistema-panel', label: 'Panel', items: [modulo('Dashboard', '/', 'gauge-high')] },
      { id: 'sistema-seguridad', label: 'Seguridad y control', items: [
        modulo('Usuarios', '/usuarios', 'users'),
        modulo('Roles y permisos', '/usuarios/roles', 'shield-halved'),
        modulo('Auditoría', '/auditoria', 'magnifying-glass'),
      ] },
      { id: 'sistema-contenidos', label: 'Contenidos', items: [
        modulo('CMS', '/cms', 'pen-to-square'),
        modulo('Menús', '/contenido/menus', 'bars-staggered'),
        modulo('Portal Ciudadano', '/portal', 'display'),
        modulo('Transparencia', '/transparencia', 'landmark'),
      ] },
      { id: 'sistema-operacion', label: 'Operación', items: [
        modulo('Reportes', '/reportes', 'chart-line'),
        modulo('Motor de asignación', '/asignacion', 'sliders'),
        modulo('Configuración', '/configuracion', 'gear'),
      ] },
      { id: 'sistema-ciudadano', label: 'Servicios al ciudadano', items: [
        modulo('Sede Electrónica', '/sede', 'globe'),
        modulo('Carpeta Ciudadana', '/carpeta', 'briefcase'),
        modulo('Autenticación Digital', '/autenticacion', 'key'),
      ] },
      { id: 'sistema-documental', label: 'Gestión documental', items: [modulo('Gestión Documental', '/gestion-documental', 'folder-open')] },
      { id: 'sistema-integraciones', label: 'Integraciones', items: [
        modulo('Interoperabilidad SIGMI', '/sigmi', 'link'),
        modulo('Conectores externos', '/integraciones', 'plug'),
      ] },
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
  grupo.subgrupos.flatMap((subgrupo) =>
    subgrupo.items
      .filter((item) => item.enConstruccion === true)
      .map((item) => ({ ruta: item.ruta, titulo: item.label, seccion: grupo.label })),
  ),
)
