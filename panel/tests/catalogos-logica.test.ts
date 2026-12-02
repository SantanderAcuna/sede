import { describe, expect, it } from 'vitest'
import { CAMPOS, contenidoDeDependencia, cuerpoDesde, etiquetaDeDependencia, formularioDeContenido, padresPosibles, validar } from '../src/views/admin/catalogos-logica'

describe('catálogos del panel', () => {
  it('declara los campos de los tres recursos', () => {
    expect(Object.keys(CAMPOS)).toEqual(['dependencias', 'contactos', 'sedes'])
    expect(CAMPOS.dependencias.map((c) => c.clave)).toContain('nombre')
    expect(CAMPOS.contactos.map((c) => c.clave)).toContain('tipo_contacto_id')
    expect(CAMPOS.sedes.map((c) => c.clave)).toContain('direccion')
  })

  it('exige los obligatorios y valida correo y enteros', () => {
    const problemas = validar('dependencias', { nombre: '', orden: '1.5', correo: 'no-es-correo' })
    expect(problemas.map((p) => p.campo)).toEqual(['entidad_id', 'nombre', 'orden', 'correo'])
  })

  it('edita tipo, misión, visión y fuente, y nunca envía el nivel', () => {
    const claves = CAMPOS.dependencias.map((c) => c.clave)
    expect(claves).toEqual(expect.arrayContaining(['tipo', 'mision', 'vision', 'fuente_url']))
    expect(claves).not.toContain('nivel_jerarquia')

    const cuerpo = cuerpoDesde('dependencias', { nombre: 'Salud', tipo: 'secretaria', mision: '' })
    expect(cuerpo.tipo).toBe('secretaria')
    expect(cuerpo.mision).toBeNull()
  })

  it('no ofrece como padre la propia dependencia ni las que cuelgan de ella', () => {
    const dependencias = [
      { id: 1, nombre: 'A', entidad_id: 1, dependencia_padre_id: null },
      { id: 2, nombre: 'B', entidad_id: 1, dependencia_padre_id: 1 },
      { id: 3, nombre: 'C', entidad_id: 1, dependencia_padre_id: 2 },
      { id: 4, nombre: 'D', entidad_id: 1, dependencia_padre_id: null },
    ]

    expect(padresPosibles(dependencias, 2).map((d) => d.id)).toEqual([1, 4])
    expect(padresPosibles(dependencias, null)).toHaveLength(4)
  })

  it('distingue los nombres repetidos con su superior', () => {
    const dependencias = [
      { id: 1, nombre: 'Salud', dependencia_padre_id: null },
      { id: 2, nombre: 'Apoyo', dependencia_padre_id: 1 },
      { id: 3, nombre: 'Apoyo', dependencia_padre_id: null },
    ]

    expect(etiquetaDeDependencia(dependencias[1]!, dependencias)).toBe('Apoyo — Salud')
    expect(etiquetaDeDependencia(dependencias[0]!, dependencias)).toBe('Salud')
  })

  it('convierte números y booleanos al cuerpo de la API', () => {
    const cuerpo = cuerpoDesde('sedes', { direccion: 'Calle 1', es_principal: true, telefono: '' })
    expect(cuerpo.direccion).toBe('Calle 1')
    expect(cuerpo.es_principal).toBe(true)
    expect(cuerpo.telefono).toBeNull()
  })

  it('carga y devuelve secciones y perfil sin perder nada', () => {
    const guardado = {
      secciones: [{ titulo: 'Marco normativo', parrafos: ['Decreto 1.', 'Decreto 2.'] }],
      responsable_perfil: { formacion: ['Abogada.'], experiencia: ['Catastro.', 'Rentas.'] },
    }
    const contenido = formularioDeContenido(guardado)

    expect(contenido.formacion).toBe('Abogada.')
    expect(contenidoDeDependencia(contenido)).toEqual({
      secciones: guardado.secciones,
      responsable_perfil: { formacion: ['Abogada.'], experiencia: ['Catastro.', 'Rentas.'], resumen: [] },
    })
  })

  it('descarta una sección totalmente vacía y no una con solo título', () => {
    const cuerpo = contenidoDeDependencia({ secciones: [{ titulo: '', texto: '  ' }, { titulo: 'Deberes', texto: '' }], formacion: '', experiencia: '', resumen: '' })

    expect(cuerpo.secciones).toEqual([{ titulo: 'Deberes', parrafos: [] }])
  })
})
