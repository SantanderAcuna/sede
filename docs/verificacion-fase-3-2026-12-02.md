# Verificación de la Fase 3, usuarios y servidores públicos (2026-12-02)

Estado: **código completo; cierre pendiente de dos comprobaciones que no se pudieron hacer desde esta sesión** (ver al final).
Plan y tareas: `docs/sdd/changes/f3-usuarios-servidores/tasks.md`.

## Medido en esta sesión (HECHO)

| Comprobación | Resultado |
|---|---|
| CI de `develop` en `9f12fcf` | 7 checks en verde; «Puerta visual» omitida (`skipped`) |
| Panel, Vitest completo | 779 pruebas pasan (incluye `tests/f3-servidores-escalas-hojas.test.ts`, 14 pruebas nuevas) |
| Panel, `vue-tsc --noEmit` | sin errores |
| Panel, `eslint --max-warnings=15` | 0 errores, 15 avisos (el tope) |
| Sitio, Vitest completo | 1147 pasan, 14 omitidas (incluye `tests/paginas-servidores.test.ts`, 12 pruebas nuevas) |
| Contrato, Redocly 2.55.0 | válido; 27 avisos, los mismos que antes del cambio |

## Qué cambió

- El listado del panel ya devuelve `formaciones` y `experiencias`; antes las omitía.
- El formulario de servidor permite editar formación y experiencia. El servidor **reemplaza** las
  listas cuando las recibe, y por eso la precarga era imprescindible: sin ella, guardar habría
  borrado los datos existentes.
- Contrato: `ServidorFormacion` y `ServidorExperiencia`, y `ServidorPanelInput` las declara.
- Las pruebas de frontend de T9 y T10, que `tasks.md` daba por hechas, no existían. Una de las
  nuevas encontró un fallo real: una fila con solo espacios no se consideraba vacía.

## No verificado (honestidad)

1. **Prueba de backend nueva** (`PanelServidorTest::test_formacion_y_experiencia_viajan_en_el_listado_y_omitirlas_las_conserva`)
   y el cambio de `PanelServidorService::listar`: **no se ejecutaron** en esta sesión. El
   entorno tiene PHP 8.3 (el proyecto exige ^8.5) y Composer no puede autenticarse contra GitHub.
   Solo pasaron `php -l`. Su validación es la del CI.
2. **Capturas de T12 en staging:** no se tomaron. La verificación de staging registrada en
   `apply-progress.md` es manual (sidebar y respuestas 200), sin capturas.

## Hallazgos posteriores (revisión del 2026-12-02)

| ID | Tipo | Severidad | Evidencia | Estado |
|---|---|---|---|---|
| H1 | documentación | baja | Este documento afirmó que `sitio/package-lock.json` estaba desincronizado. **Era un falso positivo:** `npm ci` falló con npm 10.9 (Node 22) por un peer opcional de `unstorage` (`ioredis ^5.4.2` frente al `6.1.0` fijado); con npm 11, el de Node 24 que usa el CI (`NODE_VERSION: '24'`), `npm ci --dry-run` termina con código 0. No se toca el lock. | retirado |
| H2 | bug | media | Con más de 100 servidores, el formulario de edición no encontraba a los de más allá de la primera página (`listar(100)` + `find`). | corregido: `GET /panel/servidores/{uuid}` (`PanelServidorController::show`, permiso `servidores.ver`), contrato `panelObtenerServidor`, y el formulario lo usa. Prueba de panel pasa; la de backend `test_obtiene_un_servidor_por_uuid_con_sus_listas_y_exige_permiso` **no se pudo ejecutar** aquí (ver arriba) y la valida el CI |
| H3 | bug | media | Mismo patrón en `EscalaFormularioView.vue` y `HojaVidaFormularioView.vue` (`listar().find`), sin endpoint individual. | propuesto: no se corrigió; no hay evidencia de que alguna lista supere 100 filas hoy |
| H4 | consistencia | baja | `2026_12_03_000001_per_personas_y_servidores.php` lleva fecha posterior a su creación (2026-12-01/02). Laravel ordena por nombre: una migración nueva fechada antes del 3 de diciembre que dependa de `per` fallaría en una base creada desde cero. | propuesto: no se renombra (no consta que staging la haya registrado con ese nombre; renombrar la volvería a ejecutar). Regla: toda migración que dependa de `per` debe fecharse después de `2026_12_03_000001` |
| H5 | requisito | media | `per.vinculacion_contrato` existe en el esquema sin API ni pantalla; no está en T5. | bloqueado: requiere decisión de José sobre si F3 incluye contratos |
| H6 | consistencia | baja | Las rutas de transparencia siguen fuera del sitemap (`PUBLICADAS.transparencia = false`). | sin acción: es coherente, no un olvido |
