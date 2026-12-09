/**
 * Núcleo del respaldo de la API (T9.2, D-0C.4).
 *
 * Si la API no contesta (red caída, tiempo agotado, 5xx), la sede sigue mostrando la **última
 * respuesta válida** de las lecturas públicas. Nada más: un 404, un 410 o un 429 son respuestas de
 * la API y se pasan tal cual, y lo que sea de una persona (cookies, `no-store`, URLs firmadas) no se
 * guarda nunca.
 *
 * Es lógica pura, como `canal-interno.ts`: no importa Nitro ni Redis. El almacén (T9.3), el
 * transporte y el reloj se inyectan, así que cada regla se prueba sin servidor. La integración en
 * `[...path].ts` es T9.4.
 */

/** Cuánto vive un respaldo: pasado esto no se sirve, aunque el almacén aún lo tenga. */
export const EDAD_MAXIMA_MS = 24 * 60 * 60 * 1000
/**
 * A los 4 s sin respuesta se busca la copia: si existe se sirve; si no, se sigue esperando a la API.
 * El corte de 4 s solo sirve cuando hay algo que mostrar (H31, revisada el 2026-11-25).
 */
export const TIEMPO_COPIA_MS = 4000
/**
 * Plazo de la petición a la API: el mismo que tenía el proxy antes del respaldo. La petición NO se
 * cancela a los 4 s: si llega después y es válida se guarda como copia nueva, y si no hay copia es
 * la respuesta que se entrega.
 */
export const TIEMPO_MAXIMO_MS = 20_000
/**
 * Tras servir una copia porque la API tardó más de `TIEMPO_COPIA_MS`, las lecturas que tengan copia
 * durante este lapso la sirven sin volver a esperar esos 4 s: una página lee varias rutas una tras
 * otra y, con la API colgada, cada una sumaba su espera (la portada, 16 s). Se cierra antes si la
 * API contesta (no 5xx ni 429): señal de que ya no está colgada. Contrapartida: durante el lapso
 * se sirve la copia aunque la API ya hubiera contestado a esa ruta, con la edad que ella tenga.
 */
export const VENTANA_LENTITUD_MS = 30_000
/** Fallos seguidos que abren el cortocircuito. */
export const FALLOS_PARA_ABRIR = 3
/** Cuánto sirve el respaldo sin llamar a la API antes de probar con una petición. */
export const PAUSA_CIRCUITO_MS = 30_000
/** Una misma clave se escribe como mucho una vez en este intervalo: no un `SET` por visita. */
export const INTERVALO_ESCRITURA_MS = 10_000
/** Tope de claves recordadas para el límite anterior; pasado esto se olvida todo (solo cuesta una escritura de más). */
const CLAVES_RECORDADAS_MAX = 5000
/** Tope del cuerpo guardado: una lista enorme no debe llenar el almacén. */
export const TOPE_BYTES = 1024 * 1024
const PAGINA_MAXIMA = 10_000

/** Lo que el almacén guarda por clave. */
export interface EntradaRespaldo {
  cuerpo: string
  tipo: string
  guardadoEn: number
}

/** El almacén (Redis en T9.3). Cualquier fallo suyo se trata como «no hay respaldo». */
export interface Almacen {
  leer(clave: string): Promise<EntradaRespaldo | null>
  guardar(clave: string, entrada: EntradaRespaldo, ttlSegundos: number): Promise<void>
}

/** La respuesta de la API ya leída. El núcleo no depende de cómo vengan escritos los nombres. */
export interface RespuestaApi {
  estado: number
  cabeceras: Record<string, string | undefined>
  cuerpo: string
}

export type Traer = (
  ruta: string,
  query: Record<string, string>,
  cabeceras: Record<string, string>,
  tiempoMs: number,
) => Promise<RespuestaApi>

export type MotivoRespaldo = 'red' | 'tiempo' | '5xx' | 'circuito'

export interface Resultado {
  origen: 'api' | 'respaldo'
  estado: number
  tipo: string
  cuerpo: string
  /** Solo con origen «respaldo»: cuánto hace que se guardó. */
  edadMs?: number
  /** Solo con origen «respaldo»: por qué no se usó la API (para el registro). */
  motivo?: MotivoRespaldo
  /**
   * Solo con origen «api»: el `Retry-After` de la respuesta, si lo trajo (lo pone nginx en un 429 y
   * el sitio lo muestra en la búsqueda). Es la única cabecera de la API que se conserva: el resto
   * no cambia lo que ve la persona.
   */
  retryAfter?: string
}

