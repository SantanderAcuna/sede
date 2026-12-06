# Seguimiento · F7.5 Panel base del CMS

Fase de la especificación `docs/sdd/specs/f7-cms-editorial.md` (F7.5: nuevo esquema de rutas por dominio con
redirecciones, menú lateral por dominio, escritorio, páginas y editor de bloques). Se entrega por cortes, cada uno con
su verificación y su aprobación (D-26).

| Corte | Alcance | Estado |
|---|---|---|
| F7.5a1 | Mapa real de rutas, renombrado, redirecciones que conservan parámetros, permisos por ruta; sin tocar el menú | Hecho en local |
| F7.5b | Escritorio y lista de páginas en `/contenido/paginas` (redirige `/cms`, `/portal`, `/sede`) | Pendiente |
| F7.5c | Editor de bloques de una página | Pendiente |
| F7.5a2 | Menú lateral por dominio, con la correspondencia con la matriz ITA escrita | Pendiente (cuando `/contenido` tenga sus módulos) |

## F7.5a1 · Rutas por dominio (D-27)

**Qué cambia:** las rutas del panel pasan a cinco dominios. Los **nombres de ruta no cambian** (`panel.entidad`,
`panel.noticias`…), así que los enlaces por nombre no se tocan; solo cambia el `path`. Las rutas anteriores siguen
funcionando: redirigen a la nueva conservando lo que sigue al prefijo (parámetros), la consulta y el ancla.

| Ruta anterior | Ruta nueva |
|---|---|
| `/configuracion/entidad` | `/entidad/datos` |
| `/configuracion/entidad/entes` | `/entidad/entes` |
| `/configuracion/catalogos/dependencias` · `…/organigrama` | `/entidad/dependencias` · `/entidad/organigrama` |
| `/configuracion/catalogos/contactos` · `…/sedes` | `/entidad/contactos` · `/entidad/sedes` |
| `/configuracion/servidores` · `/escalas` · `/hojas-vida` | `/entidad/servidores` · `/entidad/escalas` · `/entidad/hojas-vida` |
| `/configuracion/politicas` | `/contenido/politicas` |
| `/contenidos/noticias` · `/contenidos/carrusel` | `/contenido/noticias` · `/contenido/carrusel` |
| `/tramites` · `/pqrsd` · `/citas` · `/notificaciones` | `/servicios/tramites` · `/servicios/pqrsd` · `/servicios/citas` · `/servicios/notificaciones` |
| `/usuarios` · `/usuarios/roles` · `/auditoria` | `/administracion/usuarios` · `/administracion/roles` · `/administracion/auditoria` |

Sin cambio: `/contenido/menus` (ya estaba en el dominio), `/transparencia/documentos` y los módulos en construcción de
`/transparencia/*`. `/cms`, `/portal` y `/sede` siguen siendo marcadores «En construcción» y la spec los manda a
`/contenido`; se redirigen en F7.5b, cuando exista `/contenido/paginas`. La tabla de la spec (D-27) los llama «rutas actuales»
y sí existen en el enrutador, como marcadores.

**Dónde vive:** `panel/src/config/rutas-panel.ts` es el único sitio donde aparece la ruta anterior; el enrutador la
registra con `redireccionesDeRutas()`. La ruta más específica gana (`/usuarios/roles` a `/usuarios`).

**El riesgo que se cerró:** `PERMISO_POR_RUTA` se indexa por la ruta literal y el enrutador hace
`permiso: PERMISO_POR_RUTA['/…']`. Una ruta renombrada cuya clave no se renombra queda con `meta.permiso` indefinido, y
la guardia (`if (destino.meta.permiso && …)`) deja de comprobarlo sin error ni aviso. Se renombraron las claves y los
ítems del menú (solo la cadena de ruta; el orden y la agrupación por la matriz no cambian) y se añadieron pruebas.

| Prueba | Qué fija |
|---|---|
| RD-1 | 39 rutas anteriores llegan a la nueva, con nombre, parámetros, consulta y ancla |
| RD-2 | toda pantalla con sesión tiene permiso (salvo `/sin-permiso`, por diseño) |
| RD-3 | ninguna clave de `PERMISO_POR_RUTA` apunta a una ruta que no existe |
| RD-4 | las rutas anteriores son solo redirecciones, no pantallas |
| RD-5 | cada ítem del menú lateral es una pantalla real |

**Cambio en una prueba existente:** `permisos.test.ts` exigía que dos rutas con el mismo permiso colgaran una de la otra.
Con `/entidad/datos` y `/entidad/entes` (permiso `entidad.ver`) y `/entidad/dependencias` y `/entidad/organigrama`
(`dependencias.ver`) son hermanas por diseño del dominio; se documentó como excepción explícita en vez de aflojar la regla.

**Verificación:** panel 1149 pruebas (nuevas: 277), lint sin avisos, `vue-tsc` y build. En navegador real (build servido,
API simulada): las rutas anteriores redirigen conservando consulta y ancla; con un perfil sin permisos, cada ruta
anterior termina en `/sin-permiso`.

## Hallazgos

| ID | Tipo | Severidad | Hallazgo | Estado |
|---|---|---|---|---|
| P-1 | accesibilidad | baja | axe (WCAG 2.5.3 etiqueta en el nombre): el botón de plegar el menú lateral tiene `aria-label="Plegar o desplegar el menú"` y un texto visible distinto. Preexistente: `AdminLayout.vue` no cambió en este corte | Pendiente: se corrige en F7.5a2, cuando se toque el menú |
