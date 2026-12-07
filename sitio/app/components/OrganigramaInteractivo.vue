<script setup lang="ts">
/**
 * Organigrama de la Alcaldía con las filas y columnas del oficial
 * (santamarta.gov.co/organigrama): la Alcaldía; las oficinas de apoyo en dos
 * columnas a los lados del tronco; Secretaría General y de Hacienda con sus
 * unidades hacia fuera; el Nivel de Coordinación (una columna por sector) y, bajo
 * cada sector, el Nivel de Ejecución. Todo sale de las dependencias de la BD.
 */
import { computed, onMounted, provide, ref, useId } from 'vue'
import NodoOrganigrama from '~/components/NodoOrganigrama.vue'
import { arbolDependencias, type DependenciaPublica, type NodoDependencia } from '~/utils/directorio'
import { bandasDelOrganigrama, buscarEnArbol, columnasDeApoyo, superiorDeLasRepetidas } from '~/utils/organigrama'

const props = defineProps<{
  /** Nombre de la entidad, que encabeza el organigrama. */
  entidad: string
  /** Dependencias publicadas, en lista plana con `padre_id`. */
  dependencias: DependenciaPublica[]
}>()

const ESCALA_MINIMA = 0.5
const ESCALA_MAXIMA = 1.5
const PASO_ESCALA = 0.1

provide('superiores-repetidas', computed(() => superiorDeLasRepetidas(props.dependencias)))

const idBuscador = useId()
const texto = ref('')
const escala = ref(1)
const lienzo = ref<HTMLElement | null>(null)
const arbol = computed(() => arbolDependencias(props.dependencias))
const despacho = computed(() => arbol.value.find((nodo) => nodo.tipo === 'despacho') ?? null)
const bandas = computed(() => bandasDelOrganigrama(arbol.value))
const apoyo = computed(() => columnasDeApoyo(bandas.value.apoyo))
const centrales = computed(() => bandas.value.centrales.map((nodo, indice) => ({ nodo, lado: indice % 2 === 0 ? 'izquierda' : 'derecha' })))
const coincidencias = computed(() => buscarEnArbol(arbol.value, texto.value).coincidencias)
const anuncio = computed(() => {
  const buscado = texto.value.trim()
  const total = coincidencias.value.size

  if (buscado === '') {
    return ''
  } else if (total === 1) {
    return `1 dependencia coincide con «${buscado}».`
  } else if (total > 1) {
    return `${total} dependencias coinciden con «${buscado}».`
  } else {
    return `Ninguna dependencia coincide con «${buscado}».`
  }
})

/** Cambia el zoom dentro de los límites, redondeado a una centésima. */
function cambiarEscala(delta: number): void
{
  const siguiente = Math.round((escala.value + delta) * 100) / 100

  escala.value = Math.min(ESCALA_MAXIMA, Math.max(ESCALA_MINIMA, siguiente))
}

// En escritorio arranca ajustado al ancho, para ver el organigrama completo como el oficial.
onMounted(() => {
  const contenedor = lienzo.value

  if (contenedor && contenedor.clientWidth >= 768 && contenedor.scrollWidth > contenedor.clientWidth) {
    cambiarEscala(contenedor.clientWidth / contenedor.scrollWidth - 1)
  }
})
</script>

