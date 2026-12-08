<script setup lang="ts">
/**
 * Disposición del panel autenticado: menú lateral, cabecera y contenido.
 *
 * El estado del menú (plegado y grupos abiertos) vive **aquí** y no en un
 * almacén: este componente es su único consumidor, y crear un almacén para un
 * solo lector es una indirección que después nadie recuerda por qué existe. Se
 * conserva entre recargas porque plegar el menú y perderlo al navegar molesta.
 *
 * El menú **filtra por permiso** (D-42) usando el almacén de sesión, y por
 * debajo de `lg` se convierte en un panel deslizante con su botón y su fondo
 * (D-33). La cabecera no muestra usuario ni notificaciones inventadas: sin
 * sesión real dice que no la hay.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterView, RouterLink, useRoute, useRouter } from 'vue-router'
import { construirMigas } from './migas'

import CommandPalette from '@/components/feedback/CommandPalette.vue'
import AppLogo from '@/components/base/AppLogo.vue'
import AccessibilityBar from '@/components/base/AccessibilityBar.vue'
import { GRUPOS_NAVEGACION } from '@/config/navegacion'
import { permisoDeRuta } from '@/config/permisos'
import { useSesionStore } from '@/stores/sesion'

/** Árbol del menú: secciones de la matriz → subsecciones → módulos (`config/navegacion.ts`). */
const grupos = GRUPOS_NAVEGACION

const CLAVE_INTERFAZ = 'sede.panel.interfaz'

interface EstadoInterfaz {
  plegado: boolean
  gruposAbiertos: Record<string, boolean>
}

function leerInterfaz(): EstadoInterfaz {
  const porDefecto: EstadoInterfaz = { plegado: false, gruposAbiertos: {} }
  try {
    const crudo = window.localStorage.getItem(CLAVE_INTERFAZ)
    if (crudo === null) return porDefecto
    const guardado = JSON.parse(crudo) as Partial<EstadoInterfaz>
    return {
      plegado: typeof guardado.plegado === 'boolean' ? guardado.plegado : porDefecto.plegado,
      gruposAbiertos:
        typeof guardado.gruposAbiertos === 'object' && guardado.gruposAbiertos !== null
          ? guardado.gruposAbiertos
          : porDefecto.gruposAbiertos,
    }
  } catch {
    // Almacenamiento no disponible o contenido corrupto: se sigue con los
    // valores por defecto. Una preferencia de interfaz nunca debe romper la vista.
    return porDefecto
  }
}

const interfaz = ref<EstadoInterfaz>(leerInterfaz())

watch(
  interfaz,
  (valor) => {
    try {
      window.localStorage.setItem(CLAVE_INTERFAZ, JSON.stringify(valor))
    } catch {
      // Sin persistencia se pierde la preferencia, no la funcionalidad.
    }
  },
  { deep: true },
)

const ruta = useRoute()
const enrutador = useRouter()
const paleta = ref<InstanceType<typeof CommandPalette> | null>(null)
const menuUsuarioAbierto = ref(false)

async function cerrarSesion(): Promise<void> {
  menuUsuarioAbierto.value = false
  await sesion.cerrarSesion()
  // Recarga dura del navegador para resetear TODO el estado del cliente:
  //   - Pinia (incluso con 1 después del logout, queremos resetear)
  //   - Cualquier cache del router
  //   - Cualquier cache del cache-buster
  // window.location.replace() evita que se pueda usar "back" para volver al panel.
  window.location.replace('/admin/acceso')
}

/**
 * Estado de sesión. Hoy siempre vacío (ver `src/stores/sesion.ts`), y por eso
 * la cabecera no puede mostrar un usuario ni el menú ofrecer módulos.
 */
const sesion = useSesionStore()

/** Una ruta está activa cuando la actual es ella o cuelga de ella. */
function estaActiva(destino: string): boolean {
  if (destino === '/') return ruta.path === '/'
  const coincide = (r: string): boolean => ruta.path === r || ruta.path.startsWith(`${r}/`)
  if (!coincide(destino)) return false
  // «/usuarios/roles» cuelga de «/usuarios», pero solo el item más específico se marca activo.
  return !grupos.some((g) => g.items.some((i) => i.ruta.length > destino.length && coincide(i.ruta)))
}

