<script setup lang="ts">
/**
 * Páginas del CMS y, para todo lo demás, un 404 de verdad (F7.4b).
 *
 * Esta ruta comodín recibe CUALQUIER dirección que ninguna otra página del sitio atienda. Primero pregunta al CMS si
 * existe una página publicada con ese slug (`GET /cms/principal/paginas/{slug}`); si existe, la dibuja por bloques. Si
 * no, responde 404 con estado real, como antes de F7.4b.
 *
 * Por qué importa el 404 real. Sin él, Nuxt renderiza lo mismo con estado 200 para CUALQUIER ruta: comprobado en el
 * despliegue, `/esto-no-existe-12345/` respondía 200 con la misma página que `/`. En una sede electrónica eso crea
 * contenido duplicado infinito (la obligación O-01 exige un dominio canónico único) y un ciudadano que se equivoca
 * al escribir una dirección ve una página que parece correcta. `fatal: true` renderiza la página de error con su
 * estado en vez de continuar.
 *
 * Una dirección anterior de una página (que el CMS conserva para no romper enlaces) la responde la API con 301. En el
 * servidor el transporte no la sigue y entrega su cuerpo (`slug_canonico`); en el navegador sí la sigue y llegan los
 * datos de la canónica. En ambos casos se redirige con 301 a ella. Si la API no contesta responde 503: el fallo no se disfraza de «no existe».
 *
 * Excepción: las secciones obligatorias tienen respaldo (`config/secciones-en-preparacion.ts`) y nunca responden 404 ni 503.
 */
import BloqueCms from '~/components/BloqueCms.vue'
import SeccionEnPreparacion from '~/components/SeccionEnPreparacion.vue'
import { useMetadatosComparticion } from '~/composables/useMetadatosComparticion'
import { seccionDeRespaldo } from '~/config/secciones-en-preparacion'
import { bloquesDeRegion, conHtmlSaneado, esPaginaRetirada, slugCanonicoDeRespuesta, type PaginaCms } from '~/utils/cms'
import { conDatosDeEntidad, usaDatosDeEntidad, type EntidadPublica } from '~/utils/entidad-en-pagina'
import { conEvaluacionDeAccesibilidad, usaEvaluacionDeAccesibilidad, type EvaluacionPublica } from '~/utils/evaluacion-accesibilidad'

/** Lo que el CMS acepta como slug: el 404 de lo demás no necesita viajar a la API. */
const SLUG_VALIDO = /^[a-z0-9][a-z0-9-]{0,199}$/

const IDIOMA = 'es-CO'

const api = useClienteApi()
const segmentos = [useRoute().params.ruta ?? []].flat()
const slug = segmentos.length === 1 ? String(segmentos[0]) : ''

/** El slug al que la API redirigió una dirección anterior; en el servidor el transporte entrega el cuerpo de la redirección. */
let slugRedirigido: string | null = null

const { data, error } = await useAsyncData<PaginaCms | null>(`cms-${slug}`, async () => {
  if (!SLUG_VALIDO.test(slug)) return null
  const respuesta = await api
    .leerONulo<{ data: PaginaCms }>(`/cms/principal/paginas/${slug}`, { query: { idioma: IDIOMA }, timeout: 3000 })
    .catch((fallo: unknown) => {
      if (esPaginaRetirada(fallo)) return null
      throw fallo
    })
  if (respuesta === null) return null
  slugRedirigido = slugCanonicoDeRespuesta(respuesta)
  if (slugRedirigido !== null) return null
  const { sanitizarHtmlDeNoticia } = await import('~/utils/sanitizar-html')
  const saneada = conHtmlSaneado(respuesta.data, sanitizarHtmlDeNoticia)
  let completa = saneada
  if (usaDatosDeEntidad(completa)) {
    const entidad = await api.leer<{ data?: EntidadPublica }>('/entidad', { timeout: 3000 }).catch(() => null)
    completa = conDatosDeEntidad(completa, entidad?.data ?? null)
  }
  if (usaEvaluacionDeAccesibilidad(completa)) {
    const evaluacion = await api.leer<{ data?: EvaluacionPublica }>('/accesibilidad/evaluacion', { timeout: 3000 }).catch(() => null)
    completa = conEvaluacionDeAccesibilidad(completa, evaluacion?.data ?? null)
  }
  return completa
})

