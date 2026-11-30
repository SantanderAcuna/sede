# Verificación SDD — cambio `f1-entidad-dependencias` (T1-T11)

**Fecha:** 2026-11-30 · **Verificador:** Lead (gentle-sdd-verify)
**Almacén:** `docs/sdd/` (excepción del proyecto; `gentle-ai 5.1.0` no expone `sdd-status`).

## Veredicto

**PARCIAL — la porción T1-T11 PASA con correcciones aplicadas; el cambio no se archiva**
porque T12 (contracción de JSON, `entidad_id` NOT NULL y auditoría de catálogos) y T13
(staging + suite completa) siguen abiertas.

Correcciones de esta ronda:

1. **RF-F1-05 pasó de parcial a cumplido**: retiro lógico (`retirado_en` + `motivo_retiro`)
   para la entidad y para dependencias, contactos y sedes, con `DELETE`, permiso `*.eliminar`
   y pruebas.
2. **Especificación corregida**: RF-F1-02 (funciones por dependencia, no por entidad),
   RNF-F1-03 (el contrato sí se actualiza), E5 (`rollback --step=4`) y escenario nuevo E6.
3. **T8 corregido**: las redes del pie viven en el CMS (F7); en F1 solo se crea el catálogo
   `ref.redes_sociales`. Los `dominios_confianza` no existen en el modelo verificado.

## 1. Completitud de tareas

| # | Tarea | Estado |
|---|---|---|
| T1-T5 | Artefactos, entidad, catálogos, modelo, baseline | hechas |
| T6 | Suites focalizadas | hechas |
| T7 | Dependencias con jerarquía y anticiclos | hecha |
| T8 | Contactos, sedes, horarios y catálogo de redes | hecha |
| T9 | `divipola:importar` (33/1.122) | hecha |
| T10 | API, contrato, sitio y simulador en CI | hecha (ver aviso A3) |
| T11 | Panel de entidad y catálogos | hecha (ver aviso A4) |
| T12 | Contracción y auditoría | **en curso**: auditoría, validación, `ent.red_social`, `ent.dato_por_confirmar` y comando de consolidación con `NOT NULL`; falta retirar las columnas JSON en F4/F7 |
| T13 | Staging y acta | **abierta** |

## 2. Matriz de cumplimiento

| Ítem | Veredicto | Evidencia |
|---|---|---|
| RF-F1-01 raíz única y entes hijos | cumple | `EntidadesRaizTest` |
| RF-F1-02 misión/visión de la entidad y funciones por dependencia | cumple | columnas + API + panel + `ent.dependencia.funciones` |
| RF-F1-03 dependencias con entidad y padre | cumple | `DependenciasJerarquiaTest` |
| RF-F1-04 catálogo DANE 33/1.122 | cumple | ejecución real del importador |
| RF-F1-05 retiro lógico sin borrar | **cumple** | `DELETE /panel/entidad` y `/panel/catalogos/*`; pruebas de retiro y de permiso |
| E1 raíz única | cumple | violación de índice único |
| E2 jerarquía y RESTRICT | cumple | prueba padre con hijas |
| E3 DANE encadenado | cumple | FK y códigos únicos |
| E4 regresión de API | cumple | `EntidadTest`, `IdentidadDatosTest` |
| E5 reversibilidad | cumple | `rollback --step=4` restaura `public.entidads`/`public.dependencias` y elimina esquemas |
| E6 retiro lógico | cumple | pruebas `test_retiro_logico_de_un_catalogo`, `test_la_entidad_puede_retirarse_sin_borrarse` |
| RNF-F1-01/02 esquema y línea base | cumple | `GuardaEsquemaTest` |
| RNF-F1-03 contrato actualizado y validado | cumple | contrato v1.2.0 + DELETE; Redocly válido |
| RNF-F1-04 strict types y Pint | cumple | Pint 56 archivos PASS |

## 3. Evidencia ejecutada en esta verificación

