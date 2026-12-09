<!-- eslint-disable vue/no-v-html -- el HTML llega saneado por el servidor y otra vez por la página (conHtmlSaneado) -->
<script setup lang="ts">
/**
 * Un bloque de una página del CMS (F7.4b).
 *
 * Dibuja cada tipo con el HTML semántico y los componentes del Kit que el sitio ya usa; no introduce estilos ni
 * colores propios. Lo que no puede dibujar con seguridad (un enlace con esquema no permitido, un video de un
 * proveedor desconocido) se descarta o se ofrece como enlace, nunca se incrusta.
 *
 * Los bloques de texto y de acordeón llegan con su HTML ya saneado por la página (`conHtmlSaneado`).
 * El bloque `formulario` solo se dibuja si cumple las reglas de `formularioSeguro` (acción propia, método POST); si
 * no, no se dibuja nada. El CMS no guarda envíos: ver `FormularioCms`.
 */
import { computed, reactive } from 'vue'

import FormularioCms from '~/components/FormularioCms.vue'
import AcordeonGovco from '~/components/govco/AcordeonGovco.vue'
import TablaOrdenableGovco from '~/components/govco/TablaOrdenableGovco.vue'
import { pesoLegible } from '~/utils/dependencia'
import type { ContactoDeEntidad } from '~/utils/entidad-en-pagina'
import type { CertificadoParaMostrar } from '~/utils/evaluacion-accesibilidad'
import { claseDeAviso, embedDeVideo, rolDeAviso, srcsetSeguro, texto, urlSegura, type BloqueCms } from '~/utils/cms'
import { formularioSeguro } from '~/utils/formulario-cms'
import { fechaLarga } from '~/utils/noticias'
import { tablaDeBloque, type TablaDeBloque } from '~/utils/tabla-ordenable'

interface ItemLista {
  titulo: string
  slug: string
  resumen: string | null
  publicada_en: string | null
  imagen?: { url: string; alt: string }
}

interface ItemAcordeon {
  titulo: string
  html: string
  abierto_por_defecto: boolean
}

interface ItemGaleria {
  url: string
  srcset?: string | null
  alt: string | null
  pie: string | null
}

/** Cuánto ocupa la imagen según la pantalla, para que el navegador elija la variante: el contenedor mide como mucho 1140 px. */
const TAMANOS_DE_IMAGEN = '(min-width: 1200px) 1140px, 100vw'
/** En la galería hay tres columnas desde pantallas medianas. */
const TAMANOS_DE_GALERIA = '(min-width: 768px) 33vw, 100vw'

const props = defineProps<{ bloque: BloqueCms }>()

const contenido = computed(() => props.bloque.contenido)
const tipo = computed(() => props.bloque.tipo)

const url = computed(() => urlSegura(contenido.value.url))
const srcset = computed(() => srcsetSeguro(contenido.value.srcset))
const enlaceDeMedio = computed(() => urlSegura(contenido.value.enlace_url))
const titulo = computed(() => texto(contenido.value.titulo))

const esMedio = computed(() => tipo.value === 'imagen' || tipo.value === 'hero')
const altDelMedio = computed(() => (contenido.value.es_decorativo === true ? '' : texto(contenido.value.alt) ?? ''))

const formulario = computed(() => (tipo.value === 'formulario' ? formularioSeguro(contenido.value) : null))

const embed = computed(() => embedDeVideo(contenido.value.url_externa))
const enlaceDelVideo = computed(() => urlSegura(contenido.value.url_externa))
const subtitulos = computed(() => urlSegura(contenido.value.subtitulos_url))

const destinoDelEnlace = computed(() => {
  const externo = urlSegura(contenido.value.url)
  if (externo !== null) return externo
  const slug = texto(contenido.value.pagina_slug)
  return slug === null ? null : `/${slug}`
})

const itemsDeLista = computed(() => (Array.isArray(contenido.value.items) ? (contenido.value.items as ItemLista[]) : []))
const itemsDeAcordeon = computed(() => (Array.isArray(contenido.value.items) ? (contenido.value.items as ItemAcordeon[]) : []))
const itemsDeGaleria = computed(() =>
  (Array.isArray(contenido.value.items) ? (contenido.value.items as ItemGaleria[]) : []).filter((item) => urlSegura(item.url) !== null),
)
const verMas = computed(() => {
  const slug = texto(contenido.value.ver_mas_slug)
  return slug === null ? null : `/${slug}`
})

const multiplesAbiertos = computed(() => contenido.value.permite_multiples_abiertos !== false)
const abiertos = reactive<boolean[]>([])
function estaAbierto(indice: number): boolean {
  return abiertos[indice] ?? itemsDeAcordeon.value[indice]?.abierto_por_defecto === true
}
function alternar(indice: number, abierto: boolean): void {
  if (!multiplesAbiertos.value && abierto) {
    itemsDeAcordeon.value.forEach((_item, posicion) => {
      abiertos[posicion] = false
    })
  }
  abiertos[indice] = abierto
}

