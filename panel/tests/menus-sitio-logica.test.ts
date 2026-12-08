/**
 * F7.7 · Lógica de la pantalla de menús del sitio: esquemas, cuerpos y árbol de ítems.
 */
import { describe, expect, it } from 'vitest'
import type { ItemDeMenuAdmin, MenuAdmin } from '../src/api/menus-sitio'
import {
  candidatosAPadre,
  cuerpoDeItem,
  cuerpoDeMenu,
  descripcionDelDestino,
  esquemaDeItem,
  esquemaDeMenu,
  filasDelArbol,
  itemDe,
  itemVacio,
  menuDe,
  menuVacio,
} from '../src/views/admin/contenido/menus-sitio-logica'

const item = (uuid: string, extra: Partial<ItemDeMenuAdmin> = {}): ItemDeMenuAdmin => ({
  uuid,
  type: 'menu-item',
  padre_uuid: null,
  etiqueta: `Ítem ${uuid}`,
  pagina: null,
  url_externa: `/${uuid}`,
  orden: 1,
  icono: null,
  target: '_self',
  rel: null,
  es_visible: true,
  vigente_desde: null,
  vigente_hasta: null,
  ...extra,
})

const mensajes = (resultado: { success: boolean; error?: { issues: { message: string; path: PropertyKey[] }[] } }): Record<string, string> =>
  resultado.success ? {} : Object.fromEntries((resultado.error?.issues ?? []).map((i) => [String(i.path[0]), i.message]).reverse())

describe('esquemaDeMenu', () => {
  const completo = { ...menuVacio(), clave: 'principal', nombre: 'Menú principal' }

  it('un formulario vacío pide la clave y el nombre', () => {
    const errores = mensajes(esquemaDeMenu.safeParse(menuVacio()))
    expect(errores.clave).toBe('Escriba la clave del menú.')
    expect(errores.nombre).toBe('Escriba el nombre del menú.')
  })

  it('acepta un menú completo', () => {
    expect(esquemaDeMenu.safeParse(completo).success).toBe(true)
  })

  it('rechaza una clave con mayúsculas o espacios', () => {
    expect(mensajes(esquemaDeMenu.safeParse({ ...completo, clave: 'Con Espacios' })).clave).toContain('minúsculas')
  })

  it('la profundidad va de 1 a 5', () => {
    expect(mensajes(esquemaDeMenu.safeParse({ ...completo, maxima_profundidad: 0 })).maxima_profundidad).toBe('La profundidad va de 1 a 5 niveles.')
    expect(mensajes(esquemaDeMenu.safeParse({ ...completo, maxima_profundidad: 6 })).maxima_profundidad).toBe('La profundidad va de 1 a 5 niveles.')
  })
})

describe('esquemaDeItem', () => {
  const completo = { ...itemVacio(), etiqueta: 'Trámites', url_externa: '/tramites' }

  it('con dirección, esta es obligatoria', () => {
    expect(mensajes(esquemaDeItem.safeParse({ ...completo, url_externa: '' })).url_externa).toBe('Escriba la dirección a la que lleva el ítem.')
  })

  it('acepta direcciones completas, rutas del sitio y anclas', () => {
    for (const url of ['https://www.gov.co', '/tramites', '/transparencia#informacion', '#contenido']) {
      expect(esquemaDeItem.safeParse({ ...completo, url_externa: url }).success).toBe(true)
    }
  })

  it('rechaza esquemas peligrosos y rutas de protocolo relativo', () => {
    for (const url of ['javascript:alert(1)', '//evil.example', 'tramites']) {
      expect(mensajes(esquemaDeItem.safeParse({ ...completo, url_externa: url })).url_externa).toContain('dirección completa')
    }
  })

  it('un ítem que solo agrupa no necesita dirección', () => {
    expect(esquemaDeItem.safeParse({ ...completo, tipo_de_destino: 'agrupador', url_externa: '' }).success).toBe(true)
  })

  it('la posición es un entero o queda vacía', () => {
    expect(esquemaDeItem.safeParse({ ...completo, orden: '' }).success).toBe(true)
    expect(esquemaDeItem.safeParse({ ...completo, orden: '3' }).success).toBe(true)
    expect(mensajes(esquemaDeItem.safeParse({ ...completo, orden: '-1' })).orden).toContain('número entero')
    expect(mensajes(esquemaDeItem.safeParse({ ...completo, orden: '33000' })).orden).toContain('número entero')
  })
})

