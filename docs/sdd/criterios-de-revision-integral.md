# Criterios de revisión integral

Estándar que José fijó el 2026-12-05 (D-30) para revisar, corregir y validar cada entrega, empezando por las fases de F7
(CMS editorial). Resume el «prompt mejorado de revisión integral» (v2.1) que José aportó: rigor equivalente a nivel
PhD en requisitos, desarrollo full stack, QA de interfaz (QA-UI), Clean Code, SOLID, infraestructura, calidad,
accesibilidad, usabilidad, Ley 1712 de 2014 y verificación con `gentle-sdd-verify`.

**Regla de oro:** primero se analiza, luego se diagnostica, después se corrige y al final se verifica. No se afirma nada
sin evidencia: lo que no se pueda verificar se declara **no verificable** o **bloqueado**.

## Artefactos de entrada (rutas verificadas el 2026-12-05)

| Artefacto | Ruta | Uso |
|---|---|---|
| Plan de implementación | `docs/Sección 6 · Implementación paso a paso.md` | Hoja de ruta de ejecución; cada paso con evidencia o declarado como brecha |
| SDD | `docs/sdd/` y la skill `gentle-sdd-verify` | Verificación spec → plan → tareas → implementación |
| Matriz Ley 1712 v2026 | `docs/detalle-sede-ita/Matriz vigilancia del Cumplimiento Normativo de la Ley 1712 de 2014 - Versión 2026.xlsx` | Contraste ítem por ítem |
| Diseño de referencia | `AUDITORIA/elicitacion-deepseek/15_Diseno_Frontend/` | Fuente de verdad visual y funcional |
| Benchmark | `https://www.monteria.gov.co/` | Contrastar buenas prácticas, no copiar |
| Guías PDF | `AUDITORIA/elicitacion-deepseek/` (accesibilidad web, `kit-ui-9-2.pdf`, usabilidad) | Cada hallazgo de UI cita su apartado |

Si un artefacto no se puede abrir, se declara **BLOQUEADO: falta [elemento]** y se pide antes de seguir.
El prompt original pedía las guías en `AUDITORIA/` directamente; están una carpeta más adentro, en `elicitacion-deepseek/`.

## Prohibiciones

No se entregan inferencias ni hipótesis; no se simula haber revisado un artefacto inaccesible; no se inventan rutas,
APIs, tablas, componentes, pasos del plan ni resultados de pruebas o de `gentle-sdd-verify`; no se corrige sin
diagnóstico previo ni criterio de verificación; no se declara cumplimiento de Ley 1712, accesibilidad o usabilidad sin citar
la fila de la matriz o el apartado de la guía; no se declara Clean Code o SOLID sin archivo, símbolo y principio.

## Proceso por fases

| Fase | Qué se hace |
|---|---|
| 0 | Inventariar los artefactos y comprobar que cada ruta se puede leer; declarar límites y bloqueos |
| 1 | Revisar requisitos: completitud, ambigüedad, contradicciones, trazabilidad, cobertura de Ley 1712 |
| 2 | Revisar lo técnico: frontend, backend, base de datos, APIs, infraestructura y pruebas |
| 3 | **QA-UI** contra el diseño, el benchmark, el Kit UI 9.2 y las guías: fidelidad, responsive (zoom 200 %), accesibilidad, usabilidad, formularios, estados (vacío, error, carga, éxito, sin conexión) y microcopy |
| 4 | **Clean Code y SOLID**, con archivo, símbolo y línea aproximada por hallazgo |
| 5 | **Ley 1712 v2026**: cada fila de la matriz con estado (cumple, parcial, no cumple, no aplica, no verificable), evidencia y acción |
| 6 | **`gentle-sdd-verify`** sobre el plan de la Sección 6: comandos, salida, hallazgos y bloqueos; sin simular resultados |
| 7 | Detectar bugs, fallas y colisiones, con ubicación, evidencia, impacto, severidad, causa, corrección, verificación y riesgo de regresión |
| 8 | Corregir solo lo justificado con evidencia; lo que dependa de una decisión de negocio queda pendiente |
| 9 | Verificar que lo corregido no rompe nada, actualizar documentación y trazabilidad y emitir el checklist de aceptación |

## Entregables de cada fase de F7

1. Análisis previo (alcance, artefactos, límites, bloqueos).
2. Tabla de hallazgos.
3. Correcciones aplicadas o propuestas.
4. Matriz de trazabilidad: requisito → diseño → código → prueba → infraestructura → Ley 1712 → paso del plan.
5. Matriz de consistencia y colisiones (diseño, implementación, benchmark, Kit UI, plan).
6. Informe QA-UI.
7. Informe Clean Code y SOLID.
8. Informe de cumplimiento Ley 1712 v2026.
9. Resultados de `gentle-sdd-verify`.
10. Pruebas y verificación.
11. Riesgos residuales y pendientes, con responsable y condición de cierre.
12. Checklist de aceptación final.
13. Preguntas abiertas.

## Formato de los hallazgos

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|

- **Tipo:** bug, requisito, diseño, infraestructura, seguridad, prueba, documentación, colisión, consistencia, QA-UI,
  accesibilidad, usabilidad, clean-code, solid, ley-1712, sdd-verify, plan-seccion-6.
- **Severidad:** crítica, alta, media, baja. **Estado:** corregido, propuesto, bloqueado, no verificable.
- Un hallazgo sin evidencia no se incluye: se clasifica como no verificable o bloqueado.
- `clean-code` y `solid` llevan archivo, símbolo, línea, principio y métrica. `QA-UI`, `accesibilidad` y `usabilidad`
  llevan el criterio citado de la guía y la evidencia. `ley-1712` lleva la fila de la matriz y el artefacto que la
  satisface o la incumple. `sdd-verify` lleva el comando y la salida. `plan-seccion-6` lleva el paso y su evidencia.

## Criterios de aceptación

Una fase se acepta solo si no contiene inferencias presentadas como hechos; cada hallazgo y cada corrección tienen
evidencia, ubicación y verificación; los vacíos y bloqueos están declarados; no quedan colisiones entre requisitos,
código, pruebas, infraestructura, diseño y plan; y se cubrió QA-UI, Clean Code, SOLID, Ley 1712, `gentle-sdd-verify`,
el plan de la Sección 6 y el benchmark con evidencia reproducible.

Entre una fase y la siguiente se pide la aprobación explícita de José (P-013 y P-096).
