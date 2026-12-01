# Verificación SDD — cambio `f1-entidad-dependencias` (T1–T15)

**Fecha:** 2026-11-30 · **Verificador:** sdd-verify (ejecución independiente)
**Rama:** `feat/f1-entidad-dependencias` · **Entorno:** local (PostgreSQL 18, `sede_pruebas`), staging no disponible
**Almacén:** `docs/sdd/` (excepción declarada del proyecto; `gentle-ai 5.1.0` no expone `sdd-status`, no se fabricó estado nativo)
**Alcance:** verificación de T1–T13 de `tasks.md` contra el código real, con evidencia de ejecución runtime.

## Estado final del cambio (autoridad de cierre · 2026-12-01)

Este informe conserva por trazabilidad las rondas de verificación. La foto inicial (FAIL) fue
superada por las rondas posteriores registradas en las secciones 9 a 13:

- **CI del PR #787** (run `46530248862`): 8/8 trabajos en verde — Backend, Contrato,
  Credenciales, Dependencias, Panel, Pila, Sitio y Puerta visual.
- **Despliegues a staging** `46544911625` y posteriores: «Desplegar en pruebas» en verde;
  API, panel CRUD y páginas `/dependencias` y `/sedes` verificados en línea.
- **Suites**: backend completo en verde en CI; Pint y PHPStan nivel 8 limpios; panel 728
  pruebas; sitio 1.083 pruebas; contrato Redocly válido.
- **T12**: los datos de `redes`, `politicas` y `datos_por_confirmar` están consolidados en
  tablas. El retiro físico de las columnas JSON queda **diferido por el plan a F4
  (`ent.politica_web`) y F7 (`cms.pie_red_social`)**, con la justificación registrada.
- **T13**: cumplido (staging verificado).
- **T14/T15** (CRUD completo y publicación en el sitio): cumplidos.

**Veredicto final: PASS — cambio archivable, sin bloqueos críticos abiertos.**

## Veredicto de la ronda inicial (superado por el cierre)

**FAIL — no apto para fusión en esa ronda.**

Las suites focalizadas de la Fase 1 están en verde (57 pruebas backend, 726 del panel, DANE 33/1.122, contrato válido, E5 de reversibilidad probada en runtime), pero:

1. La **suite backend completa está en rojo**: `php artisan test` → **1092 pruebas, 16 fallidas, 5 con error, 5 saltadas**. La causa raíz dominante es una regresión real: la migración mueve `public.dependencias` a `ent.dependencia`, pero código existente **no tocado** (`TramiteRepository`) y una migración/prueba histórica siguen consultando `dependencias`, rompiendo `/api/v1/tramites` (500) y ~14 pruebas.
2. **Tres puertas de CI están en rojo**: Pint (`routes/api.php`), PHPStan (25 errores, todos en archivos de este cambio) y el build del panel (`vue-tsc -b` con imports de tipo sin usar).
3. **T12 y T13 siguen abiertas** en `tasks.md`.

La ronda anterior se registró como `PARCIAL` y solo cubrió T1–T11 con suites focalizadas; esta ronda ejecuta la suite completa y las puertas de CI, y no alcanza el umbral de pase.

## 1. Completitud de tareas (T1–T13)

