/**
 * Los esquemas Zod de los formularios de la Mediateca: los límites del servidor y los mensajes en español.
 */
import { describe, expect, it } from 'vitest'

import {
  LIMITES_DE_FICHA,
  LIMITE_DE_BUSQUEDA,
  LIMITES_DE_MOTIVO,
  ORDENES_DE_MEDIOS,
  esquemaDeRetiro,
  TIPOS_DE_MEDIO,
  esquemaDeBusqueda,
  esquemaDeFicha,
  esquemaDeLote,
  mensajeDeCampo,
} from '../src/views/admin/contenido/medios-esquemas'

const ficha = { nombre: 'Escudo', alt_defecto: '', es_decorativo: false, credito: '', licencia: '', es_publico: true }

describe('esquemaDeFicha', () => {
  it('acepta la ficha con campos vacíos: nombre y texto alternativo son opcionales', () => {
    expect(esquemaDeFicha.safeParse({ ...ficha, nombre: '' }).success).toBe(true)
  })

  it.each([
    ['nombre', LIMITES_DE_FICHA.nombre, 'El nombre'],
    ['alt_defecto', LIMITES_DE_FICHA.alt_defecto, 'El texto alternativo'],
    ['credito', LIMITES_DE_FICHA.credito, 'El crédito'],
    ['licencia', LIMITES_DE_FICHA.licencia, 'La licencia'],
  ] as const)('%s acepta hasta %i caracteres y el siguiente se rechaza con su mensaje', (campo, limite, sujeto) => {
    expect(esquemaDeFicha.safeParse({ ...ficha, [campo]: 'a'.repeat(limite) }).success).toBe(true)
    const resultado = esquemaDeFicha.safeParse({ ...ficha, [campo]: 'a'.repeat(limite + 1) })
    expect(resultado.success).toBe(false)
    expect(resultado.error?.issues[0]?.message).toBe(`${sujeto} no puede pasar de ${limite} caracteres.`)
  })

  it('es_publico tiene que ser verdadero o falso', () => {
    expect(esquemaDeFicha.safeParse({ ...ficha, es_publico: 'sí' }).success).toBe(false)
  })
})

describe('esquemaDeBusqueda', () => {
  it('acepta búsqueda vacía y los tipos que el servidor puede guardar hoy: imagen y documento', () => {
    expect([...TIPOS_DE_MEDIO]).toEqual(['imagen', 'documento'])
    for (const tipo of ['', 'imagen', 'documento']) {
      expect(esquemaDeBusqueda.safeParse({ q: '', tipo, orden: 'recientes', estado: 'activos' }).success).toBe(true)
    }
  })

  it('rechaza un tipo que no está en la lista y una búsqueda demasiado larga', () => {
    for (const ajeno of ['exe', 'video', 'audio', 'svg']) {
      const tipo = esquemaDeBusqueda.safeParse({ q: '', tipo: ajeno, orden: 'recientes', estado: 'activos' })
      expect(tipo.error?.issues[0]?.message, ajeno).toBe('Elija uno de los tipos de la lista.')
    }
    const larga = esquemaDeBusqueda.safeParse({ q: 'a'.repeat(LIMITE_DE_BUSQUEDA + 1), tipo: '', orden: 'recientes', estado: 'activos' })
    expect(larga.error?.issues[0]?.message).toBe(`La búsqueda no puede pasar de ${LIMITE_DE_BUSQUEDA} caracteres.`)
  })
})

describe('orden de la búsqueda', () => {
  it('acepta los cuatro órdenes de la API y rechaza cualquier otro', () => {
    for (const orden of ORDENES_DE_MEDIOS.map((o) => o.codigo)) {
      expect(esquemaDeBusqueda.safeParse({ q: '', tipo: '', orden, estado: 'activos' }).success, orden).toBe(true)
    }
    for (const ajeno of ['', 'precio', 'RECIENTES', 'created_at']) {
      const resultado = esquemaDeBusqueda.safeParse({ q: '', tipo: '', orden: ajeno, estado: 'activos' })
      expect(resultado.error?.issues[0]?.message, ajeno).toBe('Elija uno de los órdenes de la lista.')
    }
  })

  it('el primer orden de la lista es el de omisión de la API: recientes', () => {
    expect(ORDENES_DE_MEDIOS[0].codigo).toBe('recientes')
  })
})

describe('estado de la búsqueda y motivo del retiro', () => {
  it('«estado» acepta activos y retirados, y nada más', () => {
    for (const estado of ['activos', 'retirados']) expect(esquemaDeBusqueda.safeParse({ q: '', tipo: '', orden: 'recientes', estado }).success, estado).toBe(true)
    for (const ajeno of ['', 'todos', 'RETIRADOS']) {
      expect(esquemaDeBusqueda.safeParse({ q: '', tipo: '', orden: 'recientes', estado: ajeno }).error?.issues[0]?.message, ajeno).toBe('Elija activos o retirados.')
    }
  })

  it('el motivo del retiro se recorta, pide al menos 3 caracteres y admite hasta 500', () => {
    expect(esquemaDeRetiro.safeParse({ motivo_retiro: '  Duplicada  ' }).data).toEqual({ motivo_retiro: 'Duplicada' })
    for (const corto of ['', '  ', 'ab'])
      expect(esquemaDeRetiro.safeParse({ motivo_retiro: corto }).error?.issues[0]?.message, corto).toBe('Escriba por qué se retira el medio (al menos 3 caracteres).')
    expect(esquemaDeRetiro.safeParse({ motivo_retiro: 'x'.repeat(LIMITES_DE_MOTIVO.maximo) }).success).toBe(true)
    expect(esquemaDeRetiro.safeParse({ motivo_retiro: 'x'.repeat(LIMITES_DE_MOTIVO.maximo + 1) }).error?.issues[0]?.message).toBe('El motivo admite hasta 500 caracteres.')
  })
})

describe('esquemaDeLote', () => {
  it('valida lo común y cada archivo de la cola por su posición', () => {
    const lote = {
      credito: '',
      licencia: '',
      es_publico: true,
      archivos: [
        { id: 1, nombre: 'a', alt_defecto: '', es_decorativo: false },
        { id: 2, nombre: 'b'.repeat(251), alt_defecto: '', es_decorativo: false },
      ],
    }
    const resultado = esquemaDeLote.safeParse(lote)
    expect(resultado.success).toBe(false)
    expect(resultado.error?.issues[0]?.path).toEqual(['archivos', 1, 'nombre'])
  })

  it('una cola vacía es válida', () => {
    expect(esquemaDeLote.safeParse({ credito: '', licencia: '', es_publico: false, archivos: [] }).success).toBe(true)
  })
})

describe('mensajeDeCampo', () => {
  it('toma el primer mensaje, sea cadena o aviso de Standard Schema', () => {
    expect(mensajeDeCampo(['Falta el nombre'])).toBe('Falta el nombre')
    expect(mensajeDeCampo([{ message: 'Demasiado largo' }, 'otro'])).toBe('Demasiado largo')
  })

  it('sin errores, o con errores sin texto, no hay mensaje', () => {
    expect(mensajeDeCampo([])).toBeUndefined()
    expect(mensajeDeCampo([undefined, '', { code: 'x' }])).toBeUndefined()
  })
})