function grupoAbierto(id: string): boolean {
  return interfaz.value.gruposAbiertos[id] ?? true
}

function alternarGrupo(id: string): void {
  interfaz.value.gruposAbiertos[id] = !grupoAbierto(id)
  void nextTick(actualizarBarra)
}

function alternarMenu(): void {
  interfaz.value.plegado = !interfaz.value.plegado
  void nextTick(actualizarBarra)
}

/**
 * Grupos e items que la sesión actual puede ver.
 *
 * El permiso no se repite aquí: se pregunta al mapa compartido por la ruta de
 * cada item, el mismo que usa el enrutador para autorizar la navegación. Con
 * dos listas separadas, el menú podría ofrecer un módulo que la guardia
 * bloquea, o esconder uno al que sí se tiene acceso.
 */
const gruposVisibles = computed(() =>
  grupos
    .map((grupo) => ({
      ...grupo,
      items: grupo.items.filter((item) => sesion.tienePermiso(permisoDeRuta(item.ruta)) && sesion.tienePermiso(item.permiso)),
    }))
    .filter((grupo) => grupo.items.length > 0),
)

const comandos = computed(() =>
  gruposVisibles.value.flatMap((grupo) =>
    grupo.items.map((item) => ({
      id: item.ruta,
      label: item.label,
      group: grupo.label,
      route: item.ruta,
      icon: item.icono,
    })),
  ),
)

/**
 * Iniciales del avatar, derivadas del nombre real. Sin sesión no hay nombre que
 * abreviar, así que se devuelve cadena vacía y la cabecera dice que no hay
 * sesión: unas iniciales fijas afirmarían una identidad que no existe.
 */
const iniciales = computed(() => {
  const nombre = sesion.usuario?.nombre
  if (!nombre) return ''
  return nombre
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte.charAt(0).toUpperCase())
    .join('')
})

/** Menú móvil: por debajo de `lg` la barra lateral se abre y se cierra. */
const menuMovilAbierto = ref(false)

/**
 * El menú tiene más módulos que alto de pantalla. Al abrir una ruta que queda
 * por debajo (las de configuración, por ejemplo), el elemento activo se lleva a
 * la vista: si no, la persona aterriza en una pantalla cuyo módulo no ve marcado
 * y parece que el menú no lo tiene.
 */
const navegacion = ref<HTMLElement | null>(null)

async function llevarActivoALaVista(): Promise<void> {
  await nextTick()
  const contenedor = navegacion.value
  if (contenedor === null) return
  const activo = contenedor.querySelector<HTMLElement>('[data-activo="true"]')
  if (activo === null) return
  const cajaContenedor = contenedor.getBoundingClientRect()
  const cajaActivo = activo.getBoundingClientRect()
  const fueraArriba = cajaActivo.top < cajaContenedor.top
  const fueraAbajo = cajaActivo.bottom > cajaContenedor.bottom
  if (fueraArriba || fueraAbajo) {
    activo.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  }
}

onMounted(() => { void llevarActivoALaVista() })
watch(() => ruta.fullPath, () => { void llevarActivoALaVista() })

/*
 * Barra de desplazamiento propia del menú.
 *
 * El menú supera el alto de la pantalla y algunos navegadores (Chrome con barras
 * superpuestas en Linux, por ejemplo) ocultan la nativa hasta que se hace scroll:
 * parece que el menú termina en el último módulo visible. Esta barra se pinta
 * siempre, dice cuánto queda y se puede arrastrar o pulsar para llegar a los
 * últimos módulos (Entidades adscritas, Dependencias, Contactos, Sedes…).
 */
const alturaBarra = ref(0)
const posicionBarra = ref(0)
const barraVisible = ref(false)
const arrastrando = ref(false)
let observador: ResizeObserver | null = null
let observadorContenido: MutationObserver | null = null
let cuadroPendiente = 0

/**
 * Recalcular la barra se pide muchas veces (scroll, cambio de grupo, carga de
 * fuentes, cambio de ancho). Se agrupa en un cuadro para no medir el DOM en cada
 * evento: la barra sigue el contenido, no lo frena.
 */
