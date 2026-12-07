/**
 * P-1 · El botón de plegar el menú lateral cumple WCAG 2.5.3 (la etiqueta en el nombre).
 *
 * Su texto visible es «Colapsar»; el nombre accesible tiene que contenerlo, o quien controla la pantalla por voz
 * («clic en Colapsar») no lo encuentra. Plegado no hay texto visible, así que el nombre dice lo que hará.
 */
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it } from 'vitest'

import AdminLayout from '../src/layouts/AdminLayout.vue'
import enrutador from '../src/router/index'
import { useSesionStore } from '../src/stores/sesion'

async function montar() {
  const pinia = createPinia()
  setActivePinia(pinia)
  await enrutador.push('/')
  await enrutador.isReady()
  useSesionStore().usuario = { id: 1, email: 'prueba@ejemplo.test', nombre: 'Prueba Admin', permisos: ['*'] }
  return mount(AdminLayout, {
    global: { plugins: [pinia, enrutador], stubs: { FaIcon: true, CommandPalette: true, AccessibilityBar: true } },
  })
}

describe('botón de plegar el menú lateral (P-1)', () => {
  it('el nombre accesible contiene el texto visible y cambia al plegar', async () => {
    const vista = await montar()
    const boton = vista.get('button[aria-label$="el menú"][class*="border-t"]')

    expect(boton.text()).toBe('Colapsar')
    expect(boton.attributes('aria-label')?.toLowerCase()).toContain(boton.text().toLowerCase())

    await boton.trigger('click')
    expect(boton.text()).toBe('')
    expect(boton.attributes('aria-label')).toBe('Expandir el menú')
  })
})