<template>
  <div class="organigrama">
    <div class="organigrama__herramientas">
      <div class="organigrama__buscador">
        <label :for="idBuscador" class="form-label">Buscar dependencia en el organigrama</label>
        <input :id="idBuscador" v-model="texto" type="search" class="form-control" placeholder="Nombre, responsable o cargo">
      </div>
      <div class="organigrama__zoom" role="group" aria-label="Tamaño del organigrama">
        <button type="button" class="btn btn-outline-primary btn-sm" data-accion="alejar" :disabled="escala <= ESCALA_MINIMA" @click="cambiarEscala(-PASO_ESCALA)">Alejar</button>
        <button type="button" class="btn btn-outline-primary btn-sm" data-accion="restablecer" @click="escala = 1">{{ Math.round(escala * 100) }} %</button>
        <button type="button" class="btn btn-outline-primary btn-sm" data-accion="acercar" :disabled="escala >= ESCALA_MAXIMA" @click="cambiarEscala(PASO_ESCALA)">Acercar</button>
      </div>
    </div>

    <p role="status" class="organigrama__anuncio">{{ anuncio }}</p>

    <div ref="lienzo" class="organigrama__lienzo" tabindex="0" role="region" aria-label="Organigrama de la entidad; se desplaza con las flechas">
      <div class="organigrama__escena" :style="{ zoom: escala }">
        <p class="organigrama__banda organigrama__banda--entidad">
          <NuxtLink v-if="despacho" :to="`/dependencias/${despacho.uuid}`">{{ entidad }}</NuxtLink>
          <span v-else>{{ entidad }}</span>
        </p>

        <div class="organigrama__tronco">
          <div class="organigrama__apoyo">
            <ul v-for="(columna, lado) in apoyo" :key="lado" class="organigrama__lista" :class="`organigrama__lista--${lado}`" :data-apoyo="lado" :aria-label="`Oficinas de apoyo, columna ${lado}`">
              <li v-for="nodo in columna" :key="nodo.id"><NodoOrganigrama :nodo="nodo" :coincidencias="coincidencias" /></li>
            </ul>
          </div>

          <ul class="organigrama__centrales" aria-label="Secretarías centrales">
            <li v-for="{ nodo, lado } in centrales" :key="nodo.id" class="organigrama__central" :class="`organigrama__central--${lado}`">
              <NodoOrganigrama :nodo="nodo" :coincidencias="coincidencias" />
              <ul class="organigrama__lista">
                <li v-for="unidad in nodo.hijas" :key="unidad.id"><NodoOrganigrama :nodo="unidad" :coincidencias="coincidencias" /></li>
              </ul>
            </li>
          </ul>
        </div>

        <template v-if="bandas.sectores.length > 0">
          <h3 class="organigrama__banda">Nivel de Coordinación</h3>
          <ul class="organigrama__columnas organigrama__columnas--sectores">
            <li v-for="sector in bandas.sectores" :key="sector.id"><NodoOrganigrama :nodo="sector" :coincidencias="coincidencias" /></li>
          </ul>

          <h3 class="organigrama__banda">Nivel de Ejecución</h3>
          <ul class="organigrama__columnas">
            <li v-for="sector in bandas.sectores" :key="sector.id" :data-columna="sector.id" class="organigrama__columna">
              <span class="visually-hidden">{{ sector.nombre }}</span>
              <ul class="organigrama__cadena">
                <template v-for="secretaria in sector.hijas" :key="secretaria.id">
                  <li><NodoOrganigrama :nodo="secretaria" :coincidencias="coincidencias" /></li>
                  <li v-for="unidad in secretaria.hijas" :key="unidad.id"><NodoOrganigrama :nodo="unidad" :coincidencias="coincidencias" /></li>
                </template>
              </ul>
            </li>
          </ul>
        </template>
      </div>
    </div>
  </div>
</template>

<style scoped>
.organigrama__herramientas {
  margin-block-end: var(--espacio-2);
  display: flex;
  flex-wrap: wrap;
  gap: var(--espacio-3);
  align-items: flex-end;
}

.organigrama__buscador {
  min-width: 16rem;
  flex: 1 1 18rem;
}

.organigrama__zoom {
  display: flex;
  gap: var(--espacio-2);
}

.organigrama__anuncio {
  min-height: 1.5rem;
  color: var(--color-texto);
}

.organigrama__lienzo {
  border: 1px solid var(--govcolor-silver);
  border-radius: var(--radio-md);
  padding: var(--espacio-4);
  overflow: auto;
  background: var(--govcolor-white);
}

.organigrama__lienzo:focus-visible {
  outline: 3px solid var(--color-enlace);
  outline-offset: 2px;
}

.organigrama__escena {
  min-width: 90rem;
  font-size: 0.875rem;
  text-align: center;
}

.organigrama ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

.organigrama__banda {
  margin: var(--espacio-5) auto var(--espacio-4);
  border-radius: 2rem;
  max-width: 24rem;
  padding: var(--espacio-3) var(--espacio-5);
  font-size: 1.125rem;
  font-weight: 700;
  color: var(--color-texto-sobre-entidad-profunda);
  background: var(--color-superficie-entidad-profunda);
}

.organigrama__banda--entidad {
  margin-block-start: 0;
  max-width: 36rem;
  font-size: 1.5rem;
}

.organigrama__banda a {
  color: inherit;
}

