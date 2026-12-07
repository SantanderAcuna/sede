<script setup lang="ts">
/**
 * Redirecciones del sitio (F7.6c): llevan una dirección anterior a la nueva para no romper enlaces, o marcan un contenido eliminado.
 *
 * Lista con búsqueda y filtros (paginada por el servidor), alta y edición en el mismo lugar, apagar o encender una
 * redirección sin perderla y eliminar con confirmación. Quién puede ver, crear, editar o eliminar lo decide el servidor
 * (`redirecciones.ver`, `crear`, `editar`, `eliminar`); aquí solo se oculta lo que no tendría efecto.
 */
import { computed, nextTick, onMounted, ref } from 'vue'
import { toast } from 'vue3-toastify'
import { actualizarRedireccion, crearRedireccion, eliminarRedireccion, listarRedirecciones } from '@/api/redirecciones'
import type { RedireccionAdmin, TipoDeRedireccion } from '@/api/redirecciones'
import { listarSitios } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import type { PageMeta } from '@/types/api'
import { erroresDeValidacion } from './pagina-editor-logica'
import RedireccionFormulario from './redirecciones/RedireccionFormulario.vue'
import RedireccionesFiltros from './redirecciones/RedireccionesFiltros.vue'
import { cuerpoDe, etiquetaDeTipo, formularioDe, formularioVacio, type FiltrosDeBusqueda, type FormularioDeRedireccion } from './redirecciones-logica'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('redirecciones')

const POR_PAGINA = 15

const sitioUuid = ref('')
const redirecciones = ref<RedireccionAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const cargando = ref(true)
const error = ref<string | null>(null)
const busqueda = ref('')
const tipo = ref<TipoDeRedireccion | ''>('')
const activa = ref<'0' | '1' | ''>('')
const pagina = ref(1)
const resumen = ref<HTMLElement | null>(null)

const vacio = computed(() => !cargando.value && error.value === null && redirecciones.value.length === 0)
const hayFiltros = computed(() => busqueda.value.trim() !== '' || tipo.value !== '' || activa.value !== '')

let ultimaPeticion = 0
async function cargarLista(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargando.value = true
  error.value = null
  try {
    const recibidas = await listarRedirecciones(sitioUuid.value, { q: busqueda.value.trim(), tipo: tipo.value, activa: activa.value, pagina: pagina.value, porPagina: POR_PAGINA })
    if (peticion !== ultimaPeticion) return
    redirecciones.value = recibidas.data
    meta.value = recibidas.meta
  } catch (e) {
    if (peticion === ultimaPeticion) error.value = mensajeDeError(e, 'No se pudieron cargar las redirecciones.')
  } finally {
    if (peticion === ultimaPeticion) cargando.value = false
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
    await cargarLista()
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudieron cargar las redirecciones.')
    cargando.value = false
  }
}

onMounted(cargar)

function filtrar(filtros: FiltrosDeBusqueda): void {
  busqueda.value = filtros.q
  tipo.value = filtros.tipo
  activa.value = filtros.activa
  pagina.value = 1
  void cargarLista()
}

async function irA(destino: number): Promise<void> {
  pagina.value = destino
  await cargarLista()
  await nextTick()
  resumen.value?.focus()
}

// ── Alta y edición ────────────────────────────────────────────────────────────
const abierto = ref(false)
const editando = ref<RedireccionAdmin | null>(null)
const guardando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const titulo = computed(() => (editando.value === null ? 'Nueva redirección' : 'Editar redirección'))
const iniciales = computed<FormularioDeRedireccion>(() => (editando.value === null ? formularioVacio() : formularioDe(editando.value)))

function abrir(destino: RedireccionAdmin | null): void {
  editando.value = destino
  erroresDelServidor.value = {}
  abierto.value = true
}

function cerrar(): void {
  abierto.value = false
  editando.value = null
}

async function guardar(valores: FormularioDeRedireccion): Promise<void> {
  erroresDelServidor.value = {}
  guardando.value = true
  try {
    if (editando.value === null) await crearRedireccion(sitioUuid.value, cuerpoDe(valores))
    else await actualizarRedireccion(editando.value.uuid, cuerpoDe(valores))
    toast.success(editando.value === null ? 'Redirección creada.' : 'Redirección guardada.')
    cerrar()
    await cargarLista()
  } catch (e) {
    erroresDelServidor.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelServidor.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar la redirección.'), OPCIONES_DE_ERROR)
  } finally {
    guardando.value = false
  }
}

// ── Apagar o encender ─────────────────────────────────────────────────────────
async function alternar(destino: RedireccionAdmin): Promise<void> {
  try {
    await actualizarRedireccion(destino.uuid, { es_activa: !destino.es_activa })
    toast.success(destino.es_activa ? 'Redirección apagada.' : 'Redirección encendida.')
    await cargarLista()
  } catch (e) {
    toast.error(mensajeDeError(e, 'No se pudo cambiar la redirección.'), OPCIONES_DE_ERROR)
  }
}

// ── Eliminar ──────────────────────────────────────────────────────────────────
const porEliminar = ref<RedireccionAdmin | null>(null)
const eliminando = ref(false)
const errorAlEliminar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porEliminar.value !== null,
  set: (abierto: boolean) => {
    if (!abierto) porEliminar.value = null
  },
})

