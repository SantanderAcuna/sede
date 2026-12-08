/**
 * F7.6d · Lógica de la pantalla de formularios del sitio: esquemas de Zod y cuerpos de envío.
 */
import { describe, expect, it } from 'vitest'
import type { CampoAdmin, FormularioAdmin } from '../src/api/formularios'
import {
  cuerpoDeCampo,
  cuerpoDeFormulario,
  esquemaDeCampo,
  esquemaDeFormulario,
  moverId,
  patronEsSeguro,
  primerMensaje,
  valoresDeCampo,
  valoresDeFormulario,
  valoresVaciosDeCampo,
  valoresVaciosDeFormulario,
} from '../src/views/admin/contenido/formularios-logica'

const formularioValido = { clave: 'contacto', nombre: 'Contacto', accion: '/api/v1/contacto', mensaje_exito: 'Gracias.', mensaje_error: 'Falló.', activo: true }
const campoValido = { ...valoresVaciosDeCampo(), nombre: 'correo', etiqueta: 'Correo' }

const mensajes = (resultado: { success: boolean; error?: { issues: { message: string; path: PropertyKey[] }[] } }): string[] =>
  resultado.success ? [] : (resultado.error?.issues.map((i) => i.message) ?? [])

describe('esquemaDeFormulario', () => {
  it('un formulario completo es válido y uno vacío señala cada campo', () => {
    expect(esquemaDeFormulario.safeParse(formularioValido).success).toBe(true)
    const vacio = esquemaDeFormulario.safeParse(valoresVaciosDeFormulario())
    expect(vacio.success).toBe(false)
    expect([...new Set(vacio.error?.issues.map((i) => i.path[0]))]).toEqual(['clave', 'nombre', 'accion', 'mensaje_exito', 'mensaje_error'])
    expect(vacio.error?.issues[0]?.message).toBe('Escriba la clave del formulario.')
  })

  it('la clave usa minúsculas, números, guion y guion bajo y empieza por letra', () => {
    for (const buena of ['contacto', 'pqrs-2026', 'a_b']) expect(esquemaDeFormulario.safeParse({ ...formularioValido, clave: buena }).success).toBe(true)
    for (const mala of ['Contacto', '1abc', 'con espacio', 'ñandú']) expect(esquemaDeFormulario.safeParse({ ...formularioValido, clave: mala }).success).toBe(false)
  })

  it('la acción solo admite una ruta propia del sitio', () => {
    for (const buena of ['/api/v1/pqrsd', '/enviar']) expect(esquemaDeFormulario.safeParse({ ...formularioValido, accion: buena }).success).toBe(true)
    for (const mala of ['https://otro.sitio/x', '//otro.sitio/x', '/\\otro.sitio', 'enviar', 'javascript:alert(1)', '/con espacio']) {
      expect(esquemaDeFormulario.safeParse({ ...formularioValido, accion: mala }).success, mala).toBe(false)
    }
  })

  it('los mensajes tienen tope', () => {
    expect(mensajes(esquemaDeFormulario.safeParse({ ...formularioValido, mensaje_exito: 'a'.repeat(501) }))).toEqual(['No puede pasar de 500 caracteres.'])
  })
})

describe('esquemaDeCampo', () => {
  it('un campo mínimo es válido', () => {
    expect(esquemaDeCampo.safeParse(campoValido).success).toBe(true)
  })

  it('el nombre técnico usa minúsculas, números y guion bajo', () => {
    for (const malo of ['Correo', '1correo', 'con-guion', 'con espacio']) expect(esquemaDeCampo.safeParse({ ...campoValido, nombre: malo }).success, malo).toBe(false)
  })

  it('una selección exige opciones sin repetir y los demás tipos no llevan', () => {
    const seleccion = { ...campoValido, tipo: 'seleccion' as const }
    expect(mensajes(esquemaDeCampo.safeParse(seleccion))).toEqual(['Agregue al menos una opción para la selección.'])
    expect(
      mensajes(
        esquemaDeCampo.safeParse({
          ...seleccion,
          opciones: [
            { valor: 'a', etiqueta: 'A' },
            { valor: 'a ', etiqueta: 'Otra' },
          ],
        }),
      ),
    ).toEqual(['Los valores de las opciones no se pueden repetir.'])
    expect(esquemaDeCampo.safeParse({ ...seleccion, opciones: [{ valor: 'a', etiqueta: 'A' }] }).success).toBe(true)
    // Opciones que sobran en un tipo que no es selección no bloquean: no se envían.
    expect(esquemaDeCampo.safeParse({ ...campoValido, opciones: [{ valor: 'a', etiqueta: 'A' }] }).success).toBe(true)
    expect(esquemaDeCampo.safeParse({ ...seleccion, opciones: [{ valor: '', etiqueta: 'A' }] }).success).toBe(false)
  })

  it('el tipo debe ser uno del catálogo', () => {
    expect(esquemaDeCampo.safeParse({ ...campoValido, tipo: 'inventado' }).success).toBe(false)
  })

  it('el patrón de validación debe ser una expresión regular segura y corta', () => {
    expect(esquemaDeCampo.safeParse({ ...campoValido, patron_validacion: '^[0-9]{6,12}$' }).success).toBe(true)
    for (const malo of ['(a+)+$', '(a*)*b', '([a-z]+)*', '(.+){2,}', '[abc', '(sin cerrar', 'a'.repeat(201)]) {
      expect(esquemaDeCampo.safeParse({ ...campoValido, patron_validacion: malo }).success, malo).toBe(false)
    }
  })
})

