<script setup lang="ts">
/**
 * Los roles editoriales de una persona, por sección del sitio (F7.6a, D-35).
 *
 * Los permisos de «Usuarios» abren la pantalla; el rol editorial (editor, revisor, aprobador o administrador de
 * contenido) se da sobre la página raíz de una sección y alcanza a todas sus descendientes. Quién puede otorgar o revocar
 * en cada sección lo decide el servidor y su mensaje se muestra tal cual. Para elegir la sección hace falta ver las
 * páginas (`paginas.ver`); sin ese permiso la lista de lo ya otorgado se ve, pero no se puede otorgar.
 */
import { computed, onMounted, ref } from 'vue'
import { useForm } from '@tanstack/vue-form'
import { toast } from 'vue3-toastify'
import { listarPaginas, listarSitios } from '@/api/cms'
import { mensajeDeError } from '@/api/client'
import { listarRolesEditoriales, listarSeccionesEditoriales, otorgarSeccionEditorial, revocarSeccionEditorial, type RolEditorial, type SeccionEditorial } from '@/api/usuarios'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import { useErrorDeCampo } from '@/composables/useErrorDeCampo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import { useSesionStore } from '@/stores/sesion'
import { erroresDeValidacion } from '../contenido/pagina-editor-logica'
import { esquemaDeOtorgamiento, nombreDeSeccion, opcionesDeSeccion, type OpcionDeSeccion } from './secciones-editoriales-logica'

const props = defineProps<{ usuarioUuid: string; puedeEditar: boolean }>()

const sesion = useSesionStore()
const puedeVerPaginas = computed(() => sesion.tienePermiso('paginas.ver'))

const secciones = ref<SeccionEditorial[]>([])
const roles = ref<RolEditorial[]>([])
const opciones = ref<OpcionDeSeccion[]>([])
const cargando = ref(true)
const errorDeCarga = ref<string | null>(null)

const otorgando = ref(false)
const erroresDelServidor = ref<Record<string, string>>({})
const { errorDe, marcarIntento, reiniciar } = useErrorDeCampo(() => erroresDelServidor.value)

const formulario = useForm({
  defaultValues: { pagina_uuid: '', rol: '' },
  validators: { onChange: esquemaDeOtorgamiento(() => secciones.value), onSubmit: esquemaDeOtorgamiento(() => secciones.value) },
  onSubmit: ({ value }) => otorgar(value),
})

const porRevocar = ref<SeccionEditorial | null>(null)
const revocando = ref(false)
const errorAlRevocar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRevocar.value !== null,
  set: (abierto: boolean) => {
    if (!abierto) porRevocar.value = null
  },
})

const CLASE_SELECT = 'mt-1.5 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-gov-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-gov-blue'

async function cargarPaginas(): Promise<void> {
  if (!puedeVerPaginas.value) return
  const sitios = await listarSitios()
  const principal = sitios[0]
  opciones.value = principal === undefined ? [] : opcionesDeSeccion(await listarPaginas(principal.uuid))
}

async function cargar(): Promise<void> {
  cargando.value = true
  errorDeCarga.value = null
  try {
    const [otorgadas, disponibles] = await Promise.all([listarSeccionesEditoriales(props.usuarioUuid), listarRolesEditoriales()])
    secciones.value = otorgadas
    roles.value = disponibles
    await cargarPaginas()
  } catch (e) {
    errorDeCarga.value = mensajeDeError(e, 'No se pudieron cargar los roles editoriales.')
  } finally {
    cargando.value = false
  }
}

