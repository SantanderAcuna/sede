<script setup lang="ts">
/**
 * Catálogos de la Fase 1: dependencias, contactos y sedes.
 *
 * Una sola pantalla parametrizada por `recurso`. Los formularios usan los
 * catálogos del servidor para elegir entidad, dependencia padre, tipo de
 * contacto, sede y territorio; nadie teclea ids. La jerarquía se respeta desde
 * el formulario: las dependencias hijas se filtran por la entidad elegida.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import * as apiContactos from '@/api/contactos'
import * as apiDependencias from '@/api/dependencias'
import * as apiSedes from '@/api/sedes'
import * as apiReferencias from '@/api/referencias'
import type { ContactoInput } from '@/api/contactos'
import type { DependenciaInput } from '@/api/dependencias'
import type { SedeInput } from '@/api/sedes'
import type { Referencias } from '@/api/referencias'
import {
  CAMPOS,
  DIAS,
  cuerpoDesde,
  validar,
  type CampoCatalogo,
  type HorarioFormulario,
  type RecursoCatalogo,
} from './catalogos-logica'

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

const referencias = ref<Referencias | null>(null)
const datos = reactive<Record<string, string>>({})
const horarios = ref<HorarioFormulario[]>([])
const idEnEdicion = ref<number | null>(null)
const problemas = ref<Array<{ campo: string; mensaje: string }>>([])
const guardando = ref(false)
const errorGuardar = ref<string | null>(null)

function limpiarFormulario(): void {
  idEnEdicion.value = null
  problemas.value = []
  errorGuardar.value = null
  horarios.value = []
  for (const campo of campos.value) {
    datos[campo.clave] = campo.tipo === 'booleano' ? 'false' : ''
  }
  // La entidad raíz es el valor por omisión cuando hay una sola.
  const entidades = referencias.value?.entidades ?? []
  const raiz = entidades.find((e) => e.entidad_padre_id === null) ?? entidades[0]
  if (raiz && 'entidad_id' in datos) datos.entidad_id = String(raiz.id)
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

onMounted(async () => {
  try {
    referencias.value = await apiReferencias.obtener()
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudieron cargar los catálogos auxiliares.'
  }
  limpiarFormulario()
  await cargar()
})

function opciones(campo: CampoCatalogo): Array<{ id: number; nombre: string }> {
  const r = referencias.value
  if (!r || !campo.fuente) return []
  if (campo.fuente === 'entidades') {
    return r.entidades.map((e) => ({ id: e.id, nombre: `${e.nombre ?? `Entidad ${e.id}`}${e.entidad_padre_id === null ? ' (raíz)' : ''}` }))
  }
  if (campo.fuente === 'departamentos') {
    return r.departamentos.map((d) => ({ id: d.id, nombre: `${d.codigo} · ${d.nombre}` }))
  }
  if (campo.fuente === 'tiposContacto') {
    return r.tipos_contacto.map((t) => ({ id: t.id, nombre: `${t.nombre} (${t.codigo})` }))
  }
  if (campo.fuente === 'sedes') {
    return r.sedes.map((s) => ({ id: s.id, nombre: s.nombre ?? `Sede ${s.id}` }))
  }
  if (campo.fuente === 'dependencias') {
    const entidad = Number(datos.entidad_id)
    return r.dependencias
      .filter((d) => !entidad || d.entidad_id === entidad)
      .map((d) => ({ id: d.id, nombre: d.nombre ?? `Dependencia ${d.id}` }))
  }
  const departamento = Number(datos.departamento_id)
  return r.municipios
    .filter((m) => !departamento || m.departamento_id === departamento)
    .map((m) => ({ id: m.id, nombre: `${m.codigo} · ${m.nombre}` }))
}

function editar(fila: Record<string, unknown>): void {
  limpiarFormulario()
  idEnEdicion.value = Number(fila.id)
  for (const campo of campos.value) {
    const valor = fila[campo.clave] ?? (fila.padre_id as unknown)
    datos[campo.clave] = campo.tipo === 'booleano' ? (valor ? 'true' : 'false') : String(valor ?? '')
  }
  if (props.recurso === 'dependencias' && fila.padre_id !== undefined) {
    datos.dependencia_padre_id = String(fila.padre_id ?? '')
  }
  if (props.recurso === 'sedes') {
    const franjas = (fila.horarios as Array<{ dia_semana: number; hora_inicio: string; hora_fin: string }> | undefined) ?? []
    horarios.value = franjas.map((h) => ({ dia_semana: String(h.dia_semana), hora_inicio: String(h.hora_inicio).slice(0, 5), hora_fin: String(h.hora_fin).slice(0, 5) }))
  }
}

async function guardar(): Promise<void> {
  problemas.value = validar(props.recurso, datos, horarios.value)
  if (problemas.value.length > 0) return

  guardando.value = true
  errorGuardar.value = null
  try {
    const cuerpo = cuerpoDesde(props.recurso, datos, horarios.value)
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
  if (campo.fuente) {
    const opcion = opciones(campo).find((o) => o.id === Number(valor))
    if (opcion) return opcion.nombre
  }
  return valor === null || valor === undefined ? '' : String(valor)
}

function agregarHorario(): void {
  horarios.value.push({ dia_semana: '1', hora_inicio: '08:00', hora_fin: '12:00' })
}

function quitarHorario(indice: number): void {
  horarios.value.splice(indice, 1)
}
</script>

<template>
  <section class="space-y-6">
    <header>
      <h1 class="text-2xl font-semibold">{{ titulo }}</h1>
      <p v-if="aviso" class="text-sm text-green-700">{{ aviso }}</p>
      <p v-if="errorCarga" class="text-sm text-red-700">{{ errorCarga }}</p>
    </header>

    <p v-if="cargando" class="text-sm">Cargando…</p>
    <div v-else class="overflow-x-auto">
      <table class="w-full border-collapse text-sm">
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
            <td class="whitespace-nowrap p-2">
              <button type="button" class="text-blue-700" @click="editar(fila)">Editar</button>
              <button type="button" class="ml-3 text-red-700" @click="retirar(fila)">Retirar</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <form class="space-y-4 rounded border p-4" @submit.prevent="guardar">
      <h2 class="text-lg font-semibold">{{ idEnEdicion === null ? 'Nuevo registro' : 'Editar registro' }}</h2>

      <p v-if="errorGuardar" class="text-sm text-red-700">{{ errorGuardar }}</p>

      <div class="grid gap-4 md:grid-cols-2">
        <label v-for="campo in campos" :key="campo.clave" class="block text-sm">
          <span class="font-medium">{{ campo.etiqueta }}<span v-if="campo.obligatorio"> *</span></span>
          <select
            v-if="campo.tipo === 'seleccion'"
            v-model="datos[campo.clave]"
            class="mt-1 block w-full rounded border p-2"
            @change="campo.clave === 'entidad_id' ? (datos.dependencia_padre_id = '') : null"
          >
            <option value="">{{ campo.obligatorio ? 'Seleccione…' : 'Sin asignar' }}</option>
            <option v-for="opcion in opciones(campo)" :key="opcion.id" :value="String(opcion.id)">{{ opcion.nombre }}</option>
          </select>
          <textarea
            v-else-if="campo.tipo === 'area'"
            v-model="datos[campo.clave]"
            rows="3"
            class="mt-1 block w-full rounded border p-2"
          />
          <input
            v-else-if="campo.tipo !== 'booleano'"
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
      </div>

      <fieldset v-if="recurso === 'sedes'" class="rounded border p-4">
        <legend class="px-2 text-sm font-medium">Horarios de atención</legend>
        <div v-for="(horario, indice) in horarios" :key="indice" class="mb-2 flex flex-wrap items-end gap-2">
          <label class="text-sm">
            <span class="block">Día</span>
            <select v-model="horario.dia_semana" class="rounded border p-2">
              <option v-for="dia in DIAS" :key="dia.id" :value="String(dia.id)">{{ dia.nombre }}</option>
            </select>
          </label>
          <label class="text-sm">
            <span class="block">Inicio</span>
            <input v-model="horario.hora_inicio" type="time" class="rounded border p-2" />
          </label>
          <label class="text-sm">
            <span class="block">Fin</span>
            <input v-model="horario.hora_fin" type="time" class="rounded border p-2" />
          </label>
          <button type="button" class="text-red-700" @click="quitarHorario(indice)">Quitar</button>
        </div>
        <button type="button" class="rounded border px-3 py-1 text-sm" @click="agregarHorario">Añadir franja</button>
        <p v-if="problemas.some((p) => p.campo.startsWith('horarios.'))" class="text-red-700">
          {{ problemas.find((p) => p.campo.startsWith('horarios.'))?.mensaje }}
        </p>
      </fieldset>

      <div class="flex gap-3">
        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white" :disabled="guardando">
          {{ guardando ? 'Guardando…' : 'Guardar' }}
        </button>
        <button type="button" class="rounded border px-4 py-2" @click="limpiarFormulario">Cancelar</button>
      </div>
    </form>
  </section>
</template>
