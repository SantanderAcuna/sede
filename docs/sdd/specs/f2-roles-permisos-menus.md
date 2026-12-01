# Especificación — Fase 2: roles, permisos y menús

## Requisitos funcionales

| ID | Requisito | Fuente |
|---|---|---|
| RF-F2-01 | El menú público (cabecera) se administra desde el panel: etiqueta, ruta, orden, ubicación, visibilidad, roles y flags de sitemap/mapa | Plan v3.5 §6 F2; D-16 |
| RF-F2-02 | El `sitemap.xml` y el mapa del sitio se generan desde los datos publicados, no desde una lista de código | Plan v3.5 §6 F2 |
| RF-F2-03 | Los roles del menú dejan de ser JSON: se guardan en `menu_role` con los roles de Spatie | Plan v3.5 §6 F2; D-17, D-18 |
| RF-F2-04 | El menú del panel sigue en código y se filtra por `PERMISO_POR_RUTA`; editar menús no concede permisos | D-16, P-052 |
| RF-F2-05 | Un ítem de menú solo se publica si su ruta existe en el registro de rutas del sitio | D-19; ficha §7 |
| RF-F2-06 | El menú usa el catálogo de ubicaciones alineado con `cms.ubicacion_menu`; F2 activa `principal` y `mapa_sitio` | D-19 |
| RF-F2-07 | Toda alta, edición o retiro de menú queda auditada con usuario y campos | P-061; plan §6 |

## Escenarios verificables

### E1 — Menú público editable
- Dado un usuario con `menus.editar`,
- cuando cambia la etiqueta u orden de un ítem del menú principal,
- entonces `GET /api/v1/identidad/menu` devuelve el cambio y el sitio lo pinta.

### E2 — Roles normalizados
- Dado un ítem con roles,
- cuando se consulta, entonces los roles salen de `menu_role` (roles de Spatie), no del JSON.

### E3 — Sitemap y mapa desde datos
- Dado un menú activo con `en_sitemap=true`,
- cuando se pide `/api/v1/identidad/sitemap`, entonces aparece; si se retira, desaparece.

### E4 — Ruta inexistente rechazada
- Dada una ruta que no está en el registro de rutas del sitio,
- cuando se intenta publicar, entonces 422 con la lista de rutas válidas.

### E5 — Sin escalada de permisos
- Dado un usuario con `menus.editar` pero sin `usuarios.editar`,
- cuando edita el menú, entonces no puede cambiar permisos ni roles de seguridad.

### E6 — Reversibilidad
- `migrate:rollback` devuelve `menus` a su forma anterior y elimina `menu_role` y `menu_ubicaciones` sin perder el JSON.

## Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-F2-01 | Contrato OpenAPI actualizado en la misma entrega; Redocly válido |
| RNF-F2-02 | Tipos del panel y sitio regenerados; TS estricto |
| RNF-F2-03 | Pint/PHPStan 8; suites backend/panel/sitio en verde |
| RNF-F2-04 | Respaldo estático del menú si la API falla (sin cabecera vacía) |
| RNF-F2-05 | Sin enlaces muertos: paridad rutas BD ↔ registro del sitio |

## Decisiones aprobadas que cierran el alcance

| ID | Decisión |
|---|---|
| D-16 | El menú **público** es editable; el menú del panel sigue en código con `PERMISO_POR_RUTA`. |
| D-17 | Se normaliza `public.menus` + `public.menu_role` en F2; `cms.menu`/`cms.menu_item` se abordan en F7 con tabla de conversión. |
| D-18 | `sitio/panel` son **ámbito**; `admin` es **acceso** (roles Spatie). Los roles editoriales del CMS se crean en F7. |
| D-19 | Catálogo de ubicaciones alineado con `cms.ubicacion_menu`; F2 activa `principal` y `mapa_sitio`; las rutas publicadas se validan contra el registro del sitio. |
| D-20 | Fuente de datos: base real de staging (`public.menus` + `sitemap.ts`), no el `cms.menu` de prueba del paquete. |

## Estructura final verificada del menú público

- **7 opciones principales:** Inicio, Transparencia y acceso a la información pública, Atención y Servicios a la Ciudadanía, Participa, Nuestra Entidad, Normativa y Noticias.
- **Transparencia no tiene submenú en el `nav`:** es un enlace directo a `/transparencia`; sus 10 bloques se desarrollan en la página.
- **Atención** contiene 5 hijos, incluido PQRSD.
- **Participa** contiene 6 subcategorías.
- **Nuestra Entidad** contiene Información institucional, Dependencias, Sedes y Normativa.
- **Índice de transparencia:** 10 secciones de la matriz ITA (columnas B) y 41 elementos (columna C), en la ubicación `lateral`, renderizados como acordeón con «Ver más» por bloque.

## Criterios de aceptación de cierre

| ID | Criterio | Evidencia |
|---|---|---|
| AC-F2-01 | El `nav` público tiene 7 raíces y Transparencia sin hijos | API staging: 7 raíces; `transparencia.hijos = 0` |
| AC-F2-02 | El índice de transparencia tiene 10 bloques y 41 elementos | API `lateral`: 1 raíz, 10 secciones, 41 elementos |
| AC-F2-03 | El panel lista y edita menús con permisos `menus.*` y auditoría | `PanelMenuTest` (17 pruebas F2) y panel staging |
| AC-F2-04 | El sitemap y el mapa del sitio leen datos publicados | `/identidad/sitemap` 200; `/sitemap.xml` 200 |
| AC-F2-05 | Las rutas internas se validan contra el registro del sitio | `RegistroRutasPublicasTest` + `GuardarMenuRequest` |
| AC-F2-06 | El panel no pierde acceso por editar el menú | El menú del panel sigue en `AdminLayout.vue` con `PERMISO_POR_RUTA` |
