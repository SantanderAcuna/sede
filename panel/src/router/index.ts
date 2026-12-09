/**
 * Rutas del panel.
 *
 * Reglas que fija el plan y que estas rutas aplican:
 *
 *  - Quien no ha entrado va a la entrada DEL PANEL, no al sitio público.
 *  - Quien ya entró y visita la entrada va a su panel.
 *  - Quien no tiene el permiso de una ruta ve una pantalla que lo explica, no
 *    un error en crudo.
 *
 * El permiso se declara en la ruta, pero **el backend vuelve a comprobarlo**:
 * la interfaz no es un control de seguridad.
 *
 * Las tres reglas de arriba se aplican de verdad en `beforeEach`, contra el
 * almacén de sesión (`src/stores/sesion.ts`). Ese almacén hoy siempre está
 * vacío —el módulo de identidad no existe—, así que la consecuencia real y
 * buscada es que **sin sesión no se entra al panel** y la entrada explica que
 * la autenticación todavía no está implementada. Se prefiere una guardia que
 * bloquea a una guardia decorativa: dejar pasar «para la demo» convertiría el
 * panel en una superficie abierta que finge estar protegida.
 *
 * Los módulos del diseño que aún no tienen implementación comparten una única
 * vista de marcador y se declaran aquí con su título. Así el menú está completo
 * y ningún enlace queda muerto, sin dieciocho archivos casi idénticos.
 */
import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'

import { MODULOS_EN_CONSTRUCCION, PREFIJO_EN_CONSTRUCCION } from '@/config/navegacion'
import { PERMISO_POR_RUTA, permisoDe, permisoDeRuta } from '@/config/permisos'
import { redireccionesDeRutas } from '@/config/rutas-panel'
import { useSesionStore } from '@/stores/sesion'

declare module 'vue-router' {
  interface RouteMeta {
    /** Disposición que aplica `App.vue`. Sin valor, la ruta se pinta sola. */
    layout?: 'auth' | 'blank'
    /** Título del módulo, usado por la miga de pan y el título del documento. */
    titulo?: string
    /** Nombre corto para la miga de pan cuando el título repite lo que ya dice el nivel anterior («Imágenes» y no «Mediateca: Imágenes»). */
    miga?: string
    /** Aclaración del módulo, mostrada por el marcador de vista pendiente. */
    subtitulo?: string
    requiereSesion?: boolean
    permiso?: string
    soloInvitados?: boolean
  }
}

// Un solo nombre de producto en el panel (D-47): el mismo que publica
// `index.html` y el mismo que dibuja `AppLogo`. La pestaña no cambia de nombre
// al navegar, sólo le antepone el título del módulo.
const TITULO_BASE = 'SGDI · Alcaldía Distrital de Santa Marta'

/** Módulos del panel. Comparten marcador hasta que cada uno se implemente. */
const MODULOS: Array<{ ruta: string; nombre: string; titulo: string; subtitulo: string }> = [
  { ruta: 'servicios/pqrsd', nombre: 'pqrsd', titulo: 'PQRSD', subtitulo: 'Peticiones, quejas, reclamos, sugerencias y denuncias' },
  { ruta: 'servicios/citas', nombre: 'citas', titulo: 'Citas y turnos', subtitulo: 'Agenda de atención presencial' },
  { ruta: 'servicios/notificaciones', nombre: 'notificaciones', titulo: 'Notificaciones electrónicas', subtitulo: 'Envío y constancia de notificaciones' },
  { ruta: 'carpeta', nombre: 'carpeta', titulo: 'Carpeta Ciudadana', subtitulo: 'Expediente del ciudadano' },
  { ruta: 'autenticacion', nombre: 'autenticacion', titulo: 'Autenticación Digital', subtitulo: 'Mecanismos de identidad electrónica' },
  { ruta: 'transparencia', nombre: 'transparencia', titulo: 'Transparencia / ITA', subtitulo: 'Índice de transparencia y acceso a la información' },
  { ruta: 'gestion-documental', nombre: 'gestion-documental', titulo: 'Gestión Documental', subtitulo: 'Ciclo de vida del documento electrónico' },
  { ruta: 'sigmi', nombre: 'sigmi', titulo: 'Interoperabilidad SIGMI', subtitulo: 'Intercambio con el sistema distrital' },
  { ruta: 'integraciones', nombre: 'integraciones', titulo: 'Conectores externos', subtitulo: 'Servicios de terceros y pasarelas' },
  { ruta: 'auditoria', nombre: 'auditoria', titulo: 'Auditoría', subtitulo: 'Trazabilidad de la operación' },
  { ruta: 'reportes', nombre: 'reportes', titulo: 'Reportes', subtitulo: 'Informes y exportaciones' },
  { ruta: 'asignacion', nombre: 'asignacion', titulo: 'Motor de asignación', subtitulo: 'Reparto automático de casos' },
  { ruta: 'configuracion', nombre: 'configuracion', titulo: 'Configuración', subtitulo: 'Parámetros de la sede' },
]

