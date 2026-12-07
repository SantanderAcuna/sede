# Verificación independiente de F3 — completitud y despliegue

**Fecha:** 2026-12-02
**Método:** `gentle-sdd-verify` (sin subagente nativo; ejecutado inline sobre `docs/sdd/` como almacén declarado).
**Cambio:** `f3-usuarios-servidores`.
**Veredicto final:** **PASS con observaciones** para el alcance de F3 (1.5 y 1.14). El diseño
`15_Diseno_Frontend` completo **no** es alcance de F3: sus módulos 1.1-1.4, 1.6-1.14, 2-11
pertenecen a F4-F7.

## 1. Artefactos revisados

- `docs/sdd/specs/f3-usuarios-servidores.md`
- `docs/sdd/archive/2026-12-02-f3-usuarios-servidores/{specs,design,tasks,verify-report,archive-report}.md`
- `docs/sdd/auditorias/2026-12-02-f3-completitud-*.md` (este informe)
- `/home/sacunapolo/Documentos/AUDITORIA/elicitacion-deepseek/15_Diseno_Frontend/diseño-01-informacion-entidad.md` §3 y §5.5/§5.14
- Código de backend, panel y sitio de F3; contrato OpenAPI; staging.

## 2. Criterios de aceptación de F3

| Criterio | Evidencia | Resultado |
|---|---|---|
| RF-F3-01 `users.persona_id` único | `PerEsquemaTest` | PASS |
| RF-F3-02 documento cifrado/hash, PII fuera de lo público | `PerEsquemaTest`, `ServidorPublicoTest` | PASS |
| RF-F3-03 vinculación completa | `PanelServidorTest` | PASS |
| RF-F3-04 escala administrable/asignable | `PanelEscalaTest` | PASS |
| RF-F3-05 formación/experiencia registradas **y publicadas** | `PanelServidorTest`, `ServidorPublicoTest::test_la_ficha_individual_publica_formacion_y_experiencia`, formulario del panel | PASS tras corrección |
| RF-F3-06 contrato objeto/valor/fechas | `ContratoServidorTest` | PASS |
| RF-F3-07 responsable único | `PerEsquemaTest` | PASS |
| RF-F3-08 directorio 1.5 paginado/filtrado | `ServidorPublicoTest`, filtros de sitio | PASS tras corrección |
| RF-F3-09 hojas de vida 1.14 | `HojaVidaPublicaTest` | PASS |
| RF-F3-10 auditoría de escrituras | `ContratoServidorTest`, `AuditoriaTextosTest` | PASS |

## 3. Hallazgos de esta verificación

| ID | Tipo | Severidad | Ubicación | Evidencia | Corrección | Estado |
|---|---|---|---|---|---|---|
| V-01 | requisito | alta | `per.v_servidor_publico`, `ServidorPublicoResource`, ficha del sitio | `RF-F3-05` exigía publicar formación y experiencia; la ficha no las devolvía ni las mostraba. | `ServidorPublicoController::show` consulta `per.formacion_academica` y `per.experiencia_laboral` publicadas; recursos, contrato, ficha y panel las muestran/editan. | corregido |
| V-02 | requisito/diseño | alta | `per.persona`, formulario del panel | El diseño 1.5.2 y el DDL objetivo incluyen país de nacimiento; el esquema de F3 solo tenía departamento y ciudad. | Migración `2026_12_04_000001_per_pais_nacimiento`, catálogo `ref.paises`, campo en panel/público. | corregido |
| V-03 | consistencia | media | `backend/routes/api.php` | El diseño 1.5/1.14 define `/api/v1/site/servidores` y `/api/v1/site/hojas-vida`; solo existían `/api/v1/servidores` y `/api/v1/hojas-vida`. | Alias públicos `/site/*` con la misma lista blanca, contrato y pruebas. | corregido |
| V-04 | requisito | media | directorio 1.5 del sitio | El diseño exige filtros por dependencia y tipo; el sitio solo buscaba por nombre. | Filtros de dependencia y tipo conectados a la API y a `tipo`. | corregido |
| V-05 | datos | alta | `ref.departamentos`, `ref.municipios` | Los selectores de departamento/ciudad del panel estaban vacíos: las tablas se crearon en F1 pero no se cargaron en staging (0 filas). | `SedeSeeder` ejecuta `divipola:importar` si el catálogo está vacío; el guion de despliegue también lo ejecuta. Staging importado: **33 departamentos / 1.122 municipios**; Magdalena → Santa Marta verificado. | corregido |
| V-06 | colisión | media | contrato `BannerPanelItem` → tipos generados | El código del panel usaba `imagen.aviso`, el contrato no lo declaraba y `vue-tsc` fallaba. | Esquema `imagen` corregido a `anyOf` objeto/null; `make tipos` regenerado. | corregido |
| V-07 | documentación | alta | `verify-report` de F3 archivado | El PASS anterior no cubría formación/experiencia públicas, país, `/site/*` ni catálogos DIVIPOLA; el archivo se hizo con una matriz incompleta. | Este informe corrige la verificación; el archivo de F3 se mantiene y se referencia este addendum. | corregido (documentación) |

## 4. Pruebas y evidencia

| Comprobación | Resultado |
|---|---|
| Backend F3 y catálogos | **48 pruebas / 362 aserciones** (incluye `SedeSeederTest`, `DivipolaImportarTest`, `ServidorPublicoTest`, `ContratoServidorTest`, `PanelServidorTest`) |
| PHPStan | sin errores |
| Pint | sin cambios pendientes |
| Panel | build 0; **53 archivos / 774 pruebas** |
| Sitio | typecheck sin errores; **52 archivos / 1.135 pruebas**, 14 omitidas |
| Contrato | Redocly válido; 29 avisos preexistentes |
| Staging | `/api/v1/site/servidores` 200; `/api/v1/site/hojas-vida` 200; formulario del panel con país/departamento/ciudad/formación/experiencia/contrato |
| Staging, catálogos | 33 departamentos y 1.122 municipios; Magdalena ofrece **31 ciudades**, incluida Santa Marta |
| Staging, directorio | filtros de dependencia (14 opciones) y tipo (4 opciones) visibles |

## 5. Observaciones y deuda

| ID | Observación | Seguimiento |
|---|---|---|
| O-01 | La matriz de navegadores del despliegue no se vigila en esta sesión, por indicación de José. | Verificación manual de endpoints y formularios. |
| O-02 | La UI de edición de contrato no tiene prueba de componente; el backend cubre alta/actualización/lectura/retiro. | Prueba E2E futura. |
| O-03 | H4: la migración `2026_12_03_000001_per...` conserva su fecha; la nueva migración se fecha después. | No renombrar sin ventana controlada. |
| O-04 | Los catálogos DIVIPOLA dependen de `database/data/divipola_2026.csv`; si falta, la siembra falla explícitamente. | El archivo está versionado y el comando valida 33/1.122. |

## 6. Veredicto

**PASS con observaciones** para el alcance F3. Los huecos RF-F3-05, lugar de nacimiento 1.5.2,
alias `/site/*`, filtros del directorio y datos DIVIPOLA quedaron corregidos y probados. La
verificación se completó con pruebas reales, contrato regenerado y staging verificado por
endpoints y formularios; no se declara completo el diseño 15 fuera de 1.5/1.14.
