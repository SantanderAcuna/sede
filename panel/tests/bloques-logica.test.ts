/**
 * F7.5c2 · Lógica pura del editor de bloques de una versión (tipos sin medios).
 *
 * El servidor valida y es quien decide; el panel pasa entre lo que entrega la API y lo que edita cada formulario,
 * comprueba lo que se puede comprobar antes de enviar y arma el cuerpo de cada tipo.
 *
 *  - BL-1  Solo los tipos sin medios se editan en este corte; los demás se listan.
 *  - BL-2  Cada tipo nace con su contenido inicial.
 *  - BL-3  Del contenido de la API al formulario y de vuelta, sin nulos en los campos y sin vacíos en el envío.
 *  - BL-4  Cada tipo se valida con las reglas del servidor antes de enviar.
 *  - BL-5  Los campos comunes (clase CSS, ancla) se validan.
 *  - BL-6  Los errores del servidor se leen por campo, sin el prefijo `contenido.`.
 *  - BL-7  Subir y bajar un bloque dentro de su región; los extremos no se mueven.
 *  - BL-8  Los bloques se agrupan por región en el orden de lectura.
 *  - BL-9  Cada bloque se resume en una línea para la lista.
 */
import { AxiosError, type AxiosResponse } from 'axios'
import { describe, expect, it } from 'vitest'

import {
  agruparPorRegion,
  contenidoDeFormulario,
  contenidoInicial,
  cuerpoDeBloque,
  datosDeDocumento,
  erroresDeBloque,
  esEditable,
  moverEnRegion,
  resumenDeBloque,
  validarComunes,
  validarContenido,
  avisosDeVideo,
  MENSAJE_SIN_SUBTITULOS_NI_GUION,
  type BloqueDetalle,
  erroresDeEsquema,
  esquemaDeBloque,
  esquemaDeNuevoBloque,
  moverPregunta,
} from '../src/views/admin/contenido/pagina/bloques-logica'

const bloque = (extra: Partial<BloqueDetalle> = {}): BloqueDetalle => ({
  uuid: 'b1',
  tipo: 'texto_rico',
  region: 'principal',
  orden: 1,
  visible: true,
  clase_css: null,
  ancla: null,
  contenido: {},
  ...extra,
})

describe('esEditable (BL-1)', () => {
  it.each(['texto_rico', 'aviso', 'enlace', 'acordeon', 'lista', 'separador'])('%s se edita', (tipo) => {
    expect(esEditable(tipo)).toBe(true)
  })

  it.each(['imagen', 'hero', 'galeria', 'video', 'documento'])('%s se edita desde F7.5c3', (tipo) => {
    expect(esEditable(tipo)).toBe(true)
  })

  it.each(['formulario', 'inventado'])('%s todavía no', (tipo) => {
    expect(esEditable(tipo)).toBe(false)
  })
})

describe('contenidoInicial (BL-2)', () => {
  it('cada tipo nace con lo mínimo para empezar a escribir', () => {
    expect(contenidoInicial('texto_rico')).toEqual({ html: '' })
    expect(contenidoInicial('aviso')).toMatchObject({ tipo_aviso: '', mensaje: '' })
    expect(contenidoInicial('enlace')).toMatchObject({ tipo_enlace: '', etiqueta: '', target: '_self' })
    expect(contenidoInicial('acordeon')).toMatchObject({ permite_multiples_abiertos: true, items: [{ titulo: '', contenido_html: '', abierto_por_defecto: false }] })
    expect(contenidoInicial('lista')).toMatchObject({ limite: '5', orden: 'publicada_en_desc' })
    expect(contenidoInicial('separador')).toEqual({})
  })

  it('el acordeón nuevo no comparte la lista de preguntas con otro', () => {
    const a = contenidoInicial('acordeon') as { items: unknown[] }
    const b = contenidoInicial('acordeon') as { items: unknown[] }
    expect(a.items).not.toBe(b.items)
  })
})

