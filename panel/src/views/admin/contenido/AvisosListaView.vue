<script setup lang="ts">
/**
 * Avisos del sitio (F7.6b): los mensajes cortos que el sitio muestra en la cabecera, en el pie o como ventana.
 *
 * Lista con filtro por estado (paginada por el servidor), alta y edición en el mismo lugar, y retiro con su motivo.
 * Un aviso no se borra: se retira y puede reactivarse. Quién puede ver, crear, editar o retirar lo decide el servidor
 * (`avisos.ver`, `avisos.crear`, `avisos.editar`, `avisos.publicar`); aquí solo se oculta lo que no tendría efecto.
 */
import { computed, nextTick, onMounted, ref } from 'vue'
import { toast } from 'vue3-toastify'
import { actualizarAviso, crearAviso, listarAvisos, reactivarAviso, retirarAviso } from '@/api/avisos'
import type { AvisoAdmin, EstadoDeAviso } from '@/api/avisos'
import { listarSitios, obtenerCatalogosDeBloques } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import type { PageMeta } from '@/types/api'
import AvisoFormulario from './avisos/AvisoFormulario.vue'
import RetiroDeAviso from './avisos/RetiroDeAviso.vue'
import { erroresDeValidacion } from './pagina-editor-logica'
import {
  ESTADOS,
  TIPOS_DE_AVISO_POR_OMISION,
  acciones,
  cuerpoDe,
  etiquetaDeEstado,
  etiquetaDeUbicacion,
  formularioDe,
  formularioVacio,
  resumenDeVigencia,
  type FormularioDeAviso,
} from './avisos-logica'

const { puedeCrear, puedeEditar, puedePublicar } = usePermisosDeModulo('avisos')

const POR_PAGINA = 15
const VARIANTE_DE_ESTADO: Record<EstadoDeAviso, 'success' | 'info' | 'neutral' | 'warning' | 'danger'> = {
  vigente: 'success',
  programado: 'info',
  vencido: 'neutral',
  oculto: 'warning',
  retirado: 'danger',
}

const sitioUuid = ref('')
const avisos = ref<AvisoAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const tipos = ref([...TIPOS_DE_AVISO_POR_OMISION])
const cargando = ref(true)
const error = ref<string | null>(null)
const estado = ref<EstadoDeAviso | ''>('')
const pagina = ref(1)
const resumen = ref<HTMLElement | null>(null)

const vacio = computed(() => !cargando.value && error.value === null && avisos.value.length === 0)

let ultimaPeticion = 0
async function cargarAvisos(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  error.value = null
  try {
    const recibidos = await listarAvisos(sitioUuid.value, { estado: estado.value, pagina: pagina.value, porPagina: POR_PAGINA })
    if (peticion !== ultimaPeticion) return
    avisos.value = recibidos.data
    meta.value = recibidos.meta
  } catch (e) {
    if (peticion === ultimaPeticion) error.value = mensajeDeError(e, 'No se pudieron cargar los avisos.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
  }
}

/** Los tipos salen del catálogo del servidor; si no se puede leer (p. ej. sin ver páginas) se usan los sembrados. */
async function cargarTipos(): Promise<void> {
  try {
    const catalogos = await obtenerCatalogosDeBloques()
    if (catalogos.tipos_aviso.length > 0) tipos.value = catalogos.tipos_aviso.map((tipo) => ({ codigo: tipo.codigo, nombre: tipo.nombre }))
  } catch {
    // Se queda con los tipos por omisión.
  }
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    const sitios = await listarSitios()
    sitioUuid.value = (sitios.find((sitio) => !sitio.es_micrositio) ?? sitios[0])?.uuid ?? ''
    if (sitioUuid.value === '') {
      cargando.value = false
      return
    }
    await Promise.all([cargarAvisos(), cargarTipos()])
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudieron cargar los avisos.')
    cargando.value = false
  }
}

onMounted(cargar)

function filtrar(): void {
  pagina.value = 1
  void cargarAvisos()
}

async function irA(destino: number): Promise<void> {
  pagina.value = destino
  await cargarAvisos()
  await nextTick()
  resumen.value?.focus()
}

// ── Alta y edición ────────────────────────────────────────────────────────────
const abierto = ref(false)
const editando = ref<AvisoAdmin | null>(null)
const guardando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const titulo = computed(() => (editando.value === null ? 'Nuevo aviso' : 'Editar aviso'))
const iniciales = computed<FormularioDeAviso>(() => (editando.value === null ? formularioVacio() : formularioDe(editando.value)))

function abrir(destino: AvisoAdmin | null): void {
  editando.value = destino
  erroresDelServidor.value = {}
  abierto.value = true
}

function cerrar(): void {
  abierto.value = false
  editando.value = null
}

async function guardar(valores: FormularioDeAviso): Promise<void> {
  erroresDelServidor.value = {}
  guardando.value = true
  try {
    if (editando.value === null) await crearAviso(sitioUuid.value, cuerpoDe(valores))
    else await actualizarAviso(editando.value.uuid, cuerpoDe(valores))
    toast.success(editando.value === null ? 'Aviso creado.' : 'Aviso guardado.')
    cerrar()
    await cargarAvisos()
  } catch (e) {
    erroresDelServidor.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelServidor.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar el aviso.'), OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
  }
}

// ── Retirar y reactivar ───────────────────────────────────────────────────────
const porRetirar = ref<AvisoAdmin | null>(null)
const retirando = ref(false)
const errorAlRetirar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRetirar.value !== null,
  set: (abierto: boolean) => {
    if (!abierto) porRetirar.value = null
  },
})

function pedirRetiro(destino: AvisoAdmin): void {
  porRetirar.value = destino
  errorAlRetirar.value = null
}

