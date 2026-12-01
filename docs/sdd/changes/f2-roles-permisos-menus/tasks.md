# Tareas — Fase 2: roles, permisos y menús

Leyenda: `[ ]` abierta · `[x]` hecha. TDD en esquema, API y sitio.

| # | Tarea | Prueba / evidencia | Estado |
|---|---|---|---|
| T1 | Migración `menu_ubicaciones`, columnas de `menus`, `menu_role` y conversión del JSON | `migrate:fresh`/`rollback`, `MenuMigracionTest` | [x] |
| T2 | Modelos `Menu`, `MenuUbicacion` y relación de roles Spatie | `MenuModeloTest` | [x] |
| T3 | Seeder `MenuUbicacionSeeder` y `MenuSeeder` idempotente con ámbito/ubicación | `SedeSeederTest` | [x] |
| T4 | Registro de rutas del sitio (`rutas-publicas.json`) y validación en backend | `RutasPublicasTest` | [x] |
| T5 | API pública de menú y sitemap | `MenuPublicoTest`, `SitemapTest` | [x] |
| T6 | CRUD de menús del panel + Policy + auditoría | `PanelMenuTest` | [x] |
| T7 | Contrato OpenAPI y tipos regenerados | Redocly + `DerivaDelContratoTest` | [x] |
| T8 | Panel: lista y formulario de menús con componentes base | Vitest + type-check | [x] |
| T9 | Sitio: cabecera, sitemap.xml y mapa del sitio desde la API con respaldo | Vitest/sitio + build | [x] |
| T10 | Permisos, rutas y menú del panel | `permisos.test.ts`, `estructura-api.test.ts` | [x] |
| T11 | Verificación completa local y staging | suites + capturas | [ ] |