describe('contenido: de la API al formulario y de vuelta (BL-3)', () => {
  it('el aviso pasa sin nulos y la vigencia a fecha local', () => {
    const formulario = contenidoDeFormulario('aviso', {
      tipo_aviso: 'urgente',
      mensaje: 'Cierre',
      vigente_desde: null,
      vigente_hasta: '2027-03-04T09:30:00-05:00',
      url_destino: null,
    })
    expect(formulario).toMatchObject({ tipo_aviso: 'urgente', mensaje: 'Cierre', vigente_desde: '', url_destino: '' })
    expect(String(formulario.vigente_hasta)).toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/)
  })

  it('el cuerpo del aviso no envía lo vacío y manda la vigencia en ISO', () => {
    const cuerpo = cuerpoDeBloque(
      'aviso',
      'superior',
      {
        tipo_aviso: 'informacion',
        mensaje: '  Texto  ',
        vigente_desde: '',
        vigente_hasta: '2027-03-04T09:30',
        url_destino: '',
      },
      { visible: true, clase_css: '', ancla: '' },
      null,
    )
    expect(cuerpo).toEqual({
      tipo: 'aviso',
      region: 'superior',
      visible: true,
      clase_css: null,
      ancla: null,
      contenido: { tipo_aviso: 'informacion', mensaje: 'Texto', vigente_desde: null, vigente_hasta: new Date(2027, 2, 4, 9, 30).toISOString(), url_destino: null },
    })
  })

  it('el enlace envía null en lo que se dejó vacío', () => {
    const cuerpo = cuerpoDeBloque(
      'enlace',
      'principal',
      {
        tipo_enlace: 'boton',
        etiqueta: 'Ir',
        url: '',
        pagina_destino_uuid: '',
        target: '_blank',
        descripcion: '',
      },
      { visible: true, clase_css: '', ancla: '' },
      null,
    )
    expect(cuerpo.contenido).toEqual({ tipo_enlace: 'boton', etiqueta: 'Ir', url: null, pagina_destino_uuid: null, target: '_blank', descripcion: null })
  })

  it('la lista envía el límite como número', () => {
    const cuerpo = cuerpoDeBloque(
      'lista',
      'principal',
      {
        titulo: '',
        tipo_pagina: '',
        categoria_noticia: 'prensa',
        limite: '8',
        orden: 'titulo',
        pagina_ver_mas_uuid: '',
      },
      { visible: true, clase_css: '', ancla: '' },
      null,
    )
    expect(cuerpo.contenido).toEqual({ titulo: null, tipo_pagina: null, categoria_noticia: 'prensa', limite: 8, orden: 'titulo', pagina_ver_mas_uuid: null })
  })

  it('el acordeón conserva sus preguntas y recorta los títulos', () => {
    const cuerpo = cuerpoDeBloque(
      'acordeon',
      'principal',
      {
        titulo: '',
        permite_multiples_abiertos: false,
        items: [{ titulo: ' Primera ', contenido_html: '<p>Uno</p>', abierto_por_defecto: true }],
      },
      { visible: true, clase_css: '', ancla: '' },
      null,
    )
    expect(cuerpo.contenido).toEqual({ titulo: null, permite_multiples_abiertos: false, items: [{ titulo: 'Primera', contenido_html: '<p>Uno</p>', abierto_por_defecto: true }] })
  })

  it('el separador no lleva contenido', () => {
    const cuerpo = cuerpoDeBloque('separador', 'principal', {}, { visible: true, clase_css: '', ancla: '' }, null)
    expect(cuerpo.contenido).toBeUndefined()
  })

  it('al crear va el tipo y el orden; al editar, ni tipo ni región si no cambian', () => {
    const nuevo = cuerpoDeBloque('separador', 'inferior', {}, { visible: true, clase_css: 'a b', ancla: 'seccion-1' }, 4)
    expect(nuevo).toMatchObject({ tipo: 'separador', region: 'inferior', orden: 4, clase_css: 'a b', ancla: 'seccion-1' })
  })
})

