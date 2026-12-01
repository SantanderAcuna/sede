# Tareas — Fase 2: roles, permisos y menús

Leyenda: `[ ]` abierta · `[x]` hecha. TDD en esquema, API y sitio.

| # | Tarea | Prueba / evidencia | Estado |
|---|---|---|---|
| T1 | Migración `menu_ubicaciones`, columnas de `menus`, `menu_role` y conversión del JSON | `migrate:fresh`/`rollback`, `MenuMigracionTest` | [ ] |
| T2 | Modelos `Menu`, `MenuUbicacion` y relación de roles Spatie | `MenuModeloTest` | [ ] |
| T3 | Seeder `MenuUbicacionSeeder` y `MenuSeeder` idempotente con ámbito/ubicación | `SedeSeederTest` | [ ] |
| T4 | Registro de rutas del sitio (`rutas-publicas.json`) y validación en backend | `RutasPublicasTest` | [ ] |
| T5 | API pública de menú y sitemap | `MenuPublicoTest`, `SitemapTest` | [ ] |
| T6 | CRUD de menús del panel + Policy + auditoría | `PanelMenuTest` | [ ] |
| T7 | Contrato OpenAPI y tipos regenerados | Redocly + `DerivaDelContratoTest` | [ ] |
| T8 | Panel: lista y formulario de menús con componentes base | Vitest + type-check | [ ] |
| T9 | Sitio: cabecera, sitemap.xml y mapa del sitio desde la API con respaldo | Vitest/sitio + build | [ ] |
| T10 | Permisos, rutas y menú del panel | `permisos.test.ts`, `estructura-api.test.ts` | [ ] |
| T11 | Verificación completa local y staging | suites + capturas | [ ] |
