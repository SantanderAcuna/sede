/**
 * El menú ofrece las vistas de subida de la Mediateca solo a quien puede crear archivos.
 *
 * Auditoría de Mediateca (A-8): «Imágenes» y «Documentos» abren con `archivos.ver`, como toda pantalla del módulo, y quien solo podía
 * ver las encontraba en el menú para toparse con un aviso de que no puede subir. Ahora el menú las oculta sin `archivos.crear`; la ruta
 * sigue abriendo con `archivos.ver` y explica por qué no hay zona de subida si se llega por la dirección.
 */
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import { permisoDeRuta } from '../src/config/permisos'
import AdminLayout from '../src/layouts/AdminLayout.vue'
import enrutador from '../src/router/index'
import { useSesionStore } from '../src/stores/sesion'

let vistaActual: ReturnType<typeof mount> | undefined

async function montarCon(permisos: string[]) {
  const pinia = createPinia()
  setActivePinia(pinia)
  await enrutador.push('/')
  await enrutador.isReady()
  useSesionStore().usuario = { id: 1, email: 'prueba@ejemplo.test', nombre: 'Prueba', permisos }
  vistaActual = mount(AdminLayout, { global: { plugins: [pinia, enrutador], stubs: { FaIcon: true, CommandPalette: true, AccessibilityBar: true } } })
  return vistaActual
}

const enlacesDeMediateca = (vista: ReturnType<typeof mount>): string[] => vista.findAll('#navegacion-principal nav a[href*="/contenido/medios"]').map((enlace) => enlace.text())

afterEach(() => {
  localStorage.clear()
  vistaActual?.unmount()
  vistaActual = undefined
})

describe('vistas de subida en el menú (A-8)', () => {
  it('con solo archivos.ver el menú ofrece «Todos los archivos» y nada para subir', async () => {
    const vista = await montarCon(['archivos.ver'])
    expect(enlacesDeMediateca(vista)).toEqual(['Todos los archivos'])
  })

  it('con archivos.ver y archivos.crear ofrece las tres vistas', async () => {
    const vista = await montarCon(['archivos.ver', 'archivos.crear'])
    expect(enlacesDeMediateca(vista)).toEqual(['Todos los archivos', 'Imágenes', 'Documentos'])
  })

  it('con el permiso comodín (super-administrador) ve las tres', async () => {
    const vista = await montarCon(['*'])
    expect(enlacesDeMediateca(vista)).toEqual(['Todos los archivos', 'Imágenes', 'Documentos'])
  })

  it('con archivos.crear pero sin archivos.ver no ve nada de la Mediateca: la ruta lo bloquearía', async () => {
    const vista = await montarCon(['archivos.crear'])
    expect(enlacesDeMediateca(vista)).toEqual([])
  })

  it('sin permisos de la Mediateca el grupo entero desaparece del menú', async () => {
    const vista = await montarCon(['noticias.ver'])
    expect(vista.findAll('#navegacion-principal nav button').map((boton) => boton.text())).not.toContain('Mediateca')
  })
})

describe('datos del menú', () => {
  it('solo las dos vistas de subida piden un permiso propio al menú: archivos.crear', () => {
    const conPermiso = GRUPOS_NAVEGACION.flatMap((grupo) => grupo.items).filter((item) => item.permiso !== undefined)
    expect(conPermiso.map((item) => [item.ruta, item.permiso])).toEqual([
      ['/contenido/medios/imagenes', 'archivos.crear'],
      ['/contenido/medios/documentos', 'archivos.crear'],
    ])
  })

  it('la ruta de cada vista de subida sigue abriendo con archivos.ver (el aviso explica si no se puede subir)', () => {
    expect(permisoDeRuta('/contenido/medios/imagenes')).toBe('archivos.ver')
    expect(permisoDeRuta('/contenido/medios/documentos')).toBe('archivos.ver')
  })
})
