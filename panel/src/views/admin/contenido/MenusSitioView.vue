<script setup lang="ts">
/**
 * Menús del sitio (F7.7): los menús del encabezado, lateral, migas, mapa y pie, con sus ítems anidados.
 *
 * Una persona elige un menú y edita sus ítems: agrega, cambia, mueve (cambiando el ítem padre) o retira. Un ítem
 * publicado no se borra: se retira y deja de verse. Quién puede ver, crear, editar o retirar lo decide el servidor
 * (`menus.ver`, `menus.crear`, `menus.editar`, `menus.eliminar`); aquí solo se oculta lo que no tendría efecto.
 */
import { computed, onMounted, ref } from 'vue'
import { toast } from 'vue3-toastify'
import { listarSitios } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import { actualizarItemDeMenu, actualizarMenu, agregarItemDeMenu, crearMenu, eliminarItemDeMenu, listarMenus, verMenu } from '@/api/menus-sitio'
import type { ItemDeMenuAdmin, MenuAdmin } from '@/api/menus-sitio'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import ItemMenuFormulario from './menus-sitio/ItemMenuFormulario.vue'
import MenuSitioFormulario from './menus-sitio/MenuSitioFormulario.vue'
import RetiroDeItemDeMenu from './menus-sitio/RetiroDeItemDeMenu.vue'
import { erroresDeValidacion } from './pagina-editor-logica'
import {
  candidatosAPadre,
  cuerpoDeItem,
  cuerpoDeMenu,
  descripcionDelDestino,
  filasDelArbol,
  itemDe,
  itemVacio,
  menuDe,
  menuVacio,
  type FormularioDeItem,
  type FormularioDeMenu,
} from './menus-sitio-logica'

const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo('menus')

const sitioUuid = ref('')
const menus = ref<MenuAdmin[]>([])
const cargando = ref(true)
const error = ref<string | null>(null)

async function cargarMenus(): Promise<void> {
  menus.value = await listarMenus(sitioUuid.value)
}

async function cargar(): Promise<void> {
  cargando.value = true
  error.value = null
  try {
    const sitios = await listarSitios()
    sitioUuid.value = (sitios.find((sitio) => !sitio.es_micrositio) ?? sitios[0])?.uuid ?? ''
    if (sitioUuid.value !== '') await cargarMenus()
  } catch (e) {
    error.value = mensajeDeError(e, 'No se pudieron cargar los menús.')
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

// ── Alta y edición de un menú ─────────────────────────────────────────────────
const menuAbierto = ref(false)
const menuEnEdicion = ref<MenuAdmin | null>(null)
const guardandoMenu = ref(false)
const erroresDelMenu = ref<Record<string, string>>({})
const inicialDelMenu = computed<FormularioDeMenu>(() => (menuEnEdicion.value === null ? menuVacio() : menuDe(menuEnEdicion.value)))

function abrirMenu(destino: MenuAdmin | null): void {
  menuEnEdicion.value = destino
  erroresDelMenu.value = {}
  menuAbierto.value = true
}

function cerrarMenu(): void {
  menuAbierto.value = false
  menuEnEdicion.value = null
}

async function guardarMenu(valores: FormularioDeMenu): Promise<void> {
  erroresDelMenu.value = {}
  guardandoMenu.value = true
  const alCrear = menuEnEdicion.value === null
  try {
    if (menuEnEdicion.value === null) await crearMenu(sitioUuid.value, cuerpoDeMenu(valores, true))
    else await actualizarMenu(menuEnEdicion.value.uuid, cuerpoDeMenu(valores, false))
    toast.success(alCrear ? 'Menú creado.' : 'Menú guardado.')
    const abierto = elegido.value?.uuid
    cerrarMenu()
    await cargarMenus()
    if (abierto !== undefined) await elegir(abierto)
  } catch (e) {
    erroresDelMenu.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelMenu.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar el menú.'), OPCIONES_DE_ERROR)
  } finally {
    guardandoMenu.value = false
  }
}

// ── El menú elegido y sus ítems ───────────────────────────────────────────────
const elegido = ref<MenuAdmin | null>(null)
const cargandoItems = ref(false)
const errorDeItems = ref<string | null>(null)
const filas = computed(() => filasDelArbol(elegido.value?.items ?? []))

async function elegir(uuid: string): Promise<void> {
  cargandoItems.value = true
  errorDeItems.value = null
  cerrarItem()
  try {
    elegido.value = await verMenu(uuid)
  } catch (e) {
    errorDeItems.value = mensajeDeError(e, 'No se pudieron cargar los ítems del menú.')
  } finally {
    cargandoItems.value = false
  }
}

async function recargarElegido(): Promise<void> {
  if (elegido.value === null) return
  await Promise.all([elegir(elegido.value.uuid), cargarMenus()])
}

const itemAbierto = ref(false)
const itemEnEdicion = ref<ItemDeMenuAdmin | null>(null)
const padreInicial = ref('')
const guardandoItem = ref(false)
const erroresDelItem = ref<Record<string, string>>({})
const inicialDelItem = computed<FormularioDeItem>(() => (itemEnEdicion.value === null ? itemVacio(padreInicial.value) : itemDe(itemEnEdicion.value)))
const padresPosibles = computed(() => candidatosAPadre(elegido.value?.items ?? [], elegido.value?.maxima_profundidad ?? 1, itemEnEdicion.value?.uuid ?? ''))

function abrirItem(destino: ItemDeMenuAdmin | null, padreUuid = ''): void {
  itemEnEdicion.value = destino
  padreInicial.value = padreUuid
  erroresDelItem.value = {}
  itemAbierto.value = true
}

function cerrarItem(): void {
  itemAbierto.value = false
  itemEnEdicion.value = null
}

async function guardarItem(valores: FormularioDeItem): Promise<void> {
  if (elegido.value === null) return
  erroresDelItem.value = {}
  guardandoItem.value = true
  try {
    if (itemEnEdicion.value === null) await agregarItemDeMenu(elegido.value.uuid, cuerpoDeItem(valores))
    else await actualizarItemDeMenu(itemEnEdicion.value.uuid, cuerpoDeItem(valores))
    toast.success(itemEnEdicion.value === null ? 'Ítem agregado.' : 'Ítem guardado.')
    cerrarItem()
    await recargarElegido()
  } catch (e) {
    erroresDelItem.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelItem.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar el ítem.'), OPCIONES_DE_ERROR)
  } finally {
    guardandoItem.value = false
  }
}

// ── Retirar un ítem ───────────────────────────────────────────────────────────
const porRetirar = ref<ItemDeMenuAdmin | null>(null)
const retirando = ref(false)
const errorAlRetirar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRetirar.value !== null,
  set: (abierto: boolean) => {
    if (!abierto) porRetirar.value = null
  },
})

