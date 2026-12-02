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
import { buscarEnArbol, idsConRamas } from '../app/utils/organigrama'
import { violacionesAxe } from './ayudas/axe'

const NuxtLink = { props: ['to'], template: '<a :href="to"><slot /></a>' }

// Despacho → (Hacienda → Tesorería), Planeación; y Salud como segunda raíz.
const dependencias: DependenciaPublica[] = [
  { id: 1, uuid: 'u-1', nombre: 'Despacho del Alcalde', padre_id: null, orden: 1, responsable_nombre: 'Carlos Pérez', responsable_cargo: 'Alcalde' },
  { id: 2, uuid: 'u-2', nombre: 'Secretaría de Hacienda', padre_id: 1, orden: 1 },
  { id: 3, uuid: 'u-3', nombre: 'Tesorería', padre_id: 2, orden: 1 },
  { id: 4, uuid: 'u-4', nombre: 'Secretaría de Planeación', padre_id: 1, orden: 2 },
  { id: 5, uuid: 'u-5', nombre: 'Secretaría de Salud', padre_id: null, orden: 2 },
]

const montar = () =>
  mount(OrganigramaInteractivo, {
    attachTo: document.body,
    props: { entidad: 'Alcaldía Distrital de Santa Marta', dependencias },
    global: { stubs: { NuxtLink } },
  })

describe('idsConRamas', () => {
  it('devuelve solo las dependencias que tienen adscritas', () => {
    expect([...idsConRamas(arbolDependencias(dependencias))].sort()).toEqual([1, 2])
  })
})

describe('buscarEnArbol', () => {
  const arbol = arbolDependencias(dependencias)

  it('encuentra sin tildes y abre la ruta hasta cada coincidencia', () => {
    const resultado = buscarEnArbol(arbol, 'tesoreria')

    expect([...resultado.coincidencias]).toEqual([3])
    // Para ver Tesorería hay que abrir Despacho y Hacienda.
    expect([...resultado.abrir].sort()).toEqual([1, 2])
  })

  it('busca también por responsable y cargo', () => {
    expect([...buscarEnArbol(arbol, 'alcalde').coincidencias]).toEqual([1])
  })

  it('con el buscador vacío no marca ni abre nada', () => {
    const resultado = buscarEnArbol(arbol, '  ')

    expect(resultado.coincidencias.size).toBe(0)
    expect(resultado.abrir.size).toBe(0)
  })
})

describe('OrganigramaInteractivo', () => {
  it('la entidad es la raíz y el primer nivel se ve; las ramas profundas empiezan cerradas', () => {
    const w = montar()

    expect(w.find('.organigrama__raiz').text()).toContain('Alcaldía Distrital de Santa Marta')
    expect(w.text()).toContain('Despacho del Alcalde')
    expect(w.text()).toContain('Secretaría de Salud')
    // Hacienda y Planeación cuelgan de Despacho, que empieza cerrado.
    expect(w.find('[data-dependencia="2"]').exists()).toBe(false)
    w.unmount()
  })

  it('el botón de una rama dice cuántas adscritas tiene y abre o cierra con aria-expanded', async () => {
    const w = montar()
    const boton = w.get('[data-alternar="1"]')

    expect(boton.attributes('aria-expanded')).toBe('false')
    // Sin aria-label: el número visible forma parte del nombre accesible (WCAG 2.5.3).
    expect(boton.attributes('aria-label')).toBeUndefined()
    expect(boton.text().replace(/\s+/g, ' ')).toContain('2 dependencias adscritas a Despacho del Alcalde')

    await boton.trigger('click')

    expect(boton.attributes('aria-expanded')).toBe('true')
    expect(w.find('[data-dependencia="2"]').exists()).toBe(true)
    expect(w.get(`#${boton.attributes('aria-controls')}`).element.tagName).toBe('UL')
    w.unmount()
  })

  it('expandir todo muestra todas las ramas y contraer todo las cierra', async () => {
    const w = montar()

    await w.get('[data-accion="expandir"]').trigger('click')
    expect(w.find('[data-dependencia="3"]').exists()).toBe(true)

    await w.get('[data-accion="contraer"]').trigger('click')
    expect(w.find('[data-dependencia="2"]').exists()).toBe(false)
    w.unmount()
  })

  it('el buscador abre la rama, resalta la coincidencia y lo anuncia', async () => {
    const w = montar()

    await w.get('input[type="search"]').setValue('tesorería')

    const nodo = w.get('[data-dependencia="3"]')
    expect(nodo.classes()).toContain('organigrama__tarjeta--coincide')
    expect(w.get('[role="status"]').text()).toBe('1 dependencia coincide con «tesorería».')
    w.unmount()
  })

  it('cada dependencia enlaza a su ficha en el directorio de dependencias', () => {
    const w = montar()

    expect(w.get('[data-dependencia="1"] a').attributes('href')).toBe('/dependencias#dependencia-u-1')
    w.unmount()
  })

  it('el zoom cambia la escala con botones y se puede restablecer', async () => {
    const w = montar()
    const escena = () => w.get('.organigrama__escena').attributes('style') ?? ''

    await w.get('[data-accion="acercar"]').trigger('click')
    // `zoom` y no `transform: scale()`: el segundo no reduce el espacio que ocupa el organigrama,
    // y con 67 dependencias dejaba un hueco enorme debajo y un desplazamiento horizontal sin escalar.
    expect(escena()).toContain('zoom: 1.1')

    await w.get('[data-accion="restablecer"]').trigger('click')
    expect(escena()).toContain('zoom: 1')
    w.unmount()
  })

  it('no tiene violaciones de accesibilidad, ni cerrado ni con todo abierto', async () => {
    const w = montar()

    expect(await violacionesAxe(w.element)).toEqual([])

    await w.get('[data-accion="expandir"]').trigger('click')
    expect(await violacionesAxe(w.element)).toEqual([])
    w.unmount()
  })
})
