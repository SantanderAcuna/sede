<script setup lang="ts">
/**
 * Entidades de la sede: la raíz (la Alcaldía) y sus entes adscritos.
 *
 * La raíz es única y no se crea desde aquí; lo que se administra en esta
 * pantalla son los entes descentralizados que cuelgan de ella, con su misión y
 * visión. La jerarquía es de dos niveles y el servidor la vuelve a validar.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import * as apiEntidades from '@/api/entidades'
import type { EntidadPanelInput, EntidadPanelItem } from '@/api/entidades'

const entidades = ref<EntidadPanelItem[]>([])
const cargando = ref(true)
const aviso = ref<string | null>(null)
const error = ref<string | null>(null)
const guardando = ref(false)

const idEnEdicion = ref<number | null>(null)
const form = reactive({ nombre: '', sigla: '', nit: '', mision: '', vision: '', entidad_padre_id: '' })

const raiz = computed(() => entidades.value.find((e) => e.entidad_padre_id === null) ?? null)
const nombrePorId = computed(() => new Map(entidades.value.map((e) => [e.id, e.nombre])))

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    entidades.value = (await apiEntidades.listar()).data
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudieron cargar las entidades.'
  } finally {
    cargando.value = false
  }
}

function limpiar(): void {
  idEnEdicion.value = null
  form.nombre = ''
  form.sigla = ''
  form.nit = ''
  form.mision = ''
  form.vision = ''
  form.entidad_padre_id = raiz.value ? String(raiz.value.id) : ''
}

onMounted(async () => {
  await cargar()
  limpiar()
})

function editar(entidad: EntidadPanelItem): void {
  idEnEdicion.value = entidad.id
  form.nombre = entidad.nombre
  form.sigla = entidad.sigla ?? ''
  form.nit = entidad.nit ?? ''
  form.mision = entidad.mision ?? ''
  form.vision = entidad.vision ?? ''
  form.entidad_padre_id = entidad.entidad_padre_id === null ? '' : String(entidad.entidad_padre_id)
}

async function guardar(): Promise<void> {
  if (form.nombre.trim() === '') return
  guardando.value = true
  error.value = null
  try {
    const cuerpo: EntidadPanelInput = {
      nombre: form.nombre.trim(),
      sigla: form.sigla.trim() === '' ? null : form.sigla.trim(),
      nit: form.nit.trim() === '' ? null : form.nit.trim(),
      mision: form.mision.trim() === '' ? null : form.mision.trim(),
      vision: form.vision.trim() === '' ? null : form.vision.trim(),
      entidad_padre_id: form.entidad_padre_id === '' ? null : Number(form.entidad_padre_id),
    }
    if (idEnEdicion.value === null) await apiEntidades.crear(cuerpo)
    else await apiEntidades.actualizar(idEnEdicion.value, cuerpo)
    aviso.value = 'Entidades actualizadas.'
    limpiar()
    await cargar()
    limpiar()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo guardar la entidad.'
  } finally {
    guardando.value = false
  }
}

async function retirar(entidad: EntidadPanelItem): Promise<void> {
  if (entidad.entidad_padre_id === null) return
  const motivo = window.prompt('Motivo del retiro (opcional):') ?? null
  if (!window.confirm(`Se retirará «${entidad.nombre}». ¿Continuar?`)) return
  try {
    await apiEntidades.retirar(entidad.id, motivo)
    aviso.value = 'Entidad retirada.'
    await cargar()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo retirar la entidad.'
  }
}
</script>

<template>
  <section class="space-y-6">
    <header>
      <h1 class="text-2xl font-semibold">Entidades y entes adscritos</h1>
      <p class="text-sm text-ink-muted">
        La raíz es la Alcaldía y no se crea desde aquí. Los entes adscritos cuelgan de ella y se publican con su misión y visión.
      </p>
      <p v-if="aviso" class="text-sm text-green-700">{{ aviso }}</p>
      <p v-if="error" class="text-sm text-red-700">{{ error }}</p>
    </header>

    <p v-if="cargando" class="text-sm">Cargando…</p>
    <table v-else class="w-full border-collapse text-sm">
      <thead>
        <tr class="border-b text-left">
          <th class="p-2">ID</th>
          <th class="p-2">Nombre</th>
          <th class="p-2">Sigla</th>
          <th class="p-2">NIT</th>
          <th class="p-2">Entidad padre</th>
          <th class="p-2">Acción</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="entidad in entidades" :key="entidad.id" class="border-b">
          <td class="p-2">{{ entidad.id }}</td>
          <td class="p-2">{{ entidad.nombre }}</td>
          <td class="p-2">{{ entidad.sigla ?? '' }}</td>
          <td class="p-2">{{ entidad.nit ?? '' }}</td>
          <td class="p-2">{{ entidad.entidad_padre_id === null ? '— (raíz)' : nombrePorId.get(entidad.entidad_padre_id) ?? '' }}</td>
          <td class="whitespace-nowrap p-2">
            <button type="button" class="text-blue-700" @click="editar(entidad)">Editar</button>
            <button v-if="entidad.entidad_padre_id !== null" type="button" class="ml-3 text-red-700" @click="retirar(entidad)">Retirar</button>
          </td>
        </tr>
      </tbody>
    </table>

    <form class="space-y-4 rounded border p-4" @submit.prevent="guardar">
      <h2 class="text-lg font-semibold">{{ idEnEdicion === null ? 'Nuevo ente adscrito' : 'Editar entidad' }}</h2>
      <div class="grid gap-4 md:grid-cols-2">
        <label class="block text-sm">
          <span class="font-medium">Nombre *</span>
          <input v-model="form.nombre" required class="mt-1 block w-full rounded border p-2" />
        </label>
        <label class="block text-sm">
          <span class="font-medium">Sigla</span>
          <input v-model="form.sigla" class="mt-1 block w-full rounded border p-2" />
        </label>
        <label class="block text-sm">
          <span class="font-medium">NIT</span>
          <input v-model="form.nit" class="mt-1 block w-full rounded border p-2" />
        </label>
        <label class="block text-sm">
          <span class="font-medium">Entidad padre</span>
          <select v-model="form.entidad_padre_id" class="mt-1 block w-full rounded border p-2">
            <option value="">— (raíz; solo si no existe) —</option>
            <option v-for="entidad in entidades.filter((e) => e.entidad_padre_id === null)" :key="entidad.id" :value="String(entidad.id)">
              {{ entidad.nombre }}
            </option>
          </select>
        </label>
        <label class="block text-sm md:col-span-2">
          <span class="font-medium">Misión</span>
          <textarea v-model="form.mision" rows="3" class="mt-1 block w-full rounded border p-2" />
        </label>
        <label class="block text-sm md:col-span-2">
          <span class="font-medium">Visión</span>
          <textarea v-model="form.vision" rows="3" class="mt-1 block w-full rounded border p-2" />
        </label>
      </div>
      <div class="flex gap-3">
        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white" :disabled="guardando">
          {{ guardando ? 'Guardando…' : 'Guardar' }}
        </button>
        <button type="button" class="rounded border px-4 py-2" @click="limpiar">Cancelar</button>
      </div>
    </form>
  </section>
</template>