export interface PeticionRespaldable {
  ruta: string
  query: Record<string, string>
  cabeceras: Record<string, string>
  /** El `Host` por el que llegó el visitante. */
  anfitrion: string
}

export interface OpcionesRespaldo {
  almacen: Almacen
  traer: Traer
  ahora: () => number
  /** El dominio configurado (`SEDE_DOMINIO`): solo se guarda lo pedido por él (H34). */
  dominio: string
  topeBytes?: number
}

const ESPACIO = '[a-z0-9][a-z0-9-]{0,199}'
/** El enum cerrado que valida el backend (`in:tramites,opa,consultas`): acota las claves posibles. */
const TIPOS_DE_TRAMITE = new Set(['tramites', 'opa', 'consultas'])
const RUTAS_LISTA = new Set(['/tramites', '/noticias', '/politicas'])
/** Páginas publicadas del CMS del sitio principal; solo en el idioma que el sitio pide, para acotar las claves. */
const PAGINA_DEL_CMS = new RegExp(`^/cms/principal/paginas/${ESPACIO}$`)
const IDIOMA_DEL_CMS = 'es-CO'
/** Con estas respuestas la página ya no está en esa dirección y su copia no puede volver a mostrarse. */
const ESTADOS_QUE_RETIRAN_LA_COPIA = new Set([301, 410])
const RUTAS_SIN_PARAMETROS = [
  /^\/identidad\/footer$/,
  /^\/banners$/,
  /^\/entidad$/,
  /^\/accesibilidad\/evaluacion$/,
  new RegExp(`^/(?:tramites|noticias|politicas)/${ESPACIO}$`),
]

function enteroEnRango(valor: unknown, maximo: number): number | null {
  if (typeof valor !== 'string' || !/^[1-9]\d{0,5}$/.test(valor)) return null
  const n = Number(valor)
  return n <= maximo ? n : null
}

/**
 * La clave del respaldo, o `null` si la lectura no se respalda. Solo lecturas públicas de la lista
 * blanca, sin filtros ni búsqueda (H32) y con `page` y `per_page` acotados (B7). El orden de los
 * parámetros no cambia la clave. El prefijo `sitio:` es el que permite el ACL de Redis (T9.3).
 */
export function claveDeRespaldo(ruta: string, query: Record<string, string>): string | null {
  const nombres = Object.keys(query)
  let permitidos: string[]
  if (ruta === '/tramites') permitidos = ['page', 'per_page', 'type']
  else if (RUTAS_LISTA.has(ruta)) permitidos = ['page', 'per_page']
  else if (RUTAS_SIN_PARAMETROS.some(r => r.test(ruta))) permitidos = []
  else if (PAGINA_DEL_CMS.test(ruta)) permitidos = ['idioma']
  else return null

  if (nombres.some(n => !permitidos.includes(n))) return null
  if (query.page !== undefined && enteroEnRango(query.page, PAGINA_MAXIMA) === null) return null
  if (query.per_page !== undefined && enteroEnRango(query.per_page, 100) === null) return null
  if (query.type !== undefined && !TIPOS_DE_TRAMITE.has(query.type)) return null
  if (query.idioma !== undefined && query.idioma !== IDIOMA_DEL_CMS) return null

  const parametros = nombres.sort().map(n => `${n}=${query[n]}`).join('&')
  return `sitio:respaldo:${ruta}${parametros ? `?${parametros}` : ''}`
}

const CABECERAS_PERSONALES = new Set(['cookie', 'authorization', 'proxy-authorization'])

/** La petición respaldable sale sin credenciales: su respuesta es la misma para cualquiera (H33). */
function cabecerasSinCredenciales(cabeceras: Record<string, string>): Record<string, string> {
  const salida: Record<string, string> = {}
  for (const [nombre, valor] of Object.entries(cabeceras)) {
    if (!CABECERAS_PERSONALES.has(nombre.toLowerCase())) salida[nombre] = valor
  }
  return salida
}