| # | Tarea | Estado | Evidencia runtime |
|---|---|---|---|
| T1 | Artefactos SDD del cambio | **HECHA** | `proposal.md`, `specs.md`, `design.md`, `tasks.md`, `apply-progress.md`, `ficha-fase-1.md`, este informe en `docs/sdd/changes/f1-entidad-dependencias/` |
| T2 | Migración: renombre + columnas nuevas + raíz única | **HECHA** | `2026_12_01_000001…`: `ALTER TABLE public.entidads SET SCHEMA ent` + `RENAME TO entidad`; `entidad_raiz_unica` creado. `migrate:fresh` (BD desechable) aplica; `EntidadesRaizTest` 3/3 en verde |
| T3 | Catálogos `departamentos`/`municipios` | **HECHA** | esquemas `ref`; `ref.municipios` presente; `CatalogosTerritorialesTest` 3/3 en verde |
| T4 | Modelo `Entidad` (tabla, fillable, padre/hijas) | **HECHA** | `app/Models/Entidad.php`→`ent.entidad`; `EntidadTest` y `EntidadesRaizTest` (padre/hijas) en verde |
| T5 | `UuidsFaltantesTest` y línea base | **HECHA** | `UuidsFaltantesTest` + `GuardaEsquemaTest` en verde en la suite focalizada |
| T6 | Suite focalizada en PostgreSQL | **HECHA (focalizada)** | `php artisan test --filter=...` → **57 passed (189 assertions)**. La suite **completa** es otra puerta: ver C1 (roja) |
| T7 | `dependencias`: entidad, padre, tipo, anticiclos ≤ 5 | **HECHA, con regresión** | `2026_12_01_000003…` mueve `public.dependencias`→`ent.dependencia`; `DependenciasJerarquiaTest` 4/4 en verde. **Pero el mover la tabla rompió `TramiteRepository` (C1)** |
| T8 | Contactos, sedes, horarios, `ref.redes_sociales` | **HECHA** | `2026_12_01_000004…`; `ContactosSedesTest` en verde |
| T9 | `divipola:importar` (33/1.122) | **HECHA** | `ImportarDivipola` + `divipola_2026.csv`; `DivipolaImportarTest` en verde (cifras, Santa Marta/Magdalena, idempotencia, dry-run) |
| T10 | API y contrato OpenAPI | **HECHA, con regresión** | `route:list`: `/entidad`, `/dependencias`, `/sedes`, `/contactos` y 9 de panel presentes; `CatalogoPublicoTest` y `DerivaDelContratoTest` 3/3 en verde; Redocly válido (26 avisos). **Regresión:** `LimiteLecturasPublicasTest` 2 fallos (W3) |
| T11 | Panel de entidad, dependencias, contactos y sedes | **PARCIAL** | `npx vitest run` → **726 passed (49 archivos)**. **Pero `npm run build` (puerta CI) falla** por TS6196 (imports de tipo sin usar en `CatalogosView.vue`) — ver C4 |
| T12 | Migrar `redes`/`politicas`/`datos_por_confirmar` y retirar JSON | **PARCIAL / ABIERTA** | Hecho: auditoría de catálogos (`test_las_escrituras_de_catalogos_quedan_auditadas`), entidad obligatoria en request (`test_la_dependencia_exige_entidad`), `ent.red_social`/`ent.dato_por_confirmar` + `sede:f1-consolidar` con NOT NULL (`ConsolidarFase1Test` en verde). **Diferido con justificación:** retiro de columnas JSON a F4 (`ent.politica_web`) y F7 (`cms.pie_red_social`); `ent.dependencia.entidad_id NOT NULL` en migración base diferido a migración de datos de staging. **Pendiente adicional:** falta la frase de auditoría de la acción `retirado` (W1) |
| T13 | Verificación en staging y ficha de cierre | **ABIERTA — no verificable aquí** | Requiere staging (D-12); criterios de aceptación de `ficha-fase-1.md` sin marcar. No se puede probar en este entorno y **no se marca como aprobada** |

## 2. Matriz de cumplimiento de especificación