const contactos = computed(() => (Array.isArray(contenido.value.contactos) ? (contenido.value.contactos as ContactoDeEntidad[]) : []))

const resumenDeCriterios = computed(() => texto(contenido.value.resumen))
const tablaDeCriterios = computed(() => (tipo.value === 'criterios_accesibilidad' ? (contenido.value.tabla as TablaDeBloque | null) : null))
const certificado = computed(() => (contenido.value.certificado ?? null) as CertificadoParaMostrar | null)

const tabla = computed(() => (tipo.value === 'tabla' ? tablaDeBloque(contenido.value) : null))

const etiquetaDeDocumento = computed(() => {
  const partes = [texto(contenido.value.formato)?.toUpperCase() ?? null, (typeof contenido.value.peso_bytes === 'number' ? pesoLegible(contenido.value.peso_bytes) : null)]
  return partes.filter((parte): parte is string => parte !== null).join(', ')
})

function fecha(iso: string | null): string {
  return iso === null ? '' : fechaLarga(iso)
}
</script>

<template>
  <div v-if="tipo === 'texto_rico'" :id="bloque.ancla ?? undefined" :class="bloque.clase_css" v-html="contenido.html" />

  <figure v-else-if="esMedio && url" :id="bloque.ancla ?? undefined" :class="['mb-4', bloque.clase_css]">
    <component :is="enlaceDeMedio ? 'a' : 'div'" :href="enlaceDeMedio ?? undefined">
      <img :src="url" :srcset="srcset ?? undefined" :sizes="srcset ? TAMANOS_DE_IMAGEN : undefined" :alt="altDelMedio" class="img-fluid" loading="lazy" decoding="async">
    </component>
    <figcaption v-if="texto(contenido.pie)">{{ contenido.pie }}</figcaption>
  </figure>

  <div v-else-if="tipo === 'video'" :id="bloque.ancla ?? undefined" :class="['mb-4', bloque.clase_css]">
    <div v-if="embed" class="ratio ratio-16x9">
      <iframe :src="embed" title="Video" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin" />
    </div>
    <video v-else-if="url" :src="url" controls preload="metadata" class="w-100">
      <track v-if="subtitulos" kind="captions" :src="subtitulos" srclang="es" label="Español" default>
    </video>
    <p v-else-if="enlaceDelVideo" class="mb-2"><a :href="enlaceDelVideo" target="_blank" rel="noopener noreferrer">Ver el video (se abre en otra pestaña)</a></p>
    <p v-if="urlSegura(contenido.audiodescripcion_url)" class="mb-2"><a :href="urlSegura(contenido.audiodescripcion_url) ?? undefined">Versión con audiodescripción</a></p>
    <p v-if="urlSegura(contenido.lengua_senas_url)" class="mb-2"><a :href="urlSegura(contenido.lengua_senas_url) ?? undefined">Versión en lengua de señas</a></p>
    <AcordeonGovco v-if="texto(contenido.guion_texto)" titulo="Transcripción del video" :nivel="3">
      <p>{{ contenido.guion_texto }}</p>
    </AcordeonGovco>
  </div>

  <section v-else-if="tipo === 'galeria'" :id="bloque.ancla ?? undefined" :class="['mb-4', bloque.clase_css]">
    <h2 v-if="titulo" class="h4">{{ titulo }}</h2>
    <ul class="list-unstyled row g-3">
      <li v-for="(item, indice) in itemsDeGaleria" :key="indice" class="col-12 col-md-4">
        <figure class="mb-0">
          <img :src="urlSegura(item.url) ?? undefined" :srcset="srcsetSeguro(item.srcset) ?? undefined" :sizes="srcsetSeguro(item.srcset) ? TAMANOS_DE_GALERIA : undefined" :alt="item.alt ?? ''" class="img-fluid" loading="lazy" decoding="async">
          <figcaption v-if="item.pie">{{ item.pie }}</figcaption>
        </figure>
      </li>
    </ul>
  </section>

  <p v-else-if="tipo === 'enlace' && destinoDelEnlace && texto(contenido.etiqueta)" :id="bloque.ancla ?? undefined" :class="['mb-3', bloque.clase_css]">
    <a :href="destinoDelEnlace" :target="texto(contenido.target) ?? undefined" :rel="texto(contenido.rel) ?? undefined">{{ contenido.etiqueta }}</a>
    <span v-if="texto(contenido.descripcion)" class="d-block">{{ contenido.descripcion }}</span>
  </p>

  <section v-else-if="tipo === 'acordeon'" :id="bloque.ancla ?? undefined" :class="['mb-4', bloque.clase_css]">
    <h2 v-if="titulo" class="h4">{{ titulo }}</h2>
    <AcordeonGovco
      v-for="(item, indice) in itemsDeAcordeon"
      :key="indice"
      :titulo="item.titulo"
      :nivel="titulo ? 3 : 2"
      :abierto="estaAbierto(indice)"
      @update:abierto="(valor: boolean) => alternar(indice, valor)"
    >
      <div v-html="item.html" />
    </AcordeonGovco>
  </section>

  <section v-else-if="tipo === 'lista'" :id="bloque.ancla ?? undefined" :class="['mb-4', bloque.clase_css]">
    <h2 v-if="titulo" class="h4">{{ titulo }}</h2>
    <ul v-if="itemsDeLista.length > 0" class="list-unstyled">
      <li v-for="item in itemsDeLista" :key="item.slug" class="mb-3">
        <img v-if="item.imagen" :src="item.imagen.url" :alt="item.imagen.alt" class="img-fluid mb-2" loading="lazy" decoding="async">
        <NuxtLink :to="`/${item.slug}`">{{ item.titulo }}</NuxtLink>
        <time v-if="item.publicada_en" :datetime="item.publicada_en" class="d-block">{{ fecha(item.publicada_en) }}</time>
        <span v-if="item.resumen" class="d-block">{{ item.resumen }}</span>
      </li>
    </ul>
    <p v-else>No consta información publicada en esta lista.</p>
    <p v-if="verMas"><NuxtLink :to="verMas">Ver más</NuxtLink></p>
  </section>

  <div v-else-if="tipo === 'aviso' && texto(contenido.mensaje)" :id="bloque.ancla ?? undefined" :class="[claseDeAviso(contenido.tipo_aviso), bloque.clase_css]" :role="rolDeAviso(contenido.tipo_aviso)">
    {{ contenido.mensaje }}
    <a v-if="urlSegura(contenido.url_destino)" :href="urlSegura(contenido.url_destino) ?? undefined" class="alert-link">Más información</a>
  </div>

  <p v-else-if="tipo === 'documento' && url && texto(contenido.etiqueta)" :id="bloque.ancla ?? undefined" :class="['mb-3', bloque.clase_css]">
    <a :href="url">{{ contenido.etiqueta }}</a>
    <span v-if="etiquetaDeDocumento"> ({{ etiquetaDeDocumento }})</span>
  </p>

  <FormularioCms v-else-if="tipo === 'formulario' && formulario" :id="bloque.ancla ?? undefined" :class="bloque.clase_css" :formulario="formulario" />

  <div v-else-if="tipo === 'contactos_entidad'" :id="bloque.ancla ?? undefined" :class="['mb-3', bloque.clase_css]">
    <ul v-if="contactos.length > 0">
      <li v-for="contacto in contactos" :key="contacto.valor" class="text-break">
        {{ contacto.etiqueta }}:
        <a v-if="contacto.clase === 'correo'" :href="`mailto:${contacto.valor}`">{{ contacto.valor }}</a>
        <template v-else>{{ contacto.valor }}</template>
      </li>
    </ul>
    <p v-else>No fue posible cargar los canales de contacto.</p>
  </div>

  <section v-else-if="tipo === 'criterios_accesibilidad'" :id="bloque.ancla ?? undefined" :class="['mb-4', bloque.clase_css]">
    <p v-if="resumenDeCriterios">{{ resumenDeCriterios }}</p>
    <p v-if="certificado">
      Certificado versión {{ certificado.version }}, nivel {{ certificado.nivel }}<template v-if="certificado.porcentaje">, {{ certificado.porcentaje }} de cumplimiento</template>: firmado por {{ certificado.emisor }}, emitido el {{ certificado.fecha }}.
      <a :href="urlSegura(certificado.enlace) ?? undefined">Ver el certificado</a>
    </p>
    <TablaOrdenableGovco v-if="tablaDeCriterios" role="region" tabindex="0" :aria-label="tablaDeCriterios.leyenda" :leyenda="tablaDeCriterios.leyenda" :columnas="tablaDeCriterios.columnas" :filas="tablaDeCriterios.filas" :columna-encabezado-fila="tablaDeCriterios.columnaEncabezadoFila" />
    <p v-else>No fue posible cargar la evaluación de accesibilidad.</p>
  </section>

  <hr v-else-if="tipo === 'separador'" :id="bloque.ancla ?? undefined" :class="bloque.clase_css">

  <!-- Los atributos caen en `.tabla-govco`, que es quien desplaza: enfocable para moverla con el teclado (WCAG 2.1.1) -->
  <TablaOrdenableGovco v-else-if="tabla" :id="bloque.ancla ?? undefined" :class="['mb-3', bloque.clase_css]" role="region" tabindex="0" :aria-label="tabla.leyenda" :leyenda="tabla.leyenda" :columnas="tabla.columnas" :filas="tabla.filas" :columna-encabezado-fila="tabla.columnaEncabezadoFila" />
</template>
