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
