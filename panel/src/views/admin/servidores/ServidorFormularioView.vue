<script setup lang="ts">
/** Alta/edición de servidor público (F3). */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import ListaEditable from '@/components/base/ListaEditable.vue'
import {
  CAMPOS_EXPERIENCIA, camposFormacion, experienciasDeFilas, filasDeExperiencias, filasDeFormaciones, formacionesDeFilas,
} from './servidores-logica'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiServidores from '@/api/servidores'
import * as apiReferencias from '@/api/referencias'
import type { Referencias } from '@/api/referencias'
import { dejarAviso } from '../avisos'

const ruta = useRoute(); const enrutador = useRouter()
const uuid = ref<string | null>(typeof ruta.params.uuid === 'string' ? ruta.params.uuid : null)
const esNuevo = computed(() => uuid.value === null)
const { puedeCrear, puedeEditar } = usePermisosDeModulo('servidores')
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)
const referencias = ref<Referencias | null>(null)
const cargando = ref(true); const guardando = ref(false)
const errorCarga = ref<string | null>(null); const errorGuardar = ref<string | null>(null)
const errores = ref<Record<string, string>>({})
const form = reactive({
  tipo_documento_id: '', numero_documento: '', nombres_apellidos: '',
  departamento_nacimiento_id: '', ciudad_nacimiento: '', es_pep: 'false',
  dependencia_id: '', tipo_vinculacion_id: '', cargo: '',
  correo_institucional: '', telefono_institucional: '', escala_salarial_id: '',
  desde: '', hasta: '', acto: '', publicar: 'true',
})

const filasFormacion = ref<Array<Record<string, unknown>>>([])
const filasExperiencia = ref<Array<Record<string, unknown>>>([])
const camposDeFormacion = computed(() => camposFormacion(referencias.value?.niveles_educativos ?? []))

const opciones = (lista: Array<{ id: number; nombre: string | null }>) => lista.map((x) => ({ valor: String(x.id), etiqueta: x.nombre ?? '—' }))
const dependencias = computed(() => opciones(referencias.value?.dependencias ?? []))
const tiposDocumento = computed(() => (referencias.value?.tipos_documento ?? []).map((x) => ({ valor: String(x.id), etiqueta: `${x.codigo} · ${x.nombre}` })))
const tiposVinculacion = computed(() => (referencias.value?.tipos_vinculacion ?? []).map((x) => ({ valor: String(x.id), etiqueta: x.nombre })))
const escalas = computed(() => (referencias.value?.escalas ?? []).map((x) => ({ valor: String(x.id), etiqueta: `${x.codigo}${x.grado ? ` · ${x.grado}` : ''}` })))

