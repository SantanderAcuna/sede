<script setup lang="ts">
/**
 * Evaluación de accesibilidad y certificado (F7.8).
 *
 * Dos secciones: las evaluaciones por criterio del Anexo 1 (se registran y se retiran, no se borran) y el certificado del
 * representante legal (borrador, publicado o retirado). Lo que se registra aquí alimenta la declaración de accesibilidad del
 * sitio. Quién puede ver, crear, editar o publicar lo decide el servidor (`accesibilidad.*`); aquí solo se oculta lo que no
 * tendría efecto.
 */
import { computed, nextTick, onMounted, ref } from 'vue'
import { toast } from 'vue3-toastify'
import {
  actualizarCertificado,
  crearCertificado,
  crearEvaluacion,
  listarCertificados,
  listarCriterios,
  listarEvaluaciones,
  publicarCertificado,
  retirarCertificado,
  retirarEvaluacion,
} from '@/api/accesibilidad'
import type { CertificadoAdmin, CriterioDeAccesibilidad, EstadoDeCertificado, EstadoDeEvaluacion, EvaluacionAdmin } from '@/api/accesibilidad'
import { mensajeDeError } from '@/api/client'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import EmptyState from '@/components/feedback/EmptyState.vue'
import { usePermisosDeModulo } from '@/composables/usePermisosDeModulo'
import { OPCIONES_DE_ERROR } from '@/plugins/avisos'
import type { PageMeta } from '@/types/api'
import { erroresDeValidacion } from '../contenido/pagina-editor-logica'
import {
  ETIQUETAS_DE_CERTIFICADO,
  accionesDeCertificado,
  certificadoDe,
  certificadoVacio,
  cuerpoDeCertificado,
  cuerpoDeEvaluacion,
  fechaLegible,
  resultadoDe,
  type FormularioDeCertificado,
  type FormularioDeEvaluacion,
} from './accesibilidad-logica'
import CertificadoFormulario from './CertificadoFormulario.vue'
import EvaluacionFormulario from './EvaluacionFormulario.vue'
import RetiroDeRegistro from './RetiroDeRegistro.vue'

const { puedeCrear, puedeEditar, puedePublicar } = usePermisosDeModulo('accesibilidad')

const POR_PAGINA = 15
const VARIANTE_DE_CERTIFICADO: Record<EstadoDeCertificado, 'success' | 'neutral' | 'warning'> = { borrador: 'warning', publicado: 'success', retirado: 'neutral' }

const criterios = ref<CriterioDeAccesibilidad[]>([])
const cargandoBase = ref(true)
const errorBase = ref<string | null>(null)

// ── Evaluaciones ──────────────────────────────────────────────────────────────
const evaluaciones = ref<EvaluacionAdmin[]>([])
const meta = ref<PageMeta | null>(null)
const cargandoEvaluaciones = ref(false)
const errorEvaluaciones = ref<string | null>(null)
const criterioFiltro = ref('')
const estadoFiltro = ref<EstadoDeEvaluacion | ''>('')
const pagina = ref(1)
const resumen = ref<HTMLElement | null>(null)
const vacioEvaluaciones = computed(() => !cargandoEvaluaciones.value && errorEvaluaciones.value === null && evaluaciones.value.length === 0)

let ultimaPeticion = 0
async function cargarEvaluaciones(): Promise<void> {
  const peticion = ++ultimaPeticion
  cargandoEvaluaciones.value = true
  errorEvaluaciones.value = null
  try {
    const recibidas = await listarEvaluaciones({ criterio: criterioFiltro.value, estado: estadoFiltro.value, pagina: pagina.value, porPagina: POR_PAGINA })
    if (peticion !== ultimaPeticion) return
    evaluaciones.value = recibidas.data
    meta.value = recibidas.meta
  } catch (e) {
    if (peticion === ultimaPeticion) errorEvaluaciones.value = mensajeDeError(e, 'No se pudieron cargar las evaluaciones.')
  } finally {
    if (peticion === ultimaPeticion) cargandoEvaluaciones.value = false
  }
}

