<script setup lang="ts">
/**
 * El formulario de un bloque, para crearlo o editarlo, con el contenido propio de su tipo (F7.5c2).
 *
 * Cubre texto enriquecido, aviso, enlace, acordeón, lista y separador, y los tipos con medios o documentos (imagen,
 * portada, galería, video y documento, F7.5c3). Valida con las reglas del
 * servidor antes de enviar; los errores que devuelve el servidor llegan por `errores` y salen junto a su campo.
 */
import { computed, reactive, ref } from 'vue'
import type { CatalogosDeBloques, PaginaAdmin } from '@/api/cms'
import BaseButton from '@/components/base/BaseButton.vue'
import EditorTexto from '@/components/base/EditorTexto.vue'
import FormField from '@/components/base/FormField.vue'
import ContenidoDocumento from './contenido/ContenidoDocumento.vue'
import ContenidoGaleria from './contenido/ContenidoGaleria.vue'
import ContenidoImagen from './contenido/ContenidoImagen.vue'
import ContenidoVideo from './contenido/ContenidoVideo.vue'
import { etiquetaDeRegion, etiquetaDeTipoDeBloque } from '../pagina-editor-logica'
import {
  ORDENES_DE_LISTA,
  ORDEN_DE_REGIONES,
  type CamposComunes,
  type ContenidoDeDocumento,
  type ContenidoDeGaleria,
  type ContenidoDeImagen,
  type ContenidoDeVideo,
  type ContenidoDeFormulario,
  type ItemDeAcordeon,
  validarComunes,
  validarContenido,
} from './bloques-logica'

export interface ValoresDeBloque {
  region: string
  comunes: CamposComunes
  contenido: ContenidoDeFormulario
}

const props = defineProps<{
  tipo: string
  /** El sitio de la página, para elegir medios de su mediateca. */
  sitioUuid: string
  modo: 'crear' | 'editar'
  inicial: ValoresDeBloque
  catalogos: CatalogosDeBloques | null
  paginas: PaginaAdmin[]
  guardando: boolean
  /** Errores del servidor por campo, sin el prefijo `contenido.`. */
  errores: Record<string, string>
}>()
const emit = defineEmits<{ guardar: [valores: ValoresDeBloque]; cancelar: [] }>()

const region = ref(props.inicial.region)
const comunes = reactive<CamposComunes>({ ...props.inicial.comunes })
const erroresLocales = ref<Record<string, string>>({})

/** Los campos de texto del contenido; el acordeón guarda aparte sus preguntas y su opción de varias abiertas. */
const textos = reactive<Record<string, string>>(
  Object.fromEntries(Object.entries(props.inicial.contenido).filter((par): par is [string, string] => typeof par[1] === 'string')),
)
// Copia de las preguntas: editar el formulario no debe tocar lo que el padre aún conserva.
const items = ref<ItemDeAcordeon[]>(
  Array.isArray(props.inicial.contenido.items) ? (props.inicial.contenido.items as ItemDeAcordeon[]).map((item) => ({ ...item })) : [],
)
const variasAbiertas = ref(props.inicial.contenido.permite_multiples_abiertos !== false)

// Los tipos con medios guardan su contenido tipado; cada subformulario trabaja sobre su copia y avisa de los cambios.
const inicial = props.inicial.contenido
const imagen = ref(inicial as unknown as ContenidoDeImagen)
const galeria = ref(inicial as unknown as ContenidoDeGaleria)
const video = ref(inicial as unknown as ContenidoDeVideo)
const documento = ref(inicial as unknown as ContenidoDeDocumento)

const erroresVisibles = computed<Record<string, string>>(() => ({ ...props.errores, ...erroresLocales.value }))
const errorDe = (campo: string): string | undefined => erroresLocales.value[campo] ?? props.errores[campo]
const paginasElegibles = computed(() => props.paginas.map((pagina) => ({ uuid: pagina.uuid, nombre: pagina.version_actual?.titulo ?? pagina.clave })))
const titulo = computed(() => `${props.modo === 'crear' ? 'Nuevo bloque' : 'Editar bloque'}: ${etiquetaDeTipoDeBloque(props.tipo)}`)

