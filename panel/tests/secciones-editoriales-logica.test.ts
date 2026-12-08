/**
 * F7.6a · Lógica de los roles editoriales por sección.
 */
import { describe, expect, it } from 'vitest'
import type { PaginaAdmin } from '../src/api/cms'
import type { SeccionEditorial } from '../src/api/usuarios'
import { nombreDeSeccion, opcionesDeSeccion, esquemaDeOtorgamiento, yaTieneElRol } from '../src/views/admin/usuarios/secciones-editoriales-logica'

const pagina = (uuid: string, clave: string, titulo: string | null): PaginaAdmin => ({ uuid, clave, version_actual: titulo === null ? null : { titulo } } as unknown as PaginaAdmin)
const seccion = (id: number, paginaUuid: string, rol: string): SeccionEditorial => ({
  id, type: 'seccion_editorial', pagina: { uuid: paginaUuid, clave: `clave-${paginaUuid}` }, rol: { codigo: rol, nombre: rol }, otorgado_en: null, otorgado_por: null,
})

describe('opcionesDeSeccion', () => {
  it('muestra «Título (clave)», usa la clave si no hay versión y ordena por nombre', () => {
    const opciones = opcionesDeSeccion([pagina('p2', 'tramites', 'Trámites'), pagina('p1', 'sin-version', null), pagina('p3', 'alcaldia', 'Alcaldía')])
    expect(opciones.map((o) => o.etiqueta)).toEqual(['Alcaldía (alcaldia)', 'sin-version', 'Trámites (tramites)'])
  })

  it('una lista vacía no da opciones', () => {
    expect(opcionesDeSeccion([])).toEqual([])
  })
})

describe('nombreDeSeccion', () => {
  it('usa el nombre legible si la página está en la lista y si no, su clave', () => {
    const opciones = opcionesDeSeccion([pagina('p1', 'alcaldia', 'Alcaldía')])
    expect(nombreDeSeccion(seccion(1, 'p1', 'editor'), opciones)).toBe('Alcaldía (alcaldia)')
    expect(nombreDeSeccion(seccion(2, 'p9', 'editor'), opciones)).toBe('clave-p9')
  })
})

describe('esquemaDeOtorgamiento', () => {
  const otorgadas = [seccion(1, 'p1', 'editor')]
  const mensajes = (resultado: { success: boolean; error?: { issues: { message: string; path: PropertyKey[] }[] } }): Record<string, string> =>
    resultado.success ? {} : Object.fromEntries((resultado.error?.issues ?? []).map((i) => [String(i.path[0]), i.message]))

  it('exige sección y rol', () => {
    expect(mensajes(esquemaDeOtorgamiento(() => []).safeParse({ pagina_uuid: '', rol: '' }))).toEqual({ pagina_uuid: 'Elija la sección.', rol: 'Elija el rol editorial.' })
  })

  it('rechaza el mismo rol en la misma sección pero no en otra ni con otro rol', () => {
    const esquema = esquemaDeOtorgamiento(() => otorgadas)
    expect(yaTieneElRol(otorgadas, 'p1', 'editor')).toBe(true)
    expect(mensajes(esquema.safeParse({ pagina_uuid: 'p1', rol: 'editor' })).rol).toBe('La persona ya tiene ese rol en esa sección.')
    expect(esquema.safeParse({ pagina_uuid: 'p2', rol: 'editor' }).success).toBe(true)
    expect(esquema.safeParse({ pagina_uuid: 'p1', rol: 'revisor' }).success).toBe(true)
  })

  it('lee las secciones cuando se valida, no cuando se crea el esquema', () => {
    let actuales: SeccionEditorial[] = []
    const esquema = esquemaDeOtorgamiento(() => actuales)
    expect(esquema.safeParse({ pagina_uuid: 'p1', rol: 'editor' }).success).toBe(true)
    actuales = otorgadas
    expect(esquema.safeParse({ pagina_uuid: 'p1', rol: 'editor' }).success).toBe(false)
  })
})
