# Verificación de la Fase 3, usuarios y servidores públicos (2026-12-02)

Estado: **hallazgos H2, H3 y H5 corregidos y verificados en esta sesión**.
Plan y tareas: `docs/sdd/changes/f3-usuarios-servidores/tasks.md`.

## Artefactos revisados

- `backend/app/Http/Controllers/Api/V1/PanelServidorController.php`
- `backend/app/Http/Controllers/Api/V1/PanelEscalaSalarialController.php`
- `backend/app/Http/Controllers/Api/V1/PanelHojaVidaController.php`
- `backend/app/Services/PanelServidorService.php`
- `backend/routes/api.php`
- `panel/src/api/{servidores,escalas,hojas}.ts`
- `panel/src/views/admin/{servidores,escalas,hojas-vida}/*FormularioView.vue`
- `contract/openapi.yaml`
- `docs/sdd/changes/f3-usuarios-servidores/{specs,design}.md`

## Medido en esta sesión (HECHO)

| Comprobación | Resultado |
|---|---|
| PHP del entorno | `php -v` → PHP 8.5.13; `composer.json` exige `^8.5` |
| Backend, pruebas de F3 | **23 passed / 93 assertions** (`PanelServidorTest`, `PanelEscalaTest`, `PanelHojaVidaTest`, `ContratoServidorTest`, `DerivaDelContratoTest`, `ServidorPublicoTest`, `HojaVidaPublicaTest`, `PerEsquemaTest`, `GuardaEsquemaTest`) |
| Backend, PHPStan | sin errores |
| Backend, Pint | sin cambios pendientes |
| Panel, build (`vue-tsc` + Vite) | código 0 |
| Panel, Vitest | 52 archivos, **772 pruebas pasan** |
| Sitio, `nuxt typecheck` | sin errores |
| Sitio, Vitest | 52 archivos, **1135 pruebas pasan** y 14 omitidas |
| Contrato, Redocly 2.55.0 | válido, 27 avisos (los mismos que antes) |
| Contrato, `make tipos` | tipos regenerados con los nuevos GET y el contrato |

## Correcciones

### H2 — Formulario de servidor fuera de la primera página

**Evidencia:** `ServidorFormularioView` hacía `listar()` y `find()` sobre la primera página de 100.
**Corrección:** `GET /api/v1/panel/servidores/{persona:uuid}` (`PanelServidorController::show`,
`servidores.ver`), que carga formación, experiencia y vinculación. El formulario usa ese endpoint.
**Verificación:** `PanelServidorTest::test_obtiene_un_servidor_por_uuid_con_sus_listas_y_exige_permiso`
pasa (incluye 403 sin permiso y listas cargadas). Contrato `panelObtenerServidor`.

### H3 — Escalas y hojas de vida con el mismo defecto

**Evidencia:** `EscalaFormularioView` y `HojaVidaFormularioView` también hacían `listar().find()`.
**Corrección:** `GET /panel/escalas/{escala:id}` y `GET /panel/hojas-vida/{hojaVida:uuid}`, con
permisos `escalas.ver` y `hojasvida.ver`; los formularios piden el registro por su identificador.
**Verificación:** pruebas de `show` en `PanelEscalaTest` y `PanelHojaVidaTest` (200 con permiso,
403 sin permiso, 404 en escala inexistente) y panel build/typecheck.

### H5 — Contratos de prestación de servicios

**Evidencia de alcance:** `RF-F3-06` de `docs/sdd/changes/f3-usuarios-servidores/specs.md` exige
registrar objeto, valor, inicio y fin; `ficha-fase-3.md` incluye `per.vinculacion_contrato` y el
CRUD de contrato en el panel. **No era una decisión nueva: ya estaba en el alcance aprobado.**
**Campos publicados:** `objeto`, `valor_total`, `fecha_inicio`, `fecha_fin`. No se publican
documentos, datos personales, identificadores internos ni auditoría.
**Corrección:**
- Panel: `GET/PATCH/DELETE /panel/servidores/{persona:uuid}/contrato` con `servidores.*`;
  `ContratoPanelResource`, `GuardarContratoRequest` y sección «Contrato» en el formulario.
- Ficha pública: `ServidorPublicoResource` incluye `contrato` con la lista blanca anterior.
- Contrato OpenAPI y tipos regenerados.
**Verificación:** `ContratoServidorTest` pasa: guarda, lee, publica en `/api/v1/servidores/{uuid}`
sin documento y retira; 403 sin permiso.

### H1 — Lock del sitio

Se mantiene **retirado** como falso positivo: Node 24.21.0 / npm 11.19.0 es el entorno del CI
(`NODE_VERSION: '24'`); no se modificó `sitio/package-lock.json` por este hallazgo.

### H4 — Fecha de la migración `per`

Sin cambio de código. Regla documentada: cualquier migración nueva que dependa de `per` debe
fecharse después de `2026_12_03_000001_per_personas_y_servidores.php`. Renombrar la existente
volvería a ejecutarla en bases que ya la registraron.

### H6 — Transparencia fuera del sitemap

Sin acción: `PUBLICADAS.transparencia = false` es una decisión coherente (no un olvido) y no
forma parte de este cambio.

## No verificado en esta sesión

- Capturas de staging de la ficha de contrato: el código y las pruebas están listos; la captura
  queda para la verificación visual de T12.
- La UI de edición de un contrato existente no tiene prueba de componente; el backend sí cubre
  alta, actualización, lectura, publicación y retiro.
