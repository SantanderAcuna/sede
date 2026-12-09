import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import SeccionEnPreparacion from '../app/components/SeccionEnPreparacion.vue'
import { seccionDeRespaldo } from '../app/config/secciones-en-preparacion'
import { violacionesAxe } from './ayudas/axe'

const montar = (props: { titulo: string; proposito: string; aviso?: string; enlace?: { a: string; texto: string } }) =>
  mount(SeccionEnPreparacion, { attachTo: document.body, props, global: { stubs: { NuxtLink: RouterLinkStub } } })

describe('respaldo de la declaración de accesibilidad', () => {
  it('dice que no se pudo cargar, cómo reportar una barrera y dónde', async () => {
    const montado = montar(seccionDeRespaldo('accesibilidad')!)

    expect(montado.find('h1').text()).toBe('Declaración de accesibilidad')
    expect(montado.text()).toContain('No fue posible cargar la declaración de accesibilidad.')
    expect(montado.text()).toContain('repórtela a la Entidad')
    expect(montado.text()).not.toContain('en preparación')
    expect(montado.findAllComponents(RouterLinkStub).map((enlace) => enlace.props('to'))).toEqual(['/atencion', '/'])
    expect(await violacionesAxe(montado.element)).toEqual([])
    montado.unmount()
  })

  it('las demás secciones conservan el aviso de preparación', () => {
    const montado = montar(seccionDeRespaldo('servicios')!)

    expect(montado.text()).toContain('Esta sección está en preparación.')
    expect(montado.findAllComponents(RouterLinkStub)).toHaveLength(1)
    montado.unmount()
  })
})
