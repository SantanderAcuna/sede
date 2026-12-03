<script setup lang="ts">
import { etiquetaDeDependencia } from '../catalogos-logica'
/** Alta/edición de servidor público (F3). */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import ListaEditable from '@/components/base/ListaEditable.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import ImagenDeFicha from '@/components/ImagenDeFicha.vue'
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
const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('servidores')

// Retiro lógico del contrato: el registro se conserva, deja de publicarse y queda el motivo.
const contratoActivo = ref(false)
const dialogoContrato = ref(false)
const motivoContrato = ref('')
const retirandoContrato = ref(false)
const errorContrato = ref<string | null>(null)
const avisoContrato = ref<string | null>(null)

async function retirarContrato(): Promise<void> {
  if (uuid.value === null) return
  if (motivoContrato.value.trim().length < 3) { errorContrato.value = 'Escriba el motivo del retiro (mínimo 3 caracteres).'; return }
  retirandoContrato.value = true; errorContrato.value = null
  try {
    await apiServidores.retirarContrato(uuid.value, motivoContrato.value.trim())
    contratoActivo.value = false
    Object.assign(form, { contrato_objeto: '', contrato_valor: '', contrato_inicio: '', contrato_fin: '', contrato_publicar: 'true' })
    motivoContrato.value = ''; dialogoContrato.value = false
    avisoContrato.value = 'Contrato retirado: dejó de publicarse en la ficha.'
  } catch (e) { errorContrato.value = e instanceof Error ? e.message : 'No se pudo retirar el contrato.' } finally { retirandoContrato.value = false }
}
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)
const referencias = ref<Referencias | null>(null)
const cargando = ref(true); const guardando = ref(false)
const errorCarga = ref<string | null>(null); const errorGuardar = ref<string | null>(null)
const errores = ref<Record<string, string>>({})
const form = reactive({
  tipo_documento_id: '', numero_documento: '', nombres_apellidos: '',
  pais_nacimiento_id: '', departamento_nacimiento_id: '', ciudad_nacimiento: '', es_pep: 'false', es_responsable: 'false',
  dependencia_id: '', tipo_vinculacion_id: '', cargo: '',
  correo_institucional: '', telefono_institucional: '', escala_salarial_id: '',
  desde: '', hasta: '', acto: '', publicar: 'true',
  contrato_objeto: '', contrato_valor: '', contrato_inicio: '', contrato_fin: '', contrato_publicar: 'true',
})
const filasFormacion = ref<Array<Record<string, unknown>>>([])
const filasExperiencia = ref<Array<Record<string, unknown>>>([])
const camposDeFormacion = computed(() => camposFormacion(referencias.value?.niveles_educativos ?? []))

const opciones = (lista: Array<{ id: number; nombre: string | null }>) => lista.map((x) => ({ valor: String(x.id), etiqueta: x.nombre ?? '—' }))
const dependencias = computed(() => {
  const todas = referencias.value?.dependencias ?? []
  return opciones(todas.map((d) => ({ ...d, nombre: etiquetaDeDependencia(d, todas) })))
})
const tiposDocumento = computed(() => (referencias.value?.tipos_documento ?? []).map((x) => ({ valor: String(x.id), etiqueta: `${x.codigo} · ${x.nombre}` })))
const tiposVinculacion = computed(() => (referencias.value?.tipos_vinculacion ?? []).map((x) => ({ valor: String(x.id), etiqueta: x.nombre })))
const escalas = computed(() => (referencias.value?.escalas ?? []).map((x) => ({ valor: String(x.id), etiqueta: `${x.codigo}${x.grado ? ` · ${x.grado}` : ''}` })))
const municipios = computed(() => (referencias.value?.municipios ?? []).filter((m) => String(m.departamento_id) === form.departamento_nacimiento_id).map((m) => ({ valor: m.nombre, etiqueta: m.nombre })))

const fotoUrl = ref<string | null>(null)

/** Vuelve a leer al servidor para tomar la ruta de su foto tras subirla o quitarla. */
async function recargarFoto(): Promise<void> {
  if (uuid.value === null) return
  fotoUrl.value = (await apiServidores.obtener(uuid.value)).foto_url
}

