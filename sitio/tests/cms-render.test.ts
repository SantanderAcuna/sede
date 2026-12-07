import { describe, expect, it } from 'vitest'

import {
  bloquesDeRegion,
  claseDeAviso,
  conHtmlSaneado,
  embedDeVideo,
  rolDeAviso,
  slugCanonicoDeRespuesta,
  texto,
  urlSegura,
  type PaginaCms,
} from '../app/utils/cms'

function pagina(regiones: PaginaCms['regiones']): PaginaCms {
  return { slug: 'inicio-cms', idioma: 'es-CO', titulo: 'Página', tipo_pagina: 'seccion', es_inicio: false, seo: {}, regiones }
}

describe('urlSegura', () => {
  it('acepta rutas propias y los esquemas permitidos', () => {
    expect(urlSegura('/transparencia')).toBe('/transparencia')
    expect(urlSegura('https://ejemplo.test/a')).toBe('https://ejemplo.test/a')
    expect(urlSegura('mailto:atencion@ejemplo.test')).toBe('mailto:atencion@ejemplo.test')
    expect(urlSegura('tel:+576000000')).toBe('tel:+576000000')
  })

  it('descarta esquemas peligrosos, direcciones relativas al protocolo y valores que no son texto', () => {
    expect(urlSegura('javascript:alert(1)')).toBeNull()
    expect(urlSegura('data:text/html,<script>1</script>')).toBeNull()
    expect(urlSegura('//otro.sitio/x')).toBeNull()
    expect(urlSegura('   ')).toBeNull()
    expect(urlSegura(null)).toBeNull()
    expect(urlSegura(42)).toBeNull()
    expect(urlSegura('no es una url')).toBeNull()
  })
})

describe('embedDeVideo', () => {
  it('incrusta YouTube por el dominio sin cookies y Vimeo por su reproductor', () => {
    expect(embedDeVideo('https://www.youtube.com/watch?v=abcDEF12345')).toBe('https://www.youtube-nocookie.com/embed/abcDEF12345')
    expect(embedDeVideo('https://youtu.be/abcDEF12345')).toBe('https://www.youtube-nocookie.com/embed/abcDEF12345')
    expect(embedDeVideo('https://vimeo.com/123456789')).toBe('https://player.vimeo.com/video/123456789')
  })

  it('no incrusta proveedores desconocidos, identificadores raros ni rutas propias', () => {
    expect(embedDeVideo('https://otro.test/video.mp4')).toBeNull()
    expect(embedDeVideo('https://www.youtube.com/watch?v=<script>')).toBeNull()
    expect(embedDeVideo('https://vimeo.com/no-numerico')).toBeNull()
    expect(embedDeVideo('/api/v1/cms/medios/x/archivo')).toBeNull()
    expect(embedDeVideo(undefined)).toBeNull()
  })
})

describe('avisos', () => {
  it('el urgente es alerta; el mantenimiento, advertencia; el resto, informativo', () => {
    expect(claseDeAviso('urgente')).toBe('alert alert-danger')
    expect(claseDeAviso('mantenimiento')).toBe('alert alert-warning')
    expect(claseDeAviso('informacion')).toBe('alert alert-info')
    expect(claseDeAviso(undefined)).toBe('alert alert-info')
    expect(rolDeAviso('urgente')).toBe('alert')
    expect(rolDeAviso('informacion')).toBe('status')
  })

  it('la advertencia, que el catálogo del CMS define, se dibuja como advertencia', () => {
    expect(claseDeAviso('advertencia')).toBe('alert alert-warning')
    expect(rolDeAviso('advertencia')).toBe('status')
  })
})

describe('texto', () => {
  it('solo devuelve cadenas con contenido', () => {
    expect(texto('hola')).toBe('hola')
    expect(texto('  ')).toBeNull()
    expect(texto(3)).toBeNull()
  })
})

describe('regiones', () => {
  it('una región sin bloques es una lista vacía', () => {
    expect(bloquesDeRegion(pagina({}), 'lateral')).toEqual([])
  })
})

describe('conHtmlSaneado', () => {
  const sanear = (html: string): string => html.replace(/<script.*?<\/script>/g, '')

  it('sanea el HTML de los bloques de texto y de los ítems de un acordeón, sin tocar la entrada', () => {
    const original = pagina({
      principal: [
        { tipo: 'texto_rico', orden: 1, ancla: null, clase_css: null, contenido: { html: '<p>Hola</p><script>x()</script>' } },
        {
          tipo: 'acordeon',
          orden: 2,
          ancla: null,
          clase_css: null,
          contenido: { titulo: 'Preguntas', items: [{ titulo: 'Uno', html: '<p>a</p><script>y()</script>', abierto_por_defecto: false }] },
        },
        { tipo: 'separador', orden: 3, ancla: null, clase_css: null, contenido: {} },
      ],
    })

    const limpia = conHtmlSaneado(original, sanear)

    expect(limpia.regiones.principal?.[0]?.contenido.html).toBe('<p>Hola</p>')
    expect((limpia.regiones.principal?.[1]?.contenido.items as Array<{ html: string }>)[0]?.html).toBe('<p>a</p>')
    expect(limpia.regiones.principal?.[2]?.contenido).toEqual({})
    expect(original.regiones.principal?.[0]?.contenido.html).toContain('<script>')
  })
})

describe('slugCanonicoDeRespuesta', () => {
  it('reconoce el cuerpo de una redirección: trae el slug canónico y ninguna región', () => {
    expect(slugCanonicoDeRespuesta({ data: { slug_canonico: 'nueva-ruta' } })).toBe('nueva-ruta')
  })

  it('una página real, con sus regiones, no es una redirección', () => {
    expect(slugCanonicoDeRespuesta({ data: { slug: 'x', slug_canonico: 'otra', regiones: {} } })).toBeNull()
    expect(slugCanonicoDeRespuesta({ data: { slug: 'x', regiones: { principal: [] } } })).toBeNull()
  })

  it.each([
    ['con caracteres peligrosos', '../etc/passwd'],
    ['con mayúsculas', 'Con Mayusculas'],
    ['con una barra', 'a/b'],
    ['vacío', ''],
    ['que no es texto', 42],
  ])('no redirige a un slug %s', (_caso, slug) => {
    expect(slugCanonicoDeRespuesta({ data: { slug_canonico: slug } })).toBeNull()
  })

  it.each([[{}], [{ data: null }], [{ data: 'x' }], [{ data: {} }]])('tolera la respuesta %j', (respuesta) => {
    expect(slugCanonicoDeRespuesta(respuesta)).toBeNull()
  })
})
