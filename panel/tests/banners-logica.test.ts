/**
 * Carrusel de la portada en el panel (Fase 6): lógica del formulario y del orden.
 *
 * Reglas del servidor que aquí se anticipan: título ≤ 80, descripción ≤ 200, texto
 * alternativo ≤ 250 y obligatorio con imagen, enlace = ruta del sitio o https://,
 * fin posterior al inicio. El servidor valida siempre; aquí se explica antes y en palabras llanas.
 */
import { describe, expect, it } from 'vitest'

import type { BannerPanelItem } from '../src/types/api'
import {
  ALT_MAX,
  adaptacionDeBanner,
  DESCRIPCION_MAX,
  MEDIDAS_BANNER,
  TITULO_MAX,
  enlaceValido,
  entradaDesde,
  formularioDesde,
  formularioVacio,
  hayCambios,
  mover,
  problemasPorCampo,
  textoDeEstado,
} from '../src/views/admin/banners-logica'

const banner = (extra: Partial<BannerPanelItem> = {}): BannerPanelItem => ({
  uuid: 'b1',
  titulo: 'Trámites en línea',
  descripcion: 'Haga sus trámites sin filas.',
  enlace: '/tramites',
  orden: 1,
  activo: true,
  estado: 'vigente',
  vigente_desde: '2026-11-01T08:00:00-05:00',
  vigente_hasta: null,
  imagen: { url: '/api/v1/panel/banners/b1/imagen', alt: 'Ciudadana en un computador' },
  problemas: [],
  ...extra,
})

describe('enlaceValido', () => {
  it.each(['', '/transparencia', '/tramites/licencia', 'https://santamarta.gov.co/x'])('acepta %j', (v) => {
    expect(enlaceValido(v)).toBe(true)
  })
  it.each(['javascript:alert(1)', 'data:text/html,x', 'http://x.co', '//evil.com', 'tramites', '/con espacio'])('rechaza %j', (v) => {
    expect(enlaceValido(v)).toBe(false)
  })
})

describe('problemasPorCampo', () => {
  const ok = { ...formularioVacio(), titulo: 'Hola', imagen_alt: 'Una foto' }
  it('el formulario vacío sólo pide título', () => {
    expect(problemasPorCampo(formularioVacio(), { tieneImagen: false, imagenNueva: false }).map((p) => p.campo)).toEqual(['titulo'])
  })
  it('publicar sin imagen pide la imagen', () => {
    const p = problemasPorCampo({ ...ok, activo: true }, { tieneImagen: false, imagenNueva: false })
    expect(p.map((x) => x.campo)).toContain('imagen')
  })
  it('con imagen, el texto alternativo es obligatorio', () => {
    const p = problemasPorCampo({ ...ok, imagen_alt: ' ' }, { tieneImagen: false, imagenNueva: true })
    expect(p.find((x) => x.campo === 'imagen_alt')?.mensaje).toMatch(/descripción de la imagen/i)
  })
  it('límites de longitud', () => {
    const p = problemasPorCampo(
      { ...ok, titulo: 'x'.repeat(TITULO_MAX + 1), descripcion: 'x'.repeat(DESCRIPCION_MAX + 1), imagen_alt: 'x'.repeat(ALT_MAX + 1) },
      { tieneImagen: true, imagenNueva: false },
    )
    expect(p.map((x) => x.campo).sort()).toEqual(['descripcion', 'imagen_alt', 'titulo'])
  })
  it('enlace inválido se explica', () => {
    const p = problemasPorCampo({ ...ok, enlace: 'javascript:x' }, { tieneImagen: true, imagenNueva: false })
    expect(p.find((x) => x.campo === 'enlace')?.mensaje).toMatch(/https:\/\//)
  })
  it('el fin debe ser posterior al inicio', () => {
    const p = problemasPorCampo(
      { ...ok, vigente_desde: '2026-11-10T10:00', vigente_hasta: '2026-11-09T10:00' },
      { tieneImagen: true, imagenNueva: false },
    )
    expect(p.map((x) => x.campo)).toEqual(['vigente_hasta'])
  })
})

describe('formulario ↔ API', () => {
  it('formularioDesde pasa las fechas a hora local y los nulos a vacío', () => {
    const f = formularioDesde(banner({ descripcion: null, enlace: null, vigente_hasta: null }))
    expect(f.descripcion).toBe('')
    expect(f.enlace).toBe('')
    expect(f.vigente_hasta).toBe('')
    expect(f.vigente_desde).toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/)
    expect(f.imagen_alt).toBe('Ciudadana en un computador')
  })
  it('entradaDesde envía sólo lo que cambió y vacíos como null', () => {
    const o = formularioDesde(banner())
    const f = { ...o, titulo: ' Nuevo ', enlace: '', vigente_desde: '' }
    expect(entradaDesde(f, o)).toEqual({ titulo: 'Nuevo', enlace: null, vigente_desde: null })
  })
  it('sin cambios no envía nada', () => {
    const o = formularioDesde(banner())
    expect(entradaDesde(o, o)).toEqual({})
    expect(hayCambios(o, o)).toBe(false)
  })
  it('al crear viaja el título aunque no haya original', () => {
    const f = { ...formularioVacio(), titulo: 'Hola', activo: true }
    expect(entradaDesde(f, formularioVacio(), { completa: true })).toMatchObject({ titulo: 'Hola', activo: true })
  })
  it('las fechas viajan en ISO con zona', () => {
    const o = formularioVacio()
    const e = entradaDesde({ ...o, vigente_desde: '2026-11-12T09:30' }, o)
    expect(e.vigente_desde).toMatch(/^2026-11-12T09:30:00[+-]\d{2}:\d{2}$/)
  })
})