/* Tronco central discontinuo, del que cuelgan las oficinas de apoyo. */
.organigrama__tronco {
  position: relative;
}

.organigrama__tronco::before {
  border-inline-start: 2px dashed var(--color-enlace);
  position: absolute;
  inset-block: 0;
  inset-inline-start: 50%;
  content: '';
}

.organigrama__apoyo,
.organigrama__centrales {
  display: grid;
  grid-template-columns: 1fr 1fr;
  column-gap: 4rem;
  align-items: start;
}

.organigrama__lista {
  display: grid;
  gap: var(--espacio-1);
  align-content: start;
}

.organigrama__lista--izquierda > li,
.organigrama__lista--derecha > li {
  position: relative;
}

.organigrama__lista--izquierda > li::after,
.organigrama__lista--derecha > li::before {
  border-block-start: 2px dashed var(--color-enlace);
  width: 2rem;
  position: absolute;
  inset-block-start: 50%;
  content: '';
}

.organigrama__lista--izquierda > li::after {
  inset-inline-start: 100%;
}

.organigrama__lista--derecha > li::before {
  inset-inline-end: 100%;
}

.organigrama__centrales {
  margin-block-start: var(--espacio-6) !important;
}

.organigrama__central {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--espacio-3);
  align-items: center;
}

.organigrama__central--izquierda > :first-child {
  order: 2;
}

.organigrama__columnas {
  display: grid;
  grid-template-columns: repeat(9, minmax(0, 1fr));
  gap: var(--espacio-3);
  align-items: start;
}

.organigrama__columnas--sectores {
  align-items: stretch;
}

.organigrama__columnas--sectores :deep(.organigrama__caja) {
  height: 100%;
}

.organigrama__cadena {
  display: grid;
  gap: var(--espacio-5);
}

.organigrama__cadena > li {
  position: relative;
}

.organigrama__cadena > li + li::before {
  position: absolute;
  inset-block-end: 100%;
  inset-inline: 0;
  line-height: var(--espacio-5);
  color: var(--color-superficie-entidad);
  content: '▼' / '';
}

.organigrama :deep(.organigrama__caja) {
  border-radius: 1.25rem;
  min-height: var(--objetivo-tactil);
  padding: var(--espacio-1) var(--espacio-3);
  display: flex;
  justify-content: center;
  align-items: center;
  overflow-wrap: anywhere;
  background: var(--color-superficie-neutra);
}

.organigrama :deep(.organigrama__caja a) {
  color: inherit;
}

.organigrama :deep(.organigrama__caja--secretaria),
.organigrama__central :deep(.organigrama__caja) {
  font-weight: 700;
  color: var(--color-texto-sobre-entidad);
  background: var(--color-superficie-entidad);
}

.organigrama :deep(.organigrama__caja--sector) {
  font-weight: 700;
  text-transform: uppercase;
  color: var(--color-texto-fuerte);
  background: var(--govcolor-vis-vis);
}

.organigrama :deep(.organigrama__caja--coincide) {
  outline: 3px solid var(--govcolor-golden-brown);
}

/* En pantallas angostas las columnas se apilan en el mismo orden de niveles. */
@media (max-width: 767.98px) {
  .organigrama__zoom {
    display: none;
  }

  .organigrama__escena {
    min-width: 0;
    zoom: 1 !important;
  }

  .organigrama__apoyo,
  .organigrama__centrales,
  .organigrama__central,
  .organigrama__columnas {
    grid-template-columns: minmax(0, 1fr);
    gap: var(--espacio-3);
  }

  .organigrama__central--izquierda > :first-child {
    order: 0;
  }

  .organigrama__columnas--sectores {
    display: none;
  }

  .organigrama__columna > .visually-hidden {
    margin: 0 0 var(--espacio-2) !important;
    border-radius: 1.25rem;
    height: auto !important;
    width: auto !important;
    padding: var(--espacio-2) !important;
    position: static !important;
    display: block;
    overflow: visible !important;
    clip: auto !important;
    white-space: normal !important;
    font-weight: 700;
    background: var(--govcolor-vis-vis);
  }

  .organigrama__tronco::before,
  .organigrama__lista > li::before,
  .organigrama__lista > li::after {
    display: none;
  }

  .organigrama__cadena > li + li::before {
    content: '▼' / '';
  }
}
</style>
