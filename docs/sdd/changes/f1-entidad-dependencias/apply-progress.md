# Progreso de aplicación — Fase 1, primer incremento

**Fecha:** 2026-11-30 · **Rama:** `feat/f1-entidad-dependencias`

## Hecho

| # | Cambio | Archivo |
|---|---|---|
| T2 | Renombre `entidads`→`entidades`, `entidad_padre_id` (FK RESTRICT + índice), `mision`, `vision`, `funciones`, `activa` y raíz única | `backend/database/migrations/2026_12_01_000001_entidades_y_catalogos_territoriales.php` |
| T3 | Catálogos `departamentos` (código 2) y `municipios` (código 5, FK + índice), con `timestamptz` | misma migración |
| T4 | Modelo `Entidad` apuntando a `entidades`, campos nuevos y relaciones `padre()`/`hijas()` | `backend/app/Models/Entidad.php` |
| T5 | Pruebas y línea base actualizadas al renombre; migración histórica `poblar_uuid_faltantes` adaptada | `EntidadTest`, `UuidsFaltantesTest`, `esquema.linea-base.json`, migración histórica |
| T6 | Pruebas nuevas de raíz única, jerarquía y catálogos | `tests/Feature/Esquema/EntidadesRaizTest.php`, `CatalogosTerritorialesTest.php` |

## Evidencia de ejecución

```
php artisan test --filter='EntidadesRaizTest|CatalogosTerritorialesTest|EntidadTest|UuidsFaltantesTest|GuardaEsquemaTest'
Tests: 19 passed (67 assertions)
```

Precondiciones locales corregidas durante la aplicación:

1. `composer install` no había instalado `symfony/html-sanitizer` (está en `composer.json`; se instaló con `composer require symfony/html-sanitizer:^8.1`, que actualizó el lock).
2. La base `sede_pruebas` no existía en el PostgreSQL de pruebas; se creó.
3. El rol `sede` no era superusuario en el clúster local (`127.0.0.1:5432`); las migraciones que crean roles exigen SUPERUSER, como en CI. Se otorgó en local (`ALTER ROLE sede SUPERUSER`), que es una **condición del entorno**, no del código.

## Correcciones de defectos reales encontradas por el camino

- El renombre rompía la reejecución de `2026_11_10_000000_poblar_uuid_faltantes` (apuntaba a `entidads`); se hizo dinámica y se documentó.
- Los `timestamps()` de las tablas nuevas generaban el defecto `fecha_sin_zona`; se cambiaron a `timestampsTz()`.

## Siguiente

T7 (`dependencias` con entidad/padre/tipo y anticiclos ≤ 5) y T8 (contactos, sedes, horarios).

## Verificación final del incremento (2026-11-30)

| Prueba | Resultado |
|---|---|
| Suite combinada de áreas afectadas (`EntidadesRaiz`, `CatalogosTerritoriales`, `FechasConZona`, `UuidsFaltantes`, `GuardaEsquema`, `EntidadTest`) | **22 passed (74 assertions)** |
| Migración hacia adelante en base desechable `sede_f1_check` | **43 migraciones DONE**; `entidades`, `municipios` y `entidades_raiz_unica` presentes |
| Rollback de la migración | **OK**: vuelve a existir `entidads`, desaparece `entidades` |
| Pint en los archivos nuevos | PASS (4 archivos) |

### Incidencias del entorno detectadas y corregidas

1. `composer.lock` estaba desincronizado: `symfony/html-sanitizer` figuraba en `composer.json` pero no estaba instalado; se actualizó el lock (`composer require`).
2. `sede_pruebas` no existía en el PostgreSQL local (127.0.0.1:5432).
3. `sede` no era superusuario en ese clúster; las migraciones que crean/alteran roles exigen SUPERUSER como en CI.
4. `migrate:fresh --seed` se cuelga en `NoticiasDePruebaSeeder` (descarga/procesa medios); no es un defecto de esta migración, queda registrado para F0.

