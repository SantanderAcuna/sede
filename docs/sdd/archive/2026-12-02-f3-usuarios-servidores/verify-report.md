# Verify report — `f3-usuarios-servidores`

**Fecha:** 2026-12-02
**Alcance verificado:** F3 · usuarios y servidores públicos (esquema `per`, CRUD de panel, contratos, directorio 1.5 y hojas de vida 1.14).
**Rama:** `develop` con las correcciones fusionadas; staging `https://staging.santamarta.gov.co`.
**Veredicto original:** PASS — cambio archivable. **Enmendado el 2026-12-02: ver «Enmienda» al final; el PASS no cubría RF-F3-05 publicado, país de nacimiento, filtros ni DIVIPOLA.**

## 1. Artefactos y entorno

| Elemento | Detalle |
|---|---|
| Especificación canónica | `docs/sdd/specs/f3-usuarios-servidores.md` (sincronizada sin diferencias con `specs.md`) |
| Diseño | `design.md` |
| Tareas | T1–T12 cerradas |
| Backend | Laravel 13, PHP 8.5.13, PostgreSQL 18 |
| Panel | Vue 3 + Vite; Servidores, Escalas y Hojas de vida |
| Sitio | Nuxt 4 SSR; directorio 1.5, ficha y 1.14 |
| Contrato | `contract/openapi.yaml`; Redocly válido, 27 avisos preexistentes |
| Staging | `https://staging.santamarta.gov.co` |

## 2. Criterios de aceptación

| ID | Criterio | Evidencia | Resultado |
|---|---|---|---|
| AC-F3-01 | `users.persona_id` único | `PerEsquemaTest` | **PASS** |
| AC-F3-02 | Documento cifrado + hash, nunca público | `PerEsquemaTest`, `ServidorPublicoTest` | **PASS** |
| AC-F3-03 | Vinculación con dependencia, tipo, cargo y fechas | `PanelServidorTest` | **PASS** |
| AC-F3-04 | Escala salarial administrable y asignable | `PanelEscalaTest` | **PASS** |
| AC-F3-05 | Formación y experiencia en la ficha | `PanelServidorTest::test_obtiene_un_servidor_por_uuid_con_sus_listas_y_exige_permiso` | **PASS** |
| AC-F3-06 | Contrato: objeto, valor, inicio y fin | `ContratoServidorTest` | **PASS** |
| AC-F3-07 | Un responsable activo por dependencia | `PerEsquemaTest` | **PASS** |
| AC-F3-08 | Directorio público paginado y ficha por UUID | `ServidorPublicoTest` | **PASS** |
| AC-F3-09 | Hojas de vida 1.14 solo publicadas | `HojaVidaPublicaTest` | **PASS** |
| AC-F3-10 | Auditoría de altas, ediciones y retiros | `AuditoriaTextosTest`, `ContratoServidorTest` | **PASS** |

## 3. Pruebas ejecutadas

| Comando | Resultado |
|---|---|
| `php artisan test --filter='PanelServidorTest\|PanelEscalaTest\|PanelHojaVidaTest\|ContratoServidorTest\|DerivaDelContratoTest\|ServidorPublicoTest\|HojaVidaPublicaTest\|PerEsquemaTest\|GuardaEsquemaTest'` | **23 passed / 93 assertions** |
| `vendor/bin/phpstan analyse` | sin errores |
| `vendor/bin/pint` | sin cambios pendientes |
| `cd panel && npm run build` | código 0 |
| `cd panel && npx vitest run` | **52 archivos / 772 pruebas** |
| `cd sitio && npx nuxt typecheck` | sin errores |
| `cd sitio && npx vitest run` | **52 archivos / 1.135 pruebas**, 14 omitidas |
| Redocly 2.55.0 | válido; 27 avisos preexistentes |
| `make tipos` | código 0 |

## 4. Verificación en staging

| Comprobación | Resultado |
|---|---|
| `GET /api/v1/servidores` | **200**; colección paginada |
| `GET /api/v1/hojas-vida` | **200** |
| `GET /api/v1/panel/servidores/{uuid}/contrato` sin sesión | **401** (ruta existente y protegida) |
| `GET /api/v1/panel/escalas/1` sin sesión | **401** |
| `GET /api/v1/panel/hojas-vida/{uuid}` sin sesión | **401** |
| Despliegue staging #873 | «Desplegar en pruebas» completado |

## 5. Hallazgos de la revisión y cierre

| ID | Estado | Evidencia |
|---|---|---|
| H1 | retirado (falso positivo) | `npm ci --dry-run` con Node 24.21/npm 11.19 → `EXIT=0` |
| H2 | corregido | `GET /panel/servidores/{uuid}`; `PanelServidorTest` pasa |
| H3 | corregido | `GET /panel/escalas/{id}` y `/panel/hojas-vida/{uuid}`; pruebas de `show` pasan |
| H4 | documentado, no bloqueante | Regla de fechas para migraciones que dependan de `per`; no se renombra |
| H5 | corregido | Contrato CRUD y ficha pública; `ContratoServidorTest` pasa |
| H6 | sin acción | Transparencia fuera del sitemap por decisión coherente |
| H7 | corregido | Acción de auditoría `guardado` sustituida por `actualizado` |
| H8 | corregido | `ServidorPublicoResource` tolera filas sin contrato (`data_get`) |

## 6. Observaciones no bloqueantes

| ID | Observación | Seguimiento |
|---|---|---|
| O-01 | La UI de edición de contrato no tiene prueba de componente; el backend cubre actualización | Prueba E2E/componente futura |
| O-02 | Staging no tiene un contrato real cargado para captura visual | Carga de datos de prueba |
| O-03 | H4: migración `per` con fecha posterior a su creación | Regla documentada; renombrar exigiría ventana controlada |
| O-04 | La matriz de navegadores del despliegue no se vigila en esta sesión | Verificación manual de endpoints |

## 7. Reproducción

```bash
cd backend
php artisan test --filter='PanelServidorTest|PanelEscalaTest|PanelHojaVidaTest|ContratoServidorTest|DerivaDelContratoTest|ServidorPublicoTest|HojaVidaPublicaTest|PerEsquemaTest|GuardaEsquemaTest'
vendor/bin/phpstan analyse
cd ../panel && npm run build && npx vitest run
cd ../sitio && npx nuxt typecheck && npx vitest run
cd .. && npx @redocly/cli lint contract/openapi.yaml
```

## 8. Veredicto

**PASS — cambio archivable.** No hay incidencias críticas abiertas. H4 y las observaciones O-01 a
O-04 son deuda declarada y no impiden cerrar F3.

## 9. Enmienda (2026-12-02)

Este informe se emitió antes de que se detectaran huecos que luego se corrigieron. Su veredicto **PASS no se sostenía** para:
RF-F3-05 (formación y experiencia no se publicaban en la ficha; AC-F3-05 citaba una prueba del panel), lugar de nacimiento
(diseño 1.5.2), filtros del directorio, alias `/site/*` y catálogos DIVIPOLA vacíos en staging. Además, los ítems del
checklist «captura visual del contrato» y «prueba de componente de la UI de contrato» figuraban cumplidos pese a O-01/O-02.

Qué se hizo: correcciones en `develop` (ver `docs/sdd/auditorias/2026-12-02-verificacion-f3-completitud.md`), pruebas de
frontend de F3, pruebas de backend para E2 (`PerPrivilegiosTest`) y E4 (`ServidorPublicoTest`), retiro lógico de contrato
con motivo obligatorio, y rótulos de migas de la matriz ITA. Estado actualizado en `docs/auditoria-fase-3-2026-12-02.md`.
