<script setup lang="ts">
/**
 * El formulario de un bloque, para crearlo o editarlo, con el contenido propio de su tipo (F7.5c2).
 *
 * Cubre texto enriquecido, aviso, enlace, acordeón, lista y separador, y los tipos con medios o documentos (imagen,
 * portada, galería, video y documento, F7.5c3) y la tabla (F7.8). Se construye con TanStack Form: un solo formulario con la región, las
 * opciones comunes y el contenido, validado por el esquema de Zod del tipo (`esquemaDeBloque`). Los errores que devuelve
 * el servidor llegan por `errores` y salen junto a su campo.
 */
import { computed, ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import type { CatalogosDeBloques, PaginaAdmin } from '@/api/cms'
import BaseButton from '@/components/base/BaseButton.vue'
import EditorTexto from '@/components/base/EditorTexto.vue'
import FormField from '@/components/base/FormField.vue'
import ContenidoDocumento from './contenido/ContenidoDocumento.vue'
import ContenidoGaleria from './contenido/ContenidoGaleria.vue'
import ContenidoImagen from './contenido/ContenidoImagen.vue'
import ContenidoTabla from './contenido/ContenidoTabla.vue'
import ContenidoVideo from './contenido/ContenidoVideo.vue'
import { etiquetaDeRegion, etiquetaDeTipoDeBloque } from '../pagina-editor-logica'
import {
  TIPOS_CON_VARIABLES,
  ORDENES_DE_LISTA,
  ORDEN_DE_REGIONES,
  type CamposComunes,
  type ContenidoDeDocumento,
  type ContenidoDeFormulario,
  type ContenidoDeGaleria,
  type ContenidoDeImagen,
  type ContenidoDeTabla,
  type ContenidoDeVideo,
  type ItemDeAcordeon,
  erroresDeEsquema,
  esquemaDeBloque,
  moverPregunta,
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

const intentado = ref(false)

const esquema = esquemaDeBloque(props.tipo)

/**
 * Valida con el esquema de Zod del tipo y devuelve los mensajes por ruta de campo (`contenido.items.0.alt`), o nada si todo
 * está bien. Se devuelve el mapa completo en vez de dejar que TanStack Form reparta los problemas por campo: el contenido
 * se arma con subformularios y listas cuyos campos no se registran uno a uno, y un error de un campo que no existe en la
 * pantalla dejaría el formulario inválido para siempre.
 */
function validar({ value }: { value: ValoresDeBloque }): Record<string, string> | undefined {
  const errores = erroresDeEsquema(esquema.safeParse(value))
  return Object.keys(errores).length > 0 ? errores : undefined
}

const formulario = useForm({
  // Copia profunda (los valores son JSON): editar el formulario no debe tocar lo que el padre aún conserva.
  defaultValues: JSON.parse(JSON.stringify(props.inicial)) as ValoresDeBloque,
  validators: { onChange: validar, onSubmit: validar },
  onSubmit: ({ value }) => emit('guardar', value),
})

const mapaDeErrores = formulario.useSelector((estado) => estado.errorMap)

/** Los errores del esquema por ruta de campo (`items.0.alt`), sin el prefijo `contenido.`, para los subformularios. */
const erroresDelEsquema = computed<Record<string, string>>(() => {
  const resultado: Record<string, string> = {}
  const mapa = { ...mapaDeErrores.value.onChange, ...mapaDeErrores.value.onSubmit } as Record<string, unknown>
  for (const [ruta, mensaje] of Object.entries(mapa)) {
    const clave = ruta.replace(/^contenido\./, '').replace(/^comunes\./, '')
    if (typeof mensaje === 'string' && resultado[clave] === undefined) resultado[clave] = mensaje
  }
  return resultado
})

/** Los errores que se muestran: los del servidor siempre y los del esquema solo tras intentar guardar. */
const erroresVisibles = computed<Record<string, string>>(() => ({ ...(intentado.value ? erroresDelEsquema.value : {}), ...props.errores }))
const errorDe = (campo: string): string | undefined => erroresVisibles.value[campo]

const paginasElegibles = computed(() => props.paginas.map((pagina) => ({ uuid: pagina.uuid, nombre: pagina.version_actual?.titulo ?? pagina.clave })))
const AYUDA_DE_VARIABLES = 'Puede escribir {entidad.nombre}, {entidad.nit}, {entidad.sede}, {entidad.direccion}, {entidad.codigo_postal} o {entidad.horario}: el sitio los reemplaza por los datos de la entidad.'

const titulo = computed(() => `${props.modo === 'crear' ? 'Nuevo bloque' : 'Editar bloque'}: ${etiquetaDeTipoDeBloque(props.tipo)}`)

function enviar(): void {
  intentado.value = true
  void formulario.handleSubmit()
}

const PREGUNTA_NUEVA: ItemDeAcordeon = { titulo: '', contenido_html: '', abierto_por_defecto: false }

const CLASE_CASILLA = 'h-4 w-4 rounded border-slate-300 text-gov-blue focus:ring-gov-blue'
const CLASE_SELECT = 'mt-1.5 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue'
</script>

<template>
  <!-- `novalidate`: la validación es la del esquema, con mensajes junto a cada campo; la del navegador bloquearía el envío antes -->
  <form class="space-y-4 rounded-xl border border-gov-blue/30 bg-slate-50 p-4" novalidate :aria-label="titulo" @submit.prevent="enviar">
    <h3 class="text-sm font-semibold text-slate-900">{{ titulo }}</h3>

    <formulario.Field name="region">
      <template #default="{ field }">
        <div class="sm:w-64">
          <label for="bloque-region" class="text-sm font-medium text-slate-700">Región de la página</label>
          <select id="bloque-region" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
            <option v-for="codigo in ORDEN_DE_REGIONES" :key="codigo" :value="codigo">{{ etiquetaDeRegion(codigo) }}</option>
          </select>
          <p v-if="errorDe('region')" class="mt-1 text-sm text-red-700">{{ errorDe('region') }}</p>
        </div>
      </template>
    </formulario.Field>

    <!-- Texto enriquecido -->
    <formulario.Field v-if="tipo === 'texto_rico'" name="contenido.html">
      <template #default="{ field }">
        <EditorTexto
          :model-value="String(field.state.value ?? '')"
          label="Texto"
          required
          :error="errorDe('html')"
          hint="Use los botones de arriba para dar formato: títulos, negrita, listas y enlaces."
          @update:model-value="(valor) => field.handleChange(valor)"
        />
      </template>
    </formulario.Field>

    <!-- Tipos con medios o documentos: cada subformulario trabaja sobre su copia y avisa de los cambios -->
    <formulario.Field v-else-if="tipo === 'imagen' || tipo === 'hero'" name="contenido">
      <template #default="{ field }">
        <ContenidoImagen
          :model-value="field.state.value as unknown as ContenidoDeImagen"
          :sitio-uuid="sitioUuid"
          :errores="erroresVisibles"
          @update:model-value="(valor) => field.handleChange(valor as unknown as ContenidoDeFormulario)"
        />
      </template>
    </formulario.Field>
    <formulario.Field v-else-if="tipo === 'galeria'" name="contenido">
      <template #default="{ field }">
        <ContenidoGaleria
          :model-value="field.state.value as unknown as ContenidoDeGaleria"
          :sitio-uuid="sitioUuid"
          :errores="erroresVisibles"
          @update:model-value="(valor) => field.handleChange(valor as unknown as ContenidoDeFormulario)"
        />
      </template>
    </formulario.Field>
    <formulario.Field v-else-if="tipo === 'video'" name="contenido">
      <template #default="{ field }">
        <ContenidoVideo
          :model-value="field.state.value as unknown as ContenidoDeVideo"
          :sitio-uuid="sitioUuid"
          :errores="erroresVisibles"
          @update:model-value="(valor) => field.handleChange(valor as unknown as ContenidoDeFormulario)"
        />
      </template>
    </formulario.Field>
    <formulario.Field v-else-if="tipo === 'documento'" name="contenido">
      <template #default="{ field }">
        <ContenidoDocumento
          :model-value="field.state.value as unknown as ContenidoDeDocumento"
          :errores="erroresVisibles"
          @update:model-value="(valor) => field.handleChange(valor as unknown as ContenidoDeFormulario)"
        />
      </template>
    </formulario.Field>

    <!-- Aviso -->
    <template v-else-if="tipo === 'aviso'">
      <formulario.Field name="contenido.tipo_aviso">
        <template #default="{ field }">
          <div class="sm:w-64">
            <label for="aviso-tipo" class="text-sm font-medium text-slate-700">Tipo de aviso</label>
            <select
              id="aviso-tipo"
              :value="field.state.value"
              :class="CLASE_SELECT"
              :aria-invalid="errorDe('tipo_aviso') ? 'true' : undefined"
              @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
            >
              <option value="">Seleccione…</option>
              <option v-for="tipoAviso in catalogos?.tipos_aviso ?? []" :key="tipoAviso.codigo" :value="tipoAviso.codigo">{{ tipoAviso.nombre }}</option>
            </select>
            <p v-if="errorDe('tipo_aviso')" class="mt-1 text-sm text-red-700">{{ errorDe('tipo_aviso') }}</p>
          </div>
        </template>
      </formulario.Field>
      <formulario.Field name="contenido.mensaje">
        <template #default="{ field }">
          <FormField
            :model-value="String(field.state.value ?? '')"
            type="textarea"
            :rows="3"
            label="Mensaje"
            required
            :error="errorDe('mensaje')"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          />
        </template>
      </formulario.Field>
      <div class="grid gap-4 sm:grid-cols-2">
        <formulario.Field name="contenido.vigente_desde">
          <template #default="{ field }">
            <div>
              <label for="aviso-desde" class="text-sm font-medium text-slate-700">Vigente desde (opcional)</label>
              <input id="aviso-desde" :value="field.state.value" type="datetime-local" :class="CLASE_SELECT" @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)" />
              <p v-if="errorDe('vigente_desde')" class="mt-1 text-sm text-red-700">{{ errorDe('vigente_desde') }}</p>
            </div>
          </template>
        </formulario.Field>
        <formulario.Field name="contenido.vigente_hasta">
          <template #default="{ field }">
            <div>
              <label for="aviso-hasta" class="text-sm font-medium text-slate-700">Vigente hasta (opcional)</label>
              <input
                id="aviso-hasta"
                :value="field.state.value"
                type="datetime-local"
                :class="CLASE_SELECT"
                :aria-invalid="errorDe('vigente_hasta') ? 'true' : undefined"
                @input="(evento) => field.handleChange((evento.target as HTMLInputElement).value)"
              />
              <p v-if="errorDe('vigente_hasta')" class="mt-1 text-sm text-red-700">{{ errorDe('vigente_hasta') }}</p>
            </div>
          </template>
        </formulario.Field>
      </div>
      <formulario.Field name="contenido.url_destino">
        <template #default="{ field }">
          <FormField
            :model-value="String(field.state.value ?? '')"
            label="Dirección a la que lleva (opcional)"
            placeholder="/tramites"
            :error="errorDe('url_destino')"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          />
        </template>
      </formulario.Field>
    </template>

    <!-- Enlace -->
    <template v-else-if="tipo === 'enlace'">
      <div class="grid gap-4 sm:grid-cols-2">
        <formulario.Field name="contenido.tipo_enlace">
          <template #default="{ field }">
            <div>
              <label for="enlace-tipo" class="text-sm font-medium text-slate-700">Tipo de enlace</label>
              <select
                id="enlace-tipo"
                :value="field.state.value"
                :class="CLASE_SELECT"
                :aria-invalid="errorDe('tipo_enlace') ? 'true' : undefined"
                @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
              >
                <option value="">Seleccione…</option>
                <option v-for="tipoEnlace in catalogos?.tipos_enlace ?? []" :key="tipoEnlace.codigo" :value="tipoEnlace.codigo">{{ tipoEnlace.nombre }}</option>
              </select>
              <p v-if="errorDe('tipo_enlace')" class="mt-1 text-sm text-red-700">{{ errorDe('tipo_enlace') }}</p>
            </div>
          </template>
        </formulario.Field>
        <formulario.Field name="contenido.etiqueta">
          <template #default="{ field }">
            <FormField
              :model-value="String(field.state.value ?? '')"
              label="Texto del enlace"
              required
              :error="errorDe('etiqueta')"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            />
          </template>
        </formulario.Field>
      </div>
      <formulario.Field name="contenido.url">
        <template #default="{ field }">
          <FormField
            :model-value="String(field.state.value ?? '')"
            label="Dirección (opcional si elige una página)"
            placeholder="https:// o /ruta"
            :error="errorDe('url')"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          />
        </template>
      </formulario.Field>
      <formulario.Field name="contenido.pagina_destino_uuid">
        <template #default="{ field }">
          <div>
            <label for="enlace-pagina" class="text-sm font-medium text-slate-700">Página de destino (opcional si escribe una dirección)</label>
            <select id="enlace-pagina" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
              <option value="">Ninguna</option>
              <option v-for="pagina in paginasElegibles" :key="pagina.uuid" :value="pagina.uuid">{{ pagina.nombre }}</option>
            </select>
          </div>
        </template>
      </formulario.Field>
      <p v-if="errorDe('destino')" class="text-sm text-red-700">{{ errorDe('destino') }}</p>
      <formulario.Field name="contenido.target">
        <template #default="{ field }">
          <label class="flex items-center gap-2 text-sm text-slate-800">
            <input
              :checked="field.state.value === '_blank'"
              type="checkbox"
              :class="CLASE_CASILLA"
              @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked ? '_blank' : '_self')"
            />
            Abrir en una pestaña nueva
          </label>
        </template>
      </formulario.Field>
      <formulario.Field name="contenido.descripcion">
        <template #default="{ field }">
          <FormField
            :model-value="String(field.state.value ?? '')"
            label="Descripción (opcional)"
            :error="errorDe('descripcion')"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          />
        </template>
      </formulario.Field>
    </template>

    <!-- Tabla -->
    <formulario.Field v-else-if="tipo === 'tabla'" name="contenido">
      <template #default="{ field }">
        <ContenidoTabla :model-value="field.state.value as unknown as ContenidoDeTabla" :errores="erroresVisibles" @update:model-value="(valor) => field.handleChange({ ...valor })" />
      </template>
    </formulario.Field>

    <!-- Acordeón -->
    <template v-else-if="tipo === 'acordeon'">
      <formulario.Field name="contenido.titulo">
        <template #default="{ field }">
          <FormField
            :model-value="String(field.state.value ?? '')"
            label="Título del acordeón (opcional)"
            :error="errorDe('titulo')"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          />
        </template>
      </formulario.Field>
      <formulario.Field name="contenido.permite_multiples_abiertos">
        <template #default="{ field }">
          <label class="flex items-center gap-2 text-sm text-slate-800">
            <input :checked="field.state.value === true" type="checkbox" :class="CLASE_CASILLA" @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)" />
            Permite tener varias preguntas abiertas a la vez
          </label>
        </template>
      </formulario.Field>
      <formulario.Field name="contenido.items">
        <template #default="{ field }">
          <div class="space-y-3">
            <p v-if="errorDe('items')" class="text-sm text-red-700" role="alert">{{ errorDe('items') }}</p>
            <fieldset v-for="(item, indice) in field.state.value as ItemDeAcordeon[]" :key="indice" class="space-y-3 rounded-lg bg-white p-4 ring-1 ring-slate-200">
              <legend class="px-1 text-sm font-medium text-slate-800">Pregunta {{ indice + 1 }}</legend>
              <FormField
                :model-value="item.titulo"
                label="Pregunta"
                required
                :error="errorDe(`items.${indice}.titulo`)"
                @update:model-value="(valor) => field.handleChange((field.state.value as ItemDeAcordeon[]).map((p, i) => (i === indice ? { ...p, titulo: String(valor ?? '') } : p)))"
              />
              <EditorTexto
                :model-value="item.contenido_html"
                label="Respuesta"
                required
                :error="errorDe(`items.${indice}.contenido_html`)"
                @update:model-value="(valor) => field.handleChange((field.state.value as ItemDeAcordeon[]).map((p, i) => (i === indice ? { ...p, contenido_html: valor } : p)))"
              />
              <label class="flex items-center gap-2 text-sm text-slate-800">
                <input
                  :checked="item.abierto_por_defecto"
                  type="checkbox"
                  :class="CLASE_CASILLA"
                  @change="
                    (evento) =>
                      field.handleChange((field.state.value as ItemDeAcordeon[]).map((p, i) => (i === indice ? { ...p, abierto_por_defecto: (evento.target as HTMLInputElement).checked } : p)))
                  "
                />
                Aparece abierta al cargar la página
              </label>
              <div class="flex flex-wrap gap-2">
                <BaseButton
                  variant="outline"
                  size="sm"
                  :disabled="indice === 0"
                  :aria-label="`Subir la pregunta ${indice + 1}`"
                  @click="field.handleChange(moverPregunta(field.state.value as ItemDeAcordeon[], indice, -1))"
                  >Subir</BaseButton
                >
                <BaseButton
                  variant="outline"
                  size="sm"
                  :disabled="indice === (field.state.value as ItemDeAcordeon[]).length - 1"
                  :aria-label="`Bajar la pregunta ${indice + 1}`"
                  @click="field.handleChange(moverPregunta(field.state.value as ItemDeAcordeon[], indice, 1))"
                  >Bajar</BaseButton
                >
                <BaseButton
                  variant="outline"
                  size="sm"
                  :aria-label="`Quitar la pregunta ${indice + 1}`"
                  @click="field.handleChange((field.state.value as ItemDeAcordeon[]).filter((_, i) => i !== indice))"
                  >Quitar</BaseButton
                >
              </div>
            </fieldset>
            <BaseButton variant="outline" size="sm" @click="field.handleChange([...(field.state.value as ItemDeAcordeon[]), { ...PREGUNTA_NUEVA }])">Agregar una pregunta</BaseButton>
          </div>
        </template>
      </formulario.Field>
    </template>

    <!-- Lista de contenidos -->
    <template v-else-if="tipo === 'lista'">
      <formulario.Field name="contenido.titulo">
        <template #default="{ field }">
          <FormField
            :model-value="String(field.state.value ?? '')"
            label="Título de la lista (opcional)"
            :error="errorDe('titulo')"
            @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
          />
        </template>
      </formulario.Field>
      <div class="grid gap-4 sm:grid-cols-2">
        <formulario.Field name="contenido.categoria_noticia">
          <template #default="{ field }">
            <div>
              <label for="lista-categoria" class="text-sm font-medium text-slate-700">Categoría de noticias (opcional)</label>
              <select id="lista-categoria" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
                <option value="">Todas</option>
                <option v-for="categoria in catalogos?.categorias_noticia ?? []" :key="categoria.codigo" :value="categoria.codigo">{{ categoria.nombre }}</option>
              </select>
            </div>
          </template>
        </formulario.Field>
        <formulario.Field name="contenido.tipo_pagina">
          <template #default="{ field }">
            <div>
              <label for="lista-tipo-pagina" class="text-sm font-medium text-slate-700">Tipo de página (opcional)</label>
              <select id="lista-tipo-pagina" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
                <option value="">Todos</option>
                <option v-for="tipoPagina in catalogos?.tipos_pagina ?? []" :key="tipoPagina.codigo" :value="tipoPagina.codigo">{{ tipoPagina.nombre }}</option>
              </select>
            </div>
          </template>
        </formulario.Field>
        <formulario.Field name="contenido.orden">
          <template #default="{ field }">
            <div>
              <label for="lista-orden" class="text-sm font-medium text-slate-700">Orden</label>
              <select id="lista-orden" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
                <option v-for="orden in ORDENES_DE_LISTA" :key="orden.valor" :value="orden.valor">{{ orden.etiqueta }}</option>
              </select>
            </div>
          </template>
        </formulario.Field>
        <formulario.Field name="contenido.limite">
          <template #default="{ field }">
            <FormField
              :model-value="String(field.state.value ?? '')"
              type="number"
              label="Cuántos mostrar (1 a 50)"
              required
              :error="errorDe('limite')"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            />
          </template>
        </formulario.Field>
      </div>
      <formulario.Field name="contenido.pagina_ver_mas_uuid">
        <template #default="{ field }">
          <div>
            <label for="lista-ver-mas" class="text-sm font-medium text-slate-700">Página de «Ver más» (opcional)</label>
            <select id="lista-ver-mas" :value="field.state.value" :class="CLASE_SELECT" @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)">
              <option value="">Ninguna</option>
              <option v-for="pagina in paginasElegibles" :key="pagina.uuid" :value="pagina.uuid">{{ pagina.nombre }}</option>
            </select>
          </div>
        </template>
      </formulario.Field>
    </template>

    <p v-else-if="tipo === 'separador'" class="text-sm text-slate-600">El separador es una línea que divide el contenido; no tiene nada más que configurar.</p>

    <p v-else-if="tipo === 'contactos_entidad'" class="text-sm text-slate-600">Muestra los teléfonos y correos registrados en los datos de la entidad; aquí no hay nada que escribir.</p>

    <p v-else-if="tipo === 'criterios_accesibilidad'" class="text-sm text-slate-600">Muestra el estado de cada criterio del Anexo 1 y el certificado vigente, según lo registrado en «Directrices de accesibilidad web»; aquí no hay nada que escribir.</p>

    <p v-if="TIPOS_CON_VARIABLES.has(tipo)" class="text-sm text-slate-600">{{ AYUDA_DE_VARIABLES }}</p>

    <details class="rounded-lg bg-white p-3 ring-1 ring-slate-200">
      <summary class="cursor-pointer text-sm font-medium text-slate-800">Opciones avanzadas del bloque</summary>
      <div class="mt-3 space-y-3">
        <formulario.Field name="comunes.visible">
          <template #default="{ field }">
            <label class="flex items-center gap-2 text-sm text-slate-800">
              <input :checked="field.state.value" type="checkbox" :class="CLASE_CASILLA" @change="(evento) => field.handleChange((evento.target as HTMLInputElement).checked)" />
              Visible en la página
            </label>
          </template>
        </formulario.Field>
        <formulario.Field name="comunes.clase_css">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Clase CSS (opcional)"
              hint="Letras, números, espacios, guiones y guiones bajos."
              :error="errorDe('clase_css')"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            />
          </template>
        </formulario.Field>
        <formulario.Field name="comunes.ancla">
          <template #default="{ field }">
            <FormField
              :model-value="field.state.value"
              label="Ancla (opcional)"
              hint="Minúsculas, números y guiones. Permite enlazar a este bloque con #ancla."
              :error="errorDe('ancla')"
              @update:model-value="(valor) => field.handleChange(String(valor ?? ''))"
            />
          </template>
        </formulario.Field>
      </div>
    </details>

    <div class="flex flex-wrap gap-2">
      <BaseButton type="submit" :loading="guardando" :disabled="guardando">{{ modo === 'crear' ? 'Agregar el bloque' : 'Guardar el bloque' }}</BaseButton>
      <BaseButton variant="outline" :disabled="guardando" @click="emit('cancelar')">Cancelar</BaseButton>
    </div>
  </form>
</template>
