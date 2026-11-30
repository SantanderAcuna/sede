<script setup lang="ts">
/**
 * Catálogos de la Fase 1: dependencias, contactos y sedes (T11).
 *
 * Una sola pantalla parametrizada por `recurso`; el formulario se genera desde
 * `CAMPOS`. La lista y el formulario piden al servidor: el panel nunca decide
 * qué datos institucionales existen.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import * as apiContactos from '@/api/contactos'
import * as apiDependencias from '@/api/dependencias'
import * as apiSedes from '@/api/sedes'
import type { ContactoInput, ContactoPanelItem } from '@/api/contactos'
import type { DependenciaInput, DependenciaPanelItem } from '@/api/dependencias'
import type { SedeInput, SedePanelItem } from '@/api/sedes'
import { CAMPOS, cuerpoDesde, validar, type CampoCatalogo, type RecursoCatalogo } from './catalogos-logica'

const props = defineProps<{ recurso: RecursoCatalogo }>()

const TITULOS: Record<RecursoCatalogo, string> = {
  dependencias: 'Dependencias',
  contactos: 'Contactos de la entidad',
  sedes: 'Sedes físicas',
}

const campos = computed<CampoCatalogo[]>(() => CAMPOS[props.recurso])
const titulo = computed(() => TITULOS[props.recurso])

const filas = ref<Array<Record<string, unknown>>>([])
const cargando = ref(true)
const errorCarga = ref<string | null>(null)
const aviso = ref<string | null>(null)

const datos = reactive<Record<string, string>>({})
const idEnEdicion = ref<number | null>(null)
const problemas = ref<Array<{ campo: string; mensaje: string }>>([])
const guardando = ref(false)
const errorGuardar = ref<string | null>(null)

function limpiarFormulario(): void {
  idEnEdicion.value = null
  problemas.value = []
  errorGuardar.value = null
  for (const campo of campos.value) {
    datos[campo.clave] = ''
  }
}

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    if (props.recurso === 'dependencias') {
      filas.value = (await apiDependencias.listar()).data as unknown as Array<Record<string, unknown>>
    } else if (props.recurso === 'contactos') {
      filas.value = (await apiContactos.listar()).data as unknown as Array<Record<string, unknown>>
    } else {
      filas.value = (await apiSedes.listar()).data as unknown as Array<Record<string, unknown>>
    }
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el catálogo.'
  } finally {
    cargando.value = false
  }
}

onMounted(() => {
  limpiarFormulario()
  void cargar()
})

function editar(fila: Record<string, unknown>): void {
  limpiarFormulario()
  idEnEdicion.value = Number(fila.id)
  for (const campo of campos.value) {
    const valor = fila[campo.clave]
    datos[campo.clave] = campo.tipo === 'booleano' ? (valor ? 'true' : 'false') : String(valor ?? '')
  }
}

async function guardar(): Promise<void> {
  problemas.value = validar(props.recurso, datos)
  if (problemas.value.length > 0) return

  guardando.value = true
  errorGuardar.value = null
  try {
    const cuerpo = cuerpoDesde(props.recurso, datos)
    if (props.recurso !== 'contactos') {
      cuerpo.entidad_id = Number(entidadId.value)
    }
    if (props.recurso === 'dependencias') {
      if (idEnEdicion.value === null) await apiDependencias.crear(cuerpo as unknown as DependenciaInput)
      else await apiDependencias.actualizar(idEnEdicion.value, cuerpo as unknown as DependenciaInput)
    } else if (props.recurso === 'contactos') {
      if (idEnEdicion.value === null) await apiContactos.crear(cuerpo as unknown as ContactoInput)
      else await apiContactos.actualizar(idEnEdicion.value, cuerpo as unknown as ContactoInput)
    } else {
      if (idEnEdicion.value === null) await apiSedes.crear(cuerpo as unknown as SedeInput)
      else await apiSedes.actualizar(idEnEdicion.value, cuerpo as unknown as SedeInput)
    }
    aviso.value = 'Catálogo actualizado.'
    limpiarFormulario()
    await cargar()
  } catch (e) {
    errorGuardar.value = e instanceof Error ? e.message : 'No se pudo guardar.'
  } finally {
    guardando.value = false
  }
}

async function retirar(fila: Record<string, unknown>): Promise<void> {
  const id = Number(fila.id)
  const motivo = window.prompt('Motivo del retiro (opcional):') ?? null
  if (!window.confirm('El registro dejará de publicarse. ¿Continuar?')) return
  try {
    if (props.recurso === 'dependencias') await apiDependencias.retirar(id, motivo)
    else if (props.recurso === 'contactos') await apiContactos.retirar(id, motivo)
    else await apiSedes.retirar(id, motivo)
    aviso.value = 'Registro retirado.'
    await cargar()
  } catch (e) {
    errorGuardar.value = e instanceof Error ? e.message : 'No se pudo retirar.'
  }
}

function valorVisible(fila: Record<string, unknown>, campo: CampoCatalogo): string {
  const valor = fila[campo.clave]
  if (campo.tipo === 'booleano') return valor ? 'Sí' : 'No'
  return valor === null || valor === undefined ? '' : String(valor)
}

/** La entidad raíz y las dependencias sedes necesitan ids que la persona no teclea. */
const entidadId = ref('1')
</script>

