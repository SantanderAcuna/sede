<script setup lang="ts">
/**
 * Los campos de un formulario del sitio (F7.6d): ver, agregar, editar, ordenar y quitar.
 *
 * Los datos del formulario (nombre, ruta de envío, mensajes) se editan en la lista; aquí se administran sus campos. Subir y
 * bajar cambia el orden sin arrastrar, para que funcione con teclado y lector de pantalla. Quitar un campo pide confirmación.
 * Quién puede ver o editar lo decide el servidor (`formularios.ver` y `formularios.editar`).
 */
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { toast } from 'vue3-toastify'
import { actualizarCampo, agregarCampo, obtenerFormulario, ordenarCampos, quitarCampo } from '@/api/formularios'
import type { CampoAdmin, FormularioAdmin } from '@/api/formularios'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import CampoFormulario from './formularios/CampoFormulario.vue'
import { cuerpoDeCampo, etiquetaDeTipoDeCampo, moverId, valoresDeCampo, valoresVaciosDeCampo, type ValoresDeCampo } from './formularios-logica'
import { erroresDeValidacion } from './pagina-editor-logica'

const { puedeEditar } = usePermisosDeModulo('formularios')
const ruta = useRoute()
const uuid = computed(() => String(ruta.params.uuid ?? ''))

const formulario = ref<FormularioAdmin | null>(null)
const cargando = ref(true)
const error = ref<string | null>(null)
const campos = computed<CampoAdmin[]>(() => formulario.value?.campos ?? [])

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    formulario.value = await obtenerFormulario(uuid.value)
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudo cargar el formulario.')
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

// ── Alta y edición de un campo ────────────────────────────────────────────────
const abierto = ref(false)
const editando = ref<CampoAdmin | null>(null)
const guardando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const iniciales = computed<ValoresDeCampo>(() => (editando.value === null ? valoresVaciosDeCampo() : valoresDeCampo(editando.value)))

function abrir(destino: CampoAdmin | null): void {
  editando.value = destino
  erroresDelServidor.value = {}
  abierto.value = true
}

function cerrar(): void {
  abierto.value = false
  editando.value = null
}

async function guardar(valores: ValoresDeCampo): Promise<void> {
  erroresDelServidor.value = {}
  guardando.value = true
  try {
    if (editando.value === null) await agregarCampo(uuid.value, cuerpoDeCampo(valores))
    else await actualizarCampo(uuid.value, editando.value.id, cuerpoDeCampo(valores))
    toast.success(editando.value === null ? 'Campo agregado.' : 'Campo guardado.')
    cerrar()
    await cargar()
  } catch (e) {
    erroresDelServidor.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelServidor.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar el campo.'), OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
  }
}

// ── Orden ─────────────────────────────────────────────────────────────────────
async function mover(campo: CampoAdmin, hacia: -1 | 1): Promise<void> {
  try {
    await ordenarCampos(
      uuid.value,
      moverId(
        campos.value.map((c) => c.id),
        campo.id,
        hacia,
      ),
    )
    await cargar()
  } catch (e) {
    toast.error(mensajeDeError(e, 'No se pudo cambiar el orden.'), OPCIONES_DE_ERROR)
  }
}

// ── Quitar ────────────────────────────────────────────────────────────────────
const porQuitar = ref<CampoAdmin | null>(null)
const quitando = ref(false)
const errorAlQuitar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porQuitar.value !== null,
  set: (abierto: boolean) => {
    if (!abierto) porQuitar.value = null
  },
})

async function quitar(): Promise<void> {
  const destino = porQuitar.value
  if (destino === null) return
  quitando.value = true
  errorAlQuitar.value = null
  try {
    await quitarCampo(uuid.value, destino.id)
    porQuitar.value = null
    toast.success('Campo quitado.')
    await cargar()
  } catch (e) {
    errorAlQuitar.value = mensajeDeError(e, 'No se pudo quitar el campo.')
  } finally {
    quitando.value = false
  }
}
</script>