/** El contenido completo tal como lo esperan la validación y el cuerpo de envío. */
function contenidoActual(): ContenidoDeFormulario {
  if (props.tipo === 'imagen' || props.tipo === 'hero') return { ...imagen.value }
  if (props.tipo === 'galeria') return { ...galeria.value, items: galeria.value.items.map((item) => ({ ...item })) }
  if (props.tipo === 'video') return { ...video.value }
  if (props.tipo === 'documento') return { ...documento.value }
  return props.tipo === 'acordeon'
    ? { ...textos, permite_multiples_abiertos: variasAbiertas.value, items: items.value.map((item) => ({ ...item })) }
    : { ...textos }
}

function enviar(): void {
  const contenido = contenidoActual()
  erroresLocales.value = { ...validarContenido(props.tipo, contenido), ...validarComunes(comunes) }
  if (Object.keys(erroresLocales.value).length > 0) return
  emit('guardar', { region: region.value, comunes: { ...comunes }, contenido })
}

function agregarPregunta(): void {
  items.value.push({ titulo: '', contenido_html: '', abierto_por_defecto: false })
}

function quitarPregunta(indice: number): void {
  items.value.splice(indice, 1)
}

function moverPregunta(indice: number, hacia: -1 | 1): void {
  const destino = indice + hacia
  if (destino < 0 || destino >= items.value.length) return
  const lista = items.value
  const movida = lista[indice] as ItemDeAcordeon
  lista[indice] = lista[destino] as ItemDeAcordeon
  lista[destino] = movida
}

const CLASE_CASILLA = 'h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue'
const CLASE_SELECT = 'mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue'
</script>