function programarBarra(): void {
  if (cuadroPendiente !== 0 || typeof requestAnimationFrame === 'undefined') {
    if (cuadroPendiente === 0 && typeof requestAnimationFrame === 'undefined') actualizarBarra()
    return
  }
  cuadroPendiente = requestAnimationFrame(() => {
    cuadroPendiente = 0
    actualizarBarra()
  })
}

function actualizarBarra(): void {
  const nav = navegacion.value
  if (nav === null) return
  const recorrido = nav.scrollHeight - nav.clientHeight
  barraVisible.value = recorrido > 1
  if (!barraVisible.value) return
  // Proporción real contenido/ventana, con un mínimo de 44 px: el pulgar es
  // pequeño pero sigue siendo un blanco táctil cómodo (WCAG 2.5.5). Nunca crece
  // más que la pista, para que al llegar al final el pulgar toque el borde.
  const alto = Math.min(nav.clientHeight, Math.max(44, Math.round((nav.clientHeight * nav.clientHeight) / nav.scrollHeight)))
  const maximo = Math.max(1, nav.clientHeight - alto)
  alturaBarra.value = alto
  posicionBarra.value = Math.round((nav.scrollTop / recorrido) * maximo)
}

function saltarEnBarra(evento: MouseEvent): void {
  const nav = navegacion.value
  if (nav === null) return
  const pista = evento.currentTarget as HTMLElement
  const caja = pista.getBoundingClientRect()
  const maximo = Math.max(1, nav.clientHeight - alturaBarra.value)
  const centro = evento.clientY - caja.top - alturaBarra.value / 2
  const proporcion = Math.min(1, Math.max(0, centro / maximo))
  nav.scrollTop = Math.min(nav.scrollHeight - nav.clientHeight, proporcion * (nav.scrollHeight - nav.clientHeight))
  actualizarBarra()
}

function arrastrarBarra(evento: PointerEvent): void {
  const nav = navegacion.value
  if (nav === null) return
  evento.preventDefault()
  arrastrando.value = true
  const inicioY = evento.clientY
  const inicioScroll = nav.scrollTop
  const mover = (movimiento: PointerEvent): void => {
    const recorrido = nav.scrollHeight - nav.clientHeight
    const maximo = Math.max(1, nav.clientHeight - alturaBarra.value)
    nav.scrollTop = Math.min(recorrido, Math.max(0, inicioScroll + ((movimiento.clientY - inicioY) * recorrido) / maximo))
    actualizarBarra()
  }
  const soltar = (): void => {
    arrastrando.value = false
    window.removeEventListener('pointermove', mover)
    window.removeEventListener('pointerup', soltar)
  }
  window.addEventListener('pointermove', mover)
  window.addEventListener('pointerup', soltar)
}

onMounted(() => {
  const nav = navegacion.value
  if (nav !== null) {
    if (typeof ResizeObserver !== 'undefined') {
      observador = new ResizeObserver(() => programarBarra())
      observador.observe(nav)
    }
    // Los grupos se pliegan/despliegan y los ítems se filtran por permisos: el
    // alto del contenido cambia sin que cambie el alto del contenedor.
    if (typeof MutationObserver !== 'undefined') {
      observadorContenido = new MutationObserver(() => programarBarra())
      observadorContenido.observe(nav, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] })
    }
    if (typeof window !== 'undefined') window.addEventListener('resize', programarBarra)
    actualizarBarra()
  }
})

onBeforeUnmount(() => {
  observador?.disconnect()
  observador = null
  observadorContenido?.disconnect()
  observadorContenido = null
  if (typeof window !== 'undefined') window.removeEventListener('resize', programarBarra)
  if (typeof cancelAnimationFrame !== 'undefined' && cuadroPendiente !== 0) cancelAnimationFrame(cuadroPendiente)
})

/**
 * En móvil el menú se muestra siempre con texto, aunque en escritorio esté
 * plegado: una columna de iconos sueltos a pantalla completa no se entiende.
 */
const menuExpandido = computed(() => !interfaz.value.plegado || menuMovilAbierto.value)

const botonDelMenu = ref<HTMLButtonElement | null>(null)
const botonCerrarMenu = ref<HTMLButtonElement | null>(null)

/**
 * Abre el cajón del menú móvil y le pasa el foco: mientras está abierto el resto de la pantalla queda inerte, así que el foco
 * tiene que estar dentro de él (WCAG 2.4.3).
 */
