/**
 * SubirImagen — elegir una imagen sin el botón nativo en inglés, validando en el
 * cliente tipo y tamaño (el servidor vuelve a validar siempre) y exigiendo el alt.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, beforeAll } from 'vitest'

import SubirImagen from '../src/components/base/SubirImagen.vue'

beforeAll(() => {
  URL.createObjectURL = () => 'blob:prueba'
  URL.revokeObjectURL = () => undefined
})

const archivo = (nombre: string, tipo: string, bytes = 10) => new File([new Uint8Array(bytes)], nombre, { type: tipo })

async function elegir(w: ReturnType<typeof mount>, f: File) {
  const input = w.get('input[type="file"]')
  Object.defineProperty(input.element, 'files', { value: [f], configurable: true })
  await input.trigger('change')
}

describe('SubirImagen', () => {
  it('muestra un botón en español y no el texto nativo del navegador', () => {
    const w = mount(SubirImagen)
    expect(w.text()).toContain('Elegir una imagen')
    expect(w.get('input[type="file"]').classes()).toContain('sr-only')
    expect(w.get('input[type="file"]').attributes('accept')).toBe('image/png,image/jpeg,image/webp')
  })

  it('acepta una imagen válida: la anuncia y muestra su vista previa', async () => {
    const w = mount(SubirImagen)
    const f = archivo('foto.png', 'image/png')
    await elegir(w, f)

    expect(w.emitted('seleccionada')?.[0]).toEqual([f])
    expect(w.find('img').attributes('src')).toBe('blob:prueba')
    expect(w.text()).toContain('foto.png')
    expect(w.text()).toContain('Cambiar la imagen')
  })

  it.each([
    ['archivo.svg', 'image/svg+xml', 'Solo se aceptan imágenes PNG, JPG o WebP.'],
    ['doc.pdf', 'application/pdf', 'Solo se aceptan imágenes PNG, JPG o WebP.'],
    ['animada.gif', 'image/gif', 'Solo se aceptan imágenes PNG, JPG o WebP.'],
  ])('rechaza %s con un mensaje claro y sin emitir', async (nombre, tipo, mensaje) => {
    const w = mount(SubirImagen)
    await elegir(w, archivo(nombre, tipo))

    expect(w.emitted('seleccionada')).toBeUndefined()
    expect(w.get('[role="alert"]').text()).toBe(mensaje)
  })

  it('rechaza una imagen de más de 5 MB', async () => {
    const w = mount(SubirImagen)
    await elegir(w, archivo('grande.png', 'image/png', 5 * 1024 * 1024 + 1))

    expect(w.emitted('seleccionada')).toBeUndefined()
    expect(w.get('[role="alert"]').text()).toContain('5 MB')
  })

  it('con alt requerido muestra el campo y lo vincula con v-model', async () => {
    const w = mount(SubirImagen, { props: { pedirAlt: true, alt: '' } })
    expect(w.find('textarea, input[type="text"]').exists()).toBe(true)
    await w.get('textarea, input[type="text"]').setValue('Alcalde')
    expect(w.emitted('update:alt')?.[0]).toEqual(['Alcalde'])
  })

  it('muestra la imagen actual cuando ya hay una', () => {
    const w = mount(SubirImagen, { props: { actual: { url: '/x.png', alt: 'Antes' } } })
    expect(w.get('img').attributes('src')).toBe('/x.png')
    expect(w.text()).toContain('Cambiar la imagen')
  })

  it('un error externo (del servidor) se anuncia', () => {
    const w = mount(SubirImagen, { props: { error: 'La imagen es demasiado grande.' } })
    expect(w.get('[role="alert"]').text()).toBe('La imagen es demasiado grande.')
  })

  describe('con medidas esperadas (franja de la portada)', () => {
    const medidas = { anchoFranja: 1920, altoFranja: 667, ejemplo: '1920 × 667', lugar: 'la franja de la portada' }
    const medirComo = (ancho: number, alto: number) => async () => ({ ancho, alto })

    it.each([
      ['apaisada', 1920, 667],
      ['vertical', 1024, 1536],
      ['cuadrada', 1600, 1600],
      ['panorámica', 3200, 800],
      ['pequeña', 300, 200],
    ])('acepta una imagen %s y la emite: el servidor la adapta', async (_nombre, ancho, alto) => {
      const w = mount(SubirImagen, { props: { medidas, medir: medirComo(ancho, alto) } })
      const f = archivo('franja.png', 'image/png')
      await elegir(w, f)
      await flushPromises()

      expect(w.emitted('seleccionada')?.[0]).toEqual([f])
      expect(w.find('[role="alert"]').exists()).toBe(false)
    })

    it('dice que se ve completa, sin recortar, y que lo que sobre se rellena con una versión difuminada', async () => {
      const w = mount(SubirImagen, { props: { medidas, medir: medirComo(1024, 1536) } })
      await elegir(w, archivo('cartel.png', 'image/png'))
      await flushPromises()

      const nota = w.get('[data-adaptacion]').text()
      expect(nota).toContain('1920 × 667')
      expect(nota).toContain('sin recortar')
      expect(nota).toContain('difuminada')
      expect(w.text()).not.toMatch(/se recorta/i)
    })

    it('si ya tiene la franja, lo dice sin hablar de relleno', async () => {
      const w = mount(SubirImagen, { props: { medidas, medir: medirComo(1920, 667) } })
      await elegir(w, archivo('franja.png', 'image/png'))
      await flushPromises()

      const nota = w.get('[data-adaptacion]').text()
      expect(nota).toContain('1920 × 667')
      expect(nota).not.toContain('difuminada')
    })

    it('si hay que ampliarla la acepta pero avisa que puede verse borrosa, con un aviso que se anuncia', async () => {
      const w = mount(SubirImagen, { props: { medidas, medir: medirComo(300, 200) } })
      const f = archivo('chica.png', 'image/png')
      await elegir(w, f)
      await flushPromises()

      expect(w.emitted('seleccionada')?.[0]).toEqual([f])
      const aviso = w.get('[data-aviso-medidas]')
      expect(aviso.attributes('role')).toBe('status')
      expect(aviso.text()).toContain('borrosa')
    })

    it('si no puede leer las medidas deja pasar la imagen: el servidor valida siempre', async () => {
      const w = mount(SubirImagen, { props: { medidas, medir: async () => null } })
      const f = archivo('rara.png', 'image/png')
      await elegir(w, f)
      await flushPromises()

      expect(w.emitted('seleccionada')?.[0]).toEqual([f])
      expect(w.find('[data-adaptacion]').exists()).toBe(false)
    })

    it('la vista previa muestra la imagen completa (object-contain) sobre una copia difuminada, en un marco de la franja', async () => {
      const w = mount(SubirImagen, { props: { medidas, medir: medirComo(1024, 1536) } })
      await elegir(w, archivo('cartel.png', 'image/png'))
      await flushPromises()

      const marco = w.get('[data-franja]')
      expect(marco.attributes('style')).toMatch(/aspect-ratio: 1920 \/ 667/)
      const imagenes = marco.findAll('img')
      const fondo = imagenes.find((i) => i.attributes('aria-hidden') === 'true')
      const frente = imagenes.find((i) => i.attributes('aria-hidden') !== 'true')
      expect(fondo?.classes()).toContain('object-cover')
      expect(fondo?.classes().join(' ')).toMatch(/blur/)
      expect(fondo?.attributes('alt')).toBe('')
      expect(frente?.classes()).toContain('object-contain')
      expect(w.text()).toContain('la imagen completa, sin recortar')
    })

    it('la imagen que ya estaba también se ve en la franja', () => {
      const w = mount(SubirImagen, { props: { medidas, actual: { url: '/x.png', alt: 'Antes' } } })
      const frente = w.get('[data-franja]').findAll('img').find((i) => i.attributes('aria-hidden') !== 'true')
      expect(frente?.attributes('src')).toBe('/x.png')
      expect(frente?.attributes('alt')).toBe('Antes')
    })

    it('la ayuda dice que cualquier proporción sirve, que no se recorta y que se ajusta sola', () => {
      const w = mount(SubirImagen, { props: { medidas } })
      expect(w.text()).toContain('se ajusta sola')
      expect(w.text()).toContain('sin recortar')
      expect(w.text()).toContain('1920 × 667')
    })
  })
})
