/**
 * Las migas de pan de la cabecera en la Mediateca: el mismo nombre que el menú, sin un nivel «Medios» que no existe.
 *
 * Auditoría de Mediateca (A-6): en «Todos los archivos» decía `Inicio › Contenido › Mediateca` y en Imágenes y Documentos
 * `Inicio › Contenido › Medios › Mediateca: Imágenes`.
 */
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, describe, expect, it } from 'vitest'

import AdminLayout from '../src/layouts/AdminLayout.vue'
import enrutador from '../src/router/index'
import { useSesionStore } from '../src/stores/sesion'

let vistaActual: ReturnType<typeof mount> | undefined

async function migasEn(ruta: string): Promise<string> {
  const pinia = createPinia()
  setActivePinia(pinia)
  // La primera navegación pide la sesión al servidor y, sin servidor, la deja vacía: el usuario se fija después y recién entonces se va a la ruta.
  await enrutador.push('/')
  await enrutador.isReady()
  useSesionStore().usuario = { id: 1, email: 'prueba@ejemplo.test', nombre: 'Prueba Admin', permisos: ['*'] }
  await enrutador.push(ruta)
  vistaActual = mount(AdminLayout, { global: { plugins: [pinia, enrutador], stubs: { FaIcon: true, CommandPalette: true, AccessibilityBar: true } } })
  return vistaActual
    .get('nav[aria-label="Migas de pan"]')
    .text()
    .replace(/\s*\/\s*/g, ' > ')
}

afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('migas de la Mediateca', () => {
  it.each([
    ['/contenido/medios', 'Inicio > Contenido > Mediateca'],
    ['/contenido/medios/imagenes', 'Inicio > Contenido > Mediateca > Imágenes'],
    ['/contenido/medios/documentos', 'Inicio > Contenido > Mediateca > Documentos'],
  ])('%s: %s', async (ruta, esperado) => {
    expect(await migasEn(ruta)).toBe(esperado)
  })

  it('«Mediateca» enlaza a Todos los archivos y la página actual no se enlaza', async () => {
    await migasEn('/contenido/medios/imagenes')
    const enlaces = vistaActual!.get('nav[aria-label="Migas de pan"]').findAll('a')
    expect(enlaces.map((enlace) => enlace.text())).toEqual(['Inicio', 'Mediateca'])
    expect(enlaces[1]!.attributes('href')).toBe('/admin/contenido/medios')
    expect(vistaActual!.get('nav[aria-label="Migas de pan"] [aria-current="page"]').text()).toBe('Imágenes')
  })

  it('el título del documento sigue diciendo «Mediateca: Imágenes»: la miga corta no lo cambia', async () => {
    await migasEn('/contenido/medios/imagenes')
    expect(enrutador.currentRoute.value.meta.titulo).toBe('Mediateca: Imágenes')
    expect(enrutador.currentRoute.value.meta.miga).toBe('Imágenes')
  })
})