/** Vistas de subida de la Mediateca: la misma pantalla de subida múltiple, con el tipo de archivo que acepta cada una. */
const VISTAS_DE_SUBIDA: Array<{ ruta: string; nombre: string; titulo: string; tipo: 'imagen' | 'documento' }> = [
  { ruta: '/contenido/medios/imagenes', nombre: 'panel.medios.imagenes', titulo: 'Imágenes', tipo: 'imagen' },
  { ruta: '/contenido/medios/documentos', nombre: 'panel.medios.documentos', titulo: 'Documentos', tipo: 'documento' },
]

const rutas: RouteRecordRaw[] = [
  {
    path: '/',
    component: () => import('@/layouts/AdminLayout.vue'),
    children: [
      {
        path: '',
        name: 'panel.inicio',
        component: () => import('@/views/admin/InicioView.vue'),
        // El permiso sale del mapa compartido y no de una cadena suelta: la
        // misma entrada alimenta el menú lateral, así que no pueden divergir.
        meta: { requiereSesion: true, permiso: PERMISO_POR_RUTA['/'], titulo: 'Dashboard' },
      },
      {
        path: 'perfil',
        name: 'panel.perfil',
        component: () => import('@/views/admin/PerfilView.vue'),
        meta: { requiereSesion: true, titulo: 'Mi perfil', permiso: PERMISO_POR_RUTA['/perfil'] },
      },
      // Ruta para el CMS de Entidad (datos institucionales)
      {
        path: 'entidad/datos',
        name: 'panel.entidad',
        component: () => import('@/views/admin/EntidadView.vue'),
        meta: { requiereSesion: true, titulo: 'Entidad', permiso: PERMISO_POR_RUTA['/entidad/datos'] },
      },
      {
        path: 'entidad/entes',
        name: 'panel.entidades',
        component: () => import('@/views/admin/EntidadesListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Entidades', permiso: PERMISO_POR_RUTA['/entidad/entes'] },
      },
      {
        path: 'entidad/entes/nueva',
        name: 'panel.entidades.nueva',
        component: () => import('@/views/admin/EntidadFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nuevo ente adscrito', permiso: permisoDe('entidad', 'crear') },
      },
      {
        path: 'entidad/entes/:id(\\d+)/editar',
        name: 'panel.entidades.editar',
        component: () => import('@/views/admin/EntidadFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar entidad', permiso: permisoDe('entidad', 'editar') },
      },
      // Catálogos de la Fase 1: dependencias, contactos y sedes (T11). La lista y el
      // formulario son vistas propias, como en trámites y noticias.
      {
        path: 'entidad/organigrama',
        name: 'panel.organigrama',
        component: () => import('@/views/admin/OrganigramaView.vue'),
        meta: { requiereSesion: true, titulo: 'Estructura orgánica - organigrama', permiso: PERMISO_POR_RUTA['/entidad/organigrama'] },
      },
      {
        path: 'entidad/dependencias',
        name: 'panel.catalogos.dependencias',
        component: () => import('@/views/admin/catalogos/CatalogosListaView.vue'),
        props: { recurso: 'dependencias' },
        meta: { requiereSesion: true, titulo: 'Dependencias', permiso: PERMISO_POR_RUTA['/entidad/dependencias'] },
      },
      {
        path: 'entidad/dependencias/nueva',
        name: 'panel.catalogos.dependencias.nueva',
        component: () => import('@/views/admin/catalogos/CatalogoFormularioView.vue'),
        props: { recurso: 'dependencias' },
        meta: { requiereSesion: true, titulo: 'Nueva dependencia', permiso: permisoDe('dependencias', 'crear') },
      },
      {
        path: 'entidad/dependencias/:id(\\d+)/editar',
        name: 'panel.catalogos.dependencias.editar',
        component: () => import('@/views/admin/catalogos/CatalogoFormularioView.vue'),
        props: { recurso: 'dependencias' },
        meta: { requiereSesion: true, titulo: 'Editar dependencia', permiso: permisoDe('dependencias', 'editar') },
      },
      {
        path: 'entidad/contactos',
        name: 'panel.catalogos.contactos',
        component: () => import('@/views/admin/catalogos/CatalogosListaView.vue'),
        props: { recurso: 'contactos' },
        meta: { requiereSesion: true, titulo: 'Contactos', permiso: PERMISO_POR_RUTA['/entidad/contactos'] },
      },
      {
        path: 'entidad/contactos/nuevo',
        name: 'panel.catalogos.contactos.nuevo',
        component: () => import('@/views/admin/catalogos/CatalogoFormularioView.vue'),
        props: { recurso: 'contactos' },
        meta: { requiereSesion: true, titulo: 'Nuevo contacto', permiso: permisoDe('contactos', 'crear') },
      },
      {
        path: 'entidad/contactos/:id(\\d+)/editar',
        name: 'panel.catalogos.contactos.editar',
        component: () => import('@/views/admin/catalogos/CatalogoFormularioView.vue'),
        props: { recurso: 'contactos' },
        meta: { requiereSesion: true, titulo: 'Editar contacto', permiso: permisoDe('contactos', 'editar') },
      },
      {
        path: 'entidad/sedes',
        name: 'panel.catalogos.sedes',
        component: () => import('@/views/admin/catalogos/CatalogosListaView.vue'),
        props: { recurso: 'sedes' },
        meta: { requiereSesion: true, titulo: 'Sedes', permiso: PERMISO_POR_RUTA['/entidad/sedes'] },
      },
      {
        path: 'entidad/sedes/nueva',
        name: 'panel.catalogos.sedes.nueva',
        component: () => import('@/views/admin/catalogos/CatalogoFormularioView.vue'),
        props: { recurso: 'sedes' },
        meta: { requiereSesion: true, titulo: 'Nueva sede', permiso: permisoDe('sedes', 'crear') },
      },
      {
        path: 'entidad/sedes/:id(\\d+)/editar',
        name: 'panel.catalogos.sedes.editar',
        component: () => import('@/views/admin/catalogos/CatalogoFormularioView.vue'),
        props: { recurso: 'sedes' },
        meta: { requiereSesion: true, titulo: 'Editar sede', permiso: permisoDe('sedes', 'editar') },
      },
      // Menú del sitio (Fase 2): lista y formulario propios.
      {
        path: 'contenido/paginas',
        name: 'panel.paginas',
        component: () => import('@/views/admin/contenido/PaginasListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Páginas', permiso: PERMISO_POR_RUTA['/contenido/paginas'] },
      },
      {
        path: 'contenido/paginas/:uuid([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})',
        name: 'panel.paginas.editar',
        component: () => import('@/views/admin/contenido/PaginaEditorView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar página', permiso: PERMISO_POR_RUTA['/contenido/paginas'] },
      },
      {
        // Sin entrada en el menú lateral hasta que la lectura del sitio pase al CMS (F7.7): lo que se edite aquí aún no se ve en el sitio.
        path: 'contenido/menus/sitio',
        name: 'panel.menus-sitio',
        component: () => import('@/views/admin/contenido/MenusSitioView.vue'),
        meta: { requiereSesion: true, titulo: 'Menús del sitio', permiso: PERMISO_POR_RUTA['/contenido/menus/sitio'] },
      },
      {
        path: 'accesibilidad',
        name: 'panel.accesibilidad',
        component: () => import('@/views/admin/accesibilidad/AccesibilidadView.vue'),
        meta: { requiereSesion: true, titulo: 'Evaluación de accesibilidad', permiso: PERMISO_POR_RUTA['/accesibilidad'] },
      },
      {
        path: 'contenido/avisos',
        name: 'panel.avisos',
        component: () => import('@/views/admin/contenido/AvisosListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Avisos del sitio', permiso: PERMISO_POR_RUTA['/contenido/avisos'] },
      },
      {
        path: 'contenido/formularios',
        name: 'panel.formularios',
        component: () => import('@/views/admin/contenido/FormulariosListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Formularios del sitio', permiso: PERMISO_POR_RUTA['/contenido/formularios'] },
      },
      {
        path: 'contenido/formularios/:uuid([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})',
        name: 'panel.formularios.editar',
        component: () => import('@/views/admin/contenido/FormularioEditorView.vue'),
        meta: { requiereSesion: true, titulo: 'Campos del formulario', permiso: PERMISO_POR_RUTA['/contenido/formularios'] },
      },
      {
        path: 'contenido/redirecciones',
        name: 'panel.redirecciones',
        component: () => import('@/views/admin/contenido/RedireccionesListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Redirecciones del sitio', permiso: PERMISO_POR_RUTA['/contenido/redirecciones'] },
      },
      {
        path: 'contenido/medios',
        name: 'panel.medios',
        component: () => import('@/views/admin/contenido/MediosListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Mediateca', permiso: PERMISO_POR_RUTA['/contenido/medios'] },
      },
      ...VISTAS_DE_SUBIDA.map(({ ruta, nombre, titulo, tipo }) => ({
        path: ruta.slice(1),
        name: nombre,
        component: () => import('@/views/admin/contenido/MediosSubidaView.vue'),
        props: { tipo, titulo },
        meta: { requiereSesion: true, titulo: `Mediateca: ${titulo}`, miga: titulo, permiso: PERMISO_POR_RUTA[ruta] },
      })),
      {
        path: 'contenido/menus',
        name: 'panel.menus',
        component: () => import('@/views/admin/contenido/MenusListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Menús', permiso: PERMISO_POR_RUTA['/contenido/menus'] },
      },
      {
        path: 'contenido/menus/nuevo',
        name: 'panel.menus.nuevo',
        component: () => import('@/views/admin/contenido/MenuFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nueva entrada del menú', permiso: permisoDe('menus', 'crear') },
      },
      {
        path: 'contenido/menus/:id(\\d+)/editar',
        name: 'panel.menus.editar',
        component: () => import('@/views/admin/contenido/MenuFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar menú', permiso: permisoDe('menus', 'editar') },
      },
      // Servidores públicos y escalas salariales (F3).
      {
        path: 'entidad/servidores',
        name: 'panel.servidores',
        component: () => import('@/views/admin/servidores/ServidoresListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Servidores públicos', permiso: PERMISO_POR_RUTA['/entidad/servidores'] },
      },
      {
        path: 'entidad/servidores/alcaldes',
        name: 'panel.servidores.alcaldes',
        component: () => import('@/views/admin/servidores/ServidoresListaView.vue'),
        props: { perfil: 'alcalde' },
        meta: { requiereSesion: true, titulo: 'Alcaldes', permiso: PERMISO_POR_RUTA['/entidad/servidores/alcaldes'] },
      },
      {
        path: 'entidad/servidores/secretarios',
        name: 'panel.servidores.secretarios',
        component: () => import('@/views/admin/servidores/ServidoresListaView.vue'),
        props: { perfil: 'secretario' },
        meta: { requiereSesion: true, titulo: 'Secretarios', permiso: PERMISO_POR_RUTA['/entidad/servidores/secretarios'] },
      },
      {
        path: 'entidad/servidores/directivos',
        name: 'panel.servidores.directivos',
        component: () => import('@/views/admin/servidores/ServidoresListaView.vue'),
        props: { perfil: 'directivo' },
        meta: { requiereSesion: true, titulo: 'Directivos', permiso: PERMISO_POR_RUTA['/entidad/servidores/directivos'] },
      },
      {
        path: 'entidad/servidores/funcionarios',
        name: 'panel.servidores.funcionarios',
        component: () => import('@/views/admin/servidores/ServidoresListaView.vue'),
        props: { perfil: 'funcionario' },
        meta: { requiereSesion: true, titulo: 'Funcionarios', permiso: PERMISO_POR_RUTA['/entidad/servidores/funcionarios'] },
      },
      {
        path: 'entidad/servidores/nuevo',
        name: 'panel.servidores.nuevo',
        component: () => import('@/views/admin/servidores/ServidorFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nuevo servidor público', permiso: permisoDe('servidores', 'crear') },
      },
      {
        path: 'entidad/servidores/:uuid([0-9a-fA-F-]{36})/editar',
        name: 'panel.servidores.editar',
        component: () => import('@/views/admin/servidores/ServidorFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar servidor público', permiso: permisoDe('servidores', 'editar') },
      },
      {
        path: 'entidad/escalas',
        name: 'panel.escalas',
        component: () => import('@/views/admin/escalas/EscalasListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Escalas salariales', permiso: PERMISO_POR_RUTA['/entidad/escalas'] },
      },
      {
        path: 'entidad/escalas/nuevo',
        name: 'panel.escalas.nuevo',
        component: () => import('@/views/admin/escalas/EscalaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nueva escala salarial', permiso: permisoDe('escalas', 'crear') },
      },
      {
        path: 'entidad/escalas/:id(\\d+)/editar',
        name: 'panel.escalas.editar',
        component: () => import('@/views/admin/escalas/EscalaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar escala salarial', permiso: permisoDe('escalas', 'editar') },
      },
      // Hojas de vida de aspirantes (1.14).
      {
        path: 'entidad/hojas-vida',
        name: 'panel.hojas-vida',
        component: () => import('@/views/admin/hojas-vida/HojasVidaListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Hojas de vida', permiso: PERMISO_POR_RUTA['/entidad/hojas-vida'] },
      },
      {
        path: 'entidad/hojas-vida/nueva',
        name: 'panel.hojas-vida.nueva',
        component: () => import('@/views/admin/hojas-vida/HojaVidaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nueva hoja de vida', permiso: permisoDe('hojasvida', 'crear') },
      },
      {
        path: 'entidad/hojas-vida/:uuid([0-9a-fA-F-]{36})/editar',
        name: 'panel.hojas-vida.editar',
        component: () => import('@/views/admin/hojas-vida/HojaVidaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar hoja de vida', permiso: permisoDe('hojasvida', 'editar') },
      },
      // Documentos de transparencia (Ley 1712): los que el sitio publica en las diez subsecciones.
      {
        path: 'transparencia/documentos',
        name: 'panel.documentos',
        component: () => import('@/views/admin/documentos/DocumentosListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Documentos de transparencia', permiso: PERMISO_POR_RUTA['/transparencia/documentos'] },
      },
      {
        path: 'transparencia/documentos/nuevo',
        name: 'panel.documentos.nuevo',
        component: () => import('@/views/admin/documentos/DocumentoFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nuevo documento', permiso: permisoDe('documentos', 'crear') },
      },
      {
        path: 'transparencia/documentos/:uuid([0-9a-fA-F-]{36})/editar',
        name: 'panel.documentos.editar',
        component: () => import('@/views/admin/documentos/DocumentoFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar documento', permiso: permisoDe('documentos', 'editar') },
      },
      // Las cinco políticas del sitio: texto, versión, vigencia, acto y documento oficial (T-20)
      {
        path: 'contenido/politicas',
        name: 'panel.politicas',
        component: () => import('@/views/admin/PoliticasListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Políticas del sitio', permiso: PERMISO_POR_RUTA['/contenido/politicas'] },
      },
      // «nueva» va antes que «:slug»; el servidor no entrega ese slug a ninguna política (ver `slugDisponible`).
      {
        path: 'contenido/politicas/nueva',
        name: 'panel.politicas.nueva',
        component: () => import('@/views/admin/PoliticaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nueva política', permiso: permisoDe('politicas', 'crear') },
      },
      {
        path: 'contenido/politicas/:slug([a-z0-9-]+)',
        name: 'panel.politicas.editar',
        component: () => import('@/views/admin/PoliticaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar política', permiso: PERMISO_POR_RUTA['/contenido/politicas'] },
      },
      // Noticias del sitio (M01-6, RF-01-013): la lista es una tabla y crear/editar son
      // vistas propias. «nueva» va antes que «:uuid» y el uuid se restringe a su forma,
      // para que ninguna palabra suelta se tome por un identificador.
      {
        path: 'contenido/noticias',
        name: 'panel.noticias',
        component: () => import('@/views/admin/NoticiasListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Noticias', permiso: PERMISO_POR_RUTA['/contenido/noticias'] },
      },
      {
        path: 'contenido/noticias/nueva',
        name: 'panel.noticias.nueva',
        component: () => import('@/views/admin/NoticiaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nueva noticia', permiso: permisoDe('noticias', 'crear') },
      },
      {
        path: 'contenido/noticias/:uuid([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})',
        name: 'panel.noticias.editar',
        component: () => import('@/views/admin/NoticiaFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar noticia', permiso: PERMISO_POR_RUTA['/contenido/noticias'] },
      },
      // Carrusel de la portada (Fase 6): lista ordenable y vistas propias para crear y editar.
      {
        path: 'contenido/carrusel',
        name: 'panel.banners',
        component: () => import('@/views/admin/BannersListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Carrusel de la portada', permiso: PERMISO_POR_RUTA['/contenido/carrusel'] },
      },
      {
        path: 'contenido/carrusel/nueva',
        name: 'panel.banners.nuevo',
        component: () => import('@/views/admin/BannerFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nueva diapositiva', permiso: permisoDe('banners', 'crear') },
      },
      {
        path: 'contenido/carrusel/:uuid([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})',
        name: 'panel.banners.editar',
        component: () => import('@/views/admin/BannerFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar diapositiva', permiso: PERMISO_POR_RUTA['/contenido/carrusel'] },
      },
      // Trámites y servicios: lista en tabla; crear y editar son vistas propias (mismo patrón que noticias).
      {
        path: 'servicios/tramites',
        name: 'tramites',
        component: () => import('@/views/admin/TramitesListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Trámites', permiso: PERMISO_POR_RUTA['/servicios/tramites'] },
      },
      {
        path: 'servicios/tramites/nuevo',
        name: 'panel.tramites.nuevo',
        component: () => import('@/views/admin/TramiteFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nuevo trámite', permiso: permisoDe('tramites', 'crear') },
      },
      {
        path: 'servicios/tramites/:uuid([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})',
        name: 'panel.tramites.editar',
        component: () => import('@/views/admin/TramiteFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar trámite', permiso: PERMISO_POR_RUTA['/servicios/tramites'] },
      },
      // Usuarios y roles: dos listas en tabla (pestañas) y vistas propias para crear y editar.
      {
        path: 'administracion/usuarios',
        name: 'usuarios',
        component: () => import('@/views/admin/UsuariosListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Usuarios y roles', permiso: PERMISO_POR_RUTA['/administracion/usuarios'] },
      },
      {
        path: 'administracion/usuarios/nuevo',
        name: 'panel.usuarios.nuevo',
        component: () => import('@/views/admin/UsuarioFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nuevo usuario', permiso: permisoDe('usuarios', 'crear') },
      },
      {
        path: 'administracion/usuarios/:uuid([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})',
        name: 'panel.usuarios.editar',
        component: () => import('@/views/admin/UsuarioFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar usuario', permiso: PERMISO_POR_RUTA['/administracion/usuarios'] },
      },
      {
        path: 'administracion/roles',
        name: 'panel.roles',
        component: () => import('@/views/admin/RolesListaView.vue'),
        meta: { requiereSesion: true, titulo: 'Roles y permisos', permiso: PERMISO_POR_RUTA['/administracion/roles'] },
      },
      {
        path: 'administracion/roles/nuevo',
        name: 'panel.roles.nuevo',
        component: () => import('@/views/admin/RolFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Nuevo rol', permiso: permisoDe('roles', 'crear') },
      },
      {
        path: 'administracion/roles/:id(\\d+)',
        name: 'panel.roles.editar',
        component: () => import('@/views/admin/RolFormularioView.vue'),
        meta: { requiereSesion: true, titulo: 'Editar rol', permiso: PERMISO_POR_RUTA['/administracion/roles'] },
      },
      // Auditoría: lectura de la bitácora (el módulo ya no está «En construcción»).
      {
        path: 'administracion/auditoria',
        name: 'auditoria',
        component: () => import('@/views/admin/AuditoriaView.vue'),
        meta: { requiereSesion: true, titulo: 'Auditoría', permiso: PERMISO_POR_RUTA['/administracion/auditoria'] },
      },
      // Subsecciones de la matriz sin módulo todavía: cada una con su ruta y su pantalla «En construcción».
      ...MODULOS_EN_CONSTRUCCION.map(
        (modulo): RouteRecordRaw => ({
          path: modulo.ruta.slice(1),
          name: `matriz.${modulo.ruta.slice(PREFIJO_EN_CONSTRUCCION.length)}`,
          component: () => import('@/views/admin/EnConstruccionView.vue'),
          meta: {
            requiereSesion: true,
            permiso: permisoDeRuta(modulo.ruta),
            titulo: modulo.titulo,
            subtitulo: modulo.seccion,
          },
        }),
      ),
      ...MODULOS.filter((modulo) => modulo.nombre !== 'auditoria').map(
        (modulo): RouteRecordRaw => ({
          path: modulo.ruta,
          name: modulo.nombre,
          component: () => import('@/views/admin/EnConstruccionView.vue'),
          meta: {
            requiereSesion: true,
            permiso: PERMISO_POR_RUTA[`/${modulo.ruta}`],
            titulo: modulo.titulo,
            subtitulo: modulo.subtitulo,
          },
        }),
      ),
    ],
  },
  // Rutas anteriores del panel: redirigen a su dominio nuevo (D-27).
  ...redireccionesDeRutas(),
  {
    path: '/acceso',
    name: 'acceso.entrar',
    component: () => import('@/views/acceso/EntrarView.vue'),
    meta: { soloInvitados: true, layout: 'auth', titulo: 'Iniciar sesión' },
  },
  {
    path: '/acceso/mfa',
    name: 'acceso.mfa',
    component: () => import('@/views/acceso/MfaView.vue'),
    meta: { soloInvitados: true, layout: 'auth', titulo: 'Verificación en dos pasos' },
  },
  {
    path: '/recuperar',
    name: 'acceso.recuperar',
    component: () => import('@/views/acceso/RecuperarView.vue'),
    meta: { soloInvitados: true, layout: 'auth', titulo: 'Recuperar contraseña' },
  },
  {
    path: '/sin-permiso',
    name: 'sin-permiso',
    component: () => import('@/views/acceso/SinPermisoView.vue'),
    // Pide sesión: decirle «no tiene permiso» a quien ni siquiera ha entrado
    // confunde más que ayudar. Sin sesión se va a la entrada, como en el resto
    // del panel; con sesión pero sin el permiso del módulo, sí se explica aquí.
    meta: { requiereSesion: true, layout: 'blank', titulo: 'Sin permiso' },
  },
  {
    path: '/:ruta(.*)*',
    name: 'no-encontrado',
    component: () => import('@/views/acceso/NoEncontradoView.vue'),
    meta: { layout: 'blank', titulo: 'Página no encontrada' },
  },
]