describe('mover', () => {
  it('sube y baja un lugar', () => {
    expect(mover(['a', 'b', 'c'], 'b', -1)).toEqual(['b', 'a', 'c'])
    expect(mover(['a', 'b', 'c'], 'b', 1)).toEqual(['a', 'c', 'b'])
  })
  it('en los extremos no cambia', () => {
    expect(mover(['a', 'b'], 'a', -1)).toEqual(['a', 'b'])
    expect(mover(['a', 'b'], 'b', 1)).toEqual(['a', 'b'])
  })
  it('uuid desconocido no cambia nada', () => {
    expect(mover(['a', 'b'], 'z', 1)).toEqual(['a', 'b'])
  })
})

describe('textoDeEstado', () => {
  it('lo dice en palabras', () => {
    expect(textoDeEstado('borrador')).toBe('Borrador')
    expect(textoDeEstado('programado')).toBe('Programada')
    expect(textoDeEstado('vigente')).toBe('Publicada')
    expect(textoDeEstado('vencido')).toBe('Vencida')
  })
})

describe('adaptación de la imagen a la franja de la portada (sin recortar)', () => {
  it('la franja es la de referencia: 1920 × 667', () => {
    expect(MEDIDAS_BANNER.anchoFranja).toBe(1920)
    expect(MEDIDAS_BANNER.altoFranja).toBe(667)
    expect(MEDIDAS_BANNER.ejemplo).toBe('1920 × 667')
  })

  // Las mismas cuentas que el servidor (AdaptadorDeBanner::primerPlano): la imagen completa, escalada hasta caber.
  it.each([
    [1920, 667, 1920, 667, false, false],
    [1024, 1536, 445, 667, true, false],
    [1600, 1600, 667, 667, true, false],
    [1920, 1080, 1186, 667, true, false],
    [3200, 800, 1920, 480, true, false],
    [4000, 3000, 889, 667, true, false],
    [2560, 930, 1836, 667, true, false],
    [300, 210, 953, 667, true, true],
  ])('%i × %i se ve completa en %i × %i (relleno: %s, ampliada: %s)', (ancho, alto, anchoVisto, altoVisto, rellena, amplia) => {
    const r = adaptacionDeBanner(ancho, alto)
    expect([r.ancho, r.alto]).toEqual([1920, 667])
    expect([r.primerPlanoAncho, r.primerPlanoAlto]).toEqual([anchoVisto, altoVisto])
    expect(r.rellena).toBe(rellena)
    expect(r.amplia).toBe(amplia)
  })

  it('nunca habla de recortar: la imagen no se corta', () => {
    for (const [ancho, alto] of [[1024, 1536], [3200, 800], [300, 200]] as const) {
      const r = adaptacionDeBanner(ancho, alto)
      expect(JSON.stringify(r)).not.toMatch(/recort/i)
    }
  })

  it('avisa que puede verse borrosa solo cuando hay que ampliarla', () => {
    const chica = adaptacionDeBanner(300, 200)
    expect(chica.aviso).toContain('borrosa')
    expect(chica.aviso).toContain('1920 × 667')
    expect(adaptacionDeBanner(1024, 1536).aviso).toBeNull()
    expect(adaptacionDeBanner(1920, 1080).aviso).toBeNull()
  })

  it('no opina si no se pudieron leer las medidas (eso lo resuelve el servidor)', () => {
    const r = adaptacionDeBanner(0, 0)
    expect(r.aviso).toBeNull()
    expect(r.rellena).toBe(false)
  })
})
