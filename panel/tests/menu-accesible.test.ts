/**
 * El menú lateral accesible: el cajón móvil se comporta como un diálogo modal, los enlaces de solo icono tienen nombre y los botones
 * de grupo dicen qué lista controlan.
 *
 * Auditoría de Mediateca (2026-12-07): M-1 (el foco se quedaba fuera del cajón, Esc no lo cerraba y el contenido seguía tabulable),
 * M-2 (80 enlaces del menú plegado se nombraban solo con `title`) y M-3 (los botones de grupo no tenían `aria-controls`).
 */
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import AdminLayout from '../src/layouts/AdminLayout.vue'
import enrutador from '../src/router/index'
import { useSesionStore } from '../src/stores/sesion'
import { violacionesDeAxe } from './ayudas/axe'

let vistaActual: ReturnType<typeof mount> | undefined

async function montar() {
  const pinia = createPinia()
  setActivePinia(pinia)
  await enrutador.push('/')
  await enrutador.isReady()
  useSesionStore().usuario = { id: 1, email: 'prueba@ejemplo.test', nombre: 'Prueba Admin', permisos: ['*'] }
  vistaActual = mount(AdminLayout, {
    attachTo: document.body,
    global: { plugins: [pinia, enrutador], stubs: { FaIcon: true, CommandPalette: true, AccessibilityBar: true } },
  })
  return vistaActual
}

afterEach(() => {
  // El menú recuerda si estaba plegado en el almacenamiento local: cada caso empieza con el menú como viene de fábrica.
  localStorage.clear()
  vistaActual?.unmount()
  vistaActual = undefined
  document.body.innerHTML = ''
})

describe('el cajón del menú en móvil (M-1)', () => {
  const botonDelMenu = (vista: ReturnType<typeof mount>) => vista.get('header button[aria-controls="navegacion-principal"]')

  it('cerrado, el menú no es un diálogo y el contenido responde', async () => {
    const vista = await montar()
    const menu = vista.get('#navegacion-principal')
    expect(menu.attributes('role')).toBeUndefined()
    expect(menu.attributes('aria-modal')).toBeUndefined()
    expect(vista.get('#contenido-principal').element.closest('[inert]')).toBeNull()
    expect(botonDelMenu(vista).attributes('aria-expanded')).toBe('false')
  })

  it('al abrirlo es un diálogo modal, el contenido queda inerte y el foco pasa al botón de cerrar dentro del menú', async () => {
    const vista = await montar()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()

    const menu = vista.get('#navegacion-principal')
    expect(menu.attributes('role')).toBe('dialog')
    expect(menu.attributes('aria-modal')).toBe('true')
    expect(vista.get('#contenido-principal').element.closest('[inert]')).not.toBeNull()
    const cerrar = menu.get('button[aria-label="Cerrar el menú de navegación"]')
    expect(document.activeElement).toBe(cerrar.element)
  })

  it('Esc lo cierra, quita lo inerte y devuelve el foco al botón que lo abrió', async () => {
    const vista = await montar()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    await vista.get('#navegacion-principal').trigger('keydown', { key: 'Escape' })
    await vista.vm.$nextTick()

    expect(vista.get('#navegacion-principal').attributes('role')).toBeUndefined()
    expect(vista.get('#contenido-principal').element.closest('[inert]')).toBeNull()
    expect(document.activeElement).toBe(botonDelMenu(vista).element)
  })

  it('Esc cierra el cajón aunque el foco no esté dentro del menú', async () => {
    const vista = await montar()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await vista.vm.$nextTick()
    expect(vista.get('#navegacion-principal').attributes('role')).toBeUndefined()
  })

  it('el enlace «Saltar al contenido principal» queda inerte: su destino lo está mientras el cajón se muestra', async () => {
    const vista = await montar()
    expect(vista.get('a.salto-contenido').attributes('inert')).toBeUndefined()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    expect(vista.get('a.salto-contenido').attributes('inert')).toBeDefined()
  })

  it('el botón flotante de accesibilidad también queda inerte mientras el cajón está abierto', async () => {
    const vista = await montar()
    expect(vista.find('accessibility-bar-stub').attributes('inert')).toBeUndefined()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    expect(vista.find('accessibility-bar-stub').attributes('inert')).toBeDefined()
  })

  it('el botón de cerrar del menú y el fondo también lo cierran y devuelven el foco', async () => {
    const vista = await montar()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    await vista.get('#navegacion-principal button[aria-label="Cerrar el menú de navegación"]').trigger('click')
    await vista.vm.$nextTick()
    expect(vista.get('#navegacion-principal').attributes('role')).toBeUndefined()
    expect(document.activeElement).toBe(botonDelMenu(vista).element)

    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    await vista.get('div.fixed.inset-0').trigger('click')
    await vista.vm.$nextTick()
    expect(vista.get('#navegacion-principal').attributes('role')).toBeUndefined()
  })

  it('con el cajón abierto axe no encuentra violaciones', async () => {
    const vista = await montar()
    await botonDelMenu(vista).trigger('click')
    await vista.vm.$nextTick()
    expect(await violacionesDeAxe(document.body)).toEqual([])
  })
})

describe('los enlaces del menú plegado (M-2)', () => {
  it('cada enlace de solo icono se llama con su nombre, no solo con `title`', async () => {
    const vista = await montar()
    await vista.get('button[aria-label="Colapsar el menú"]').trigger('click')
    const enlaces = vista.findAll('#navegacion-principal nav a')
    const esperados = GRUPOS_NAVEGACION.flatMap((grupo) => grupo.items.map((item) => item.label))
    expect(enlaces.map((enlace) => enlace.attributes('aria-label'))).toEqual(esperados)
    expect(enlaces.every((enlace) => enlace.attributes('title') === enlace.attributes('aria-label'))).toBe(true)
  })

  it('con el menú expandido el nombre sale del texto visible y no se repite en aria-label', async () => {
    const vista = await montar()
    const enlaces = vista.findAll('#navegacion-principal nav a')
    expect(enlaces.every((enlace) => enlace.attributes('aria-label') === undefined)).toBe(true)
  })
})

describe('los botones de grupo (M-3)', () => {
  it('cada uno declara con aria-controls la lista que pliega, y esa lista existe', async () => {
    const vista = await montar()
    const botones = vista.findAll('#navegacion-principal nav button[aria-expanded]')
    expect(botones.length).toBeGreaterThan(0)
    for (const boton of botones) {
      const id = boton.attributes('aria-controls')
      expect(id, boton.text()).toMatch(/^grupo-/)
      expect(vista.find(`ul#${id}`).exists(), `lista ${id}`).toBe(true)
    }
  })

  it('el menú expandido no tiene violaciones de axe', async () => {
    await montar()
    expect(await violacionesDeAxe(document.body)).toEqual([])
  })
})
