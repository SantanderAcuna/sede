<script setup lang="ts">
/**
 * Bloque de transparencia (`/transparencia/{slug}`).
 *
 * Desarrolla uno de los bloques de la Resolución 1519/2020 con sus elementos
 * de la columna C. Si el slug no existe en el menú administrado, responde 404.
 */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'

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

useHead({ title: `${seccion.value.etiqueta} · Transparencia · Sede Electrónica` })
</script>

<template>
  <div class="container py-5">

    <h1>{{ seccion?.etiqueta }}</h1>
    <p class="lead">{{ seccion?.descripcion ?? 'Información pública de este bloque, con sus documentos y enlaces oficiales.' }}</p>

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

    <NuxtLink to="/transparencia" class="btn btn-outline-primary">Volver al índice de transparencia</NuxtLink>
  </div>
</template>
