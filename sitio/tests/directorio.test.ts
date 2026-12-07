/**
 * Organigrama (1.2) y directorio institucional (1.4) del sitio público.
 *
 * Se prueba la lógica pura que alimenta las dos páginas: el árbol de
 * dependencias (la versión accesible del organigrama que exige la Resolución
 * 1519, Anexo 1), el buscador de dependencias, el orden de las sedes y la
 * agrupación de horarios por días consecutivos (diseño-01 §5.4).
 */
import { telefonoDeDependencia } from '../app/utils/directorio'
import { describe, expect, it } from 'vitest'

import {
  agruparHorarios,
  arbolDependencias,
  filtrarDependencias,
  ordenarSedes,
  type DependenciaPublica,
} from '../app/utils/directorio'

const dependencia = (extra: Partial<DependenciaPublica>): DependenciaPublica => ({
  id: 1,
  nombre: 'Despacho',
  padre_id: null,
  orden: 1,
  ...extra,
})

describe('arbolDependencias', () => {
  it('anida cada dependencia bajo su padre y respeta el orden declarado', () => {
    // Hacienda tiene orden 2 y Planeación orden 1: el orden manda sobre el nombre.
    const arbol = arbolDependencias([
      dependencia({ id: 1, nombre: 'Despacho del Alcalde' }),
      dependencia({ id: 2, nombre: 'Hacienda', padre_id: 1, orden: 2 }),
      dependencia({ id: 3, nombre: 'Planeación', padre_id: 1, orden: 1 }),
      dependencia({ id: 4, nombre: 'Tesorería', padre_id: 2, orden: 1 }),
    ])

    expect(arbol).toHaveLength(1)
    expect(arbol[0]?.nombre).toBe('Despacho del Alcalde')
    expect(arbol[0]?.hijas.map((hija) => hija.nombre)).toEqual(['Planeación', 'Hacienda'])
    expect(arbol[0]?.hijas[1]?.hijas.map((hija) => hija.nombre)).toEqual(['Tesorería'])
  })

  it('publica como raíz una dependencia cuyo padre no está publicado', () => {
    // Si el padre se retiró, la hija no puede desaparecer del organigrama.
    const arbol = arbolDependencias([dependencia({ id: 9, nombre: 'Oficina huérfana', padre_id: 77 })])

    expect(arbol.map((nodo) => nodo.nombre)).toEqual(['Oficina huérfana'])
  })

  it('devuelve una lista vacía cuando no hay dependencias', () => {
    expect(arbolDependencias([])).toEqual([])
  })
})

describe('filtrarDependencias', () => {
  const lista = [
    dependencia({ id: 1, nombre: 'Secretaría de Planeación' }),
    dependencia({ id: 2, nombre: 'Secretaría de Hacienda', responsable_nombre: 'Ana Pérez' }),
  ]

  it('busca sin distinguir tildes ni mayúsculas', () => {
    expect(filtrarDependencias(lista, 'PLANEACION').map((d) => d.id)).toEqual([1])
  })

  it('busca también por el responsable', () => {
    expect(filtrarDependencias(lista, 'perez').map((d) => d.id)).toEqual([2])
  })

  it('con el buscador vacío devuelve todas, ordenadas por nombre', () => {
    expect(filtrarDependencias(lista, '   ').map((d) => d.id)).toEqual([2, 1])
  })
})

describe('ordenarSedes', () => {
  it('pone la sede principal primero', () => {
    const sedes = ordenarSedes([
      { id: 1, nombre: 'Sede norte', direccion: 'Calle 1', es_principal: false },
      { id: 2, nombre: 'Palacio', direccion: 'Calle 14', es_principal: true },
    ])

    expect(sedes.map((sede) => sede.id)).toEqual([2, 1])
  })
})

describe('agruparHorarios', () => {
  // La hora sale de Intl (es-CO), que separa «a. m.» con espacios de no separación.
  const plano = (texto: string): string => texto.replace(/\s/g, ' ')
  const franja = (dia: number, inicio: string, fin: string) => ({ dia_semana: dia, hora_inicio: inicio, hora_fin: fin })

  it('una fila por tramo de días, con sus franjas en una línea (como monteria.gov.co)', () => {
    const horarios = [1, 2, 3, 4, 5].flatMap((dia) => [franja(dia, '08:00', '12:00'), franja(dia, '14:00', '18:00')])
    const filas = agruparHorarios(horarios)

    expect(filas.map((fila) => fila.dias)).toEqual(['Lunes a viernes'])
    expect(plano(filas[0]?.horario ?? '')).toBe('8:00 a. m. a 12:00 p. m., 2:00 p. m. a 6:00 p. m.')
  })

  it('no agrupa días que no son consecutivos', () => {
    // Lunes y viernes con el mismo horario no son «lunes a viernes».
    const filas = agruparHorarios([franja(5, '14:00', '18:00'), franja(1, '14:00', '18:00')])

    expect(filas.map((fila) => fila.dias)).toEqual(['Lunes', 'Viernes'])
  })

  it('separa los días con horario distinto aunque sean consecutivos', () => {
    // El sábado solo atiende en la mañana: no puede entrar en «lunes a sábado».
    const filas = agruparHorarios([
      ...[1, 2, 3, 4, 5].map((dia) => franja(dia, '08:00', '17:00')),
      franja(6, '08:00', '12:00'),
    ])

    expect(filas.map((fila) => [fila.dias, plano(fila.horario)])).toEqual([
      ['Lunes a viernes', '8:00 a. m. a 5:00 p. m.'],
      ['Sábado', '8:00 a. m. a 12:00 p. m.'],
    ])
  })

  it('sin horarios no hay filas', () => {
    expect(agruparHorarios([])).toEqual([])
  })
})

describe('telefonoDeDependencia', () => {
  const base = { id: 1, nombre: 'Salud', padre_id: null }

  it('prefiere el propio y si no tiene dice que es el conmutador', () => {
    expect(telefonoDeDependencia({ ...base, telefonos: ['+57 605 111'] }, '605 999')).toBe('+57 605 111')
    expect(telefonoDeDependencia({ ...base, extension: '12' }, '605 999')).toBe('Conmutador 605 999 · Ext. 12')
    expect(telefonoDeDependencia(base, '')).toBe('')
  })
})