async function eliminar(): Promise<void> {
  const destino = porEliminar.value
  if (destino === null) return
  eliminando.value = true
  errorAlEliminar.value = null
  try {
    await eliminarRedireccion(destino.uuid)
    porEliminar.value = null
    toast.success('Redirección eliminada.')
    await cargarLista()
  } catch (e) {
    errorAlEliminar.value = mensajeDeError(e, 'No se pudo eliminar la redirección.')
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <div class="min-w-0 max-w-full space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-text">Redirecciones del sitio</h1>
        <p class="mt-1 max-w-2xl text-sm text-text-muted">
          Cuando una página cambia de dirección, la redirección lleva a quien llegue por la dirección anterior a la nueva, para no romper enlaces ni perder posición en los buscadores. También puede
          marcar un contenido como eliminado.
        </p>
      </div>
      <BaseButton v-if="puedeCrear && sitioUuid !== '' && !abierto" @click="abrir(null)">Nueva redirección</BaseButton>
    </header>

    <p v-if="cargando && sitioUuid === ''" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando las redirecciones…</p>
    <div v-else-if="error && sitioUuid === ''" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudieron cargar las redirecciones</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-surface ring-1 ring-border">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, sus redirecciones aparecerán aquí." />
    </div>

    <template v-else>
      <RedireccionFormulario
        v-if="abierto"
        :key="editando?.uuid ?? 'nueva'"
        :inicial="iniciales"
        :al-crear="editando === null"
        :guardando="guardando"
        :titulo="titulo"
        :errores-del-servidor="erroresDelServidor"
        @guardar="guardar"
        @cancelar="cerrar"
      />

      <section aria-labelledby="redirecciones-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2
          id="redirecciones-lista"
          ref="resumen"
          tabindex="-1"
          class="text-base font-semibold text-text focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue"
        >
          Redirecciones
        </h2>

        <RedireccionesFiltros @buscar="filtrar" />

        <p v-if="cargando" class="text-sm text-text-muted" role="status">Cargando…</p>
        <div v-else-if="error" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
          <p class="text-sm text-red-800">{{ error }}</p>
          <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarLista">Reintentar</BaseButton>
        </div>
        <EmptyState
          v-else-if="vacio"
          :title="hayFiltros ? 'Ninguna redirección coincide' : 'Aún no hay redirecciones'"
          :subtitle="hayFiltros ? 'Pruebe con otra búsqueda o quite los filtros.' : 'Las redirecciones que se creen aparecerán aquí.'"
        />
        <div v-else class="relative overflow-x-auto">
          <table class="w-full min-w-[40rem] text-left text-sm">
            <caption class="sr-only">
              Redirecciones del sitio
            </caption>
            <thead class="border-b border-border text-text-muted">
              <tr>
                <th scope="col" class="py-2 pr-3 font-medium">Dirección anterior</th>
                <th scope="col" class="py-2 pr-3 font-medium">Va a</th>
                <th scope="col" class="py-2 pr-3 font-medium">Tipo y estado</th>
                <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="fila in redirecciones" :key="fila.uuid" class="align-top">
                <td class="max-w-xs break-all py-3 pr-3 font-medium text-text">{{ fila.origen }}</td>
                <td class="max-w-xs break-all py-3 pr-3 text-text-muted">{{ fila.destino === '' ? 'Sin destino (contenido eliminado)' : fila.destino }}</td>
                <td class="py-3 pr-3">
                  <p class="text-text-muted">{{ etiquetaDeTipo(fila.tipo.codigo) }}</p>
                  <BaseBadge :variant="fila.es_activa ? 'success' : 'neutral'">{{ fila.es_activa ? 'Activa' : 'Apagada' }}</BaseBadge>
                </td>
                <td class="py-3 text-right">
                  <div class="flex flex-wrap justify-end gap-2">
                    <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`Editar la redirección de ${fila.origen}`" @click="abrir(fila)">Editar</BaseButton>
                    <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`${fila.es_activa ? 'Apagar' : 'Encender'} la redirección de ${fila.origen}`" @click="alternar(fila)">{{
                      fila.es_activa ? 'Apagar' : 'Encender'
                    }}</BaseButton>
                    <BaseButton v-if="puedeEliminar" variant="outline" size="sm" :aria-label="`Eliminar la redirección de ${fila.origen}`" @click="porEliminar = fila">Eliminar</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <nav v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3" aria-label="Paginación de las redirecciones">
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
          <span class="text-sm text-text-muted">Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} redirecciones</span>
          <BaseButton variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
        </nav>
      </section>
    </template>

    <ConfirmModal v-model="dialogoAbierto" title="¿Eliminar esta redirección?" confirmar="Sí, eliminar" :cargando="eliminando" :error="errorAlEliminar" @confirmar="eliminar">
      <p v-if="porEliminar" class="text-sm text-text">La dirección «{{ porEliminar.origen }}» dejará de redirigirse y no se puede deshacer. Si solo quiere dejar de aplicarla por ahora, apáguela.</p>
    </ConfirmModal>
  </div>
</template>