| Ítem | Veredicto | Evidencia (prueba que pasó en runtime salvo nota) |
|---|---|---|
| RF-F1-01 raíz única + entes hijos | **CUMPLE** | columnas + `EntidadesRaizTest` + índice `entidad_raiz_unica` |
| RF-F1-02 misión/visión de la entidad; funciones por dependencia | **CUMPLE** | columnas `ent.entidad.mision/vision` + `EntidadResource` + `ent.dependencia.funciones`; `EntidadTest` |
| RF-F1-03 dependencias con entidad y padre | **CUMPLE (con regresión colateral)** | `DependenciasJerarquiaTest`; `test_la_dependencia_exige_entidad`. La regresión C1 es en `/tramites`, no en la jerarquía |
| RF-F1-04 catálogo DANE 33/1.122 | **CUMPLE** | `DivipolaImportarTest` (cifras + Santa Marta/Magdalena) |
| RF-F1-05 retiro lógico (`retirado_en`+`motivo_retiro`) | **CUMPLE (con aviso)** | `CatalogosPanelTest::test_retiro_logico_de_un_catalogo` y `test_la_entidad_puede_retirarse_sin_borrarse`. Aviso W1: la acción `retirado` no tiene frase de auditoría |
| E1 raíz única | **CUMPLE** | `EntidadesRaizTest::test_solo_puede_existir_una_entidad_raiz` (QueryException por índice único) |
| E2 jerarquía + RESTRICT | **CUMPLE** | `test_una_entidad_hija_pertenece_a_un_padre` + `test_no_se_borra_un_padre_con_hijas` |
| E3 catálogo DANE encadenado | **CUMPLE** | `CatalogosTerritorialesTest` (FK + código único) |
| E4 regresión de API | **CUMPLE (alcance literal) / regresión colateral** | `EntidadTest` verde para `/api/v1/entidad` y `/panel/entidad`. **Fuera del alcance E4:** `/api/v1/tramites` en 500 por C1 |
| E5 reversibilidad | **CUMPLE (probado en runtime esta ronda)** | BD desechable `sede_f1_verify` (TEMPLATE template0): `migrate:fresh` aplica las 5 migraciones F1; `migrate:rollback --step=5` restaura `public.entidads`/`public.dependencias` y elimina esquemas `ent`/`ref`; base eliminada al final |
| E6 retiro lógico | **CUMPLE** | `CatalogosPanelTest::test_retiro_logico_de_un_catalogo` + `test_la_entidad_puede_retirarse_sin_borrarse` |
| RNF-F1-01 FK con índice / guarda de esquema | **CUMPLE** | `GuardaEsquemaTest` verde |
| RNF-F1-02 línea base no crece | **CUMPLE** | `GuardaEsquemaTest` verde (línea base actualizada por el renombre) |
| RNF-F1-03 contrato actualizado + Redocly | **CUMPLE** | `DerivaDelContratoTest` 3/3; `redocly lint` → «Your API description is valid» (26 avisos preexistentes) |
| RNF-F1-04 `strict_types` + Pint en código nuevo | **NO CUMPLE (parcial)** | `strict_types` presente en los archivos nuevos, pero `pint --test` falla en `routes/api.php` (orden de imports); puerta CI roja — ver C2 |

## 3. Evidencia de comandos ejecutados

| Comando | Resultado observado | Veredicto |
|---|---|---|
| `php artisan test --filter='EntidadesRaizTest\|CatalogosTerritorialesTest\|DependenciasJerarquiaTest\|ContactosSedesTest\|DivipolaImportarTest\|ConsolidarFase1Test\|CatalogoPublicoTest\|CatalogosPanelTest\|EntidadTest\|UuidsFaltantesTest\|GuardaEsquemaTest\|DerivaDelContratoTest\|FechasConZonaHorariaTest'` | `{"tool":"phpunit","result":"passed","tests":57,"passed":57,"assertions":189,"duration_ms":26566}` | **PASS** |
| `php artisan test` (suite completa) | `"tests":1092,"failed":16,"errors":5,"skipped":5` | **FAIL** (C1 + W1/W2/W3) |
| `./vendor/bin/pint --test` | `{"tool":"pint","result":"fail","files":[{"path":"routes/api.php","fixers":["ordered_imports"]}]}` | **FAIL** (C2) |
| `./vendor/bin/phpstan analyse --memory-limit=1G --no-progress` | `result":"failed","errors":25` (todos en archivos del cambio) | **FAIL** (C3) |
| `php artisan route:list --path=api/v1` | `GET /entidad`, `GET /dependencias`, `GET /sedes`, `GET /contactos`, 9 rutas de `panel/catalogos/*`, `PATCH`+`DELETE /panel/entidad` presentes | **OK** |
| `npx vitest run` (panel) | `Test Files 49 passed (49)` · `Tests 726 passed (726)` | **PASS** |
| `npm run build` (panel — lo usa CI, `ci.yml:181`) | `vue-tsc -b` → `TS6196: 'ContactoPanelItem'/'DependenciaPanelItem'/'SedePanelItem' is declared but never used` en `CatalogosView.vue` | **FAIL** (C4) |
| `npm run type-check` (panel) | `vue-tsc --noEmit` sin errores | PASS (no detecta lo que `-b` sí detecta) |
| `npx --yes @redocly/cli@2.55.0 lint ../contract/openapi.yaml` | «Your API description is valid. 🎉» · 26 avisos | **PASS** |
| `npx vitest run` (sitio) | `Tests 1048 passed | 14 skipped (1062)` · **1 suite fallida** (`tests/sanitizar-html.test.ts`: falta `sanitize-html`) | **FAIL local (entorno)** (W4) |
| `npm run typecheck` (sitio) | `TS2307: Cannot find module 'sanitize-html'` (+3 implícitos `any`) | **FAIL local (entorno)** (W4) |
| BD desechable `sede_f1_verify`: `php artisan migrate:fresh --force` (sin seed, `APP_ENV=testing`) | las 5 migraciones F1 `DONE`; `ent`/`ref`=2; `ent.entidad`=1; `entidad_raiz_unica`=1; `public.entidads`=0 | **PASS** |
| BD desechable: `php artisan migrate:rollback --step=5 --force` | las 5 migraciones F1 revertidas; `public.entidads`=1; `public.dependencias`=1; `ent`/`ref`=0; `entidad_raiz_unica`=0 | **PASS (E5)** |
| `DROP DATABASE sede_f1_verify` | eliminada | OK (sin residuos) |

