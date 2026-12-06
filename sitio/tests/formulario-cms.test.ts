/**
 * H-5 · Lógica pura del bloque `formulario` del CMS.
 *
 * El CMS no guarda envíos: el formulario se dibuja y se envía a la `accion` que el editor configuró. Como esa
 * `accion` es texto libre y ya viaja por la API pública, el sitio solo dibuja formularios que cumplen estas reglas:
 *
 *  - FC-1  `accion` es una ruta del propio sitio; cualquier otra cosa (otro dominio, `//host`, `javascript:`) no se dibuja.
 *  - FC-2  Solo `POST`: un `GET` pondría los datos en la URL, el historial y el `Referer`.
 *  - FC-3  `patron_validacion` se compila con límite de longitud; un patrón roto o peligroso se ignora, no se ejecuta.
 *  - FC-4  Un campo de tipo o nombre desconocido invalida el formulario entero (fallar cerrado, nunca a medias).
 *  - FC-5  La validación en el navegador usa el mensaje del editor, o uno por defecto, y nunca deja pasar vacío un requerido.
 */
import { describe, expect, it } from 'vitest'

import { accionSegura, envioAceptado, errorDeCampo, estaMarcadaPorDefecto, formularioSeguro, patronSeguro } from '../app/utils/formulario-cms'

const campo = (extra: Record<string, unknown> = {}) => ({
  nombre: 'correo',
  tipo: 'correo',
  etiqueta: 'Correo electrónico',
  ayuda: null,
  requerido: true,
  patron_validacion: null,
  mensaje_error: null,
  valor_defecto: null,
  opciones: [],
  ...extra,
})

const formulario = (extra: Record<string, unknown> = {}) => ({
  clave: 'contacto',
  nombre: 'Contacto',
  accion: '/api/v1/contacto',
  metodo: 'POST',
  mensaje_exito: 'Recibido',
  mensaje_error: 'No se pudo enviar',
  campos: [campo()],
  ...extra,
})

describe('accionSegura (FC-1)', () => {
  it.each([['/api/v1/contacto'], ['/pqrsd'], ['/a/b?x=1']])('acepta la ruta propia %s', (valor) => {
    expect(accionSegura(valor)).toBe(valor)
  })

  it.each([
    ['https://otro.dominio/recoger'],
    ['http://localhost/x'],
    ['//otro.dominio/x'],
    ['/\\otro.dominio'],
    ['javascript:alert(1)'],
    ['pqrsd'],
    [''],
    ['/con espacio'],
    ['/' + 'a'.repeat(600)],
    [null],
    [42],
  ])('rechaza %j', (valor) => {
    expect(accionSegura(valor)).toBeNull()
  })
})

describe('patronSeguro (FC-3)', () => {
  it('compila un patrón válido', () => {
    expect(patronSeguro('^[0-9]{3}$')?.test('123')).toBe(true)
  })

  it.each([[null], [undefined], [''], ['('], ['[a-'], ['a'.repeat(201)], ['(a+)+$'], ['(.*)*x']])(
    'ignora %j',
    (valor) => {
      expect(patronSeguro(valor)).toBeNull()
    },
  )
})

describe('formularioSeguro (FC-1, FC-2, FC-4)', () => {
  it('devuelve el formulario con sus campos cuando todo es válido', () => {
    const resultado = formularioSeguro(formulario())
    expect(resultado?.accion).toBe('/api/v1/contacto')
    expect(resultado?.campos.map((c) => c.nombre)).toEqual(['correo'])
  })

  it('no dibuja un formulario con acción ajena', () => {
    expect(formularioSeguro(formulario({ accion: 'https://otro.dominio/x' }))).toBeNull()
  })

  it.each([['GET'], ['get'], ['PUT'], [undefined]])('no dibuja un formulario con método %j', (metodo) => {
    expect(formularioSeguro(formulario({ metodo }))).toBeNull()
  })

  it('acepta el método POST en minúscula', () => {
    expect(formularioSeguro(formulario({ metodo: 'post' }))).not.toBeNull()
  })

  it.each([
    [{ tipo: 'oculto' }],
    [{ nombre: 'Con Mayúsculas' }],
    [{ etiqueta: '' }],
  ])('invalida el formulario entero si un campo es inválido %j', (extra) => {
    expect(formularioSeguro(formulario({ campos: [campo(), campo({ nombre: 'otro', ...extra })] }))).toBeNull()
  })

  it('invalida el formulario con nombres de campo repetidos', () => {
    expect(formularioSeguro(formulario({ campos: [campo(), campo()] }))).toBeNull()
  })

  it('no dibuja un formulario sin campos ni forma de objeto', () => {
    expect(formularioSeguro(formulario({ campos: [] }))).toBeNull()
    expect(formularioSeguro(null)).toBeNull()
    expect(formularioSeguro('x')).toBeNull()
  })

  it('exige opciones en un campo de selección', () => {
    const sin = campo({ nombre: 'tema', tipo: 'seleccion', opciones: [] })
    expect(formularioSeguro(formulario({ campos: [sin] }))).toBeNull()
    const con = campo({ nombre: 'tema', tipo: 'seleccion', opciones: [{ valor: 'a', etiqueta: 'A' }] })
    expect(formularioSeguro(formulario({ campos: [con] }))?.campos[0]?.opciones).toEqual([{ valor: 'a', etiqueta: 'A' }])
  })

  it('un patrón inseguro no invalida el campo: se ignora', () => {
    const resultado = formularioSeguro(formulario({ campos: [campo({ patron_validacion: '(a+)+$' })] }))
    expect(resultado?.campos[0]?.patron).toBeNull()
  })
})