describe('validarContenido (BL-4)', () => {
  it('el texto exige contenido', () => {
    expect(validarContenido('texto_rico', { html: '' })).toHaveProperty('html')
    expect(validarContenido('texto_rico', { html: '<p></p>' })).toHaveProperty('html')
    expect(validarContenido('texto_rico', { html: '<p>Hola</p>' })).toEqual({})
  })

  it('el aviso exige tipo y mensaje, y una vigencia coherente', () => {
    expect(Object.keys(validarContenido('aviso', { tipo_aviso: '', mensaje: '', vigente_desde: '', vigente_hasta: '', url_destino: '' })).sort()).toEqual(['mensaje', 'tipo_aviso'])
    expect(
      validarContenido('aviso', {
        tipo_aviso: 'informacion',
        mensaje: 'x',
        vigente_desde: '2027-03-05T09:00',
        vigente_hasta: '2027-03-04T09:00',
        url_destino: '',
      }),
    ).toHaveProperty('vigente_hasta')
  })

  it('el enlace exige tipo, etiqueta y un destino (dirección o página)', () => {
    const vacio = { tipo_enlace: '', etiqueta: '', url: '', pagina_destino_uuid: '', target: '_self', descripcion: '' }
    expect(Object.keys(validarContenido('enlace', vacio)).sort()).toEqual(['destino', 'etiqueta', 'tipo_enlace'])
    expect(validarContenido('enlace', { ...vacio, tipo_enlace: 'boton', etiqueta: 'Ir', url: '/tramites' })).toEqual({})
    expect(validarContenido('enlace', { ...vacio, tipo_enlace: 'boton', etiqueta: 'Ir', pagina_destino_uuid: 'u1' })).toEqual({})
  })

  it('el acordeón exige al menos una pregunta con título y respuesta', () => {
    expect(validarContenido('acordeon', { titulo: '', permite_multiples_abiertos: true, items: [] })).toHaveProperty('items')
    const errores = validarContenido('acordeon', {
      titulo: '',
      permite_multiples_abiertos: true,
      items: [
        { titulo: '', contenido_html: '', abierto_por_defecto: false },
        { titulo: 'Ok', contenido_html: '<p>x</p>', abierto_por_defecto: false },
      ],
    })
    expect(Object.keys(errores).sort()).toEqual(['items.0.contenido_html', 'items.0.titulo'])
  })

  it('la lista exige un límite entre 1 y 50', () => {
    const base = { titulo: '', tipo_pagina: '', categoria_noticia: '', orden: 'titulo', pagina_ver_mas_uuid: '' }
    expect(validarContenido('lista', { ...base, limite: '0' })).toHaveProperty('limite')
    expect(validarContenido('lista', { ...base, limite: '51' })).toHaveProperty('limite')
    expect(validarContenido('lista', { ...base, limite: 'abc' })).toHaveProperty('limite')
    expect(validarContenido('lista', { ...base, limite: '10' })).toEqual({})
  })

  it('el separador no tiene nada que validar', () => {
    expect(validarContenido('separador', {})).toEqual({})
  })
})

describe('validarComunes (BL-5)', () => {
  it('acepta lo vacío y lo válido', () => {
    expect(validarComunes({ clase_css: '', ancla: '' })).toEqual({})
    expect(validarComunes({ clase_css: 'mb-4 destacado_1', ancla: 'seccion-1' })).toEqual({})
  })

  it.each([
    [{ clase_css: 'con ñ', ancla: '' }, 'clase_css'],
    [{ clase_css: '<script>', ancla: '' }, 'clase_css'],
    [{ clase_css: '', ancla: 'Con Mayusculas' }, 'ancla'],
    [{ clase_css: '', ancla: 'con espacio' }, 'ancla'],
    [{ clase_css: '', ancla: 'a'.repeat(81) }, 'ancla'],
  ])('rechaza %j', (comunes, campo) => {
    expect(validarComunes(comunes)).toHaveProperty(campo)
  })
})

describe('erroresDeBloque (BL-6)', () => {
  const error422 = (errors: Record<string, string[]>) => new AxiosError('x', '422', undefined, undefined, { status: 422, data: { message: 'Error de validación.', errors } } as AxiosResponse)

  it('quita el prefijo contenido. y conserva el resto', () => {
    expect(
      erroresDeBloque(
        error422({
          'contenido.mensaje': ['Obligatorio.'],
          'contenido.items.0.titulo': ['Falta.'],
          ancla: ['Inválida.'],
          region: ['No existe.'],
        }),
      ),
    ).toEqual({ mensaje: 'Obligatorio.', 'items.0.titulo': 'Falta.', ancla: 'Inválida.', region: 'No existe.' })
  })

  it('un error que no es de validación no da errores por campo', () => {
    expect(erroresDeBloque(new Error('red'))).toEqual({})
  })
})