> Notas de entorno: la suite usa `phpunit.xml` (pgsql `sede_pruebas` @127.0.0.1:5432, usuario `sede`). No se ejecutó `migrate:fresh --seed` (se cuelga en `NoticiasDePruebaSeeder`, conocido). El clúster tiene discordancia de versión de collation (`template1` 2.43 vs SO 2.44), que impide `CREATE DATABASE` por plantilla por defecto; la BD desechable se creó con `TEMPLATE template0`.

## 4. Hallazgos

### CRITICAL

- **C1 — Suite backend completa en rojo por el mover `public.dependencias`→`ent.dependencia` sin propagar las referencias.** `php artisan test` → 16 fallidas + 5 errores. Causa raíz: `app/Repositories/Eloquent/TramiteRepository.php:154` hace `->join('dependencias', 'tramites.dependencia_id', '=', 'dependencias.id')` (archivo **no modificado** por este cambio) y `database/migrations/2026_11_15_000000_reclasificar_temas_y_asignar_dependencias.php:26` hace `select ... from "dependencias"` (tampoco actualizado). Tras la migración `000003`, `public.dependencias` ya no existe → `SQLSTATE[42P01] no existe la relación «dependencias»`. Rompe `/api/v1/tramites` (500) y las pruebas `TramiteTest` (7), `TramiteRepositoryTest::test_facetas...`, `ReclasificarTemasYDependenciasTest` (4), `ConformidadDeLaGuiaTest`, `LecturasPublicasSinCookiesTest` (trámites).
- **C2 — Pint rojo (`RNF-F1-04`).** `pint --test` falla en `backend/routes/api.php` (`ordered_imports`): el import `App\Http\Controllers\Api\V1\SedePublicaController` quedó entre `NoticiaController` y `PanelBannerController` (fuera del orden alfabético). Es una línea añadida por este cambio. CI en `ci.yml:131` → rojo.
- **C3 — PHPStan rojo.** `phpstan analyse` (nivel 8) → **25 errores**, todos en archivos de este cambio: `ConsolidarFase1.php` (nullsafe innecesario), `Guardar{Contacto,Dependencia,Sede}Request` (`rules()` return type), `DependenciaResource` (propiedades no declaradas `$uuid/$correo/$extension`), y pruebas nuevas (`ConsolidarFase1Test`, `DivipolaImportarTest`, `ContactosSedesTest`, `DependenciasJerarquiaTest`, `EntidadesRaizTest`, `CatalogosPanelTest`). CI en `ci.yml:134` → rojo. No hay baseline que lo oculte (`phpstan-baseline.neon` no existe).
- **C4 — Build del panel rojo (`T11`).** `npm run build` (`vue-tsc -b && vite build`) falla con TS6196 en `panel/src/views/admin/CatalogosView.vue:13-15`: se importan `ContactoPanelItem`, `DependenciaPanelItem`, `SedePanelItem` y no se usan. CI en `ci.yml:181` → rojo. Contradice el «type-check limpio» previo (ese comando era `vue-tsc --noEmit`, que no detecta este error; el CI usa `-b`).
- **C5 — T12 y T13 abiertas.** `tasks.md` las mantiene `[ ]`; no se marcan como aprobadas.

