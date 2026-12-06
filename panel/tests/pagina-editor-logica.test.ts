/**
 * F7.5c1 · Lógica pura del editor de una página del CMS.
 *
 * Lo que decide qué se puede hacer con una versión (editarla, qué botones del flujo mostrar) viene de la API
 * (`transiciones_disponibles`); el panel solo lo traduce a palabras y comprueba lo que puede comprobar antes de enviar.
 *
 *  - ED-1  Solo una versión en borrador se edita.
 *  - ED-2  Cada transición del flujo tiene una acción en palabras; una desconocida no rompe el panel.
 *  - ED-3  Programar exige fecha; el resto de las transiciones, no.
 *  - ED-4  La dirección (slug) se valida con el mismo patrón que el servidor.
 *  - ED-5  El cuerpo de la versión no envía lo vacío y conserva lo escrito.
 *  - ED-6  La fecha de programación viaja con la zona horaria de quien la escribe.
 *  - ED-8  Los tipos de bloque y las regiones se nombran en español; un código desconocido se muestra tal cual.
 *  - ED-7  Los errores de validación del servidor se leen por campo.
 */
import { AxiosError, type AxiosResponse } from 'axios'
import { describe, expect, it } from 'vitest'

import {
  accionDeTransicion,
  cuerpoDeVersion,
  erroresDeValidacion,
  esBorrador,
  etiquetaDeRegion,
  etiquetaDeTipoDeBloque,
  fechaLocalAIso,
  mensajeDeSlug,
  OPCIONES_ROBOTS,
  requiereFecha,
  versionDeFormulario,
} from '../src/views/admin/contenido/pagina-editor-logica'

const version = (estado: string) => ({
  uuid: 'v1', numero_version: 1, titulo: 'T', resumen: null, seo_titulo: null, seo_descripcion: null,
  seo_canonical: null, seo_robots: 'index,follow', motivo_cambio: null, estado: { codigo: estado, nombre: estado },
})

describe('esBorrador (ED-1)', () => {
  it('solo el borrador se edita', () => {
    expect(esBorrador(version('borrador'))).toBe(true)
    for (const estado of ['en_revision', 'aprobado', 'programado', 'publicado', 'retirado', 'archivado']) {
      expect(esBorrador(version(estado))).toBe(false)
    }
  })
})

describe('accionDeTransicion (ED-2, ED-3)', () => {
  it.each([
    ['en_revision', 'Enviar a revisión'],
    ['aprobado', 'Aprobar'],
    ['programado', 'Programar publicación'],
    ['publicado', 'Publicar'],
    ['retirado', 'Retirar'],
    ['archivado', 'Archivar'],
    ['borrador', 'Devolver a borrador'],
  ])('%s se muestra «%s»', (destino, texto) => {
    expect(accionDeTransicion(destino)).toBe(texto)
  })

  it('un destino desconocido se muestra tal cual', () => {
    expect(accionDeTransicion('inventado')).toBe('inventado')
  })

  it('solo programar exige fecha', () => {
    expect(requiereFecha('programado')).toBe(true)
    expect(requiereFecha('publicado')).toBe(false)
    expect(requiereFecha('retirado')).toBe(false)
  })
})

describe('mensajeDeSlug (ED-4)', () => {
  it.each([['transparencia'], ['atencion-ciudadana'], ['a1-b2']])('%s es válido', (slug) => {
    expect(mensajeDeSlug(slug)).toBe('')
  })

  it.each([
    [''],
    ['  '],
    ['Con Mayusculas'],
    ['con espacios'],
    ['con_guion_bajo'],
    ['-empieza'],
    ['termina-'],
    ['doble--guion'],
    ['/con/barra'],
    ['ñandú'],
  ])('%j no es válido', (slug) => {
    expect(mensajeDeSlug(slug)).not.toBe('')
  })

  it('un slug demasiado largo no es válido', () => {
    expect(mensajeDeSlug('a'.repeat(201))).not.toBe('')
  })
})

describe('versión y formulario (ED-5)', () => {
  it('pasa de la versión al formulario sin nulos', () => {
    const formulario = versionDeFormulario({ ...version('borrador'), resumen: null, seo_canonical: null })
    expect(formulario).toEqual({
      titulo: 'T', resumen: '', seo_titulo: '', seo_descripcion: '', seo_canonical: '', seo_robots: 'index,follow', motivo_cambio: '',
    })
  })

  it('envía null en lo que se dejó vacío y recorta espacios', () => {
    expect(cuerpoDeVersion({
      titulo: '  Título  ', resumen: '', seo_titulo: ' ', seo_descripcion: 'Descripción', seo_canonical: '', seo_robots: 'noindex,follow', motivo_cambio: '',
    })).toEqual({
      titulo: 'Título', resumen: null, seo_titulo: null, seo_descripcion: 'Descripción', seo_canonical: null, seo_robots: 'noindex,follow', motivo_cambio: null,
    })
  })

  it('los valores de robots son los que acepta el servidor', () => {
    expect(OPCIONES_ROBOTS.map((o) => o.valor)).toEqual(['index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow'])
  })
})

describe('fechaLocalAIso (ED-6)', () => {
  it('convierte la fecha escrita a ISO con la zona de quien la escribe', () => {
    const iso = fechaLocalAIso('2027-03-04T09:30')
    expect(iso).toBe(new Date(2027, 2, 4, 9, 30).toISOString())
  })

  it.each([[''], ['no es fecha'], ['2027-13-45T99:99']])('%j no es una fecha válida', (valor) => {
    expect(fechaLocalAIso(valor)).toBeNull()
  })
})

describe('erroresDeValidacion (ED-7)', () => {
  const error422 = (errors: Record<string, string[]>) =>
    new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

  it('toma el primer mensaje de cada campo', () => {
    expect(erroresDeValidacion(error422({ motivo: ['Ese cambio exige un motivo.', 'otro'], estado: ['No se puede.'] }))).toEqual({
      motivo: 'Ese cambio exige un motivo.',
      estado: 'No se puede.',
    })
  })

  it('un error que no es de validación no da errores por campo', () => {
    expect(erroresDeValidacion(new Error('red'))).toEqual({})
    expect(erroresDeValidacion(new AxiosError('x', '500', undefined, undefined, { status: 500, data: {} } as AxiosResponse))).toEqual({})
  })
})

describe('nombres de bloques y regiones (ED-8)', () => {
  it.each([
    ['hero', 'Portada'],
    ['superior', 'Superior'],
    ['principal', 'Principal'],
    ['lateral', 'Lateral'],
    ['inferior', 'Inferior'],
    ['pie', 'Pie'],
  ])('la región %s es «%s»', (codigo, nombre) => {
    expect(etiquetaDeRegion(codigo)).toBe(nombre)
  })

  it.each([
    ['texto_rico', 'Texto enriquecido'],
    ['imagen', 'Imagen'],
    ['video', 'Video'],
    ['galeria', 'Galería'],
    ['enlace', 'Enlace'],
    ['acordeon', 'Acordeón'],
    ['lista', 'Lista'],
    ['aviso', 'Aviso'],
    ['documento', 'Documento'],
    ['formulario', 'Formulario'],
    ['separador', 'Separador'],
    ['hero', 'Portada con imagen'],
  ])('el bloque %s es «%s»', (codigo, nombre) => {
    expect(etiquetaDeTipoDeBloque(codigo)).toBe(nombre)
  })

  it('un código desconocido se muestra tal cual', () => {
    expect(etiquetaDeRegion('inventada')).toBe('inventada')
    expect(etiquetaDeTipoDeBloque('inventado')).toBe('inventado')
  })
})
