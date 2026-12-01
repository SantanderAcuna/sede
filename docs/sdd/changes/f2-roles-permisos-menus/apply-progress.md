# Progreso de aplicación — Fase 2

**Fecha:** 2026-12-01
**Rama:** `feat/f2-roles-permisos-menus`

## Implementado

1. Migración `2026_12_02_000001_menus_ubicaciones_ambito_y_roles`:
   - `menu_ubicaciones` con las siete ubicaciones de `cms.ubicacion_menu`.
   - Columnas nuevas en `menus` (ámbito, ubicación, activo, sitemap/mapa, icono,
     permiso, retiro lógico y auditoría).
   - `menu_role` con FK a `roles` de Spatie y conversión del JSON legado
     (`sitio/panel/admin`) sin borrar el JSON.
2. Modelos `Menu` y `MenuUbicacion`, relación `rolesAsignados`, scope `sitio`.
3. Seeder `MenuUbicacionSeeder` y `MenuSeeder` normalizado (9 ítems: 4 sitio,
   4 panel y la entrada del mapa del sitio), idempotente.
4. Registro de rutas públicas: `sitio/scripts/exportar-rutas.mjs` genera
   `backend/resources/rutas-publicas.json` (24 rutas); el backend valida las
   rutas internas del menú contra ese registro.
5. API pública: `/identidad/menu` con `ubicacion`, solo ítems publicados; nuevo
   `/identidad/sitemap`.
6. CRUD del panel: `/panel/menus` (GET/POST/PATCH/DELETE), permisos
   `menus.*`, Policy, auditoría y validación de ciclos/profundidad ≤3.
7. Panel: `MenusListaView` + `MenuFormularioView` con `DataTable`,
   `FormField`, `SelectField` y `ConfirmModal`; rutas y entrada de menú.
8. Sitio: cabecera desde la API con respaldo estático, `sitemap.xml` y mapa del
   sitio con las entradas publicadas.
9. Contrato OpenAPI ampliado y tipos regenerados.

## Pendiente

- Verificación completa (suite completa, staging) y capturas.
