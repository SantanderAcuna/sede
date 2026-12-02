/**
 * Radicación y seguimiento de PQRSD contra la API (`POST /pqrsd` y
 * `GET /pqrsd/seguimiento/{codigo}`, ver `contract/openapi.yaml`).
 *
 * Aquí sólo hay lógica pura: el formulario arma sus datos y estas funciones los
 * traducen al contrato y leen sus respuestas. Separarlo de la página permite
 * probarlo sin levantar Nuxt (ver `vitest.config.ts`).
 */

/** Los datos del formulario tal y como los deja la página al enviar. */
export interface DatosDeRadicacion {
  modalidad: 'personal' | 'anonima'
  tipoSolicitud: string
  descripcion: string
  tipoPersona: '' | 'natural' | 'juridica'
  razonSocial: string
  primerNombre: string
  segundoNombre: string
  primerApellido: string
  segundoApellido: string
  tipoDocumento: string
  numeroDocumento: string
  correo: string
  confirmacionCorreo: string
  telefono: string
  direccion: string
  barrioVereda: string
  municipio: string
  pais: string
  canalRespuesta: string
  dependencia: string
  autorizacion: boolean
}

/** Lo que el ciudadano necesita conservar tras radicar: la constancia (fila 252). */
export interface Radicacion {
  radicado: string
  codigoSeguimiento: string
  fechaRadicacion: string
  /** Si además de la pantalla, el acuse salió por correo electrónico. */
  acusePorCorreo: boolean
}

export interface EventoDeSeguimiento {
  estado: string
  fecha: string
}

/** Lo que el seguimiento en línea devuelve (fila 255): nunca datos del solicitante. */
export interface Seguimiento {
  radicado: string
  tipo: string
  estado: string
  fechaRadicacion: string
  eventos: EventoDeSeguimiento[]
}

/** Etiqueta del formulario → código del contrato (`TipoDocumentoPqrsd`). */
const CODIGOS_DE_DOCUMENTO: Readonly<Record<string, string>> = {
  'Cédula de ciudadanía': 'cedula_ciudadania',
  'Cédula de extranjería': 'cedula_extranjeria',
  NIT: 'nit',
  Pasaporte: 'pasaporte',
  'Tarjeta de identidad': 'tarjeta_identidad',
}

/**
 * Código del contrato para la etiqueta que eligió el ciudadano.
 *
 * @param etiqueta Texto de la opción del formulario, p. ej. «Cédula de ciudadanía».
 * @returns El código, o cadena vacía si la etiqueta no se conoce: no se inventa uno
 *          y el servidor rechaza el vacío con su mensaje.
 */
export function codigoDeDocumento(etiqueta: string): string {
  return CODIGOS_DE_DOCUMENTO[etiqueta] ?? ''
}

/** Añade un campo de texto sólo si tiene contenido: el servidor no recibe vacíos. */
function agregarSiHay(formulario: FormData, clave: string, valor: string): void {
  const limpio = valor.trim()
  if (limpio !== '') {
    formulario.append(clave, limpio)
  }
}

/** Los datos de identidad y contacto, que sólo viajan en la modalidad personal. */
function agregarIdentidad(formulario: FormData, datos: DatosDeRadicacion): void {
  const campos: Array<[string, string]> = [
    ['tipo_persona', datos.tipoPersona],
    ['razon_social', datos.razonSocial],
    ['primer_nombre', datos.primerNombre],
    ['segundo_nombre', datos.segundoNombre],
    ['primer_apellido', datos.primerApellido],
    ['segundo_apellido', datos.segundoApellido],
    ['tipo_documento', codigoDeDocumento(datos.tipoDocumento)],
    ['numero_documento', datos.numeroDocumento],
    ['correo', datos.correo],
    ['confirmacion_correo', datos.confirmacionCorreo],
    ['telefono', datos.telefono],
    ['direccion', datos.direccion],
    ['barrio_vereda', datos.barrioVereda],
    ['municipio', datos.municipio],
    ['pais', datos.pais],
    ['canal_respuesta', datos.canalRespuesta],
    ['dependencia_uuid', datos.dependencia],
  ]
  for (const [clave, valor] of campos) {
    agregarSiHay(formulario, clave, valor)
  }
}

