<script setup lang="ts">
/**
 * Organigrama interactivo de la entidad, dibujado con las dependencias de la BD.
 *
 * Sigue la técnica de vue3-org-chart —nodos recursivos, conectores hechos solo con
 * CSS, ramas que se abren y cierran, expandir y contraer todo, zoom— sin añadir la
 * dependencia: esa librería no trae ARIA, exige una sola raíz y depende de
 * `panzoom`. Aquí la raíz es la entidad, las ramas son botones con `aria-expanded`
 * y el desplazamiento es el nativo del navegador, que ya funciona con teclado.
 */
import { computed, onMounted, ref, useId, watch } from 'vue'
import NodoOrganigrama from '~/components/NodoOrganigrama.vue'
import { arbolDependencias, type DependenciaPublica } from '~/utils/directorio'
import { buscarEnArbol, idsConRamas } from '~/utils/organigrama'

const props = defineProps<{
  /** Nombre de la entidad, que encabeza el organigrama. */
  entidad: string
  /** Dependencias publicadas, en lista plana con `padre_id`. */
  dependencias: DependenciaPublica[]
}>()

const ESCALA_MINIMA = 0.5
const ESCALA_MAXIMA = 1.5
const PASO_ESCALA = 0.1

const idBuscador = useId()
const arbol = computed(() => arbolDependencias(props.dependencias))
const abiertos = ref<Set<number>>(new Set())
const texto = ref('')
const escala = ref(1)
const busqueda = computed(() => buscarEnArbol(arbol.value, texto.value))
const lienzo = ref<HTMLElement | null>(null)

// Como d3-org-chart, el organigrama arranca centrado en la entidad: con muchas ramas,
// la raíz queda fuera de la vista y la persona no sabe dónde empieza.
onMounted(() => {
  const contenedor = lienzo.value
  const raiz = contenedor?.querySelector<HTMLElement>('.organigrama__raiz')

  if (contenedor && raiz && contenedor.scrollWidth > contenedor.clientWidth) {
    const caja = contenedor.getBoundingClientRect()
    const tarjeta = raiz.getBoundingClientRect()

    contenedor.scrollLeft += tarjeta.left + tarjeta.width / 2 - (caja.left + caja.width / 2)
  }
})

watch(busqueda, (resultado) => {
  abiertos.value = new Set([...abiertos.value, ...resultado.abrir])
})