async function otorgar(valores: { pagina_uuid: string; rol: string }): Promise<void> {
  otorgando.value = true
  erroresDelServidor.value = {}
  try {
    await otorgarSeccionEditorial(props.usuarioUuid, valores.pagina_uuid, valores.rol)
    formulario.reset()
    reiniciar()
    toast.success('Rol editorial otorgado.')
    secciones.value = await listarSeccionesEditoriales(props.usuarioUuid)
  } catch (e) {
    erroresDelServidor.value = erroresDeValidacion(e)
    if (Object.keys(erroresDelServidor.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo otorgar el rol editorial.'), OPCIONES_DE_ERROR)
  } finally {
    otorgando.value = false
  }
}

function enviar(): void {
  marcarIntento()
  void formulario.handleSubmit()
}

async function revocar(): Promise<void> {
  const seccion = porRevocar.value
  if (seccion === null) return
  revocando.value = true
  errorAlRevocar.value = null
  try {
    await revocarSeccionEditorial(props.usuarioUuid, seccion.id)
    porRevocar.value = null
    toast.success('Rol editorial revocado.')
    secciones.value = await listarSeccionesEditoriales(props.usuarioUuid)
  } catch (e) {
    errorAlRevocar.value = mensajeDeError(e, 'No se pudo revocar el rol editorial.')
  } finally {
    revocando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="u-secciones-h">
    <div>
      <h2 id="u-secciones-h" class="font-medium text-slate-900">Roles editoriales por sección</h2>
      <p class="mt-1 text-sm text-slate-600">
        Dicen quién puede editar, revisar, aprobar o administrar el contenido de una sección del sitio y de todo lo que cuelga de ella. Las cuentas con rol <strong>admin</strong> administran el
        contenido de todo el sitio sin necesitar uno.
      </p>
    </div>

    <p v-if="cargando" class="text-sm text-slate-600" role="status">Cargando…</p>
    <div v-else-if="errorDeCarga" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
      {{ errorDeCarga }}
      <BaseButton variant="outline" size="sm" class="ml-2" @click="cargar">Reintentar</BaseButton>
    </div>

    <template v-else>
      <p v-if="secciones.length === 0" class="rounded-lg bg-slate-50 p-4 text-sm text-slate-700">Esta persona no tiene ningún rol editorial en una sección del sitio.</p>
      <ul v-else class="divide-y divide-slate-200 rounded-lg ring-1 ring-slate-200">
        <li v-for="seccion in secciones" :key="seccion.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
          <span class="min-w-0">
            <span class="block text-sm font-medium text-slate-900">{{ nombreDeSeccion(seccion, opciones) }}</span>
            <span class="block text-xs text-slate-600">
              {{ seccion.rol.nombre }}<template v-if="seccion.otorgado_por"> · otorgado por {{ seccion.otorgado_por }}</template>
            </span>
          </span>
          <BaseButton v-if="puedeEditar" variant="outline" size="sm" :aria-label="`Revocar ${seccion.rol.nombre} en ${nombreDeSeccion(seccion, opciones)}`" @click="porRevocar = seccion"
            >Revocar</BaseButton
          >
        </li>
      </ul>

      <form v-if="puedeEditar" class="space-y-3 rounded-lg bg-slate-50 p-4" novalidate aria-label="Otorgar un rol editorial" @submit.prevent="enviar">
        <h3 class="text-sm font-semibold text-slate-900">Otorgar un rol editorial</h3>
        <p v-if="!puedeVerPaginas" class="text-sm text-amber-800" role="status">Para elegir la sección necesita el permiso «Ver» en Páginas del sitio.</p>
        <div v-else class="grid gap-4 sm:grid-cols-2">
          <formulario.Field name="pagina_uuid">
            <template #default="{ field }">
              <div>
                <label for="seccion-pagina" class="text-sm font-medium text-slate-700">Sección</label>
                <select
                  id="seccion-pagina"
                  :value="field.state.value"
                  :class="CLASE_SELECT"
                  :aria-invalid="errorDe('pagina_uuid', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
                  @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
                  @blur="field.handleBlur"
                >
                  <option value="">Seleccione…</option>
                  <option v-for="opcion in opciones" :key="opcion.uuid" :value="opcion.uuid">{{ opcion.etiqueta }}</option>
                </select>
                <p v-if="errorDe('pagina_uuid', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
                  {{ errorDe('pagina_uuid', field.state.meta.errors, field.state.meta.isTouched) }}
                </p>
              </div>
            </template>
          </formulario.Field>
          <formulario.Field name="rol">
            <template #default="{ field }">
              <div>
                <label for="seccion-rol" class="text-sm font-medium text-slate-700">Rol editorial</label>
                <select
                  id="seccion-rol"
                  :value="field.state.value"
                  :class="CLASE_SELECT"
                  :aria-invalid="errorDe('rol', field.state.meta.errors, field.state.meta.isTouched) ? 'true' : undefined"
                  @change="(evento) => field.handleChange((evento.target as HTMLSelectElement).value)"
                  @blur="field.handleBlur"
                >
                  <option value="">Seleccione…</option>
                  <option v-for="rol in roles" :key="rol.codigo" :value="rol.codigo">{{ rol.nombre }}</option>
                </select>
                <p v-if="errorDe('rol', field.state.meta.errors, field.state.meta.isTouched)" class="mt-1 text-sm text-red-700">
                  {{ errorDe('rol', field.state.meta.errors, field.state.meta.isTouched) }}
                </p>
              </div>
            </template>
          </formulario.Field>
        </div>
        <BaseButton v-if="puedeVerPaginas" type="submit" :loading="otorgando" :disabled="otorgando">Otorgar el rol</BaseButton>
      </form>
    </template>

    <ConfirmModal v-model="dialogoAbierto" title="¿Revocar este rol editorial?" confirmar="Sí, revocar" :cargando="revocando" :error="errorAlRevocar" @confirmar="revocar">
      <p v-if="porRevocar" class="text-sm text-slate-700">La persona dejará de ser «{{ porRevocar.rol.nombre }}» en «{{ nombreDeSeccion(porRevocar, opciones) }}» y en todo lo que cuelga de ella.</p>
    </ConfirmModal>
  </section>
</template>
