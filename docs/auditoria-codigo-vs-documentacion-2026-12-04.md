# Auditoría del código frente a la documentación: revisión integral

Fecha: 2026-12-04. Código: `develop` (merge de #915, `a6dca51`). Staging: `https://staging.santamarta.gov.co`.
Documentos: `elicitacion-deepseek/` (README, 11, 12, 15 con sus 11 módulos, 16, `01_Matriz`, PDF y matriz Ley 1712 2026)
y `docs/Sección 6 · Implementación paso a paso.md`.

Todo lo afirmado se midió hoy sobre el código, sobre staging o sobre los archivos. Lo que no se pudo medir figura como
**no verificable**; no se infiere. Este informe sustituye a la versión por módulos del mismo día.

## 1. Análisis previo

### 1.1 Accesibilidad de los artefactos

| Artefacto | Estado | Nota |
|---|---|---|
| Plan `Sección 6 · Implementación paso a paso.md` | Accesible | 444 líneas; sección de seguimiento añadida el 2026-12-03 |
| `docs/sdd` | Accesible | 3 cambios archivados: F1, F2, F3 |
| Matriz Ley 1712 2026 (`.xlsx`) | Accesible | En `elicitacion-deepseek/`; 268 filas con ítem; columnas SI/NO/N/A vacías en el original |
| `15_Diseno_Frontend` | Accesible | 15 archivos |
| Tres PDF (accesibilidad, Kit UI 9.2, usabilidad) | Accesibles | Texto extraído con `pdftotext` (1.700, 7.358 y 4.492 líneas) |
| `monteria.gov.co` | Accesible | HTTP 200 el 2026-12-04 |
| `gentle-sdd-verify` | **Accesible como skill, con limitación** | Es un skill (`~/.agents/skills/gentle-sdd-verify`) que remite a `~/.config/opencode/skills/sdd-verify`. La versión instalada de `gentle-ai` (5.1.0) **no tiene** los subcomandos `sdd-status` ni `sdd-verify-validate` que el skill exige para persistir el informe. La verificación se ejecutó inline y **sin persistir** (§9) |

Corrección de una afirmación previa mía: dije que `gentle-sdd-verify` no tenía ejecutable y lo di por bloqueado sin buscar el
skill. Era un error; el bloqueo real es solo la falta de esos dos subcomandos.

### 1.2 Límites

- No hay lector de pantalla real (NVDA o VoiceOver) en el entorno: queda **no verificable**.
- No se pidió ni se hizo prueba de carga, pentest ni SAST/DAST.
- Los criterios de la matriz que dependen de datos reales de la Entidad no se pueden cerrar con código.

## 2. Tabla de hallazgos

Formato: ID · tipo · severidad · ubicación · evidencia · impacto · corrección · verificación · estado.

| ID | Tipo | Sev. | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| LEY-01 | ley-1712 | alta | Matriz 2026, 268 filas | 17 cumple, 57 parcial, **187 no cumple**, 7 no verificable (detalle en `docs/auditoria-ley-1712-fila-por-fila-2026-12-04.md`) | Cumplimiento operativo muy lejos del 100 % que declara el paquete | Construir módulos 2-4 y 6-10 | Repetir el barrido de la matriz | propuesto |
| LEY-02 | ley-1712 | alta | `/transparencia/transparencia-seccion-1…10` | 10 de los 14 enlaces de `/transparencia` responden 200 con página sin contenido (medido con `curl`) | Ciudadano llega a páginas vacías | Portadas por módulo o ocultar hasta tener contenido (X-01 del diseño) | `curl` por enlace | propuesto |
| LEY-03 | ley-1712 | media | Filas 47-56 y 74 | Mecanismo completo (`per.*`, API `/servidores` 34, `/hojas-vida` 2, panel y ficha); en staging solo hay 3 personas ficticias | Cumple el mecanismo, no el contenido | La Entidad carga datos reales (F3) | Revisar la ficha tras la carga | bloqueado (Entidad) |
| LEY-04 | ley-1712 | media | Filas 38, 40 | `/entidad` devuelve `mision` y `vision` vacías; la descripción textual del organigrama (H-04) existe sin contenido | Ítems 1.1.a y 1.2.a incompletos | La Entidad carga los textos | `GET /entidad` | bloqueado (Entidad) |
| AD-01 | documentación | media | `README.md:7-8` | Dice «la aplicación todavía no existe»; hay backend, panel y sitio con CI y staging (colisión D-01 del plan 16) | Informa mal a quien llega | Actualizar el estado | Leer el README | propuesto |
| AD-02 | consistencia | media | `contract/openapi.yaml` | `x-status: pending` en `/entidad`, `/identidad/top-bar`, `/identidad/footer`, `/panel/login`, `/panel/logout`, `/panel/perfil`, que existen (`routes/api.php:73,168,172,269,272,273`; staging 200) | El contrato subestima lo construido | Pasarlos a `implemented` | `grep x-status` | propuesto |
| AD-03 | consistencia | media | `/panel/mfa` | Pendiente en el contrato y sin ruta en `routes/api.php`; el panel tiene la vista `/acceso/mfa` | Vista sin respaldo | Decidir: implementar o retirar | `grep mfa routes/api.php` | propuesto |
| AD-04 | requisito | alta | `/transparencia/subsecciones`, `/documentos`, `/documentos/{slug}`, `/buscar`, `/directorio`, `/calendario-tributario`, `/panel/transparencia/documentos` | 19 endpoints con `x-status: pending`; staging responde 404 | Sin API para 9 de los 10 módulos | Construir el dominio de documentos de transparencia | `curl` | propuesto |
| AD-05 | arquitectura | alta | `backend/database/migrations` | Decisión D-10 del plan 16 sin tomar; el código es híbrido: esquemas `ent`, `per`, `pqrsd`, `ref` más tablas planas en `public` (opción C, no recomendada) | Cada módulo nuevo agranda la deuda | Decidir A, B o C por escrito | ADR | propuesto |
| AD-06 | requisito | alta | Modelo de datos | Objetivo: 313 tablas en 24 esquemas. Código: 59 con `Schema::create` en 4 esquemas más `public`; 0 tablas `cms.` | Distancia al modelo | Depende de AD-05 | `grep Schema::create` | propuesto |
| AD-07 | consistencia | baja | `sitio/app/config/sitemap.ts:86-104` | `PUBLICADAS.transparencia = false`, pero las páginas de información de la entidad responden con contenido | Mapa y menú omiten páginas ya publicadas | Alinear la bandera | Leer el mapa del sitio | propuesto |
| QA-01 | accesibilidad | media | `/admin/auditoria`, `DataTable.vue` | axe `scrollable-region-focusable`: el contenedor con desplazamiento no recibía foco. Guía de accesibilidad, «1. Teclado accesible», 1.1; WCAG 2.1.1 | Con teclado no se llega a las columnas ocultas | `role=region`, `tabindex=0`, `aria-label` | axe sobre staging tras el despliegue | **corregido y verificado en staging** (0 violaciones; región con `aria-label` «Registro de auditoría») |
| QA-02 | accesibilidad | media | `/admin/configuracion/politicas`, `PoliticasListaView.vue` | axe `label-content-name-mismatch` ×5: nombre «Ver el PDF de …» no contiene el texto visible «Ver PDF». WCAG 2.5.3; la guía no lo cita, se cita WCAG. Usabilidad, 5.4 «Enlaces bien formulados» | Quien dicta «Ver PDF» no activa el enlace | Etiqueta «Ver PDF de «…»» | axe sobre staging | **corregido y verificado en staging** (0 violaciones en `/admin/configuracion/politicas`) |
| QA-03 | accesibilidad | media | Sitio y panel | Sin prueba con lector de pantalla real (plan 4.1) | Riesgo no medido | Prueba con NVDA o VoiceOver | Informe de la prueba | no verificable |
| CC-01 | clean-code / solid | media | `sitio/app/pages/realizar-una-peticion.vue` | 2.034 líneas; el `<script>` ocupa 675 | SRP: formulario, validación, anexos y envío en un solo archivo; difícil de probar | Extraer composables y subcomponentes | Misma suite de sitio en verde | propuesto |
| CC-02 | clean-code | baja | `backend/app` (30 `catch` de `Exception`/`Throwable`) | Concentrados en `ArchivoController` (5), `PqrsdService` (4), `IdentidadController` (3), `EntidadController` (3), `VigilarRedis` (3). Varios son comandos de vigilancia donde atrapar todo es intencional | La regla pide excepciones específicas | Revisar caso por caso; documentar los intencionales | `grep` | propuesto |
| CC-03 | clean-code | baja | `backend/app/Models/Traits/HasUuids.php:26` | Único `empty()` de `app/` | Va contra la regla de tipos estrictos | `$model->uuid === null \|\| $model->uuid === ''` | `grep` | propuesto |
| CC-04 | clean-code | baja | `panel` (ESLint) | 15 avisos con `--max-warnings=15`: el límite está agotado | Próximo aviso rompe el CI | Corregir los `vue/require-prop-types` | `npx eslint .` | propuesto |
| CC-05 | solid | baja | `backend/app/Models/Tramite.php` (422 líneas), `Politica.php` (357) | Únicos modelos grandes de `app/`; mezclan reglas con persistencia | SRP | Extraer reglas a servicios si crecen | `wc -l` | propuesto |
| SDD-01 | sdd-verify | media | `gentle-ai` 5.1.0 | Sin `sdd-status` ni `sdd-verify-validate` (`gentle-ai help`) | No se puede validar ni persistir el informe de verificación | Actualizar `gentle-ai` | `gentle-ai help` | bloqueado (herramienta) |
| PLAN-01 | plan-seccion-6 | alta | Pasos 4.3, 5.1, 5.3, 1.6, S4, S5, 6.1, 6.2 | Sin SAST/DAST, sin cobertura medida, sin carga, certificado no EV, sin panel de autogestión, sin pagos, sin piloto ni go-live | Plan lejos de cerrarse | Ver §7 | Seguimiento del plan | propuesto |
| PK-01 | documentación | alta | `14_CMS_Laravel/pruebas_cms.md`, `07_Infraestructura/ci_cd.md` | El paquete tiene 0 `*Test.php` y 0 `.github`; ambos documentos describen pruebas y CI como si existieran | Se lee como ejecutado lo que es diseño | Marcar «diseño, no construido en el paquete» | `find` | propuesto |
| PK-02 | consistencia | alta | `14_CMS_Laravel/api_cms_openapi.yaml` | 15 rutas `/cms/*`, 0 `/site/`; el contrato público las exige | El sitio no se puede construir contra el contrato | Añadir `/site/*` o marcar como propuesta | `grep -c /site/` | propuesto |
| PK-03 | documentación | media | `00_README.md:99` | «tablas 312»; `02_tables.sql` tiene 313 | Cifra errónea | Corregir a 313 | `grep -c "^CREATE TABLE"` | propuesto |
| PK-04 | documentación | media | `00_README.md:73` | «8 ADR»; hay 9 | Cifra errónea | Corregir a 9 | `ls 06_Arquitectura/adr` | propuesto |
| PK-05 | prueba | alta | `validate.sh:145-147` | Compara `a` y `b` con `2>/dev/null`; si ambas consultas fallan, `"" = ""` y marca `ok` | Falso positivo de paridad | Fallar si alguna está vacía | Ejecutar sin base | propuesto |
| PK-06 | consistencia | media | `00_README.md:47` | Declara 134 aserciones; mi conteo del patrón `SELECT pg_temp.` da 58 + 27 + 45 = 130 | Cifra de aceptación indeterminada | Ejecutar y unificar | Ejecutar las suites SQL | no verificable |
| BEN-01 | QA-UI | baja | `monteria.gov.co` | 0 etiquetas `<main>` y 1 `<nav>`; staging tiene 1 `<main>` y 2 `<nav>` | El benchmark no es referencia de accesibilidad estructural | Usarlo solo para estructura de contenido | `curl` y `grep` | informativo |

Hallazgos del paquete (PK-xx) comprobados contra los archivos; los del informe aportado por el usuario que no pude comprobar
(C-05, C-08, C-09, C-11, C-14 a C-20) quedan **no verificables**.

## 3. Correcciones aplicadas o propuestas

| Corrección | Estado | Evidencia |
|---|---|---|
| QA-01 y QA-02 (panel) | **Aplicadas**, fusionadas en #915 y promovidas en #916 | `panel/tests/axe-tabla-y-etiquetas.test.ts`; panel 857 pruebas, `vue-tsc` y eslint sin errores |
| Siembra de datos de prueba en staging | **Aplicada**, #913 y #914 | 3 personas ficticias visibles en staging; producción no siembra |
| Resto de la tabla del §2 | Propuestas, sin cambios de código | — |

## 4. Matriz de trazabilidad

| Requisito | Diseño | Código | Prueba | Infraestructura | Ley 1712 (fila) | Paso del plan |
|---|---|---|---|---|---|---|
| Directorio de servidores 1.5 | `diseño-01` §1.5 | `per.*`, `/servidores`, `directorio-servidores/*` | `ServidorPublicoTest`, `PanelServidorTest`, `ServidoresDePruebaSeederTest` | Siembra solo en staging | 47-56 (parcial) | S6 (parcial) |
| Hojas de vida 1.14 | `diseño-01` §1.14 | `per.hoja_vida_publicada`, `/hojas-vida` | `HojaVidaPublicaTest` | — | 74 (parcial) | S6 |
| Organigrama | `diseño-01` §1.2 | `/dependencias/{uuid}/organigrama`, página | `DependenciaFichaPublicaTest`, `organigrama-descripcion.test.ts` | — | 40 (parcial) | 2.5 |
| Trámites | `diseño-05` | `tramite*`, `/tramites` | pruebas de trámites | — | 135-139, 248 (cumple) | S2, S3 |
| PQRSD | `diseño-11` | `pqrsd.*`, `POST /pqrsd` | `PqrsdService` y pruebas | — | 64, 251-272 (parcial) | S3 (parcial) |
| Políticas | `diseño-11` | `politicas`, `/politicas` | `PanelPoliticaTest` | Caché de Nginx (ADR 0010) | 30-33 (cumple) | 4.5 |
| Accesibilidad | `diseño-00` §6 | `PanelAccesibilidad.vue`, anillos de foco | `anillo-de-foco.test.ts`, axe | CI «Puerta visual» | 6-14 (mixto) | 2.4, 2.7, 4.1, 4.2 |
| Normativa, contratación, planeación, participa, datos abiertos, tributaria | `diseño-02` a `diseño-10` | **No construido** | — | — | 75-88, 89-134, 140-246 (no cumple) | Fases F9-F13 del plan 16 |

## 5. Matriz de consistencia y colisiones

| Se compara | Colisión | Resolución |
|---|---|---|
| Diseño 1.5 vs ficha en staging | Ninguna: los 10 campos 1.5.1-1.5.10 están; «Actual» para experiencia sin fin; valor con formato `es-CO` («$ 12.000.000») | — |
| Plan 16 (línea base 2026-11-30) vs código | Cifras vencidas: migraciones 39→62, modelos 22→45, rutas OpenAPI 54→92, páginas 22→34, pruebas 111/48/49→145/62/62 | Actualizar el plan 16 |
| Contrato vs código | AD-02, AD-03, AD-04 | Ver §2 |
| Paquete vs aplicación | 313 tablas / 24 esquemas vs 59 / 4 + `public`; 0 tablas `cms.` | Decisión D-10 (AD-05) |
| Plan Sección 6 vs staging | PLAN-01 | Ver §7 |
| `monteria.gov.co` vs sede | Montería: 61 ítems de transparencia con páginas hoja; sede: 4 páginas con contenido de 14 enlaces | Construir contenido |

## 6. Informe QA-UI

**Medido hoy con axe (WCAG 2.0, 2.1 y 2.2, A y AA):**

| Alcance | Resultado |
|---|---|
| Sitio: 45 páginas recorridas desde la portada (crawl) | **0 violaciones** |
| Fichas y directorio de staging (4 páginas) | **0 violaciones** |
| Panel autenticado: 23 rutas de listado y creación | 21 sin violaciones; 2 con una cada una (QA-01, QA-02). Tras el despliegue de #916 se repitió axe en esas dos rutas: **0 violaciones** |

- **Fidelidad al diseño:** la ficha 1.5 coincide con `diseño-01` (§5 de esta auditoría). Los tokens y hex del Kit UI 9.2 se midieron del PDF el 2026-12-01 (memoria #179).
- **Guía de accesibilidad:** «1. Teclado accesible» (1.1) respalda QA-01. El criterio 2.5.3 no aparece en la guía; se cita WCAG.
- **Guía de usabilidad:** 5.4 «Enlaces bien formulados» respalda QA-02.
- **No cubierto:** tamaño táctil ≥ 44 px, orden de tabulación completo, zoom al 200 %, lector de pantalla (QA-03).
- **Benchmark:** BEN-01. Montería sirve para estructura de contenido, no como referencia técnica de accesibilidad.

## 7. Plan de la Sección 6: brechas

Fuente: el seguimiento del 2026-12-03 al final del plan, revalidado con las mediciones de hoy.

| Paso | Estado | Brecha |
|---|---|---|
| 4.3 SAST/DAST | ❌ | No hay en `.github/workflows` |
| 5.1 Cobertura ≥ 70 % | ❌ | `coverage: none` en CI; las pruebas pasan, la cobertura no se mide |
| 5.3 Carga ≥ 500 usuarios | ❌ | Sin herramienta ni informe |
| 1.6 Certificado EV | ❌ | El de staging es validación de dominio |
| S4 Panel de autogestión, S5 Pagos PSE | ❌ | No construidos |
| 6.1 Piloto, 6.2 Go-live | ❌ | El trabajo de producción del despliegue se omite |
| 2.7, 4.1, 4.2 Accesibilidad | 🟡 | Hoy axe cubre 45 páginas del sitio y 23 rutas del panel; falta lector de pantalla real |
| Actas, acuerdos y entregables de la organización (0.2 a 0.5, 1.1 a 1.3, 4.4, 4.6, 5.2, 5.4, 6.3 a 6.5) | ❓ | Los aporta la Entidad |

## 8. Clean Code y SOLID

Mediciones: `wc -l`, `grep` y ESLint (CC-01 a CC-05 del §2). Lo que sí cumple: 0 `@ts-ignore`, 0 `any` en `panel/src` y
`sitio/app`, 0 `catch` vacíos en PHP, 1 solo `TODO`/`FIXME` en el backend, 1 clase PHP mayor de 400 líneas, `phpstan`
nivel 8 y `pint` en verde en CI.

## 9. Resultados de `gentle-sdd-verify`

Ejecutada **inline** siguiendo `~/.config/opencode/skills/sdd-verify/SKILL.md`. No se persistió: la versión instalada de
`gentle-ai` (5.1.0) no trae `sdd-verify-validate`, y el skill ordena cero escrituras si el validador no está (SDD-01).
No hay cambio SDD activo (F1, F2 y F3 están archivados), así que se verificó **F3 · `f3-usuarios-servidores`**, el último cerrado.

**Comandos.** `php artisan test --log-junit=...` (backend completo, PHP 8.5.13, PostgreSQL local `sede_pruebas`);
`npx vitest run`, `npx vue-tsc -b` y `npx eslint .` en `panel/`; CI de #915 (8 trabajos en verde, incluida «Puerta visual»).

### Verification Report — `f3-usuarios-servidores`

**Modo:** inline, sin persistencia. **Artefactos leídos:** `proposal.md`, `specs.md`, `design.md` (existencia), `tasks.md`, `verify-report.md` previo.

**Completitud:** 12 de 12 tareas (T1 a T12) marcadas `[x]`. Ninguna pendiente.

**Ejecución real:** backend **1.368 pruebas, 7.825 aserciones, 0 errores, 0 fallos, 5 omitidas** (salida 0).
Panel: 857 pruebas, `vue-tsc` y eslint (0 errores, 15 avisos) sin fallos.

| Clase de prueba (JUnit) | Pruebas | Aserciones | Fallos |
|---|---|---|---|
| `PerEsquemaTest` | 5 | 13 | 0 |
| `PerPrivilegiosTest` | 4 | 15 | 0 |
| `PanelServidorTest` | 3 | 17 | 0 |
| `PanelEscalaTest` | 3 | 10 | 0 |
| `ServidorPublicoTest` | 7 | 36 | 0 |
| `HojaVidaPublicaTest` | 1 | 4 | 0 |
| `ContratoServidorTest` | 2 | 36 | 0 |
| `DerivaDelContratoTest` | 3 | 5 | 0 |
| `ServidoresDePruebaSeederTest` | 16 | 41 | 0 |

**Matriz de cumplimiento de escenarios (`specs.md`).** Los encabezados de `specs.md` no usan el formato `### Requirement:` /
`#### Scenario:` que cuenta el motor nativo, así que no hay totales nativos que declarar.

| Escenario | Prueba que lo cubre (pasó) | Estado |
|---|---|---|
| E1 vínculo usuario/persona único | `PerEsquemaTest::test_user_persona_es_unico_y_dependencia_tiene_un_solo_responsable_activo` | COMPLIANT |
| E2 privacidad: documento y PEP no salen | `test_la_vista_publica_no_expone_documento_ni_pep`; `PerPrivilegiosTest::test_el_rol_de_lectura_no_lee_ninguna_tabla_de_per`; `ServidorPublicoTest::test_el_directorio_solo_devuelve_datos_publicos_y_paginados` | COMPLIANT |
| E3 escala formateada en COP en la ficha | `ServidorPublicoTest` crea y asigna la escala; **no verifiqué que alguna aserción compruebe el formato COP** | PARCIAL (WARNING) |
| E4 directorio paginado, retirados fuera | `ServidorPublicoTest::test_la_segunda_pagina_trae_diez_y_el_total_correcto_sin_los_retirados` | COMPLIANT |
| E5 responsable único | `PerEsquemaTest::test_el_responsable_activo_es_unico_pero_el_retirado_libera_el_cupo` | COMPLIANT |
| E6 hojas de vida vigentes | `HojaVidaPublicaTest::test_solo_publica_hojas_vigentes_y_no_expone_documento` | COMPLIANT |

**Corrección:** RF-F3-01 a RF-F3-10 tienen mecanismo en código y en staging (ficha de «Persona de prueba 01» y «02» vista en el navegador:
formación, experiencia con «Actual», contrato con «$ 12.000.000»). RF-F3-10 (auditoría de altas y retiros): no se verificó con una prueba propia en esta pasada.

**Coherencia con el diseño:** **no evaluada** en esta pasada (no se contrastó `design.md` decisión por decisión); se registra como dimensión omitida.

**Incidencias.**
- CRITICAL: ninguna.
- WARNING: E3 sin aserción de formato COP comprobada; coherencia con el diseño no evaluada; `specs.md` sin el formato de encabezados nativo; informe no validado ni persistido (SDD-01).
- SUGGESTION: añadir una aserción del formato COP en la ficha y una prueba de auditoría para RF-F3-10.

**Veredicto: PASS WITH WARNINGS.**

## 10. Pruebas y verificación

| Comprobación | Comando | Resultado |
|---|---|---|
| Backend completo | `php artisan test --log-junit=...` | 1.368 pruebas, 7.825 aserciones, 0 fallos, 5 omitidas |
| Panel | `npx vitest run`, `npx vue-tsc -b`, `npx eslint .` | 857 pruebas ok; sin errores de tipos; 0 errores y 15 avisos |
| CI de #915 y #916 | `gh pr checks` | Backend, Contrato, Credenciales, Dependencias, Panel, Pila, Puerta visual y Sitio en verde |
| axe sitio | Playwright + `@axe-core/playwright` 4.14.1, reglas WCAG 2.0/2.1/2.2 A y AA | 45 páginas, 0 violaciones |
| axe panel | `axe-core` local cargado en la página, 23 rutas | 2 violaciones; tras #916, 0 en esas dos rutas |
| Matriz Ley 1712 | Script sobre el `.xlsx` y 15 mediciones en staging | 268 filas clasificadas |
| Endpoints de staging | `curl` | `/transparencia/*` 404; `POST /pqrsd` 422 sin cuerpo; `/servidores` 34, `/tramites` 123, `/noticias` 13 |

No se ejecutaron: pruebas del sitio (Vitest, `nuxt prepare`), suites SQL del paquete (sin base del paquete), lector de pantalla.

## 11. Riesgos residuales y pendientes

| Riesgo | Responsable | Condición de cierre |
|---|---|---|
| Datos reales de F3, misión y visión, textos del organigrama | Entidad | Carga completada y ficha revisada |
| Decisión D-10 sin tomar | José | ADR firmado |
| Sin lector de pantalla real | QA | Informe de prueba con NVDA o VoiceOver |
| Sin SAST, DAST, carga ni cobertura | Equipo | Pasos 4.3, 5.1, 5.3 con informe |
| `gentle-ai` sin `sdd-verify-validate` | Quien administre la herramienta | Actualizar y volver a validar el informe |
| Contrato con `x-status` vencido | Equipo | AD-02 a AD-04 resueltos |

## 12. Checklist de aceptación final

- [x] Artefactos verificados como accesibles (§1.1)
- [x] Matriz Ley 1712 recorrida ítem por ítem (268 filas)
- [x] Hallazgos con evidencia y estado
- [x] axe en sitio (45 páginas) y panel (23 rutas)
- [x] Clean Code y SOLID medidos
- [x] `gentle-sdd-verify` ejecutado inline sobre F3: PASS WITH WARNINGS
- [ ] Informe de `gentle-sdd-verify` validado y persistido (SDD-01)
- [x] axe repetido sobre el panel desplegado tras #916 (0 violaciones en las 2 rutas)
- [ ] Prueba con lector de pantalla real
- [ ] Datos reales de F3 cargados

## 13. Preguntas abiertas

1. ¿Se toma la decisión D-10 (convergencia al modelo de 24 esquemas) antes de construir los módulos 2-4 y 6-10?
2. ¿Quién actualiza `gentle-ai` para disponer de `sdd-verify-validate`?
3. ¿Qué cambio SDD debe verificarse como «activo»? Hoy no hay ninguno: F1, F2 y F3 están archivados.
