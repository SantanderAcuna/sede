<script setup lang="ts">
/**
 * 1.4 Directorio institucional (diseño-01 §5.4, matriz filas 42-46).
 *
 * Reúne dónde, cuándo y por qué canal contactar a la entidad: los canales
 * generales (los mismos del pie de página), las sedes con su horario y las
 * dependencias con su responsable, extensión y correo, con un buscador.
 */
import { computed, ref } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import {
  agruparHorarios,
  filtrarDependencias,
  ordenarSedes,
  type DependenciaPublica,
  type SedePublica, telefonoDeDependencia } from '~/utils/directorio'

interface EntidadDirectorio {
  nombre?: string
  telefono?: string | null
  linea_gratuita?: string | null
  linea_anticorrupcion?: string | null
  correo_atencion?: string | null
  correo_notificaciones_judiciales?: string | null
  horario?: string | null
  sedes?: SedePublica[]
  dependencias?: DependenciaPublica[]
}

interface CanalContacto {
  etiqueta: string
  valor: string
  enlace: string
}

const api = useClienteApi()
const { data: respuesta, error } = await useAsyncData('directorio-institucional', () =>
  api.leer<{ data?: EntidadDirectorio }>('/entidad', { timeout: 4000 }),
)

const entidad = computed<EntidadDirectorio>(() => respuesta.value?.data ?? {})
const sedes = computed(() => ordenarSedes(entidad.value.sedes ?? []))
const busqueda = ref('')
const dependencias = computed(() => filtrarDependencias(entidad.value.dependencias ?? [], busqueda.value))

const telefonoDe = (fila: DependenciaPublica): string => telefonoDeDependencia(fila, entidad.value.telefono ?? '')

/**
 * Enlace `tel:` sin espacios ni signos, conservando el `+` del indicativo.
 */
function enlaceTelefono(numero: string): string
{
  return `tel:${numero.replace(/[^\d+]/g, '')}`
}

/**
 * Búsqueda de la dirección de la sede en Google Maps. Se enlaza en lugar de incrustar
 * el mapa (como hace monteria.gov.co) para no cargar terceros sin consentimiento; el
 * enlace pasa por el aviso de salida del sitio.
 */