### WARNING

- **W1 — Auditoría incompleta (`T12`).** `AuditoriaTextosTest::test_toda_accion_que_el_codigo_registra_tiene_frase` falla: «Falta la frase de la acción «retirado»». El retiro lógico (RF-F1-05) registra una acción de auditoría sin texto asociado.
- **W2 — Mock desactualizado.** `EntidadServiceTest::test_obtener_entidad_lanza_runtime_exception_cuando_no_hay_entidad` falla con `Mockery\Exception\BadMethodCallException`: el mock de `EntidadRepositoryInterface` no contempla el/los método(s) que ahora llama el servicio tras los cambios de este cambio.
- **W3 — Límite de lecturas públicas.** `LimiteLecturasPublicasTest` (2) falla: la lista esperada de lecturas públicas no concuerda con las rutas nuevas de T10 y una ruta responde 500.
- **W4 — Sitio: brecha de entorno local.** `sanitize-html` está declarado en `sitio/package.json` (^2.18.2) pero ausente en `node_modules`; `tests/sanitizar-html.test.ts` y `npm run typecheck` fallan. El archivo y su prueba son de una fase anterior (`60e55a0`), no de este cambio; en CI `npm ci` instala la dependencia. **No es regresión de este cambio.**
- **W5 — Ruido de entorno en la suite completa.** `CopiasDeSeguridadTest` (espera disco `copias`, obtiene `s3`) y `LimitesPorRolTest` ×2 (espera `sede_pruebas`, obtiene `sede_f1_check`; fila duplicada). Son artefactos de configuración/BD desechables previas, no del código F1.
- **W6 — Decisiones pendientes de José.** P-055 (idioma de identificadores) y P-091 (`id` string) siguen declaradas como conflicto en `docs/sdd/preferencias-cumplimiento.md`.

### SUGGESTION

- **S1** Actualizar `TramiteRepository` a `ent.dependencia` (o crear una vista de compatibilidad `public.dependencias`) y hacer `rename`-aware la migración/prueba `2026_11_15_reclasificar_temas_y_asignar_dependencias` (como ya se hizo con `2026_11_10_poblar_uuid_faltantes`).
- **S2** Añadir la frase de auditoría de la acción `retirado` y actualizar el mock de `EntidadServiceTest`.
- **S3** Actualizar la lista de rutas esperadas en `LimiteLecturasPublicasTest`.
- **S4** Limpiar `pg_db_role_setting` de `sede_f1_check` y alinear la configuración de discos de respaldo para que la suite completa sea reproducible en local.

## 5. Pruebas durables (regresión)

- `backend/tests/Feature/Esquema/{EntidadesRaizTest,CatalogosTerritorialesTest,DependenciasJerarquiaTest,ContactosSedesTest,GuardaEsquemaTest}.php`
- `backend/tests/Feature/Consola/{DivipolaImportarTest,ConsolidarFase1Test}.php`
- `backend/tests/Feature/Api/V1/{CatalogoPublicoTest,CatalogosPanelTest,EntidadTest}.php`
- `backend/tests/Feature/Contrato/DerivaDelContratoTest.php`
- `panel/tests/{catalogos-logica,entidad-logica,permisos,estructura-api}.test.ts`

## 6. Matriz por entrega (T1–T11)

