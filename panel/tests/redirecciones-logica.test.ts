/**
 * F7.6c · Lógica de la pantalla de redirecciones del sitio.
 */
import { describe, expect, it } from 'vitest'
import type { RedireccionAdmin } from '../src/api/redirecciones'
import { cuerpoDe, etiquetaDeTipo, formularioDe, formularioVacio, llevaDestino, validar } from '../src/views/admin/contenido/redirecciones-logica'

const redireccion = (extra: Partial<RedireccionAdmin> = {}): RedireccionAdmin => ({
  uuid: 'r1', type: 'redireccion', tipo: { codigo: '301', nombre: 'Redirección permanente (301)' }, origen: '/viejo', destino: '/nuevo', es_activa: true,
  created_at: null, updated_at: null, ...extra,
})

describe('validar', () => {
  const completo = { ...formularioVacio(), origen: '/viejo', destino: '/nuevo' }

  it('un formulario vacío pide origen y destino', () => {
    expect(validar(formularioVacio())).toEqual({ origen: 'Escriba la dirección que se redirige.', destino: 'Escriba a dónde se redirige.' })
  })

  it('una redirección completa es válida', () => {
    expect(validar(completo)).toEqual({})
  })

  it('el origen solo admite rutas del sitio sin consulta ni ancla', () => {
    for (const bueno of ['/viejo', '/a/b/c', '/']) expect(validar({ ...completo, origen: bueno }).origen).toBeUndefined()
    for (const malo of ['viejo', '//otro.sitio', '/con espacio', '/con?x=1', '/con#a', 'https://otro.co/x']) {
      expect(validar({ ...completo, origen: malo }).origen).toBeDefined()
    }
  })

  it('el destino admite una ruta del sitio o una dirección completa y rechaza el resto', () => {
    for (const bueno of ['/nuevo', 'https://www.gov.co/x', 'http://x.co']) expect(validar({ ...completo, destino: bueno }).destino).toBeUndefined()
    for (const malo of ['nuevo', '//otro.sitio', 'javascript:alert(1)', 'ftp://x.co']) expect(validar({ ...completo, destino: malo }).destino).toBeDefined()
  })

  it('el destino no puede ser igual al origen', () => {
    expect(validar({ ...completo, destino: '/viejo' }).destino).toContain('igual al origen')
  })

  it('una 410 no pide ni valida el destino', () => {
    expect(validar({ ...formularioVacio(), tipo: '410', origen: '/eliminado', destino: 'basura' })).toEqual({})
    expect(validar({ ...formularioVacio(), tipo: '410' })).toEqual({ origen: 'Escriba la dirección que se redirige.' })
  })
})

describe('cuerpoDe, formularioDe y textos', () => {
  it('quita los espacios y en una 410 no manda destino', () => {
    expect(cuerpoDe({ tipo: '301', origen: ' /a ', destino: ' /b ', es_activa: true })).toEqual({ tipo: '301', origen: '/a', destino: '/b', es_activa: true })
    expect(cuerpoDe({ tipo: '410', origen: '/a', destino: '/sobra', es_activa: false })).toEqual({ tipo: '410', origen: '/a', destino: null, es_activa: false })
  })

  it('una redirección existente llena el formulario', () => {
    expect(formularioDe(redireccion({ es_activa: false }))).toEqual({ tipo: '301', origen: '/viejo', destino: '/nuevo', es_activa: false })
  })

  it('solo una 410 no lleva destino', () => {
    expect(llevaDestino('301')).toBe(true)
    expect(llevaDestino('302')).toBe(true)
    expect(llevaDestino('410')).toBe(false)
    expect(etiquetaDeTipo('410')).toBe('Contenido eliminado (410)')
  })
})
