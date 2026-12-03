<script setup lang="ts">
/**
 * Vista propia de una dependencia: responsable, misión, visión, funciones,
 * secciones publicadas, contactos y su lugar en la estructura. Todo llega de
 * `GET /dependencias/{uuid}`; un apartado sin datos no se muestra.
 */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { useFichaPrecargada, leerFicha } from '~/composables/useFichaPrecargada'
import { fichaDeRuta } from '~/utils/miga'
import { arbolDependencias, listaDeFunciones, type DependenciaPublica, type NodoDependencia } from '~/utils/directorio'
import AvatarFuncionario from '~/components/AvatarFuncionario.vue'
import OrganigramaDeDependencia from '~/components/OrganigramaDeDependencia.vue'
import { contactosPorTipo, pesoLegible, type FichaDeDependencia } from '~/utils/dependencia'

const api = useClienteApi()
const uuid = String(useRoute().params.uuid ?? '')
const precargada = useFichaPrecargada()
const ficha = fichaDeRuta(useRoute().path)

const { data, status, error } = await useAsyncData<{ data: FichaDeDependencia } | null>(
  `dependencia-${uuid}`,
  async () => precargada.value?.clave === `dependencia-${uuid}`
    ? (precargada.value.respuesta as { data: FichaDeDependencia } | null)
    : ficha ? await leerFicha<{ data: FichaDeDependencia }>(api, ficha) : null,
)

const dependencia = computed(() => data.value?.data ?? null)

if (!error.value && status.value === 'success' && dependencia.value === null) {
  throw createError({ statusCode: 404, statusMessage: 'Not Found', fatal: true })
}

const { data: listado } = await useAsyncData('dependencia-estructura', () =>
  api.leer<{ data?: DependenciaPublica[] }>('/dependencias', { query: { per_page: 100 }, timeout: 4000 }),
)

/** Busca en el árbol la unidad de esta ficha, para dibujar su rama. */
function buscarNodo(nodos: NodoDependencia[]): NodoDependencia | null
{
  for (const nodo of nodos) {
    const hallado = nodo.uuid === uuid ? nodo : buscarNodo(nodo.hijas)

    if (hallado !== null) {
      return hallado
    }
  }

  return null
}

const rama = computed(() => buscarNodo(arbolDependencias(listado.value?.data ?? [])))
const funciones = computed(() => listaDeFunciones(dependencia.value?.funciones))
const contactos = computed(() => contactosPorTipo(dependencia.value?.contactos ?? []))
const sinTelefono = computed(() => contactos.value.every((grupo) => grupo.codigo !== 'telefono'))

useHead({ title: () => `${dependencia.value?.nombre ?? 'Dependencia'} · Sede Electrónica` })
</script>