| Entrega | Veredicto | Evidencia |
|---|---|---|
| T1 artefactos SDD | cumple | artefactos en `docs/sdd/changes/f1-entidad-dependencias/` |
| T2 renombre y raíz única | cumple | migración 000001 + `EntidadesRaizTest` + índice `entidad_raiz_unica` (forward runtime) |
| T3 catálogos territoriales | cumple | migración + `CatalogosTerritorialesTest` |
| T4 modelo Entidad | cumple | `Entidad.php` + `EntidadTest`/`EntidadesRaizTest` |
| T5 pruebas y línea base | cumple | `UuidsFaltantesTest`, `GuardaEsquemaTest` |
| T6 suite focalizada | cumple | 57 passed (189 assertions) |
| T7 dependencias jerárquicas | cumple (con C1) | `DependenciasJerarquiaTest`, trigger anticiclos/profundidad |
| T8 contactos, sedes y horarios | cumple | `ContactosSedesTest` |
| T9 importador DANE | cumple | `DivipolaImportarTest` (33/1.122) |
| T10 API, contrato y sitio | cumple (con W3) | `CatalogoPublicoTest`, `DerivaDelContratoTest`, Redocly válido |
| T11 panel de catálogos y entidad | **parcial (C4)** | `vitest` 726 passed, pero `npm run build` falla |

## 7. Próxima acción recomendada

`apply` de correcciones (no `archive`) — en este orden:

1. **C1**: actualizar `TramiteRepository` (y la migración/prueba `reclasificar_temas_y_asignar_dependencias`) a `ent.dependencia` o crear vista `public.dependencias`; re-ejecutar `php artisan test` hasta verde.
2. **C2/C3**: `./vendor/bin/pint` sobre `routes/api.php` y resolver los 25 errores de PHPStan (tipos de `rules()`, propiedades de `DependenciaResource`, nullsafe de `ConsolidarFase1`, tipado de pruebas), sin baselines.
3. **C4**: eliminar los tres imports de tipo sin usar en `CatalogosView.vue`; verificar con `npm run build`.
4. **W1/W2/W3**: frase de auditoría `retirado`, mock de `EntidadServiceTest`, lista de `LimiteLecturasPublicasTest`.
5. Re-ejecutar la evidencia completa (suite backend completa, Pint, PHPStan, panel build+vitest, Redocly) y volver a `verify`.
6. Cerrar **T12** (retiro de JSON en F4/F7, `entidad_id NOT NULL` en migración de datos de staging) y **T13** (staging + acta) antes de `archive`.


## 9. Cierre técnico (2026-11-30)

- **CI del PR #787 en verde**: run `46530248862` — Backend, Contrato, Credenciales, Dependencias,
  Panel, Pila, Sitio y Puerta visual **pass** (backend: Pint, PHPStan nivel 8 y suite completa).
- **PR #787 fusionado a `develop`** (merge commit `031d8a6`).
- Suite completa del backend ejecutada en CI: 18 fallos detectados y corregidos (referencias a
  `dependencias`, textos de auditoría y lista de límites de lecturas públicas); la corrida final
  quedó en verde.
- Pendiente para `archive`: despliegue y verificación en **staging** (T13) y firma del acta.


## 10. Staging verificado (2026-11-30)

Despliegue `46533941050` (rama `staging`, commit del merge `develop`): «Desplegar en pruebas» en
verde. Comprobación en línea:

| Comprobación | Resultado |
|---|---|
| `GET /api/v1/entidad` | 200; `contactos` 5, `sedes` 1, `dependencias` 13 |
| `GET /api/v1/dependencias` | 200; 13 elementos |
| `GET /api/v1/sedes` | 200; 1 sede con horarios |
| `GET /api/v1/contactos` | 200; 5 contactos con su tipo |
| `/atencion` | 200; dirección y teléfonos de la API |
| `/accesibilidad` | 200; nombre, NIT y correo de la API |
| `/realizar-una-peticion` | 200; dependencias del API (Hacienda, Movilidad, Planeación…) |

Con esto **T13 queda cumplido** y el cambio puede archivarse.


## 11. CRUD completo y publicación en el sitio (2026-12-01)

Comprobación en staging del panel y del sitio, y correcciones derivadas:

| Pantalla / ruta | Qué se comprobó |
|---|---|
| `/admin/configuracion/entidad/entes` | Alta, edición y retiro de entes adscritos; la raíz es única y no se puede duplicar. |
| `/admin/configuracion/catalogos/dependencias` | Entidad y dependencia padre por selector (hijas filtradas por entidad), funciones y responsable. |
| `/admin/configuracion/catalogos/contactos` | Tipo de contacto, sede y dependencia por selector. |
| `/admin/configuracion/catalogos/sedes` | Departamento/municipio por selector y editor de horarios. |
| `/dependencias` | Estructura orgánica con funciones, responsables y canales de contacto. |
| `/sedes` | Dirección, territorio, horarios y contactos por sede. |

