/**
 * Organigrama interactivo (1.2, diseño-01 §5.2), construido con la información de la BD.
 *
 * Toma la técnica de vue3-org-chart (nodo recursivo, conectores en CSS, abrir y
 * cerrar ramas, expandir/contraer todo) y le añade lo que esa librería no trae y
 * la Resolución 1519 exige: listas anidadas, botones con `aria-expanded`, uso
 * completo por teclado y un buscador que anuncia sus resultados.
 */
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import OrganigramaOficial from '../app/components/OrganigramaOficial.vue'
import { arbolDependencias, type DependenciaPublica } from '../app/utils/directorio'
import { buscarEnArbol, bandasDelOrganigrama } from '../app/utils/organigrama'
import { violacionesAxe } from './ayudas/axe'

const NuxtLink = { props: ['to'], template: '<a :href="to"><slot /></a>' }

// Despacho → (Hacienda → Tesorería), Planeación; y Salud como segunda raíz.
const dependencias: DependenciaPublica[] = [
  { id: 1, uuid: 'u-1', nombre: 'Despacho del Alcalde', padre_id: null, orden: 1, tipo: 'despacho' },
  { id: 2, uuid: 'u-2', nombre: 'Dirección Jurídica Distrital', padre_id: 1, orden: 1, tipo: 'direccion' },
  { id: 3, uuid: 'u-3', nombre: 'Secretaría de Hacienda', padre_id: 1, orden: 2, tipo: 'secretaria' },
  { id: 4, uuid: 'u-4', nombre: 'Dirección de Tesorería', padre_id: 3, orden: 1, tipo: 'direccion', responsable_nombre: 'Ana Pérez' },
  { id: 5, uuid: 'u-5', nombre: 'Sector Salud', padre_id: 1, orden: 3, tipo: 'sector' },
  { id: 6, uuid: 'u-6', nombre: 'Secretaría de Salud', padre_id: 5, orden: 1, tipo: 'secretaria' },
]

const montar = () =>
  mount(OrganigramaOficial, {
    attachTo: document.body,
    props: { entidad: 'Alcaldía Distrital de Santa Marta', dependencias },
    global: { stubs: { NuxtLink: { props: ['to'], template: '<a :href="to"><slot /></a>' } } },
  })

describe('bandasDelOrganigrama', () => {
  it('reparte apoyo, secretarías centrales y sectores como el organigrama oficial', () => {
    const bandas = bandasDelOrganigrama(arbolDependencias(dependencias))

    expect(bandas.apoyo.map((n) => n.nombre)).toEqual(['Dirección Jurídica Distrital'])
    expect(bandas.centrales.map((n) => n.nombre)).toEqual(['Secretaría de Hacienda'])
    expect(bandas.sectores.map((n) => n.nombre)).toEqual(['Sector Salud'])
    expect(bandas.sectores[0]?.hijas.map((n) => n.nombre)).toEqual(['Secretaría de Salud'])
  })
})

describe('buscarEnArbol', () => {
  const arbol = arbolDependencias(dependencias)

  it('encuentra por responsable, sin distinguir tildes ni mayúsculas', () => {
    expect([...buscarEnArbol(arbol, 'ana perez').coincidencias]).toEqual([4])
  })

  it('no marca nada con el texto vacío', () => {
    expect(buscarEnArbol(arbol, '  ').coincidencias.size).toBe(0)
  })
})

describe('OrganigramaOficial', () => {
  it('cada dependencia enlaza a su propia vista y el sector no es un enlace', () => {
    const w = montar()

    expect(w.get('[data-dependencia="4"] a').attributes('href')).toBe('/dependencias/u-4')
    expect(w.find('[data-dependencia="5"] > a').exists()).toBe(false)
    expect(w.get('[data-dependencia="6"] a').attributes('href')).toBe('/dependencias/u-6')
    w.unmount()
  })

  it('resalta lo que se busca y lo anuncia', async () => {
    const w = montar()
    await w.get('input').setValue('tesoreria')

    expect(w.get('[data-dependencia="4"]').classes()).toContain('organigrama__tarjeta--coincide')
    expect(w.get('[role="status"]').text()).toContain('Resaltadas: 1')
    w.unmount()
  })

  it('no tiene violaciones de accesibilidad', async () => {
    const w = montar()

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
    w.unmount()
  })
})
