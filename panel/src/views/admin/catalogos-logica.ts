/**
 * Lógica pura de las pantallas de catálogos (T11, Fase 1).
 *
 * Los tres recursos comparten formulario genérico: cada campo declara su tipo y
 * si es obligatorio, y la validación devuelve los problemas por campo antes de
 * enviar. Así el panel no repite tres formularios casi iguales.
 */
export type RecursoCatalogo = 'dependencias' | 'contactos' | 'sedes'

export interface CampoCatalogo {
  clave: string
  etiqueta: string
  tipo: 'texto' | 'numero' | 'correo' | 'booleano' | 'seleccion'
  obligatorio: boolean
  ayuda?: string
}

export const CAMPOS: Record<RecursoCatalogo, CampoCatalogo[]> = {
  dependencias: [
    { clave: 'nombre', etiqueta: 'Nombre', tipo: 'texto', obligatorio: true },
    { clave: 'codigo', etiqueta: 'Código', tipo: 'texto', obligatorio: false },
    { clave: 'nivel_jerarquia', etiqueta: 'Nivel jerárquico (1-5)', tipo: 'numero', obligatorio: true },
    { clave: 'orden', etiqueta: 'Orden', tipo: 'numero', obligatorio: true },
    { clave: 'correo', etiqueta: 'Correo', tipo: 'correo', obligatorio: false },
    { clave: 'extension', etiqueta: 'Extensión', tipo: 'texto', obligatorio: false },
  ],
  contactos: [
    { clave: 'valor', etiqueta: 'Valor (teléfono o correo)', tipo: 'texto', obligatorio: true },
    { clave: 'tipo_contacto_id', etiqueta: 'Tipo de contacto (id)', tipo: 'numero', obligatorio: true },
    { clave: 'canal', etiqueta: 'Canal', tipo: 'texto', obligatorio: false },
    { clave: 'prefijo_pais', etiqueta: 'Prefijo del país', tipo: 'texto', obligatorio: false },
  ],
  sedes: [
    { clave: 'nombre', etiqueta: 'Nombre', tipo: 'texto', obligatorio: false },
    { clave: 'direccion', etiqueta: 'Dirección', tipo: 'texto', obligatorio: true },
    { clave: 'telefono', etiqueta: 'Teléfono', tipo: 'texto', obligatorio: false },
    { clave: 'correo', etiqueta: 'Correo', tipo: 'correo', obligatorio: false },
    { clave: 'codigo_postal', etiqueta: 'Código postal', tipo: 'texto', obligatorio: false },
    { clave: 'es_principal', etiqueta: 'Es la sede principal', tipo: 'booleano', obligatorio: false },
  ],
}

export interface ProblemaCatalogo {
  campo: string
  mensaje: string
}

/**
 * Valida los campos declarados antes de enviar. No sustituye al servidor: la
 * API vuelve a validar y devuelve sus propios errores por campo.
 */
export function validar(recurso: RecursoCatalogo, datos: Record<string, unknown>): ProblemaCatalogo[] {
  const problemas: ProblemaCatalogo[] = []

  for (const campo of CAMPOS[recurso]) {
    const valor = datos[campo.clave]

    if (campo.obligatorio && (valor === undefined || valor === null || valor === '')) {
      problemas.push({ campo: campo.clave, mensaje: `${campo.etiqueta} es obligatorio.` })
      continue
    }

    if (campo.tipo === 'numero' && valor !== '' && valor !== null && valor !== undefined) {
      const numero = Number(valor)
      if (!Number.isInteger(numero)) {
        problemas.push({ campo: campo.clave, mensaje: `${campo.etiqueta} debe ser un número entero.` })
      }
    }

    if (campo.tipo === 'correo' && typeof valor === 'string' && valor !== '' && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(valor)) {
      problemas.push({ campo: campo.clave, mensaje: `${campo.etiqueta} no es un correo válido.` })
    }
  }

  return problemas
}

/** Convierte el formulario (todo texto) al cuerpo que espera la API. */
export function cuerpoDesde(recurso: RecursoCatalogo, datos: Record<string, string | boolean>): Record<string, unknown> {
  const cuerpo: Record<string, unknown> = {}
  for (const campo of CAMPOS[recurso]) {
    const valor = datos[campo.clave]
    if (campo.tipo === 'numero') {
      cuerpo[campo.clave] = valor === '' || valor === undefined ? null : Number(valor)
    } else if (campo.tipo === 'booleano') {
      cuerpo[campo.clave] = Boolean(valor)
    } else {
      cuerpo[campo.clave] = valor === '' || valor === undefined ? null : valor
    }
  }
  return cuerpo
}