/**
 * Cuerpo `multipart/form-data` de `POST /pqrsd`.
 *
 * @param datos Lo que el ciudadano escribió en el formulario.
 * @param adjuntos Archivos elegidos; se envían todos, sin filtrar formato ni
 *                 cantidad, porque el derecho de petición no admite restricciones
 *                 técnicas (RN-B1-010).
 * @param trampa Valor del campo trampa (`sitio_web`). Una persona no lo ve y lo deja
 *               vacío; si llega con algo, el servidor descarta la solicitud (fila 254).
 * @returns El formulario listo para enviarse.
 */
export function formularioDeRadicacion(
  datos: DatosDeRadicacion,
  adjuntos: readonly File[],
  trampa: string,
): FormData {
  const formulario = new FormData()
  formulario.append('modalidad', datos.modalidad)
  formulario.append('tipo_solicitud', datos.tipoSolicitud)
  formulario.append('descripcion', datos.descripcion.trim())
  formulario.append('autorizacion', datos.autorizacion ? '1' : '0')
  formulario.append('sitio_web', trampa)

  if (datos.modalidad === 'personal') {
    agregarIdentidad(formulario, datos)
  }
  for (const archivo of adjuntos) {
    formulario.append('anexos[]', archivo)
  }

  return formulario
}

/** El objeto `data` del sobre `{success, message, data, errors}`, si lo hay. */
function datosDelSobre(respuesta: unknown): Record<string, unknown> | null {
  if (typeof respuesta !== 'object' || respuesta === null) {
    return null
  }
  const datos = (respuesta as { data?: unknown }).data
  return typeof datos === 'object' && datos !== null ? (datos as Record<string, unknown>) : null
}

function esTexto(valor: unknown): valor is string {
  return typeof valor === 'string' && valor !== ''
}

/**
 * Constancia de una radicación a partir de la respuesta 201.
 *
 * @param respuesta Cuerpo devuelto por `POST /pqrsd`.
 * @returns La constancia, o `null` si falta el radicado o el código: entonces no
 *          se puede afirmar al ciudadano que su solicitud quedó registrada.
 */
export function leerRadicacion(respuesta: unknown): Radicacion | null {
  const datos = datosDelSobre(respuesta)
  if (datos === null) {
    return null
  }
  const { radicado, codigo_seguimiento: codigo, fecha_radicacion: fecha, acuse } = datos
  if (!esTexto(radicado) || !esTexto(codigo) || !esTexto(fecha)) {
    return null
  }
  const enviado = (acuse as { enviado_por_correo?: unknown } | null | undefined)?.enviado_por_correo

  return {
    radicado,
    codigoSeguimiento: codigo,
    fechaRadicacion: fecha,
    acusePorCorreo: enviado === true,
  }
}

function esEvento(valor: unknown): valor is EventoDeSeguimiento {
  if (typeof valor !== 'object' || valor === null) {
    return false
  }
  const evento = valor as Record<string, unknown>
  return esTexto(evento.estado) && esTexto(evento.fecha)
}

/**
 * Estado de una solicitud a partir de la respuesta 200 del seguimiento.
 *
 * @param respuesta Cuerpo devuelto por `GET /pqrsd/seguimiento/{codigo}`.
 * @returns El seguimiento con sus eventos válidos, o `null` si falta un dato básico.
 */
export function leerSeguimiento(respuesta: unknown): Seguimiento | null {
  const datos = datosDelSobre(respuesta)
  if (datos === null) {
    return null
  }
  const { radicado, tipo, estado, fecha_radicacion: fecha, eventos } = datos
  if (!esTexto(radicado) || !esTexto(tipo) || !esTexto(estado) || !esTexto(fecha)) {
    return null
  }

  return {
    radicado,
    tipo,
    estado,
    fechaRadicacion: fecha,
    eventos: Array.isArray(eventos) ? eventos.filter(esEvento).map((e) => ({ estado: e.estado, fecha: e.fecha })) : [],
  }
}

