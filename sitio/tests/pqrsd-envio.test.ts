/**
 * Envío de una PQRSD (matriz ITA, filas 252-272): cómo se arma la petición
 * `multipart/form-data` que espera `POST /pqrsd` y cómo se leen sus respuestas.
 *
 * Es lógica pura, como `valoracion-tramite.test.ts`. El formulario en el
 * navegador lo cubre la puerta de accesibilidad sobre el sitio construido.
 */
import { describe, expect, it } from 'vitest'

import { ApiNoDisponible, ApiRechazada } from '../app/utils/cliente-api'
import {
  clasificarFalloDeEnvio,
  errorDeConfirmacionDeCorreo,
  etiquetaDeEstado,
  etiquetaDeTipo,
  codigoDeDocumento,
  formularioDeRadicacion,
  leerRadicacion,
  leerSeguimiento,
  type DatosDeRadicacion,
} from '../app/utils/pqrsd'

/** Una solicitud personal completa, como la deja el formulario al enviarla. */
function personal(): DatosDeRadicacion
{
  return {
    modalidad: 'personal',
    tipoSolicitud: 'peticion',
    descripcion: 'Solicito copia del acta del consejo.',
    tipoPersona: 'natural',
    razonSocial: '',
    primerNombre: 'Ana',
    segundoNombre: '',
    primerApellido: 'Pérez',
    segundoApellido: '',
    tipoDocumento: 'Cédula de ciudadanía',
    numeroDocumento: '1234567',
    correo: 'ana@ejemplo.co',
    confirmacionCorreo: 'ana@ejemplo.co',
    telefono: '',
    direccion: 'Calle 1 # 2-3',
    barrioVereda: 'El Prado',
    municipio: 'Santa Marta',
    pais: 'Colombia',
    canalRespuesta: 'correo',
    dependencia: '',
    autorizacion: true,
  }
}

/** Los pares clave-valor de texto del `FormData`, para compararlos de un vistazo. */
function textos(formulario: FormData): Record<string, string>
{
  const salida: Record<string, string> = {}
  formulario.forEach((valor, clave) => {
    if (typeof valor === 'string') {
      salida[clave] = valor
    }
  })
  return salida
}

describe('tipo de documento', () => {
  it('traduce la etiqueta que ve el ciudadano al código del contrato', () => {
    expect(codigoDeDocumento('Cédula de ciudadanía')).toBe('cedula_ciudadania')
    expect(codigoDeDocumento('Cédula de extranjería')).toBe('cedula_extranjeria')
    expect(codigoDeDocumento('NIT')).toBe('nit')
    expect(codigoDeDocumento('Pasaporte')).toBe('pasaporte')
    expect(codigoDeDocumento('Tarjeta de identidad')).toBe('tarjeta_identidad')
  })

  it('una etiqueta desconocida no se inventa: viaja vacía y el servidor la rechaza', () => {
    expect(codigoDeDocumento('Licencia de conducción')).toBe('')
  })
})

describe('formulario de radicación', () => {
  it('envía los campos con los nombres del contrato (snake_case) y omite los vacíos', () => {
    const campos = textos(formularioDeRadicacion(personal(), [], ''))

    expect(campos).toMatchObject({
      modalidad: 'personal',
      tipo_solicitud: 'peticion',
      descripcion: 'Solicito copia del acta del consejo.',
      tipo_persona: 'natural',
      primer_nombre: 'Ana',
      primer_apellido: 'Pérez',
      tipo_documento: 'cedula_ciudadania',
      numero_documento: '1234567',
      correo: 'ana@ejemplo.co',
      confirmacion_correo: 'ana@ejemplo.co',
      direccion: 'Calle 1 # 2-3',
      barrio_vereda: 'El Prado',
      municipio: 'Santa Marta',
      pais: 'Colombia',
      canal_respuesta: 'correo',
      autorizacion: '1',
    })
    // Lo que el ciudadano no llenó no viaja: el servidor no recibe cadenas vacías.
    expect(campos).not.toHaveProperty('segundo_nombre')
    expect(campos).not.toHaveProperty('telefono')
    expect(campos).not.toHaveProperty('dependencia')
  })

  it('en modalidad anónima no envía ningún dato de identidad ni de contacto', () => {
    const anonima: DatosDeRadicacion = { ...personal(), modalidad: 'anonima' }
    const campos = textos(formularioDeRadicacion(anonima, [], ''))

    expect(Object.keys(campos).sort()).toEqual(
      ['autorizacion', 'descripcion', 'modalidad', 'sitio_web', 'tipo_solicitud'].sort(),
    )
  })

  it('siempre envía el campo trampa, vacío salvo que lo llene un programa (fila 254)', () => {
    expect(textos(formularioDeRadicacion(personal(), [], ''))).toHaveProperty('sitio_web', '')
    expect(textos(formularioDeRadicacion(personal(), [], 'http://spam'))).toHaveProperty('sitio_web', 'http://spam')
  })

  it('adjunta cada archivo como anexos[] sin filtrar formato ni cantidad (RN-B1-010)', () => {
    const archivos = [
      new File(['a'], 'acta.pdf', { type: 'application/pdf' }),
      new File(['b'], 'foto.heic', { type: 'image/heic' }),
    ]
    const anexos = formularioDeRadicacion(personal(), archivos, '').getAll('anexos[]')

    expect(anexos).toHaveLength(2)
    expect((anexos[1] as File).name).toBe('foto.heic')
  })
})