async function cargar(): Promise<void> {
  cargando.value = true
  try {
    referencias.value = await apiReferencias.obtener()
    if (esNuevo.value) return
    const lista = await apiServidores.listar()
    const servidor = lista.data.find((s) => s.uuid === uuid.value)
    if (!servidor) { errorCarga.value = 'No se encontró el servidor.'; return }
    form.tipo_documento_id = String(servidor.tipo_documento?.id ?? '')
    form.nombres_apellidos = servidor.nombres_apellidos
    form.numero_documento = servidor.numero_documento ?? ''
    form.es_pep = String(servidor.es_pep)
    form.departamento_nacimiento_id = servidor.departamento_nacimiento_id ? String(servidor.departamento_nacimiento_id) : ''
    form.ciudad_nacimiento = servidor.ciudad_nacimiento ?? ''
    if (servidor.vinculacion) {
      form.dependencia_id = String(servidor.vinculacion.dependencia_id)
      form.tipo_vinculacion_id = String(servidor.vinculacion.tipo_vinculacion_id)
      form.cargo = servidor.vinculacion.cargo
      form.correo_institucional = servidor.vinculacion.correo_institucional ?? ''
      form.telefono_institucional = servidor.vinculacion.telefono_institucional ?? ''
      form.escala_salarial_id = servidor.vinculacion.escala_salarial_id ? String(servidor.vinculacion.escala_salarial_id) : ''
      form.desde = servidor.vinculacion.desde
      form.hasta = servidor.vinculacion.hasta ?? ''
      form.acto = servidor.vinculacion.acto ?? ''
    }
    form.publicar = String(servidor.fecha_publicacion !== null)
    filasFormacion.value = filasDeFormaciones(servidor.formaciones)
    filasExperiencia.value = filasDeExperiencias(servidor.experiencias)
  } catch (e) { errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar.' } finally { cargando.value = false }
}
onMounted(cargar)

async function guardar(): Promise<void> {
  guardando.value = true; errorGuardar.value = null; errores.value = {}
  const datos: apiServidores.ServidorInput = {
    tipo_documento_id: Number(form.tipo_documento_id),
    numero_documento: form.numero_documento || undefined,
    nombres_apellidos: form.nombres_apellidos.trim(),
    departamento_nacimiento_id: form.departamento_nacimiento_id ? Number(form.departamento_nacimiento_id) : null,
    ciudad_nacimiento: form.ciudad_nacimiento || null,
    es_pep: form.es_pep === 'true',
    dependencia_id: Number(form.dependencia_id),
    tipo_vinculacion_id: Number(form.tipo_vinculacion_id),
    cargo: form.cargo.trim(),
    correo_institucional: form.correo_institucional || null,
    telefono_institucional: form.telefono_institucional || null,
    escala_salarial_id: form.escala_salarial_id ? Number(form.escala_salarial_id) : null,
    desde: form.desde,
    hasta: form.hasta || null,
    acto: form.acto || null,
    publicar: form.publicar === 'true',
    formaciones: formacionesDeFilas(filasFormacion.value),
    experiencias: experienciasDeFilas(filasExperiencia.value),
  }
  try {
    if (esNuevo.value) await apiServidores.crear(datos)
    else if (uuid.value) await apiServidores.actualizar(uuid.value, datos)
    dejarAviso(esNuevo.value ? 'Servidor creado.' : 'Servidor actualizado.')
    await enrutador.push({ name: 'panel.servidores' })
  } catch (e) {
    const er = e as { response?: { data?: { errors?: Record<string, string[]> } } }
    const servidor = er.response?.data?.errors
    if (servidor) { errores.value = Object.fromEntries(Object.entries(servidor).map(([k, v]) => [k, v[0] ?? ''])); errorGuardar.value = 'Revise los campos marcados.' }
    else errorGuardar.value = e instanceof Error ? e.message : 'No se pudo guardar.'
  } finally { guardando.value = false }
}
</script>

<template>
  <div class="mx-auto max-w-4xl space-y-6 pb-24">
    <RouterLink :to="{ name: 'panel.servidores' }" class="text-sm font-medium text-gov-blue hover:underline">← Volver a servidores</RouterLink>
    <h1 class="text-xl font-semibold text-slate-900">{{ esNuevo ? 'Nuevo servidor público' : 'Editar servidor público' }}</h1>
    <p v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</p>
    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">{{ errorCarga }}</div>
    <form v-else class="space-y-5" @submit.prevent="guardar">
      <p v-if="errorGuardar" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ errorGuardar }}</p>
      <fieldset :disabled="soloLectura" class="space-y-5 border-0 p-0">
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
          <h2 class="font-medium text-slate-900">Identificación</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <SelectField v-model="form.tipo_documento_id" label="Tipo de documento" :opciones="tiposDocumento" required :error="errores.tipo_documento_id" />
            <FormField v-model="form.numero_documento" label="Número de documento" :required="esNuevo" :error="errores.numero_documento" hint="Solo visible en el panel." />
            <FormField v-model="form.nombres_apellidos" label="Nombres y apellidos" required :error="errores.nombres_apellidos" />
            <SelectField v-model="form.departamento_nacimiento_id" label="Departamento de nacimiento" :opciones="(referencias?.departamentos ?? []).map((d) => ({ valor: String(d.id), etiqueta: d.nombre }))" vacio="Sin dato" />
            <FormField v-model="form.ciudad_nacimiento" label="Ciudad de nacimiento" />
            <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm"><input v-model="form.es_pep" type="checkbox" :true-value="'true'" :false-value="'false'"> Persona expuesta políticamente</label>
          </div>
        </section>
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
          <h2 class="font-medium text-slate-900">Vinculación</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <SelectField v-model="form.dependencia_id" label="Dependencia" :opciones="dependencias" required :error="errores.dependencia_id" />
            <SelectField v-model="form.tipo_vinculacion_id" label="Tipo de vinculación" :opciones="tiposVinculacion" required :error="errores.tipo_vinculacion_id" />
            <FormField v-model="form.cargo" label="Cargo" required :error="errores.cargo" />
            <SelectField v-model="form.escala_salarial_id" label="Escala salarial" :opciones="escalas" vacio="Sin escala" />
            <FormField v-model="form.correo_institucional" type="email" label="Correo institucional" :error="errores.correo_institucional" />
            <FormField v-model="form.telefono_institucional" label="Teléfono institucional" />
            <FormField v-model="form.desde" type="date" label="Desde" required :error="errores.desde" />
            <FormField v-model="form.hasta" type="date" label="Hasta" />
            <FormField v-model="form.acto" label="Acto administrativo" />
          </div>
          <label class="flex items-center gap-2 text-sm"><input v-model="form.publicar" type="checkbox" :true-value="'true'" :false-value="'false'"> Publicar en el directorio</label>
        </section>
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="s-formacion-h">
          <h2 id="s-formacion-h" class="font-medium text-slate-900">Formación académica</h2>
          <p class="text-sm text-slate-600">Se publica en la hoja de vida (1.14). Las filas vacías se ignoran.</p>
          <ListaEditable
            v-model="filasFormacion" :campos="camposDeFormacion" etiqueta-item="Formación" prefijo-error="formaciones"
            :errores="errores" campo-titulo="titulo" plural="formaciones" texto-vacio="Sin formación registrada."
            :nuevo="() => ({ nivel_educativo_id: '', titulo: '', institucion: '', anio: '' })"
          />
        </section>
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="s-experiencia-h">
          <h2 id="s-experiencia-h" class="font-medium text-slate-900">Experiencia laboral</h2>
          <ListaEditable
            v-model="filasExperiencia" :campos="CAMPOS_EXPERIENCIA" etiqueta-item="Experiencia" prefijo-error="experiencias"
            :errores="errores" campo-titulo="entidad" plural="experiencias" texto-vacio="Sin experiencia registrada."
            :nuevo="() => ({ entidad: '', cargo: '', desde: '', hasta: '' })"
          />
        </section>
      </fieldset>
      <div v-if="!soloLectura" class="flex justify-end gap-3">
        <RouterLink :to="{ name: 'panel.servidores' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300">Cancelar</RouterLink>
        <BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton>
      </div>
    </form>
  </div>
</template>
