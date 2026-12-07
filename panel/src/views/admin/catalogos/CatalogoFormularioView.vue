<script setup lang="ts">
/**
 * Crear o editar un registro de catálogo de la Fase 1.
 *
 * Misma experiencia que el formulario de trámites: vista propia, tarjetas por
 * bloque, acciones fijas al pie y confirmación antes de retirar. Los ids nunca
 * se teclean: entidad, dependencia padre, tipo de contacto, sede, departamento y
 * municipio salen de los catálogos del servidor.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/base/BaseButton.vue'
import ConfirmModal from '@/components/base/ConfirmModal.vue'
import FormField from '@/components/base/FormField.vue'
import SelectField from '@/components/base/SelectField.vue'
import ImagenDeFicha from '@/components/ImagenDeFicha.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import * as apiContactos from '@/api/contactos'
import * as apiDependencias from '@/api/dependencias'
import * as apiSedes from '@/api/sedes'
import * as apiReferencias from '@/api/referencias'
import type { Referencias } from '@/api/referencias'
import type { ContactoInput } from '@/api/contactos'
import type { CampoDeImagen, DependenciaInput } from '@/api/dependencias'
import type { SedeInput } from '@/api/sedes'
import { CAMPOS, DIAS, cuerpoDesde, validar, type HorarioFormulario, type RecursoCatalogo, etiquetaDeDependencia, padresPosibles, contenidoDeDependencia, formularioDeContenido, type ContenidoFormulario } from '../catalogos-logica'
import { dejarAviso } from '../avisos'

const props = defineProps<{ recurso: RecursoCatalogo }>()
const ruta = useRoute()
const enrutador = useRouter()

const CONFIG: Record<RecursoCatalogo, { titulo: string; singular: string; articulo: string; demostrativo: string; modulo: string; listado: string; crear: string; editar: string }> = {
  dependencias: { titulo: 'dependencias', singular: 'dependencia', articulo: 'Nueva', demostrativo: 'esta', modulo: 'dependencias', listado: 'panel.catalogos.dependencias', crear: 'panel.catalogos.dependencias.nueva', editar: 'panel.catalogos.dependencias.editar' },
  contactos: { titulo: 'contactos', singular: 'contacto', articulo: 'Nuevo', demostrativo: 'este', modulo: 'contactos', listado: 'panel.catalogos.contactos', crear: 'panel.catalogos.contactos.nuevo', editar: 'panel.catalogos.contactos.editar' },
  sedes: { titulo: 'sedes', singular: 'sede', articulo: 'Nueva', demostrativo: 'esta', modulo: 'sedes', listado: 'panel.catalogos.sedes', crear: 'panel.catalogos.sedes.nueva', editar: 'panel.catalogos.sedes.editar' },
}
const config = computed(() => CONFIG[props.recurso])
const { puedeCrear, puedeEditar, puedeEliminar } = usePermisosDeModulo(config.value.modulo)

const id = ref<number | null>(typeof ruta.params.id === 'string' ? Number(ruta.params.id) : null)
const esNuevo = computed(() => id.value === null)
const soloLectura = computed(() => !esNuevo.value && !puedeEditar.value)

const referencias = ref<Referencias | null>(null)
const datos = reactive<Record<string, string>>({})
const horarios = ref<HorarioFormulario[]>([])
const cargando = ref(true)
const guardando = ref(false)
const errorCarga = ref<string | null>(null)
const errorGuardar = ref<string | null>(null)
const motivos = ref<string[]>([])
const confirmandoRetiro = ref(false)
const retirando = ref(false)
const errorRetirar = ref<string | null>(null)

const campos = computed(() => CAMPOS[props.recurso])
const contenido = reactive<ContenidoFormulario>(formularioDeContenido({}))
const imagenes = reactive<Record<CampoDeImagen, string | null>>({ imagen: null, organigrama: null, 'responsable-foto': null })
const IMAGENES: { campo: CampoDeImagen; titulo: string; descripcion: string }[] = [
  { campo: 'imagen', titulo: 'Logo o imagen de la dependencia', descripcion: 'Logo de la dependencia' },
  { campo: 'organigrama', titulo: 'Organigrama de procedimientos', descripcion: 'Organigrama de procedimientos de la dependencia' },
  { campo: 'responsable-foto', titulo: 'Foto de quien la dirige', descripcion: 'Foto de quien dirige la dependencia' },
]
const tarjeta = 'space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6'

function inicializar(): void {
  for (const campo of campos.value) datos[campo.clave] = campo.tipo === 'booleano' ? 'false' : ''
}

function raizId(): number | null {
  return referencias.value?.entidades.find((e) => e.entidad_padre_id === null)?.id ?? referencias.value?.entidades[0]?.id ?? null
}

/** Vuelve a leer la dependencia para tomar las rutas de sus imágenes tras subir o quitar una. */
async function recargarImagenes(): Promise<void> {
  if (id.value === null) return
  const fila = await apiDependencias.obtener(id.value)
  imagenes.imagen = fila.imagen_url
  imagenes.organigrama = fila.organigrama_url
  imagenes['responsable-foto'] = fila.responsable_foto_url
}

