<script setup lang="ts">
/** Alta/edición de escala salarial (F3). */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiEscalas from '@/api/escalas'
import { dejarAviso } from '../avisos'

const ruta = useRoute(); const enrutador = useRouter()
const id = ref<number | null>(typeof ruta.params.id === 'string' ? Number(ruta.params.id) : null)
const esNuevo = computed(() => id.value === null)
const { puedeCrear, puedeEditar } = usePermisosDeModulo('escalas')
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)
const form = reactive({ codigo: '', grado: '', categoria: '', valor: '', publicar: 'true' })
const cargando = ref(true); const guardando = ref(false); const error = ref<string | null>(null); const errores = ref<Record<string, string>>({})
onMounted(async () => {
  try { if (!esNuevo.value) { if (id.value === null) throw new Error('No se indicó la escala.')
      const e = await apiEscalas.obtener(id.value); form.codigo = e.codigo; form.grado = e.grado ?? ''; form.categoria = e.categoria ?? ''; form.valor = e.valor ?? ''; form.publicar = String(e.fecha_publicacion !== null) } } catch (e) { error.value = e instanceof Error ? e.message : 'No se pudo cargar.' } finally { cargando.value = false }
})
async function guardar(): Promise<void> {
  guardando.value = true; errores.value = {}; error.value = null
  const datos: apiEscalas.EscalaInput = { codigo: form.codigo.trim(), grado: form.grado || null, categoria: form.categoria || null, valor: form.valor === '' ? null : Number(form.valor), publicar: form.publicar === 'true' }
  try { if (esNuevo.value) await apiEscalas.crear(datos); else if (id.value) await apiEscalas.actualizar(id.value, datos); dejarAviso(esNuevo.value ? 'Escala creada.' : 'Escala actualizada.'); await enrutador.push({ name: 'panel.escalas' }) } catch (e) { const er = e as { response?: { data?: { errors?: Record<string, string[]> } } }; if (er.response?.data?.errors) { errores.value = Object.fromEntries(Object.entries(er.response.data.errors).map(([k, v]) => [k, v[0] ?? ''])); } else error.value = e instanceof Error ? e.message : 'No se pudo guardar.' } finally { guardando.value = false }
}
</script>
<template>
  <div class="mx-auto max-w-3xl space-y-6 pb-24">
    <RouterLink :to="{ name: 'panel.escalas' }" class="text-sm font-medium text-gov-blue hover:underline">← Volver a escalas</RouterLink>
    <h1 class="text-xl font-semibold text-slate-900">{{ esNuevo ? 'Nueva escala salarial' : 'Editar escala salarial' }}</h1>
    <p v-if="cargando" class="text-sm text-slate-600">Cargando…</p>
    <form v-else class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" @submit.prevent="guardar">
      <p v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ error }}</p>
      <fieldset :disabled="soloLectura" class="grid gap-4 sm:grid-cols-2 border-0 p-0">
        <FormField v-model="form.codigo" label="Código" required :error="errores.codigo" />
        <FormField v-model="form.categoria" label="Categoría" />
        <FormField v-model="form.grado" label="Grado" />
        <FormField v-model="form.valor" type="number" label="Valor (COP)" />
        <label class="flex items-center gap-2 text-sm"><input v-model="form.publicar" type="checkbox" :true-value="'true'" :false-value="'false'"> Publicada</label>
      </fieldset>
      <div v-if="!soloLectura" class="flex justify-end gap-3"><RouterLink :to="{ name: 'panel.escalas' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300">Cancelar</RouterLink><BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton></div>
    </form>
  </div>
</template>
