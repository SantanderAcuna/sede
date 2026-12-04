# Archive report — `f3-usuarios-servidores`

**Fecha de archivo:** 2026-12-02
**Cambio:** Fase 3 · Usuarios y servidores públicos
**Rama de origen:** `develop` con las ramas de F3 y sus correcciones fusionadas
**Almacén de artefactos:** `docs/sdd/` (excepción declarada del proyecto)
**Estado:** `archived` — sin bloqueos críticos abiertos

> **Enmienda (2026-12-03):** el «✅ PASS» y las cifras de este informe («23 pruebas / 93 aserciones», «PHPStan sin errores», «Pint limpio»)
> son las del cierre original y **no se reprodujeron fuera del CI**. El PASS no cubría la formación y la experiencia publicadas en la ficha
> (RF-F3-05), el país de nacimiento, los filtros ni DIVIPOLA, que se corrigieron después (ver `docs/auditoria-fase-3-2026-12-02.md`, Anexos B a D).
> Tampoco hay datos reales de hoja de vida, formación, experiencia ni contrato publicados en staging: la fase **no se puede declarar cerrada**
> hasta cargarlos y capturar la ficha poblada (Anexo E de la auditoría). El texto de arriba se conserva como registro histórico.

## 1. Puerta de archivo

| Requisito | Resultado |
|---|---|
| `verify-report` sin incidencias críticas | ✅ PASS |
| Tareas de la fase | ✅ T1–T12 cerradas |
| Verificación independiente | ✅ Backend F3 23 pruebas / 93 aserciones; panel 772 pruebas; sitio 1.135 pruebas; contrato válido |
| Suficiencia de artefactos | ✅ `proposal`, `specs`, `design`, `tasks`, `apply-progress`, `ficha-fase-3`, `verify-report`, `archive-report` |
| Especificación canónica | ✅ `docs/sdd/specs/f3-usuarios-servidores.md` |

**Nota de entorno:** no se usó un subagente nativo `sdd-archive` ni Engram; el proyecto tiene
declarada la excepción de almacén en `docs/sdd/`. El archivo se ejecutó mecánicamente y la
verificación quedó registrada en `verify-report.md`. No se fabricó un estado nativo.

## 2. Sincronización de especificaciones

- Origen: `docs/sdd/changes/f3-usuarios-servidores/specs.md`
- Destino: `docs/sdd/specs/f3-usuarios-servidores.md`
- Prueba: `diff -u` entre ambos → **sin diferencias** (`exit 0`).

## 3. Archivo

- Origen: `docs/sdd/changes/f3-usuarios-servidores/`
- Destino: `docs/sdd/archive/2026-12-02-f3-usuarios-servidores/`
- Prueba de copia (`diff -r` antes de añadir este informe): **sin diferencias** (`DIFF_EXIT=0`).
- Después de añadir este informe, `diff -r` solo debe mostrar `Only in …: archive-report.md` (aditivo).

## 4. Contenido archivado

| Artefacto | Contenido |
|---|---|
| `proposal.md` | Propuesta y alcance de F3 |
| `specs.md` | RF-F3-01 a RF-F3-10 y escenarios verificables |
| `design.md` | Esquema `per`, API, panel, sitio y pruebas |
| `tasks.md` | T1–T12 cerradas |
| `apply-progress.md` | Implementación, correcciones H2/H3/H5/H7/H8 y deuda declarada |
| `ficha-fase-3.md` | Ficha aprobada; D-22 incluye escalas; D-23 modelo `per` |
| `evidencia-sigep.md` | Evidencia de la revisión SIGEP, marcada como descartada |
| `verify-report.md` | Verificación final con veredicto PASS |
| `archive-report.md` | Este informe |

## 5. Evidencia de cierre

- **Backend F3:** 23 pruebas / 93 aserciones; PHPStan sin errores; Pint limpio.
- **Panel:** build correcto; 52 archivos / 772 pruebas.
- **Sitio:** typecheck correcto; 52 archivos / 1.135 pruebas, 14 omitidas.
- **Contrato:** Redocly válido; 27 avisos preexistentes; tipos regenerados.
- **CI:** PR #872 con Backend, Panel, Sitio y Contrato en verde; PR #874 con la prueba de
  actualización de contrato también en verde.
- **Staging:** despliegue #873 completado; `/api/v1/servidores` y `/api/v1/hojas-vida` 200;
  rutas de panel protegidas responden 401 sin sesión.

## 6. Decisiones y desviaciones aprobadas

- **D-21:** directorio propio, sin SIGEP.
- **D-22 A:** `escalas_salariales` incluidas en F3.
- **D-23:** modelo `per.persona`/`per.vinculacion`; `users.persona_id` en lugar de
  `servidor_publico_id` porque el modelo objetivo no tenía esa tabla.
- **H5:** contratos incluidos porque `RF-F3-06` ya formaba parte del alcance aprobado. Campos
  publicados: objeto, valor total, fecha de inicio y fecha de fin; sin documento ni PEP.

## 7. Deuda declarada que NO bloquea el archivo

- **H4:** la migración `2026_12_03_000001_per_personas_y_servidores.php` conserva su nombre;
  toda migración nueva que dependa de `per` debe fecharse después. Renombrarla exige verificar
  el registro de staging y una ventana controlada.
- **H6:** transparencia fuera del sitemap (`PUBLICADAS.transparencia = false`) por decisión
  coherente; sin acción en F3.
- **O-01:** la UI de edición de contrato no tiene prueba de componente; el backend cubre alta,
  actualización, lectura, publicación y retiro.
- **O-02:** staging no tiene un contrato real cargado para captura visual.
- **O-03:** la matriz de navegadores del despliegue no se vigila en esta sesión; el despliegue se
  verificó por endpoints.

## 8. Próximo paso recomendado

Abrir la ficha de la siguiente fase. No hay una ficha F4 aprobada en `docs/sdd/changes/`; antes
de ejecutar hay que definir el alcance de F4 (Contratación/Planeación/Participación/Datos abiertos)
y su relación con los módulos 1–10 del diseño frontend.
