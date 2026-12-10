/**
 * API simulada para la puerta de diseño (`tests/diseno.mjs`).
 *
 * **Por qué existe.** La puerta de diseño levanta su propio servidor del sitio,
 * pero le apuntaba a la API del entorno de pruebas por Internet. Desde un
 * ejecutor de GitHub esa llamada la desafía Cloudflare (`cf-mitigated: challenge`,
 * HTTP 403: el paso «Sondear el entorno desde el ejecutor» de `despliegue.yml` lo
 * muestra), así que la página de la política de cookies —que responde 503 a
 * propósito cuando su API no contesta— fallaba siempre, y el flujo lo despachaba
 * como «no concluyente». Una prueba que depende de que un tercero la deje pasar no
 * mide el diseño: mide ese permiso.
 *
 * **Qué hace.** Un servidor HTTP local, en un puerto libre, que contesta las rutas
 * de la API que esta puerta consume y nada más. El sitio lo alcanza por el
 * canal interno que ya usa en producción (`NUXT_API_INTERNA`, ADR-0018): el
 * navegador pide `/api/v1/...` al propio sitio y este lo reenvía aquí. No toca
 * Cloudflare, ni el entorno de pruebas, ni la red.
 *
 * **Qué NO hace, a propósito.**
 *   - No inventa contenido institucional (AGENTS.md §7). Los textos son de prueba
 *     y lo dicen. La puerta mide estructura —foco, tamaños, contraste, estados—,
 *     no el contenido que apruebe la Entidad.
 *   - No oculta lo que no conoce. Cualquier ruta que el sitio pida y no esté aquí
 *     responde 404 con el sobre real de la API **y queda registrada**:
 *     `rutasDesconocidas()` la devuelve y la puerta falla con la lista. Así, si una
 *     página nueva empieza a necesitar un dato, el simulador no se queda
 *     silenciosamente corto.
 *   - Sólo GET y HEAD, como el canal interno.
 */
import { createServer } from 'node:http'

/** El sobre común de la API (`ApiEnvelope` en `contract/openapi.yaml`). */
const sobre = (data, extra = {}) => ({ success: true, message: null, data, errors: null, ...extra })

/**
 * `GET /identidad/footer`. Sin redes: el pie usa entonces su respaldo, que es lo
 * mismo que hace cuando la API no responde. La puerta no comprueba las redes de
 * la Entidad sino que el pie exista y cumpla (CAG-05, CAG-12).
 */
const pie = () => sobre({ redes: [] })

/**
 * `GET /identidad/menu` y `GET /identidad/sitemap` (F2, menú administrable). Vacíos,
 * con la forma de lista del contrato (`MenuItem[]`, `SitemapItem[]`).
 *
 * Vacío es deliberado y no inventa un solo ítem: la cabecera usa entonces su menú
 * estático (`menuDesdeApi` devuelve null con una lista vacía) y el mapa del sitio
 * las páginas propias, que es lo mismo que veía la puerta cuando la ruta daba 404.
 * La puerta mide estructura, no el menú que apruebe la Entidad. Lo que se
 * comprueba aquí es que el sitio no pida nada que el simulador desconozca.
 */
const menu = () => sobre([])
const mapaDelSitio = () => sobre([])

/**
 * `GET /tramites`. Catálogo vacío pero con la forma paginada del contrato
 * (`PageMeta`): es el estado en que el entorno de pruebas se ha medido, y el que
 * ejercita el estado «sin resultados» sin inventar un solo trámite.
 */
const tramites = (consulta) => {
  const porPagina = Number.parseInt(consulta.get('per_page') ?? '', 10)
  return sobre([], {
    meta: {
      current_page: 1,
      from: null,
      last_page: 1,
      path: '/api/v1/tramites',
      per_page: Number.isInteger(porPagina) && porPagina > 0 ? porPagina : 12,
      to: null,
      total: 0,
    },
    links: { first: null, last: null, prev: null, next: null },
  })
}

