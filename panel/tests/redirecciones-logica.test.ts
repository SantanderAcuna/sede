/**
 * F7.6c · Lógica de la pantalla de redirecciones del sitio.
 */
import { describe, expect, it } from 'vitest'
import type { RedireccionAdmin } from '../src/api/redirecciones'
import { cuerpoDe, esquemaDeBusqueda, esquemaDeRedireccion, etiquetaDeTipo, formularioDe, formularioVacio, llevaDestino } from '../src/views/admin/contenido/redirecciones-logica'

const redireccion = (extra: Partial<RedireccionAdmin> = {}): RedireccionAdmin => ({
  uuid: 'r1',
  type: 'redireccion',
  tipo: { codigo: '301', nombre: 'Redirección permanente (301)' },
  origen: '/viejo',
  destino: '/nuevo',
  es_activa: true,
  created_at: null,
  updated_at: null,
  ...extra,
})

const mensajes = (resultado: { success: boolean; error?: { issues: { message: string; path: PropertyKey[] }[] } }): Record<string, string> =>
  resultado.success ? {} : Object.fromEntries((resultado.error?.issues ?? []).map((i) => [String(i.path[0]), i.message]).reverse())

describe('esquemaDeRedireccion', () => {
  const completo = { ...formularioVacio(), origen: '/viejo', destino: '/nuevo' }

  it('un formulario vacío pide origen y destino', () => {
    expect(mensajes(esquemaDeRedireccion.safeParse(formularioVacio()))).toEqual({ origen: 'Escriba la dirección que se redirige.', destino: 'Escriba a dónde se redirige.' })
  })

  it('una redirección completa es válida', () => {
    expect(esquemaDeRedireccion.safeParse(completo).success).toBe(true)
  })

  it('el origen solo admite rutas del sitio sin consulta ni ancla', () => {
    for (const bueno of ['/viejo', '/a/b/c', '/']) expect(esquemaDeRedireccion.safeParse({ ...completo, origen: bueno }).success, bueno).toBe(true)
    for (const malo of ['viejo', '//otro.sitio', '/con espacio', '/con?x=1', '/con#a', 'https://otro.co/x']) {
      expect(esquemaDeRedireccion.safeParse({ ...completo, origen: malo }).success, malo).toBe(false)
    }
  })

  it('el destino admite una ruta del sitio o una dirección completa y rechaza el resto', () => {
    for (const bueno of ['/nuevo', 'https://www.gov.co/x', 'http://x.co']) expect(esquemaDeRedireccion.safeParse({ ...completo, destino: bueno }).success, bueno).toBe(true)
    for (const malo of ['nuevo', '//otro.sitio', 'javascript:alert(1)', 'ftp://x.co']) expect(esquemaDeRedireccion.safeParse({ ...completo, destino: malo }).success, malo).toBe(false)
  })

  it('el destino no puede ser igual al origen', () => {
    expect(mensajes(esquemaDeRedireccion.safeParse({ ...completo, destino: '/viejo' })).destino).toContain('igual al origen')
  })

  it('una 410 no pide ni valida el destino', () => {
    expect(esquemaDeRedireccion.safeParse({ ...formularioVacio(), tipo: '410', origen: '/eliminado', destino: 'basura' }).success).toBe(true)
    expect(mensajes(esquemaDeRedireccion.safeParse({ ...formularioVacio(), tipo: '410' }))).toEqual({ origen: 'Escriba la dirección que se redirige.' })
  })
})

describe('esquemaDeBusqueda', () => {
  it('acepta los filtros de la lista y rechaza un tipo o un estado que no existen', () => {
    expect(esquemaDeBusqueda.safeParse({ q: 'viejo', tipo: '301', activa: '1' }).success).toBe(true)
    expect(esquemaDeBusqueda.safeParse({ q: '', tipo: '', activa: '' }).success).toBe(true)
    expect(esquemaDeBusqueda.safeParse({ q: '', tipo: '307', activa: '' }).success).toBe(false)
    expect(esquemaDeBusqueda.safeParse({ q: '', tipo: '', activa: 'si' }).success).toBe(false)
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
