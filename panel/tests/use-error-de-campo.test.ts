/**
 * Qué error de un campo de TanStack Form se muestra: el del servidor primero y el del esquema solo tras tocar o intentar.
 */
import { describe, expect, it } from 'vitest'
import { useErrorDeCampo } from '../src/composables/useErrorDeCampo'

describe('useErrorDeCampo', () => {
  it('no muestra el error del esquema hasta tocar el campo o intentar guardar', () => {
    const { errorDe, marcarIntento } = useErrorDeCampo(() => ({}))
    expect(errorDe('nombre', [{ message: 'Falta el nombre.' }], false)).toBe('')
    expect(errorDe('nombre', [{ message: 'Falta el nombre.' }], true)).toBe('Falta el nombre.')
    marcarIntento()
    expect(errorDe('nombre', [{ message: 'Falta el nombre.' }], false)).toBe('Falta el nombre.')
  })

  it('el error del servidor se muestra siempre y manda sobre el del esquema', () => {
    const { errorDe } = useErrorDeCampo(() => ({ nombre: 'Ya existe.' }))
    expect(errorDe('nombre', [{ message: 'Falta el nombre.' }], false)).toBe('Ya existe.')
    expect(errorDe('otro', [], false)).toBe('')
  })

  it('reiniciar vuelve a esconder los errores locales', () => {
    const { errorDe, marcarIntento, reiniciar } = useErrorDeCampo(() => ({}))
    marcarIntento()
    reiniciar()
    expect(errorDe('nombre', ['Falta.'], false)).toBe('')
  })
})
