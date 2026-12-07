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

import OrganigramaInteractivo from '../app/components/OrganigramaInteractivo.vue'
import { arbolDependencias, type DependenciaPublica } from '../app/utils/directorio'
import { buscarEnArbol, bandasDelOrganigrama, columnasDeApoyo } from '../app/utils/organigrama'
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
  mount(OrganigramaInteractivo, {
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

describe('columnasDeApoyo', () => {
  it('deja 5 a la izquierda y 7 a la derecha con doce oficinas, como el oficial', () => {
    const doce = Array.from({ length: 12 }, (_, i) => ({ id: i + 1, nombre: `O${i + 1}`, padre_id: null, hijas: [] }))
    const columnas = columnasDeApoyo(doce)

    expect([columnas.izquierda.length, columnas.derecha.length]).toEqual([5, 7])
    expect(columnas.izquierda[0]?.nombre).toBe('O1')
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

describe('OrganigramaInteractivo', () => {
  it('muestra todos los niveles, cada sector con su columna de secretaría y unidades', () => {
    const w = montar()

    expect(w.get('[data-columna="5"]').text()).toContain('Secretaría de Salud')
    expect(w.find('[data-dependencia="4"]').exists()).toBe(true)
    expect(w.text()).toContain('Nivel de Coordinación')
    expect(w.text()).toContain('Nivel de Ejecución')
    w.unmount()
  })

  it('cada dependencia enlaza a su propia vista y el sector no es un enlace', () => {
    const w = montar()

    expect(w.get('[data-dependencia="4"] a').attributes('href')).toBe('/dependencias/u-4')
    expect(w.find('[data-dependencia="5"] a').exists()).toBe(false)
    expect(w.get('[data-dependencia="6"] a').attributes('href')).toBe('/dependencias/u-6')
    w.unmount()
  })

  it('resalta lo que se busca y lo anuncia', async () => {
    const w = montar()
    await w.get('input').setValue('tesoreria')
    // La búsqueda abre la rama que contiene la coincidencia.

    expect(w.get('[data-dependencia="4"]').classes()).toContain('organigrama__caja--coincide')
    expect(w.get('[role="status"]').text()).toContain('1 dependencia coincide')
    w.unmount()
  })

  it('no tiene violaciones de accesibilidad', async () => {
    const w = montar()

    expect(await violacionesAxe(w.element as HTMLElement)).toEqual([])
    w.unmount()
  })
})

describe('nombres repetidos en el organigrama', () => {
  it('cada enlace repetido dice de qué unidad depende, también para un lector de pantalla', () => {
    const repetidas: DependenciaPublica[] = [
      { id: 1, uuid: 'u-1', nombre: 'Despacho', padre_id: null, orden: 1, tipo: 'despacho' },
      { id: 5, uuid: 'u-5', nombre: 'Sector Social', padre_id: 1, orden: 2, tipo: 'sector' },
      { id: 6, uuid: 'u-6', nombre: 'Secretaría de Salud', padre_id: 5, orden: 1, tipo: 'secretaria' },
      { id: 7, uuid: 'u-7', nombre: 'Secretaría de Cultura', padre_id: 5, orden: 2, tipo: 'secretaria' },
      { id: 8, uuid: 'u-8', nombre: 'Oficina de Apoyo', padre_id: 6, orden: 1, tipo: 'oficina' },
      { id: 9, uuid: 'u-9', nombre: 'Oficina de Apoyo', padre_id: 7, orden: 1, tipo: 'oficina' },
    ]
    const w = mount(OrganigramaInteractivo, {
      props: { entidad: 'Alcaldía', dependencias: repetidas },
      global: { stubs: { NuxtLink: { props: ['to'], template: '<a :href="to"><slot /></a>' } } },
    })

    expect(w.get('[data-dependencia="8"] a').text()).toBe('Oficina de Apoyo de Secretaría de Salud')
    expect(w.get('[data-dependencia="9"] a').text()).toBe('Oficina de Apoyo de Secretaría de Cultura')
    expect(w.get('[data-dependencia="6"] a').text()).toBe('Secretaría de Salud')
  })
})