describe('cuerpos', () => {
  it('la ubicación del menú solo viaja al crear', () => {
    const formulario = { ...menuVacio(), clave: ' principal ', nombre: ' Menú ', descripcion: '  ' }
    expect(cuerpoDeMenu(formulario, true)).toMatchObject({ clave: 'principal', nombre: 'Menú', ubicacion: 'principal', descripcion: null })
    expect(cuerpoDeMenu(formulario, false)).not.toHaveProperty('ubicacion')
  })

  it('un ítem que agrupa lleva la marca # y sin posición no la envía', () => {
    const cuerpo = cuerpoDeItem({ ...itemVacio(), etiqueta: 'Atención', tipo_de_destino: 'agrupador' })
    expect(cuerpo).toMatchObject({ url_externa: '#', pagina_uuid: null, padre_uuid: null, target: '_self' })
    expect(cuerpo).not.toHaveProperty('orden')
  })

  it('con padre, posición y otra ventana los envía', () => {
    const cuerpo = cuerpoDeItem({ ...itemVacio('p1'), etiqueta: ' X ', url_externa: ' /x ', orden: '4', abrir_en_otra_ventana: true })
    expect(cuerpo).toMatchObject({ etiqueta: 'X', url_externa: '/x', padre_uuid: 'p1', orden: 4, target: '_blank' })
  })

  it('los formularios de edición salen de lo guardado', () => {
    const menu = {
      uuid: 'm',
      type: 'menu',
      clave: 'pie',
      nombre: 'Pie',
      descripcion: null,
      ubicacion: { codigo: 'pie', nombre: 'Pie' },
      maxima_profundidad: 2,
      es_visible: false,
      orden: 0,
      created_at: null,
      updated_at: null,
    } as MenuAdmin
    expect(menuDe(menu)).toMatchObject({ clave: 'pie', ubicacion: 'pie', maxima_profundidad: 2, es_visible: false, descripcion: '' })
    expect(itemDe(item('a', { url_externa: '#', padre_uuid: 'p', target: '_blank', orden: 2 }))).toMatchObject({
      tipo_de_destino: 'agrupador',
      url_externa: '',
      padre_uuid: 'p',
      abrir_en_otra_ventana: true,
      orden: '2',
    })
  })
})

describe('árbol de ítems', () => {
  const items = [item('b', { orden: 2 }), item('a', { orden: 1 }), item('a2', { padre_uuid: 'a', orden: 2 }), item('a1', { padre_uuid: 'a', orden: 1 }), item('a1x', { padre_uuid: 'a1', orden: 1 })]

  it('ordena cada padre seguido de sus hijos y da el nivel', () => {
    expect(filasDelArbol(items).map((f) => `${f.nivel}:${f.item.uuid}`)).toEqual(['1:a', '2:a1', '3:a1x', '2:a2', '1:b'])
  })

  it('un ítem nuevo puede ir bajo los que dejen un nivel libre', () => {
    expect(candidatosAPadre(items, 3, '').map((o) => o.uuid)).toEqual(['a', 'a1', 'a2', 'b'])
    expect(candidatosAPadre(items, 2, '').map((o) => o.uuid)).toEqual(['a', 'b'])
  })

  it('un ítem existente no se ofrece a sí mismo ni a su rama y respeta la profundidad con sus hijos', () => {
    // «a1» con su hijo ocupa 2 niveles: solo cabe bajo un ítem de nivel 1 con profundidad 3.
    expect(candidatosAPadre(items, 3, 'a1').map((o) => o.uuid)).toEqual(['a', 'b'])
    expect(candidatosAPadre(items, 2, 'a1')).toEqual([])
  })

  it('el texto del padre muestra su nivel con guiones', () => {
    expect(candidatosAPadre(items, 3, '').find((o) => o.uuid === 'a1')?.etiqueta).toBe('— Ítem a1')
  })

  it('describe a dónde lleva cada ítem', () => {
    expect(descripcionDelDestino(item('a', { url_externa: '#' }))).toBe('Solo agrupa (sin enlace)')
    expect(descripcionDelDestino(item('a', { url_externa: '/x' }))).toBe('/x')
    expect(descripcionDelDestino(item('a', { url_externa: null, pagina: { uuid: 'p', clave: 'inicio' } }))).toBe('Página «inicio»')
  })
})
