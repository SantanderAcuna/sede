/**
 * Contraste AAA (WCAG 1.4.6, 7:1) y objetivos de 44 px (2.5.5) en lo que toca la Mediateca.
 *
 * jsdom no pinta, así que el contraste se calcula aquí con la fórmula de WCAG a partir de los tokens y de la paleta que usan los
 * componentes; la comprobación sobre píxeles reales se hace con axe en el navegador. Auditoría de Mediateca, M-4 a M-7.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { readFileSync } from 'node:fs'
import { join } from 'node:path'
import { describe, expect, it, vi } from 'vitest'

vi.mock('../src/api/cms', () => ({ listarSitios: vi.fn() }))
vi.mock('../src/api/medios', () => ({ listarMedios: vi.fn(), obtenerMedio: vi.fn(), actualizarMedio: vi.fn(), retirarMedio: vi.fn(), reactivarMedio: vi.fn(), subirMedio: vi.fn() }))
vi.mock('vue3-toastify', () => ({ toast: { success: vi.fn(), error: vi.fn() } }))

import * as apiCms from '../src/api/cms'
import * as api from '../src/api/medios'
import BaseBadge from '../src/components/base/BaseBadge.vue'
import FormField from '../src/components/base/FormField.vue'
import MediosListaView from '../src/views/admin/contenido/MediosListaView.vue'
import { conSesion } from './ayudas/sesion'

/** Luminancia relativa de un color `#rrggbb` según WCAG. */
function luminancia(hex: string): number {
  const canal = (inicio: number): number => {
    const c = parseInt(hex.slice(inicio, inicio + 2), 16) / 255
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
  }
  return 0.2126 * canal(1) + 0.7152 * canal(3) + 0.0722 * canal(5)
}

function contraste(a: string, b: string): number {
  const [claro, oscuro] = [luminancia(a), luminancia(b)].sort((x, y) => y - x)
  return (claro! + 0.05) / (oscuro! + 0.05)
}

const AAA = 7

const tokens = readFileSync(join(process.cwd(), 'src/assets/styles/tokens.css'), 'utf8')
function token(nombre: string): string {
  const coincidencia = new RegExp(`--${nombre}:\\s*(#[0-9A-Fa-f]{6})`).exec(tokens)
  expect(coincidencia, `falta el token --${nombre}`).not.toBeNull()
  return coincidencia![1]!
}

describe('tokens de texto sobre los fondos de estado (M-7)', () => {
  it.each([
    ['color-state-green-text', 'color-state-green-bg'],
    ['color-state-yellow-text', 'color-state-yellow-bg'],
    ['color-state-red-text', 'color-state-red-bg'],
  ])('%s sobre %s llega a 7:1', (texto, fondo) => {
    expect(contraste(token(texto), token(fondo))).toBeGreaterThanOrEqual(AAA)
  })

  it('el texto de estado también llega a 7:1 sobre blanco', () => {
    for (const t of ['color-state-green-text', 'color-state-yellow-text', 'color-state-red-text']) {
      expect(contraste(token(t), '#FFFFFF')).toBeGreaterThanOrEqual(AAA)
    }
  })

  it('main.css expone los tokens a Tailwind', () => {
    const principal = readFileSync(join(process.cwd(), 'src/assets/styles/main.css'), 'utf8')
    for (const t of ['state-green-bg', 'state-yellow-bg', 'state-green-text', 'state-yellow-text', 'state-red-text']) {
      expect(principal).toContain(`--color-${t}:`)
    }
  })
})

describe('BaseBadge (M-5)', () => {
  // Paleta de Tailwind que usan las variantes: texto y fondo.
  const paleta: Record<string, string> = {
    'blue-800': '#1e40af',
    'blue-50': '#eff6ff',
    'emerald-800': '#065f46',
    'emerald-50': '#ecfdf5',
    'amber-900': '#78350f',
    'amber-50': '#fffbeb',
    'red-800': '#991b1b',
    'red-50': '#fef2f2',
    'slate-700': '#334155',
    'slate-100': '#f1f5f9',
  }

  it.each(['neutral', 'info', 'success', 'warning', 'danger'] as const)('la variante %s llega a 7:1', (variante) => {
    const clases = mount(BaseBadge, { props: { variant: variante } }).classes()
    const texto = clases.find((c) => c.startsWith('text-') && c !== 'text-xs')!.replace('text-', '')
    const fondo = clases.find((c) => c.startsWith('bg-'))!.replace('bg-', '')
    expect(paleta[texto], `color de texto ${texto}`).toBeDefined()
    expect(contraste(paleta[texto]!, paleta[fondo]!)).toBeGreaterThanOrEqual(AAA)
  })
})

describe('FormField (M-6)', () => {
  it('el campo mide al menos 44 px y la ayuda y el error usan colores de 7:1', () => {
    const campo = mount(FormField, { props: { modelValue: '', label: 'Nombre', hint: 'Ayuda' } })
    expect(campo.get('input').classes()).toContain('min-h-11')
    expect(campo.get('p').classes()).toContain('text-slate-600')
    expect(contraste('#475569', '#FFFFFF')).toBeGreaterThanOrEqual(AAA)

    const conError = mount(FormField, { props: { modelValue: '', label: 'Nombre', error: 'Falta' }, global: { stubs: { FaIcon: true } } })
    expect(conError.get('p[role="alert"]').classes()).toContain('text-state-red-text')
  })
})

describe('controles de la lista de la Mediateca (M-6)', () => {
  it('Editar, Buscar y la paginación miden al menos 44 px', async () => {
    conSesion(['archivos.ver', 'archivos.editar'])
    vi.mocked(apiCms.listarSitios).mockResolvedValue([{ uuid: 's', type: 'sitio', nombre: 'Sede', slug: 'p', es_micrositio: false, dominio_principal: null, url_base: null, activo: true }])
    vi.mocked(api.listarMedios).mockResolvedValue({
      data: [
        {
          uuid: 'u',
          type: 'medio',
          nombre: 'Escudo',
          tipo: { codigo: 'imagen', nombre: 'Imagen' },
          alt_defecto: 'x',
          es_decorativo: false,
          credito: null,
          licencia: null,
          ancho_px: 1,
          alto_px: 1,
          idioma: null,
          es_publico: true,
          retirado_en: null,
          motivo_retiro: null,
          archivo: { uuid: 'a', nombre_original: 'e.png', mime: 'image/png', bytes: 1, hash_sha256: null },
          created_at: null,
          updated_at: null,
        },
      ],
      meta: { current_page: 1, from: 1, last_page: 2, path: '/x', per_page: 10, to: 1, total: 11 },
    })
    const vista = mount(MediosListaView)
    await flushPromises()
    const botones = [
      vista.get('ul[aria-label="Archivos de la mediateca"] button'),
      vista.get('form[role="search"] button[type="submit"]'),
      ...vista.findAll('nav[aria-label="Paginación de la mediateca"] button'),
    ]
    expect(botones).toHaveLength(4)
    for (const boton of botones) expect(boton.classes(), boton.text()).toContain('min-h-11')
    expect(vista.get('#medios-por-pagina').classes()).toContain('h-11')
    vista.unmount()
  })
})