async function cargar(): Promise<void> {
  cargando.value = true
  try {
    referencias.value = await apiReferencias.obtener()
    if (esNuevo.value) return
    if (uuid.value === null) throw new Error('No se indicó el servidor.')
    const servidor = await apiServidores.obtener(uuid.value)
    fotoUrl.value = servidor.foto_url
    form.tipo_documento_id = String(servidor.tipo_documento?.id ?? '')
    form.nombres_apellidos = servidor.nombres_apellidos
    form.numero_documento = servidor.numero_documento ?? ''
    form.es_pep = String(servidor.es_pep)
    form.es_responsable = String(servidor.es_responsable)
    form.pais_nacimiento_id = servidor.pais_nacimiento_id ? String(servidor.pais_nacimiento_id) : ''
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
    if (uuid.value !== null) {
      const contrato = await apiServidores.obtenerContrato(uuid.value)
      contratoActivo.value = contrato !== null && contrato.retirado_en === null
      if (contrato !== null) {
        form.contrato_objeto = contrato.objeto
        form.contrato_valor = contrato.valor_total ?? ''
        form.contrato_inicio = contrato.fecha_inicio
        form.contrato_fin = contrato.fecha_fin ?? ''
        form.contrato_publicar = String(contrato.fecha_publicacion !== null && contrato.retirado_en === null)
      }
    }
  } catch (e) { errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar.' } finally { cargando.value = false }
}
onMounted(cargar)

async function guardar(): Promise<void> {
  guardando.value = true; errorGuardar.value = null; errores.value = {}
  const datos: apiServidores.ServidorInput = {
    tipo_documento_id: form.tipo_documento_id ? Number(form.tipo_documento_id) : undefined,
    numero_documento: form.numero_documento || undefined,
    nombres_apellidos: form.nombres_apellidos.trim(),
    pais_nacimiento_id: form.pais_nacimiento_id ? Number(form.pais_nacimiento_id) : null,
    departamento_nacimiento_id: form.departamento_nacimiento_id ? Number(form.departamento_nacimiento_id) : null,
    ciudad_nacimiento: form.ciudad_nacimiento || null,
    es_pep: form.es_pep === 'true',
    es_responsable: form.es_responsable === 'true',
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
    const guardado = esNuevo.value
      ? await apiServidores.crear(datos)
      : uuid.value ? await apiServidores.actualizar(uuid.value, datos) : null
    if (guardado !== null && form.contrato_objeto.trim() !== '') {
      await apiServidores.guardarContrato(guardado.uuid, {
        objeto: form.contrato_objeto.trim(),
        valor_total: form.contrato_valor === '' ? null : Number(form.contrato_valor),
        fecha_inicio: form.contrato_inicio,
        fecha_fin: form.contrato_fin || null,
        publicar: form.contrato_publicar === 'true',
      })
    }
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
            <SelectField v-model="form.tipo_documento_id" label="Tipo de documento" :opciones="tiposDocumento" :required="esNuevo" :error="errores.tipo_documento_id" />
            <FormField v-model="form.numero_documento" label="Número de documento" :required="esNuevo" :error="errores.numero_documento" hint="Solo visible en el panel." />
            <FormField v-model="form.nombres_apellidos" label="Nombres y apellidos" required :error="errores.nombres_apellidos" />
            <SelectField v-model="form.pais_nacimiento_id" label="País de nacimiento" :opciones="(referencias?.paises ?? []).map((p) => ({ valor: String(p.id), etiqueta: p.nombre }))" vacio="Sin dato" />
            <SelectField v-model="form.departamento_nacimiento_id" label="Departamento de nacimiento" :opciones="(referencias?.departamentos ?? []).map((d) => ({ valor: String(d.id), etiqueta: d.nombre }))" vacio="Sin dato" />
            <SelectField v-model="form.ciudad_nacimiento" label="Ciudad de nacimiento" :opciones="municipios" vacio="Sin dato" />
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
          <label class="flex items-center gap-2 text-sm"><input v-model="form.es_responsable" type="checkbox" :true-value="'true'" :false-value="'false'"> Es el responsable de esta dependencia</label>
          <p class="text-xs text-slate-600">La dependencia publica su nombre, cargo y foto; quien lo era deja de serlo. Hay un solo responsable por dependencia.</p>
          <label class="flex items-center gap-2 text-sm"><input v-model="form.publicar" type="checkbox" :true-value="'true'" :false-value="'false'"> Publicar en el directorio</label>
        </section>
        <section v-if="!esNuevo && uuid !== null" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="s-foto-h">
          <h2 id="s-foto-h" class="font-medium text-slate-900">Foto</h2>
          <p class="text-sm text-slate-600">Se guarda en la mediateca y se muestra en el directorio. Sin foto, el sitio muestra el icono de usuario.</p>
          <ImagenDeFicha
            titulo="Foto del servidor"
            descripcion="Foto del servidor"
            :url="fotoUrl"
            :puede-editar="puedeEditar"
            :guardar="(archivo: File) => apiServidores.guardarFoto(uuid as string, archivo)"
            :quitar="() => apiServidores.quitarFoto(uuid as string)"
            @cambiada="recargarFoto"
          />
        </section>
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="s-formacion-h">
          <h2 id="s-formacion-h" class="font-medium text-slate-900">Formación académica</h2>
          <p class="text-sm text-slate-600">Se publica en la ficha 1.5. Las filas vacías se ignoran.</p>
          <ListaEditable v-model="filasFormacion" :campos="camposDeFormacion" etiqueta-item="Formación" prefijo-error="formaciones" :errores="errores" campo-titulo="titulo" plural="formaciones" texto-vacio="Sin formación registrada." :nuevo="() => ({ nivel_educativo_id: '', titulo: '', institucion: '', anio: '' })" />
        </section>
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="s-experiencia-h">
          <h2 id="s-experiencia-h" class="font-medium text-slate-900">Experiencia laboral</h2>
          <p class="text-sm text-slate-600">Se publica en la ficha 1.5. Las filas vacías se ignoran.</p>
          <ListaEditable v-model="filasExperiencia" :campos="CAMPOS_EXPERIENCIA" etiqueta-item="Experiencia" prefijo-error="experiencias" :errores="errores" campo-titulo="entidad" plural="experiencias" texto-vacio="Sin experiencia registrada." :nuevo="() => ({ entidad: '', cargo: '', desde: '', hasta: '' })" />
        </section>
        <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
          <div>
            <h2 class="font-medium text-slate-900">Contrato de prestación de servicios</h2>
            <p class="mt-1 text-sm text-slate-600">Solo para contratistas. Se publican objeto, valor y fechas; no datos personales.</p>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField v-model="form.contrato_objeto" label="Objeto del contrato" :error="errores.contrato_objeto" />
            <FormField v-model="form.contrato_valor" type="number" label="Valor total (COP)" :error="errores.contrato_valor" />
            <FormField v-model="form.contrato_inicio" type="date" label="Inicio del contrato" :error="errores.contrato_inicio" />
            <FormField v-model="form.contrato_fin" type="date" label="Fin del contrato" :error="errores.contrato_fin" />
          </div>
          <label class="flex items-center gap-2 text-sm"><input v-model="form.contrato_publicar" type="checkbox" :true-value="'true'" :false-value="'false'"> Publicar contrato en la ficha</label>
        </section>
      </fieldset>
      <p v-if="avisoContrato" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ avisoContrato }}</p>
      <div v-if="contratoActivo && puedeEliminar" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <p class="text-sm text-slate-600">El contrato está publicado en la ficha. Retirarlo no lo borra: deja de mostrarse y queda el motivo.</p>
        <BaseButton type="button" variant="outline" @click="errorContrato = null; dialogoContrato = true">Retirar contrato</BaseButton>
      </div>
      <div v-if="!soloLectura" class="flex justify-end gap-3">
        <RouterLink :to="{ name: 'panel.servidores' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300">Cancelar</RouterLink>
        <BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton>
      </div>
    </form>
    <ConfirmModal v-model="dialogoContrato" title="¿Retirar el contrato?" confirmar="Sí, retirar" :cargando="retirandoContrato" :error="errorContrato" @confirmar="retirarContrato">
      <p>Dejará de publicarse en la ficha del servidor. El registro se conserva.</p>
      <FormField v-model="motivoContrato" type="textarea" :rows="2" label="Motivo del retiro" required />
    </ConfirmModal>
  </div>
</template>
