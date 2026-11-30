# Cumplimiento del Registro de Preferencias en T10 / T10-bis

Fecha: 2026-11-30 · Registro cargado: `jose-preferencias` v1.3.0 (75 reglas) · Perfil: `codigo`
Contextos: laravel, nuxt, openapi.

## Reglas aplicadas en esta revisión

| Regla | Cómo se aplicó | Evidencia |
|---|---|---|
| P-098 gentle-ai obligatorio | `gentle-ai doctor` (11 OK, 1 aviso) y ciclo SDD con artefactos en `docs/sdd/changes/f1-entidad-dependencias/` | `doctor`; `proposal/specs/design/tasks/apply-progress` |
| P-041 arquitectura por capas | Los tres endpoints pasan por Controller → FormRequest → Service → Repository → Model; `/entidad` carga sus catálogos en el repositorio | `app/Http/Controllers/Api/V1/*Publica*`, `app/Services/CatalogoPublicoService.php`, `app/Repositories/Eloquent/CatalogoPublicoRepository.php`, bindings en `AppServiceProvider` |
| P-042 orden canónico por recurso | Contrato → prueba → controlador → servicio → repositorio → resource | `contract/openapi.yaml`; `tests/Feature/Api/V1/CatalogoPublicoTest.php` |
| P-090 paginación `paginate` | Las tres listas usan `paginate($perPage)` y `ApiResponse::coleccion`; contrato con `Pagina`/`PorPagina` y 422 si `per_page > 100` | `ListarCatalogoPublicoRequest`, contract paths, test `los_catalogos_se_paginan_con_per_page` |
| P-050 operaciones OpenAPI completas | Cada operación declara parámetros, 200 paginado, 422 y 429; `operationId` único; `x-status: implemented` | contrato v1.1.0; Redocly válido |
| P-053 verbos HTTP | Solo GET públicos; ninguna ruta PUT | `routes/api.php` |
| P-058 Sanctum/Spatie | Lecturas públicas sin estado; el panel conserva Sanctum y `can()` | `routes/api.php` |
| P-044 TS estricto sin `any` | Páginas nuevas/actualizadas tipadas con interfaces y `Record`; sin `any` | `atencion.vue`, `accesibilidad.vue`, `realizar-una-peticion.vue` |
| P-043 Vue 3 `<script setup>` | Se mantiene `<script setup lang="ts">` y `computed` | páginas del sitio |
| P-008/P-054 identificadores reales | Endpoints y campos trazables al modelo `ent`/`ref` y al contrato | resources y tests |
| P-009 sin placeholders | Datos de ejemplo solo en tests; contenido del seeder con fuente institucional | `EntidadSeeder`, `CatalogoPublicoTest` |
| P-055 conflicto declarado | El repositorio usa identificadores en español (Entidad, Tramite, Dependencia…); renombrar solo lo nuevo introduce inconsistencia | ver §Conflictos |
| P-091 conflicto declarado | El contrato del proyecto fija `id` entero («Entero, nunca cadena»); P-091 pide string | ver §Conflictos |
| T10-bis | Simulador Prism en CI para `/entidad`, `/dependencias`, `/sedes`, `/contactos`; tipos TypeScript regenerados y verificados con `git diff` | `.github/workflows/ci.yml`; `make tipos` |

## Conflictos que requieren decisión de José

### P-055 — Idioma del código (MEDIA)
- El registro pide identificadores en inglés; el repositorio completo (208 pruebas, modelos, contrato y documentación) usa español (`Entidad`, `Dependencia`, `Tramite`, `Noticia`).
- Aplicarlo solo a lo nuevo produce un código híbrido; aplicarlo a todo es un refactor transversal fuera de la Fase 1.
- **Propuesta:** mantener el lenguaje ubicuo en español y registrar la excepción, o planear un renombrado global como fase propia.

### P-091 — `id` y decimales como string (ALTA)
- El contrato del proyecto declara explícitamente `id: Entero, nunca cadena` y los 1.048 tests del sitio, el panel y los tipos generados dependen de ello.
- Cambiar `id` a string exige tocar todos los resources, el contrato completo y los tipos: es un cambio incompatible (breaking) que no corresponde a T10.
- **Propuesta:** override temporal de P-091 para este proyecto, o plan de migración de contrato con versión mayor; no se aplica a medias.

## Verificación

- Registro cargado en este turno antes de escribir código (`jose-preferencias`, firma `0de4331e…`).
- Redocly: «Your API description is valid».
- Backend: 35 pruebas en el conjunto afectado.
- Sitio: 1.048 pruebas.


## Decisiones de José (2026-11-30)

| Regla | Decisión | Fundamento |
|---|---|---|
| **P-055 — idioma de identificadores** | **Excepción registrada**: el lenguaje ubicuo del proyecto es el español (`Entidad`, `Dependencia`, `Tramite`, `Noticia`). Comentarios y fixtures en español. | Coherencia con el repositorio y el plan v3.5; renombrar todo es un refactor transversal sin valor funcional. Aprobado por José el 2026-11-30. |
| **P-091 — `id`/decimales como string en el contrato** | **Override documentado**: el contrato mantiene `id` entero, como declara su cabecera («Entero, nunca cadena»). No hay cambio breaking. | Los tipos generados, 1.048 pruebas del sitio y 726 del panel dependen del entero; el cambio exigiría contrato v2 y migración coordinada. Aprobado por José el 2026-11-30. |

Con estas dos decisiones no queda ninguna preferencia bloqueante sin resolver en la Fase 1.