/**
 * `GET /noticias`. Sin noticias, con la forma paginada del contrato: es el estado
 * del entorno hasta que la Entidad publique la primera (CT-01), y ejercita la
 * portada y `/noticias` sin inventar una sola.
 */
const noticias = (consulta) => {
  const porPagina = Number.parseInt(consulta.get('per_page') ?? '', 10)
  return sobre([], {
    meta: {
      current_page: 1,
      from: null,
      last_page: 1,
      path: '/api/v1/noticias',
      per_page: Number.isInteger(porPagina) && porPagina > 0 ? porPagina : 6,
      to: null,
      total: 0,
    },
    links: { first: null, last: null, prev: null, next: null },
  })
}

/**
 * `GET /banners`. Sin diapositivas publicadas: es el estado del entorno hasta que la Entidad cargue
 * la primera desde el panel, y ejercita el respaldo de la portada (las diapositivas por defecto)
 * sin inventar un banner.
 */
const banners = () => sobre([])

/**
 * `GET /politicas`. La lista de políticas publicadas (`PoliticaResumen[]` en el contrato). Vacía
 * a propósito: el sitio la usa para añadir las políticas PROPIAS de la Entidad a las cinco
 * obligatorias (`usePoliticasPropias`), y inventar una sería contenido institucional (AGENTS.md
 * §7). Vacía es una respuesta válida y deja el sitio como estaba cuando esta ruta no
 * respondía —solo las cinco—, así que la línea base de la puerta visual no cambia.
 */
const politicas = () => sobre([])

/**
 * `GET /politicas/uso-de-cookies`. Una política válida para el contrato (slug,
 * nombre y versión entera ≥ 1, que es lo que exige `politicaDesdeApi`) con un
 * texto que declara ser de prueba.
 */
const politicaDeCookies = () =>
  sobre({
    id: 0,
    type: 'politica',
    slug: 'uso-de-cookies',
    nombre: 'Uso de cookies',
    version: 1,
    vigente_desde: null,
    acto: { tipo: null, numero: null, fecha: null },
    es_ejemplo: true,
    documento_oficial: null,
    actualizada_en: null,
    secciones: [
      {
        id: 'prueba',
        titulo: 'Texto de prueba',
        parrafos: ['Texto de la puerta de diseño. No es contenido de la Entidad.'],
      },
    ],
  })

/**
 * Una respuesta con estado y cabeceras propios. Los manejadores devuelven el
 * cuerpo a secas (200) o, para simular un fallo, una `Respuesta`.
 */
class Respuesta {
  constructor(estado, cuerpo, cabeceras = {}) {
    this.estado = estado
    this.cuerpo = cuerpo
    this.cabeceras = cabeceras
  }
}

/**
 * Contenido de prueba de la búsqueda (T-22). **No es contenido de la Entidad**: 23
 * trámites y 2 políticas que se llaman «de prueba» y lo dicen en el extracto. Dan
 * lo que las pruebas de navegador necesitan —varias páginas, dos tipos, una fecha—
 * sin inventar un solo trámite real. Cualquier término que no sea «prueba» (o una
 * parte de sus títulos) no encuentra nada, que es el estado «sin resultados».
 */
const EXTRACTO_DE_PRUEBA = 'Texto de la puerta de pruebas. No es contenido de la Entidad.'
const CONTENIDO_DE_PRUEBA = [
  ...Array.from({ length: 23 }, (_sinUso, i) => ({
    id: i + 1,
    titulo: `Trámite de prueba ${String(i + 1).padStart(2, '0')}`,
    categoria: 'Trámite',
    tipo_recurso: 'tramite',
    url: `/tramites/tramite-de-prueba-${String(i + 1).padStart(2, '0')}`,
    fecha: '2026-03-14',
  })),
  ...['a', 'b'].map((letra, i) => ({
    id: 100 + i,
    titulo: `Política de prueba ${letra.toUpperCase()}`,
    categoria: 'Política',
    tipo_recurso: 'politica',
    url: `/politicas/politica-de-prueba-${letra}`,
    fecha: '2026-01-01',
  })),
]