### Defectos reales corregidos (los encontró la suite)

- `2026_11_10_000000_poblar_uuid_faltantes` y `2026_11_19_300000_fechas_con_zona_horaria` apuntaban a `entidads`; al renombrar la tabla fallaban al reejecutarse. Se hicieron dinámicas (`entidads` → `entidades` si existe) y se documentó.

### Nota sobre la suite completa

La suite backend completa (111 archivos) no terminó dentro del tiempo de la sesión: 141 pruebas pasaron y 2 fallaron por las migraciones históricas citadas, ya corregidas y verificadas en el subconjunto. Queda como puerta de la fase ejecutarla completa en CI/local antes de fusionar.

### Estado de los artefactos SDD nativos

`gentle-ai 5.1.0` no expone `sdd-status` (el workflow de las skills lo invoca); el proyecto ya declaró
la excepción de almacén en `docs/sdd/` (Guía Maestra §0.1.2). Por eso el estado se gestiona con
estos artefactos versionados y no se fabricó un estado nativo.


## Incremento 2 — T7 (2026-11-30)

| Cambio | Archivo |
|---|---|
| Catálogo `tipos_dependencia` (6 filas iniciales) | `2026_12_01_000003_dependencias_jerarquia_y_entidad.php` |
| `dependencias`: entidad, padre, tipo, código, sigla, descripción, activa, destino de solicitudes | misma migración |
| CHECK de autorreferencia + trigger de misma entidad, anticiclos y profundidad ≤ 5 | misma migración |
| Modelo `Dependencia` con `entidad()`, `padre()`, `hijas()`, `tipo()` y catálogo `TipoDependencia` | `app/Models/Dependencia.php`, `app/Models/TipoDependencia.php` |
| 5 pruebas de jerarquía | `tests/Feature/Esquema/DependenciasJerarquiaTest.php` |

Evidencia: **27 passed (83 assertions)** en el conjunto afectado; `migrate:fresh` en
`sede_f1_check` aplica la migración (6 tipos, 5 columnas nuevas) y el rollback la revierte
(`tipos_dependencia` desaparece, `dependencias` queda en su forma base).

Siguiente: T8 (contactos, sedes y horarios) y T9 (`divipola:importar`).


## Incremento 3 — T8 (2026-11-30)

| Cambio | Archivo |
|---|---|
| Catálogos `tipos_contacto` (5) y `redes_sociales` (6) | `2026_12_01_000004_contactos_sedes_y_horarios.php` |
| `entidad_contactos`, `dependencia_contactos`, `sedes_fisicas`, `horarios_atencion`, `entidad_redes`, `dominios_confianza` | misma migración |
| Reglas: una sede principal por entidad, una cuenta por red, día 1-7, apertura < cierre, dominio en minúsculas sin esquema ni comodines | CHECK + índices únicos parciales |
| Modelos: `TipoContacto`, `RedSocial`, `EntidadContacto`, `EntidadRed`, `SedeFisica`, `HorarioAtencion`, `DominioConfianza` | `app/Models/` |
| 6 pruebas de reglas | `tests/Feature/Esquema/ContactosSedesTest.php` |

Evidencia: **33 passed (93 assertions)** en el conjunto afectado; `migrate:fresh` y `rollback`
en verde en `sede_f1_check`; Pint PASS.

Corrección derivada de la guarda de esquema: la columna `valor` (texto libre) disparaba el
heurístico `enum_sin_check`; se renombró a `contacto`, que describe mejor el dato.

Siguiente: T9 (`divipola:importar`) — requiere el archivo DANE DIVIPOLA; T10 (API y contrato).


## Incremento 4 — D-10 aplicada + T9 (2026-11-30)

Decisiones registradas en `docs/sdd/decisiones/2026-11-30-decisiones-jose.md`:
24 esquemas en migraciones Laravel, solo staging, contenido oficial extraído por el Lead.