function anfitrionLimpio(valor: string): string {
  return valor.trim().toLowerCase().replace(/:\d+$/, '')
}

const URL_FIRMADA = /[?&;](?:signature|expires|x-amz-signature|x-amz-expires)=/i

function ultimaPagina(cuerpo: string): number | null {
  try {
    const ultima = (JSON.parse(cuerpo) as { meta?: { last_page?: unknown } })?.meta?.last_page
    return typeof ultima === 'number' && Number.isFinite(ultima) ? ultima : null
  } catch {
    return null
  }
}

function cabecera(respuesta: RespuestaApi, nombre: string): string | undefined {
  for (const [clave, valor] of Object.entries(respuesta.cabeceras)) {
    if (clave.toLowerCase() === nombre) return valor
  }
  return undefined
}

/**
 * Si la respuesta es la propia API diciendo que la página se retiró (410) o cambió de dirección (301). Un 404 no cuenta:
 * la API lo da también con el CMS vacío o a medio migrar, y borrar la copia entonces la quitaría justo antes de necesitarla.
 */
function retiraLaPagina(respuesta: RespuestaApi): boolean {
  if (!ESTADOS_QUE_RETIRAN_LA_COPIA.has(respuesta.estado)) return false
  try {
    const sobre = JSON.parse(respuesta.cuerpo) as { success?: unknown; data?: { slug_canonico?: unknown } | null } | null
    return respuesta.estado === 301 ? typeof sobre?.data?.slug_canonico === 'string' : sobre?.success === false
  } catch {
    return false
  }
}

function sePuedeGuardar(
  peticion: PeticionRespaldable,
  respuesta: RespuestaApi,
  opciones: OpcionesRespaldo,
): boolean {
  if (respuesta.estado !== 200) return false
  if (cabecera(respuesta, 'set-cookie') !== undefined) return false
  // `private` NO bloquea: la petición sale sin cookie ni authorization, así que su respuesta no es de
  // una persona, y Laravel lo pone por defecto («no-cache, private»). Un `no-store` explícito sí.
  if (/\bno-store\b/i.test(cabecera(respuesta, 'cache-control') ?? '')) return false
  if (anfitrionLimpio(peticion.anfitrion) !== anfitrionLimpio(opciones.dominio)) return false
  if (new TextEncoder().encode(respuesta.cuerpo).length > (opciones.topeBytes ?? TOPE_BYTES)) return false
  if (URL_FIRMADA.test(respuesta.cuerpo)) return false

  // Una página fuera del rango real no se guarda: no hay respaldo útil de lo que no existe.
  const pagina = enteroEnRango(peticion.query.page, PAGINA_MAXIMA)
  if (pagina !== null && pagina > 1) {
    const ultima = ultimaPagina(respuesta.cuerpo)
    if (ultima === null || pagina > ultima) return false
  }
  return true
}

function motivoDeExcepcion(fallo: unknown): MotivoRespaldo {
  const nombre = (fallo as { name?: unknown } | null)?.name
  return nombre === 'TimeoutError' || nombre === 'AbortError' ? 'tiempo' : 'red'
}

/** Cómo terminó la llamada a la API: una respuesta o un fallo (red, plazo agotado). */
interface Desenlace {
  respuesta?: RespuestaApi
  fallo?: unknown
}

const LENTO = Symbol('lento')

/** Espera `fin` hasta `ms`; devuelve `LENTO` si no terminó (sin dejar el temporizador colgado). */
async function esperarHasta(fin: Promise<Desenlace>, ms: number): Promise<Desenlace | typeof LENTO> {
  let temporizador: ReturnType<typeof setTimeout> | undefined
  const plazo = new Promise<typeof LENTO>((resolver) => { temporizador = setTimeout(() => resolver(LENTO), ms) })
  try {
    return await Promise.race([fin, plazo])
  } finally {
    clearTimeout(temporizador)
  }
}

