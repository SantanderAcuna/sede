/**
 * F7.4b · El render de cada tipo de bloque del CMS.
 *
 * Se monta el componente en jsdom con contenido de prueba (ficticio, con la forma que entrega la API) y se comprueba
 * lo que el ciudadano ve y lo que el lector de pantalla oye; axe revisa cada tipo. No mide contraste ni geometría:
 * eso lo hace la puerta visual con navegador real.
 */
import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { RouterLinkStub } from '@vue/test-utils'

import BloqueCms from '../app/components/BloqueCms.vue'
import type { BloqueCms as Bloque } from '../app/utils/cms'
import { violacionesAxe } from './ayudas/axe'

const MEDIO = '/api/v1/cms/medios/11111111-1111-4111-8111-111111111111/archivo'

function montar(tipo: string, contenido: Record<string, unknown>, extra: Partial<Bloque> = {}) {
  const bloque: Bloque = { tipo, orden: 1, ancla: null, clase_css: null, contenido, ...extra }
  return mount(BloqueCms, { attachTo: document.body, props: { bloque }, global: { stubs: { NuxtLink: RouterLinkStub } } })
}

let montado: ReturnType<typeof montar> | undefined

afterEach(() => {
  montado?.unmount()
  montado = undefined
})

describe('BloqueCms', () => {
  it('texto_rico pinta el HTML que recibe, con su ancla', async () => {
    montado = montar('texto_rico', { html: '<h2>Título</h2><p>Cuerpo</p>' }, { ancla: 'intro' })
    expect(montado.find('#intro h2').text()).toBe('Título')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('imagen con variantes ofrece srcset y sizes; sin variantes o con un srcset ajeno, no', async () => {
    const SRCSET = `${MEDIO.replace('/archivo', '/variantes/320w')} 320w, ${MEDIO.replace('/archivo', '/variantes/768w')} 768w, ${MEDIO} 1600w`
    montado = montar('imagen', { url: MEDIO, alt: 'Escudo', srcset: SRCSET })
    expect(montado.find('img').attributes('srcset')).toBe(SRCSET)
    expect(montado.find('img').attributes('sizes')).toBe('(min-width: 1200px) 1140px, 100vw')
    expect(montado.find('img').attributes('src')).toBe(MEDIO)
    expect(await violacionesAxe(montado.element)).toEqual([])
    montado.unmount()

    montado = montar('imagen', { url: MEDIO, alt: 'Escudo' })
    expect(montado.find('img').attributes('srcset')).toBeUndefined()
    expect(montado.find('img').attributes('sizes')).toBeUndefined()
    montado.unmount()

    montado = montar('imagen', { url: MEDIO, alt: 'Escudo', srcset: 'https://otro.sitio/x.png 320w, javascript:alert(1) 2x' })
    expect(montado.find('img').attributes('srcset')).toBeUndefined()
  })

  it('la galería usa el srcset de cada foto con sus propios tamaños', () => {
    const SRCSET = `${MEDIO.replace('/archivo', '/variantes/320w')} 320w, ${MEDIO} 900w`
    montado = montar('galeria', { items: [{ url: MEDIO, alt: 'Uno', srcset: SRCSET }, { url: MEDIO, alt: 'Dos' }] })
    const imagenes = montado.findAll('img')
    expect(imagenes[0]!.attributes('srcset')).toBe(SRCSET)
    expect(imagenes[0]!.attributes('sizes')).toBe('(min-width: 768px) 33vw, 100vw')
    expect(imagenes[1]!.attributes('srcset')).toBeUndefined()
  })

  it('imagen usa el texto alternativo y un decorativo lo deja vacío', async () => {
    montado = montar('imagen', { url: MEDIO, alt: 'Escudo', es_decorativo: false, pie: 'El escudo' })
    expect(montado.find('img').attributes('alt')).toBe('Escudo')
    expect(montado.find('figcaption').text()).toBe('El escudo')
    expect(await violacionesAxe(montado.element)).toEqual([])
    montado.unmount()

    montado = montar('imagen', { url: MEDIO, alt: 'No se usa', es_decorativo: true })
    expect(montado.find('img').attributes('alt')).toBe('')
  })

  it('una imagen con enlace javascript: no pinta el enlace', () => {
    montado = montar('imagen', { url: MEDIO, alt: 'Escudo', enlace_url: 'javascript:alert(1)' })
    expect(montado.find('a').exists()).toBe(false)
  })

  it('un bloque de imagen sin URL no pinta nada', () => {
    montado = montar('imagen', { alt: 'Sin archivo' })
    expect(montado.find('img').exists()).toBe(false)
  })

  it('video de YouTube se incrusta sin cookies, con título, y la transcripción va en un acordeón', () => {
    montado = montar('video', { url_externa: 'https://youtu.be/abcDEF12345', guion_texto: 'Texto del video' })
    expect(montado.find('iframe').attributes('src')).toBe('https://www.youtube-nocookie.com/embed/abcDEF12345')
    expect(montado.find('iframe').attributes('title')).toBe('Video')
    expect(montado.text()).toContain('Transcripción del video')
    // axe no puede entrar a un `iframe` en jsdom: el título (regla `frame-title`) se afirma arriba y el navegador real lo revisa.
  })

  it('video de un proveedor desconocido se ofrece como enlace y nunca como iframe', () => {
    montado = montar('video', { url_externa: 'https://otro.test/v.mp4' })
    expect(montado.find('iframe').exists()).toBe(false)
    expect(montado.find('a').attributes('href')).toBe('https://otro.test/v.mp4')
    expect(montado.find('a').attributes('rel')).toBe('noopener noreferrer')
  })

  it('video propio usa controles y subtítulos', async () => {
    montado = montar('video', { url: MEDIO, subtitulos_url: 'https://ejemplo.test/sub.vtt' })
    expect(montado.find('video').attributes('controls')).toBeDefined()
    expect(montado.find('video').attributes('autoplay')).toBeUndefined()
    expect(montado.find('track').attributes('kind')).toBe('captions')
  })

  it('galería pinta cada imagen con su alt y descarta las de dirección insegura', async () => {
    montado = montar('galeria', {
      titulo: 'Obras',
      items: [
        { url: MEDIO, alt: 'Obra 1', pie: 'Primera' },
        { url: 'javascript:1', alt: 'Mala', pie: null },
      ],
    })
    expect(montado.findAll('img')).toHaveLength(1)
    expect(montado.find('h2').text()).toBe('Obras')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('enlace usa la página destino cuando no hay dirección y descarta esquemas inseguros', () => {
    montado = montar('enlace', { etiqueta: 'Ver trámites', pagina_slug: 'tramites', target: '_self', descripcion: 'Todos' })
    expect(montado.find('a').attributes('href')).toBe('/tramites')
    montado.unmount()

    montado = montar('enlace', { etiqueta: 'Mala', url: 'javascript:alert(1)' })
    expect(montado.find('a').exists()).toBe(false)
  })

  it('acordeón respeta «abierto por defecto» y, si no permite varios abiertos, cierra los demás', async () => {
    montado = montar('acordeon', {
      titulo: 'Preguntas',
      permite_multiples_abiertos: false,
      items: [
        { titulo: 'Uno', html: '<p>a</p>', abierto_por_defecto: true },
        { titulo: 'Dos', html: '<p>b</p>', abierto_por_defecto: false },
      ],
    })
    const botones = montado.findAll('button')
    expect(botones[0]?.attributes('aria-expanded')).toBe('true')
    expect(botones[1]?.attributes('aria-expanded')).toBe('false')

    await botones[1]?.trigger('click')
    expect(montado.findAll('button')[0]?.attributes('aria-expanded')).toBe('false')
    expect(montado.findAll('button')[1]?.attributes('aria-expanded')).toBe('true')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('lista pinta título, fecha, resumen e imagen de cada ítem y el estado vacío dice por qué', async () => {
    montado = montar('lista', {
      titulo: 'Noticias',
      ver_mas_slug: 'noticias',
      items: [
        { titulo: 'Obra nueva', slug: 'obra-nueva', resumen: 'Resumen', publicada_en: '2026-12-01T12:00:00-05:00', imagen: { url: MEDIO, alt: 'Foto de la obra' } },
      ],
    })
    expect(montado.text()).toContain('Obra nueva')
    expect(montado.text()).toContain('1 de diciembre de 2026')
    expect(montado.find('img').attributes('alt')).toBe('Foto de la obra')
    expect(await violacionesAxe(montado.element)).toEqual([])
    montado.unmount()

    montado = montar('lista', { titulo: 'Noticias', items: [] })
    expect(montado.text()).toContain('No consta información publicada en esta lista.')
  })

  it('aviso urgente interrumpe (role alert) y uno informativo se anuncia con calma (role status)', async () => {
    montado = montar('aviso', { tipo_aviso: 'urgente', mensaje: 'Cierre de la sede', url_destino: 'https://ejemplo.test/info' })
    expect(montado.attributes('role')).toBe('alert')
    expect(montado.classes()).toContain('alert-danger')
    expect(montado.find('a').attributes('href')).toBe('https://ejemplo.test/info')
    expect(await violacionesAxe(montado.element)).toEqual([])
    montado.unmount()

    montado = montar('aviso', { tipo_aviso: 'informativo', mensaje: 'Horario nuevo' })
    expect(montado.attributes('role')).toBe('status')
  })

  it('documento enlaza al archivo y dice formato y peso', async () => {
    montado = montar('documento', { url: '/api/v1/transparencia/documentos/plan/archivo', etiqueta: 'Plan de acción', formato: 'pdf', peso_bytes: 2621440 })
    expect(montado.find('a').attributes('href')).toBe('/api/v1/transparencia/documentos/plan/archivo')
    expect(montado.text()).toContain('Plan de acción (PDF, 2,5 MB)')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('tabla tiene leyenda, títulos de columna, encabezado de fila y una región que se puede desplazar con teclado', async () => {
    montado = montar('tabla', { leyenda: 'Términos', columnas: ['Petición', 'Días'], filas: [['Consulta', '30'], ['<b>Información</b>', '10']], encabezado_de_fila: true, ordenable: true })

    expect(montado.find('caption').text()).toBe('Términos')
    expect(montado.findAll('thead th[scope="col"]').map((th) => th.text())).toEqual(['Petición', 'Días'])
    expect(montado.find('tbody th[scope="row"]').text()).toBe('Consulta')
    expect(montado.find('tbody b').exists()).toBe(false)
    const region = montado.find('.tabla-govco[role="region"]')
    expect(region.attributes()).toMatchObject({ tabindex: '0', 'aria-label': 'Términos' })

    await montado.findAll('thead button')[1]!.trigger('click')
    // El rótulo de cada dato (solo para el teléfono) va aparte del dato: se lee lo que sigue a él
    expect(montado.findAll('tbody tr td').map((td) => td.text().replace(td.find('.tabla-rotulo').text(), '').trim())).toEqual(['10', '30'])
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('una tabla no ordenable no ofrece botones, y sin columnas no pinta nada', () => {
    montado = montar('tabla', { leyenda: 'L', columnas: ['A', 'B'], filas: [['1', '2']], encabezado_de_fila: false, ordenable: false })
    expect(montado.find('button').exists()).toBe(false)
    expect(montado.find('tbody th').exists()).toBe(false)
    montado.unmount()

    montado = montar('tabla', { leyenda: 'L', columnas: [], filas: [] })
    expect(montado.html()).toBe('<!--v-if-->')
  })

  it('separador es una línea; un tipo desconocido y un formulario sin campos no pintan nada', () => {
    montado = montar('separador', {})
    expect(montado.find('hr').exists()).toBe(true)
    montado.unmount()

    montado = montar('formulario', { clave: 'contacto', campos: [] })
    expect(montado.html()).toBe('<!--v-if-->')
    montado.unmount()

    montado = montar('tipo-que-no-existe', {})
    expect(montado.html()).toBe('<!--v-if-->')
  })
})

describe('BloqueCms · contactos de la entidad', () => {
  it('enlaza los correos, escribe los teléfonos y no tiene violaciones', async () => {
    montado = montar('contactos_entidad', {
      contactos: [
        { clase: 'correo', etiqueta: 'Correo de atención al ciudadano', valor: 'atencion@ejemplo.test' },
        { clase: 'telefono', etiqueta: 'Teléfono conmutador', valor: '+57 600 000 0000' },
      ],
    })

    expect(montado.findAll('li')).toHaveLength(2)
    expect(montado.find('a').attributes('href')).toBe('mailto:atencion@ejemplo.test')
    expect(montado.text()).toContain('Teléfono conmutador: +57 600 000 0000')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('sin contactos lo dice en vez de dejar una lista vacía', () => {
    montado = montar('contactos_entidad', { contactos: [] })

    expect(montado.find('ul').exists()).toBe(false)
    expect(montado.text()).toBe('No fue posible cargar los canales de contacto.')
  })
})

describe('BloqueCms · criterios de accesibilidad', () => {
  const tabla = {
    leyenda: 'Estado de cada criterio del Anexo 1',
    columnas: [{ clave: 'criterio', titulo: 'Criterio' }, { clave: 'estado', titulo: 'Estado' }, { clave: 'fecha', titulo: 'Última evaluación' }, { clave: 'evidencia', titulo: 'Evidencia' }],
    filas: [{ id: 'CC1', celdas: { criterio: { texto: 'CC1 · Alternativa texto' }, estado: { texto: 'Cumple (AA)' }, fecha: { texto: '1 de diciembre de 2026' }, evidencia: { texto: 'Informe de la auditoría', enlace: '/api/v1/transparencia/documentos/informe/archivo' } } }],
    columnaEncabezadoFila: 'criterio',
  }

  it('muestra el resumen, el certificado y la tabla de criterios', async () => {
    montado = montar('criterios_accesibilidad', {
      resumen: '1 de 32 criterios evaluados: 1 cumple y 0 no cumplen.',
      certificado: { version: 1, emisor: 'Representante, Representante legal', fecha: '2 de diciembre de 2026', nivel: 'AA', porcentaje: '96.5 %', enlace: 'https://ejemplo.test/c.pdf' },
      tabla,
    })

    expect(montado.text()).toContain('1 de 32 criterios evaluados')
    expect(montado.text()).toContain('Certificado versión 1, nivel AA, 96.5 % de cumplimiento')
    expect(montado.find('a').attributes('href')).toBe('https://ejemplo.test/c.pdf')
    expect(montado.find('tbody a').attributes('href')).toBe('/api/v1/transparencia/documentos/informe/archivo')
    expect(montado.find('tbody a').text()).toBe('Informe de la auditoría')
    expect(montado.find('caption').text()).toBe('Estado de cada criterio del Anexo 1')
    expect(montado.find('tbody th[scope="row"]').text()).toBe('CC1 · Alternativa texto')
    expect(await violacionesAxe(montado.element)).toEqual([])
  })

  it('un enlace de certificado inseguro no se dibuja como enlace', () => {
    montado = montar('criterios_accesibilidad', { resumen: 'x', certificado: { version: 1, emisor: 'A', fecha: 'f', nivel: 'AA', porcentaje: null, enlace: 'javascript:alert(1)' }, tabla })

    expect(montado.find('a').attributes('href')).toBeUndefined()
  })

  it('si no se pudo cargar lo dice, sin tabla', () => {
    montado = montar('criterios_accesibilidad', { tabla: null, resumen: null, certificado: null })

    expect(montado.find('table').exists()).toBe(false)
    expect(montado.text()).toBe('No fue posible cargar la evaluación de accesibilidad.')
  })
})