describe('patronEsSeguro', () => {
  it('un patrón vacío es seguro y uno con grupos repetidos dentro de grupos repetidos no', () => {
    expect(patronEsSeguro('')).toBe(true)
    expect(patronEsSeguro('^[a-z]+@[a-z]+\\.co$')).toBe(true)
    expect(patronEsSeguro('(a+)+')).toBe(false)
  })
})

describe('cuerpos y valores', () => {
  it('al crear viaja la clave y al editar no', () => {
    expect(cuerpoDeFormulario({ ...formularioValido, nombre: '  Contacto  ' }, true)).toMatchObject({ clave: 'contacto', nombre: 'Contacto' })
    expect('clave' in cuerpoDeFormulario(formularioValido, false)).toBe(false)
  })

  it('el texto vacío del campo viaja como null y solo una selección manda opciones', () => {
    expect(cuerpoDeCampo({ ...campoValido, ayuda: '  ', patron_validacion: '', opciones: [{ valor: 'a', etiqueta: 'A' }] })).toEqual({
      tipo: 'texto',
      nombre: 'correo',
      etiqueta: 'Correo',
      ayuda: null,
      requerido: false,
      patron_validacion: null,
      mensaje_error: null,
      valor_defecto: null,
      opciones: [],
    })
    expect(cuerpoDeCampo({ ...campoValido, tipo: 'seleccion', opciones: [{ valor: ' a ', etiqueta: ' A ' }] }).opciones).toEqual([{ valor: 'a', etiqueta: 'A' }])
  })

  it('un formulario y un campo existentes llenan sus valores', () => {
    const formulario = { ...formularioValido, uuid: 'u', type: 'formulario', metodo: 'POST', total_campos: 0, created_at: null, updated_at: null } as FormularioAdmin
    expect(valoresDeFormulario(formulario)).toEqual(formularioValido)
    const campo = {
      id: 1,
      type: 'campo_formulario',
      tipo: { codigo: 'seleccion', nombre: 'Selección' },
      nombre: 'a',
      etiqueta: 'A',
      ayuda: null,
      requerido: true,
      orden: 1,
      patron_validacion: null,
      mensaje_error: null,
      valor_defecto: null,
      opciones: [{ valor: 'x', etiqueta: 'X' }],
    } as CampoAdmin
    expect(valoresDeCampo(campo)).toMatchObject({ tipo: 'seleccion', ayuda: '', requerido: true, opciones: [{ valor: 'x', etiqueta: 'X' }] })
  })
})

describe('primerMensaje y moverId', () => {
  it('toma el primer mensaje de texto o de problema de Standard Schema', () => {
    expect(primerMensaje([])).toBe('')
    expect(primerMensaje([undefined, 'Falta', { message: 'Otro' }])).toBe('Falta')
    expect(primerMensaje([{ message: 'Del esquema' }])).toBe('Del esquema')
  })

  it('mueve un id hacia arriba o abajo y no se sale de los extremos', () => {
    expect(moverId([1, 2, 3], 2, -1)).toEqual([2, 1, 3])
    expect(moverId([1, 2, 3], 2, 1)).toEqual([1, 3, 2])
    expect(moverId([1, 2, 3], 1, -1)).toEqual([1, 2, 3])
    expect(moverId([1, 2, 3], 3, 1)).toEqual([1, 2, 3])
    expect(moverId([1, 2, 3], 9, 1)).toEqual([1, 2, 3])
  })
})