const enrutador = createRouter({
  // Historial del navegador, no almohadilla: las direcciones del panel tienen
  // que poder pegarse y compartirse.
  history: createWebHistory('/admin'),
  routes: rutas,
  scrollBehavior: () => ({ top: 0 }),
})

/**
 * Guardias de navegación.
 *
 * Aplican los tres metadatos que las rutas ya declaraban y que hasta ahora no
 * leía nadie. El orden importa: primero la sesión (no se entra al panel sin
 * ella), después el permiso (con sesión, pero sin el permiso del módulo se
 * explica la situación en `sin-permiso`), y por último `soloInvitados` (quien
 * ya entró no vuelve a la pantalla de acceso).
 *
 * La sesión se restaura ANTES de montar el router en `main.ts`, así que aquí
 * ya está disponible de forma síncrona.
 */
/**
 * Guardias de navegación.
 *
 * Aplican los tres metadatos que las rutas ya declaraban. El orden importa:
 * primero la sesión, después el permiso, por último `soloInvitados`.
 *
 * El store de sesión expone una inicialización idempotente (`init()`), de modo
 * que múltiples llamadas concurrentes comparten la misma promesa. Esto
 * elimina las race conditions entre la navegación inicial del router, las
 * navegaciones manuales del usuario y los interceptores HTTP.
 */
enrutador.beforeEach(async (destino) => {
  const sesion = useSesionStore()

  // Esperar a que la sesión esté determinada. `init()` es idempotente:
  // múltiples llamadas devuelven la misma promesa.
  await sesion.init()

  if (destino.meta.requiereSesion && !sesion.iniciada) {
    return { name: 'acceso.entrar' }
  }

  if (destino.meta.permiso && !sesion.tienePermiso(destino.meta.permiso)) {
    return { name: 'sin-permiso' }
  }

  if (destino.meta.soloInvitados && sesion.iniciada) {
    return { name: 'panel.inicio' }
  }

  return true
})

enrutador.afterEach((destino) => {
  document.title = destino.meta.titulo ? `${destino.meta.titulo} · ${TITULO_BASE}` : TITULO_BASE
})

export default enrutador
