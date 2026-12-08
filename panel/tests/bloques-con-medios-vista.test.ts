/**
 * F7.5c3 · El formulario de los bloques con medios y documentos.
 *
 * Los selectores de medio y de documento se reemplazan por botones que «eligen» uno: lo que se prueba es el bloque, no
 * el diálogo (que tiene sus propias pruebas). Se comprueba la validación junto a cada campo, el cuerpo que se envía, el
 * texto alternativo que se copia al elegir y la lista de la galería.
 */
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { defineComponent, h } from 'vue'
import { violacionesDeAxe } from './ayudas/axe'
import BloqueFormulario from '../src/views/admin/contenido/pagina/BloqueFormulario.vue'
import { contenidoInicial } from '../src/views/admin/contenido/pagina/bloques-logica'

/** Un solo selector simulado para medios y documentos: al pulsarlo «elige» lo que correspondería según su etiqueta. */
const SelectorSimulado = defineComponent({
  props: { modelValue: { type: String, default: '' }, label: { type: String, default: '' }, error: { type: String, default: '' } },
  emits: ['update:modelValue', 'elegido'],
  setup(props, { emit }) {
    const esDocumento = props.label === 'Documento'
    const elegido = esDocumento ? { uuid: 'doc-1', titulo: 'Plan de acción', archivo: { nombre: 'plan.pdf', tamano_bytes: 2048 } } : { uuid: 'medio-1', alt_defecto: 'Fachada de la alcaldía' }
    return () =>
      h('div', { 'data-selector': props.label }, [
        h(
          'button',
          {
            type: 'button',
            onClick: () => {
              emit('update:modelValue', elegido.uuid)
              emit('elegido', elegido)
            },
          },
          `Elegir ${props.label}`,
        ),
        props.error ? h('p', props.error) : null,
      ])
  },
})

let vistaActual: ReturnType<typeof montar> | undefined
function montar(tipo: string, contenido: Record<string, unknown> = contenidoInicial(tipo)) {
  vistaActual = mount(BloqueFormulario, {
    attachTo: document.body,
    props: {
      tipo,
      sitioUuid: 'sitio-1',
      modo: 'crear',
      catalogos: null,
      paginas: [],
      guardando: false,
      errores: {},
      inicial: { region: 'principal', comunes: { visible: true, clase_css: '', ancla: '' }, contenido },
    },
    global: { stubs: { SelectorDeMedio: SelectorSimulado, SelectorDeDocumento: SelectorSimulado } },
  })
  return vistaActual
}

afterEach(() => {
  vistaActual?.unmount()
  vistaActual = undefined
})

const enviar = async (vista: ReturnType<typeof montar>) => {
  await vista.get('form').trigger('submit')
  await flushPromises()
}
const guardado = (vista: ReturnType<typeof montar>) => (vista.emitted('guardar')?.[0]?.[0] ?? null) as { contenido: Record<string, unknown> } | null

describe('imagen y portada', () => {
  it('sin imagen ni texto alternativo no se envía y señala cada campo', async () => {
    const vista = montar('imagen')
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('Elija la imagen')
  })

  it('al elegir la imagen copia el texto alternativo de la mediateca y lo envía', async () => {
    const vista = montar('hero')
    await vista.get('button[type="button"]').trigger('click')
    expect((vista.get('input[type="text"], input:not([type])') as unknown as { element: HTMLInputElement }).element.value).toBe('Fachada de la alcaldía')
    await enviar(vista)
    expect(guardado(vista)?.contenido).toMatchObject({ medio_uuid: 'medio-1', alt: 'Fachada de la alcaldía', es_decorativo: false })
  })

  it('tras un intento con errores, corregir y volver a enviar sí envía (el formulario no queda inválido)', async () => {
    const vista = montar('imagen')
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('Elija la imagen')

    await vista.get('button[type="button"]').trigger('click')
    await enviar(vista)
    expect(guardado(vista)?.contenido).toMatchObject({ medio_uuid: 'medio-1', alt: 'Fachada de la alcaldía' })
  })

  it('una imagen decorativa no pide texto alternativo', async () => {
    const vista = montar('imagen')
    await vista.get('button[type="button"]').trigger('click')
    await vista.get('input[type="checkbox"]').setValue(true)
    expect(vista.text()).not.toContain('Texto alternativo')
    await enviar(vista)
    expect(guardado(vista)).not.toBeNull()
  })
})