describe('errorDeCampo (FC-5)', () => {
  const seguro = (extra: Record<string, unknown> = {}) => formularioSeguro(formulario({ campos: [campo(extra)] }))!.campos[0]!

  it('un requerido vacío o solo con espacios da el mensaje del editor', () => {
    const c = seguro({ mensaje_error: 'Escriba su correo' })
    expect(errorDeCampo(c, '')).toBe('Escriba su correo')
    expect(errorDeCampo(c, '   ')).toBe('Escriba su correo')
  })

  it('usa un mensaje por defecto cuando el editor no dejó uno', () => {
    expect(errorDeCampo(seguro(), '')).toBe('Este campo es obligatorio.')
  })

  it('un opcional vacío es válido', () => {
    expect(errorDeCampo(seguro({ requerido: false }), '')).toBe('')
  })

  it('valida el formato del correo', () => {
    expect(errorDeCampo(seguro(), 'sin-arroba')).toBe('Escriba un correo electrónico válido.')
    expect(errorDeCampo(seguro(), 'a@b.co')).toBe('')
  })

  it('aplica el patrón del editor cuando es seguro', () => {
    const c = seguro({ tipo: 'texto', nombre: 'codigo', patron_validacion: '^[0-9]{3}$', mensaje_error: 'Tres dígitos' })
    expect(errorDeCampo(c, 'abc')).toBe('Tres dígitos')
    expect(errorDeCampo(c, '123')).toBe('')
  })

  it('una casilla requerida exige estar marcada', () => {
    const c = seguro({ tipo: 'casilla', nombre: 'acepto' })
    expect(errorDeCampo(c, '')).toBe('Este campo es obligatorio.')
    expect(errorDeCampo(c, 'on')).toBe('')
  })
})

describe('envioAceptado (FC-6: «enviado» solo si el destino lo aceptó)', () => {
  const respuesta = (extra: Record<string, unknown> = {}) => ({
    ok: true,
    redirected: false,
    type: 'basic',
    headers: new Headers({ 'content-type': 'application/json; charset=utf-8' }),
    ...extra,
  })

  it('acepta un 2xx JSON sin redirección', () => {
    expect(envioAceptado(respuesta())).toBe(true)
  })

  it.each([
    ['un estado de error', { ok: false }],
    ['una redirección seguida', { redirected: true }],
    ['una redirección sin seguir', { type: 'opaqueredirect' }],
    ['una página HTML', { headers: new Headers({ 'content-type': 'text/html' }) }],
    ['una respuesta sin tipo', { headers: new Headers() }],
  ])('rechaza %s', (_caso, extra) => {
    expect(envioAceptado(respuesta(extra))).toBe(false)
  })
})

describe('estaMarcadaPorDefecto (F-3)', () => {
  it.each([['1'], ['true'], ['on'], ['si'], ['SI']])('%s marca la casilla', (valor) => {
    expect(estaMarcadaPorDefecto(valor)).toBe(true)
  })

  it.each([[null], [''], ['0'], ['false'], ['no']])('%j la deja sin marcar', (valor) => {
    expect(estaMarcadaPorDefecto(valor)).toBe(false)
  })
})
