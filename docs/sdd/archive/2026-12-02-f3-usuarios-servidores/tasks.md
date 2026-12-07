# Tareas — Fase 3: usuarios y servidores públicos

| # | Tarea | Prueba / evidencia | Estado |
|---|---|---|---|
| T1 | Migraciones `per.persona`, `per.vinculacion`, formación, experiencia, escala, contrato, hoja de vida | `migrate:fresh`/rollback, `PerEsquemaTest` | [x] |
| T2 | Cifrado/hash del documento y modelos con casts | `PerEsquemaTest` | [x] |
| T3 | Vínculos `users.persona_id` y `dependencias.responsable_id` único parcial | `PerEsquemaTest` | [x] |
| T4 | Vistas públicas de lista blanca y permisos `sede_lectura` | `PerEsquemaTest`, `PerPrivilegiosTest` | [x] |
| T5 | CRUD de servidores, formación, experiencia y vinculación | `PanelServidorTest` | [x] |
| T6 | CRUD de escalas salariales y asignación a vinculación | `PanelEscalaTest` | [x] |
| T7 | API pública del directorio y ficha 1.5 | `ServidorPublicoTest` | [x] |
| T8 | API pública 1.14 de hojas de vida | `HojaVidaPublicaTest` | [x] |
| T9 | Panel Servidores, Escalas y Hojas de vida | Vitest + type-check | [x] |
| T10 | Sitio: índice, ficha y hojas de vida | Vitest/sitio + build | [x] |
| T11 | Contrato OpenAPI y tipos regenerados | Redocly + `DerivaDelContratoTest` | [x] |
| T12 | Verificación completa y staging | suites + capturas | [x] |

> **Enmienda (2026-12-02):** los nombres `ServidorMigracionTest`, `PrivacidadServidorTest`, `ResponsableUnicoTest` y
> `ServidorPublicoVistaTest`, que este registro citaba para T1–T4, nunca existieron; la cobertura estaba en
> `PerEsquemaTest`. T9 y T10 no tenían pruebas de frontend hasta `panel/tests/f3-servidores-escalas-hojas.test.ts`
> y `sitio/tests/paginas-servidores.test.ts`. Ver `docs/auditoria-fase-3-2026-12-02.md`.
