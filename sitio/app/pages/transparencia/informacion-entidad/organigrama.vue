<script setup lang="ts">
/**
 * 1.2 Estructura orgánica — organigrama (diseño-01 §5.2, matriz fila 40).
 *
 * Publica la estructura de dependencias de forma legible: un organigrama
 * interactivo hecho de listas anidadas (accesible para lectores de pantalla) y
 * la misma información en una tabla con responsable, cargo, extensión y correo.
 */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { filtrarDependencias, type DependenciaPublica } from '~/utils/directorio'

const api = useClienteApi()
const { data: entidad, error } = await useAsyncData('organigrama-entidad', () =>
  api.leer<{ data?: { nombre?: string; dependencias?: DependenciaPublica[] } }>('/entidad', { timeout: 4000 }),
)

const dependencias = computed<DependenciaPublica[]>(() => entidad.value?.data?.dependencias ?? [])
// Un sector solo agrupa: no tiene responsable ni contacto que listar.
const tabla = computed(() => filtrarDependencias(dependencias.value.filter((d) => d.tipo !== 'sector'), ''))

useHead({ title: 'Organigrama · Transparencia · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Organigrama</h1>
    <p class="lead">
      Estructura orgánica de {{ entidad?.data?.nombre ?? 'la entidad' }}: sus dependencias, con su jerarquía,
      su responsable y sus canales de contacto.
    </p>

    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar el organigrama en este momento.</p>
    <p v-else-if="dependencias.length === 0" class="alert alert-info" role="status">
      La Entidad todavía no ha publicado su estructura orgánica.
    </p>

    <template v-else>
      <section aria-labelledby="titulo-organigrama-interactivo" class="my-4">
        <h2 id="titulo-organigrama-interactivo">Estructura de dependencias</h2>
        <p>
          Con la estructura del organigrama oficial de la Alcaldía. Abra cada rama, busque por nombre, responsable o
          cargo, y seleccione una dependencia para ver su vista propia.
        </p>
        <OrganigramaInteractivo :entidad="entidad?.data?.nombre ?? 'Entidad'" :dependencias="dependencias" />
      </section>

      <section aria-labelledby="titulo-tabla-dependencias" class="my-4">
        <h2 id="titulo-tabla-dependencias">Tabla de dependencias</h2>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <caption class="visually-hidden">Dependencias ordenadas por nombre</caption>
            <thead>
              <tr>
                <th scope="col">Dependencia</th>
                <th scope="col">Responsable</th>
                <th scope="col">Cargo</th>
                <th scope="col">Extensión</th>
                <th scope="col">Correo</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="fila in tabla" :key="fila.id">
                <th scope="row">{{ fila.nombre }}</th>
                <td :class="{ 'text-muted': !fila.responsable_nombre }">{{ fila.responsable_nombre ?? 'Sin publicar' }}</td>
                <td :class="{ 'text-muted': !fila.responsable_cargo }">{{ fila.responsable_cargo ?? 'Sin publicar' }}</td>
                <td :class="{ 'text-muted': !fila.extension }">{{ fila.extension ? `Ext. ${fila.extension}` : 'Sin publicar' }}</td>
                <td>
                  <a v-if="fila.correo" :href="`mailto:${fila.correo}`">{{ fila.correo }}</a>
                  <span v-else class="text-muted">Sin publicar</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <div class="d-flex flex-wrap gap-2 mt-4">
      <NuxtLink to="/transparencia/informacion-entidad/directorio-institucional" class="btn btn-outline-primary">Directorio institucional</NuxtLink>
      <NuxtLink to="/transparencia/transparencia-seccion-1" class="btn btn-outline-primary">Volver a Información de la Entidad</NuxtLink>
    </div>
  </div>
</template>
