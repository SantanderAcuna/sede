/**
 * La ayuda de un campo ("hint") debe estar enlazada con aria-describedby mientras se ve, y no
 * dejar una referencia colgante cuando un error la reemplaza (WCAG 1.3.1 y 3.3.2).
 */
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import FormField from '../src/components/base/FormField.vue'
import SelectField from '../src/components/base/SelectField.vue'

const global = { stubs: { FaIcon: true } }

describe('ayuda de campos', () => {
  it('FormField enlaza la ayuda visible con aria-describedby', () => {
    const w = mount(FormField, { props: { modelValue: '', label: 'Texto', type: 'textarea', hint: 'Ayuda de prueba' }, global })
    const ayuda = w.get('p')

    expect(w.get('textarea').attributes('aria-describedby')).toBe(ayuda.attributes('id'))
    expect(ayuda.text()).toBe('Ayuda de prueba')
  })

  it.each([
    ['FormField', () => mount(FormField, { props: { modelValue: '', label: 'T', hint: 'Ayuda', error: 'Falla' }, global }), 'input'],
    ['SelectField', () => mount(SelectField, { props: { modelValue: '', label: 'T', opciones: [], hint: 'Ayuda', error: 'Falla' }, global }), 'select'],
  ])('%s con error no deja ids inexistentes en aria-describedby', (_nombre, montar, etiqueta) => {
    const w = montar()
    const ids = (w.get(etiqueta).attributes('aria-describedby') ?? '').split(' ').filter(Boolean)

    expect(ids.length).toBeGreaterThan(0)
    for (const id of ids) expect(w.find(`[id="${id}"]`).exists()).toBe(true)
  })

  it('el formulario de catálogos pasa la ayuda de cada campo a sus tres tipos de control', () => {
    const vista = readFileSync(resolve(__dirname, '../src/views/admin/catalogos/CatalogoFormularioView.vue'), 'utf8')

    expect(vista.match(/:hint="campo\.ayuda"/g)).toHaveLength(3)
  })
})