<template>
  <!-- `novalidate`: la validación es la de este formulario, con mensajes junto a cada campo; la del navegador bloquearía el envío antes -->
  <form class="space-y-4 rounded-xl border border-gov-blue/30 bg-slate-50 p-4" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h3 class="text-sm font-semibold text-slate-900">{{ titulo }}</h3>

    <div class="sm:w-64">
      <label for="bloque-region" class="text-sm font-medium text-slate-700">Región de la página</label>
      <select id="bloque-region" v-model="region" :class="CLASE_SELECT">
        <option v-for="codigo in ORDEN_DE_REGIONES" :key="codigo" :value="codigo">{{ etiquetaDeRegion(codigo) }}</option>
      </select>
      <p v-if="errorDe('region')" class="mt-1 text-sm text-red-700">{{ errorDe('region') }}</p>
    </div>

    <!-- Texto enriquecido -->
    <EditorTexto v-if="tipo === 'texto_rico'" v-model="textos.html" label="Texto" required :error="errorDe('html')" hint="Use los botones de arriba para dar formato: títulos, negrita, listas y enlaces." />

    <!-- Tipos con medios o documentos -->
    <ContenidoImagen v-else-if="tipo === 'imagen' || tipo === 'hero'" v-model="imagen" :sitio-uuid="sitioUuid" :errores="erroresVisibles" />
    <ContenidoGaleria v-else-if="tipo === 'galeria'" v-model="galeria" :sitio-uuid="sitioUuid" :errores="erroresVisibles" />
    <ContenidoVideo v-else-if="tipo === 'video'" v-model="video" :sitio-uuid="sitioUuid" :errores="erroresVisibles" />
    <ContenidoDocumento v-else-if="tipo === 'documento'" v-model="documento" :errores="erroresVisibles" />

    <!-- Aviso -->
    <template v-else-if="tipo === 'aviso'">
      <div class="sm:w-64">
        <label for="aviso-tipo" class="text-sm font-medium text-slate-700">Tipo de aviso</label>
        <select id="aviso-tipo" v-model="textos.tipo_aviso" :class="CLASE_SELECT" :aria-invalid="errorDe('tipo_aviso') ? 'true' : undefined">
          <option value="">Seleccione…</option>
          <option v-for="tipoAviso in catalogos?.tipos_aviso ?? []" :key="tipoAviso.codigo" :value="tipoAviso.codigo">{{ tipoAviso.nombre }}</option>
        </select>
        <p v-if="errorDe('tipo_aviso')" class="mt-1 text-sm text-red-700">{{ errorDe('tipo_aviso') }}</p>
      </div>
      <FormField v-model="textos.mensaje" type="textarea" :rows="3" label="Mensaje" required :error="errorDe('mensaje')" />
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="aviso-desde" class="text-sm font-medium text-slate-700">Vigente desde (opcional)</label>
          <input id="aviso-desde" v-model="textos.vigente_desde" type="datetime-local" :class="CLASE_SELECT">
          <p v-if="errorDe('vigente_desde')" class="mt-1 text-sm text-red-700">{{ errorDe('vigente_desde') }}</p>
        </div>
        <div>
          <label for="aviso-hasta" class="text-sm font-medium text-slate-700">Vigente hasta (opcional)</label>
          <input id="aviso-hasta" v-model="textos.vigente_hasta" type="datetime-local" :class="CLASE_SELECT" :aria-invalid="errorDe('vigente_hasta') ? 'true' : undefined">
          <p v-if="errorDe('vigente_hasta')" class="mt-1 text-sm text-red-700">{{ errorDe('vigente_hasta') }}</p>
        </div>
      </div>
      <FormField v-model="textos.url_destino" label="Dirección a la que lleva (opcional)" placeholder="/tramites" :error="errorDe('url_destino')" />
    </template>

    <!-- Enlace -->
    <template v-else-if="tipo === 'enlace'">
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="enlace-tipo" class="text-sm font-medium text-slate-700">Tipo de enlace</label>
          <select id="enlace-tipo" v-model="textos.tipo_enlace" :class="CLASE_SELECT" :aria-invalid="errorDe('tipo_enlace') ? 'true' : undefined">
            <option value="">Seleccione…</option>
            <option v-for="tipoEnlace in catalogos?.tipos_enlace ?? []" :key="tipoEnlace.codigo" :value="tipoEnlace.codigo">{{ tipoEnlace.nombre }}</option>
          </select>
          <p v-if="errorDe('tipo_enlace')" class="mt-1 text-sm text-red-700">{{ errorDe('tipo_enlace') }}</p>
        </div>
        <FormField v-model="textos.etiqueta" label="Texto del enlace" required :error="errorDe('etiqueta')" />
      </div>
      <FormField v-model="textos.url" label="Dirección (opcional si elige una página)" placeholder="https:// o /ruta" :error="errorDe('url')" />
      <div>
        <label for="enlace-pagina" class="text-sm font-medium text-slate-700">Página de destino (opcional si escribe una dirección)</label>
        <select id="enlace-pagina" v-model="textos.pagina_destino_uuid" :class="CLASE_SELECT">
          <option value="">Ninguna</option>
          <option v-for="pagina in paginasElegibles" :key="pagina.uuid" :value="pagina.uuid">{{ pagina.nombre }}</option>
        </select>
      </div>
      <p v-if="errorDe('destino')" class="text-sm text-red-700">{{ errorDe('destino') }}</p>
      <label class="flex items-center gap-2 text-sm text-slate-800">
        <input v-model="textos.target" type="checkbox" true-value="_blank" false-value="_self" :class="CLASE_CASILLA">
        Abrir en una pestaña nueva
      </label>
      <FormField v-model="textos.descripcion" label="Descripción (opcional)" :error="errorDe('descripcion')" />
    </template>

    <!-- Acordeón -->
    <template v-else-if="tipo === 'acordeon'">
      <FormField v-model="textos.titulo" label="Título del acordeón (opcional)" :error="errorDe('titulo')" />
      <label class="flex items-center gap-2 text-sm text-slate-800">
        <input v-model="variasAbiertas" type="checkbox" :class="CLASE_CASILLA">
        Permite tener varias preguntas abiertas a la vez
      </label>
      <p v-if="errorDe('items')" class="text-sm text-red-700" role="alert">{{ errorDe('items') }}</p>
      <fieldset v-for="(item, indice) in items" :key="indice" class="space-y-3 rounded-lg bg-white p-4 ring-1 ring-slate-200">
        <legend class="px-1 text-sm font-medium text-slate-800">Pregunta {{ indice + 1 }}</legend>
        <FormField v-model="item.titulo" label="Pregunta" required :error="errorDe(`items.${indice}.titulo`)" />
        <EditorTexto v-model="item.contenido_html" label="Respuesta" required :error="errorDe(`items.${indice}.contenido_html`)" />
        <label class="flex items-center gap-2 text-sm text-slate-800">
          <input v-model="item.abierto_por_defecto" type="checkbox" :class="CLASE_CASILLA">
          Aparece abierta al cargar la página
        </label>
        <div class="flex flex-wrap gap-2">
          <BaseButton variant="outline" size="sm" :disabled="indice === 0" :aria-label="`Subir la pregunta ${indice + 1}`" @click="moverPregunta(indice, -1)">Subir</BaseButton>
          <BaseButton variant="outline" size="sm" :disabled="indice === items.length - 1" :aria-label="`Bajar la pregunta ${indice + 1}`" @click="moverPregunta(indice, 1)">Bajar</BaseButton>
          <BaseButton variant="outline" size="sm" :aria-label="`Quitar la pregunta ${indice + 1}`" @click="quitarPregunta(indice)">Quitar</BaseButton>
        </div>
      </fieldset>
      <BaseButton variant="outline" size="sm" @click="agregarPregunta">Agregar una pregunta</BaseButton>
    </template>

    <!-- Lista de contenidos -->
    <template v-else-if="tipo === 'lista'">
      <FormField v-model="textos.titulo" label="Título de la lista (opcional)" :error="errorDe('titulo')" />
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="lista-categoria" class="text-sm font-medium text-slate-700">Categoría de noticias (opcional)</label>
          <select id="lista-categoria" v-model="textos.categoria_noticia" :class="CLASE_SELECT">
            <option value="">Todas</option>
            <option v-for="categoria in catalogos?.categorias_noticia ?? []" :key="categoria.codigo" :value="categoria.codigo">{{ categoria.nombre }}</option>
          </select>
        </div>
        <div>
          <label for="lista-tipo-pagina" class="text-sm font-medium text-slate-700">Tipo de página (opcional)</label>
          <select id="lista-tipo-pagina" v-model="textos.tipo_pagina" :class="CLASE_SELECT">
            <option value="">Todos</option>
            <option v-for="tipoPagina in catalogos?.tipos_pagina ?? []" :key="tipoPagina.codigo" :value="tipoPagina.codigo">{{ tipoPagina.nombre }}</option>
          </select>
        </div>
        <div>
          <label for="lista-orden" class="text-sm font-medium text-slate-700">Orden</label>
          <select id="lista-orden" v-model="textos.orden" :class="CLASE_SELECT">
            <option v-for="orden in ORDENES_DE_LISTA" :key="orden.valor" :value="orden.valor">{{ orden.etiqueta }}</option>
          </select>
        </div>
        <FormField v-model="textos.limite" type="number" label="Cuántos mostrar (1 a 50)" required :error="errorDe('limite')" />
      </div>
      <div>
        <label for="lista-ver-mas" class="text-sm font-medium text-slate-700">Página de «Ver más» (opcional)</label>
        <select id="lista-ver-mas" v-model="textos.pagina_ver_mas_uuid" :class="CLASE_SELECT">
          <option value="">Ninguna</option>
          <option v-for="pagina in paginasElegibles" :key="pagina.uuid" :value="pagina.uuid">{{ pagina.nombre }}</option>
        </select>
      </div>
    </template>

    <p v-else-if="tipo === 'separador'" class="text-sm text-slate-600">El separador es una línea que divide el contenido; no tiene nada más que configurar.</p>

    <details class="rounded-lg bg-white p-3 ring-1 ring-slate-200">
      <summary class="cursor-pointer text-sm font-medium text-slate-800">Opciones avanzadas del bloque</summary>
      <div class="mt-3 space-y-3">
        <label class="flex items-center gap-2 text-sm text-slate-800">
          <input v-model="comunes.visible" type="checkbox" :class="CLASE_CASILLA">
          Visible en la página
        </label>
        <FormField v-model="comunes.clase_css" label="Clase CSS (opcional)" hint="Letras, números, espacios, guiones y guiones bajos." :error="errorDe('clase_css')" />
        <FormField v-model="comunes.ancla" label="Ancla (opcional)" hint="Minúsculas, números y guiones. Permite enlazar a este bloque con #ancla." :error="errorDe('ancla')" />
      </div>
    </details>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ modo === 'crear' ? 'Agregar el bloque' : 'Guardar el bloque' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
