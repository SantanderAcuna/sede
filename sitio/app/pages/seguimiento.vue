<script setup lang="ts">
/**
 * Seguimiento de una solicitud por su código (matriz ITA, fila 255).
 *
 * La consulta va a `GET /pqrsd/seguimiento/{codigo}`, que devuelve solo radicado,
 * tipo, estado, fechas y actuaciones: nunca datos de quien la presentó. Un código
 * que no existe y uno mal escrito reciben el mismo mensaje, para que la página no
 * sirva para averiguar qué códigos son válidos.
 */
import { ApiNoEncontrada } from '~/utils/cliente-api'
import { etiquetaDeEstado, etiquetaDeTipo, leerSeguimiento, type Seguimiento } from '~/utils/pqrsd'

useHead({ title: 'Seguimiento de una solicitud · Sede Electrónica' })

const api = useClienteApi()

/** Lo que pasó con la última consulta. */
type ResultadoDeConsulta =
  | { kind: 'encontrada'; seguimiento: Seguimiento }
  | { kind: 'no_encontrada' }
  | { kind: 'no_disponible' }
  | { kind: 'vacia' }

const codigo = ref('')
const consultando = ref(false)
const resultado = ref<ResultadoDeConsulta | null>(null)

/** Fecha legible en español de Colombia; el ISO del servidor si no se puede leer. */
function fechaLegible(iso: string): string {
  const fecha = new Date(iso)
  return Number.isNaN(fecha.getTime())
    ? iso
    : new Intl.DateTimeFormat('es-CO', { dateStyle: 'long', timeStyle: 'short' }).format(fecha)
}

/** Consulta el estado; cada desenlace deja su mensaje en la región de estado. */
async function consultar(): Promise<void> {
  const limpio = codigo.value.trim()
  if (limpio === '') {
    resultado.value = { kind: 'vacia' }
    return
  }
  if (consultando.value) {
    return
  }

  consultando.value = true
  try {
    const respuesta = await api.leer<unknown>(`/pqrsd/seguimiento/${encodeURIComponent(limpio)}`)
    const seguimiento = leerSeguimiento(respuesta)
    resultado.value = seguimiento === null ? { kind: 'no_disponible' } : { kind: 'encontrada', seguimiento }
  } catch (fallo: unknown) {
    resultado.value = fallo instanceof ApiNoEncontrada ? { kind: 'no_encontrada' } : { kind: 'no_disponible' }
  } finally {
    consultando.value = false
  }
}
</script>

<template>
  <div class="container py-5">
    <div class="row">
      <div class="col-lg-8">
        <h1>Seguimiento de una solicitud</h1>

        <p class="lead">
          Consulte el estado de una solicitud radicada en esta sede con el código de seguimiento que
          recibió al radicarla.
        </p>

        <form class="formulario-seguimiento" novalidate @submit.prevent="consultar">
          <label class="form-label" for="codigoSeguimiento">Código de seguimiento</label>
          <p id="ayuda-codigo" class="texto-ayuda">
            Ejemplo: ABCDE-FGHJK-LMNPQ-RSTUV. Puede escribirlo con o sin guiones.
          </p>
          <input
            id="codigoSeguimiento"
            v-model="codigo"
            class="form-control"
            type="text"
            autocomplete="off"
            spellcheck="false"
            aria-describedby="ayuda-codigo"
          />
          <button class="btn-govco fill-btn-govco mt-3" type="submit" :aria-busy="consultando ? 'true' : 'false'">
            {{ consultando ? 'Consultando…' : 'Consultar' }}
          </button>
        </form>

        <!-- Región de estado: anuncia el resultado sin quitarle el foco al formulario. -->
        <div class="resultado-seguimiento" role="status">
          <template v-if="resultado?.kind === 'encontrada'">
            <h2 class="h4">Solicitud {{ resultado.seguimiento.radicado }}</h2>
            <dl>
              <dt>Estado</dt>
              <dd>{{ etiquetaDeEstado(resultado.seguimiento.estado) }}</dd>
              <dt>Tipo</dt>
              <dd>{{ etiquetaDeTipo(resultado.seguimiento.tipo) }}</dd>
              <dt>Fecha de radicación</dt>
              <dd>{{ fechaLegible(resultado.seguimiento.fechaRadicacion) }}</dd>
            </dl>
            <h3 class="h5">Actuaciones</h3>
            <ol>
              <li v-for="(evento, indice) in resultado.seguimiento.eventos" :key="indice">
                {{ etiquetaDeEstado(evento.estado) }}: {{ fechaLegible(evento.fecha) }}
              </li>
            </ol>
          </template>
          <p v-else-if="resultado?.kind === 'no_encontrada'">
            No encontramos una solicitud con ese código. Revise que esté completo y bien escrito.
          </p>
          <p v-else-if="resultado?.kind === 'vacia'">Escriba el código de seguimiento para consultar.</p>
          <p v-else-if="resultado?.kind === 'no_disponible'">
            La consulta no está disponible en este momento. Inténtelo de nuevo en unos minutos o use los
            <NuxtLink to="/atencion">canales de atención</NuxtLink>.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.resultado-seguimiento {
  margin-top: 2rem;
}
</style>
