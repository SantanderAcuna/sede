# Archive report — `f2-roles-permisos-menus`

**Fecha de archivo:** 2026-12-01
**Cambio:** Fase 2 · Roles, permisos y menús
**Rama de origen:** `feat/f2-roles-permisos-menus` y ramas de corrección fusionadas en `develop`
**Almacén de artefactos:** `docs/sdd/` (excepción declarada del proyecto)
**Estado:** `archived` — sin bloqueos críticos abiertos

## 1. Puerta de archivo

| Requisito | Resultado |
|---|---|
| `verify-report` sin incidencias críticas | ✅ PASS final |
| Tareas de la fase | ✅ T1–T11 hechas |
| Verificación independiente | ✅ Backend F2 17 pruebas / 56 aserciones; panel 732 pruebas; sitio 1.085 pruebas; staging verificado |
| Suficiencia de artefactos | ✅ `proposal`, `specs`, `design`, `tasks`, `apply-progress`, `ficha-fase-2`, `verify-report`, `archive-report` |
| Especificación canónica | ✅ `docs/sdd/specs/f2-roles-permisos-menus.md` |

**Nota de entorno:** `gentle-ai 5.1.0` no expone el comando nativo `sdd-status`; Engram no está
disponible en esta sesión. El archivo se ejecuta de forma mecánica sobre `docs/sdd/`, con la
verificación registrada como evidencia. No se fabricó un estado nativo.

## 2. Sincronización de especificaciones

- Origen: `docs/sdd/changes/f2-roles-permisos-menus/specs.md`
- Destino: `docs/sdd/specs/f2-roles-permisos-menus.md`
- Prueba: `diff -u` entre ambos → **sin diferencias** (código de salida 0).

## 3. Archivo

- Origen: `docs/sdd/changes/f2-roles-permisos-menus/`
- Destino: `docs/sdd/archive/2026-12-01-f2-roles-permisos-menus/`
- Prueba de copia (`diff -r` antes de añadir este informe): **sin diferencias**.
- Después de añadir este informe, `diff -r` solo debe mostrar `Only in …: archive-report.md` (aditivo).

## 4. Contenido archivado

| Artefacto | Contenido |
|---|---|
| `proposal.md` | Propuesta inicial y alcance |
| `specs.md` | Requisitos, escenarios, decisiones D-16–D-20 y criterios de cierre |
| `design.md` | Diseño de esquema, capas, API, panel y sitio |
| `tasks.md` | T1–T11 cerradas |
| `apply-progress.md` | Implementación final y deuda declarada |
| `ficha-fase-2.md` | Ficha aprobada de la fase |
| `verify-report.md` | Verificación con veredicto PASS |
| `evidencia-transparencia-acordeon.png` | Evidencia visual de `/transparencia` en staging |
| `archive-report.md` | Este informe |

## 5. Evidencia de cierre

- **Backend F2:** `PanelMenuTest`, `SedeSeederTest`, `RegistroRutasPublicasTest`, `DerivaDelContratoTest`, `GuardaEsquemaTest` → 17 pruebas / 56 aserciones.
- **Panel:** 50 archivos, 732 pruebas.
- **Sitio:** 48 archivos, 1.085 pruebas, 14 saltadas.
- **Contrato:** OpenAPI válido (Redocly, 26 avisos preexistentes).
- **Staging:** `nav` 7 raíces; Transparencia 0 hijos; Atención 5 hijos; Nuestra Entidad 4 hijos; índice lateral 10 secciones / 41 elementos; `/transparencia` y secciones 200; `/sitemap.xml` 200.
- **Panel staging:** `/admin/contenido/menus` operativo; API `/panel/menus` 200.

## 6. Decisiones y desviaciones aprobadas

Se archivaron las decisiones D-16 a D-20 y los ajustes aprobados por José:

- Transparencia es un enlace directo, sin submenú.
- PQRSD pasa dentro de Atención y Servicios.
- Nuestra Entidad es la quinta opción principal.
- El índice de transparencia tiene 10 bloques B y 41 elementos C en la ubicación `lateral`.

## 7. Deuda declarada que NO bloquea el archivo

- `cms.menu`/`cms.menu_item` y contracción del JSON `menus.roles`: **F7**.
- Rutas semánticas del diseño frontend (`/transparencia/informacion-entidad`, etc.) y `301`: **F7**.
- Contenido real de los 41 elementos C: **F4–F7**.
- El menú del panel sigue en código: decisión D-16.
- La matriz de navegadores del despliegue puede quedar colgada; el deploy se verifica manualmente.

## 8. Próximo paso recomendado

Abrir la ficha de **F3 · Usuarios y servidores públicos**. Antes de ejecutar F3, José debe decidir
el alcance de `escalas_salariales`, conforme al plan v3.5 §8.
