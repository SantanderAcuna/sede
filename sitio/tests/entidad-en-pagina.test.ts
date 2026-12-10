import { describe, expect, it } from 'vitest'

import type { PaginaCms } from '../app/utils/cms'
import { conDatosDeEntidad, usaDatosDeEntidad } from '../app/utils/entidad-en-pagina'

const ENTIDAD = {
  nombre: 'Alcaldía <b>X</b> & Y',
  nit: '891780009-4',
  dominio: 'santamarta.gov.co',
  direccion: 'Calle 14 # 2-49',
  codigo_postal: '470004',
  horario: 'Lunes a viernes de 8:00 a 12:00',
  contactos: [
    { tipo: { codigo: 'telefono' }, canal: 'conmutador', valor: '+57 605 4209600' },
    { tipo: { codigo: 'correo' }, canal: 'atencion', valor: 'atencion@santamarta.gov.co' },
    { tipo: { codigo: 'chat' }, canal: null, valor: 'no es teléfono ni correo' },
  ],
}

function pagina(...bloques: Array<{ tipo: string; contenido: Record<string, unknown> }>): PaginaCms {
  return { regiones: { principal: bloques } } as unknown as PaginaCms
}

const contenidoDe = (p: PaginaCms, i = 0): Record<string, unknown> => p.regiones.principal![i]!.contenido

describe('usaDatosDeEntidad', () => {
  it('detecta una variable o el bloque de contactos', () => {
    expect(usaDatosDeEntidad(pagina({ tipo: 'texto_rico', contenido: { html: '<p>{entidad.nit}</p>' } }))).toBe(true)
    expect(usaDatosDeEntidad(pagina({ tipo: 'contactos_entidad', contenido: {} }))).toBe(true)
    expect(usaDatosDeEntidad(pagina({ tipo: 'tabla', contenido: { filas: [['Horario', '{entidad.horario}']] } }))).toBe(true)
    expect(usaDatosDeEntidad(pagina({ tipo: 'texto_rico', contenido: { html: '<p>hola</p>' } }))).toBe(false)
  })
})

describe('conDatosDeEntidad', () => {
  it('escapa el valor en HTML y lo deja tal cual donde Vue ya escapa', () => {
    const resuelta = conDatosDeEntidad(
      pagina(
        { tipo: 'texto_rico', contenido: { html: '<p>{entidad.nombre}</p>' } },
        { tipo: 'aviso', contenido: { mensaje: 'Sede {entidad.sede}' } },
        { tipo: 'tabla', contenido: { leyenda: 'De {entidad.nombre}', columnas: ['A', 'B'], filas: [['x', 'NIT {entidad.nit}']] } },
      ),
      ENTIDAD,
    )

    expect(contenidoDe(resuelta, 0).html).toBe('<p>Alcaldía &lt;b&gt;X&lt;/b&gt; &amp; Y</p>')
    expect(contenidoDe(resuelta, 1).mensaje).toBe('Sede santamarta.gov.co')
    expect(contenidoDe(resuelta, 2).leyenda).toBe('De Alcaldía <b>X</b> & Y')
    expect(contenidoDe(resuelta, 2).filas).toEqual([['x', 'NIT 891780009-4']])
  })

  it('resuelve la dirección, el código postal y el horario de la entidad', () => {
    // Son los datos de la sede principal que publica el pie: la página de atención los toma de la misma fuente.
    const resuelta = conDatosDeEntidad(
      pagina({ tipo: 'tabla', contenido: { leyenda: 'Sede', columnas: ['Dato', 'Valor'], filas: [['Dirección', '{entidad.direccion}'], ['Código postal', '{entidad.codigo_postal}'], ['Horario', '{entidad.horario}']] } }),
      ENTIDAD,
    )

    expect(contenidoDe(resuelta).filas).toEqual([['Dirección', 'Calle 14 # 2-49'], ['Código postal', '470004'], ['Horario', 'Lunes a viernes de 8:00 a 12:00']])
  })

  it('sin dirección, código postal ni horario dice que no están disponibles', () => {
    const resuelta = conDatosDeEntidad(pagina({ tipo: 'aviso', contenido: { mensaje: '{entidad.direccion}|{entidad.codigo_postal}|{entidad.horario}' } }), { nombre: 'X' })

    expect(contenidoDe(resuelta).mensaje).toBe('no disponible|no disponible|no disponible')
  })

  it('sin datos de la entidad no deja llaves ni inventa', () => {
    const resuelta = conDatosDeEntidad(pagina({ tipo: 'aviso', contenido: { mensaje: '{entidad.nombre} {entidad.nit} {entidad.sede}' } }), null)

    expect(contenidoDe(resuelta).mensaje).toBe('Entidad no disponible este dominio')
  })

  it('llena el bloque de contactos con teléfonos y correos', () => {
    const resuelta = conDatosDeEntidad(pagina({ tipo: 'contactos_entidad', contenido: {} }), ENTIDAD)

    expect(contenidoDe(resuelta).contactos).toEqual([
      { clase: 'correo', etiqueta: 'Correo de atención al ciudadano', valor: 'atencion@santamarta.gov.co' },
      { clase: 'telefono', etiqueta: 'Teléfono conmutador', valor: '+57 605 4209600' },
    ])
  })
})