function filtrar(): void {
  pagina.value = 1
  void cargarEvaluaciones()
}

async function irA(destino: number): Promise<void> {
  pagina.value = destino
  await cargarEvaluaciones()
  await nextTick()
  resumen.value?.focus()
}

const evaluando = ref(false)
const guardandoEvaluacion = ref(false)
const erroresDeEvaluacion = ref<Record<string, string>>({})

async function guardarEvaluacion(valores: FormularioDeEvaluacion): Promise<void> {
  erroresDeEvaluacion.value = {}
  guardandoEvaluacion.value = true
  try {
    await crearEvaluacion(cuerpoDeEvaluacion(valores))
    toast.success('Evaluación registrada.')
    evaluando.value = false
    await cargarEvaluaciones()
  } catch (e) {
    erroresDeEvaluacion.value = erroresDeValidacion(e)
    if (Object.keys(erroresDeEvaluacion.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo registrar la evaluación.'), OPCIONES_DE_ERROR)
  } finally {
    guardandoEvaluacion.value = false
  }
}

// ── Certificados ──────────────────────────────────────────────────────────────
const certificados = ref<CertificadoAdmin[]>([])
const cargandoCertificados = ref(false)
const errorCertificados = ref<string | null>(null)

async function cargarCertificados(): Promise<void> {
  cargandoCertificados.value = true
  errorCertificados.value = null
  try {
    certificados.value = await listarCertificados()
  } catch (e) {
    errorCertificados.value = mensajeDeError(e, 'No se pudieron cargar los certificados.')
  } finally {
    cargandoCertificados.value = false
  }
}

const editando = ref<CertificadoAdmin | null>(null)
const certificando = ref(false)
const guardandoCertificado = ref(false)
const erroresDeCertificado = ref<Record<string, string>>({})
const tituloDeCertificado = computed(() => (editando.value === null ? 'Nuevo certificado' : `Certificado versión ${editando.value.version}`))
const inicialDeCertificado = computed<FormularioDeCertificado>(() => (editando.value === null ? certificadoVacio() : certificadoDe(editando.value)))

function abrirCertificado(destino: CertificadoAdmin | null): void {
  editando.value = destino
  erroresDeCertificado.value = {}
  certificando.value = true
}

function cerrarCertificado(): void {
  certificando.value = false
  editando.value = null
}

async function guardarCertificado(valores: FormularioDeCertificado): Promise<void> {
  erroresDeCertificado.value = {}
  guardandoCertificado.value = true
  try {
    if (editando.value === null) await crearCertificado(cuerpoDeCertificado(valores))
    else await actualizarCertificado(editando.value.uuid, cuerpoDeCertificado(valores))
    toast.success('Borrador guardado.')
    cerrarCertificado()
    await cargarCertificados()
  } catch (e) {
    erroresDeCertificado.value = erroresDeValidacion(e)
    if (Object.keys(erroresDeCertificado.value).length === 0) toast.error(mensajeDeError(e, 'No se pudo guardar el certificado.'), OPCIONES_DE_ERROR)
  } finally {
    guardandoCertificado.value = false
  }
}

async function publicar(destino: CertificadoAdmin): Promise<void> {
  try {
    await publicarCertificado(destino.uuid)
    toast.success('Certificado publicado.')
    await cargarCertificados()
  } catch (e) {
    toast.error(mensajeDeError(e, 'No se pudo publicar el certificado.'), OPCIONES_DE_ERROR)
  }
}

// ── Retiros ───────────────────────────────────────────────────────────────────
type Retirable = { tipo: 'evaluacion'; registro: EvaluacionAdmin } | { tipo: 'certificado'; registro: CertificadoAdmin }

const porRetirar = ref<Retirable | null>(null)
const retirando = ref(false)
const errorAlRetirar = ref<string | null>(null)
const dialogoAbierto = computed({
  get: () => porRetirar.value !== null,
  set: (abierto: boolean) => {
    if (!abierto) porRetirar.value = null
  },
})
const objetoDelRetiro = computed(() => {
  const destino = porRetirar.value
  if (destino === null) return null
  return destino.tipo === 'evaluacion' ? `la evaluación de ${destino.registro.criterio.codigo} del ${fechaLegible(destino.registro.evaluado_en)}` : `el certificado versión ${destino.registro.version}`
})

function pedirRetiro(destino: Retirable): void {
  porRetirar.value = destino
  errorAlRetirar.value = null
}

async function retirar(motivo: string): Promise<void> {
  const destino = porRetirar.value
  if (destino === null) return
  retirando.value = true
  errorAlRetirar.value = null
  try {
    if (destino.tipo === 'evaluacion') await retirarEvaluacion(destino.registro.uuid, motivo)
    else await retirarCertificado(destino.registro.uuid, motivo)
    porRetirar.value = null
    toast.success('Registro retirado.')
    await Promise.all([cargarEvaluaciones(), cargarCertificados()])
  } catch (e) {
    errorAlRetirar.value = mensajeDeError(e, 'No se pudo retirar el registro.')
  } finally {
    retirando.value = false
  }
}

async function cargar(): Promise<void> {
  cargandoBase.value = true
  errorBase.value = null
  try {
    criterios.value = await listarCriterios()
    await Promise.all([cargarEvaluaciones(), cargarCertificados()])
  } catch (e) {
    errorBase.value = mensajeDeError(e, 'No se pudo cargar la evaluación de accesibilidad.')
  } finally {
    cargandoBase.value = false
  }
}

onMounted(cargar)

const CLASE_CAMPO = 'mt-1.5 h-11 w-full rounded-lg border border-border-strong bg-surface px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue'
</script>

<template>
  <div class="min-w-0 max-w-full space-y-6">
    <header>
      <h1 class="text-xl font-semibold text-text">Evaluación de accesibilidad</h1>
      <p class="mt-1 max-w-2xl text-sm text-text-muted">
        Registre el resultado de cada criterio del Anexo 1 de la Resolución 1519 de 2020 y lleve el certificado del representante legal. Lo registrado no se borra: se retira con su motivo. La declaración de accesibilidad del sitio se alimenta de esto.
      </p>
    </header>

    <p v-if="cargandoBase" class="rounded-xl bg-surface p-6 text-sm text-text-muted ring-1 ring-border" role="status">Cargando…</p>
    <div v-else-if="errorBase" class="rounded-xl border border-state-red/30 bg-state-red-bg p-5" role="alert">
      <p class="font-medium text-red-800">No se pudo cargar la evaluación de accesibilidad</p>
      <p class="mt-1 text-sm text-red-800">{{ errorBase }}</p>
      <BaseButton class="mt-3" variant="outline" size="sm" @click="cargar">Reintentar</BaseButton>
    </div>

    <template v-else>
      <section aria-labelledby="evaluaciones-titulo" class="min-w-0 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <h2 id="evaluaciones-titulo" ref="resumen" tabindex="-1" class="text-lg font-semibold text-text focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gov-blue">
            Evaluaciones
          </h2>
          <BaseButton v-if="puedeCrear && !evaluando" @click="evaluando = true">Nueva evaluación</BaseButton>
        </div>

        <EvaluacionFormulario v-if="evaluando" :criterios="criterios" :guardando="guardandoEvaluacion" :errores-del-servidor="erroresDeEvaluacion" @guardar="guardarEvaluacion" @cancelar="evaluando = false" />

        <div class="min-w-0 space-y-4 rounded-xl bg-surface p-5 ring-1 ring-border">
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="evaluaciones-criterio" class="text-sm font-medium text-text">Criterio</label>
              <select id="evaluaciones-criterio" v-model="criterioFiltro" :class="CLASE_CAMPO" @change="filtrar">
                <option value="">Todos</option>
                <option v-for="criterio in criterios" :key="criterio.codigo" :value="criterio.codigo">{{ criterio.codigo }} · {{ criterio.nombre }}</option>
              </select>
            </div>
            <div>
              <label for="evaluaciones-estado" class="text-sm font-medium text-text">Estado</label>
              <select id="evaluaciones-estado" v-model="estadoFiltro" :class="CLASE_CAMPO" @change="filtrar">
                <option value="">Todas</option>
                <option value="vigente">Vigentes</option>
                <option value="retirada">Retiradas</option>
              </select>
            </div>
          </div>

          <p v-if="cargandoEvaluaciones" class="text-sm text-text-muted" role="status">Cargando…</p>
          <div v-else-if="errorEvaluaciones" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
            <p class="text-sm text-red-800">{{ errorEvaluaciones }}</p>
            <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarEvaluaciones">Reintentar</BaseButton>
          </div>
          <EmptyState v-else-if="vacioEvaluaciones" title="Aún no hay evaluaciones" subtitle="Las evaluaciones que registre aparecerán aquí." />
          <div v-else class="relative overflow-x-auto">
            <table class="w-full min-w-[44rem] text-left text-sm">
              <caption class="sr-only">
                Evaluaciones de accesibilidad
              </caption>
              <thead class="border-b border-border text-text-muted">
                <tr>
                  <th scope="col" class="py-2 pr-3 font-medium">Criterio</th>
                  <th scope="col" class="py-2 pr-3 font-medium">Resultado</th>
                  <th scope="col" class="py-2 pr-3 font-medium">Dónde y cuándo</th>
                  <th scope="col" class="py-2 font-medium"><span class="sr-only">Acciones</span></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border">
                <tr v-for="fila in evaluaciones" :key="fila.uuid" class="align-top">
                  <td class="max-w-xs py-3 pr-3">
                    <p class="font-medium text-text">{{ fila.criterio.codigo }} · {{ fila.criterio.nombre }}</p>
                    <p v-if="fila.hallazgo" class="mt-1 break-words text-xs text-text-muted">Hallazgo: {{ fila.hallazgo }}</p>
                    <p v-if="fila.evidencia" class="mt-1 break-words text-xs text-text-muted">Evidencia: {{ fila.evidencia.titulo }}</p>
                    <p v-if="fila.motivo_retiro" class="mt-1 text-xs text-text-muted">Motivo del retiro: {{ fila.motivo_retiro }}</p>
                  </td>
                  <td class="py-3 pr-3">
                    <BaseBadge :variant="fila.estado === 'retirada' ? 'neutral' : fila.cumple ? 'success' : 'danger'">{{ fila.estado === 'retirada' ? 'Retirada' : resultadoDe(fila) }}</BaseBadge>
                  </td>
                  <td class="py-3 pr-3 text-text-muted">
                    <p class="break-all">{{ fila.url_evaluada }}</p>
                    <p class="text-xs">{{ fechaLegible(fila.evaluado_en) }}<template v-if="fila.herramienta"> · {{ fila.herramienta }}</template><template v-if="fila.evaluador"> · {{ fila.evaluador }}</template></p>
                  </td>
                  <td class="py-3 text-right">
                    <BaseButton v-if="puedePublicar && fila.estado === 'vigente'" variant="outline" size="sm" :aria-label="`Retirar la evaluación de ${fila.criterio.codigo} del ${fechaLegible(fila.evaluado_en)}`" @click="pedirRetiro({ tipo: 'evaluacion', registro: fila })"
                      >Retirar</BaseButton
                    >
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <nav v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3" aria-label="Paginación de las evaluaciones">
            <BaseButton variant="outline" size="sm" :disabled="meta.current_page <= 1" @click="irA(meta.current_page - 1)">Anterior</BaseButton>
            <span class="text-sm text-text-muted">Página {{ meta.current_page }} de {{ meta.last_page }} · {{ meta.total }} evaluaciones</span>
            <BaseButton variant="outline" size="sm" :disabled="meta.current_page >= meta.last_page" @click="irA(meta.current_page + 1)">Siguiente</BaseButton>
          </nav>
        </div>
      </section>

      <section aria-labelledby="certificados-titulo" class="min-w-0 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 id="certificados-titulo" class="text-lg font-semibold text-text">Certificado</h2>
            <p class="mt-1 max-w-2xl text-sm text-text-muted">Lo firma el representante legal con la auditoría interna de la Oficina TIC. No se publica sin al menos una evaluación registrada.</p>
          </div>
          <BaseButton v-if="puedeCrear && !certificando" @click="abrirCertificado(null)">Nuevo certificado</BaseButton>
        </div>

        <CertificadoFormulario
          v-if="certificando"
          :key="editando?.uuid ?? 'nuevo'"
          :inicial="inicialDeCertificado"
          :titulo="tituloDeCertificado"
          :guardando="guardandoCertificado"
          :errores-del-servidor="erroresDeCertificado"
          @guardar="guardarCertificado"
          @cancelar="cerrarCertificado"
        />

        <div class="min-w-0 space-y-3 rounded-xl bg-surface p-5 ring-1 ring-border">
          <p v-if="cargandoCertificados" class="text-sm text-text-muted" role="status">Cargando…</p>
          <div v-else-if="errorCertificados" class="rounded-lg border border-state-red/30 bg-state-red-bg p-3" role="alert">
            <p class="text-sm text-red-800">{{ errorCertificados }}</p>
            <BaseButton class="mt-2" variant="outline" size="sm" @click="cargarCertificados">Reintentar</BaseButton>
          </div>
          <EmptyState v-else-if="certificados.length === 0" title="Aún no hay certificados" subtitle="Cree el borrador cuando la auditoría interna esté lista." />
          <ul v-else class="divide-y divide-border">
            <li v-for="fila in certificados" :key="fila.uuid" class="flex flex-wrap items-start justify-between gap-3 py-3">
              <div class="min-w-0">
                <p class="font-medium text-text">
                  Versión {{ fila.version }} · nivel {{ fila.nivel_wcag }}
                  <BaseBadge :variant="VARIANTE_DE_CERTIFICADO[fila.estado]">{{ ETIQUETAS_DE_CERTIFICADO[fila.estado] }}</BaseBadge>
                </p>
                <p class="text-sm text-text-muted">{{ fila.emisor_nombre }}, {{ fila.emisor_cargo }} · emitido el {{ fechaLegible(fila.fecha_emision) }}</p>
                <p v-if="fila.motivo_retiro" class="mt-1 text-xs text-text-muted">Motivo del retiro: {{ fila.motivo_retiro }}</p>
              </div>
              <div class="flex flex-wrap justify-end gap-2">
                <BaseButton v-if="puedeEditar && accionesDeCertificado(fila).editar" variant="outline" size="sm" :aria-label="`Editar el certificado versión ${fila.version}`" @click="abrirCertificado(fila)">Editar</BaseButton>
                <BaseButton v-if="puedePublicar && accionesDeCertificado(fila).publicar" variant="outline" size="sm" :aria-label="`Publicar el certificado versión ${fila.version}`" @click="publicar(fila)">Publicar</BaseButton>
                <BaseButton v-if="puedePublicar && accionesDeCertificado(fila).retirar" variant="outline" size="sm" :aria-label="`Retirar el certificado versión ${fila.version}`" @click="pedirRetiro({ tipo: 'certificado', registro: fila })"
                  >Retirar</BaseButton
                >
              </div>
            </li>
          </ul>
        </div>
      </section>
    </template>

    <RetiroDeRegistro v-model="dialogoAbierto" :objeto="objetoDelRetiro" :retirando="retirando" :error="errorAlRetirar" @retirar="retirar" />
  </div>
</template>
