import { describe, expect, it } from 'vitest'

import { etiquetaDeTipoDeBloque } from '../src/views/admin/contenido/pagina-editor-logica'
import { TIPOS_CON_VARIABLES, TIPOS_PARA_AGREGAR, cuerpoDeBloque, esEditable, resumenDeBloque, type BloqueDetalle } from '../src/views/admin/contenido/pagina/bloques-logica'

describe('bloque de contactos de la entidad', () => {
  it('se puede agregar, tiene nombre y no envía contenido', () => {
    expect(TIPOS_PARA_AGREGAR).toContain('contactos_entidad')
    expect(esEditable('contactos_entidad')).toBe(true)
    expect(etiquetaDeTipoDeBloque('contactos_entidad')).toBe('Contactos de la entidad')
    expect(cuerpoDeBloque('contactos_entidad', 'principal', {}, { visible: true, clase_css: '', ancla: '' }, null)).not.toHaveProperty('contenido')
    expect(resumenDeBloque({ tipo: 'contactos_entidad', contenido: {} } as unknown as BloqueDetalle)).toBe('Teléfonos y correos de la entidad')
  })

  it('las variables de la entidad se ofrecen solo donde el sitio las resuelve', () => {
    expect([...TIPOS_CON_VARIABLES]).toEqual(['texto_rico', 'aviso', 'tabla'])
  })
})
