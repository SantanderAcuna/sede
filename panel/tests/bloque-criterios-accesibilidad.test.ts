import { describe, expect, it } from 'vitest'

import { etiquetaDeTipoDeBloque } from '../src/views/admin/contenido/pagina-editor-logica'
import { TIPOS_PARA_AGREGAR, cuerpoDeBloque, esEditable, resumenDeBloque, type BloqueDetalle } from '../src/views/admin/contenido/pagina/bloques-logica'

describe('bloque de criterios de accesibilidad', () => {
  it('se puede agregar, tiene nombre y no envía contenido', () => {
    expect(TIPOS_PARA_AGREGAR).toContain('criterios_accesibilidad')
    expect(esEditable('criterios_accesibilidad')).toBe(true)
    expect(etiquetaDeTipoDeBloque('criterios_accesibilidad')).toBe('Criterios de accesibilidad')
    expect(cuerpoDeBloque('criterios_accesibilidad', 'principal', {}, { visible: true, clase_css: '', ancla: '' }, null)).not.toHaveProperty('contenido')
    expect(resumenDeBloque({ tipo: 'criterios_accesibilidad', contenido: {} } as unknown as BloqueDetalle)).toBe('Estado de los 32 criterios de accesibilidad')
  })
})
