<script setup lang="ts">
/**
 * Organigrama de la Alcaldía con la disposición del oficial
 * (santamarta.gov.co/organigrama): oficinas de apoyo al Despacho, secretarías
 * centrales, Nivel de Coordinación (sectores) y, bajo cada uno, el Nivel de
 * Ejecución. Se dibuja con las dependencias de la BD, como listas anidadas.
 */
import { computed, ref, useId } from 'vue'
import NodoOrganigrama from '~/components/NodoOrganigrama.vue'
import { arbolDependencias, type DependenciaPublica } from '~/utils/directorio'
import { bandasDelOrganigrama, buscarEnArbol } from '~/utils/organigrama'

const props = defineProps<{
  /** Nombre de la entidad, que encabeza el organigrama. */
  entidad: string
  /** Dependencias publicadas, en lista plana con `padre_id`. */
  dependencias: DependenciaPublica[]
}>()

const idBuscador = useId()
const texto = ref('')
const arbol = computed(() => arbolDependencias(props.dependencias))
const bandas = computed(() => bandasDelOrganigrama(arbol.value))
const despacho = computed(() => arbol.value.find((n) => n.tipo === 'despacho') ?? null)
const coincidencias = computed(() => buscarEnArbol(arbol.value, texto.value).coincidencias)
const anuncio = computed(() => {
  const buscado = texto.value.trim()

  return buscado === '' ? '' : `Resaltadas: ${coincidencias.value.size} para «${buscado}».`
})
</script>

<template>
  <div class="organigrama">
    <div class="col-md-6 mb-2">
      <label :for="idBuscador" class="form-label">Buscar dependencia en el organigrama</label>
      <input :id="idBuscador" v-model="texto" type="search" class="form-control" placeholder="Nombre, responsable o cargo">
    </div>
    <p role="status" class="organigrama__anuncio">{{ anuncio }}</p>

    <p class="organigrama__raiz">
      <NuxtLink v-if="despacho" :to="`/dependencias/${despacho.uuid}`">{{ entidad }}</NuxtLink>
      <span v-else>{{ entidad }}</span>
    </p>

    <section v-if="bandas.apoyo.length > 0" aria-label="Oficinas de apoyo al Despacho">
      <ul class="organigrama__banda organigrama__banda--apoyo">
        <NodoOrganigrama v-for="nodo in bandas.apoyo" :key="nodo.id" :nodo="nodo" :coincidencias="coincidencias" />
      </ul>
    </section>

    <section v-if="bandas.centrales.length > 0" aria-label="Secretarías centrales">
      <ul class="organigrama__banda organigrama__banda--centrales">
        <NodoOrganigrama v-for="nodo in bandas.centrales" :key="nodo.id" :nodo="nodo" :coincidencias="coincidencias" />
      </ul>
    </section>

    <section v-if="bandas.sectores.length > 0" aria-labelledby="titulo-coordinacion">
      <h3 id="titulo-coordinacion" class="organigrama__titulo">Nivel de Coordinación y Nivel de Ejecución</h3>
      <ul class="organigrama__banda organigrama__banda--sectores">
        <NodoOrganigrama v-for="nodo in bandas.sectores" :key="nodo.id" :nodo="nodo" :coincidencias="coincidencias" />
      </ul>
    </section>
  </div>
</template>

<style scoped>
.organigrama__raiz {
  margin: 0 auto var(--espacio-5);
  border-radius: var(--radio-lg);
  max-width: 32rem;
  padding: var(--espacio-4);
  font-size: 1.25rem;
  font-weight: 700;
  text-align: center;
  color: var(--color-texto-sobre-entidad-profunda);
  background: var(--color-superficie-entidad-profunda);

  a {
    color: inherit;
  }
}

.organigrama__titulo {
  margin: var(--espacio-6) 0 var(--espacio-4);
  font-size: 1.125rem;
  text-align: center;
}

.organigrama__banda {
  margin: 0 0 var(--espacio-5);
  padding: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
  gap: var(--espacio-4);
  list-style: none;
  align-items: start;
}

:deep(.organigrama__nodo) {
  list-style: none;
}

:deep(.organigrama__hijas) {
  margin: var(--espacio-2) 0 0;
  border-inline-start: 2px solid var(--color-enlace);
  padding-inline-start: var(--espacio-3);
  display: grid;
  gap: var(--espacio-2);
}

:deep(.organigrama__tarjeta) {
  border: 1px solid var(--color-enlace);
  border-radius: var(--radio-md);
  min-height: var(--objetivo-tactil);
  padding: var(--espacio-2) var(--espacio-3);
  display: flex;
  align-items: center;
  overflow-wrap: anywhere;
}

:deep(.organigrama__tarjeta--secretaria),
:deep(.organigrama__tarjeta--sector) {
  font-weight: 700;
  background: var(--color-superficie-neutra);
}

:deep(.organigrama__tarjeta--coincide) {
  outline: 3px solid var(--color-enlace);
  outline-offset: 2px;
}
</style>
