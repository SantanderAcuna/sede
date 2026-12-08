/**
 * La cola de subida de la Mediateca: qué entra como pendiente, qué como rechazado, qué se envía y cómo se cuenta.
 */
import { describe, expect, it } from 'vitest'

import { elementoDeCola, fichaDeElemento, frasePorResumen, nombreSugerido, porEnviar, resumenDeCola, type ElementoDeCola } from '../src/views/admin/contenido/medios-cola-logica'
import { EXTENSIONES_DE_DOCUMENTO, EXTENSIONES_DE_IMAGEN, EXTENSIONES_PERMITIDAS, MAXIMO_BYTES, mensajeDeArchivo } from '../src/views/admin/contenido/medios-logica'

const archivo = (nombre: string, bytes = 100): File => new File([new Uint8Array(bytes)], nombre)

describe('extensiones por vista', () => {
  it('imágenes y documentos no se pisan y juntos son todo lo que acepta el servidor', () => {
    expect(EXTENSIONES_DE_IMAGEN.filter((extension) => EXTENSIONES_DE_DOCUMENTO.includes(extension))).toEqual([])
    expect([...EXTENSIONES_DE_IMAGEN, ...EXTENSIONES_DE_DOCUMENTO].sort()).toEqual([...EXTENSIONES_PERMITIDAS].sort())
  })

  it('una vista solo acepta lo suyo y dice qué usar', () => {
    expect(mensajeDeArchivo(archivo('a.pdf'), EXTENSIONES_DE_IMAGEN)).toContain('Use: png, jpg, jpeg, gif, webp')
    expect(mensajeDeArchivo(archivo('a.png'), EXTENSIONES_DE_DOCUMENTO)).toContain('no se acepta')
    expect(mensajeDeArchivo(archivo('a.png'), EXTENSIONES_DE_IMAGEN)).toBe('')
  })

  it('sin indicar extensiones se aceptan todas las del servidor, como antes', () => {
    expect(mensajeDeArchivo(archivo('a.pdf'))).toBe('')
    expect(mensajeDeArchivo(archivo('a.mp4'))).toContain('no se acepta')
    expect(mensajeDeArchivo(archivo('a.pdf', MAXIMO_BYTES + 1))).toContain('20 MB')
  })
})

describe('elementoDeCola', () => {
  it('un archivo válido entra pendiente; su nombre propuesto sale del archivo', () => {
    const elemento = elementoDeCola(1, archivo('Escudo oficial.png'), EXTENSIONES_DE_IMAGEN)
    expect(elemento).toMatchObject({ id: 1, estado: 'pendiente', progreso: 0, mensaje: '' })
    expect(nombreSugerido(elemento.archivo)).toBe('Escudo oficial')
  })

  it('uno de otro tipo entra rechazado, con su motivo, y no se enviará', () => {
    const elemento = elementoDeCola(2, archivo('acta.pdf'), EXTENSIONES_DE_IMAGEN)
    expect(elemento.estado).toBe('rechazado')
    expect(elemento.mensaje).toContain('no se acepta')
  })

  it('el nombre propuesto quita solo la última extensión', () => {
    expect(nombreSugerido({ name: 'informe.final.v2.pdf' })).toBe('informe.final.v2')
    expect(nombreSugerido({ name: 'sinextension' })).toBe('sinextension')
  })
})

describe('porEnviar y resumenDeCola', () => {
  const con = (estado: ElementoDeCola['estado']): ElementoDeCola => ({ ...elementoDeCola(1, archivo('a.png'), EXTENSIONES_DE_IMAGEN), estado })
  const cola = [con('pendiente'), con('error'), con('subido'), con('rechazado'), con('subiendo')]

  it('se envían los pendientes y los que fallaron; no los subidos, los rechazados ni el que ya va en camino', () => {
    expect(porEnviar(cola).map((e) => e.estado)).toEqual(['pendiente', 'error'])
  })

  it('el resumen cuenta cada estado y el que va en camino cuenta como por subir', () => {
    expect(resumenDeCola(cola)).toEqual({ pendientes: 2, subidos: 1, errores: 1, rechazados: 1 })
  })

  it('la frase para lector de pantalla nombra solo lo que hay', () => {
    expect(frasePorResumen({ pendientes: 0, subidos: 1, errores: 0, rechazados: 0 })).toBe('1 subido')
    expect(frasePorResumen({ pendientes: 2, subidos: 3, errores: 1, rechazados: 1 })).toBe('3 subidos · 2 por subir · 1 con error · 1 no se enviarán')
  })
})

describe('fichaDeElemento', () => {
  const lote = {
    credito: 'Alcaldía',
    licencia: 'CC-BY',
    es_publico: false,
    archivos: [
      { id: 7, nombre: 'Escudo', alt_defecto: 'El escudo', es_decorativo: false },
      { id: 9, nombre: 'Plaza', alt_defecto: '', es_decorativo: true },
    ],
  }

  it('junta lo propio del archivo (por su id) con lo común del lote', () => {
    expect(fichaDeElemento(lote, 9)).toEqual({ nombre: 'Plaza', alt_defecto: '', es_decorativo: true, credito: 'Alcaldía', licencia: 'CC-BY', es_publico: false })
    expect(fichaDeElemento(lote, 7).alt_defecto).toBe('El escudo')
  })

  it('un id que no está en el formulario da nombre y texto alternativo vacíos, sin romper', () => {
    expect(fichaDeElemento(lote, 99)).toMatchObject({ nombre: '', alt_defecto: '', credito: 'Alcaldía' })
  })
})