function enlaceMapa(sede: SedePublica): string
{
  const lugar = [sede.direccion, sede.municipio, sede.departamento].filter(Boolean).join(', ')

  return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(lugar)}`
}

const canales = computed<CanalContacto[]>(() => {
  const datos = entidad.value
  const telefonos: Array<[string, string | null | undefined]> = [
    ['Conmutador', datos.telefono],
    ['Línea gratuita', datos.linea_gratuita],
    ['Línea anticorrupción', datos.linea_anticorrupcion],
  ]
  const correos: Array<[string, string | null | undefined]> = [
    ['Correo de atención', datos.correo_atencion],
    ['Notificaciones judiciales', datos.correo_notificaciones_judiciales],
  ]

  return [
    ...telefonos.flatMap(([etiqueta, valor]) => (valor ? [{ etiqueta, valor, enlace: enlaceTelefono(valor) }] : [])),
    ...correos.flatMap(([etiqueta, valor]) => (valor ? [{ etiqueta, valor, enlace: `mailto:${valor}` }] : [])),
  ]
})

useHead({ title: 'Directorio institucional · Transparencia · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Directorio institucional</h1>
    <p class="lead">
      Sedes, horarios, canales de contacto y dependencias de {{ entidad.nombre ?? 'la entidad' }}.
    </p>

    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar el directorio en este momento.</p>

    <section aria-labelledby="titulo-canales" class="my-4">
      <h2 id="titulo-canales">Canales de contacto de la entidad</h2>
      <dl v-if="canales.length > 0" class="row">
        <template v-for="canal in canales" :key="canal.etiqueta">
          <dt class="col-sm-4">{{ canal.etiqueta }}</dt>
          <dd class="col-sm-8"><a :href="canal.enlace">{{ canal.valor }}</a></dd>
        </template>
        <template v-if="entidad.horario">
          <dt class="col-sm-4">Horario general</dt>
          <dd class="col-sm-8">{{ entidad.horario }}</dd>
        </template>
      </dl>
      <p v-else class="text-muted">La Entidad todavía no ha publicado sus canales de contacto.</p>
      <p class="mb-0">
        <NuxtLink to="/mapa-del-sitio">Mapa del sitio</NuxtLink>
        · <NuxtLink to="/politicas">Políticas del sitio</NuxtLink>
      </p>
    </section>

    <section aria-labelledby="titulo-sedes" class="my-4">
      <h2 id="titulo-sedes">Sedes</h2>
      <p v-if="sedes.length === 0" class="text-muted">La Entidad todavía no ha publicado sus sedes.</p>
      <article v-for="sede in sedes" :key="sede.id" class="card mb-3">
        <div class="card-body">
          <h3 class="h5 text-uppercase">
            {{ sede.nombre ?? `Sede ${sede.municipio ?? ''}` }}
            <span v-if="sede.es_principal && !(sede.nombre ?? '').toLowerCase().includes('principal')" class="badge bg-primary ms-2">Sede principal</span>
          </h3>
          <address class="mb-2">
            {{ sede.direccion }}<span v-if="sede.municipio">, {{ sede.municipio }}</span><span v-if="sede.departamento">, {{ sede.departamento }}</span>
          </address>
          <dl class="mb-2">
            <div v-if="sede.telefono">
              <dt class="d-inline">Línea de atención:</dt>
              <dd class="d-inline ms-1"><a :href="enlaceTelefono(sede.telefono)">{{ sede.telefono }}</a></dd>
            </div>
            <div v-if="sede.correo">
              <dt class="d-inline">Correo:</dt>
              <dd class="d-inline ms-1"><a :href="`mailto:${sede.correo}`">{{ sede.correo }}</a></dd>
            </div>
          </dl>
          <table v-if="agruparHorarios(sede.horarios ?? []).length > 0" class="table table-sm w-auto caption-top mb-2">
            <caption>Horario de atención</caption>
            <thead>
              <tr><th scope="col">Días</th><th scope="col">Horario</th></tr>
            </thead>
            <tbody>
              <tr v-for="fila in agruparHorarios(sede.horarios ?? [])" :key="fila.dias">
                <th scope="row">{{ fila.dias }}</th>
                <td>{{ fila.horario }}</td>
              </tr>
            </tbody>
          </table>
          <a :href="enlaceMapa(sede)">Cómo llegar a {{ sede.nombre ?? 'la sede' }} (Google Maps)</a>
        </div>
      </article>
    </section>

    <section aria-labelledby="titulo-dependencias" class="my-4">
      <h2 id="titulo-dependencias">Dependencias</h2>
      <div class="mb-3 col-md-6">
        <label for="buscar-dependencia" class="form-label">Buscar dependencia</label>
        <input id="buscar-dependencia" v-model="busqueda" type="search" class="form-control" placeholder="Nombre de la dependencia o responsable">
      </div>
      <p class="visually-hidden" role="status" aria-live="polite">{{ dependencias.length }} dependencias encontradas</p>
      <div v-if="dependencias.length === 0" class="alert alert-secondary">No hay dependencias que coincidan con la búsqueda.</div>
      <div v-else class="table-responsive">
        <table class="table table-striped align-middle">
          <caption class="visually-hidden">Dependencias de la entidad</caption>
          <thead>
            <tr>
              <th scope="col">Dependencia</th>
              <th scope="col">Responsable</th>
              <th scope="col">Teléfono / Ext.</th>
              <th scope="col">Correo</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="fila in dependencias" :key="fila.id">
              <th scope="row">{{ fila.nombre }}</th>
              <td>
                <span v-if="fila.responsable_nombre">{{ fila.responsable_nombre }}<span v-if="fila.responsable_cargo"> — {{ fila.responsable_cargo }}</span></span>
                <span v-else class="text-muted">Sin publicar</span>
              </td>
              <td :class="{ 'text-muted': telefonoDe(fila) === '' }">{{ telefonoDe(fila) || 'Sin publicar' }}</td>
              <td>
                <a v-if="fila.correo" :href="`mailto:${fila.correo}`">{{ fila.correo }}</a>
                <span v-else class="text-muted">Sin publicar</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div class="d-flex flex-wrap gap-2 mt-4">
      <NuxtLink to="/transparencia/informacion-entidad/organigrama" class="btn btn-outline-primary">Organigrama</NuxtLink>
      <NuxtLink to="/transparencia/informacion-entidad/directorio-servidores" class="btn btn-outline-primary">Directorio de servidores públicos</NuxtLink>
      <NuxtLink to="/transparencia/transparencia-seccion-1" class="btn btn-outline-primary">Volver a Información de la Entidad</NuxtLink>
    </div>
  </div>
</template>