async function abrirMenuMovil(): Promise<void> {
  menuMovilAbierto.value = true
  await nextTick()
  botonCerrarMenu.value?.focus()
}

/** Cierra el cajón y devuelve el foco al botón que lo abrió, para no dejar a quien navega con teclado sin lugar. */
async function cerrarMenuMovil(): Promise<void> {
  menuMovilAbierto.value = false
  await nextTick()
  botonDelMenu.value?.focus()
}

function alternarMenuMovil(): void {
  void (menuMovilAbierto.value ? cerrarMenuMovil() : abrirMenuMovil())
}

/**
 * Esc cierra el cajón, como cualquier diálogo (WAI-ARIA APG, patrón de diálogo modal). Se escucha en la ventana, no en el menú:
 * así funciona aunque el foco esté en otro lugar (por ejemplo, el botón flotante de accesibilidad).
 */
function alPulsarTecla(evento: KeyboardEvent): void {
  if (evento.key === 'Escape') void cerrarMenuMovil()
}

watch(menuMovilAbierto, (abierto) => {
  if (abierto) window.addEventListener('keydown', alPulsarTecla)
  else window.removeEventListener('keydown', alPulsarTecla)
})
onBeforeUnmount(() => window.removeEventListener('keydown', alPulsarTecla))

// Si el cajón quedó abierto y la ventana pasa a escritorio, el menú ya es una columna fija: el cajón no debe seguir
// haciendo inerte el contenido.
let consultaDeEscritorio: MediaQueryList | undefined
function alCambiarAEscritorio(evento: MediaQueryListEvent): void {
  if (evento.matches) menuMovilAbierto.value = false
}
onMounted(() => {
  if (typeof window.matchMedia !== 'function') return
  consultaDeEscritorio = window.matchMedia('(min-width: 1024px)')
  consultaDeEscritorio.addEventListener('change', alCambiarAEscritorio)
})
onBeforeUnmount(() => consultaDeEscritorio?.removeEventListener('change', alCambiarAEscritorio))

// Elegir un destino cierra el menú móvil; si no, la barra seguiría tapando la
// pantalla y habría que cerrarla con un segundo toque que nadie espera.
watch(
  () => ruta.fullPath,
  () => {
    menuMovilAbierto.value = false
  },
)

/**
 * Miga de pan. El último nivel es la página actual: no se enlaza a sí mismo y
 * se marca con `aria-current="page"`. El nombre sale de `meta.titulo` cuando
 * existe, porque el segmento de la URL («gestion-documental») no es un nombre.
 */
const migas = computed(() => {
  const rutaExiste = (destino: string): boolean => {
    const resuelta = enrutador.resolve(destino)
    // La ruta comodín (`no-encontrado`) responde a cualquier dirección: no cuenta.
    return resuelta.name !== undefined && resuelta.name !== 'no-encontrado'
  }
  return construirMigas(
    ruta.path,
    ruta.meta.miga ?? ruta.meta.titulo,
    rutaExiste,
    (destino) => (rutaExiste(destino) ? enrutador.resolve(destino).meta.titulo : undefined),
  )
})
</script>

