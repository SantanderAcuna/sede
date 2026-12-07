<script setup lang="ts">
/** Ficha pública de un servidor (1.5). */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'
import { useFichaPrecargada } from '~/composables/useFichaPrecargada'
import { fechaEsCo, nombrePropio } from '~/utils/formato-es-co'

interface ServidorApi {
  uuid: string
  nombres_apellidos: string
  cargo: string
  dependencia: string
  tipo_vinculacion: string
  correo_institucional: string | null
  telefono_institucional: string | null
  desde: string
  lugar_nacimiento: { ciudad: string | null; departamento: string | null; pais: string | null }
  escala: { codigo: string; categoria: string | null; grado: string | null; valor: string | null } | null
  contrato: { objeto: string; valor_total: string | null; fecha_inicio: string; fecha_fin: string | null } | null
  formaciones: Array<{ nivel: string; titulo: string | null; institucion: string | null; anio: number | null }>
  experiencias: Array<{ entidad: string | null; cargo: string | null; desde: string | null; hasta: string | null }>
}

const ruta = useRoute()
const api = useClienteApi()
const precargada = useFichaPrecargada()
const { data: servidor } = await useAsyncData(`servidor-${ruta.params.uuid}`, async () => {
  // El middleware ya la leyó para la miga de pan: no se repite la consulta.
  if (precargada.value?.clave === `servidor-${ruta.params.uuid}` && precargada.value.respuesta) {
    return (precargada.value.respuesta as { data?: ServidorApi }).data ?? null
  }
  try {
    const respuesta = await api.leer<{ data?: ServidorApi }>(`/servidores/${ruta.params.uuid}`, { timeout: 4000 })
    return respuesta.data ?? null
  } catch {
    return null
  }
})
const fila = computed(() => servidor.value)
const formatoCOP = (valor: string | null): string => {
  if (valor === null || valor === '') return 'No reportado'
  const numero = Number(valor)
  return Number.isFinite(numero) ? new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP' }).format(numero) : valor
}
if (!fila.value) throw createError({ statusCode: 404, statusMessage: 'Servidor no encontrado' })
useHead({ title: `${fila.value?.nombres_apellidos ?? 'Servidor'} · Directorio de servidores`, meta: [{ name: 'robots', content: 'noindex' }] })
</script>

<template>
  <div class="container py-5">
    <h1>{{ fila?.nombres_apellidos }}</h1>
    <p class="lead">{{ fila?.cargo }} · {{ fila?.dependencia }}</p>
    <dl class="row">
      <dt class="col-sm-3">Tipo de vinculación</dt><dd class="col-sm-9">{{ fila?.tipo_vinculacion }}</dd>
      <dt class="col-sm-3">Desde</dt><dd class="col-sm-9">{{ fechaEsCo(fila?.desde) ?? 'No reportado' }}</dd>
      <dt class="col-sm-3">Lugar de nacimiento</dt><dd class="col-sm-9">{{ [fila?.lugar_nacimiento?.ciudad, fila?.lugar_nacimiento?.departamento, fila?.lugar_nacimiento?.pais].map(nombrePropio).filter(Boolean).join(', ') || 'No reportado' }}</dd>
      <dt class="col-sm-3">Correo institucional</dt><dd class="col-sm-9"><a v-if="fila?.correo_institucional" :href="`mailto:${fila.correo_institucional}`">{{ fila.correo_institucional }}</a><span v-else>No reportado</span></dd>
      <dt class="col-sm-3">Teléfono institucional</dt><dd class="col-sm-9">{{ fila?.telefono_institucional ?? 'No reportado' }}</dd>
      <dt class="col-sm-3">Escala salarial</dt><dd class="col-sm-9"><template v-if="fila?.escala">{{ fila.escala.categoria ?? '—' }} · grado {{ fila.escala.grado ?? '—' }} · {{ fila.escala.codigo }}<span v-if="fila.escala.valor"> · {{ formatoCOP(fila.escala.valor) }}</span></template><span v-else>No reportada</span></dd>
      <dt class="col-sm-3">Contrato</dt><dd class="col-sm-9"><template v-if="fila?.contrato"><p class="mb-1">{{ fila.contrato.objeto }}</p><p class="mb-0">Valor: {{ formatoCOP(fila.contrato.valor_total) }} · {{ fechaEsCo(fila.contrato.fecha_inicio) }} a {{ fechaEsCo(fila.contrato.fecha_fin) ?? 'vigente' }}</p></template><span v-else>No reportado</span></dd>
    </dl>
    <section class="my-4" aria-labelledby="formacion-h">
      <h2 id="formacion-h" class="h4">Formación académica</h2>
      <p v-if="!fila?.formaciones?.length" class="text-muted">No reportada.</p>
      <div v-else class="table-responsive">
        <table class="table table-sm"><caption class="visually-hidden">Formación académica de {{ fila.nombres_apellidos }}</caption><thead><tr><th scope="col">Nivel</th><th scope="col">Título</th><th scope="col">Institución</th><th scope="col">Año</th></tr></thead><tbody><tr v-for="(f, i) in fila.formaciones" :key="i"><td>{{ f.nivel }}</td><td>{{ f.titulo ?? '—' }}</td><td>{{ f.institucion ?? '—' }}</td><td>{{ f.anio ?? '—' }}</td></tr></tbody></table>
      </div>
    </section>
    <section class="my-4" aria-labelledby="experiencia-h">
      <h2 id="experiencia-h" class="h4">Experiencia laboral</h2>
      <p v-if="!fila?.experiencias?.length" class="text-muted">No reportada.</p>
      <div v-else class="table-responsive">
        <table class="table table-sm"><caption class="visually-hidden">Experiencia laboral de {{ fila.nombres_apellidos }}</caption><thead><tr><th scope="col">Entidad</th><th scope="col">Cargo</th><th scope="col">Desde</th><th scope="col">Hasta</th></tr></thead><tbody><tr v-for="(e, i) in fila.experiencias" :key="i"><td>{{ e.entidad ?? '—' }}</td><td>{{ e.cargo ?? '—' }}</td><td>{{ fechaEsCo(e.desde) ?? '—' }}</td><td>{{ fechaEsCo(e.hasta) ?? 'Actual' }}</td></tr></tbody></table>
      </div>
    </section>
    <NuxtLink to="/transparencia/informacion-entidad/directorio-servidores" class="btn btn-outline-primary">Volver al directorio</NuxtLink>
  </div>
</template>