const sinTildes = (texto) =>
  texto
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')

/**
 * Términos que provocan un fallo, para ejercitar los estados de error:
 *   `error-servidor`     → 500
 *   `limite-peticiones`  → 429 con `Retry-After: 7`
 */
function fallosDeBusqueda(q) {
  if (q === 'error-servidor') {
    return new Respuesta(500, { success: false, message: 'Error simulado.', data: null, errors: null })
  }
  if (q === 'limite-peticiones') {
    return new Respuesta(
      429,
      { success: false, message: 'Demasiadas solicitudes.', data: null, errors: null },
      { 'retry-after': '7' },
    )
  }
  return null
}

const coincidencias = (q, tipo) =>
  CONTENIDO_DE_PRUEBA.filter(
    (c) => (tipo === null || c.tipo_recurso === tipo) && sinTildes(c.titulo).includes(sinTildes(q)),
  )

/** `GET /buscar`: pertinencia fija (el orden de la lista), paginado y filtrable por tipo. */
const resultadosDeBusqueda = (consulta) => {
  const q = (consulta.get('q') ?? '').trim()
  const fallo = fallosDeBusqueda(q)
  if (fallo) return fallo
  if (q.length < 3 || q.length > 120) {
    return new Respuesta(422, {
      success: false,
      message: 'Datos no válidos.',
      data: null,
      errors: { q: [q.length < 3 ? 'Mínimo 3 caracteres.' : 'Máximo 120 caracteres.'] },
    })
  }

  const tipo = consulta.get('tipo')
  const porPagina = Math.max(1, Number.parseInt(consulta.get('per_page') ?? '', 10) || 10)
  const pagina = Math.max(1, Number.parseInt(consulta.get('page') ?? '', 10) || 1)
  const todas = coincidencias(q, tipo === 'tramite' || tipo === 'politica' ? tipo : null)
  const desde = (pagina - 1) * porPagina
  const pedidas = todas.slice(desde, desde + porPagina)
  const ultima = Math.max(1, Math.ceil(todas.length / porPagina))

  return sobre(
    pedidas.map((c, i) => ({
      id: c.id,
      type: 'resultados-busqueda',
      titulo: c.titulo,
      categoria: c.categoria,
      tipo_recurso: c.tipo_recurso,
      extracto: EXTRACTO_DE_PRUEBA,
      fecha: c.fecha,
      autor: null,
      miniatura: null,
      url: c.url,
      score: Number((1 - (desde + i) / 100).toFixed(2)),
    })),
    {
      meta: {
        current_page: pagina,
        from: pedidas.length > 0 ? desde + 1 : null,
        last_page: ultima,
        path: '/api/v1/buscar',
        per_page: porPagina,
        to: pedidas.length > 0 ? desde + pedidas.length : null,
        total: todas.length,
      },
      links: { first: null, last: null, prev: null, next: null },
    },
  )
}

/** `GET /busqueda/sugerencias`: las primeras coincidencias, hasta `limite` (6 por defecto). */
const sugerenciasDeBusqueda = (consulta) => {
  const q = (consulta.get('q') ?? '').trim()
  const fallo = fallosDeBusqueda(q)
  if (fallo) return fallo
  if (q.length < 3 || q.length > 120) {
    return new Respuesta(422, { success: false, message: 'Datos no válidos.', data: null, errors: { q: ['No válido.'] } })
  }
  const limite = Math.min(10, Math.max(1, Number.parseInt(consulta.get('limite') ?? '', 10) || 6))
  return sobre(
    coincidencias(q, null)
      .slice(0, limite)
      .map((c, i) => ({
        id: c.id,
        type: 'sugerencias-busqueda',
        titulo: c.titulo,
        categoria: c.categoria,
        tipo_recurso: c.tipo_recurso,
        url: c.url,
        score: Number((1 - i / 100).toFixed(2)),
      })),
  )
}