<template>
  <div class="min-w-0 max-w-full space-y-5">
    <nav aria-label="Ruta de navegación">
      <RouterLink :to="{ name: 'panel.formularios' }" class="text-sm text-gov-blue underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
        >← Volver a los formularios</RouterLink
      >
    </nav>

    <p v-if="cargando && formulario === null" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando el formulario…</p>
    <div v-else-if="error && formulario === null" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar el formulario</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>

    <template v-else-if="formulario">
      <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold text-text">{{ formulario.nombre }}</h1>
          <p class="mt-1 text-sm text-text-muted">
            {{ formulario.clave }} · se envía por POST a {{ formulario.accion }}
            <BaseBadge class="ml-1" :variant="formulario.activo ? 'success' : 'neutral'">{{ formulario.activo ? 'Activo' : 'Desactivado' }}</BaseBadge>
          </p>
        </div>
        <BaseButton v-if="puedeEditar && !abierto" @click="abrir(null)">Agregar un campo</BaseButton>
      </header>

      <CampoFormulario
        v-if="abierto"
        :key="editando?.id ?? 'nuevo'"
        :inicial="iniciales"
        :al-crear="editando === null"
        :guardando="guardando"
        :errores-del-servidor="erroresDelServidor"
        @guardar="guardar"
        @cancelar="cerrar"
      />

      <section aria-labelledby="campos-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2 id="campos-lista" class="text-base font-semibold text-text">Campos</h2>

        <EmptyState v-if="campos.length === 0" title="Este formulario aún no tiene campos" subtitle="Agregue los campos que la persona debe llenar." />
        <div v-else class="relative overflow-x-auto">
          <table class="w-full min-w-[40rem] text-left text-sm">
            <caption class="sr-only">
              Campos del formulario, en el orden en que se muestran
            </caption>
            <thead class="border-b border-border text-text-muted">
              <tr>
                <th scope="col" class="py-2 pr-3 font-medium">Campo</th>
                <th scope="col" class="py-2 pr-3 font-medium">Tipo</th>
                <th scope="col" class="py-2 pr-3 font-medium">Detalle</th>
                <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="(campo, indice) in campos" :key="campo.id" class="align-top">
                <td class="py-3 pr-3">
                  <p class="font-medium text-text">{{ campo.etiqueta }}</p>
                  <p class="text-xs text-text-muted">{{ campo.nombre }}</p>
                </td>
                <td class="py-3 pr-3 text-text-muted">{{ etiquetaDeTipoDeCampo(campo.tipo.codigo) }}</td>
                <td class="py-3 pr-3">
                  <BaseBadge v-if="campo.requerido" variant="info">Obligatorio</BaseBadge>
                  <p v-if="campo.opciones.length > 0" class="text-xs text-text-muted">{{ campo.opciones.length }} {{ campo.opciones.length === 1 ? 'opción' : 'opciones' }}</p>
                  <p v-if="campo.patron_validacion" class="text-xs text-text-muted">Con patrón de validación</p>
                </td>
                <td class="py-3 text-right">
                  <div v-if="puedeEditar" class="flex flex-wrap justify-end gap-2">
                    <BaseButton variant="outline" size="sm" :disabled="indice === 0" :aria-label="`Subir el campo ${campo.etiqueta}`" @click="mover(campo, -1)">Subir</BaseButton>
                    <BaseButton variant="outline" size="sm" :disabled="indice === campos.length - 1" :aria-label="`Bajar el campo ${campo.etiqueta}`" @click="mover(campo, 1)">Bajar</BaseButton>
                    <BaseButton variant="outline" size="sm" :aria-label="`Editar el campo ${campo.etiqueta}`" @click="abrir(campo)">Editar</BaseButton>
                    <BaseButton variant="outline" size="sm" :aria-label="`Quitar el campo ${campo.etiqueta}`" @click="porQuitar = campo">Quitar</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <ConfirmModal v-model="dialogoAbierto" title="¿Quitar este campo?" confirmar="Sí, quitar" :cargando="quitando" :error="errorAlQuitar" @confirmar="quitar">
      <p v-if="porQuitar" class="text-sm text-text">El campo «{{ porQuitar.etiqueta }}» dejará de mostrarse en el formulario y se perderán sus opciones. No se puede deshacer.</p>
    </ConfirmModal>
  </div>
</template>
