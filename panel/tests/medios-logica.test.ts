/**
 * F7.5d · Lógica pura de la mediateca del panel.
 *
 * El servidor decide qué archivos acepta y es quien valida; aquí se evita el viaje con lo que se puede comprobar antes
 * (tipo y tamaño del archivo), se pasa entre la ficha de la API y el formulario y se arma lo que se envía.
 *
 *  - MD-1  El archivo se comprueba antes de subir: nombre, tamaño y extensión permitida.
 *  - MD-2  Los tamaños se muestran en unidades legibles.
 *  - MD-3  La ficha pasa al formulario sin nulos y de vuelta sin vacíos.
 *  - MD-4  La subida arma un `FormData` solo con lo que se llenó.
 *  - MD-5  Una imagen sin texto alternativo recibe una advertencia; no se bloquea.
 *  - MD-6  Solo una imagen pública tiene vista previa en el panel.
 *  - MD-7  Los usos de un medio se dicen en palabras.
 *  - MD-8  Los tipos de medio se nombran en español.
 */
import { describe, expect, it } from 'vitest'

import {
  MAXIMO_BYTES,
  errorPorAlt,
  resumenDeVariantes,
  sinTextoAlternativo,
  bytesLegibles,
  cuerpoDeFicha,
  datosDeSubida,
  etiquetaDeTipoDeMedio,
  formularioDeFicha,
  mensajeDeArchivo,
  resumenDeUsos,
  urlDeVistaPrevia,
  type MedioAdmin,
} from '../src/views/admin/contenido/medios-logica'

const medio = (extra: Partial<MedioAdmin> = {}): MedioAdmin => ({
  uuid: 'm1',
  type: 'medio',
  nombre: 'Escudo',
  tipo: { codigo: 'imagen', nombre: 'Imagen' },
  alt_defecto: null,
  es_decorativo: false,
  credito: null,
  licencia: null,
  ancho_px: 100,
  alto_px: 100,
  idioma: null,
  es_publico: true,
  retirado_en: null,
  motivo_retiro: null,
  archivo: { uuid: 'a1', nombre_original: 'escudo.png', mime: 'image/png', bytes: 2048, hash_sha256: 'x' },
  created_at: null,
  updated_at: null,
  ...extra,
})

describe('mensajeDeArchivo (MD-1)', () => {
  it.each(['informe.pdf', 'foto.PNG', 'foto.jpg', 'foto.jpeg', 'foto.webp', 'datos.csv', 'plan.docx', 'paquete.zip'])('%s es válido', (nombre) => {
    expect(mensajeDeArchivo({ name: nombre, size: 1000 })).toBe('')
  })

  it.each([['programa.exe'], ['script.php'], ['sin-extension'], ['doble.pdf.exe'], ['.pdf']])('%s no es válido', (nombre) => {
    expect(mensajeDeArchivo({ name: nombre, size: 1000 })).not.toBe('')
  })

  it('un archivo vacío o más grande que el máximo no se sube', () => {
    expect(mensajeDeArchivo({ name: 'a.pdf', size: 0 })).toContain('vacío')
    expect(mensajeDeArchivo({ name: 'a.pdf', size: MAXIMO_BYTES + 1 })).toContain('20 MB')
    expect(mensajeDeArchivo({ name: 'a.pdf', size: MAXIMO_BYTES })).toBe('')
  })
})

describe('bytesLegibles (MD-2)', () => {
  it.each([
    [0, '0 B'],
    [512, '512 B'],
    [2048, '2 KB'],
    [1536, '1,5 KB'],
    [5 * 1024 * 1024, '5 MB'],
    [20 * 1024 * 1024, '20 MB'],
  ])('%i bytes son «%s»', (bytes, esperado) => {
    expect(bytesLegibles(bytes)).toBe(esperado)
  })
})

describe('ficha (MD-3)', () => {
  it('pasa al formulario sin nulos', () => {
    expect(formularioDeFicha(medio({ alt_defecto: null, credito: 'Prensa', licencia: null }))).toEqual({
      nombre: 'Escudo',
      alt_defecto: '',
      es_decorativo: false,
      credito: 'Prensa',
      licencia: '',
      es_publico: true,
    })
  })

  it('el cuerpo envía null en lo vacío y recorta espacios', () => {
    expect(cuerpoDeFicha({ nombre: '  Escudo  ', alt_defecto: '  ', es_decorativo: false, credito: '', licencia: 'CC BY', es_publico: false })).toEqual({
      nombre: 'Escudo',
      alt_defecto: null,
      es_decorativo: false,
      credito: null,
      licencia: 'CC BY',
      es_publico: false,
    })
  })
})

describe('datosDeSubida (MD-4)', () => {
  it('lleva el archivo y solo los campos llenos', () => {
    const archivo = new File(['x'], 'escudo.png', { type: 'image/png' })
    const datos = datosDeSubida(archivo, { nombre: 'Escudo', alt_defecto: 'Escudo de la ciudad', es_decorativo: false, credito: '', licencia: '', es_publico: true })
    expect(datos.get('archivo')).toBeInstanceOf(File)
    expect(datos.get('nombre')).toBe('Escudo')
    expect(datos.get('alt_defecto')).toBe('Escudo de la ciudad')
    expect(datos.has('credito')).toBe(false)
    expect(datos.has('licencia')).toBe(false)
    expect(datos.get('es_publico')).toBe('1')
  })

  it('un medio no público viaja con es_publico en 0', () => {
    const datos = datosDeSubida(new File(['x'], 'a.pdf'), { nombre: '', alt_defecto: '', es_decorativo: false, credito: '', licencia: '', es_publico: false })
    expect(datos.get('es_publico')).toBe('0')
    expect(datos.has('nombre')).toBe(false)
  })
})