const anuncio = computed(() => {
  const buscado = texto.value.trim()
  const total = busqueda.value.coincidencias.size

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

/**
 * Abre la rama si está cerrada y la cierra si está abierta.
 */
function alternar(id: number): void
{
  const siguiente = new Set(abiertos.value)

  if (siguiente.has(id)) {
    siguiente.delete(id)
  } else {
    siguiente.add(id)
  }

  abiertos.value = siguiente
}

/**
 * Cambia el zoom dentro de los límites, redondeado a una décima.
 */
function cambiarEscala(delta: number): void
{
  const siguiente = Math.round((escala.value + delta) * 10) / 10

  escala.value = Math.min(ESCALA_MAXIMA, Math.max(ESCALA_MINIMA, siguiente))
}
</script>

<template>
  <div class="organigrama">
    <div class="organigrama__herramientas">
      <div class="organigrama__buscador">
        <label :for="idBuscador" class="form-label">Buscar dependencia en el organigrama</label>
        <input :id="idBuscador" v-model="texto" type="search" class="form-control" placeholder="Nombre, responsable o cargo">
      </div>
      <div class="organigrama__acciones">
        <button type="button" class="btn btn-outline-primary btn-sm" data-accion="expandir" @click="abiertos = idsConRamas(arbol)">Expandir todo</button>
        <button type="button" class="btn btn-outline-primary btn-sm" data-accion="contraer" @click="abiertos = new Set()">Contraer todo</button>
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
        <ul class="organigrama__nivel organigrama__nivel--raiz">
          <li class="organigrama__nodo">
            <div class="organigrama__tarjeta organigrama__raiz">{{ entidad }}</div>
            <ul v-if="arbol.length > 0" class="organigrama__nivel">
              <NodoOrganigrama v-for="nodo in arbol" :key="nodo.id" :nodo="nodo" :abiertos="abiertos" :coincidencias="busqueda.coincidencias" @alternar="alternar" />
            </ul>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<style scoped>
.organigrama {
  --organigrama-linea: var(--govcolor-silver, #b9b9b9);
  --organigrama-separacion: 1.25rem;
}

.organigrama__herramientas {
  margin-block-end: 0.5rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: flex-end;
}

.organigrama__buscador {
  min-width: 16rem;
  flex: 1 1 18rem;
}

.organigrama__acciones,
.organigrama__zoom {
  display: flex;
  gap: 0.5rem;
}

.organigrama__anuncio {
  min-height: 1.5rem;
  color: var(--govcolor-matterhorn, #4c4c4c);
}

.organigrama__lienzo {
  border: 1px solid var(--govcolor-silver, #b9b9b9);
  border-radius: 0.5rem;
  max-height: 75vh;
  padding: 1.5rem 1rem;
  overflow: auto;
  background: var(--govcolor-white-smoke, #f4f4f4);
}

.organigrama__lienzo:focus-visible {
  outline: 3px solid var(--govcolor-cobalt, #0943b5);
  outline-offset: 2px;
}

/* `inline-block` toma el ancho del contenido: con un ancho fijo, el centrado empujaba las
   primeras dependencias a la izquierda del lienzo, donde el desplazamiento no llega. */
.organigrama__escena {
  min-width: 100%;
  display: inline-block;
}

/* Conectores: la técnica de vue3-org-chart y del árbol CSS clásico, con propiedades lógicas.
   Cada nivel es una tabla y cada nodo una celda: a diferencia de flexbox anidado, la tabla
   crece hasta el ancho de sus ramas, así que ninguna queda fuera del área desplazable. */
.organigrama :deep(.organigrama__nivel) {
  margin: 0 auto;
  padding: var(--organigrama-separacion) 0 0;
  position: relative;
  display: table;
  list-style: none;
}

.organigrama :deep(.organigrama__nivel--raiz) {
  padding-block-start: 0;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel)::before {
  border-inline-start: 2px solid var(--organigrama-linea);
  height: var(--organigrama-separacion);
  position: absolute;
  inset-block-start: 0;
  inset-inline-start: 50%;
  content: '';
}

.organigrama :deep(.organigrama__nodo) {
  padding: var(--organigrama-separacion) 0.5rem 0;
  position: relative;
  display: table-cell;
  vertical-align: top;
}

.organigrama :deep(.organigrama__nivel--raiz > .organigrama__nodo) {
  padding-block-start: 0;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo)::before,
.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo)::after {
  border-block-start: 2px solid var(--organigrama-linea);
  height: var(--organigrama-separacion);
  width: 50%;
  position: absolute;
  inset-block-start: 0;
  inset-inline-end: 50%;
  content: '';
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo)::after {
  border-inline-start: 2px solid var(--organigrama-linea);
  inset-inline-start: 50%;
  inset-inline-end: auto;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:only-child)::before {
  display: none;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:only-child)::after {
  border-block-start: 0;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:first-child)::before,
.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:last-child)::after {
  border-block-start: 0;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:last-child:not(:only-child))::before {
  border-inline-end: 2px solid var(--organigrama-linea);
  border-start-end-radius: 0.375rem;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:first-child:not(:only-child))::after {
  border-start-start-radius: 0.375rem;
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:first-child:not(:only-child))::after,
.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:last-child:not(:only-child))::before {
  border-block-start: 2px solid var(--organigrama-linea);
}

.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:last-child:not(:only-child))::after,
.organigrama :deep(.organigrama__nivel .organigrama__nivel > .organigrama__nodo:first-child:not(:only-child))::before {
  border: 0;
}

.organigrama :deep(.organigrama__tarjeta) {
  margin-inline: auto;
  border: 1px solid var(--govcolor-silver, #b9b9b9);
  border-block-start: 4px solid var(--govcolor-cobalt, #0943b5);
  border-radius: 0.5rem;
  width: 13rem;
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  align-items: center;
  font-size: 0.9375rem;
  text-align: center;
  background: var(--govcolor-white, #ffffff);
}

.organigrama :deep(.organigrama__raiz) {
  font-weight: 700;
  color: var(--govcolor-white, #ffffff);
  background: var(--govcolor-cobalt, #0943b5);
}

.organigrama :deep(.organigrama__tarjeta--coincide) {
  outline: 3px solid var(--govcolor-golden-brown, #9d7700);
  background: var(--govcolor-vis-vis, #fee697);
}

.organigrama :deep(.organigrama__nombre) {
  font-weight: 600;
}

.organigrama :deep(.organigrama__responsable) {
  font-size: 0.875rem;
  color: var(--govcolor-matterhorn, #4c4c4c);
}

.organigrama :deep(.organigrama__alternar) {
  margin-block-start: 0.25rem;
  border: 1px solid var(--govcolor-cobalt, #0943b5);
  border-radius: 1rem;
  min-height: 2rem;
  min-width: 3rem;
  padding: 0 0.75rem;
  font-weight: 600;
  color: var(--govcolor-cobalt, #0943b5);
  background: var(--govcolor-white, #ffffff);
  cursor: pointer;
}

.organigrama :deep(.organigrama__alternar:focus-visible) {
  outline: 3px solid var(--govcolor-cobalt, #0943b5);
  outline-offset: 2px;
}

/* En pantallas angostas el organigrama se lee como árbol vertical con sangría. */
@media (max-width: 767.98px) {
  .organigrama__zoom {
    display: none;
  }

  .organigrama__escena {
    display: block;
    zoom: 1 !important;
  }

  .organigrama :deep(.organigrama__nivel) {
    padding-block-start: 0.5rem;
    padding-inline-start: 1rem;
    display: block;
    border-inline-start: 2px solid var(--organigrama-linea);
  }

  .organigrama :deep(.organigrama__nivel--raiz) {
    padding-inline-start: 0;
    border-inline-start: 0;
  }

  .organigrama :deep(.organigrama__nodo) {
    padding: 0.5rem 0 0;
    display: block;
  }

  .organigrama :deep(.organigrama__nivel .organigrama__nivel)::before,
  .organigrama :deep(.organigrama__nodo)::before,
  .organigrama :deep(.organigrama__nodo)::after {
    display: none;
  }

  .organigrama :deep(.organigrama__tarjeta) {
    margin-inline: 0;
    width: auto;
    align-items: flex-start;
    text-align: start;
  }
}
</style>
