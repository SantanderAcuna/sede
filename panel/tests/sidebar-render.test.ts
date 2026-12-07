/**
 * Lo que el sidebar DIBUJA, no solo lo que declara `navegacion.ts`.
 *
 * `sidebar-matriz.test.ts` fija los datos; esta prueba monta `AdminLayout` con una sesión de super-administrador
 * y mira el HTML: un solo nivel de collapse (la sección de la columna B), la sección con un solo módulo como
 * enlace directo, la marca «Pendiente» en lo que aún no existe, y ni un nombre ni una ruta repetidos a la vista.
 */
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'

import { GRUPOS_NAVEGACION } from '../src/config/navegacion'
import AdminLayout from '../src/layouts/AdminLayout.vue'
import enrutador from '../src/router/index'
import { useSesionStore } from '../src/stores/sesion'

async function montar() {
  const pinia = createPinia()
  setActivePinia(pinia)
  // Primero se navega: el guardia del enrutador pide la sesión al servidor en la primera navegación y, sin
  // servidor, la deja vacía. El usuario se fija DESPUÉS, justo antes de montar el layout.
  await enrutador.push('/')
  await enrutador.isReady()
  useSesionStore().usuario = { id: 1, email: 'prueba@ejemplo.test', nombre: 'Prueba Admin', permisos: ['*'] }
  return mount(AdminLayout, {
    global: { plugins: [pinia, enrutador], stubs: { FaIcon: true, CommandPalette: true, AccessibilityBar: true } },
  })
}

describe('AdminLayout — el sidebar dibujado', () => {
  let nav: ReturnType<Awaited<ReturnType<typeof montar>>['find']>

  beforeEach(async () => {
    nav = (await montar()).find('nav[class*="panel-scroll"]')
  })

  it('hay una cabecera plegable por cada sección con varios módulos, y ninguna con uno solo', () => {
    const conVarios = GRUPOS_NAVEGACION.filter((g) => g.items.length > 1).map((g) => g.label)
    const cabeceras = nav.findAll('button[aria-expanded]').map((b) => b.text())
    expect(cabeceras).toEqual(conVarios)
  })

  it('un solo nivel de collapse: ningún botón plegable dentro de una lista', () => {
    expect(nav.findAll('ul button').length).toBe(0)
  })

  it('cada enlace del menú lleva a una ruta distinta, y no hay dos con el mismo nombre', () => {
    const enlaces = nav.findAll('a')
    const rutas = enlaces.map((a) => a.attributes('href'))
    const destinos = GRUPOS_NAVEGACION.flatMap((g) => g.items).map((i) => enrutador.resolve(i.ruta).href)
    const nombres = enlaces.map((a) => a.text().replace(/Pendiente$/, '').trim())
    expect(enlaces.length).toBe(GRUPOS_NAVEGACION.flatMap((g) => g.items).length)
    expect(rutas.filter((r, i) => rutas.indexOf(r) !== i)).toEqual([])
    expect([...rutas].sort()).toEqual([...destinos].sort())
    expect(nombres.filter((n, i) => nombres.indexOf(n) !== i)).toEqual([])
  })

  it('lo que aún no existe sigue visible y dice «Pendiente»; lo que existe, no', () => {
    const pendientes = GRUPOS_NAVEGACION.flatMap((g) => g.items).filter((i) => i.enConstruccion === true).length
    const marcados = nav.findAll('a').filter((a) => a.text().endsWith('Pendiente')).length
    expect(marcados).toBe(pendientes)
    expect(pendientes).toBeGreaterThan(30)
  })

  it('una sección con un solo módulo se ve como su enlace, sin cabecera propia', () => {
    const destino = enrutador.resolve('/servicios/tramites').href
    const tramites = nav.findAll('a').filter((a) => a.attributes('href') === destino)
    expect(tramites).toHaveLength(1)
    expect(nav.findAll('button').some((b) => b.text() === 'Trámites')).toBe(false)
  })
})