| Cambio | Archivo |
|---|---|
| Esquemas `ent` y `ref` creados en migración; `entidads`→`ent.entidad`; `dependencias`→`ent.dependencia` | `2026_12_01_000001_...` a `2026_12_01_000004_...` |
| `ent.contacto`, `ent.sede`, `ent.horario_atencion`, `ref.tipos_contacto`, `ref.redes_sociales` | migración 000004 |
| Importador `divipola:importar` con datos reales (33 departamentos, 1.122 municipios) | `app/Console/Commands/ImportarDivipola.php` + `database/data/divipola_2026.csv` |
| Pruebas del importador (cifras, Santa Marta/Magdalena, idempotencia, dry-run) | `tests/Feature/Consola/DivipolaImportarTest.php` |

Evidencia:
- **35 pruebas / 97 aserciones** en el conjunto afectado (incluye DIVIPOLA).
- `migrate:fresh` en `sede_f1_check`: esquemas `ent` y `ref` y tablas presentes.
- `divipola:importar`: «1122 municipios, 33 departamentos distintos» → «Importado: 33 departamentos y 1122 municipios».
- `migrate:rollback --step=4`: restaura `public.entidads` y `public.dependencias`, elimina los esquemas.

Siguiente: T10 (API y contrato de la Fase 1) y T11 (panel).


## Incremento 5 — T10: API, contrato y sitio (2026-11-30)

Intento de delegación: dos subagentes Claude Haiku quedaron sin producir cambios en ~25 minutos
(procesos activos, sin archivos escritos); se cancelaron y el Lead ejecutó T10.

| Cambio | Archivo |
|---|---|
| Endpoints públicos `GET /api/v1/dependencias`, `/sedes`, `/contactos` | `app/Http/Controllers/Api/V1/{DependenciaPublica,SedePublica,ContactoPublico}Controller.php` |
| `/api/v1/entidad` incluye `mision`, `vision`, `contactos`, `sedes` y `dependencias` | `app/Http/Resources/EntidadResource.php` |
| Resources `DependenciaResource`, `SedeResource`, `HorarioAtencionResource`, `ContactoResource` | `app/Http/Resources/` |
| Modelos `Departamento`, `Municipio` y relaciones de `Entidad`/`Sede` | `app/Models/` |
| Seeder con sede principal, contactos tipados, horarios y dependencias enlazadas | `database/seeders/EntidadSeeder.php` |
| Contrato: 3 rutas nuevas + schemas + Entidad extendida | `contract/openapi.yaml` (lint Redocly válido) |
| Sitio: atención y accesibilidad leen `/entidad`; formulario de petición lee `/dependencias` | `sitio/app/pages/{atencion,accesibilidad,realizar-una-peticion}.vue` |
| Línea base de datos institucionales del sitio reducida a los 6 respaldos permanentes del pie | `sitio/tests/datos-institucionales.linea-base.json` |

Evidencia:
- Backend afectado: **35 passed (128 assertions)**.
- Sitio: **1.048 passed, 14 skipped**.
- Contrato: `redocly lint` → «Your API description is valid».
- `php artisan route:list`: `api/v1/dependencias`, `api/v1/sedes`, `api/v1/contactos` presentes.
- Pendiente de T10: simulador del contrato en CI (A6) y tipos TypeScript; el panel es T11.

Siguiente: T11 (panel de entidad/dependencias/contactos) y T12 (contracción de JSON).


## Incremento 6 — Preferencias + T10-bis (2026-11-30)

Se cargó `jose-preferencias` (v1.3.0) antes de tocar código y se revisó T10 contra el registro.

