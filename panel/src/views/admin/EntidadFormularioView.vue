<script setup lang="ts">
/**
 * Crear o editar un ente adscrito (o editar la raíz).
 *
 * Misma experiencia que el formulario de trámites: vista propia, tarjetas y
 * acciones fijas al pie. La raíz solo se edita; los entes adscritos se crean y
 * se retiran desde aquí. La jerarquía de dos niveles la valida el servidor.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiEntidades from '@/api/entidades'
import type { EntidadPanelInput, EntidadPanelItem } from '@/api/entidades'
import { dejarAviso } from './avisos'

const ruta = useRoute()
const enrutador = useRouter()
const id = ref<number | null>(typeof ruta.params.id === 'string' ? Number(ruta.params.id) : null)
const esNuevo = computed(() => id.value === null)
const { puedeCrear, puedeEditar } = usePermisosDeModulo('entidad')
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)

const entidades = ref<EntidadPanelItem[]>([])
const cargando = ref(true)
const guardando = ref(false)
const errorCarga = ref<string | null>(null)
const errorGuardar = ref<string | null>(null)
const motivos = ref<string[]>([])
const confirmandoRetiro = ref(false)
const retirando = ref(false)
const errorRetirar = ref<string | null>(null)

const form = reactive({ nombre: '', sigla: '', nit: '', mision: '', vision: '', entidad_padre_id: '' })
const raiz = computed(() => entidades.value.find((e) => e.entidad_padre_id === null) ?? null)
const entidadEsAdscrita = computed(() => {
  if (id.value === null) return false
  const entidad = entidades.value.find((e) => e.id === id.value)
  return entidad !== undefined && entidad.entidad_padre_id !== null
})
const opcionesPadre = computed(() => entidades.value.filter((e) => e.entidad_padre_id === null).map((e) => ({ valor: String(e.id), etiqueta: e.nombre })))

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    entidades.value = (await apiEntidades.listar()).data
    if (esNuevo.value) {
      form.entidad_padre_id = raiz.value ? String(raiz.value.id) : ''
      return
    }
    const entidad = entidades.value.find((e) => e.id === id.value)
    if (!entidad) {
      errorCarga.value = 'No se encontró la entidad.'
      return
    }
    form.nombre = entidad.nombre
    form.sigla = entidad.sigla ?? ''
    form.nit = entidad.nit ?? ''
    form.mision = entidad.mision ?? ''
    form.vision = entidad.vision ?? ''
    form.entidad_padre_id = entidad.entidad_padre_id === null ? '' : String(entidad.entidad_padre_id)
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar la entidad.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

async function guardar(): Promise<void> {
  motivos.value = []
  if (form.nombre.trim() === '') motivos.value.push('El nombre es obligatorio.')
  if (esNuevo.value && form.entidad_padre_id === '') motivos.value.push('Elija la entidad padre (la raíz).')
  if (motivos.value.length > 0) return
  guardando.value = true
  errorGuardar.value = null
  try {
    const cuerpo: EntidadPanelInput = {
      nombre: form.nombre.trim(),
      sigla: form.sigla.trim() === '' ? null : form.sigla.trim(),
      nit: form.nit.trim() === '' ? null : form.nit.trim(),
      mision: form.mision.trim() === '' ? null : form.mision.trim(),
      vision: form.vision.trim() === '' ? null : form.vision.trim(),
      entidad_padre_id: form.entidad_padre_id === '' ? null : Number(form.entidad_padre_id),
    }
    if (esNuevo.value) await apiEntidades.crear(cuerpo)
    else if (id.value !== null) await apiEntidades.actualizar(id.value, cuerpo)
    dejarAviso(esNuevo.value ? 'Ente adscrito creado.' : 'Entidad actualizada.')
    await enrutador.push({ name: 'panel.entidades' })
  } catch (e) {
    errorGuardar.value = e instanceof Error ? e.message : 'No se pudo guardar la entidad.'
  } finally {
    guardando.value = false
  }
}

async function retirar(): Promise<void> {
  if (id.value === null) return
  retirando.value = true
  errorRetirar.value = null
  try {
    await apiEntidades.retirar(id.value, null)
    dejarAviso('Ente adscrito retirado.')
    await enrutador.push({ name: 'panel.entidades' })
  } catch (e) {
    errorRetirar.value = e instanceof Error ? e.message : 'No se pudo retirar la entidad.'
  } finally {
    retirando.value = false
  }
}

const tarjeta = 'space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6'
</script>

<template>
  <div class="mx-auto max-w-4xl space-y-6 pb-28">
    <div>
      <RouterLink :to="{ name: 'panel.entidades' }" class="inline-flex items-center gap-1 text-sm font-medium text-gov-blue hover:underline">
        ← Volver a entidades
      </RouterLink>
      <h1 class="mt-2 text-xl font-semibold text-slate-900">{{ esNuevo ? 'Nuevo ente adscrito' : 'Editar entidad' }}</h1>
      <p class="mt-1 text-sm text-slate-600">La raíz es única; los entes adscritos cuelgan de ella y publican su misión y visión.</p>
    </div>

    <p v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</p>

    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">{{ errorCarga }}</p>
      <RouterLink :to="{ name: 'panel.entidades' }" class="mt-3 inline-block text-sm font-medium text-gov-blue underline">Volver a entidades</RouterLink>
    </div>

    <form v-else class="space-y-6" novalidate @submit.prevent="guardar">
      <p v-if="soloLectura" class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        Su rol puede ver esta entidad pero no modificarla.
      </p>

      <div v-if="motivos.length > 0 || errorGuardar" class="rounded-xl border border-red-200 bg-red-50 p-4" role="alert">
        <p class="text-sm font-medium text-red-800">No se guardó. Revise lo siguiente:</p>
        <ul v-if="motivos.length > 0" class="mt-2 list-disc space-y-1 pl-6 text-sm text-red-800">
          <li v-for="(motivo, i) in motivos" :key="i">{{ motivo }}</li>
        </ul>
        <p v-if="errorGuardar" class="mt-2 text-sm text-red-800">{{ errorGuardar }}</p>
      </div>

      <fieldset :disabled="soloLectura" class="m-0 min-w-0 space-y-6 border-0 p-0">
        <section :class="tarjeta">
          <h2 class="font-medium text-slate-900">Identificación</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField v-model="form.nombre" label="Nombre" required />
            <FormField v-model="form.sigla" label="Sigla" />
            <FormField v-model="form.nit" label="NIT" />
            <SelectField
              v-if="esNuevo || entidadEsAdscrita"
              v-model="form.entidad_padre_id"
              label="Entidad padre"
              :opciones="opcionesPadre"
              vacio="— (raíz; solo si no existe) —"
              hint="Los entes adscritos cuelgan de la entidad raíz."
            />
            <div v-else class="flex flex-col gap-1.5">
              <span class="text-sm font-medium text-slate-700">Entidad padre</span>
              <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">— (raíz)</p>
            </div>
          </div>
        </section>

        <section :class="tarjeta">
          <h2 class="font-medium text-slate-900">Misión y visión</h2>
          <FormField v-model="form.mision" type="textarea" :rows="3" label="Misión" />
          <FormField v-model="form.vision" type="textarea" :rows="3" label="Visión" />
        </section>
      </fieldset>

      <section v-if="!esNuevo && puedeEditar && entidadEsAdscrita" class="rounded-xl border border-red-200 bg-white p-5 sm:p-6">
        <h2 class="font-medium text-slate-900">Retirar</h2>
        <p class="mt-1 text-sm text-slate-600">Deja de publicarse en el sitio y se conserva para consulta.</p>
        <BaseButton class="mt-3" variant="danger" @click="confirmandoRetiro = true">Retirar ente adscrito</BaseButton>
      </section>

      <div v-if="!soloLectura" class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:sticky lg:inset-x-auto lg:rounded-xl lg:border">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-end gap-3">
          <RouterLink :to="{ name: 'panel.entidades' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancelar</RouterLink>
          <BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton>
        </div>
      </div>
    </form>

    <ConfirmModal
      v-model="confirmandoRetiro"
      title="¿Retirar este ente adscrito?"
      confirmar="Sí, retirar"
      :cargando="retirando"
      :error="errorRetirar"
      @confirmar="retirar"
    >
      <p>Dejará de publicarse en el sitio, pero no se borra.</p>
    </ConfirmModal>
  </div>
</template>