Correcciones de causa raíz encontradas al probarlo:

- La secuencia de `ent.entidad` quedaba por detrás tras sembrar la raíz con id 1
  (`updateOrCreate(['id' => 1])`), así que el primer alta del panel chocaba con la
  clave primaria. Se alinea en `EntidadSeeder` con `setval`.
- La regla `nullable` de Laravel saltaba la validación de la raíz única en
  `entidad_padre_id: null`; se sustituyó por una regla que sí evalúa el nulo.
- El binding de `/panel/entidades/{entidad}` usaba `uuid` por el `getRouteKeyName`
  del modelo; se fijó `{entidad:id}` para el panel.
- `retirado_en` no estaba casteado a fecha y el recurso llamaba a
  `toIso8601String()` sobre una cadena.

Pruebas: `PanelEntidadesTest` (7) y el caso de horarios de sede en
`CatalogosPanelTest`; panel 726, sitio 1.083, CI del PR #795 en verde.


## 12. Verificación en staging del CRUD y las páginas públicas (2026-12-01)

Despliegue `46544911625` («Desplegar en pruebas» en verde). Comprobación en línea con sesión
real del panel:

| Comprobación | Resultado |
|---|---|
| Pantalla `/admin/configuracion/entidad/entes` | Renderiza; raíz visible; alta de ente adscrito con padre por selector (201) |
| `/admin/configuracion/catalogos/dependencias` | Dos selectores (entidad y dependencia padre); alta de hija bajo una dependencia existente (201) |
| `/admin/configuracion/catalogos/contactos` | Tres selectores (tipo, sede, dependencia); alta y retiro correctos (201/200) |
| `/admin/configuracion/catalogos/sedes` | Tres selectores (entidad, departamento, municipio) y editor de horarios; alta con una franja (201), retiro (200) |
| `/api/v1/panel/catalogos/referencias` | 200 con `entidades`, `dependencias`, `tipos_contacto`, `sedes`, `departamentos`, `municipios` |
| `/dependencias` | 200; publica la estructura con funciones y responsables |
| `/sedes` | 200; publica direcciones, territorio, horarios y contactos |
| `/atencion` | 200; enlaza al directorio de dependencias y a la lista de sedes |

Los registros de prueba se retiraron al terminar; no queda contenido de verificación publicado.


## 13. CRUD del panel con la experiencia de `/admin/tramites` (2026-12-01)

A petición de José, las pantallas de entidades adscritas y de los catálogos de la Fase 1
adoptan el patrón visual y de interacción del CRUD de trámites, y se apoyan en los mismos
componentes base:

| Pieza | Componente / patrón |
|---|---|
| Tabla con búsqueda, orden y paginación | `DataTable` (`ColumnDef` de TanStack), como trámites y noticias |
| Botones y enlaces de acción | `BaseButton` y `RouterLink` con las clases de la guía |
| Estados | `BaseBadge` (raíz/ente, principal, nivel) |
| Formularios | `FormField` y `SelectField`, tarjetas por bloque y barra de acciones fija |
| Confirmación de retiro | `ConfirmModal` con motivo |
| Listas vacías | `EmptyState` |
| Avisos de resultado | aviso al volver al listado (`dejarAviso`/`tomarAviso`) |

Se cumplen las preferencias aplicables al frontend: P-043 (`<script setup>`, sin Options
API), P-044 (TypeScript estricto, sin `any`), P-046 (stack fijo Vue 3/Vite/Pinia/TanStack),
P-056 (componentes y funciones con una sola responsabilidad) y la paleta del panel
(`gov-blue`/`slate`, la misma del CRUD de referencia), con diseño responsive (rejillas
`sm`/`md`, tablas desplazables y acciones fijas al pie).

La convención queda establecida: **todo CRUD nuevo del panel se construye con la lista en
`DataTable` y el alta/edición en vista propia**, reutilizando los componentes base.