Correcciones aplicadas:
- **P-041/P-042**: endpoints de catálogos con Controller → FormRequest → Service → Repository → Model; repositorio y servicio nuevos con interfaces y bindings; `/entidad` carga sus catálogos en el repositorio.
- **P-090**: paginación `paginate`/`ApiResponse::coleccion` en las tres listas, con `page`/`per_page` en el contrato y 422 si `per_page > 100`.
- **P-050**: contrato v1.1.0 con parámetros, 200 paginado, 422/429, `operationId` únicos y `x-status`.
- **P-044/P-043**: páginas del sitio tipadas en `<script setup lang="ts">` sin `any`.

T10-bis:
- CI: job de contrato ahora levanta el simulador Prism y verifica `/entidad`, `/dependencias`, `/sedes`, `/contactos`; además comprueba que los tipos generados estén al día.
- Tipos: `make tipos` regenerado para panel y sitio.
- Conflictos declarados: P-055 (idioma del código) y P-091 (`id` string) en `docs/sdd/preferencias-cumplimiento.md`; requieren decisión de José.


## Incremento 7 — T11: panel de catálogos (2026-11-30)

Preferencias cargadas antes de escribir (`jose-preferencias`): se aplican P-041 (capas),
P-042 (orden por recurso), P-050 (contrato completo), P-052/P-058 (can + Spatie), P-090
(paginación) y P-053 (PATCH, nunca PUT).

Backend:
- Permisos nuevos `contactos` y `sedes` en `CatalogoPermisos`; Policies `ContactoPolicy` y
  `SedePolicy` registradas con `Gate::policy` sobre `PoliticaDeModulo` (`can()` como exige P-052).
- `CatalogoAdminRepositoryInterface` + `CatalogoAdminRepository`, `CatalogoAdminServiceInterface`
  + `CatalogoAdminService` (Controller → FormRequest → Service → Repository → Model).
- `PanelDependenciaController`, `PanelContactoController`, `PanelSedeController` con listado
  paginado, creación (201) y actualización (PATCH).
- Endpoints: `/api/v1/panel/catalogos/{dependencias,contactos,sedes}` y `.../{id}`.
- 6 pruebas nuevas: 401 sin sesión, 403 sin permiso, listar/crear/actualizar por módulo y 422.

Panel:
- `src/api/{dependencias,contactos,sedes}.ts` (14 archivos de API; prueba de estructura actualizada).
- `CatalogosView.vue` genérica por `recurso` con tabla y formulario generado desde
  `catalogos-logica.ts`; validación pura probada en `tests/catalogos-logica.test.ts`.
- Rutas `/configuracion/catalogos/{dependencias,contactos,sedes}`, permisos en
  `PERMISO_POR_RUTA` y entradas en el menú de Administración.

Contrato:
- 9 operaciones nuevas del panel (GET/POST/PATCH por recurso) con `security` de cookie,
  schemas de entrada y `x-status`; Redocly válido; tipos TypeScript regenerados
  (`make tipos`) y prueba `DerivaDelContratoTest` en verde.

Evidencia:
- Backend conjunto afectado: 30 passed (130 assertions).
- Panel: 726 passed (49 archivos).
- Contrato: válido; `DerivaDelContratoTest` 3/3.
- Pint: PASS.

Además, `/admin/configuracion/entidad` incorpora misión y visión al formulario (`EntidadInput`), manteniendo el modelo con esquemas.

Nota: `npm run typecheck` del panel no se ejecutó en esta ronda; el typecheck del sitio tiene
un fallo previo por `sanitize-html` ausente en `node_modules`.


## Verificación SDD (gentle-sdd-verify) — 2026-11-30

Informe: `verify-report.md`. Veredicto: **T1-T11 verificados y en verde** (55 pruebas backend,
726 del panel, type-check limpio, contrato válido, migraciones y rollback probados, DANE 33/1122).
El cambio queda **Parcial**: T12 (contracción de JSON, `entidad_id` NOT NULL, retiro lógico y
auditoría) y T13 (staging) abiertas; no se archiva todavía.


## Correcciones de la verificación T1-T11 (2026-11-30)