if (slugRedirigido !== null) {
  await navigateTo(`/${slugRedirigido}`, { redirectCode: 301 })
}

const pagina = computed(() => data.value ?? null)

const respaldo = pagina.value === null && slugRedirigido === null ? seccionDeRespaldo(slug) : null

if (error.value && respaldo === null) {
  // La API no contestó: un 503 real, no un 200 con un aviso, para que ningún buscador indexe el fallo como página.
  throw createError({ statusCode: 503, statusMessage: 'Service Unavailable', fatal: true })
}

if (pagina.value === null && respaldo === null) {
  throw createError({ statusCode: 404, statusMessage: 'Not Found', fatal: true })
}

if (pagina.value !== null && pagina.value.slug !== slug) {
  await navigateTo(`/${pagina.value.slug}`, { redirectCode: 301 })
}

const hero = computed(() => (pagina.value ? bloquesDeRegion(pagina.value, 'hero') : []))
const superior = computed(() => (pagina.value ? bloquesDeRegion(pagina.value, 'superior') : []))
const principal = computed(() => (pagina.value ? bloquesDeRegion(pagina.value, 'principal') : []))
const lateral = computed(() => (pagina.value ? bloquesDeRegion(pagina.value, 'lateral') : []))
const inferior = computed(() => (pagina.value ? bloquesDeRegion(pagina.value, 'inferior') : []))
const pieDePagina = computed(() => (pagina.value ? bloquesDeRegion(pagina.value, 'pie') : []))

const tituloSeo = computed(() => pagina.value?.seo.titulo || pagina.value?.titulo || respaldo?.titulo || 'Página')
const descripcion = computed(() => pagina.value?.seo.descripcion || pagina.value?.resumen || respaldo?.proposito || undefined)

useMetadatosComparticion({ titulo: () => tituloSeo.value, descripcion: () => descripcion.value })

useHead({
  title: () => `${tituloSeo.value} · Sede Electrónica`,
  meta: [
    { name: 'description', content: () => descripcion.value ?? '' },
    { name: 'robots', content: () => pagina.value?.seo.robots || undefined },
  ],
})
</script>

<template>
  <SeccionEnPreparacion v-if="respaldo" :titulo="respaldo.titulo" :proposito="respaldo.proposito" :aviso="respaldo.aviso" :enlace="respaldo.enlace" />

  <div v-else class="container py-5">
    <article v-if="pagina">
      <h1>{{ pagina.titulo }}</h1>
      <p v-if="pagina.resumen" class="lead">{{ pagina.resumen }}</p>

      <BloqueCms v-for="(bloque, indice) in hero" :key="`hero-${indice}`" :bloque="bloque" />
      <BloqueCms v-for="(bloque, indice) in superior" :key="`superior-${indice}`" :bloque="bloque" />

      <div class="row">
        <div :class="lateral.length > 0 ? 'col-lg-8' : 'col-12'">
          <BloqueCms v-for="(bloque, indice) in principal" :key="`principal-${indice}`" :bloque="bloque" />
        </div>
        <aside v-if="lateral.length > 0" class="col-lg-4" aria-label="Contenido complementario">
          <BloqueCms v-for="(bloque, indice) in lateral" :key="`lateral-${indice}`" :bloque="bloque" />
        </aside>
      </div>

      <BloqueCms v-for="(bloque, indice) in inferior" :key="`inferior-${indice}`" :bloque="bloque" />
      <BloqueCms v-for="(bloque, indice) in pieDePagina" :key="`pie-${indice}`" :bloque="bloque" />
    </article>
  </div>
</template>
