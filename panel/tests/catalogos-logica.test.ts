import { describe, expect, it } from 'vitest'
import { CAMPOS, cuerpoDesde, validar } from '../src/views/admin/catalogos-logica'

describe('catálogos del panel', () => {
  it('declara los campos de los tres recursos', () => {
    expect(Object.keys(CAMPOS)).toEqual(['dependencias', 'contactos', 'sedes'])
    expect(CAMPOS.dependencias.map((c) => c.clave)).toContain('nombre')
    expect(CAMPOS.contactos.map((c) => c.clave)).toContain('tipo_contacto_id')
    expect(CAMPOS.sedes.map((c) => c.clave)).toContain('direccion')
  })

  it('exige los obligatorios y valida correo y enteros', () => {
    const problemas = validar('dependencias', { nombre: '', nivel_jerarquia: '1.5', orden: '1', correo: 'no-es-correo' })
    expect(problemas.map((p) => p.campo)).toEqual(['entidad_id', 'nombre', 'nivel_jerarquia', 'correo'])
  })

  it('convierte números y booleanos al cuerpo de la API', () => {
    const cuerpo = cuerpoDesde('sedes', { direccion: 'Calle 1', es_principal: true, telefono: '' })
    expect(cuerpo.direccion).toBe('Calle 1')
    expect(cuerpo.es_principal).toBe(true)
    expect(cuerpo.telefono).toBeNull()
  })
})