| Comando | Resultado |
|---|---|
| Backend (entidad, catálogos, DANE, contrato, esquema, fechas, uuid, consolidación) | **44 passed (158 assertions)** |
| Panel completo (`vitest`) | **726 passed (49 archivos)** |
| `npm run type-check` del panel | limpio |
| `redocly lint contract/openapi.yaml` | válido (26 avisos preexistentes) |
| `pint --test` (archivos tocados) | PASS |
| `make tipos` | regenerado |
| `route:list` | 4 DELETE nuevos + 9 rutas de catálogos + entidad |
| `migrate:fresh` + `divipola:importar` + `rollback --step=4` (base desechable, ronda anterior) | OK: 33/1.122; reversibilidad comprobada |

## 4. Avisos (no bloqueantes; declarados)

- **A1** T12/T13 abiertas: el cambio no se archiva.
- **A2** P-055 (idioma de identificadores) y P-091 (`id` string) siguen requiriendo decisión de José;
  conflictos documentados en `docs/sdd/preferencias-cumplimiento.md`.
- **A3** Los metadatos de compartición, la cabecera y el encabezado del PDF siguen usando
  configuración del sitio, no la API. No formaban parte del encargo T10 (pie, atención,
  accesibilidad y formulario); quedan para T12, junto con la contracción de contenido.
- **A4 cerrado**: la ficha de entidad ya tiene el botón «Retirar entidad» conectado a
  `DELETE /panel/entidad` (API probada).
- **A5** Auditoría de cambios de catálogos y retiro lógico expuesto en el panel de entidad: T12.
- **A6** `nuxt typecheck` del sitio falla por `sanitize-html` ausente en `node_modules` (entorno previo).
- **A7** Deuda previa: `PUT /panel/banners/orden` contradice P-053 (no introducida aquí).

## 5. Pruebas durables (regresión)

- `backend/tests/Feature/Esquema/{EntidadesRaizTest,DependenciasJerarquiaTest,ContactosSedesTest,CatalogosTerritorialesTest}.php`
- `backend/tests/Feature/Consola/DivipolaImportarTest.php`
- `backend/tests/Feature/Api/V1/{CatalogoPublicoTest,CatalogosPanelTest}.php`
- `backend/tests/Feature/Contrato/DerivaDelContratoTest.php`
- `panel/tests/{catalogos-logica,entidad-logica,permisos,estructura-api}.test.ts`

## 6. Matriz por entrega (T1-T11)

| Entrega | Veredicto | Evidencia |
|---|---|---|
| T1 artefactos SDD | cumple | proposal, specs, design, tasks, apply-progress, ficha y este informe |
| T2 renombre y raíz única | cumple | migración 000001 + `EntidadesRaizTest` |
| T3 catálogos territoriales | cumple | migración + `CatalogosTerritorialesTest` |
| T4 modelo Entidad | cumple | `EntidadTest`/`IdentidadDatosTest` |
| T5 pruebas y línea base | cumple | `UuidsFaltantesTest`, `GuardaEsquemaTest` |
| T6 suites focalizadas | cumple | 58 pruebas backend en verde |
| T7 dependencias jerárquicas | cumple | `DependenciasJerarquiaTest` |
| T8 contactos, sedes y horarios | cumple | `ContactosSedesTest` |
| T9 importador DANE | cumple | 33/1.122 + `DivipolaImportarTest` |
| T10 API, contrato y sitio | cumple (alcance del encargo) | pruebas de catálogos públicos, contrato v1.2.0, simulador en CI, tipos |
| T11 panel de catálogos y entidad | cumple | 726 pruebas del panel, `type-check` limpio, botón de retiro de entidad |

## 7. Siguiente acción recomendada

`continue` → **T12**: retirar `redes`, `politicas` y `datos_por_confirmar`, `entidad_id` NOT NULL,
auditoría de catálogos, botón de retiro en la ficha de entidad y cierre de los puntos A3/A4.
Después T13 (staging + suite completa) y `archive`.