/**
 * `GET /entidad`, `/dependencias`, `/sedes` y `/contactos` (Fase 1).
 *
 * El sitio lee de aquí la cabecera, la página de atención, la declaración de accesibilidad
 * y el selector del formulario de petición. Son datos de prueba y lo dicen: la puerta mide
 * estructura, no contenido institucional.
 */
const contacto = (codigo, valor, canal) => ({
  id: 1,
  uuid: '00000000-0000-4000-8000-000000000001',
  tipo: { id: 1, codigo, nombre: codigo === 'correo' ? 'Correo electrónico' : 'Teléfono' },
  valor,
  prefijo_pais: null,
  canal,
  sede_id: 1,
  dependencia_id: null,
})

const sede = () => ({
  id: 1,
  uuid: '00000000-0000-4000-8000-000000000002',
  nombre: 'Sede de prueba',
  direccion: 'Calle de prueba 1',
  departamento: 'Departamento de prueba',
  municipio: 'Municipio de prueba',
  telefono: null,
  correo: null,
  es_principal: true,
  horarios: [{ dia_semana: 1, hora_inicio: '08:00', hora_fin: '12:00' }],
})

const entidad = () => sobre({
  id: 1,
  uuid: '00000000-0000-4000-8000-000000000003',
  type: 'entidad',
  nombre: 'Entidad de prueba',
  sigla: 'EP',
  nit: '000.000.000-0',
  direccion: 'Calle de prueba 1',
  municipio: 'Municipio de prueba',
  departamento: 'Departamento de prueba',
  pais: 'Colombia',
  telefono: '(+00) 000 000 0000',
  linea_atencion: '(+00) 000 000 0001',
  linea_gratuita: '000 000 0000',
  linea_anticorrupcion: '(+00) 000 000 0002',
  correo_atencion: 'atencion@ejemplo.test',
  correo_notificaciones_judiciales: 'notificaciones@ejemplo.test',
  horario: 'Lunes a viernes de 8:00 a 12:00',
  codigo_postal: '000000',
  dominio: 'https://ejemplo.test',
  logo: '/logo-entidad.png',
  mision: 'Misión de prueba.',
  vision: 'Visión de prueba.',
  redes: [],
  politicas: [],
  datos_por_confirmar: [],
  contactos: [
    contacto('telefono', '(+00) 000 000 0000', 'conmutador'),
    contacto('correo', 'atencion@ejemplo.test', 'atencion'),
  ],
  sedes: [sede()],
  dependencias: [],
})

const dependencias = () => sobre([
  {
    id: 1,
    uuid: '00000000-0000-4000-8000-000000000004',
    nombre: 'Dependencia de prueba',
    codigo: null,
    nivel_jerarquia: 1,
    padre_id: null,
    correo: null,
    extension: null,
  },
])

const sedes = () => sobre([sede()])

const contactos = () => sobre([
  contacto('telefono', '(+00) 000 000 0000', 'conmutador'),
  contacto('correo', 'atencion@ejemplo.test', 'atencion'),
])

/**
 * `GET /cms/principal/paginas/{slug}` (F7.4b). La ruta comodín del sitio pregunta al CMS por CUALQUIER dirección
 * desconocida antes de responder 404; el simulador solo publica la declaración de accesibilidad y los canales de atención,
 * y a lo demás contesta como la API real a un slug que no existe: 404 con el sobre real. Se atiende (no cuenta como ruta desconocida).
 */
