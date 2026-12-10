import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import SeccionEnPreparacion from '../app/components/SeccionEnPreparacion.vue'
import { seccionDeRespaldo } from '../app/config/secciones-en-preparacion'
import { violacionesAxe } from './ayudas/axe'

describe('respaldo de los canales de atención', () => {
  it('dice que no se pudo cargar, dónde están los datos y adónde ir', async () => {
    // La página vive en el CMS. Si la API no la entrega, el ciudadano que busca cómo contactar a la Entidad no puede
    // quedarse sin salida: el pie del sitio sigue mostrando los canales y PQRSD es un servicio que funciona.
    const montado = mount(SeccionEnPreparacion, {
      attachTo: document.body,
      props: seccionDeRespaldo('atencion')!,
      global: { stubs: { NuxtLink: RouterLinkStub } },
    })

    expect(montado.find('h1').text()).toBe('Canales de atención y sedes')
    expect(montado.text()).toContain('No fue posible cargar los canales de atención.')
    expect(montado.text()).toContain('pie de esta página')
    expect(montado.text()).not.toContain('en preparación')
    expect(montado.findAllComponents(RouterLinkStub).map((enlace) => enlace.props('to'))).toEqual(['/pqrsd', '/'])
    expect(await violacionesAxe(montado.element)).toEqual([])
    montado.unmount()
  })
})
