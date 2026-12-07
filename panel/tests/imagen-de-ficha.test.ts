/**
 * ImagenDeFicha — la imagen de una dependencia o de un servidor, guardada en la mediateca:
 * se ve, se cambia con «Guardar imagen», se quita con «Quitar imagen» y, sin permiso de edición,
 * solo se ve. Los errores del servidor se muestran con palabras, sin perder la imagen elegida.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { beforeAll, describe, expect, it, vi } from 'vitest'

import ImagenDeFicha from '../src/components/ImagenDeFicha.vue'

beforeAll(() => {
  URL.createObjectURL = () => 'blob:prueba'
  URL.revokeObjectURL = () => undefined
})

const archivo = new File([new Uint8Array(10)], 'foto.png', { type: 'image/png' })

const montar = (extra: Record<string, unknown> = {}) => {
  const guardar = vi.fn().mockResolvedValue(undefined)
  const quitar = vi.fn().mockResolvedValue(undefined)
  const w = mount(ImagenDeFicha, {
    props: { titulo: 'Foto del servidor', url: null, descripcion: 'Foto del servidor', puedeEditar: true, guardar, quitar, ...extra },
  })

  return { w, guardar, quitar }
}

async function elegir(w: ReturnType<typeof mount>) {
  const input = w.get('input[type="file"]')
  Object.defineProperty(input.element, 'files', { value: [archivo], configurable: true })
  await input.trigger('change')
}

const boton = (w: ReturnType<typeof mount>, texto: string) => w.findAll('button').find((b) => b.text().includes(texto))

describe('ImagenDeFicha', () => {
  it('sin imagen no deja guardar hasta elegir una y no ofrece quitar', () => {
    const { w } = montar()

    expect(w.get('h3').text()).toBe('Foto del servidor')
    expect(boton(w, 'Guardar imagen')?.attributes('disabled')).toBeDefined()
    expect(boton(w, 'Quitar imagen')).toBeUndefined()
  })

  it('al elegir y guardar sube el archivo y avisa que cambió', async () => {
    const { w, guardar } = montar()
    await elegir(w)
    await boton(w, 'Guardar imagen')!.trigger('click')
    await flushPromises()

    expect(guardar).toHaveBeenCalledWith(archivo)
    expect(w.emitted('cambiada')).toHaveLength(1)
  })

  it('con imagen la muestra con una marca para saltar la caché y permite quitarla', async () => {
    const { w, quitar } = montar({ url: '/api/v1/servidores/p-1/foto' })

    expect(w.get('img').attributes('src')).toMatch(/^\/api\/v1\/servidores\/p-1\/foto\?v=\d+$/)
    await boton(w, 'Quitar imagen')!.trigger('click')
    await flushPromises()

    expect(quitar).toHaveBeenCalledTimes(1)
    expect(w.emitted('cambiada')).toHaveLength(1)
  })

  it('si el servidor la rechaza muestra el motivo y no avisa que cambió', async () => {
    const { w, guardar } = montar()
    guardar.mockRejectedValue(new Error('La imagen debe ser PNG, JPG o WebP.'))
    await elegir(w)
    await boton(w, 'Guardar imagen')!.trigger('click')
    await flushPromises()

    expect(w.emitted('cambiada')).toBeUndefined()
    expect(w.get('[role="alert"]').exists()).toBe(true)
  })

  it('sin permiso de edición solo se ve: no hay selector ni botones', () => {
    const { w } = montar({ puedeEditar: false, url: '/api/v1/servidores/p-1/foto' })

    expect(w.find('input[type="file"]').exists()).toBe(false)
    expect(w.findAll('button')).toHaveLength(0)
    expect(w.get('img').attributes('alt')).toBe('Foto del servidor')
  })
})
