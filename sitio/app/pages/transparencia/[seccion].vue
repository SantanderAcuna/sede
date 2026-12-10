<script setup lang="ts">
/**
 * Bloque de transparencia (`/transparencia/{slug}`).
 *
 * Desarrolla uno de los bloques de la Resolución 1519/2020 con sus elementos
 * de la columna C. Si el slug no existe en el menú administrado, responde 404.
 */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import {
  enlaceDelDocumento,
  formatoDelArchivo,
  tamanoLegible,
  type DocumentoTransparencia,
} from '~/utils/documentos-transparencia'
import { fechaEsCo } from '~/utils/formato-es-co'

interface SubseccionApi {
  codigo: string
  url: string | null
}

const POR_PAGINA_DE_DOCUMENTOS = 100

interface ItemMenuApi {
  slug: string
  etiqueta: string
  descripcion: string | null
  ruta?: string | null
  hijos?: ItemMenuApi[]
}

/** Un elemento enlaza su página cuando el menú le asigna una ruta distinta del índice. */
function tienePaginaPropia(item: ItemMenuApi): boolean {
  return typeof item.ruta === 'string' && item.ruta.startsWith('/transparencia/')
}

const ruta = useRoute()
const slug = computed(() => String(ruta.params.seccion ?? ''))
const api = useClienteApi()

const { data: menuLateral } = await useAsyncData('transparencia-seccion', async () => {
  try {
    const respuesta = await api.leer<{ data?: ItemMenuApi[] }>('/identidad/menu', {
      query: { ubicacion: 'lateral' },
      timeout: 3000,
    })
    return respuesta.data ?? []
  } catch {
    return []
  }
})

const raiz = computed<ItemMenuApi | null>(() => menuLateral.value?.[0] ?? null)
const seccion = computed<ItemMenuApi | null>(
  () => raiz.value?.hijos?.find((hijo) => hijo.slug === slug.value) ?? null,
)
const items = computed<ItemMenuApi[]>(() => seccion.value?.hijos ?? [])

if (seccion.value === null) {
  throw createError({ statusCode: 404, statusMessage: 'Bloque de transparencia no encontrado' })
}

/**
 * Los documentos publicados de esta subsección. El código de la subsección sale de la API
 * (`/transparencia/subsecciones`), que la relaciona con la dirección `/transparencia/{slug}` del menú.
 * Si la API no responde, la página se muestra igual, sin la lista de documentos.
 */
const { data: documentos } = await useAsyncData(`transparencia-documentos-${slug.value}`, async () => {
  try {
    const subsecciones = await api.leer<{ data?: SubseccionApi[] }>('/transparencia/subsecciones', { timeout: 3000 })
    const codigo = subsecciones.data?.find((s) => s.url === `/transparencia/${slug.value}`)?.codigo
    if (codigo === undefined) return []
    const respuesta = await api.leer<{ data?: DocumentoTransparencia[] }>('/transparencia/documentos', {
      query: { subseccion: codigo, per_page: POR_PAGINA_DE_DOCUMENTOS },
      timeout: 3000,
    })
    return respuesta.data ?? []
  } catch {
    return []
  }
})

useHead({ title: `${seccion.value.etiqueta} · Transparencia · Sede Electrónica` })
</script>

<template>
  <div class="container py-5">

    <h1>{{ seccion?.etiqueta }}</h1>
    <p class="lead">{{ seccion?.descripcion ?? 'Información pública de este bloque. Sus documentos y enlaces se publican aquí cuando la Entidad los carga.' }}</p>

    <ul v-if="items.length" class="list-group list-group-flush my-4">
      <li v-for="item in items" :id="item.slug" :key="item.slug" class="list-group-item py-3">
        <NuxtLink v-if="tienePaginaPropia(item)" :to="item.ruta ?? ''" class="d-block fw-semibold">{{ item.etiqueta }}</NuxtLink>
        <template v-else>
          <span class="d-block fw-semibold">{{ item.etiqueta }}</span>
          <small class="text-muted">Contenido en preparación, publicado desde el panel.</small>
        </template>
      </li>
    </ul>
    <p v-else class="text-muted">Este bloque aún no tiene elementos publicados.</p>

    <section v-if="documentos?.length" aria-labelledby="documentos-publicados" class="my-4">
      <h2 id="documentos-publicados" class="h4">Documentos publicados</h2>
      <ul class="list-group list-group-flush">
        <li v-for="documento in documentos" :key="documento.uuid" class="list-group-item py-3">
          <a v-if="enlaceDelDocumento(documento)" :href="enlaceDelDocumento(documento) ?? ''" class="fw-semibold">{{ documento.titulo }}</a>
          <span v-else class="fw-semibold">{{ documento.titulo }}</span>
          <small class="d-block text-muted">
            {{ documento.tipo.nombre }}
            <template v-if="fechaEsCo(documento.fecha_documento)"> · {{ fechaEsCo(documento.fecha_documento) }}</template>
            <template v-if="documento.archivo"> · {{ formatoDelArchivo(documento) }} ({{ tamanoLegible(documento.archivo.tamano_bytes) }})</template>
            <template v-else> · Sitio externo</template>
            <template v-if="documento.formato_abierto"> · Formato abierto</template>
          </small>
          <small v-if="documento.descripcion" class="d-block">{{ documento.descripcion }}</small>
        </li>
      </ul>
    </section>

    <NuxtLink to="/transparencia" class="btn btn-outline-primary">Volver al índice de transparencia</NuxtLink>
  </div>
</template>