/** Por qué no se radicó: cada caso pide al ciudadano algo distinto. */
export type FalloDeEnvio =
  | { kind: 'rechazada'; mensajes: string[] }
  | { kind: 'limite' }
  | { kind: 'no_disponible' }

const ESTADO_DATOS_INVALIDOS = 422
const ESTADO_DEMASIADAS_PETICIONES = 429
const MENSAJE_GENERICO_DE_DATOS = 'Revise los datos del formulario e inténtelo de nuevo.'

/** Los mensajes de `errors` del sobre, en orden y sin repetir. */
function mensajesDelSobre(datos: unknown): string[] {
  const errores = (datos as { errors?: unknown } | null | undefined)?.errors
  if (typeof errores !== 'object' || errores === null) {
    return []
  }
  const mensajes = Object.values(errores as Record<string, unknown>)
    .flatMap((valor) => (Array.isArray(valor) ? valor : [valor]))
    .filter(esTexto)
  return [...new Set(mensajes)]
}

/**
 * Clasifica el fallo de `POST /pqrsd` para decirle al ciudadano qué hacer.
 *
 * @param fallo Lo que lanzó el cliente de la API (`ErrorApi` o cualquier otro valor).
 * @returns `rechazada` con los mensajes del servidor (422), `limite` si se superó el
 *          número de envíos (429), o `no_disponible` para todo lo demás: en ese caso
 *          no se sabe si la solicitud llegó y se remite a los canales de atención.
 */
export function clasificarFalloDeEnvio(fallo: unknown): FalloDeEnvio {
  const { statusCode, data } = (fallo ?? {}) as { statusCode?: unknown; data?: unknown }

  if (statusCode === ESTADO_DATOS_INVALIDOS) {
    const mensajes = mensajesDelSobre(data)
    return { kind: 'rechazada', mensajes: mensajes.length > 0 ? mensajes : [MENSAJE_GENERICO_DE_DATOS] }
  } else if (statusCode === ESTADO_DEMASIADAS_PETICIONES) {
    return { kind: 'limite' }
  } else {
    return { kind: 'no_disponible' }
  }
}

const ETIQUETAS_DE_ESTADO: Readonly<Record<string, string>> = {
  radicada: 'Radicada',
  en_tramite: 'En trámite',
  respondida: 'Respondida',
  cerrada: 'Cerrada',
}

const ETIQUETAS_DE_TIPO: Readonly<Record<string, string>> = {
  peticion: 'Petición',
  queja: 'Queja',
  reclamo: 'Reclamo',
  solicitud_informacion: 'Solicitud de información',
  sugerencia: 'Sugerencia',
  denuncia: 'Denuncia',
  felicitacion: 'Felicitación',
}

/**
 * Nombre legible del estado de una solicitud.
 *
 * @param codigo Código que devuelve la API (`EstadoPqrsd`).
 * @returns La etiqueta, o el propio código si el sitio aún no lo conoce.
 */
export function etiquetaDeEstado(codigo: string): string {
  return ETIQUETAS_DE_ESTADO[codigo] ?? codigo
}

/**
 * Nombre legible del tipo de una solicitud.
 *
 * @param codigo Código que devuelve la API (`TipoPqrsd`).
 * @returns La etiqueta, o el propio código si el sitio aún no lo conoce.
 */
export function etiquetaDeTipo(codigo: string): string {
  return ETIQUETAS_DE_TIPO[codigo] ?? codigo
}

/**
 * Error de la confirmación del correo, o cadena vacía si es correcta.
 *
 * Es independiente del canal de respuesta: un correo mal escrito se descubre al
 * comparar los dos campos, escoja o no el ciudadano la notificación por correo.
 *
 * @param correo Primer campo de correo, como lo escribió el ciudadano.
 * @param confirmacion Segundo campo, que debe repetir el primero.
 * @returns El mensaje que se muestra junto al campo de confirmación, o `''`.
 */
export function errorDeConfirmacionDeCorreo(correo: string, confirmacion: string): string {
  if (confirmacion.trim() === '') {
    return 'Escriba otra vez el correo electrónico.'
  } else if (confirmacion.trim() !== correo.trim()) {
    return 'Los dos correos electrónicos no coinciden.'
  } else {
    return ''
  }
}
