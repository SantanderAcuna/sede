<script setup lang="ts">
/**
 * Transparencia y acceso a la información pública.
 *
 * El `nav` principal no lleva submenú de Transparencia: esta página es la que
 * desarrolla los bloques de la Resolución 1519/2020 (matriz ITA, columnas B y
 * C). El contenido del índice se administra desde el panel como menú de la
 * ubicación `lateral`; si la API no responde, se muestra el aviso de sección
 * en preparación para no inventar información.
 */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'

interface ItemMenuApi {
  slug: string
  etiqueta: string
  ruta: string | null
  hijos?: ItemMenuApi[]
}

const api = useClienteApi()
const { data: menuLateral } = await useAsyncData('transparencia-menu', async () => {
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
const secciones = computed<ItemMenuApi[]>(() => raiz.value?.hijos ?? [])
const tieneIndice = computed(() => secciones.value.length > 0)

function idDe(slug: string): string {
  return slug.replace(/[^a-z0-9-]/g, '-')
}

useHead({ title: 'Transparencia y acceso a la información pública · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <nav aria-label="Ruta de navegación" class="mb-2">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><NuxtLink to="/">Inicio</NuxtLink></li>
        <li class="breadcrumb-item active" aria-current="page">Transparencia y acceso a la información pública</li>
      </ol>
    </nav>

    <h1>Transparencia y acceso a la información pública</h1>
    <p class="lead">
      Información de la Alcaldía Distrital de Santa Marta a disposición de cualquier ciudadano:
      contratación, presupuesto, planes, informes y datos abiertos, con su fecha de publicación.
    </p>

    <template v-if="tieneIndice">
      <p>
        Esta página reúne los bloques de información pública definidos por la Resolución 1519 de 2020
        y la matriz de trazabilidad de la entidad. Use el índice para ir a cada bloque.
      </p>

      <nav aria-label="Bloques de transparencia" class="mb-4">
        <h2 class="h4">Índice de bloques</h2>
        <ul class="list-unstyled row row-cols-1 row-cols-md-2 g-2">
          <li v-for="seccion in secciones" :key="seccion.slug" class="col">
            <a :href="`#${idDe(seccion.slug)}`">{{ seccion.etiqueta }}</a>
          </li>
        </ul>
      </nav>

      <section
        v-for="seccion in secciones"
        :id="idDe(seccion.slug)"
        :key="seccion.slug"
        class="mt-5"
      >
        <h2 class="h3">{{ seccion.etiqueta }}</h2>
        <ul v-if="seccion.hijos?.length" class="list-unstyled row row-cols-1 row-cols-md-2 g-2">
          <li v-for="item in seccion.hijos" :id="idDe(item.slug)" :key="item.slug" class="col">
            <span class="d-block">{{ item.etiqueta }}</span>
            <small class="text-muted">Contenido en preparación, publicado desde el panel.</small>
          </li>
        </ul>
        <p v-else class="text-muted">Sección en preparación.</p>
      </section>
    </template>

    <SeccionEnPreparacion
      v-else
      titulo="Transparencia y acceso a la información pública"
      proposito="Información de la Alcaldía Distrital de Santa Marta a disposición de cualquier ciudadano: contratación, presupuesto, planes, informes y datos abiertos, con su fecha de publicación."
    />
  </div>
</template>
