# Tareas — Fase 3: usuarios y servidores públicos

| # | Tarea | Prueba / evidencia | Estado |
|---|---|---|---|
| T1 | Migraciones `per.persona`, `per.vinculacion`, formación, experiencia, escala, contrato, hoja de vida | `migrate:fresh`/rollback, `ServidorMigracionTest` | [x] |
| T2 | Cifrado/hash del documento y modelos con casts | `PrivacidadServidorTest` | [x] |
| T3 | Vínculos `users.persona_id` y `dependencias.responsable_id` único parcial | `ResponsableUnicoTest` | [x] |
| T4 | Vistas públicas de lista blanca y permisos `sede_lectura` | `ServidorPublicoVistaTest` | [x] |
| T5 | CRUD de servidores, formación, experiencia y vinculación | `PanelServidorTest` | [x] |
| T6 | CRUD de escalas salariales y asignación a vinculación | `PanelEscalaTest` | [x] |
| T7 | API pública del directorio y ficha 1.5 | `ServidorPublicoTest` | [x] |
| T8 | API pública 1.14 de hojas de vida | `HojaVidaPublicaTest` | [x] |
| T9 | Panel Servidores, Escalas y Hojas de vida | Vitest + type-check | [x] |
| T10 | Sitio: índice, ficha y hojas de vida | Vitest/sitio + build | [x] |
| T11 | Contrato OpenAPI y tipos regenerados | Redocly + `DerivaDelContratoTest` | [x] |
| T12 | Verificación completa y staging | suites + capturas | [ ] |