<template>
  <section class="space-y-6">
    <header>
      <h1 class="text-2xl font-semibold">{{ titulo }}</h1>
      <p v-if="aviso" class="text-sm text-green-700">{{ aviso }}</p>
      <p v-if="errorCarga" class="text-sm text-red-700">{{ errorCarga }}</p>
    </header>

    <p v-if="cargando" class="text-sm">Cargando…</p>
    <table v-else class="w-full border-collapse text-sm">
      <thead>
        <tr class="border-b text-left">
          <th class="p-2">ID</th>
          <th v-for="campo in campos" :key="campo.clave" class="p-2">{{ campo.etiqueta }}</th>
          <th class="p-2">Acción</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="fila in filas" :key="String(fila.id)" class="border-b">
          <td class="p-2">{{ fila.id }}</td>
          <td v-for="campo in campos" :key="campo.clave" class="p-2">{{ valorVisible(fila, campo) }}</td>
          <td class="p-2">
            <button type="button" class="text-blue-700" @click="editar(fila)">Editar</button>
            <button type="button" class="ml-3 text-red-700" @click="retirar(fila)">Retirar</button>
          </td>
        </tr>
      </tbody>
    </table>

    <form class="space-y-4 rounded border p-4" @submit.prevent="guardar">
      <h2 class="text-lg font-semibold">{{ idEnEdicion === null ? 'Nuevo registro' : 'Editar registro' }}</h2>

      <p v-if="errorGuardar" class="text-sm text-red-700">{{ errorGuardar }}</p>

      <div class="grid gap-4 md:grid-cols-2">
        <label v-for="campo in campos" :key="campo.clave" class="block text-sm">
          <span class="font-medium">{{ campo.etiqueta }}<span v-if="campo.obligatorio"> *</span></span>
          <input
            v-if="campo.tipo !== 'booleano'"
            v-model="datos[campo.clave]"
            :type="campo.tipo === 'numero' ? 'number' : campo.tipo === 'correo' ? 'email' : 'text'"
            class="mt-1 block w-full rounded border p-2"
          />
          <input
            v-else
            type="checkbox"
            class="mt-2"
            :checked="datos[campo.clave] === 'true'"
            @change="datos[campo.clave] = ($event.target as HTMLInputElement).checked ? 'true' : 'false'"
          />
          <span v-if="problemas.some((p) => p.campo === campo.clave)" class="text-red-700">
            {{ problemas.find((p) => p.campo === campo.clave)?.mensaje }}
          </span>
        </label>

        <label class="block text-sm">
          <span class="font-medium">ID de la entidad raíz<span> *</span></span>
          <input v-model="entidadId" type="number" class="mt-1 block w-full rounded border p-2" />
        </label>
      </div>

      <div class="flex gap-3">
        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white" :disabled="guardando">
          {{ guardando ? 'Guardando…' : 'Guardar' }}
        </button>
        <button type="button" class="rounded border px-4 py-2" @click="limpiarFormulario">Cancelar</button>
      </div>
    </form>
  </section>
</template>