describe('moverEnRegion (BL-7)', () => {
  const lista = ['a', 'b', 'c']

  it('sube y baja intercambiando con el vecino', () => {
    expect(moverEnRegion(lista, 'b', 'subir')).toEqual(['b', 'a', 'c'])
    expect(moverEnRegion(lista, 'b', 'bajar')).toEqual(['a', 'c', 'b'])
  })

  it('los extremos no se mueven hacia afuera', () => {
    expect(moverEnRegion(lista, 'a', 'subir')).toBeNull()
    expect(moverEnRegion(lista, 'c', 'bajar')).toBeNull()
  })

  it('un bloque que no está en la lista no se mueve, y la lista original no cambia', () => {
    expect(moverEnRegion(lista, 'z', 'subir')).toBeNull()
    expect(lista).toEqual(['a', 'b', 'c'])
  })
})

describe('agruparPorRegion (BL-8)', () => {
  it('agrupa en el orden de lectura y ordena cada región por su orden', () => {
    const grupos = agruparPorRegion([
      bloque({ uuid: 'p2', region: 'principal', orden: 2 }),
      bloque({ uuid: 's1', region: 'superior', orden: 1 }),
      bloque({ uuid: 'p1', region: 'principal', orden: 1 }),
    ])
    expect(grupos.map((g) => [g.region, g.bloques.map((b) => b.uuid)])).toEqual([
      ['superior', ['s1']],
      ['principal', ['p1', 'p2']],
    ])
  })

  it('una lista vacía no da grupos', () => {
    expect(agruparPorRegion([])).toEqual([])
  })
})

describe('resumenDeBloque (BL-9)', () => {
  it('resume cada tipo en una línea', () => {
    expect(resumenDeBloque(bloque({ tipo: 'texto_rico', contenido: { html: '<h2>Título</h2><p>Un <strong>texto</strong> largo</p>' } }))).toBe('Título Un texto largo')
    expect(resumenDeBloque(bloque({ tipo: 'aviso', contenido: { mensaje: 'Cierre por obras' } }))).toBe('Cierre por obras')
    expect(resumenDeBloque(bloque({ tipo: 'enlace', contenido: { etiqueta: 'Ir a trámites' } }))).toBe('Ir a trámites')
    expect(resumenDeBloque(bloque({ tipo: 'acordeon', contenido: { titulo: '', items: [{}, {}] } }))).toBe('2 preguntas')
    expect(resumenDeBloque(bloque({ tipo: 'acordeon', contenido: { titulo: 'Preguntas', items: [{}] } }))).toBe('Preguntas')
    expect(resumenDeBloque(bloque({ tipo: 'separador' }))).toBe('Línea separadora')
  })

  it('un texto largo se recorta y uno vacío lo dice', () => {
    expect(resumenDeBloque(bloque({ tipo: 'texto_rico', contenido: { html: `<p>${'a'.repeat(200)}</p>` } })).length).toBeLessThanOrEqual(81)
    expect(resumenDeBloque(bloque({ tipo: 'texto_rico', contenido: { html: '' } }))).toBe('Sin contenido')
  })

  it('un tipo que todavía no se edita se muestra por su nombre', () => {
    expect(resumenDeBloque(bloque({ tipo: 'formulario' }))).toBe('Formulario')
  })
})