async function cargarRegistro(): Promise<void> {
  if (id.value === null) return
  if (props.recurso === 'dependencias') {
    const fila = await apiDependencias.obtener(id.value)
    datos.entidad_id = String(fila.entidad_id ?? '')
    datos.dependencia_padre_id = fila.padre_id ? String(fila.padre_id) : ''
    datos.nombre = fila.nombre ?? ''
    datos.codigo = fila.codigo ?? ''
    datos.tipo = fila.tipo ?? ''
    datos.mision = fila.mision ?? ''
    datos.vision = fila.vision ?? ''
    datos.organigrama_descripcion = fila.organigrama_descripcion ?? ''
    datos.fuente_url = fila.fuente_url ?? ''
    Object.assign(contenido, formularioDeContenido(fila))
    datos.orden = String(fila.orden)
    datos.correo = fila.correo ?? ''
    datos.extension = fila.extension ?? ''
    datos.funciones = fila.funciones ?? ''
    datos.responsable_nombre = fila.responsable_nombre ?? ''
    datos.responsable_cargo = fila.responsable_cargo ?? ''
    imagenes.imagen = fila.imagen_url
    imagenes.organigrama = fila.organigrama_url
    imagenes['responsable-foto'] = fila.responsable_foto_url
  } else if (props.recurso === 'contactos') {
    const fila = (await apiContactos.listar(100)).data.find((c) => c.id === id.value)
    if (!fila) return
    datos.tipo_contacto_id = fila.tipo.id ? String(fila.tipo.id) : ''
    datos.valor = fila.valor
    datos.canal = fila.canal ?? ''
    datos.prefijo_pais = fila.prefijo_pais ?? ''
    datos.sede_id = fila.sede_id ? String(fila.sede_id) : ''
    datos.dependencia_id = fila.dependencia_id ? String(fila.dependencia_id) : ''
  } else {
    const fila = (await apiSedes.listar(100)).data.find((s) => s.id === id.value)
    if (!fila) return
    datos.entidad_id = raizId() ? String(raizId()) : ''
    datos.nombre = fila.nombre ?? ''
    datos.direccion = fila.direccion
    datos.departamento_id = fila.departamento_id ? String(fila.departamento_id) : ''
    datos.municipio_id = fila.municipio_id ? String(fila.municipio_id) : ''
    datos.telefono = fila.telefono ?? ''
    datos.correo = fila.correo ?? ''
    datos.es_principal = fila.es_principal ? 'true' : 'false'
    horarios.value = fila.horarios.map((h) => ({ dia_semana: String(h.dia_semana), hora_inicio: String(h.hora_inicio).slice(0, 5), hora_fin: String(h.hora_fin).slice(0, 5) }))
  }
}

/**
 * Una dependencia nueva creada desde «Nueva adscrita» (`?padre=<id>`) nace bajo esa dependencia y en su misma entidad.
 * Un padre que no existe en las referencias se ignora: el formulario queda como una dependencia de primer nivel.
 */
function preseleccionarPadre(): void {
  if (props.recurso !== 'dependencias' || !esNuevo.value) return
  const padreId = Number(ruta.query.padre)
  const padre = referencias.value?.dependencias.find((d) => d.id === padreId)
  if (!padre) return
  datos.dependencia_padre_id = String(padre.id)
  if (padre.entidad_id) datos.entidad_id = String(padre.entidad_id)
}

onMounted(async () => {
  inicializar()
  try {
    referencias.value = await apiReferencias.obtener()
    if (datos.entidad_id === '') {
      const raiz = raizId()
      if (raiz) datos.entidad_id = String(raiz)
    }
    preseleccionarPadre()
    await cargarRegistro()
  } catch (e) {
    errorCarga.value = e instanceof Error ? e.message : 'No se pudo cargar el formulario.'
  } finally {
    cargando.value = false
  }
})

