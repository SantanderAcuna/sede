/**
 * Los avisos del panel: la lista compartida y el componente que los dibuja y los anuncia.
 */
import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import AvisosHost from '../src/components/feedback/AvisosHost.vue'
import { DURACION_DEL_AVISO_MS, MAXIMO_DE_AVISOS, reiniciarAvisos, useAvisos } from '../src/composables/useAvisos'

beforeEach(() => {
  reiniciarAvisos()
  vi.useFakeTimers()
})

afterEach(() => {
  vi.useRealTimers()
})

describe('useAvisos', () => {
  it('agrega con su tipo y devuelve un identificador distinto cada vez', () => {
    const { avisar, exito, error, info, avisos } = useAvisos()
    const a = exito('Guardado')
    const b = error('Falló')
    const c = info('Dato')
    const d = avisar('info', 'Otro')
    expect(new Set([a, b, c, d]).size).toBe(4)
    expect(avisos.value.map((x) => x.tipo)).toEqual(['exito', 'error', 'info', 'info'])
  })

  it('cerrar retira solo ese aviso y no falla si ya no está', () => {
    const { exito, cerrar, avisos } = useAvisos()
    const a = exito('Uno')
    exito('Dos')
    cerrar(a)
    cerrar(a)
    expect(avisos.value.map((x) => x.texto)).toEqual(['Dos'])
  })

  it('con más de los permitidos se retira el más antiguo', () => {
    const { exito, avisos } = useAvisos()
    for (let i = 1; i <= MAXIMO_DE_AVISOS + 2; i++) exito(`Aviso ${i}`)
    expect(avisos.value).toHaveLength(MAXIMO_DE_AVISOS)
    expect(avisos.value[0]!.texto).toBe('Aviso 3')
  })
})

describe('AvisosHost', () => {
  it('un éxito es role=status y un error es role=alert, y cada uno dice su tipo con texto', () => {
    const { exito, error } = useAvisos()
    const host = mount(AvisosHost)
    exito('Ficha guardada.')
    error('No se pudo subir.')
    return host.vm.$nextTick().then(() => {
      const items = host.findAll('[role="status"], [role="alert"]')
      expect(items.map((i) => i.attributes('role'))).toEqual(['status', 'alert'])
      expect(items[0]!.text()).toContain('Listo. Ficha guardada.')
      expect(items[1]!.text()).toContain('Error. No se pudo subir.')
      host.unmount()
    })
  })

  it('el éxito se retira solo y el error se queda hasta que se cierra', async () => {
    const { exito, error, avisos } = useAvisos()
    const host = mount(AvisosHost)
    exito('Guardado')
    error('Falló')
    await host.vm.$nextTick()

    vi.advanceTimersByTime(DURACION_DEL_AVISO_MS + 10)
    await host.vm.$nextTick()
    expect(avisos.value.map((a) => a.texto)).toEqual(['Falló'])

    await host.get('button[aria-label="Cerrar el aviso"]').trigger('click')
    expect(avisos.value).toHaveLength(0)
    host.unmount()
  })

  it('mientras el puntero está encima el aviso no se retira, y al salir vuelve a contar', async () => {
    const { exito, avisos } = useAvisos()
    const host = mount(AvisosHost)
    exito('Guardado')
    await host.vm.$nextTick()
    const aviso = host.get('[role="status"]')

    await aviso.trigger('mouseenter')
    vi.advanceTimersByTime(DURACION_DEL_AVISO_MS * 2)
    expect(avisos.value).toHaveLength(1)

    await aviso.trigger('mouseleave')
    vi.advanceTimersByTime(DURACION_DEL_AVISO_MS + 10)
    await host.vm.$nextTick()
    expect(avisos.value).toHaveLength(0)
    host.unmount()
  })

  it('el botón de cerrar mide al menos 44 px y tiene nombre', async () => {
    useAvisos().error('Falló')
    const host = mount(AvisosHost)
    await host.vm.$nextTick()
    const cerrar = host.get('button[aria-label="Cerrar el aviso"]')
    expect(cerrar.classes()).toEqual(expect.arrayContaining(['h-11', 'w-11']))
    host.unmount()
  })
})