const PREFIJO_PAGINA_CMS = '/api/v1/cms/principal/paginas/'
const bloqueSimulado = (tipo, contenido) => ({ tipo, orden: 0, visible: true, clase_css: null, ancla: null, contenido })
/** La declaración de accesibilidad vive en el CMS: se simula con texto de prueba para medir su estructura. */
const PAGINA_DE_ACCESIBILIDAD = {
  slug: 'accesibilidad',
  titulo: 'Declaración de accesibilidad',
  resumen: null,
  seo: {},
  regiones: {
    principal: [
      bloqueSimulado('texto_rico', { html: '<p>Sede de prueba de {entidad.nombre}.</p><h2>Declaración de conformidad</h2>' }),
      bloqueSimulado('tabla', { leyenda: 'Elementos de la declaración de conformidad', columnas: ['Elemento', 'Estado'], filas: [['Entidad responsable', 'Completo. NIT {entidad.nit}'], ['Fecha de próxima revisión (máximo 12 meses)', 'Pendiente de auditoría.']], encabezado_de_fila: true, ordenable: false }),
      bloqueSimulado('aviso', { tipo_aviso: 'informacion', mensaje: 'Texto de prueba.' }),
      bloqueSimulado('texto_rico', { html: '<h2>Cómo reportar una barrera de accesibilidad</h2><h3>Canales de contacto</h3>' }),
      bloqueSimulado('criterios_accesibilidad', {}),
      bloqueSimulado('contactos_entidad', {}),
      bloqueSimulado('enlace', { etiqueta: 'Canales de atención y sedes', url: '/atencion' }),
    ],
  },
}
/** Los canales de atención viven en el CMS: se simulan con su estructura y los datos de la entidad como variables. */
const enlaceSimulado = (etiqueta, url, descripcion = null) => bloqueSimulado('enlace', { tipo_enlace: 'interno', etiqueta, url, descripcion })
const PAGINA_DE_ATENCION = {
  slug: 'atencion',
  titulo: 'Canales de atención y sedes',
  resumen: null,
  seo: {},
  regiones: {
    principal: [
      bloqueSimulado('texto_rico', { html: '<p>Canales de prueba de la <strong>{entidad.nombre}</strong>.</p>' }),
      enlaceSimulado('Directorio de dependencias', '/dependencias'),
      bloqueSimulado('texto_rico', { html: '<h2>Sede principal</h2>' }),
      bloqueSimulado('tabla', { leyenda: 'Datos de la sede principal', columnas: ['Dato', 'Valor'], filas: [['Dirección', '{entidad.direccion}'], ['Código postal', '{entidad.codigo_postal}'], ['Horario de atención', '{entidad.horario}']], encabezado_de_fila: true, ordenable: false }),
      bloqueSimulado('texto_rico', { html: '<h2>Teléfonos y correos electrónicos</h2>' }),
      bloqueSimulado('contactos_entidad', {}),
      bloqueSimulado('texto_rico', { html: '<h2>Servicios en línea</h2>' }),
      enlaceSimulado('PQRSD', '/pqrsd', 'Descripción de prueba de un servicio en línea.'),
      enlaceSimulado('Volver a la portada', '/'),
    ],
  },
}
const PAGINAS_DEL_CMS = new Map([PAGINA_DE_ACCESIBILIDAD, PAGINA_DE_ATENCION].map((pagina) => [pagina.slug, pagina]))
const paginaDelCms = (slug) =>
  PAGINAS_DEL_CMS.has(slug)
    ? new Respuesta(200, { success: true, message: '', data: PAGINAS_DEL_CMS.get(slug), errors: null })
    : new Respuesta(404, { success: false, message: 'Recurso no encontrado.', data: null, errors: null })

/** `GET /accesibilidad/evaluacion`: un criterio evaluado y dos sin evaluar, sin certificado (datos de prueba). */
const evaluacionDeAccesibilidad = () => ({
  resumen: { total: 3, evaluados: 1, cumplen: 1, no_cumplen: 0, ultima_evaluacion: '2026-12-01' },
  criterios: [
    { codigo: 'CC1', nombre: 'Alternativa texto', es_obligatorio: true, estado: 'cumple', nivel_conformidad: 'AA', evaluado_en: '2026-12-01', evidencia: { titulo: 'Documento de prueba', url: '/api/v1/transparencia/documentos/prueba/archivo' } },
    { codigo: 'CC2', nombre: 'Videos', es_obligatorio: true, estado: 'sin_evaluar', nivel_conformidad: null, evaluado_en: null },
    { codigo: 'CC3', nombre: 'Guion', es_obligatorio: true, estado: 'sin_evaluar', nivel_conformidad: null, evaluado_en: null },
  ],
  certificado: null,
})

