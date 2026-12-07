# Archive report — `f1-entidad-dependencias`

**Fecha de archivo:** 2026-12-01
**Cambio:** Fase 1 · Entidad, dependencias, catálogos y publicación
**Rama de origen:** `feat/f1-entidad-dependencias` (fusionada en `develop` como `031d8a6`)
**Almacén de artefactos:** `docs/sdd/` (excepción declarada del proyecto)
**Estado:** `archived` — sin bloqueos críticos abiertos

## 1. Puerta de archivo

| Requisito | Resultado |
|---|---|
| `verify-report` sin incidencias CRITICAL | ✅ PASS final (secciones 9–13; ver «Estado final» del informe) |
| Tareas de la fase | ✅ T1–T16 hechas; **T12 cerrada con alcance diferido documentado** (retiro físico del JSON a F4/F7) |
| Verificación independiente | ✅ CI PR #787 (run `46530248862`) 8/8; despliegues staging `46544911625` y posteriores; API, panel y sitio verificados en línea |
| Suficiencia de artefactos | ✅ `proposal`, `specs`, `design`, `tasks`, `apply-progress`, `ficha-fase-1`, `verify-report`, `acta-cierre-fase1` |

**Nota de entorno:** `gentle-ai 5.1.0` no expone el comando nativo `sdd-status`; Engram no está
disponible en esta sesión. No se fabricó un estado nativo. El archivo se ejecuta de forma
mecánica sobre el almacén declarado del proyecto, con la verificación registrada como evidencia.

## 2. Sincronización de especificaciones

La especificación delta del cambio se copió a la fuente principal:

- Origen: `docs/sdd/changes/f1-entidad-dependencias/specs.md`
- Destino: `docs/sdd/specs/f1-entidad-dependencias.md`
- Prueba: `diff -u` entre ambos → **sin diferencias** (vacío)

## 3. Archivo

- Origen: `docs/sdd/changes/f1-entidad-dependencias/`
- Destino: `docs/sdd/archive/2026-12-01-f1-entidad-dependencias/`
- Prueba de copia (`diff -r` antes de añadir este informe): **sin salida, sin diferencias**
- Después de añadir este informe, `diff -r` solo debe mostrar `Only in …: archive-report.md` (aditivo).

## 4. Contenido archivado

| Artefacto | Contenido |
|---|---|
| `proposal.md` | Propuesta y alcance |
| `specs.md` | Especificación funcional y técnica (sincronizada) |
| `design.md` | Diseño de la solución |
| `tasks.md` | T1–T16, todas cerradas |
| `apply-progress.md` | Progreso de implementación |
| `ficha-fase-1.md` | Ficha aprobada de la fase |
| `verify-report.md` | Verificación con veredicto final PASS |
| `acta-cierre-fase1.md` | Acta de cierre y verificación en staging |
| `archive-report.md` | Este informe |

## 5. Evidencia de cierre (resumen)

- **CI:** run `46530248862` del PR #787, 8/8 trabajos en verde.
- **Backend:** suite completa en verde en CI; Pint y PHPStan nivel 8 limpios.
- **Panel:** 728 pruebas; type-check, build y lint en verde.
- **Sitio:** 1.083 pruebas; type-check y build en verde.
- **Contrato:** OpenAPI 1.2.0 válido (Redocly, 26 avisos preexistentes).
- **Staging:** API `/entidad`, `/dependencias`, `/sedes`, `/contactos`; panel CRUD
  (entes adscritos, dependencias con jerarquía, contactos, sedes con horarios);
  páginas `/dependencias` y `/sedes`.
- **JSON de la entidad:** datos consolidados; retiro físico diferido a F4/F7 por el plan.

## 6. Deuda declarada que NO bloquea el archivo

- Retiro físico de `ent.entidad.redes`, `ent.entidad.politicas` y
  `ent.entidad.datos_por_confirmar`: **F4** (`ent.politica_web`) y **F7**
  (`cms.pie_red_social`).
- Datos de prueba retirados; **limpieza física del registro de verificación en staging hecha**
  el 2026-12-01: se eliminaría la fila `ent.entidad` id 2 («Ente de verificación actualizado»,
  ya retirada), previa comprobación de que no tenía dependencias ni sedes. Quedó únicamente
  la entidad raíz.

## 7. Próximo paso recomendado

Abrir la ficha de **F2 · Roles, permisos y menús** (`f2-roles-permisos-menus`) y aprobarla
antes de ejecutar, conforme al plan v3.5.