describe('tipos con medios y documentos (F7.5c3)', () => {
  const comunes = { visible: true, clase_css: '', ancla: '' }

  it('cada tipo nace con su contenido inicial', () => {
    expect(contenidoInicial('imagen')).toEqual({ medio_uuid: '', es_decorativo: false, alt: '', pie: '', enlace_url: '' })
    expect(contenidoInicial('hero')).toEqual(contenidoInicial('imagen'))
    expect(contenidoInicial('galeria')).toMatchObject({ columnas: '3', items: [{ medio_uuid: '', alt: '', pie: '' }] })
    expect(contenidoInicial('video')).toMatchObject({ medio_uuid: '', url_externa: '', proveedor: '', tiene_subtitulos: false, autoplay: false, duracion_seg: '' })
    expect(contenidoInicial('documento')).toMatchObject({ documento_uuid: '', etiqueta: '', es_accesible: false })
  })

  it('la galería nueva no comparte la lista de imágenes con otra', () => {
    expect(contenidoInicial('galeria').items as unknown[]).not.toBe(contenidoInicial('galeria').items)
  })

  it('de la API al formulario sin nulos', () => {
    expect(contenidoDeFormulario('imagen', { medio_uuid: 'u1', alt: null, es_decorativo: true, pie: null, enlace_url: null, permite_control_reproduccion: false })).toEqual({
      medio_uuid: 'u1',
      es_decorativo: true,
      alt: '',
      pie: '',
      enlace_url: '',
    })
    expect(contenidoDeFormulario('galeria', { titulo: null, columnas: 4, items: [{ medio_uuid: 'u1', alt: 'A', pie: null }] })).toEqual({
      titulo: '',
      columnas: '4',
      items: [{ medio_uuid: 'u1', alt: 'A', pie: '' }],
    })
    expect(contenidoDeFormulario('video', { medio_uuid: null, url_externa: 'https://youtu.be/abc', proveedor: 'youtube', duracion_seg: 90, autoplay: true })).toMatchObject({
      medio_uuid: '',
      url_externa: 'https://youtu.be/abc',
      proveedor: 'youtube',
      duracion_seg: '90',
      autoplay: true,
    })
    expect(contenidoDeFormulario('documento', { documento_uuid: 'd1', etiqueta: 'Plan', formato: 'pdf', peso_bytes: 2048, es_accesible: true })).toEqual({
      documento_uuid: 'd1',
      etiqueta: 'Plan',
      formato: 'pdf',
      peso_bytes: '2048',
      es_accesible: true,
    })
  })

  it('el cuerpo de una imagen decorativa no envía alt y el de una con alt, sí', () => {
    const decorativa = cuerpoDeBloque('imagen', 'principal', { medio_uuid: 'u1', es_decorativo: true, alt: 'ignorado', pie: '', enlace_url: '' }, comunes, null)
    expect(decorativa.contenido).toEqual({ medio_uuid: 'u1', es_decorativo: true, alt: null, pie: null, enlace_url: null })
    const conAlt = cuerpoDeBloque('hero', 'hero', { medio_uuid: 'u1', es_decorativo: false, alt: ' Escudo ', pie: 'Pie', enlace_url: '/x' }, comunes, null)
    expect(conAlt.contenido).toEqual({ medio_uuid: 'u1', es_decorativo: false, alt: 'Escudo', pie: 'Pie', enlace_url: '/x' })
  })

  it('el cuerpo de la galería envía las columnas como número', () => {
    const cuerpo = cuerpoDeBloque('galeria', 'principal', { titulo: '', columnas: '4', items: [{ medio_uuid: 'u1', alt: ' A ', pie: '' }] }, comunes, null)
    expect(cuerpo.contenido).toEqual({ titulo: null, columnas: 4, items: [{ medio_uuid: 'u1', alt: 'A', pie: null }] })
  })

  it('el cuerpo del video envía null en lo vacío y números donde corresponde', () => {
    const cuerpo = cuerpoDeBloque(
      'video',
      'principal',
      {
        ...contenidoInicial('video'),
        url_externa: 'https://youtu.be/abc',
        proveedor: 'youtube',
        tiene_subtitulos: true,
        subtitulos_url: '/s.vtt',
        duracion_seg: '90',
      },
      comunes,
      null,
    )
    expect(cuerpo.contenido).toMatchObject({
      medio_uuid: null,
      url_externa: 'https://youtu.be/abc',
      proveedor: 'youtube',
      tiene_subtitulos: true,
      subtitulos_url: '/s.vtt',
      audiodescripcion_url: null,
      duracion_seg: 90,
    })
  })

  it('el cuerpo del documento envía el peso como número', () => {
    const cuerpo = cuerpoDeBloque('documento', 'principal', { documento_uuid: 'd1', etiqueta: ' Plan ', formato: 'pdf', peso_bytes: '2048', es_accesible: true }, comunes, null)
    expect(cuerpo.contenido).toEqual({ documento_uuid: 'd1', etiqueta: 'Plan', formato: 'pdf', peso_bytes: 2048, es_accesible: true })
  })

  it('la imagen exige el archivo y su descripción, salvo que sea decorativa', () => {
    expect(Object.keys(validarContenido('imagen', contenidoInicial('imagen'))).sort()).toEqual(['alt', 'medio_uuid'])
    expect(Object.keys(validarContenido('imagen', { ...contenidoInicial('imagen'), medio_uuid: 'u1', es_decorativo: true }))).toEqual([])
    expect(validarContenido('hero', { ...contenidoInicial('hero'), medio_uuid: 'u1', alt: 'Escudo' })).toEqual({})
  })

  it('la galería exige imágenes, cada una con su archivo y su descripción, y columnas entre 1 y 6', () => {
    expect(validarContenido('galeria', { titulo: '', columnas: '3', items: [] })).toHaveProperty('items')
    const errores = validarContenido('galeria', {
      titulo: '',
      columnas: '9',
      items: [
        { medio_uuid: '', alt: '', pie: '' },
        { medio_uuid: 'u2', alt: 'B', pie: '' },
      ],
    })
    expect(Object.keys(errores).sort()).toEqual(['columnas', 'items.0.alt', 'items.0.medio_uuid'])
  })

  it('el video exige un archivo o una dirección, y la dirección de lo que declara', () => {
    expect(validarContenido('video', contenidoInicial('video'))).toHaveProperty('origen')
    expect(validarContenido('video', { ...contenidoInicial('video'), medio_uuid: 'u1', guion_texto: 'Guion' })).toEqual({})
    expect(validarContenido('video', { ...contenidoInicial('video'), url_externa: 'no es una dirección', guion_texto: 'Guion' })).toHaveProperty('url_externa')
    expect(validarContenido('video', { ...contenidoInicial('video'), url_externa: 'https://youtu.be/abc', guion_texto: 'Guion' })).toEqual({})
    const sin = validarContenido('video', { ...contenidoInicial('video'), medio_uuid: 'u1', tiene_subtitulos: true, tiene_audiodescripcion: true, duracion_seg: '0' })
    expect(Object.keys(sin).sort()).toEqual(['audiodescripcion_url', 'duracion_seg', 'subtitulos_url'])
  })

  it('un video sin subtítulos ni guion se rechaza, igual que en el servidor; con cualquiera de los dos pasa', () => {
    const base = { ...contenidoInicial('video'), medio_uuid: 'u1' }
    expect(validarContenido('video', base)).toEqual({ guion_texto: MENSAJE_SIN_SUBTITULOS_NI_GUION })
    expect(validarContenido('video', { ...base, guion_texto: '   ' })).toEqual({ guion_texto: MENSAJE_SIN_SUBTITULOS_NI_GUION })
    expect(validarContenido('video', { ...base, guion_texto: 'Texto' })).toEqual({})
    expect(validarContenido('video', { ...base, tiene_subtitulos: true, subtitulos_url: 'https://x.org/a.vtt' })).toEqual({})
  })

  it('los avisos de un video dicen lo que falta para AA: transcripción con subtítulos y audiodescripción', () => {
    const completo = { tiene_subtitulos: true, guion_texto: 'Texto', tiene_audiodescripcion: true, lengua_senas_url: '' }
    expect(avisosDeVideo(completo)).toEqual([])
    expect(avisosDeVideo({ ...completo, guion_texto: ' ' })).toEqual([expect.stringContaining('Agregue también el guion')])
    expect(avisosDeVideo({ ...completo, tiene_audiodescripcion: false })).toEqual([expect.stringContaining('Sin audiodescripción')])
    expect(avisosDeVideo({ ...completo, tiene_subtitulos: false, guion_texto: 'Texto' })).toEqual([])
  })

  it('el video nunca envía autoplay verdadero', () => {
    const cuerpo = cuerpoDeBloque('video', 'principal', { ...contenidoInicial('video'), autoplay: true }, { visible: true, clase_css: '', ancla: '' }, null, true)
    expect(cuerpo.contenido).toMatchObject({ autoplay: false })
  })

  it('el documento exige elegirlo y su texto', () => {
    expect(Object.keys(validarContenido('documento', contenidoInicial('documento'))).sort()).toEqual(['documento_uuid', 'etiqueta'])
    expect(validarContenido('documento', { ...contenidoInicial('documento'), documento_uuid: 'd1', etiqueta: 'Plan' })).toEqual({})
  })

  it('resume cada tipo en una línea', () => {
    expect(resumenDeBloque(bloque({ tipo: 'imagen', contenido: { alt: 'Escudo de la ciudad' } }))).toBe('Escudo de la ciudad')
    expect(resumenDeBloque(bloque({ tipo: 'imagen', contenido: { es_decorativo: true } }))).toBe('Imagen decorativa')
    expect(resumenDeBloque(bloque({ tipo: 'hero', contenido: { alt: '' } }))).toBe('Portada sin texto alternativo')
    expect(resumenDeBloque(bloque({ tipo: 'galeria', contenido: { titulo: '', items: [{}, {}, {}] } }))).toBe('3 imágenes')
    expect(resumenDeBloque(bloque({ tipo: 'galeria', contenido: { titulo: 'Fotos', items: [{}] } }))).toBe('Fotos')
    expect(resumenDeBloque(bloque({ tipo: 'video', contenido: { url_externa: 'https://youtu.be/abc' } }))).toBe('https://youtu.be/abc')
    expect(resumenDeBloque(bloque({ tipo: 'video', contenido: { url_externa: null } }))).toBe('Video de la mediateca')
    expect(resumenDeBloque(bloque({ tipo: 'documento', contenido: { etiqueta: 'Plan de acción' } }))).toBe('Plan de acción')
  })
})

