/**
 * H-5 · El bloque `formulario` dibujado y enviado.
 *
 * Se monta el bloque en jsdom con la forma que entrega la API y un `fetch` simulado (ninguna prueba toca la red).
 * Comprueba lo que ve la persona, lo que oye el lector de pantalla y que solo se envíe a la acción propia.
 */
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import BloqueCms from '../app/components/BloqueCms.vue'
import type { BloqueCms as Bloque } from '../app/utils/cms'
import { violacionesAxe } from './ayudas/axe'

const contenido = (extra: Record<string, unknown> = {}) => ({
  clave: 'contacto',
  nombre: 'Escríbanos',
  accion: '/api/v1/contacto',
  metodo: 'POST',
  mensaje_exito: 'Gracias, recibimos su mensaje.',
  mensaje_error: 'No pudimos enviar su mensaje.',
  campos: [
    { nombre: 'nombre', tipo: 'texto', etiqueta: 'Nombre', ayuda: 'Como aparece en su documento', requerido: true, patron_validacion: null, mensaje_error: 'Escriba su nombre', valor_defecto: null, opciones: [] },
    { nombre: 'correo', tipo: 'correo', etiqueta: 'Correo electrónico', ayuda: null, requerido: true, patron_validacion: null, mensaje_error: null, valor_defecto: null, opciones: [] },
    { nombre: 'tema', tipo: 'seleccion', etiqueta: 'Tema', ayuda: null, requerido: false, patron_validacion: null, mensaje_error: null, valor_defecto: null, opciones: [{ valor: 'a', etiqueta: 'Asunto A' }] },
    { nombre: 'mensaje', tipo: 'texto_largo', etiqueta: 'Mensaje', ayuda: null, requerido: false, patron_validacion: null, mensaje_error: null, valor_defecto: null, opciones: [] },
    { nombre: 'acepto', tipo: 'casilla', etiqueta: 'Acepto el tratamiento de datos', ayuda: null, requerido: true, patron_validacion: null, mensaje_error: null, valor_defecto: null, opciones: [] },
  ],
  ...extra,
})

function montar(datos: Record<string, unknown>) {
  const bloque: Bloque = { tipo: 'formulario', orden: 1, ancla: 'contacto', clase_css: null, contenido: datos }
  return mount(BloqueCms, { attachTo: document.body, props: { bloque }, global: { stubs: { NuxtLink: RouterLinkStub } } })
}

async function llenar(m: ReturnType<typeof montar>, valores: Record<string, string | boolean>) {
  for (const [nombre, valor] of Object.entries(valores)) {
    const control = m.find(`[name="${nombre}"]`)
    if (typeof valor === 'boolean') await control.setValue(valor)
    else await control.setValue(valor)
  }
}

const respuestaJson = () => ({
  ok: true,
  redirected: false,
  type: 'basic',
  headers: new Headers({ 'content-type': 'application/json' }),
})

let montado: ReturnType<typeof montar> | undefined
const simulado = vi.fn()

beforeEach(() => {
  simulado.mockReset()
  vi.stubGlobal('fetch', simulado)
})

afterEach(() => {
  montado?.unmount()
  montado = undefined
  vi.unstubAllGlobals()
})