<template>
  <div class="container py-5">
    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar la dependencia en este momento.</p>

    <article v-else-if="dependencia">
      <img :src="dependencia.imagen_url ?? '/logo-entidad.png'" alt="" width="240" height="135" class="d-block mb-3">
      <p v-if="dependencia.tipo_etiqueta" class="badge etiqueta-neutra">{{ dependencia.tipo_etiqueta }}</p>
      <h1>{{ dependencia.nombre }}</h1>
      <p v-if="dependencia.ruta.length > 0" data-ruta>
        Depende de
        <span v-for="(superior, indice) in dependencia.ruta" :key="superior.uuid">
          <span v-if="indice > 0" aria-hidden="true"> › </span>
          <NuxtLink v-if="superior.tipo !== 'sector'" :to="`/dependencias/${superior.uuid}`">{{ superior.nombre }}</NuxtLink>
          <span v-else>{{ superior.nombre }}</span>
        </span>
      </p>

      <p v-if="dependencia.responsable_nombre" data-responsable class="d-flex align-items-center gap-3">
        <AvatarFuncionario :foto-url="dependencia.responsable_foto_url" />
        <span><strong>{{ dependencia.responsable_nombre }}</strong><span v-if="dependencia.responsable_cargo"> — {{ dependencia.responsable_cargo }}</span>
        · <NuxtLink :to="`/dependencias/${uuid}/responsable`">Ver perfil</NuxtLink></span>
      </p>

      <section v-if="dependencia.mision" aria-labelledby="titulo-mision">
        <h2 id="titulo-mision" class="h4">Misión</h2>
        <p>{{ dependencia.mision }}</p>
      </section>
      <section v-if="dependencia.vision" aria-labelledby="titulo-vision">
        <h2 id="titulo-vision" class="h4">Visión</h2>
        <p>{{ dependencia.vision }}</p>
      </section>
      <section v-if="funciones.length > 0" aria-labelledby="titulo-funciones">
        <h2 id="titulo-funciones" class="h4">Funciones</h2>
        <ul>
          <li v-for="(funcion, indice) in funciones" :key="indice">{{ funcion }}</li>
        </ul>
      </section>
      <section v-for="(seccion, indice) in dependencia.secciones" :key="indice" :aria-labelledby="`titulo-seccion-${indice}`">
        <h2 :id="`titulo-seccion-${indice}`" class="h4">{{ seccion.titulo }}</h2>
        <p v-for="(parrafo, n) in seccion.parrafos" :key="n">{{ parrafo }}</p>
      </section>

      <section aria-labelledby="titulo-contacto">
        <h2 id="titulo-contacto" class="h4">Contacto</h2>
        <dl>
          <template v-if="dependencia.correo">
            <dt>Correo</dt>
            <dd><a :href="`mailto:${dependencia.correo}`">{{ dependencia.correo }}</a></dd>
          </template>
          <template v-for="grupo in contactos" :key="grupo.codigo">
            <dt>{{ grupo.nombre }}</dt>
            <dd v-for="valor in grupo.valores" :key="valor">{{ valor }}</dd>
          </template>
          <template v-if="sinTelefono && dependencia.telefono_entidad">
            <dt>Conmutador de la Alcaldía</dt>
            <dd>{{ dependencia.telefono_entidad }}<span v-if="dependencia.extension"> · Ext. {{ dependencia.extension }}</span></dd>
          </template>
        </dl>
      </section>

      <section v-if="dependencia.organigrama" aria-labelledby="titulo-organigrama-procedimientos">
        <h2 id="titulo-organigrama-procedimientos" class="h4">Organigrama de procedimientos</h2>
        <figure class="organigrama-procedimientos">
          <img :src="dependencia.organigrama.url" :alt="dependencia.organigrama.alt" :aria-describedby="dependencia.organigrama.descripcion ? 'descripcion-organigrama' : undefined" class="img-fluid" loading="lazy">
          <p v-if="dependencia.organigrama.descripcion" id="descripcion-organigrama" class="organigrama-descripcion">{{ dependencia.organigrama.descripcion }}</p>
          <figcaption>
            <a :href="dependencia.organigrama.url" target="_blank" rel="noopener">Abrir el organigrama en tamaño completo ({{ dependencia.organigrama.formato }}, {{ pesoLegible(dependencia.organigrama.bytes) }})<span class="visually-hidden"> (se abre en una pestaña nueva)</span></a>
          </figcaption>
        </figure>
      </section>

      <section v-if="rama && rama.hijas.length > 0" aria-labelledby="titulo-organigrama-propio">
        <h2 id="titulo-organigrama-propio" class="h4">Organigrama</h2>
        <OrganigramaDeDependencia :nodo="rama" />
      </section>

      <p v-if="dependencia.fuente_url">
        <a :href="dependencia.fuente_url" rel="noopener external">Fuente: página oficial de la Alcaldía</a>
      </p>
      <p>
        <NuxtLink to="/dependencias">Todas las dependencias</NuxtLink>
        · <NuxtLink to="/transparencia/informacion-entidad/organigrama">Organigrama</NuxtLink>
      </p>
    </article>
  </div>
</template>

<style scoped>
.organigrama-descripcion {
  white-space: pre-line;
}

.organigrama-procedimientos {
  margin: 0;
  max-width: 100%;
  overflow-x: auto;
}
</style>
