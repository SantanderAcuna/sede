/**
 * La descripción textual del organigrama (H-04) se edita en el formulario de la dependencia
 * y no se pierde cuando otra pantalla reenvía la dependencia completa (subir/bajar, adscribir).
 */
import { describe, expect, it } from 'vitest'

import type { DependenciaPanelItem } from '../src/api/dependencias'
import { CAMPOS } from '../src/views/admin/catalogos-logica'
import { entradaDe } from '../src/views/admin/organigrama-logica'

describe('descripción del organigrama', () => {
  it('el formulario de dependencias ofrece el campo opcional', () => {
    const campo = CAMPOS.dependencias.find((c) => c.clave === 'organigrama_descripcion')

    expect(campo).toMatchObject({ tipo: 'area', obligatorio: false })
  })

  it('reenviar la dependencia conserva la descripción', () => {
    const dependencia = { nombre: 'X', organigrama_descripcion: 'Texto de la Entidad.' } as DependenciaPanelItem

    expect(entradaDe(dependencia, {}).organigrama_descripcion).toBe('Texto de la Entidad.')
  })
})