describe('formulario del CMS: dibujo', () => {
  it('dibuja cada campo con su etiqueta, la ayuda asociada y la acción propia', async () => {
    montado = montar(contenido())
    const form = montado.find('form')
    expect(form.attributes('action')).toBe('/api/v1/contacto')
    expect(form.attributes('method')).toBe('post')
    expect(montado.find('label[for="contacto-nombre"]').text()).toContain('Nombre')
    expect(montado.find('#contacto-nombre').attributes('aria-describedby')).toBe('contacto-nombre-ayuda')
    expect(montado.find('#contacto-correo').attributes('type')).toBe('email')
    expect(montado.find('#contacto-tema').element.tagName).toBe('SELECT')
    expect(montado.find('#contacto-mensaje').element.tagName).toBe('TEXTAREA')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it.each([
    ['una acción de otro dominio', { accion: 'https://otro.dominio/recoger' }],
    ['una acción relativa al protocolo', { accion: '//otro.dominio/x' }],
    ['el método GET', { metodo: 'GET' }],
    ['un campo de tipo desconocido', { campos: [{ nombre: 'x', tipo: 'oculto', etiqueta: 'X' }] }],
  ])('no dibuja nada con %s', (_descripcion, extra) => {
    montado = montar(contenido(extra))
    expect(montado.html()).toBe('<!--v-if-->')
  })
})

describe('formulario del CMS: casilla con valor por defecto (F-3)', () => {
  it('una casilla con valor por defecto «1» nace marcada', () => {
    const campos = [{ nombre: 'acepto', tipo: 'casilla', etiqueta: 'Acepto', ayuda: null, requerido: false, patron_validacion: null, mensaje_error: null, valor_defecto: '1', opciones: [] }]
    montado = montar(contenido({ campos }))
    expect((montado.find('#contacto-acepto').element as HTMLInputElement).checked).toBe(true)
  })
})

describe('formulario del CMS: envío', () => {
  it('con campos inválidos no envía y anuncia los errores con el mensaje del editor', async () => {
    montado = montar(contenido())
    await llenar(montado, { correo: 'sin-arroba' })
    await montado.find('form').trigger('submit')
    await flushPromises()

    expect(simulado).not.toHaveBeenCalled()
    const resumen = montado.find('[role="alert"]')
    expect(resumen.text()).toContain('Nombre: Escriba su nombre')
    expect(resumen.text()).toContain('Correo electrónico: Escriba un correo electrónico válido.')
    expect(document.activeElement).toBe(resumen.element)
    expect(montado.find('#contacto-nombre').attributes('aria-invalid')).toBe('true')
    expect(montado.find('#contacto-nombre').attributes('aria-describedby')).toBe('contacto-nombre-ayuda contacto-nombre-error')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('con datos válidos envía POST a la acción propia y muestra el mensaje de éxito', async () => {
    simulado.mockResolvedValue(respuestaJson())
    montado = montar(contenido())
    await llenar(montado, { nombre: 'Ana', correo: 'ana@ejemplo.test', acepto: true })
    await montado.find('form').trigger('submit')
    await flushPromises()

    expect(simulado).toHaveBeenCalledTimes(1)
    const [destino, opciones] = simulado.mock.calls[0] as [string, RequestInit]
    expect(destino).toBe('/api/v1/contacto')
    expect(opciones.method).toBe('POST')
    expect(opciones.credentials).toBe('same-origin')
    expect(opciones.redirect).toBe('manual')
    const datos = opciones.body as FormData
    expect(datos.get('nombre')).toBe('Ana')
    expect(datos.get('correo')).toBe('ana@ejemplo.test')
    expect(montado.find('[role="status"]').text()).toBe('Gracias, recibimos su mensaje.')
    expect(montado.find('form').exists()).toBe(false)
  })

  it.each([
    ['responde con error', () => simulado.mockResolvedValue({ ...respuestaJson(), ok: false })],
    ['responde 200 con una página HTML', () => simulado.mockResolvedValue({ ...respuestaJson(), headers: new Headers({ 'content-type': 'text/html' }) })],
    ['redirige a otra página', () => simulado.mockResolvedValue({ ...respuestaJson(), redirected: true })],
    ['no tiene red', () => simulado.mockRejectedValue(new Error('sin red'))],
  ])('si el servidor %s, muestra el mensaje de error y conserva lo escrito', async (_caso, preparar) => {
    preparar()
    montado = montar(contenido())
    await llenar(montado, { nombre: 'Ana', correo: 'ana@ejemplo.test', acepto: true })
    await montado.find('form').trigger('submit')
    await flushPromises()

    expect(montado.find('[role="alert"]').text()).toBe('No pudimos enviar su mensaje.')
    expect((montado.find('#contacto-nombre').element as HTMLInputElement).value).toBe('Ana')
  })
})
