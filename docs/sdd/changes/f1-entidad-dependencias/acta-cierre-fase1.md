# Acta de cierre — Fase 1 (entidad, dependencias y catálogos)

**Fecha:** 2026-11-30 · **Rama:** `feat/f1-entidad-dependencias` → `develop` (PR #787, merge `031d8a6`)
**Verificación:** `verify-report.md` · **CI:** run `46530248862` (8/8 trabajos en verde)

## 1. Alcance entregado

- Esquemas `ent` y `ref` en migraciones Laravel 13: `ent.entidad`, `ent.dependencia`,
  `ent.contacto`, `ent.sede`, `ent.horario_atencion`, `ent.red_social`, `ent.dato_por_confirmar`,
  y catálogos `ref.*` con datos DANE (33 departamentos, 1.122 municipios).
- API pública de catálogos, `/entidad` extendida y CRUD del panel con `can()`/Spatie,
  PATCH, paginación y retiro lógico.
- Contrato OpenAPI 1.2.0 (público y panel), simulador Prism en CI y tipos TypeScript regenerados.
- Sitio: entidad, atención, accesibilidad y formulario de petición desde la API.
- Auditoría de catálogos, comando `sede:f1-consolidar` y pruebas de regresión.
- SDD: propuesta, especificación, diseño, tareas, informe de verificación y decisiones.

## 2. Evidencia de calidad

| Puerta | Resultado |
|---|---|
| Pint | PASS (455 archivos) |
| PHPStan nivel 8 | 0 errores |
| Suite backend completa (CI) | PASS |
| Panel | 726 pruebas, type-check limpio, lint dentro del límite |
| Sitio | 1.048 pruebas, type-check limpio, build OK |
| Contrato | Redocly válido; `DerivaDelContratoTest` en verde |
| Simulador Prism (CI) | `/entidad`, `/dependencias`, `/sedes`, `/contactos` 200 |

## 3. Condiciones y límites

- D-12: solo staging; producción aplazada.
- P-055 y P-091: excepción/override aprobados y documentados.
- Retiro físico de las columnas JSON: diferido a F4/F7 (datos ya consolidados).
- **Verificación en staging (2026-11-30, despliegue `46533941050`)**: «Desplegar en pruebas» en
  verde (1m20s). Comprobación en línea: `/api/v1/entidad`, `/dependencias`, `/sedes` y
  `/contactos` responden 200 con datos reales (5 contactos, 1 sede, 13 dependencias); las páginas
  `/atencion`, `/accesibilidad` y `/realizar-una-peticion` responden 200 y muestran esos datos
  (dirección, teléfonos, NIT, correo y dependencias).

## 3-bis. Ampliación posterior al cierre (2026-12-01)

A petición de José se completó el CRUD que faltaba en el panel y se publicaron
las páginas del sitio:

- Entidades adscritas: alta, edición y retiro lógico (la raíz es única).
- Dependencias con entidad y padre por selector, funciones y responsable.
- Contactos con tipo, sede y dependencia por selector.
- Sedes con departamento/municipio por selector y horarios editables.
- Páginas públicas `/dependencias` y `/sedes`, enlazadas desde `/atencion`.

Evidencia: secciones 11, 12 y 13 de `verify-report.md`; CI del PR #795 y despliegue
`46544911625` verificados en línea (CRUD y páginas públicas, con retiro de los
registros de prueba).

## 4. Retroceso

Rama fusionada; para revertir: `git revert 031d8a6` en `develop` y desplegar la versión anterior.
Las migraciones de la fase tienen `down()` probado (`migrate:rollback --step=5`).