describe('galería', () => {
  it('agrega, ordena y quita imágenes, y exige medio y texto alternativo en cada una', async () => {
    const vista = montar('galeria')
    expect(vista.text()).toContain('Imagen 1')
    expect(vista.text()).not.toContain('Imagen 2')
    const agregar = () =>
      vista
        .findAll('button')
        .find((b) => b.text() === 'Agregar una imagen')!
        .trigger('click')
    await agregar()
    expect(vista.text()).toContain('Imagen 2')
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('Elija la imagen.')
    expect(vista.text()).toContain('Describa la imagen.')

    await vista.get('button[aria-label="Quitar la imagen 2"]').trigger('click')
    expect(vista.text()).not.toContain('Imagen 2')
    expect(vista.get('button[aria-label="Subir la imagen 1"]').attributes('disabled')).toBeDefined()
    expect(vista.get('button[aria-label="Bajar la imagen 1"]').attributes('disabled')).toBeDefined()
  })

  it('una galería completa envía sus imágenes con las columnas como número', async () => {
    const vista = montar('galeria')
    await vista.get('[data-selector="Imagen 1"] button').trigger('click')
    await enviar(vista)
    expect(guardado(vista)?.contenido.items).toEqual([{ medio_uuid: 'medio-1', alt: 'Fachada de la alcaldía', pie: '' }])
  })
})

describe('video', () => {
  it('sin archivo ni dirección externa no se envía', async () => {
    const vista = montar('video')
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('Elija un archivo de video de la mediateca o indique la dirección externa.')
  })

  it('los subtítulos exigen su dirección y una dirección externa válida envía el bloque', async () => {
    const vista = montar('video')
    await vista.get('input[placeholder^="https://www.youtube"]').setValue('https://www.youtube.com/embed/abc')
    await vista.findAll('input[type="checkbox"]')[0]!.setValue(true)
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('subtítulos')

    await vista.findAll('input[type="checkbox"]')[0]!.setValue(false)
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('El video lleva subtítulos o, al menos, un guion en texto.')

    await vista.get('textarea').setValue('Transcripción del video.')
    await enviar(vista)
    expect(guardado(vista)?.contenido).toMatchObject({ url_externa: 'https://www.youtube.com/embed/abc', tiene_subtitulos: false, guion_texto: 'Transcripción del video.' })
  })

  it('avisa lo que falta para AA sin impedir guardar, y no ofrece reproducir solo', async () => {
    const vista = montar('video')
    await vista.get('input[placeholder^="https://www.youtube"]').setValue('https://www.youtube.com/embed/abc')
    await vista.get('textarea').setValue('Transcripción.')
    const avisos = vista.get('ul[aria-label="Avisos de accesibilidad del video"]').text()
    expect(await violacionesDeAxe(document.body)).toEqual([])
    expect(avisos).toContain('Sin audiodescripción')
    expect(avisos).not.toContain('guion o transcripción')
    expect(vista.text()).not.toContain('Se reproduce solo al cargar')
    expect(vista.text()).toContain('El video nunca se reproduce solo')

    await vista.findAll('input[type="checkbox"]')[0]!.setValue(true)
    expect(vista.get('ul[aria-label="Avisos de accesibilidad del video"]').text()).not.toContain('Agregue también el guion')
    await vista.findAll('input[type="checkbox"]')[0]!.setValue(false)
    await enviar(vista)
    expect(guardado(vista)?.contenido).toMatchObject({ autoplay: false })
  })
})

describe('documento', () => {
  it('sin documento no se envía', async () => {
    const vista = montar('documento')
    await enviar(vista)
    expect(vista.emitted('guardar')).toBeUndefined()
    expect(vista.text()).toContain('Elija el documento.')
  })

  it('al elegir un documento toma su título, formato y peso', async () => {
    const vista = montar('documento')
    await vista.get('button[type="button"]').trigger('click')
    await enviar(vista)
    expect(guardado(vista)?.contenido).toMatchObject({ documento_uuid: 'doc-1', etiqueta: 'Plan de acción', formato: 'pdf', peso_bytes: '2048' })
  })

  it('al elegir un documento respeta lo que la persona ya escribió a mano', async () => {
    const vista = montar('documento', { ...contenidoInicial('documento'), etiqueta: 'Mi texto', formato: 'pdf', peso_bytes: '10' })
    await vista.get('button[type="button"]').trigger('click')
    await enviar(vista)
    expect(guardado(vista)?.contenido).toMatchObject({ etiqueta: 'Mi texto', formato: 'pdf', peso_bytes: '10' })
  })
})
