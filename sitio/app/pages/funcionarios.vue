<script setup lang="ts">
/**
 * Directorio de funcionarios: el Alcalde, los secretarios, los directivos y los servidores
 * publicados, con foto (o el icono de usuario), y filtros por perfil, dependencia, cargo o nombre
 * y por si dirigen su dependencia. Todo llega de `GET /funcionarios`.
 */
import { computed, ref } from 'vue'
import AvatarFuncionario from '~/components/AvatarFuncionario.vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { normalizar, type FuncionarioPublico, type PerfilFuncionario } from '~/utils/directorio'

const POR_PAGINA = 100
const MAXIMO_DE_PAGINAS = 10

interface Pagina {
  data?: FuncionarioPublico[]
  meta?: { last_page?: number }
}

const PERFILES: { valor: PerfilFuncionario, etiqueta: string }[] = [
  { valor: 'alcalde', etiqueta: 'Alcalde' },
  { valor: 'secretario', etiqueta: 'Secretarios' },
  { valor: 'directivo', etiqueta: 'Directivos' },
  { valor: 'funcionario', etiqueta: 'Funcionarios' },
]

const api = useClienteApi()

/** Trae todas las páginas del directorio (pocas: son cientos de personas, no miles). */
async function leerTodos(): Promise<FuncionarioPublico[]>
{
  const filas: FuncionarioPublico[] = []

  for (let numero = 1; numero <= MAXIMO_DE_PAGINAS; numero++) {
    const pagina = await api.leer<Pagina>('/funcionarios', { query: { per_page: POR_PAGINA, page: numero }, timeout: 4000 })
    filas.push(...(pagina?.data ?? []))

    if (numero >= (pagina?.meta?.last_page ?? 1)) {
      break
    }
  }

  return filas
}

const { data, error } = await useAsyncData('funcionarios-directorio', leerTodos)

const perfil = ref('')
const dependencia = ref('')
const responsable = ref('')
const texto = ref('')

const todos = computed(() => data.value ?? [])
const dependencias = computed(() => [...new Map(todos.value.map((f) => [f.dependencia_uuid, f.dependencia]))]
  .sort((a, b) => a[1].localeCompare(b[1], 'es')))
const filas = computed(() => todos.value.filter((f) =>
  (perfil.value === '' || f.perfil === perfil.value)
  && (dependencia.value === '' || f.dependencia_uuid === dependencia.value)
  && (responsable.value === '' || f.es_responsable === (responsable.value === 'si'))
  && (texto.value.trim() === '' || normalizar(`${f.nombre} ${f.cargo ?? ''}`).includes(normalizar(texto.value))),
))

/** Dónde se ve el perfil: el de quien dirige una dependencia o la ficha pública del servidor. */
const destino = (f: FuncionarioPublico): string => f.origen === 'responsable'
  ? `/dependencias/${f.dependencia_uuid}/responsable`
  : `/transparencia/informacion-entidad/directorio-servidores/${f.uuid}`

useHead({ title: 'Funcionarios · Sede Electrónica' })
</script>

<template>
  <div class="container py-5">
    <h1>Funcionarios</h1>
    <p class="lead">El Alcalde, los secretarios, los directivos y los servidores de la Alcaldía. Filtre por perfil, dependencia, cargo o nombre.</p>
    <p v-if="error" class="alert alert-warning" role="alert">No fue posible cargar la información en este momento.</p>

    <div class="row g-3 mb-3">
      <div class="col-md-3">
        <label for="filtro-perfil" class="form-label">Perfil</label>
        <select id="filtro-perfil" v-model="perfil" class="form-select">
          <option value="">Todos</option>
          <option v-for="p in PERFILES" :key="p.valor" :value="p.valor">{{ p.etiqueta }}</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="filtro-dependencia" class="form-label">Dependencia</label>
        <select id="filtro-dependencia" v-model="dependencia" class="form-select">
          <option value="">Todas</option>
          <option v-for="[uuid, nombre] in dependencias" :key="uuid" :value="uuid">{{ nombre }}</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="filtro-responsable" class="form-label">Responsabilidad</label>
        <select id="filtro-responsable" v-model="responsable" class="form-select">
          <option value="">Todos</option>
          <option value="si">Responsable de su dependencia</option>
          <option value="no">Otros funcionarios</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="filtro-cargo" class="form-label">Cargo o nombre</label>
        <input id="filtro-cargo" v-model="texto" type="search" class="form-control" placeholder="Por ejemplo, Secretario">
      </div>
    </div>
    <p role="status" class="text-muted">{{ filas.length }} {{ filas.length === 1 ? 'funcionario' : 'funcionarios' }}</p>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <caption class="visually-hidden">Funcionarios de la Alcaldía</caption>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Cargo</th><th scope="col">Perfil</th><th scope="col">Dependencia</th></tr></thead>
        <tbody>
          <tr v-for="fila in filas" :key="`${fila.origen}-${fila.uuid}`">
            <th scope="row" class="funcionario__nombre">
              <AvatarFuncionario :foto-url="fila.foto_url" />
              <NuxtLink :to="destino(fila)">{{ fila.nombre }}</NuxtLink>
            </th>
            <td>{{ fila.cargo ?? 'Sin publicar' }}</td>
            <td>
              {{ fila.perfil_etiqueta }}
              <span v-if="fila.es_responsable" class="badge etiqueta-neutra">Responsable</span>
            </td>
            <td><NuxtLink :to="`/dependencias/${fila.dependencia_uuid}`">{{ fila.dependencia }}</NuxtLink></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.funcionario__nombre {
  display: flex;
  align-items: center;
  gap: var(--espacio-3);
}
</style>