async function retirar(motivo: string): Promise<void> {
  const destino = porRetirar.value
  if (destino === null) return
  retirando.value = true
  errorAlRetirar.value = null
  try {
    await retirarAviso(destino.uuid, motivo)
    porRetirar.value = null
    toast.success('Aviso retirado.')
    await cargarAvisos()
  } catch (e) {
    errorAlRetirar.value = mensajeDeError(e, 'No se pudo retirar el aviso.')
  } finally {
    retirando.value = false
  }
}

async function reactivar(destino: AvisoAdmin): Promise<void> {
  try {
    await reactivarAviso(destino.uuid)
    toast.success('Aviso reactivado.')
    await cargarAvisos()
  } catch (e) {
    toast.error(mensajeDeError(e, 'No se pudo reactivar el aviso.'), OPCIONES_DE_ERROR)
  }
}

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <div class="min-w-0 max-w-full space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-text">Avisos del sitio</h1>
        <p class="mt-1 max-w-2xl text-sm text-text-muted">
          Mensajes cortos que el sitio muestra en la cabecera, en el pie o como ventana, durante el periodo que usted indique. Un aviso no se borra: se retira con su motivo y puede reactivarse.
        </p>
      </div>
      <BaseButton v-if="puedeCrear && sitioUuid !== '' && !abierto" @click="abrir(null)">Nuevo aviso</BaseButton>
    </header>

    <p v-if="cargando && sitioUuid === ''" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando los avisos…</p>
    <div v-else-if="error && sitioUuid === ''" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudieron cargar los avisos</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-surface ring-1 ring-border">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, sus avisos aparecerán aquí." />
    </div>

    <template v-else>
      <AvisoFormulario
        v-if="abierto"
        :key="editando?.uuid ?? 'nuevo'"
        :inicial="iniciales"
        :tipos="tipos"
        :al-crear="editando === null"
        :guardando="guardando"
        :titulo="titulo"
        :errores-del-servidor="erroresDelServidor"
        @guardar="guardar"
        @cancelar="cerrar"
      />

      <section aria-labelledby="avisos-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2
          id="avisos-lista"
          ref="resumen"
          tabindex="-1"
          class="text-base font-semibold text-text focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
        >
          Avisos
        </h2>

        <div class="sm:w-60">
          <label for="avisos-estado" class="text-sm font-medium text-text">Estado</label>
          <select id="avisos-estado" v-model="estado" :class="CLASE_CAMPO" @change="filtrar">
            <option value="">Todos</option>
            <option v-for="opcion in ESTADOS" :key="opcion.valor" :value="opcion.valor">{{ opcion.etiqueta }}</option>
          </select>
        </div>

        <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando…</p>
        <div v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
          <p class="text-sm text-red-800">{{ error }}</p>
          <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarAvisos">Reintentar</BaseButton>
        </div>
        <EmptyState
          v-else-if="vacio"
          :title="estado === '' ? 'Aún no hay avisos' : 'Ningún aviso en ese estado'"
          :subtitle="estado === '' ? 'Los avisos que se creen aparecerán aquí.' : 'Pruebe con otro estado.'"
        />
        <div v-else class="relative overflow-x-auto">
          <table class="w-full min-w-[40rem] text-left text-sm">
            <caption class="sr-only">
              Avisos del sitio
            </caption>
            <thead class="border-b border-border text-text-muted">
              <tr>
                <th scope="col" class="py-2 pr-3 font-medium">Mensaje</th>
                <th scope="col" class="py-2 pr-3 font-medium">Estado</th>
                <th scope="col" class="py-2 pr-3 font-medium">Dónde y cuándo</th>
                <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="fila in avisos" :key="fila.uuid" class="align-top">
                <td class="max-w-xs py-3 pr-3">
                  <p class="break-words font-medium text-text">{{ fila.mensaje }}</p>
                  <p class="text-xs text-text-muted">{{ fila.tipo.nombre }}</p>
                  <p v-if="fila.motivo_retiro" class="mt-1 text-xs text-text-muted">Motivo del retiro: {{ fila.motivo_retiro }}</p>
                </td>
                <td class="py-3 pr-3">
                  <BaseBadge :variant="VARIANTE_DE_ESTADO[fila.estado]">{{ etiquetaDeEstado(fila.estado) }}</BaseBadge>
                </td>
                <td class="py-3 pr-3 text-text-muted">
                  <p>{{ etiquetaDeUbicacion(fila.ubicacion) }}</p>
                  <p class="text-xs">{{ resumenDeVigencia(fila) }}</p>
                </td>
                <td class="py-3 text-right">
                  <div class="flex flex-wrap justify-end gap-2">
                    <BaseButton v-if="puedeEditar && acciones(fila).editar" variant="outline" size="sm" :aria-label="`Editar el aviso: ${fila.mensaje}`" @click="abrir(fila)">Editar</BaseButton>
                    <BaseButton v-if="puedePublicar && acciones(fila).retirar" variant="outline" size="sm" :aria-label="`Retirar el aviso: ${fila.mensaje}`" @click="pedirRetiro(fila)"
                      >Retirar</BaseButton
                    >
                    <BaseButton v-if="puedePublicar && acciones(fila).reactivar" variant="outline" size="sm" :aria-label="`Reactivar el aviso: ${fila.mensaje}`" @click="reactivar(fila)"
                      >Reactivar</BaseButton
                    >
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <nav v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3" aria-label="Paginación de los avisos">
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
          <span class="text-sm text-text-muted">Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} avisos</span>
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
        </nav>
      </section>
    </template>

    <RetiroDeAviso v-model="dialogoAbierto" :aviso="porRetirar" :retirando="retirando" :error="errorAlRetirar" @retirar="retirar" />
  </div>
</template>