<template>
  <div class="min-h-screen flex bg-slate-50 text-slate-900">
    <!--
      Primer elemento enfocable de la página. Sin él, quien navega con teclado
      tiene que tabular por todo el menú —hasta sesenta enlaces— antes de llegar
      al contenido. Se oculta con recorte y no con `display:none`, porque un
      elemento que no se pinta tampoco recibe el foco.
    -->
    <a class="salto-contenido" href="#contenido-principal" :inert="menuMovilAbierto || undefined">Saltar al contenido principal</a>

    <!-- Fondo del menú móvil: se pulsa para cerrarlo, como cualquier cajón. -->
    <div
      v-if="menuMovilAbierto"
      class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
      aria-hidden="true"
      @click="cerrarMenuMovil"
    />

    <!-- Menú lateral -->
    <aside
      id="navegacion-principal"
      :class="[
        'flex flex-col bg-white border-r border-slate-200 shrink-0',
        'transition-transform lg:transition-[width] duration-200',
        // Por debajo de `lg` sale del flujo y se desliza desde la izquierda; a
        // partir de `lg` ocupa su columna pero queda fijo a la altura de la pantalla (sticky):
        // la página se desplaza y el menú no, y su lista de módulos tiene scroll propio.
        'fixed inset-y-0 left-0 z-40 w-64 lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:self-start',
        menuMovilAbierto ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        interfaz.plegado ? 'lg:w-16' : 'lg:w-64',
      ]"
      aria-label="Navegación principal"
      :role="menuMovilAbierto ? 'dialog' : undefined"
      :aria-modal="menuMovilAbierto ? 'true' : undefined"
    >
      <div class="h-16 px-4 flex items-center gap-3 border-b border-slate-200">
        <AppLogo variant="dark" :size="38" :show-text="menuExpandido" />
        <button
          v-if="menuMovilAbierto"
          ref="botonCerrarMenu"
          type="button"
          class="lg:hidden ml-auto h-11 w-11 grid place-items-center rounded-lg text-slate-600 hover:bg-slate-100"
          aria-label="Cerrar el menú de navegación"
          @click="cerrarMenuMovil"
        >
          <FaIcon icon="xmark" class="h-5 w-5" aria-hidden="true" />
        </button>
      </div>

      <div class="relative min-h-0 flex-1">
      <nav ref="navegacion" class="panel-scroll min-h-0 h-full overflow-y-auto overscroll-contain py-3 pr-3 pb-8" @scroll.passive="actualizarBarra">
        <!--
          Sin nada que mostrar se dice POR QUÉ, que no es lo mismo en los dos
          casos: no haber entrado y haber entrado sin permiso para ningún
          módulo. Un mensaje único mentiría en uno de los dos.
        -->
        <p v-if="gruposVisibles.length === 0 && !sesion.iniciada" class="px-4 py-6 text-xs text-slate-600">
          No hay módulos disponibles: no hay una sesión iniciada. El menú se mostrará cuando el
          módulo de identidad esté conectado.
        </p>
        <p v-else-if="gruposVisibles.length === 0" class="px-4 py-6 text-xs text-slate-600">
          Su cuenta no tiene permiso para ningún módulo del panel. Si cree que es un error,
          contacte con la entidad.
        </p>

        <div v-for="grupo in gruposVisibles" :key="grupo.id" class="px-2 mb-2">
          <!--
            Una sección con UN solo módulo es el enlace: sin collapse y sin repetir su nombre. Con varios,
            la cabecera pliega y los módulos cuelgan de ella (un solo nivel, como la columna B de la matriz).
          -->
          <button
            v-if="menuExpandido && grupo.items.length > 1"
            type="button"
            class="w-full flex items-center justify-between gap-2 px-2 py-1.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-600 hover:text-slate-700"
            :aria-expanded="grupoAbierto(grupo.id)"
            :aria-controls="`grupo-${grupo.id}`"
            @click="alternarGrupo(grupo.id)"
          >
            {{ grupo.label }}
            <svg :class="['h-3 w-3 transition-transform', grupoAbierto(grupo.id) ? 'rotate-90' : '']" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
              <path d="M7 5l6 5-6 5V5z" />
            </svg>
          </button>
          <ul v-show="grupo.items.length === 1 || !menuExpandido || grupoAbierto(grupo.id)" :id="`grupo-${grupo.id}`" class="space-y-1 mt-1">
            <li v-for="item in grupo.items" :key="item.ruta">
              <RouterLink
                :to="item.ruta"
                :title="menuExpandido ? undefined : item.label"
                :aria-label="menuExpandido ? undefined : item.label"
                :data-activo="estaActiva(item.ruta) ? 'true' : undefined"
                :class="[
                  'group relative flex items-center gap-2.5 px-2 py-2 rounded-lg text-sm transition-all',
                  estaActiva(item.ruta)
                    ? 'bg-gov-blue-light text-gov-blue-dark font-semibold'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                ]"
              >
                <span :class="['absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-5 rounded-full transition-all', estaActiva(item.ruta) ? 'bg-gov-blue' : 'bg-transparent group-hover:bg-gov-blue/40']" aria-hidden="true" />
                <FaIcon :icon="item.icono" :class="['w-4 h-4 shrink-0 transition-colors', estaActiva(item.ruta) ? 'text-gov-blue' : 'text-slate-400 group-hover:text-gov-blue']" aria-hidden="true" />
                <!-- El nombre se parte en varias líneas: las subsecciones de la matriz son largas y cortadas no se entienden. -->
                <span v-if="menuExpandido" class="min-w-0 flex-1 leading-snug">{{ item.label }}</span>
                <span v-if="menuExpandido && item.enConstruccion" class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-normal text-slate-700">Pendiente</span>
              </RouterLink>
            </li>
          </ul>
        </div>
      </nav>
      <div v-if="barraVisible" class="absolute inset-y-2 right-0 w-5" aria-hidden="true" @click="saltarEnBarra">
        <!-- La pista visible son 6 px; el área de agarre mide 20 px para cumplir
             el objetivo táctil sin engordar la estética del menú. -->
        <div class="absolute inset-y-0 right-1.5 w-1.5 rounded-full bg-slate-200/90" />
        <div
          class="group absolute right-0 w-5 cursor-grab touch-none"
          :class="arrastrando ? 'cursor-grabbing' : ''"
          :style="{ top: `${posicionBarra}px`, height: `${alturaBarra}px` }"
          @pointerdown.stop="arrastrarBarra"
        >
          <div
            class="absolute right-1.5 top-0 h-full w-1.5 rounded-full bg-slate-400 transition-[width,background-color] duration-150 group-hover:w-2.5 group-hover:bg-slate-500"
            :class="arrastrando ? 'w-2.5 bg-slate-600' : ''"
          />
        </div>
      </div>
      </div>

      <!-- Plegar en escritorio. En móvil la barra siempre ocupa `w-64`, así que
           el control no tendría efecto y se oculta. -->
      <button
        type="button"
        class="hidden lg:flex h-10 border-t border-slate-200 text-xs text-slate-600 hover:bg-slate-50 items-center justify-center gap-2"
        :aria-expanded="!interfaz.plegado"
        :aria-label="menuExpandido ? 'Colapsar el menú' : 'Expandir el menú'"
        @click="alternarMenu()"
      >
        <svg
          :class="['h-4 w-4 transition-transform', interfaz.plegado ? '' : 'rotate-180']"
          viewBox="0 0 20 20"
          fill="currentColor"
          aria-hidden="true"
        >
          <path d="M13 5l-6 5 6 5V5z" />
        </svg>
        <span v-if="menuExpandido">Colapsar</span>
      </button>
    </aside>

    <!-- Contenido -->
    <div class="flex-1 flex flex-col min-w-0" :inert="menuMovilAbierto || undefined">
      <header class="h-16 px-6 flex items-center gap-4 bg-white border-b border-slate-200">
        <!--
          Abre el menú lateral por debajo de `lg`. Declara qué controla y si
          está abierto, que es lo que necesita un lector de pantalla para no
          perderse: el destino real de un botón de menú no se adivina.
        -->
        <button
          ref="botonDelMenu"
          type="button"
          class="lg:hidden h-9 w-9 grid place-items-center rounded-lg text-slate-600 hover:bg-slate-100"
          :aria-expanded="menuMovilAbierto"
          aria-controls="navegacion-principal"
          :aria-label="menuMovilAbierto ? 'Cerrar el menú de navegación' : 'Abrir el menú de navegación'"
          @click="alternarMenuMovil"
        >
          <FaIcon :icon="menuMovilAbierto ? 'xmark' : 'bars'" class="h-5 w-5" aria-hidden="true" />
        </button>

        <nav class="hidden sm:flex items-center gap-1 text-sm text-slate-600 min-w-0" aria-label="Migas de pan">
          <!-- El último nivel es la página actual: no se enlaza a sí mismo y se
               marca con `aria-current="page"`. -->
          <template v-if="migas.length === 0">
            <span class="truncate text-slate-700" aria-current="page">Inicio</span>
          </template>
          <template v-else>
            <RouterLink to="/" class="hover:text-gov-blue">Inicio</RouterLink>
            <template v-for="miga in migas" :key="miga.label + miga.esActual">
              <span class="text-slate-300" aria-hidden="true">/</span>
              <span v-if="miga.esActual" class="truncate text-slate-700" aria-current="page">
                {{ miga.label }}
              </span>
              <span v-else-if="miga.ruta === null" class="truncate">{{ miga.label }}</span>
              <RouterLink v-else :to="miga.ruta" class="hover:text-gov-blue truncate">
                {{ miga.label }}
              </RouterLink>
            </template>
          </template>
        </nav>

        <div class="flex-1" />

        <button
          type="button"
          class="hidden md:flex items-center gap-2 px-3 h-9 rounded-lg ring-1 ring-slate-200 text-sm text-slate-600 hover:bg-slate-50"
          @click="paleta?.open()"
        >
          <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path
              fill-rule="evenodd"
              d="M9 3a6 6 0 104.47 10.03l3.25 3.25a.75.75 0 101.06-1.06l-3.25-3.25A6 6 0 009 3z"
              clip-rule="evenodd"
            />
          </svg>
          Buscar…
          <kbd class="ml-2 text-[10px] font-mono px-1.5 py-0.5 bg-slate-100 rounded text-slate-700">⌘K</kbd>
        </button>

        <!--
          Campana sin punto de aviso. El punto rojo afirmaba notificaciones sin
          leer que nadie ha contado: mientras no exista el módulo no hay nada
          que notificar, y un indicador falso en una cabecera institucional se
          lee como una alerta real.
        -->
        <button
          type="button"
          class="h-9 w-9 grid place-items-center rounded-lg hover:bg-slate-100 text-slate-600"
          aria-label="Notificaciones"
        >
          <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path
              d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM8 16a2 2 0 104 0H8z"
            />
          </svg>
        </button>

        <!--
          Menú de usuario. Muestra avatar con iniciales y un desplegable con
          opciones de perfil y cierre de sesión.
        -->
        <div v-if="sesion.iniciada" class="relative">
          <button
            type="button"
            class="flex items-center gap-2 pl-3 border-l border-slate-200 hover:bg-slate-50 rounded-lg py-1.5 px-1 transition-colors"
            aria-haspopup="true"
            :aria-expanded="menuUsuarioAbierto"
            @click="menuUsuarioAbierto = !menuUsuarioAbierto"
          >
            <div
              class="h-9 w-9 grid place-items-center rounded-full text-sm font-semibold bg-gov-blue text-white"
            >
              {{ iniciales }}
            </div>
            <div class="hidden sm:block min-w-0">
              <p class="text-sm font-semibold text-slate-900 truncate">
                {{ sesion.usuario?.nombre }}
              </p>
              <p class="text-[11px] text-slate-600 truncate">
                {{ sesion.usuario?.email }}
              </p>
            </div>
            <svg class="h-4 w-4 text-slate-400 transition-transform" :class="menuUsuarioAbierto ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
              <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 1111.06 1.06l-4.25 4.5a.75.75 0 01-1.06 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
          </button>

          <!-- Dropdown -->
          <div
            v-if="menuUsuarioAbierto"
            class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white py-1 shadow-lg ring-1 ring-slate-100 z-50"
            role="menu"
          >
            <div class="px-4 py-3 border-b border-slate-100">
              <p class="text-sm font-medium text-ink">{{ sesion.usuario?.nombre }}</p>
              <p class="text-xs text-ink-muted mt-0.5">{{ sesion.usuario?.email }}</p>
            </div>
            <RouterLink
              to="/perfil"
              class="flex items-center gap-2 px-4 py-2 text-sm text-ink hover:bg-slate-50 transition-colors"
              role="menuitem"
              @click="menuUsuarioAbierto = false"
            >
              <FaIcon icon="user" class="h-4 w-4 text-slate-400" aria-hidden="true" />
              Mi perfil
            </RouterLink>
            <button
              type="button"
              class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors"
              role="menuitem"
              @click="cerrarSesion"
            >
              <FaIcon icon='right-from-bracket' class="h-4 w-4" aria-hidden="true" />
              Cerrar sesión
            </button>
          </div>

          <!-- Click outside to close -->
          <div
            v-if="menuUsuarioAbierto"
            class="fixed inset-0 z-40"
            @click="menuUsuarioAbierto = false"
          />
        </div>
      </header>

      <main id="contenido-principal" tabindex="-1" class="flex-1 overflow-y-auto p-6 pr-14 focus:outline-none">
        <RouterView />
      </main>
    </div>

    <CommandPalette ref="paleta" :commands="comandos" />
    <AccessibilityBar :inert="menuMovilAbierto || undefined" />
  </div>
</template>
