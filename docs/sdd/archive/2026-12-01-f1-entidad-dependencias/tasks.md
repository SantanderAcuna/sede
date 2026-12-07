# Tareas — Fase 1: entidad y dependencias

Leyenda: `[ ]` abierta · `[x]` hecha. TDD en las tareas de esquema y API.

| # | Tarea | Prueba | Estado |
|---|---|---|---|
| T1 | Crear los artefactos SDD del cambio | revisión de José | [x] |
| T2 | Migración: renombrar `entidads`→`entidades`, columnas nuevas, raíz única | `EntidadesRaizTest` | [x] |
| T3 | Catálogos `departamentos` y `municipios` | `CatalogosTerritorialesTest` | [x] |
| T4 | Modelo `Entidad` (tabla, fillable, relaciones padre/hijas) | `EntidadTest` | [x] |
| T5 | Actualizar `UuidsFaltantesTest` y línea base del esquema | `UuidsFaltantesTest`, `GuardaEsquemaTest` | [x] |
| T6 | Ejecutar suite focalizada en PostgreSQL 18 | `php artisan test --filter=...` | [x] |
| T7 | Extender `dependencias` (entidad, padre, tipo, anticiclos ≤5) | `DependenciasJerarquiaTest` | [x] |
| T8 | Contactos, sedes físicas y horarios; catálogos `ref.redes_sociales` (las redes del pie viven en el CMS, F7) | `ContactosSedesTest` | [x] |
| T9 | Comando `divipola:importar` (33 departamentos, 1122 municipios) | `DivipolaImportarTest` | [x] |
| T10 | API y contrato OpenAPI de la Fase 1 | `contract` + suites | [x] |
| T11 | Panel de entidad, dependencias, contactos y sedes | Vitest + puerta visual | [x] |
| T12 | Migrar `redes`/`politicas`/`datos_por_confirmar` a tablas y retirar JSON | `GuardaEsquemaTest` | [x] (datos consolidados; retiro físico del JSON diferido a F4/F7 por decisión del plan) |
| T13 | Verificación en staging y ficha de cierre de fase | acta de José | [x] |

## Asignación de agentes (intento registrado)

| Agente | Tarea propuesta | Estado del agente (2026-11-30) |
|---|---|---|
| Claude | T2-T5 backend | **No disponible**: límite de 5 horas («You've hit your 5-hour limit») |
| Kimi | T7-T8 backend | **No disponible**: `Prompt turn ended with reason: failed` |
| Qwen | T10 contrato | **No disponible**: cuota mensual agotada (HTTP 429) |
| OpenCode | T11 panel | **No responde** en modo no interactivo (proceso colgado > 60 s) |

El trabajo lo ejecuta el Lead mientras los agentes estén limitados; cuando vuelvan, se les
asignan T7-T12 con los artefactos de este cambio como contexto.

| T14 | CRUD completo del panel: entes adscritos, dependencias con jerarquía, contactos y sedes con horarios | José (2026-12-01) | [x] |
| T15 | Publicar `/dependencias` y `/sedes` en el sitio y enlazarlas desde atención | José (2026-12-01) | [x] |

| T16 | Archivar el cambio SDD (`archive/2026-12-01-f1-entidad-dependencias`) | `archive-report.md` + `diff -r` | [x] |