export function crearRespaldo(opciones: OpcionesRespaldo) {
  const { almacen, traer, ahora } = opciones
  let fallosSeguidos = 0
  let abiertoHasta = 0
  let probando = false
  let lentoHasta = 0
  const ultimaEscritura = new Map<string, number>()
  const escrituras = new Set<Promise<void>>()
  const ultimaPorClave = new Map<string, Promise<void>>()

  /** Escribe en el orden en que se pidió para cada clave: un retiro lento no puede pisar una copia posterior. */
  function encolar(clave: string, tarea: () => Promise<void>): void {
    const anterior = ultimaPorClave.get(clave)
    const escritura = anterior === undefined ? tarea() : anterior.then(tarea)
    ultimaPorClave.set(clave, escritura)
    escrituras.add(escritura)
    void escritura.finally(() => {
      escrituras.delete(escritura)
      if (ultimaPorClave.get(clave) === escritura) ultimaPorClave.delete(clave)
    })
  }

  async function leerRespaldo(clave: string): Promise<EntradaRespaldo | null> {
    try {
      const entrada = await almacen.leer(clave)
      if (entrada === null || entrada.cuerpo === '') return null
      return ahora() - entrada.guardadoEn <= EDAD_MAXIMA_MS ? entrada : null
    } catch {
      return null
    }
  }

  function deLaApi(respuesta: RespuestaApi): Resultado {
    const retryAfter = cabecera(respuesta, 'retry-after')
    return {
      origen: 'api',
      estado: respuesta.estado,
      tipo: cabecera(respuesta, 'content-type') ?? '',
      cuerpo: respuesta.cuerpo,
      ...(retryAfter !== undefined ? { retryAfter } : {}),
    }
  }

  function comoRespaldo(entrada: EntradaRespaldo, motivo: MotivoRespaldo): Resultado {
    return { origen: 'respaldo', estado: 200, tipo: entrada.tipo, cuerpo: entrada.cuerpo, edadMs: ahora() - entrada.guardadoEn, motivo }
  }

  /**
   * La escritura no se espera: un almacén lento o congelado no debe demorar la página. Y se limita
   * por clave, porque cada visita a una página sana produciría un `SET`.
   */
  function guardarEnSegundoPlano(clave: string, entrada: EntradaRespaldo): void {
    const t = ahora()
    const antes = ultimaEscritura.get(clave)
    if (antes !== undefined && t - antes < INTERVALO_ESCRITURA_MS) return
    if (ultimaEscritura.size >= CLAVES_RECORDADAS_MAX) ultimaEscritura.clear()
    ultimaEscritura.set(clave, t)

    encolar(clave, async () => {
      try {
        await almacen.guardar(clave, entrada, EDAD_MAXIMA_MS / 1000)
      } catch {
        // El almacén es una ayuda: si falla, la respuesta ya salió, y la próxima visita reintenta.
        ultimaEscritura.delete(clave)
      }
    })
  }

  /**
   * Anula la copia de una página retirada escribiendo una entrada vacía (el almacén solo lee y guarda). Solo si había
   * copia: así las direcciones inventadas no escriben nada.
   */
  function retirarCopia(clave: string): void {
    ultimaEscritura.delete(clave)
    encolar(clave, async () => {
      try {
        const entrada = await almacen.leer(clave)
        if (entrada === null || entrada.cuerpo === '') return
        await almacen.guardar(clave, { cuerpo: '', tipo: entrada.tipo, guardadoEn: ahora() }, EDAD_MAXIMA_MS / 1000)
      } catch {
        // Sin almacén tampoco hay copia que servir.
      }
    })
  }

  function registrarFallo(): void {
    fallosSeguidos += 1
    if (fallosSeguidos >= FALLOS_PARA_ABRIR) abiertoHasta = ahora() + PAUSA_CIRCUITO_MS
  }

  /**
   * `null` si la lectura no se respalda: quien llama la sirve como hoy. En cualquier otro caso
   * devuelve la respuesta de la API, o el respaldo cuando la API no contesta.
   */
  async function resolver(peticion: PeticionRespaldable): Promise<Resultado | null> {
    const clave = claveDeRespaldo(peticion.ruta, peticion.query)
    if (clave === null) return null

    // Circuito abierto: se sirve el respaldo sin llamar. Si no lo hay, se llama como hoy.
    // Pasada la pausa, UNA petición hace de sonda; las demás siguen con el respaldo.
    const abierto = fallosSeguidos >= FALLOS_PARA_ABRIR
    let esSonda = false
    if (abierto) {
      if (ahora() < abiertoHasta || probando) {
        const entrada = await leerRespaldo(clave)
        if (entrada !== null) return comoRespaldo(entrada, 'circuito')
      } else {
        probando = true
        esSonda = true
      }
    }

    // La petición sale con el plazo máximo y sigue su curso aunque la copia se sirva antes: lo que
    // pase con ella (circuito, copia nueva) se resuelve en `liquidar`, no en quien espera la respuesta.
    // `async` convierte también un fallo síncrono de `traer` en un rechazo que se cuenta como fallo.
    const fin = (async () => traer(peticion.ruta, peticion.query, cabecerasSinCredenciales(peticion.cabeceras), TIEMPO_MAXIMO_MS))()
      .then<Desenlace, Desenlace>(respuesta => ({ respuesta }), fallo => ({ fallo }))
      .then((desenlace) => {
        // La sonda se da por terminada cuando la API contesta (o agota su plazo), no cuando se sirve
        // la copia: así no se lanza otra mientras la primera sigue sin respuesta.
        if (esSonda) probando = false
        return liquidar(peticion, clave, desenlace)
      })

    // Ventana de lentitud: la API ya tardó más de 4 s hace poco y no ha contestado bien desde
    // entonces. Con copia se sirve sin esperar; sin copia se espera a la API como siempre.
    if (ahora() < lentoHasta) {
      const entrada = await leerRespaldo(clave)
      if (entrada !== null) return comoRespaldo(entrada, 'tiempo')
    }

    const primero = await esperarHasta(fin, TIEMPO_COPIA_MS)
    let desenlace: Desenlace
    if (primero === LENTO) {
      lentoHasta = ahora() + VENTANA_LENTITUD_MS
      const entrada = await leerRespaldo(clave)
      if (entrada !== null) return comoRespaldo(entrada, 'tiempo')
      desenlace = await fin // sin copia no hay nada mejor que esperar a la API
    } else {
      desenlace = primero
    }

    if (desenlace.fallo !== undefined) {
      const entrada = await leerRespaldo(clave)
      if (entrada !== null) return comoRespaldo(entrada, motivoDeExcepcion(desenlace.fallo))
      throw desenlace.fallo
    }
    const respuesta = desenlace.respuesta!
    if (respuesta.estado >= 500) {
      const entrada = await leerRespaldo(clave)
      return entrada !== null ? comoRespaldo(entrada, '5xx') : deLaApi(respuesta)
    }
    return deLaApi(respuesta)
  }

  /**
   * Lo que se hace SIEMPRE cuando la API termina, también si su respuesta llega después de haberse
   * servido la copia: contar el fallo o reiniciar la cuenta del circuito y guardar la copia nueva.
   * Una respuesta lenta que llega bien no cuenta como fallo.
   */
  function liquidar(peticion: PeticionRespaldable, clave: string, desenlace: Desenlace): Desenlace {
    if (desenlace.fallo !== undefined) {
      registrarFallo()
      return desenlace
    }
    const respuesta = desenlace.respuesta!
    if (respuesta.estado >= 500) {
      registrarFallo()
      return desenlace
    }
    // La API contestó. El 429 lo pone nginx, no la API: no dice nada de su salud.
    if (respuesta.estado !== 429) {
      fallosSeguidos = 0
      abiertoHasta = 0
      lentoHasta = 0
    }
    if (PAGINA_DEL_CMS.test(peticion.ruta) && retiraLaPagina(respuesta)) retirarCopia(clave)
    // Guardar la copia es una ayuda: un fallo inesperado aquí no debe afectar a la respuesta de la API.
    try {
      if (sePuedeGuardar(peticion, respuesta, opciones)) {
        guardarEnSegundoPlano(clave, {
          cuerpo: respuesta.cuerpo,
          tipo: cabecera(respuesta, 'content-type') ?? 'application/json',
          guardadoEn: ahora(),
        })
      }
    } catch {
      // sin copia nueva; la respuesta sigue su camino
    }
    return desenlace
  }

  /** Para las pruebas y el apagado ordenado: espera a las escrituras que quedaron en vuelo. */
  async function esperarEscrituras(): Promise<void> {
    await Promise.all([...escrituras])
  }

  return { resolver, esperarEscrituras }
}