/** Ruta → manejador. La clave es la ruta exacta, sin la consulta. */
const RUTAS = new Map([
  ['/api/v1/entidad', entidad],
  ['/api/v1/accesibilidad/evaluacion', evaluacionDeAccesibilidad],
  ['/api/v1/dependencias', dependencias],
  ['/api/v1/sedes', sedes],
  ['/api/v1/contactos', contactos],
  ['/api/v1/identidad/footer', pie],
  ['/api/v1/identidad/menu', menu],
  ['/api/v1/identidad/sitemap', mapaDelSitio],
  ['/api/v1/buscar', resultadosDeBusqueda],
  ['/api/v1/busqueda/sugerencias', sugerenciasDeBusqueda],
  ['/api/v1/tramites', tramites],
  ['/api/v1/noticias', noticias],
  ['/api/v1/banners', banners],
  ['/api/v1/politicas', politicas],
  ['/api/v1/politicas/uso-de-cookies', politicaDeCookies],
])

/**
 * Arranca el simulador en un puerto libre de 127.0.0.1.
 *
 * @returns {Promise<{
 *   url: string,
 *   cerrar: () => Promise<void>,
 *   rutasDesconocidas: () => string[],
 *   rutasAtendidas: () => string[],
 * }>} `url` es la base que va en `NUXT_API_INTERNA`.
 */
export async function iniciarApiSimulada() {
  /** @type {Set<string>} */
  const desconocidas = new Set()
  /** @type {Set<string>} */
  const atendidas = new Set()

  const servidor = createServer((peticion, respuesta) => {
    const destino = new URL(peticion.url ?? '/', 'http://simulada.local')
    const clave = `${peticion.method} ${destino.pathname}`
    const cabeceras = { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store' }

    if (peticion.method !== 'GET' && peticion.method !== 'HEAD') {
      desconocidas.add(clave)
      respuesta.writeHead(405, { ...cabeceras, allow: 'GET, HEAD' })
      respuesta.end(JSON.stringify({ success: false, message: 'Método no permitido.', data: null, errors: null }))
      return
    }

    const manejador = destino.pathname.startsWith(PREFIJO_PAGINA_CMS)
      ? () => paginaDelCms(destino.pathname.slice(PREFIJO_PAGINA_CMS.length))
      : RUTAS.get(destino.pathname)
    if (manejador === undefined) {
      desconocidas.add(clave)
      respuesta.writeHead(404, cabeceras)
      respuesta.end(JSON.stringify({ success: false, message: 'Recurso no encontrado.', data: null, errors: null }))
      return
    }

    atendidas.add(clave)
    const resultado = manejador(destino.searchParams)
    const { estado, cuerpo, extra } =
      resultado instanceof Respuesta
        ? { estado: resultado.estado, cuerpo: resultado.cuerpo, extra: resultado.cabeceras }
        : { estado: 200, cuerpo: resultado, extra: {} }
    respuesta.writeHead(estado, { ...cabeceras, ...extra })
    respuesta.end(peticion.method === 'HEAD' ? undefined : JSON.stringify(cuerpo))
  })

  await new Promise((resolver, rechazar) => {
    servidor.once('error', rechazar)
    // Puerto 0: el sistema asigna uno libre, así que dos ejecuciones a la vez (los
    // cuatro motores del CI comparten máquina en local) no se pisan.
    servidor.listen(0, '127.0.0.1', resolver)
  })

  const { port } = /** @type {import('node:net').AddressInfo} */ (servidor.address())

  return {
    url: `http://127.0.0.1:${port}`,
    rutasDesconocidas: () => [...desconocidas].sort(),
    rutasAtendidas: () => [...atendidas].sort(),
    cerrar: () =>
      new Promise((resolver) => {
        // Las conexiones abiertas del servidor del sitio (keep-alive) no deben
        // retener el cierre.
        servidor.closeAllConnections?.()
        servidor.close(() => resolver(undefined))
      }),
  }
}