describe('variantes responsivas (A-3)', () => {
  it('se resumen por su ancho; sin variantes explica por qué', () => {
    expect(resumenDeVariantes([{ sufijo: '320w' }, { sufijo: '768w' }, { sufijo: '1280w' }])).toBe('320 px, 768 px, 1280 px')
    expect(resumenDeVariantes([])).toContain('ninguna')
  })
})

describe('texto alternativo obligatorio (A-1)', () => {
  it('una imagen sin texto y sin marcar como decorativa da el error; con texto, decorativa u otro tipo, no', () => {
    expect(errorPorAlt('imagen', '', false)).toBe('Describa la imagen o márquela como decorativa.')
    expect(errorPorAlt('imagen', '   ', false)).toBe('Describa la imagen o márquela como decorativa.')
    expect(errorPorAlt('imagen', 'Escudo', false)).toBe('')
    expect(errorPorAlt('imagen', '', true)).toBe('')
    expect(errorPorAlt('documento', '', false)).toBe('')
    expect(errorPorAlt('video', '', false)).toBe('')
  })

  it('una imagen anterior a la regla (sin texto y sin decorativa) se marca; las demás no', () => {
    const imagen = { tipo: { codigo: 'imagen', nombre: 'Imagen' } }
    expect(sinTextoAlternativo({ ...imagen, alt_defecto: null, es_decorativo: false })).toBe(true)
    expect(sinTextoAlternativo({ ...imagen, alt_defecto: '  ', es_decorativo: false })).toBe(true)
    expect(sinTextoAlternativo({ ...imagen, alt_defecto: 'Escudo', es_decorativo: false })).toBe(false)
    expect(sinTextoAlternativo({ ...imagen, alt_defecto: null, es_decorativo: true })).toBe(false)
    expect(sinTextoAlternativo({ tipo: { codigo: 'documento', nombre: 'Documento' }, alt_defecto: null, es_decorativo: false })).toBe(false)
  })

  it('decorativa viaja sin texto alternativo, aunque haya algo escrito, y se envía la marca', () => {
    expect(cuerpoDeFicha({ nombre: 'a', alt_defecto: 'Adorno', es_decorativo: true, credito: '', licencia: '', es_publico: true })).toMatchObject({ alt_defecto: null, es_decorativo: true })
    const datos = datosDeSubida(new File(['x'], 'a.png'), { nombre: '', alt_defecto: 'Adorno', es_decorativo: true, credito: '', licencia: '', es_publico: true })
    expect(datos.has('alt_defecto')).toBe(false)
    expect(datos.get('es_decorativo')).toBe('1')
  })
})

describe('urlDeVistaPrevia (MD-6)', () => {
  it('una imagen pública se previsualiza desde la dirección pública', () => {
    expect(urlDeVistaPrevia(medio())).toBe('/api/v1/cms/medios/m1/archivo')
  })

  it.each([[{ es_publico: false }], [{ tipo: { codigo: 'documento', nombre: 'Documento' } }], [{ tipo: { codigo: 'video', nombre: 'Video' } }]])('%j no tiene vista previa', (extra) => {
    expect(urlDeVistaPrevia(medio(extra))).toBeNull()
  })

  it('un svg público sí', () => {
    expect(urlDeVistaPrevia(medio({ tipo: { codigo: 'svg', nombre: 'Gráfico vectorial' } }))).not.toBeNull()
  })
})

describe('resumenDeUsos (MD-7)', () => {
  it('sin usos lo dice; con usos suma los lugares', () => {
    expect(resumenDeUsos([])).toBe('No se usa en ningún lugar.')
    expect(
      resumenDeUsos([
        { tabla: 'bloque_medio', columna: 'medio_id', cantidad: 2 },
        { tabla: 'noticia', columna: 'imagen_medio_id', cantidad: 1 },
      ]),
    ).toBe('Se usa en 3 lugares.')
    expect(resumenDeUsos([{ tabla: 'bloque_medio', columna: 'medio_id', cantidad: 1 }])).toBe('Se usa en 1 lugar.')
  })
})

describe('etiquetaDeTipoDeMedio (MD-8)', () => {
  it.each([
    ['imagen', 'Imagen'],
    ['video', 'Video'],
    ['audio', 'Audio'],
    ['documento', 'Documento'],
    ['icono', 'Icono'],
    ['svg', 'Gráfico vectorial'],
  ])('%s es «%s»', (codigo, nombre) => {
    expect(etiquetaDeTipoDeMedio(codigo)).toBe(nombre)
  })

  it('un código desconocido se muestra tal cual', () => {
    expect(etiquetaDeTipoDeMedio('inventado')).toBe('inventado')
  })
})
