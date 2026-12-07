<script setup lang="ts">
/**
 * Crear o editar una entrada del menú del sitio (Fase 2).
 *
 * Vista propia con tarjetas y barra de acciones fija, como el resto de CRUD del
 * panel. La ruta se valida en el servidor contra el registro de rutas públicas:
 * aquí se muestra el error si no existe.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiMenus from '@/api/menus'
import * as apiReferencias from '@/api/referencias'
import type { MenuInput, MenuPanelItem } from '@/api/menus'
import type { Referencias } from '@/api/referencias'
import { dejarAviso } from '../avisos'

const ruta = useRoute()
const enrutador = useRouter()
const id = ref<number | null>(typeof ruta.params.id === 'string' ? Number(ruta.params.id) : null)
const esNuevo = computed(() => id.value === null)
const { puedeCrear, puedeEditar } = usePermisosDeModulo('menus')
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)

const referencias = ref<Referencias | null>(null)
const menus = ref<MenuPanelItem[]>([])
const cargando = ref(true)
const guardando = ref(false)
const errorCarga = ref<string | null>(null)
const errorGuardar = ref<string | null>(null)
const errores = ref<Record<string, string>>({})

const form = reactive({
  slug: '',
  etiqueta: '',
  ruta: '',
  descripcion: '',
  ambito: 'sitio',
  ubicacion_id: '',
  menu_id: '',
  orden: '1',
  tipo: 'interno',
  icono: '',
  permiso: '',
  activo: 'true',
  en_sitemap: 'true',
  en_mapa_sitio: 'true',
})
const rolesSeleccionados = ref<number[]>([])

const opcionesUbicacion = computed(() => (referencias.value?.ubicaciones_menu ?? []).map((u) => ({ valor: String(u.id), etiqueta: `${u.nombre} (${u.codigo})` })))
const opcionesPadre = computed(() => menus.value
  .filter((m) => m.ambito === form.ambito && m.id !== id.value && m.retirado_en === null)
  .map((m) => ({ valor: String(m.id), etiqueta: `${m.etiqueta} (${m.ubicacion?.codigo ?? '—'})` })))
const esPanel = computed(() => form.ambito === 'panel')

async function cargar(): Promise<void> {
  cargando.value = true
  errorCarga.value = null
  try {
    referencias.value = await apiReferencias.obtener()
    menus.value = (await apiMenus.listar()).data

    if (esNuevo.value) {
      const principal = referencias.value.ubicaciones_menu.find((u) => u.codigo === 'principal')
      form.ubicacion_id = principal ? String(principal.id) : ''
      return
    }
    const menu = menus.value.find((m) => m.id === id.value)
    if (!menu) {
      errorCarga.value = 'No se encontró la entrada del menú.'
      return
    }
    form.slug = menu.slug
    form.etiqueta = menu.etiqueta
    form.ruta = menu.ruta ?? ''
    form.descripcion = menu.descripcion ?? ''
    form.ambito = menu.ambito
    form.ubicacion_id = menu.ubicacion ? String(menu.ubicacion.id) : ''
    form.menu_id = menu.menu_id ? String(menu.menu_id) : ''
    form.orden = String(menu.orden)
    form.tipo = menu.tipo
    form.icono = menu.icono ?? ''
    form.permiso = menu.permiso ?? ''
    form.activo = String(menu.activo)
    form.en_sitemap = String(menu.en_sitemap)
    form.en_mapa_sitio = String(menu.en_mapa_sitio)
    rolesSeleccionados.value = menu.roles.map((r) => r.id)
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el formulario.'
  } finally {
    cargando.value = false
  }
}

onMounted(cargar)

function alternarRol(rolId: number, marcado: boolean): void {
  const actuales = rolesSeleccionados.value.filter((r) => r !== rolId)
  rolesSeleccionados.value = marcado ? [...actuales, rolId] : actuales
}

function cuerpo(): MenuInput {
  return {
    slug: form.slug.trim(),
    etiqueta: form.etiqueta.trim(),
    ruta: form.ruta.trim() === '' ? null : form.ruta.trim(),
    descripcion: form.descripcion.trim() === '' ? null : form.descripcion.trim(),
    ambito: form.ambito === 'panel' ? 'panel' : 'sitio',
    ubicacion_id: Number(form.ubicacion_id),
    menu_id: form.menu_id === '' ? null : Number(form.menu_id),
    orden: Number(form.orden),
    tipo: form.tipo as 'interno' | 'externo' | 'ancla' | 'modal',
    icono: form.icono.trim() === '' ? null : form.icono.trim(),
    permiso: form.permiso.trim() === '' ? null : form.permiso.trim(),
    activo: form.activo === 'true',
    en_sitemap: form.en_sitemap === 'true',
    en_mapa_sitio: form.en_mapa_sitio === 'true',
    role_ids: rolesSeleccionados.value,
  }
}

async function guardar(): Promise<void> {
  guardando.value = true
  errorGuardar.value = null
  errores.value = {}
  try {
    if (esNuevo.value) await apiMenus.crear(cuerpo())
    else if (id.value !== null) await apiMenus.actualizar(id.value, cuerpo())
    dejarAviso(esNuevo.value ? 'Entrada creada en el menú.' : 'Entrada del menú actualizada.')
    await enrutador.push({ name: 'panel.menus' })
  } catch (e) {
    const error = e as { response?: { data?: { errors?: Record<string, string[]> } } }
    const servidor = error.response?.data?.errors
    if (servidor) {
      errores.value = Object.fromEntries(Object.entries(servidor).map(([campo, mensajes]) => [campo, mensajes[0] ?? '']))
      errorGuardar.value = 'No se guardó. Revise los campos marcados.'
    } else {
      errorGuardar.value = e instanceof Error ? e.message : 'No se pudo guardar.'
    }
  } finally {
    guardando.value = false
  }
}

const tarjeta = 'space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6'
</script>

<template>
  <div class="mx-auto max-w-4xl space-y-6 pb-28">
    <div>
      <RouterLink :to="{ name: 'panel.menus' }" class="inline-flex items-center gap-1 text-sm font-medium text-gov-blue hover:underline">← Volver a menús</RouterLink>
      <h1 class="mt-2 text-xl font-semibold text-slate-900">{{ esNuevo ? 'Nueva entrada del menú' : 'Editar entrada del menú' }}</h1>
      <p class="mt-1 text-sm text-slate-600">La navegación del sitio, el sitemap y el mapa del sitio salen de estos datos.</p>
    </div>

    <p v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</p>
    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">{{ errorCarga }}</p>
      <RouterLink :to="{ name: 'panel.menus' }" class="mt-3 inline-block text-sm font-medium text-gov-blue underline">Volver a menús</RouterLink>
    </div>

    <form v-else class="space-y-6" novalidate @submit.prevent="guardar">
      <p v-if="soloLectura" class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">Su rol puede ver esta entrada pero no modificarla.</p>
      <p v-if="errorGuardar" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ errorGuardar }}</p>

      <fieldset :disabled="soloLectura" class="m-0 min-w-0 space-y-6 border-0 p-0">
        <section :class="tarjeta">
          <h2 class="font-medium text-slate-900">Contenido del enlace</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField v-model="form.etiqueta" label="Etiqueta" required :error="errores.etiqueta" hint="El texto que verá la ciudadanía." />
            <FormField v-model="form.slug" label="Identificador (slug)" required :error="errores.slug" hint="Solo minúsculas, números y guiones. Ejemplo: atencion-ciudadana." />
            <FormField v-model="form.ruta" label="Ruta" required :error="errores.ruta" hint="Ruta interna del sitio (empieza por /) o URL externa si el tipo es externo." />
            <SelectField v-model="form.tipo" label="Tipo" :opciones="[{ valor: 'interno', etiqueta: 'Interno del sitio' }, { valor: 'externo', etiqueta: 'URL externa' }, { valor: 'ancla', etiqueta: 'Ancla' }, { valor: 'modal', etiqueta: 'Modal' }]" :error="errores.tipo" />
            <FormField v-model="form.descripcion" type="textarea" :rows="2" label="Descripción" :error="errores.descripcion" />
            <FormField v-model="form.icono" label="Icono" :error="errores.icono" hint="Opcional. Nombre del icono del panel/sitio." />
          </div>
        </section>

        <section :class="tarjeta">
          <h2 class="font-medium text-slate-900">Publicación y ubicación</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <SelectField v-model="form.ambito" label="Ámbito" :opciones="[{ valor: 'sitio', etiqueta: 'Sitio público' }, { valor: 'panel', etiqueta: 'Panel (histórico)' }]" :error="errores.ambito" />
            <SelectField v-model="form.ubicacion_id" label="Ubicación" :opciones="opcionesUbicacion" required :error="errores.ubicacion_id" />
            <SelectField v-model="form.menu_id" label="Entrada padre" :opciones="opcionesPadre" vacio="Sin padre (primer nivel)" :error="errores.menu_id" />
            <FormField v-model="form.orden" type="number" label="Orden" required :error="errores.orden" />
          </div>
          <div class="grid gap-3 sm:grid-cols-3">
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
              <input v-model="form.activo" type="checkbox" class="mt-1 h-4 w-4" :true-value="'true'" :false-value="'false'">
              <span class="text-sm text-slate-800">Publicado</span>
            </label>
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3" :class="esPanel ? 'opacity-50' : ''">
              <input v-model="form.en_sitemap" type="checkbox" class="mt-1 h-4 w-4" :true-value="'true'" :false-value="'false'" :disabled="esPanel">
              <span class="text-sm text-slate-800">En el sitemap</span>
            </label>
            <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3" :class="esPanel ? 'opacity-50' : ''">
              <input v-model="form.en_mapa_sitio" type="checkbox" class="mt-1 h-4 w-4" :true-value="'true'" :false-value="'false'" :disabled="esPanel">
              <span class="text-sm text-slate-800">En el mapa del sitio</span>
            </label>
          </div>
        </section>

        <section :class="tarjeta">
          <h2 class="font-medium text-slate-900">Roles de acceso</h2>
          <p class="text-sm text-slate-600">Si no marca ninguno, la entrada la ve cualquier usuario del panel correspondiente. En el sitio público no hay roles de acceso.</p>
          <div class="flex flex-wrap gap-3">
            <label v-for="rol in referencias?.roles ?? []" :key="rol.id" class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
              <input type="checkbox" class="h-4 w-4" :checked="rolesSeleccionados.includes(rol.id)" @change="alternarRol(rol.id, ($event.target as HTMLInputElement).checked)">
              {{ rol.name }}
            </label>
          </div>
          <FormField v-model="form.permiso" label="Permiso de pantalla (opcional)" :error="errores.permiso" hint="Por ejemplo: tramites.ver. No concede permisos: solo documenta qué pantalla respalda la entrada." />
        </section>
      </fieldset>

      <div v-if="!soloLectura" class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:sticky lg:inset-x-auto lg:rounded-xl lg:border">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-end gap-3">
          <RouterLink :to="{ name: 'panel.menus' }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancelar</RouterLink>
          <BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">Guardar</BaseButton>
        </div>
      </div>
    </form>
  </div>
</template>