describe('respuesta de la radicación', () => {
  it('extrae radicado, código de seguimiento y si el acuse salió por correo', () => {
    const respuesta = {
      success: true,
      message: 'Solicitud radicada.',
      data: {
        type: 'pqrsd',
        radicado: '2026-000001',
        codigo_seguimiento: 'ABCDE-FGHJK-LMNPQ-RSTUV',
        tipo: 'peticion',
        estado: 'radicada',
        fecha_radicacion: '2026-12-01T10:00:00-05:00',
        acuse: { emitido_en: '2026-12-01T10:00:00-05:00', enviado_por_correo: true },
      },
      errors: null,
    }

    expect(leerRadicacion(respuesta)).toEqual({
      radicado: '2026-000001',
      codigoSeguimiento: 'ABCDE-FGHJK-LMNPQ-RSTUV',
      fechaRadicacion: '2026-12-01T10:00:00-05:00',
      acusePorCorreo: true,
    })
  })

  it('una respuesta sin radicado no se da por radicada', () => {
    expect(leerRadicacion({ success: true, data: { codigo_seguimiento: 'X' } })).toBeNull()
    expect(leerRadicacion(null)).toBeNull()
    expect(leerRadicacion('texto')).toBeNull()
  })
})

describe('respuesta del seguimiento', () => {
  it('extrae estado, fechas y eventos, y nada más', () => {
    const respuesta = {
      success: true,
      data: {
        radicado: '2026-000001',
        tipo: 'peticion',
        estado: 'radicada',
        fecha_radicacion: '2026-12-01T10:00:00-05:00',
        eventos: [{ estado: 'radicada', fecha: '2026-12-01T10:00:00-05:00' }],
      },
    }

    expect(leerSeguimiento(respuesta)).toEqual({
      radicado: '2026-000001',
      tipo: 'peticion',
      estado: 'radicada',
      fechaRadicacion: '2026-12-01T10:00:00-05:00',
      eventos: [{ estado: 'radicada', fecha: '2026-12-01T10:00:00-05:00' }],
    })
  })

  it('descarta eventos mal formados en lugar de pintar campos vacíos', () => {
    const respuesta = {
      data: {
        radicado: '2026-000001',
        tipo: 'peticion',
        estado: 'radicada',
        fecha_radicacion: '2026-12-01T10:00:00-05:00',
        eventos: [{ estado: 'radicada' }, 7, { estado: 'en_tramite', fecha: '2026-12-02T09:00:00-05:00' }],
      },
    }

    expect(leerSeguimiento(respuesta)?.eventos).toEqual([
      { estado: 'en_tramite', fecha: '2026-12-02T09:00:00-05:00' },
    ])
  })

  it('sin datos válidos devuelve null', () => {
    expect(leerSeguimiento({ data: { estado: 'radicada' } })).toBeNull()
  })
})

describe('fallo del envío', () => {
  it('422: devuelve los mensajes del servidor, uno por campo, sin repetir', () => {
    const fallo = new ApiRechazada('Unprocessable', {
      statusCode: 422,
      data: {
        success: false,
        message: 'Datos inválidos.',
        errors: { correo: ['El correo no es válido.'], 'anexos.0': ['No se pudo leer el archivo.'] },
      },
    })

    expect(clasificarFalloDeEnvio(fallo)).toEqual({
      kind: 'rechazada',
      mensajes: ['El correo no es válido.', 'No se pudo leer el archivo.'],
    })
  })

  it('429: avisa del límite de envíos, que no es un error del ciudadano', () => {
    expect(clasificarFalloDeEnvio(new ApiRechazada('Too Many', { statusCode: 429 }))).toEqual({ kind: 'limite' })
  })

  it('caída, 5xx o cualquier otra cosa: la API no está disponible', () => {
    expect(clasificarFalloDeEnvio(new ApiNoDisponible('Down', { statusCode: 503 }))).toEqual({ kind: 'no_disponible' })
    expect(clasificarFalloDeEnvio(new Error('red'))).toEqual({ kind: 'no_disponible' })
  })

  it('un 422 sin mensajes legibles no deja la lista vacía', () => {
    const fallo = new ApiRechazada('Unprocessable', { statusCode: 422, data: { errors: null } })

    expect(clasificarFalloDeEnvio(fallo)).toEqual({
      kind: 'rechazada',
      mensajes: ['Revise los datos del formulario e inténtelo de nuevo.'],
    })
  })
})

describe('etiquetas legibles', () => {
  it('traduce los códigos de estado y de tipo que devuelve la API', () => {
    expect(etiquetaDeEstado('en_tramite')).toBe('En trámite')
    expect(etiquetaDeTipo('solicitud_informacion')).toBe('Solicitud de información')
  })

  it('un código nuevo que el sitio aún no conoce se muestra tal cual, no se oculta', () => {
    expect(etiquetaDeEstado('archivada')).toBe('archivada')
  })
})

describe('confirmación del correo', () => {
  it('falta la confirmación', () => {
    expect(errorDeConfirmacionDeCorreo('ana@ejemplo.co', '  ')).toBe('Escriba otra vez el correo electrónico.')
  })

  it('los dos correos no coinciden', () => {
    expect(errorDeConfirmacionDeCorreo('ana@ejemplo.co', 'ana@ejemplo.com')).toBe('Los dos correos electrónicos no coinciden.')
  })

  it('coinciden, ignorando los espacios de los extremos', () => {
    expect(errorDeConfirmacionDeCorreo(' ana@ejemplo.co', 'ana@ejemplo.co ')).toBe('')
  })
})