function opcionesDe(campo: { fuente?: string; clave: string }): Array<{ valor: string; etiqueta: string }> {
  const r = referencias.value
  if (!r || !campo.fuente) return []
  if (campo.fuente === 'entidades') return r.entidades.map((e) => ({ valor: String(e.id), etiqueta: `${e.nombre ?? `Entidad ${e.id}`}${e.entidad_padre_id === null ? ' (raíz)' : ''}` }))
  if (campo.fuente === 'tiposDependencia') return r.tipos_dependencia.map((t) => ({ valor: t.codigo, etiqueta: t.nombre }))
  if (campo.fuente === 'departamentos') return r.departamentos.map((d) => ({ valor: String(d.id), etiqueta: `${d.codigo} · ${d.nombre}` }))
  if (campo.fuente === 'tiposContacto') return r.tipos_contacto.map((t) => ({ valor: String(t.id), etiqueta: `${t.nombre} (${t.codigo})` }))
  if (campo.fuente === 'sedes') return r.sedes.map((s) => ({ valor: String(s.id), etiqueta: s.nombre ?? `Sede ${s.id}` }))
  if (campo.fuente === 'dependencias') {
    const entidad = Number(datos.entidad_id)
    const candidatas = campo.clave === 'dependencia_padre_id' && props.recurso === 'dependencias' ? padresPosibles(r.dependencias, id.value) : r.dependencias
    return candidatas.filter((d) => !entidad || d.entidad_id === entidad).map((d) => ({ valor: String(d.id), etiqueta: etiquetaDeDependencia(d, r.dependencias) }))
  }
  const depto = Number(datos.departamento_id)
  return r.municipios.filter((m) => !depto || m.departamento_id === depto).map((m) => ({ valor: String(m.id), etiqueta: `${m.codigo} · ${m.nombre}` }))
}

function errorDe(clave: string): string | undefined {
  return motivos.value.find((m) => m.startsWith(`${clave}:`))?.split(':').slice(1).join(':').trim()
}

async function guardar(): Promise<void> {
  motivos.value = validar(props.recurso, datos, horarios.value).map((p) => `${p.campo}: ${p.mensaje}`)
  if (motivos.value.length > 0) return
  guardando.value = true
  errorGuardar.value = null
  try {
    const cuerpo = cuerpoDesde(props.recurso, datos, horarios.value)
    if (props.recurso === 'dependencias') Object.assign(cuerpo, contenidoDeDependencia(contenido))
    if (props.recurso === 'dependencias') {
      if (id.value === null) await apiDependencias.crear(cuerpo as unknown as DependenciaInput)
      else await apiDependencias.actualizar(id.value, cuerpo as unknown as DependenciaInput)
    } else if (props.recurso === 'contactos') {
      if (id.value === null) await apiContactos.crear(cuerpo as unknown as ContactoInput)
      else await apiContactos.actualizar(id.value, cuerpo as unknown as ContactoInput)
    } else {
      if (id.value === null) await apiSedes.crear(cuerpo as unknown as SedeInput)
      else await apiSedes.actualizar(id.value, cuerpo as unknown as SedeInput)
    }
    dejarAviso(`${config.value.singular.charAt(0).toUpperCase()}${config.value.singular.slice(1)} guardado${id.value === null ? '' : ' correctamente'}.`)
    await enrutador.push({ name: config.value.listado })
  } catch (e) {
    errorGuardar.value = e instanceof Error ? e.message : 'No se pudo guardar.'
  } finally {
    guardando.value = false
  }
}

async function retirar(): Promise<void> {
  if (id.value === null) return
  retirando.value = true
  errorRetirar.value = null
  try {
    if (props.recurso === 'dependencias') await apiDependencias.retirar(id.value, null)
    else if (props.recurso === 'contactos') await apiContactos.retirar(id.value, null)
    else await apiSedes.retirar(id.value, null)
    dejarAviso('Registro retirado.')
    await enrutador.push({ name: config.value.listado })
  } catch (e) {
    errorRetirar.value = e instanceof Error ? e.message : 'No se pudo retirar.'
  } finally {
    retirando.value = false
  }
}

function agregarHorario(): void {
  horarios.value.push({ dia_semana: '1', hora_inicio: '08:00', hora_fin: '12:00' })
}
</script>

