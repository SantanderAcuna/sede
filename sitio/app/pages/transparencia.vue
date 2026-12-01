<script setup lang="ts">
/**
 * Transparencia y acceso a la información pública.
 *
 * Réplica del patrón de las sedes de referencia: una página con los bloques de
 * la Resolución 1519/2020 en acordeón y un botón «Ver más» por bloque. El
 * contenido de cada bloque vive en `/transparencia/{slug}`. La fuente es el
 * menú de la ubicación `lateral`, administrado desde el panel; si la API falla,
 * se conserva el aviso de sección en preparación.
 */
import { computed, ref } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'

interface ItemMenuApi {
  slug: string
  etiqueta: string
  descripcion: string | null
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
const abierta = ref<string | null>(null)

function alternar(slug: string, abierto: boolean): void {
  abierta.value = abierto ? slug : null
}

function descripcionDe(seccion: ItemMenuApi): string {
  if (seccion.descripcion) return seccion.descripcion
  return `Información pública del bloque «${seccion.etiqueta}», con sus documentos y enlaces oficiales.`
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

    <header class="mb-4">
      <h1>Transparencia y acceso a la información pública</h1>
      <p class="lead">
        En cumplimiento de la Ley 1712 de 2014 y la Resolución 1519 de 2020 del MinTIC, la
        Alcaldía Distrital de Santa Marta pone a disposición de la ciudadanía y grupos de interés
        los criterios mínimos de información pública.
      </p>
    </header>

    <template v-if="tieneIndice">
      <div class="row">
        <div class="col-lg-10">
          <div class="acordeon-transparencia">
            <AcordeonGovco
              v-for="(seccion, indice) in secciones"
              :key="seccion.slug"
              :numero="indice + 1"
              :titulo="seccion.etiqueta"
              :nivel="2"
              :abierto="abierta === seccion.slug"
              @update:abierto="(valor: boolean) => alternar(seccion.slug, valor)"
            >
              <p class="mb-3">{{ descripcionDe(seccion) }}</p>
              <NuxtLink
                :to="`/transparencia/${seccion.slug}`"
                class="btn btn-primary"
                :aria-label="`Ver más sobre ${seccion.etiqueta}`"
              >
                Ver más
              </NuxtLink>
            </AcordeonGovco>
          </div>
        </div>
      </div>
    </template>

    <SeccionEnPreparacion
      v-else
      titulo="Transparencia y acceso a la información pública"
      proposito="Información de la Alcaldía Distrital de Santa Marta a disposición de cualquier ciudadano: contratación, presupuesto, planes, informes y datos abiertos, con su fecha de publicación."
    />
  </div>
</template>
