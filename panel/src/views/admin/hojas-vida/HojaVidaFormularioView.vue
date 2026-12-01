<script setup lang="ts">
/** Alta/edición de hoja de vida de aspirante (1.14). */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiHojas from '@/api/hojas'
import * as apiReferencias from '@/api/referencias'
import type { Referencias } from '@/api/referencias'
import { dejarAviso } from '../avisos'

const ruta = useRoute(); const enrutador = useRouter()
const uuid = ref<string | null>(typeof ruta.params.uuid === 'string' ? ruta.params.uuid : null)
const esNuevo = computed(() => uuid.value === null)
const { puedeCrear, puedeEditar } = usePermisosDeModulo('hojasvida')
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)
const referencias = ref<Referencias | null>(null)
const cargando = ref(true); const guardando = ref(false); const error = ref<string | null>(null); const errores = ref<Record<string, string>>({})
const form = reactive({ persona_id: '', cargo_aspirado: '', proceso: '', documento_url: '', correo_comentarios: '', publicar: 'true' })
onMounted(async () => {
  try {
    referencias.value = await apiReferencias.obtener()
    if (!esNuevo.value) {
      const hoja = (await apiHojas.listar()).data.find((h) => h.uuid === uuid.value)
      if (!hoja) throw new Error('No encontrada')
      form.persona_id = String(hoja.persona?.id ?? '')
      form.cargo_aspirado = hoja.cargo_aspirado
      form.proceso = hoja.proceso ?? ''
      form.documento_url = hoja.documento_url ?? ''
      form.correo_comentarios = hoja.correo_comentarios
      form.publicar = String(hoja.fecha_publicacion !== null && hoja.fecha_retiro === null)
    }
  } catch (e) { error.value = e instanceof Error ? e.message : 'No se pudo cargar.' } finally { cargando.value = false }
})
async function guardar(): Promise<void> {
  guardando.value = true; errores.value = {}; error.value = null
  const datos: apiHojas.HojaVidaInput = { persona_id: Number(form.persona_id), cargo_aspirado: form.cargo_aspirado.trim(), proceso: form.proceso || null, documento_url: form.documento_url || null, correo_comentarios: form.correo_comentarios.trim(), publicar: form.publicar === 'true' }
  try { if (esNuevo.value) await apiHojas.crear(datos); else if (uuid.value) await apiHojas.actualizar(uuid.value, datos); dejarAviso(esNuevo.value ? 'Hoja de vida creada.' : 'Hoja de vida actualizada.'); await enrutador.push({ name: 'panel.hojas-vida' }) } catch (e) { const er = e as { response?: { data?: { errors?: Record<string, string[]> } } }; if (er.response?.data?.errors) { errores.value = Object.fromEntries(Object.entries(er.response.data.errors).map(([k, v]) => [k, v[0] ?? ''])) } else error.value = e instanceof Error ? e.message : 'No se pudo guardar.' } finally { guardando.value = false }
}
</script>
<template>
  <div class="mx-auto max-w-3xl space-y-6 pb-24">
    <RouterLink :to="{ name: 'panel.hojas-vida' }" class="text-sm font-medium text-gov-blue hover:underline">← Volver a hojas de vida</RouterLink>
    <h1 class="text-xl font-semibold text-slate-900">{{ esNuevo ? 'Nueva hoja de vida' : 'Editar hoja de vida' }}</h1>
    <p v-if="cargando" class="text-sm text-slate-600">Cargando…</p>
    <form v-else class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" @submit.prevent="guardar">
      <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <fieldset :disabled="soloLectura" class="grid gap-4 sm:grid-cols-2 border-0 p-0">
        <SelectField v-model="form.persona_id" label="Aspirante" :opciones="(referencias?.personas ?? []).map((p) => ({ valor: String(p.id), etiqueta: p.nombres_apellidos }))" required :error="errores.persona_id" />
        <FormField v-model="form.cargo_aspirado" label="Cargo al que aspira" required :error="errores.cargo_aspirado" />
        <FormField v-model="form.proceso" label="Proceso" />
        <FormField v-model="form.correo_comentarios" type="email" label="Correo para comentarios" required :error="errores.correo_comentarios" />
        <FormField v-model="form.documento_url" type="text" label="URL de la hoja de vida" :error="errores.documento_url" />
        <label class="flex items-center gap-2 text-sm"><input v-model="form.publicar" type="checkbox" :true-value="'true'" :false-value="'false'"> Publicar</label>
      </fieldset>
      <div v-if="!soloLectura" class="flex justify-end gap-3"><RouterLink :to="{ name: 'panel.hojas-vida' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300">Cancelar</RouterLink><BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton></div>
    </form>
  </div>
</template>