<template>
  <div class="mx-auto max-w-4xl space-y-6 pb-28">
    <div>
      <RouterLink :to="{ name: config.listado }" class="inline-flex items-center gap-1 text-sm font-medium text-gov-blue hover:underline">
        ← Volver a {{ config.titulo }}
      </RouterLink>
      <h1 class="mt-2 text-xl font-semibold text-slate-900">{{ esNuevo ? `${config.articulo} ${config.singular}` : `Editar ${config.singular}` }}</h1>
      <p class="mt-1 text-sm text-slate-600">
        Los datos se publican en el sitio. Los campos con <span class="text-red-600">*</span> son obligatorios.
      </p>
    </div>

    <p v-if="cargando" class="rounded-xl bg-white p-6 text-sm text-slate-600 ring-1 ring-slate-200">Cargando…</p>

    <div v-else-if="errorCarga" class="rounded-xl border border-red-200 bg-red-50 p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo abrir el formulario</p>
      <p class="mt-1 text-sm text-red-700">{{ errorCarga }}</p>
      <RouterLink :to="{ name: config.listado }" class="mt-3 inline-block text-sm font-medium text-gov-blue underline">Volver al listado</RouterLink>
    </div>

    <form v-else class="space-y-6" novalidate @submit.prevent="guardar">
      <p v-if="soloLectura" class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        Su rol puede ver este registro pero no modificarlo.
      </p>

      <div v-if="motivos.length > 0" class="rounded-xl border border-red-200 bg-red-50 p-4" role="alert">
        <p class="text-sm font-medium text-red-800">No se guardó. Revise lo siguiente:</p>
        <ul class="mt-2 list-disc space-y-1 pl-6 text-sm text-red-800">
          <li v-for="(motivo, i) in motivos" :key="i">{{ motivo.split(':').slice(1).join(':').trim() }}</li>
        </ul>
      </div>
      <p v-if="errorGuardar" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ errorGuardar }}</p>

      <fieldset :disabled="soloLectura" class="m-0 min-w-0 space-y-6 border-0 p-0">
        <section :class="tarjeta">
          <h2 class="font-medium text-slate-900">Datos del {{ config.singular }}</h2>
          <div class="grid gap-4 sm:grid-cols-2">
            <template v-for="campo in campos" :key="campo.clave">
              <SelectField
                v-if="(campo.tipo === 'seleccion' || campo.tipo === 'opcion')"
                :model-value="datos[campo.clave] ?? ''"
                :label="campo.etiqueta"
                :opciones="opcionesDe(campo)"
                :required="campo.obligatorio"
                :error="errorDe(campo.clave)"
                :hint="campo.ayuda"
                :vacio="campo.obligatorio ? 'Seleccione…' : 'Sin asignar'"
                @update:model-value="datos[campo.clave] = $event; campo.clave === 'entidad_id' ? (datos.dependencia_padre_id = '') : null"
              />
              <FormField
                v-else-if="campo.tipo === 'area'"
                v-model="datos[campo.clave]"
                type="textarea"
                :rows="3"
                :label="campo.etiqueta"
                :error="errorDe(campo.clave)"
                :hint="campo.ayuda"
              />
              <label v-else-if="campo.tipo === 'booleano'" class="flex items-start gap-3 rounded-lg border border-slate-200 p-3">
                <input
                  type="checkbox"
                  class="mt-1 h-4 w-4"
                  :checked="datos[campo.clave] === 'true'"
                  @change="datos[campo.clave] = ($event.target as HTMLInputElement).checked ? 'true' : 'false'"
                >
                <span class="text-sm text-slate-800">{{ campo.etiqueta }}</span>
              </label>
              <FormField
                v-else
                v-model="datos[campo.clave]"
                :type="campo.tipo === 'numero' ? 'number' : campo.tipo === 'correo' ? 'email' : 'text'"
                :label="campo.etiqueta"
                :required="campo.obligatorio"
                :error="errorDe(campo.clave)"
                :hint="campo.ayuda"
              />
            </template>
          </div>
          <p v-if="recurso === 'sedes'" class="text-xs text-slate-500">
            La sede principal se marca en el campo «Es la sede principal».
          </p>
        </section>

        <section v-if="recurso === 'dependencias' && !esNuevo" :class="tarjeta" aria-labelledby="dependencia-imagenes">
          <h2 id="dependencia-imagenes" class="font-medium text-slate-900">Imágenes</h2>
          <p class="text-sm text-slate-600">Se guardan en la mediateca. Sin imagen, el sitio muestra el logo de la entidad o el icono de usuario.</p>
          <ImagenDeFicha
            v-for="imagen in IMAGENES"
            :key="imagen.campo"
            :titulo="imagen.titulo"
            :descripcion="imagen.descripcion"
            :url="imagenes[imagen.campo]"
            :puede-editar="puedeEditar"
            :guardar="(archivo: File) => apiDependencias.guardarImagen(id as number, imagen.campo, archivo)"
            :quitar="() => apiDependencias.quitarImagen(id as number, imagen.campo)"
            @cambiada="recargarImagenes"
          />
        </section>

        <section v-if="recurso === 'dependencias'" :class="tarjeta">
          <h2 class="font-medium text-slate-900">Perfil del responsable</h2>
          <p class="text-sm text-slate-600">Separe los párrafos con una línea en blanco. No escriba datos personales como documento o teléfono.</p>
          <FormField v-model="contenido.formacion" type="textarea" :rows="3" label="Formación" />
          <FormField v-model="contenido.experiencia" type="textarea" :rows="3" label="Experiencia" />
          <FormField v-model="contenido.resumen" type="textarea" :rows="3" label="Reseña" />
        </section>

        <section v-if="recurso === 'dependencias'" :class="tarjeta">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-medium text-slate-900">Secciones de la dependencia</h2>
            <BaseButton variant="secondary" size="sm" @click="contenido.secciones.push({ titulo: '', texto: '' })">Añadir sección</BaseButton>
          </div>
          <p v-if="contenido.secciones.length === 0" class="text-sm text-slate-500">Sin secciones. Por ejemplo: Marco normativo, Objetivo.</p>
          <div v-for="(seccion, indice) in contenido.secciones" :key="indice" class="space-y-3 rounded-lg border border-slate-200 p-3">
            <FormField v-model="seccion.titulo" type="text" :label="`Título de la sección ${indice + 1}`" />
            <FormField v-model="seccion.texto" type="textarea" :rows="4" :label="`Texto de la sección ${indice + 1}`" />
            <BaseButton variant="ghost" size="sm" @click="contenido.secciones.splice(indice, 1)">Quitar sección {{ indice + 1 }}</BaseButton>
          </div>
        </section>

        <section v-if="recurso === 'sedes'" :class="tarjeta">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="font-medium text-slate-900">Horarios de atención</h2>
              <p class="text-sm text-slate-600">Franjas en que la sede atiende al público; se publican en el sitio.</p>
            </div>
            <BaseButton variant="secondary" size="sm" @click="agregarHorario">Añadir franja</BaseButton>
          </div>
          <p v-if="horarios.length === 0" class="text-sm text-slate-500">Sin horarios. Puede añadir una franja.</p>
          <div v-for="(horario, indice) in horarios" :key="indice" class="grid gap-3 rounded-lg border border-slate-200 p-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
            <SelectField v-model="horario.dia_semana" label="Día" :opciones="DIAS.map((d) => ({ valor: String(d.id), etiqueta: d.nombre }))" />
            <FormField v-model="horario.hora_inicio" type="text" label="Inicio (HH:MM)" />
            <FormField v-model="horario.hora_fin" type="text" label="Fin (HH:MM)" />
            <BaseButton variant="ghost" size="sm" @click="horarios.splice(indice, 1)">Quitar</BaseButton>
          </div>
        </section>
      </fieldset>

      <section v-if="!esNuevo && puedeEliminar" class="rounded-xl border border-red-200 bg-white p-5 sm:p-6">
        <h2 class="font-medium text-slate-900">Retirar</h2>
        <p class="mt-1 text-sm text-slate-600">Deja de publicarse en el sitio y se conserva para consulta.</p>
        <BaseButton class="mt-3" variant="danger" @click="confirmandoRetiro = true">Retirar {{ config.singular }}</BaseButton>
      </section>

      <div v-if="!soloLectura" class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:sticky lg:inset-x-auto lg:rounded-xl lg:border">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-end gap-3">
          <RouterLink :to="{ name: config.listado }" class="inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancelar</RouterLink>
          <BaseButton type="submit" :loading="guardando" :disabled="guardando || (esNuevo && !puedeCrear)">
            Guardar
          </BaseButton>
        </div>
      </div>
    </form>

    <ConfirmModal
      v-model="confirmandoRetiro"
      :title="`¿Retirar ${config.demostrativo} ${config.singular}?`"
      confirmar="Sí, retirar"
      :cargando="retirando"
      :error="errorRetirar"
      @confirmar="retirar"
    >
      <p>Dejará de publicarse en el sitio, pero no se borra.</p>
    </ConfirmModal>
  </div>
</template>
