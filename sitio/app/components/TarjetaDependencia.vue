<script setup lang="ts">
/**
 * Ficha de una dependencia, como la de cada secretaría en monteria.gov.co: a quién
 * está adscrita, quién la dirige, qué funciones cumple, cómo contactarla y qué
 * dependencias tiene a cargo. Es presentacional: la página le entrega los datos.
 */
import { computed } from 'vue'
import type { DependenciaPublica } from '~/utils/directorio'

const props = defineProps<{
  /** Dependencia que se presenta. */
  dependencia: DependenciaPublica
  /** Funciones ya separadas en una lista; vacía si no se publicaron. */
  funciones: string[]
  /** Dependencia de la que depende, o `null` si es de primer nivel o no está publicada. */
  padre: DependenciaPublica | null
  /** Dependencias adscritas, ya ordenadas; vacía si no tiene. */
  adscritas: DependenciaPublica[]
}>()

const ancla = (dependencia: DependenciaPublica): string => `dependencia-${dependencia.uuid ?? dependencia.id}`
const idTitulo = computed(() => `${ancla(props.dependencia)}-titulo`)
const enlaceServidores = computed(
  () => `/transparencia/informacion-entidad/directorio-servidores?dependencia=${encodeURIComponent(props.dependencia.nombre)}`,
)
</script>

<template>
  <article :id="ancla(dependencia)" class="tarjeta-dependencia card mb-4" :aria-labelledby="idTitulo">
    <div class="card-body">
      <h2 :id="idTitulo" class="h4 mb-1">{{ dependencia.nombre }}</h2>
      <p v-if="padre" class="text-muted mb-3" data-padre>
        Adscrita a <NuxtLink :to="`#${ancla(padre)}`">{{ padre.nombre }}</NuxtLink>
      </p>

      <dl class="tarjeta-dependencia__datos">
        <div>
          <dt>Responsable</dt>
          <dd v-if="dependencia.responsable_nombre">
            {{ dependencia.responsable_nombre }}<span v-if="dependencia.responsable_cargo"> — {{ dependencia.responsable_cargo }}</span>
          </dd>
          <dd v-else class="text-muted">Responsable sin publicar</dd>
        </div>
        <div>
          <dt>Contacto</dt>
          <dd v-if="dependencia.correo || dependencia.extension">
            <a v-if="dependencia.correo" :href="`mailto:${dependencia.correo}`">{{ dependencia.correo }}</a>
            <span v-if="dependencia.correo && dependencia.extension"> · </span>
            <span v-if="dependencia.extension">Ext. {{ dependencia.extension }}</span>
          </dd>
          <dd v-else class="text-muted">Contacto sin publicar</dd>
        </div>
      </dl>

      <h3 class="h6">Funciones</h3>
      <ul v-if="funciones.length > 0" class="mb-3" data-funciones>
        <li v-for="(funcion, indice) in funciones" :key="indice">{{ funcion }}</li>
      </ul>
      <p v-else class="text-muted">Funciones sin publicar</p>

      <template v-if="adscritas.length > 0">
        <h3 class="h6">Dependencias adscritas</h3>
        <ul class="mb-3" data-adscritas>
          <li v-for="hija in adscritas" :key="hija.id"><NuxtLink :to="`#${ancla(hija)}`">{{ hija.nombre }}</NuxtLink></li>
        </ul>
      </template>

      <NuxtLink :to="enlaceServidores" class="btn btn-outline-primary btn-sm" data-servidores>Servidores públicos de {{ dependencia.nombre }}</NuxtLink>
    </div>
  </article>
</template>

<style scoped>
.tarjeta-dependencia {
  border-block-start: 4px solid var(--govcolor-cobalt, #0943b5);
  scroll-margin-block-start: 1.5rem;
}

.tarjeta-dependencia:target {
  outline: 3px solid var(--govcolor-golden-brown, #9d7700);
  outline-offset: 2px;
}

.tarjeta-dependencia__datos {
  margin-block-end: 1rem;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
  gap: 0.75rem;
}

.tarjeta-dependencia__datos dt {
  font-size: 0.875rem;
  color: var(--govcolor-matterhorn, #4c4c4c);
}

.tarjeta-dependencia__datos dd {
  margin: 0;
}
</style>
