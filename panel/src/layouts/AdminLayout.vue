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
import { permisoDeRuta } from '@/config/permisos'
import { useSesionStore } from '@/stores/sesion'

interface ItemNavegacion {
  label: string
  ruta: string
  icono: string
}

interface SubgrupoNavegacion {
  id: string
  label: string
  items: ItemNavegacion[]
  /** Sección de la matriz sin módulo de panel todavía. */
  pendiente?: boolean
}

interface GrupoNavegacion {
  id: string
  label: string
  subgrupos: SubgrupoNavegacion[]
}

const modulo = (label: string, ruta: string, icono: string): ItemNavegacion => ({ label, ruta, icono })

/**
 * Sidebar alineado con la matriz de trazabilidad (columnas B y C).
 *
 * B = sección; C = submenú; los módulos del panel son las hojas. Las secciones
 * de la matriz que aún no tienen módulo se muestran como «Pendiente» y no se
 * inventan pantallas. Todos los módulos que no aparecen en la matriz se
 * conservan en «Sistema y administración»: organizar no es borrar.
 */
const grupos: GrupoNavegacion[] = [
  {
    id: 'entidad',
    label: '1. Información de la entidad',
    subgrupos: [
      { id: 'entidad-institucional', label: '1.1-1.3 Información institucional', items: [
        modulo('Entidad', '/configuracion/entidad', 'building'),
        modulo('Entidades adscritas', '/configuracion/entidad/entes', 'building-columns'),
      ] },
      { id: 'entidad-directorio', label: '1.4 Directorio institucional', items: [
        modulo('Dependencias', '/configuracion/catalogos/dependencias', 'sitemap'),
        modulo('Contactos', '/configuracion/catalogos/contactos', 'address-book'),
        modulo('Sedes', '/configuracion/catalogos/sedes', 'location-dot'),
      ] },
      { id: 'entidad-servidores', label: '1.5 Directorio de servidores públicos', items: [
        modulo('Servidores públicos', '/configuracion/servidores', 'users'),
        modulo('Escalas salariales', '/configuracion/escalas', 'money-bill'),
        modulo('Hojas de vida', '/configuracion/hojas-vida', 'id-card-clip'),
      ] },
      { id: 'entidad-directorios-externos', label: '1.6-1.7 Directorios de entidades y agremiaciones', items: [], pendiente: true },
      { id: 'entidad-atencion', label: '1.8-1.11 Servicio al público y protocolos', items: [], pendiente: true },
      { id: 'entidad-entes-control', label: '1.12-1.13 Decisiones y entes de control', items: [], pendiente: true },
    ],
  },
  {
    id: 'normativa',
    label: '2. Normativa',
    subgrupos: [
      { id: 'normativa-entidad', label: '2.1 Normativa de la entidad', items: [modulo('Políticas del sitio', '/configuracion/politicas', 'file-contract')] },
      { id: 'normativa-busqueda', label: '2.2 Búsqueda de normas', items: [], pendiente: true },
      { id: 'normativa-proyectos', label: '2.3 Proyectos de normas', items: [], pendiente: true },
    ],
  },
  {
    id: 'contratacion',
    label: '3. Contratación',
    subgrupos: [
      { id: 'contratacion-plan', label: '3.1 Plan Anual de Adquisiciones', items: [], pendiente: true },
      { id: 'contratacion-publicacion', label: '3.2 Publicación contractual', items: [], pendiente: true },
      { id: 'contratacion-ejecucion', label: '3.3 Ejecución de contratos', items: [], pendiente: true },
      { id: 'contratacion-manual', label: '3.4 Manual de contratación', items: [], pendiente: true },
      { id: 'contratacion-formatos', label: '3.5 Formatos y pliegos tipo', items: [], pendiente: true },
    ],
  },
  {
    id: 'planeacion',
    label: '4. Planeación, presupuesto e informes',
    subgrupos: [
      { id: 'planeacion-presupuesto', label: '4.1-4.2 Presupuesto y ejecución', items: [], pendiente: true },
      { id: 'planeacion-accion', label: '4.3 Plan de Acción', items: [], pendiente: true },
      { id: 'planeacion-proyectos', label: '4.4 Proyectos de inversión', items: [], pendiente: true },
      { id: 'planeacion-informes', label: '4.5-4.10 Informes', items: [], pendiente: true },
    ],
  },
  {
    id: 'tramites',
    label: '5. Trámites',
    subgrupos: [
      { id: 'tramites-catalogo', label: '5.1 Trámites', items: [modulo('Trámites', '/tramites', 'file-lines')] },
    ],
  },
  {
    id: 'participa',
    label: '6. Participa',
    subgrupos: [
      { id: 'participa-general', label: '6.1 Descripción general', items: [], pendiente: true },
      { id: 'participa-estructura', label: '6.2 Estructura y secciones', items: [], pendiente: true },
    ],
  },
  {
    id: 'datos-abiertos',
    label: '7. Datos abiertos',
    subgrupos: [
      { id: 'datos-instrumentos', label: '7.1 Instrumentos de gestión', items: [], pendiente: true },
      { id: 'datos-seccion', label: '7.2 Sección de Datos Abiertos', items: [], pendiente: true },
    ],
  },
  {
    id: 'grupos-interes',
    label: '8. Grupos de interés',
    subgrupos: [
      { id: 'grupos-especificos', label: '8.1 Información para grupos específicos', items: [], pendiente: true },
    ],
  },
  {
    id: 'reporte-informacion',
    label: '9. Reporte de información',
    subgrupos: [
      { id: 'reporte-normatividad', label: '9.1 Normatividad especial', items: [], pendiente: true },
    ],
  },
  {
    id: 'tributaria',
    label: '10. Información tributaria',
    subgrupos: [
      { id: 'tributaria-recaudo', label: '10.1 Recaudo de rentas', items: [], pendiente: true },
      { id: 'tributaria-ica', label: '10.2 Tarifas ICA', items: [], pendiente: true },
    ],
  },
  {
    id: 'anexo-3',
    label: 'Anexo 3. Condiciones técnicas y de seguridad digital',
    subgrupos: [
      { id: 'anexo-3-condiciones', label: 'Condiciones de seguridad digital', items: [], pendiente: true },
    ],
  },
  {
    id: 'informes-solicitudes',
    label: 'Informes de solicitudes de acceso a información',
    subgrupos: [
      { id: 'informes-solicitudes-acceso', label: 'Informes de solicitudes de acceso', items: [], pendiente: true },
    ],
  },
  {
    id: 'atencion-servicios',
    label: 'Atención y Servicios a la Ciudadanía',
    subgrupos: [
      { id: 'atencion-tramites', label: 'Trámites y consultas', items: [], pendiente: true },
      { id: 'atencion-canales', label: 'Canales de atención', items: [
        modulo('Citas y turnos', '/citas', 'calendar-check'),
        modulo('Notificaciones', '/notificaciones', 'bell'),
      ] },
      { id: 'atencion-pqrsd', label: 'PQRSD', items: [modulo('PQRSD', '/pqrsd', 'inbox')] },
    ],
  },
  {
    id: 'noticias',
    label: 'Noticias',
    subgrupos: [
      { id: 'noticias-seccion', label: 'Sección de Noticias', items: [modulo('Noticias', '/contenidos/noticias', 'newspaper')] },
    ],
  },
  {
    id: 'sistema',
    label: 'Sistema y administración',
    subgrupos: [
      { id: 'sistema-panel', label: 'Panel', items: [modulo('Dashboard', '/', 'gauge-high')] },
      { id: 'sistema-seguridad', label: 'Seguridad y control', items: [
        modulo('Usuarios', '/usuarios', 'users'),
        modulo('Roles y permisos', '/usuarios/roles', 'shield-halved'),
        modulo('Auditoría', '/auditoria', 'magnifying-glass'),
      ] },
      { id: 'sistema-contenidos', label: 'Contenidos', items: [
        modulo('CMS', '/cms', 'pen-to-square'),
        modulo('Menús', '/contenido/menus', 'bars-staggered'),
        modulo('Carrusel de la portada', '/contenidos/carrusel', 'image'),
        modulo('Portal Ciudadano', '/portal', 'display'),
        modulo('Transparencia', '/transparencia', 'landmark'),
      ] },
      { id: 'sistema-operacion', label: 'Operación', items: [
        modulo('Reportes', '/reportes', 'chart-line'),
        modulo('Motor de asignación', '/asignacion', 'sliders'),
        modulo('Configuración', '/configuracion', 'gear'),
      ] },
      { id: 'sistema-ciudadano', label: 'Servicios al ciudadano', items: [
        modulo('Sede Electrónica', '/sede', 'globe'),
        modulo('Carpeta Ciudadana', '/carpeta', 'briefcase'),
        modulo('Autenticación Digital', '/autenticacion', 'key'),
      ] },
      { id: 'sistema-documental', label: 'Gestión documental', items: [modulo('Gestión Documental', '/gestion-documental', 'folder-open')] },
      { id: 'sistema-integraciones', label: 'Integraciones', items: [
        modulo('Interoperabilidad SIGMI', '/sigmi', 'link'),
        modulo('Conectores externos', '/integraciones', 'plug'),
      ] },
    ],
  },
]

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
  return !grupos.some((g) => g.subgrupos.some((sg) => sg.items.some((i) => i.ruta.length > destino.length && coincide(i.ruta))))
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
      subgrupos: grupo.subgrupos
        .map((subgrupo) => ({
          ...subgrupo,
          items: subgrupo.items.filter((item) => sesion.tienePermiso(permisoDeRuta(item.ruta))),
        }))
        .filter((subgrupo) => subgrupo.items.length > 0 || subgrupo.pendiente === true),
    }))
    .filter((grupo) => grupo.subgrupos.length > 0),
)

