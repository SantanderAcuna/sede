<script setup lang="ts">
/**
 * Dependencias de la entidad, con su jerarquía y sus funciones.
 *
 * Publica lo que la Entidad administra en el panel: la estructura orgánica, la
 * dependencia de la que depende cada una, sus funciones, su responsable y sus
 * canales de contacto. Es la misma fuente que usa el formulario de petición.
 */
interface DependenciaApi {
  id: number
  nombre: string
  codigo?: string | null
  nivel_jerarquia: number
  padre_id: number | null
  correo?: string | null
  extension?: string | null
  funciones?: string | null
  responsable_nombre?: string | null
  responsable_cargo?: string | null
}

interface EntidadApi {
  nombre?: string
  dependencias?: DependenciaApi[]
}

const api = useClienteApi()
const { data: entidad } = await useAsyncData('entidad-dependencias', () =>
  api.leer<{ data?: EntidadApi }>('/entidad'),
)

const dependencias = computed<DependenciaApi[]>(() => entidad.value?.data?.dependencias ?? [])
const raices = computed(() => dependencias.value.filter((d) => d.padre_id === null))
const hijas = computed(() => dependencias.value.filter((d) => d.padre_id !== null))

function hijasDe(padreId: number): DependenciaApi[] {
  return hijas.value.filter((d) => d.padre_id === padreId).sort((a, b) => a.nombre.localeCompare(b.nombre))
}

function funciones(dependencia: DependenciaApi): string[] {
  return (dependencia.funciones ?? '')
    .split(/\r?\n|•/)
    .map((linea) => linea.trim())
    .filter((linea) => linea.length > 0)
}

useHead({ title: 'Dependencias de la entidad · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Dependencias de la entidad</h1>
    <p class="lead">
      Estructura orgánica de {{ entidad?.data?.nombre ?? 'la entidad' }}. Cada dependencia publica sus
      funciones y sus canales de contacto.
    </p>

    <p v-if="dependencias.length === 0" class="alert alert-info">
      La Entidad todavía no ha publicado sus dependencias.
    </p>

    <section v-for="dependencia in raices" :key="dependencia.id" class="mb-5">
      <h2 class="h3">{{ dependencia.nombre }}</h2>
      <p v-if="dependencia.responsable_nombre" class="text-muted">
        Responsable: {{ dependencia.responsable_nombre }}
        <span v-if="dependencia.responsable_cargo"> · {{ dependencia.responsable_cargo }}</span>
      </p>

      <ul v-if="funciones(dependencia).length > 0" class="list-group mb-3">
        <li v-for="(funcion, indice) in funciones(dependencia)" :key="indice" class="list-group-item">
          {{ funcion }}
        </li>
      </ul>

      <p v-if="dependencia.correo || dependencia.extension" class="mb-3">
        <span v-if="dependencia.correo">
          Correo: <a :href="`mailto:${dependencia.correo}`">{{ dependencia.correo }}</a>
        </span>
        <span v-if="dependencia.extension" class="ms-3">Extensión: {{ dependencia.extension }}</span>
      </p>

      <div v-if="hijasDe(dependencia.id).length > 0" class="ms-4">
        <h3 class="h5">Dependencias adscritas</h3>
        <div v-for="hija in hijasDe(dependencia.id)" :key="hija.id" class="card mb-3">
          <div class="card-body">
            <h4 class="h6 mb-2">{{ hija.nombre }}</h4>
            <p v-if="hija.responsable_nombre" class="text-muted mb-2">
              Responsable: {{ hija.responsable_nombre }}
              <span v-if="hija.responsable_cargo"> · {{ hija.responsable_cargo }}</span>
            </p>
            <ul v-if="funciones(hija).length > 0" class="list-group list-group-flush mb-2">
              <li v-for="(funcion, indice) in funciones(hija)" :key="indice" class="list-group-item px-0">
                {{ funcion }}
              </li>
            </ul>
            <p v-if="hija.correo || hija.extension" class="mb-0">
              <span v-if="hija.correo">
                Correo: <a :href="`mailto:${hija.correo}`">{{ hija.correo }}</a>
              </span>
              <span v-if="hija.extension" class="ms-3">Extensión: {{ hija.extension }}</span>
            </p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
