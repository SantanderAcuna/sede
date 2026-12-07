/**
 * Avatar de un funcionario: la foto de la mediateca cuando existe y el icono de usuario cuando no
 * hay foto o la imagen no carga. La imagen es decorativa porque el nombre va escrito al lado.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import AvatarFuncionario from '../app/components/AvatarFuncionario.vue'
import { violacionesAxe } from './ayudas/axe'

describe('AvatarFuncionario', () => {
  it('con foto muestra la imagen decorativa', () => {
    const w = mount(AvatarFuncionario, { props: { fotoUrl: '/api/v1/servidores/p-1/foto' } })

    expect(w.get('img').attributes()).toMatchObject({ src: '/api/v1/servidores/p-1/foto', alt: '' })
    expect(w.find('[data-sin-foto]').exists()).toBe(false)
  })

  it('sin foto muestra el icono de usuario oculto a los lectores de pantalla', () => {
    const w = mount(AvatarFuncionario, { props: { fotoUrl: null } })

    expect(w.find('img').exists()).toBe(false)
    expect(w.get('[data-sin-foto]').attributes('aria-hidden')).toBe('true')
  })

  it('si la imagen no carga vuelve al icono, y si cambia la foto lo intenta de nuevo', async () => {
    const w = mount(AvatarFuncionario, { props: { fotoUrl: '/rota.png' } })

    await w.get('img').trigger('error')
    expect(w.find('img').exists()).toBe(false)
    expect(w.find('[data-sin-foto]').exists()).toBe(true)

    await w.setProps({ fotoUrl: '/nueva.png' })
    expect(w.get('img').attributes('src')).toBe('/nueva.png')
  })

  it('no tiene violaciones de accesibilidad', async () => {
    const w = mount(AvatarFuncionario, { attachTo: document.body, props: { fotoUrl: null } })

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
    w.unmount()
  })
})