const comandos = computed(() =>
  gruposVisibles.value.flatMap((grupo) =>
    grupo.subgrupos.flatMap((subgrupo) =>
      subgrupo.items.map((item) => ({
        id: item.ruta,
        label: item.label,
        group: `${grupo.label} · ${subgrupo.label}`,
        route: item.ruta,
        icon: item.icono,
      })),
    ),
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
const migas = computed(() =>
  construirMigas(ruta.path, ruta.meta.titulo, (destino) => {
    const resuelta = enrutador.resolve(destino)
    // La ruta comodín (`no-encontrado`) responde a cualquier dirección: no cuenta.
    return resuelta.name !== undefined && resuelta.name !== 'no-encontrado'
  }),
)
</script>

<template>
  <div class="min-h-screen flex bg-slate-50 text-slate-900">
    <!--
      Primer elemento enfocable de la página. Sin él, quien navega con teclado
      tiene que tabular por todo el menú —hasta sesenta enlaces— antes de llegar
      al contenido. Se oculta con recorte y no con `display:none`, porque un
      elemento que no se pinta tampoco recibe el foco.
    -->
    <a class="salto-contenido" href="#contenido-principal">Saltar al contenido principal</a>

    <!-- Fondo del menú móvil: se pulsa para cerrarlo, como cualquier cajón. -->
    <div
      v-if="menuMovilAbierto"
      class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
      aria-hidden="true"
      @click="menuMovilAbierto = false"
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
    >
      <div class="h-16 px-4 flex items-center gap-3 border-b border-slate-200">
        <AppLogo variant="dark" :size="38" :show-text="menuExpandido" />
      </div>

      <div class="relative min-h-0 flex-1">
      <nav ref="navegacion" class="panel-scroll min-h-0 h-full overflow-y-auto overscroll-contain py-3 pr-3 pb-8" @scroll.passive="actualizarBarra">
        <!--
          Sin nada que mostrar se dice POR QUÉ, que no es lo mismo en los dos
          casos: no haber entrado y haber entrado sin permiso para ningún
          módulo. Un mensaje único mentiría en uno de los dos.
        -->
        <p v-if="gruposVisibles.length === 0 && !sesion.iniciada" class="px-4 py-6 text-xs text-slate-500">
          No hay módulos disponibles: no hay una sesión iniciada. El menú se mostrará cuando el
          módulo de identidad esté conectado.
        </p>
        <p v-else-if="gruposVisibles.length === 0" class="px-4 py-6 text-xs text-slate-500">
          Su cuenta no tiene permiso para ningún módulo del panel. Si cree que es un error,
          contacte con la entidad.
        </p>

        <div v-for="grupo in gruposVisibles" :key="grupo.id" class="px-2 mb-2">
          <button
            v-if="menuExpandido"
            type="button"
            class="w-full flex items-center justify-between px-2 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 hover:text-slate-700"
            :aria-expanded="grupoAbierto(grupo.id)"
            @click="alternarGrupo(grupo.id)"
          >
            {{ grupo.label }}
            <svg :class="['h-3 w-3 transition-transform', grupoAbierto(grupo.id) ? 'rotate-90' : '']" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
              <path d="M7 5l6 5-6 5V5z" />
            </svg>
          </button>
          <ul v-show="!menuExpandido || grupoAbierto(grupo.id)" class="space-y-1 mt-1">
            <li v-for="subgrupo in grupo.subgrupos" :key="subgrupo.id">
              <button
                type="button"
                class="w-full flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-left text-xs font-medium text-slate-600 hover:bg-slate-100"
                :aria-expanded="!subgrupo.pendiente && grupoAbierto(subgrupo.id)"
                :aria-disabled="subgrupo.pendiente ? 'true' : undefined"
                :disabled="subgrupo.pendiente"
                @click="!subgrupo.pendiente && alternarGrupo(subgrupo.id)"
              >
                <span class="truncate">{{ subgrupo.label }}</span>
                <span v-if="subgrupo.pendiente" class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-normal text-slate-500">Pendiente</span>
                <svg v-else :class="['h-3 w-3 shrink-0 transition-transform', grupoAbierto(subgrupo.id) ? 'rotate-90' : '']" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path d="M7 5l6 5-6 5V5z" />
                </svg>
              </button>
              <ul v-if="!subgrupo.pendiente && subgrupo.items.length > 0" v-show="!menuExpandido || grupoAbierto(subgrupo.id)" class="mt-1 space-y-0.5 pl-3">
                <li v-for="item in subgrupo.items" :key="item.ruta">
                  <RouterLink
                    :to="item.ruta"
                    :title="menuExpandido ? undefined : item.label"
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
                    <span v-if="menuExpandido" class="truncate">{{ item.label }}</span>
                  </RouterLink>
                </li>
              </ul>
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
        class="hidden lg:flex h-10 border-t border-slate-200 text-xs text-slate-500 hover:bg-slate-50 items-center justify-center gap-2"
        :aria-expanded="!interfaz.plegado"
        aria-label="Plegar o desplegar el menú"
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
    <div class="flex-1 flex flex-col min-w-0">
      <header class="h-16 px-6 flex items-center gap-4 bg-white border-b border-slate-200">
        <!--
          Abre el menú lateral por debajo de `lg`. Declara qué controla y si
          está abierto, que es lo que necesita un lector de pantalla para no
          perderse: el destino real de un botón de menú no se adivina.
        -->
        <button
          type="button"
          class="lg:hidden h-9 w-9 grid place-items-center rounded-lg text-slate-600 hover:bg-slate-100"
          :aria-expanded="menuMovilAbierto"
          aria-controls="navegacion-principal"
          :aria-label="menuMovilAbierto ? 'Cerrar el menú de navegación' : 'Abrir el menú de navegación'"
          @click="menuMovilAbierto = !menuMovilAbierto"
        >
          <FaIcon :icon="menuMovilAbierto ? 'xmark' : 'bars'" class="h-5 w-5" aria-hidden="true" />
        </button>

        <nav class="hidden sm:flex items-center gap-1 text-sm text-slate-500 min-w-0" aria-label="Migas de pan">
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
          class="hidden md:flex items-center gap-2 px-3 h-9 rounded-lg ring-1 ring-slate-200 text-sm text-slate-500 hover:bg-slate-50"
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
          <kbd class="ml-2 text-[10px] font-mono px-1.5 py-0.5 bg-slate-100 rounded text-slate-600">⌘K</kbd>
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
              <p class="text-[11px] text-slate-500 truncate">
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
    <AccessibilityBar />
  </div>
</template>