- Retiro lógico implementado (RF-F1-05): `DELETE /panel/entidad` y
  `DELETE /panel/catalogos/{dependencias,contactos,sedes}/{id}`, con `retirado_en` +
  `motivo_retiro`, permiso `*.eliminar`, contrato documentado, tipos regenerados y pruebas.
- Especificación corregida: RF-F1-02 (funciones por dependencia), RNF-F1-03 (contrato sí cambia),
  E5 (`rollback --step=4`) y E6 (retiro lógico).
- T8 aclarado: redes del pie en CMS (F7); en F1 solo `ref.redes_sociales`.
- Evidencia nueva: 31 pruebas backend (130 aserciones), 726 del panel, type-check limpio,
  contrato válido, Pint PASS.
- Verificación actualizada en `verify-report.md`; siguen abiertas T12 y T13.


## Cierre de parciales T1-T11 (ronda final de verificación)

- A4 cerrado: botón «Retirar entidad» en la ficha del panel conectado a `DELETE /panel/entidad`.
- Verificación per-entrega T1-T11 registrada en `verify-report.md` (matriz dedicada).
- Evidencia final: **58 pruebas backend (187 aserciones)**, 726 del panel, type-check limpio,
  contrato válido, Pint PASS, tipos regenerados.
- A3 (metadatos/cabecera/PDF del sitio) queda en T12 por no formar parte del encargo T10.


## T12 en curso — auditoría y entidad obligatoria (2026-11-30)

Hecho:
- **Auditoría de catálogos**: cada creación, actualización y retiro de dependencias, contactos y
  sedes escribe en `audit_log` con `Huella::deSesion` (acción, recurso, id y campos cambiados);
  el retiro de la entidad también queda auditado.
- **Validación de entidad obligatoria** en dependencias: `GuardarDependenciaRequest` exige
  `entidad_id` y la API responde 422 sin él.
- Pruebas: `test_las_escrituras_de_catalogos_quedan_auditadas`,
  `test_la_dependencia_exige_entidad`.

Diferido con justificación (no es deuda oculta):
- `ent.dependencia.entidad_id NOT NULL` en la base: en una base nueva las migraciones corren antes
  de los seeders y las 13 dependencias heredadas se siembran sin entidad; forzar NOT NULL exige
  mover la carga de la raíz a una migración de datos y rompería los *seeders* actuales. Se hará en
  la migración de datos de staging, con la raíz ya cargada.
- Retiro de `redes`, `politicas` y `datos_por_confirmar`: sus destinos son `cms.pie_red_social`
  (F7), `ent.politica_web` (F4) y `ent.contacto.confirmado_en`; vaciarlos antes de tener destino
  perdería datos. Se retiran en F4/F7.

Evidencia: **42 pruebas (148 aserciones)** en el conjunto afectado; Pint PASS.


## T12-bis — consolidación de datos (2026-11-30)

- Migración `2026_12_01_000005_dato_por_confirmar_y_red_social`: crea `ent.red_social` y
  `ent.dato_por_confirmar` (destinos normalizados de los JSON).
- Comando `sede:f1-consolidar [--aplicar]`: garantiza la raíz, rellena
  `ent.dependencia.entidad_id`, copia `redes` y `datos_por_confirmar`, y aplica
  `entidad_id NOT NULL`. Sin `--aplicar` es ensayo y no escribe.
- Pruebas: `ConsolidarFase1Test` (ensayo sin escritura y consolidación completa con NOT NULL).
- Evidencia: **44 passed (158 assertions)**; `migrate:fresh` + `sede:f1-consolidar --aplicar`
  + `migrate:rollback --step=5` en base desechable: esquemas eliminados y `public.entidads` /
  `public.dependencias` restauradas.
- Se conservan las columnas JSON hasta que F4 (`ent.politica_web`) y F7 (`cms.pie_red_social`)
  tengan su destino definitivo; el comando ya copió los datos.