function pedirRetiro(destino: ItemDeMenuAdmin): void {
  porRetirar.value = destino
  errorAlRetirar.value = null
}

async function retirar(): Promise<void> {
  const destino = porRetirar.value
  if (destino === null) return
  retirando.value = true
  errorAlRetirar.value = null
  try {
    await eliminarItemDeMenu(destino.uuid)
    porRetirar.value = null
    toast.success('Ítem retirado del menú.')
    await recargarElegido()
  } catch (e) {
    const errores = erroresDeValidacion(e)
    errorAlRetirar.value = errores.item ?? mensajeDeError(e, 'No se pudo retirar el ítem.')
  } finally {
    retirando.value = false
  }
}
</script>

<template>
  <div class="min-w-0 max-w-full space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-text">Menús del sitio</h1>
        <p class="mt-1 max-w-2xl text-sm text-text-muted">
          Los menús que el sitio muestra en el encabezado, el lateral, las migas, el mapa y el pie. Un ítem publicado no se borra: se retira y deja de verse.
        </p>
      </div>
      <BaseButton v-if="puedeCrear && sitioUuid !== '' && !menuAbierto" @click="abrirMenu(null)">Nuevo menú</BaseButton>
    </header>

    <p v-if="cargando" class="rounded-xl bg-surface p-6 text-sm text-text-muted" role="status">Cargando los menús…</p>
    <div v-else-if="error" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudieron cargar los menús</p>
      <p class="mt-1 text-sm text-red-800">{{ error }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>
    <div v-else-if="sitioUuid === ''" class="rounded-xl bg-surface ring-1 ring-border">
      <EmptyState title="Aún no hay un sitio" subtitle="Cuando se registre el sitio en el CMS, sus menús aparecerán aquí." />
    </div>

    <template v-else>
      <MenuSitioFormulario
        v-if="menuAbierto"
        :key="menuEnEdicion?.uuid ?? 'nuevo'"
        :inicial="inicialDelMenu"
        :al-crear="menuEnEdicion === null"
        :guardando="guardandoMenu"
        :titulo="menuEnEdicion === null ? 'Nuevo menú' : 'Editar menú'"
        :errores-del-servidor="erroresDelMenu"
        @guardar="guardarMenu"
        @cancelar="cerrarMenu"
      />

      <section aria-labelledby="menus-lista" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <h2 id="menus-lista" class="text-base font-semibold text-text">Menús</h2>
        <EmptyState v-if="menus.length === 0" title="Aún no hay menús" subtitle="Los menús que se creen aparecerán aquí." />
        <div v-else class="relative overflow-x-auto">
          <table class="w-full min-w-[36rem] text-left text-sm">
            <caption class="sr-only">
              Menús del sitio
            </caption>
            <thead class="border-b border-border text-text-muted">
              <tr>
                <th scope="col" class="py-2 pr-3 font-medium">Menú</th>
                <th scope="col" class="py-2 pr-3 font-medium">Dónde se muestra</th>
                <th scope="col" class="py-2 pr-3 font-medium">Ítems</th>
                <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="menu in menus" :key="menu.uuid" class="align-top">
                <td class="py-3 pr-3">
                  <p class="font-medium text-text">{{ menu.nombre }}</p>
                  <p class="text-xs text-text-muted">{{ menu.clave }}</p>
                  <BaseBadge v-if="!menu.es_visible" variant="warning">Oculto</BaseBadge>
                </td>
                <td class="py-3 pr-3 text-text-muted">{{ menu.ubicacion.nombre }}</td>
                <td class="py-3 pr-3 text-text-muted">{{ menu.items_count ?? 0 }}</td>
                <td class="py-3 text-right">
                  <div class="flex flex-wrap justify-end gap-2">
                    <BaseButton variant="outline" size="sm" :aria-label="`Ver ítems del menú ${menu.nombre}`" :aria-pressed="elegido?.uuid === menu.uuid" @click="elegir(menu.uuid)"
                      >Ver ítems</BaseButton
                    >
                    <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`Editar el menú ${menu.nombre}`" @click="abrirMenu(menu)">Editar</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section v-if="cargandoItems || elegido || errorDeItems" aria-labelledby="menu-items" class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 id="menu-items" class="text-base font-semibold text-text">Ítems{{ elegido ? ` de «${elegido.nombre}»` : '' }}</h2>
          <BaseButton v-if="puedeCrear && elegido && !itemAbierto" size="sm" @click="abrirItem(null)">Agregar un ítem</BaseButton>
        </div>

        <p v-if="cargandoItems" class="text-sm text-text-muted" role="status">Cargando los ítems…</p>
        <div v-else-if="errorDeItems" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
          <p class="text-sm text-red-800">{{ errorDeItems }}</p>
        </div>

        <template v-else-if="elegido">
          <ItemMenuFormulario
            v-if="itemAbierto"
            :key="itemEnEdicion?.uuid ?? `nuevo-${padreInicial}`"
            :inicial="inicialDelItem"
            :padres="padresPosibles"
            :al-crear="itemEnEdicion === null"
            :guardando="guardandoItem"
            :titulo="itemEnEdicion === null ? 'Agregar un ítem' : 'Editar el ítem'"
            :errores-del-servidor="erroresDelItem"
            @guardar="guardarItem"
            @cancelar="cerrarItem"
          />

          <EmptyState v-if="filas.length === 0" title="Este menú aún no tiene ítems" subtitle="Agregue el primero con «Agregar un ítem»." />
          <div v-else class="relative overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left text-sm">
              <caption class="sr-only">
                Ítems del menú
                {{
                  elegido.nombre
                }}, con su nivel
              </caption>
              <thead class="border-b border-border text-text-muted">
                <tr>
                  <th scope="col" class="py-2 pr-3 font-medium">Ítem</th>
                  <th scope="col" class="py-2 pr-3 font-medium">A dónde lleva</th>
                  <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border">
                <tr v-for="fila in filas" :key="fila.item.uuid" class="align-top">
                  <td class="py-3 pr-3" :style="{ paddingInlineStart: `${(fila.nivel - 1) * 1.5}rem` }">
                    <p class="break-words font-medium text-text">{{ fila.item.etiqueta }}</p>
                    <p class="text-xs text-text-muted">Nivel {{ fila.nivel }} · posición {{ fila.item.orden }}</p>
                    <BaseBadge v-if="!fila.item.es_visible" variant="warning">Oculto</BaseBadge>
                  </td>
                  <td class="break-all py-3 pr-3 text-text-muted">{{ descripcionDelDestino(fila.item) }}</td>
                  <td class="py-3 text-right">
                    <div class="flex flex-wrap justify-end gap-2">
                      <BaseButton
                        v-if="puedeCrear && fila.nivel < elegido.maxima_profundidad"
                        variant="outline"
                        size="sm"
                        :aria-label="`Agregar dentro de ${fila.item.etiqueta}`"
                        @click="abrirItem(null, fila.item.uuid)"
                        >Agregar dentro</BaseButton
                      >
                      <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`Editar el ítem ${fila.item.etiqueta}`" @click="abrirItem(fila.item)">Editar</BaseButton>
                      <BaseButton v-if="puedeEliminar" variant="outline" size="sm" :aria-label="`Retirar el ítem ${fila.item.etiqueta}`" @click="pedirRetiro(fila.item)">Retirar</BaseButton>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </section>
    </template>

    <RetiroDeItemDeMenu v-model="dialogoAbierto" :item="porRetirar" :retirando="retirando" :error="errorAlRetirar" @retirar="retirar" />
  </div>
</template>