describe('datosDeDocumento', () => {
  it('toma el título, el formato de la extensión y el peso del archivo', () => {
    expect(datosDeDocumento({ titulo: 'Plan de acción', archivo: { nombre: 'Plan-2026.PDF', tamano_bytes: 2048 } })).toEqual({ etiqueta: 'Plan de acción', formato: 'pdf', peso_bytes: '2048' })
  })

  it('un documento sin archivo no tiene formato ni peso', () => {
    expect(datosDeDocumento({ titulo: 'Enlace externo', archivo: null })).toEqual({ etiqueta: 'Enlace externo', formato: '', peso_bytes: '' })
    expect(datosDeDocumento({ titulo: 'Sin extensión', archivo: { nombre: 'archivo', tamano_bytes: 5 } }).formato).toBe('')
  })
})

describe('esquemas de Zod de los bloques', () => {
  it('el esquema del bloque junta región, opciones comunes y contenido, con la ruta de cada error', () => {
    const resultado = esquemaDeBloque('galeria').safeParse({
      region: 'principal',
      comunes: { visible: true, clase_css: '', ancla: '' },
      contenido: { columnas: '3', items: [{ medio_uuid: '', alt: '', pie: '' }] },
    })
    expect(erroresDeEsquema(resultado)).toEqual({
      'contenido.items.0.medio_uuid': 'Elija la imagen.',
      'contenido.items.0.alt': 'Describa la imagen.',
    })
  })

  it('una región vacía y una clase CSS inválida se señalan en su campo', () => {
    const resultado = esquemaDeBloque('separador').safeParse({ region: '', comunes: { visible: true, clase_css: '<x>', ancla: 'Mal Ancla' }, contenido: {} })
    expect(Object.keys(erroresDeEsquema(resultado)).sort()).toEqual(['comunes.ancla', 'comunes.clase_css', 'region'])
  })

  it('de cada ruta gana el primer mensaje', () => {
    expect(
      erroresDeEsquema({
        success: false,
        error: {
          issues: [
            { message: 'uno', path: ['a', 0] },
            { message: 'dos', path: ['a', 0] },
          ],
        },
      }),
    ).toEqual({ 'a.0': 'uno' })
    expect(erroresDeEsquema({ success: true })).toEqual({})
  })

  it('agregar un bloque exige un tipo de la lista y una región conocida', () => {
    expect(esquemaDeNuevoBloque.safeParse({ tipo: 'aviso', region: 'lateral' }).success).toBe(true)
    expect(esquemaDeNuevoBloque.safeParse({ tipo: '', region: 'principal' }).success).toBe(false)
    expect(esquemaDeNuevoBloque.safeParse({ tipo: 'formulario', region: 'principal' }).success).toBe(false)
    expect(esquemaDeNuevoBloque.safeParse({ tipo: 'aviso', region: 'inventada' }).success).toBe(false)
  })

  it('mover una pregunta no se sale de los extremos y no modifica la lista', () => {
    const lista = ['a', 'b', 'c']
    expect(moverPregunta(lista, 1, -1)).toEqual(['b', 'a', 'c'])
    expect(moverPregunta(lista, 1, 1)).toEqual(['a', 'c', 'b'])
    expect(moverPregunta(lista, 0, -1)).toEqual(lista)
    expect(moverPregunta(lista, 2, 1)).toEqual(lista)
    expect(lista).toEqual(['a', 'b', 'c'])
  })
})
