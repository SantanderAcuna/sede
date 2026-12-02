<script setup lang="ts">
/** Ficha pública de un servidor (1.5). */
import { computed } from 'vue'
import { useClienteApi } from '~/composables/useClienteApi'

interface ServidorApi {
  uuid: string
  nombres_apellidos: string
  cargo: string
  dependencia: string
  tipo_vinculacion: string
  correo_institucional: string | null
  telefono_institucional: string | null
  desde: string
  escala: { codigo: string; categoria: string | null; grado: string | null; valor: string | null } | null
  contrato: { objeto: string; valor_total: string | null; fecha_inicio: string; fecha_fin: string | null } | null
}

const ruta = useRoute()
const api = useClienteApi()
const { data: servidor } = await useAsyncData(`servidor-${ruta.params.uuid}`, async () => {
  try {
    const respuesta = await api.leer<{ data?: ServidorApi }>(`/servidores/${ruta.params.uuid}`, { timeout: 4000 })
    return respuesta.data ?? null
  } catch {
    return null
  }
})
const fila = computed(() => servidor.value)
if (!fila.value) throw createError({ statusCode: 404, statusMessage: 'Servidor no encontrado' })
useHead({ title: `${fila.value?.nombres_apellidos ?? 'Servidor'} · Directorio de servidores`, meta: [{ name: 'robots', content: 'noindex' }] })
</script>

<template>
  <div class="container py-5">
    <h1>{{ fila?.nombres_apellidos }}</h1>
    <p class="lead">{{ fila?.cargo }} · {{ fila?.dependencia }}</p>
    <dl class="row">
      <dt class="col-sm-3">Tipo de vinculación</dt><dd class="col-sm-9">{{ fila?.tipo_vinculacion }}</dd>
      <dt class="col-sm-3">Desde</dt><dd class="col-sm-9">{{ fila?.desde }}</dd>
      <dt class="col-sm-3">Correo institucional</dt><dd class="col-sm-9"><a v-if="fila?.correo_institucional" :href="`mailto:${fila.correo_institucional}`">{{ fila.correo_institucional }}</a><span v-else>No reportado</span></dd>
      <dt class="col-sm-3">Teléfono institucional</dt><dd class="col-sm-9">{{ fila?.telefono_institucional ?? 'No reportado' }}</dd>
      <dt class="col-sm-3">Escala salarial</dt><dd class="col-sm-9"><template v-if="fila?.escala">{{ fila.escala.categoria ?? '—' }} · grado {{ fila.escala.grado ?? '—' }} · {{ fila.escala.codigo }}<span v-if="fila.escala.valor"> · {{ fila.escala.valor }}</span></template><span v-else>No reportada</span></dd>
      <dt class="col-sm-3">Contrato</dt><dd class="col-sm-9"><template v-if="fila?.contrato"><p class="mb-1">{{ fila.contrato.objeto }}</p><p class="mb-0">Valor: {{ fila.contrato.valor_total ?? 'No reportado' }} · {{ fila.contrato.fecha_inicio }} a {{ fila.contrato.fecha_fin ?? 'vigente' }}</p></template><span v-else>No reportado</span></dd>
    </dl>
    <NuxtLink to="/transparencia/informacion-entidad/directorio-servidores" class="btn btn-outline-primary">Volver al directorio</NuxtLink>
  </div>
</template>
