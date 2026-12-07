# Dependencias de la Alcaldía — ampliación de `ent.dependencia`

Diseño y plan de implementación para guardar en la BD la información completa de cada dependencia publicada en
santamarta.gov.co, con nombres oficiales sin sufijos. Rama base: `develop` (`6a86ec6`). Fecha: 2026-12-02.
Estado: **propuesto** (sin código escrito).

---

## 1. Análisis previo

### 1.1 Decisiones del usuario

| ID | Decisión | Origen |
|---|---|---|
| D1 | Agregar a `ent.dependencia`: tipo, misión, visión, `secciones` (JSON), `responsable_perfil` (JSON) y `fuente_url`. | Instrucción del usuario |
| D2 | Cambiar la unicidad del nombre a (entidad, padre, nombre) para usar los nombres oficiales sin sufijo. | Instrucción del usuario |
| D3 | La dirección y el horario se guardan como contactos tipados (`ent.contacto`), sin columnas nuevas. | Instrucción del usuario |
| D4 | El tipo es un catálogo `ref.tipos_dependencia` (FK `tipo_dependencia_id`), no texto libre. | Respuesta a la pregunta «Tipo» |
| D5 | La unicidad cuenta solo las dependencias activas (`retirado_en IS NULL`). | Respuesta a la pregunta «Unicidad» |
| D6 | El perfil del responsable se guarda como JSON en `responsable_perfil`, como pidió el usuario (no en `per.*`). | Respuesta a la pregunta «Perfil» |
| D7 | Verificar up → down → up, y que los trámites no pierdan su dependencia. | Instrucción del usuario |

### 1.2 Artefactos revisados

| Artefacto | Ruta | Resultado |
|---|---|---|
| Migraciones de dependencia | `backend/database/migrations/2026_11_13_000000_tramites_con_base_propia.php:54-59`, `2026_12_01_000003_dependencia_jerarquia_y_entidad.php`, `2026_12_03_000001_per_personas_y_servidores.php:240-244` | Revisado |
| Contactos, sedes, horarios | `backend/database/migrations/2026_12_01_000004_contactos_sedes_y_horarios.php` | Revisado |
| Modelo, request, resource | `backend/app/Models/Dependencia.php`, `Http/Requests/GuardarDependenciaRequest.php`, `Http/Resources/DependenciaResource.php` | Revisado |
| Repositorios y servicios | `CatalogoAdminRepository`, `CatalogoPublicoRepository`, `PqrsdRepository`, `TramiteRepository`, `EntidadRepository` | Revisado |
| Búsquedas por nombre | `RadicarPqrsdRequest.php:157-166`, `PqrsdRepository.php:71-78`, `PqrsdService.php:94`, `TramiteSeeder.php:284` | Revisado |
| Patrón de `secciones` | `Models/Politica.php:26,138`, `Http/Requests/ActualizarPoliticaRequest.php`, `panel/src/views/admin/politicas-logica.ts` | Revisado |
| Panel (catálogos) | `panel/src/views/admin/catalogos-logica.ts:30-51` | Revisado |
| Sitio | `sitio/app/pages/realizar-una-peticion.vue:288-298`, `sitio/app/pages/dependencias.vue:24-34` | Revisado |
| Trabajo en curso (sin commit) | worktree `sede-worktrees/directorios-monteria`: `EstructuraOrganizacionalSeeder.php`, `data/estructura_organizacional.json`, `odd/tasks/estructura-real-santa-marta.md` | Revisado |
| BD local | contenedor `sede-postgres-1`, PostgreSQL 18.6 | Consultado (índices y conteos) |
| Especificación SDD | `docs/sdd/specs/f1-entidad-dependencias.md` (RF-F1-02, RF-F1-03) | Revisado |
| Matriz Ley 1712 (2026) | `AUDITORIA/Matriz vigilancia ... Versión 2026.xlsx` | Leídos los ítems 1.1, 1.1.a, 1.1.b, 1.2, 1.2.a, 1.5, 1.5.3 |
| Herramienta `sdd-verify` | `~/.config/opencode/skills/sdd-verify/SKILL.md` | Revisada; ver §7 |

### 1.3 Límites

- **No verificable todavía:** QA-UI (§3) y `sdd-verify` (§7). Las pantallas y el código de este cambio no existen aún.
- **No revisados:** `kit-ui-9-2.pdf`, las guías de accesibilidad y usabilidad, y `15_Diseno_Frontend`. Aplican a la vista
  individual de dependencia (§4.6) y se revisan cuando se construya.
- Los conteos de BD (§1.4) son de la BD **local**, que ya tiene sembrada la estructura del worktree. No representan
  staging ni producción.

### 1.4 Estado verificado de la BD local

```text
dependencias_nombre_unique  UNIQUE (nombre)                                  ← índice a reemplazar
dependencia_responsable_activo_unico  UNIQUE (responsable_id) WHERE activo
ent.dependencia: 73 filas, 73 nombres distintos
tramites vigentes: 123, con dependencia: 91
PostgreSQL 18.6                                                              ← admite NULLS NOT DISTINCT
```

En `estructura_organizacional.json` hay 64 dependencias, y 3 nombres oficiales se repiten: «Oficina de Apoyo a la
Gestión», «Oficina de Gestión para la Atención al Ciudadano» y «Dirección de Capital Humano». Hoy 5 filas llevan un
sufijo inventado entre paréntesis, por ejemplo «Oficina de Apoyo a la Gestión (Secretaría de Salud)».

---

## 2. Hallazgos

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H1 | colisión | crítica | `RadicarPqrsdRequest.php:161`, `PqrsdRepository.php:71-78`, `PqrsdService.php:94`, `realizar-una-peticion.vue:297` | La PQRSD envía y valida la dependencia **por nombre**: `where('nombre', $valor)->value('id')` | Con nombres repetidos, una petición puede quedar asignada a la «Oficina de Apoyo a la Gestión» equivocada (toma la primera fila) | Identificar por `uuid` (§4.4) | Prueba: dos dependencias con el mismo nombre, se radica con el `uuid` de la segunda y queda asignada a la segunda | propuesto |
| H2 | colisión | alta | `TramiteSeeder.php:284`; `EstructuraOrganizacionalSeeder.php` (worktree): `where('nombre', …)` y `$this->ids[nombre]` | El seeder resuelve el padre y la fila existente por nombre | Con nombres repetidos asigna el padre o el trámite equivocado. Rompe D7 | Buscar por clave local del JSON y por (entidad, padre, nombre) (§4.5) | `TramiteSeederTest`: los 91 trámites conservan su `dependencia_id` | propuesto |
| H3 | bug latente | alta | `realizar-una-peticion.vue:288-290`; `ListarCatalogoPublicoRequest.php:24` | Se pide `/dependencias` sin `per_page`; el valor por defecto es 50 y la BD local tiene 73 | El ciudadano no puede elegir 23 dependencias en la PQRSD | Endpoint de opciones sin paginar o `per_page=100` con el total controlado (§4.4) | Prueba de página: con 73 activas, el selector muestra 73 | propuesto |
| H4 | diseño | alta | `migrations/...tramites_con_base_propia.php:56` | `UNIQUE (nombre)` global | Obliga a inventar sufijos (D2) | Índice único parcial (§4.1, M3) | `\d ent.dependencia` y prueba de duplicado bajo el mismo padre → 422 | propuesto |
| H5 | diseño | media | `DependenciaResource.php`, usado en `GET /dependencias` y en `EntidadResource.php:51` | Un mismo resource sirve listas y `/entidad` | Agregar `secciones` y `responsable_perfil` engorda el selector de la PQRSD y la respuesta de `/entidad` | Resource de detalle aparte (§4.3) | Prueba de contrato: la lista no trae `secciones` | propuesto |
| H6 | colisión | media | `per.formacion_academica`, `per.experiencia_laboral` (`per_personas_y_servidores.php:171-200`) | Ya existen tablas normalizadas de formación y experiencia | `responsable_perfil` (D6) duplica esos datos y pueden divergir del directorio de servidores | Mismo formato de campos que `per.*`, para migrar sin pérdida (§4.2). Riesgo aceptado por D6 | Prueba de esquema del JSON | propuesto (riesgo R1) |
| H7 | colisión | media | `ent.horario_atencion` (por sede, `dia_semana`/`hora_inicio`/`hora_fin`) | D3 guarda el horario de dependencia como texto en `ent.contacto` | Hay dos formas de expresar un horario | Documentar el alcance: `horario_atencion` = sede; contacto `horario` = dependencia (§4.2) | Revisión de esta tabla | propuesto (riesgo R2) |
| H8 | consistencia | media | `Dependencia.php` | No hay relación `contactos()` ni casts de JSON | La vista individual haría N+1 o leería JSON como texto | Relaciones y casts (§4.3) | Prueba con conteo de consultas | propuesto |
| H9 | usabilidad | media | `PanelReferenciasController.php:51-56`, `PanelTramiteController.php:179-182` | Los selectores del panel muestran solo `nombre` | Tres opciones idénticas «Oficina de Apoyo a la Gestión» | Etiqueta con la ruta: «Oficina de Apoyo a la Gestión — Secretaría de Salud» (§4.3) | Prueba del controlador | propuesto |
| H10 | documentación | baja | `catalogos-logica.ts:46` | Etiqueta «Valor (teléfono o correo)» | Con dirección y horario, la etiqueta queda incorrecta | «Valor» con ayuda según el tipo | Prueba de la lógica del panel | propuesto |
| H11 | infraestructura | media | down de M3 (§4.1) | Recrear `UNIQUE (nombre)` falla si ya hay nombres repetidos | El rollback con datos reales no es posible sin pérdida | `down()` comprueba y lanza una excepción específica con un mensaje claro | up → down → up en BD limpia; down con duplicados → excepción esperada | propuesto |

---

## 3. QA-UI

**No verificable.** Este cambio todavía no tiene interfaz construida. La vista individual (§4.6) y el formulario del
panel (§4.7) se validan cuando existan, contra:

- WCAG 2.1 AA / Res. 1519 de 2020, el Kit UI 9.2, las guías de accesibilidad y usabilidad;
- `15_Diseno_Frontend` y la referencia `https://www.monteria.gov.co/`.

| Criterio | Estado |
|---|---|
| Estados hover, focus, active y disabled visibles | no verificable |
| Errores accesibles sin perder datos (formulario del panel) | no verificable |
| Móvil, tablet y escritorio | no verificable |
| Sin desbordamiento horizontal | no verificable |
| Mensajes de éxito y error consistentes | no verificable |
| Modales con foco atrapado y cierre con Esc | no aplica (no hay modales previstos) |
| Listas largas con paginación o scroll | no verificable (H3 afecta al selector) |
| Prueba con lector de pantalla | no verificable |

Requisito anticipado para H9: la opción del selector debe leerse completa por lector de pantalla, con la ruta
(«— Secretaría de Salud») en el texto visible, no solo en `title`.

---

## 4. Correcciones propuestas

### 4.1 Migraciones (una por propósito)

| # | Archivo | Propósito | `down()` |
|---|---|---|---|
| M1 | `2026_12_05_000001_create_ref_tipos_dependencia.php` | Crea `ref.tipos_dependencia` con la misma forma que `ref.tipos_contacto`: `codigo` único, `nombre`, `descripcion`, `orden`, `esta_activo`, `fuente_legal`, `timestampsTz` | Borra la tabla |
| M2 | `2026_12_05_000002_ampliar_ent_dependencia.php` | Agrega `tipo_dependencia_id` (FK `restrictOnDelete` e índice), `mision` text, `vision` text, `secciones` json, `responsable_perfil` json y `fuente_url` varchar(2048), todas nulables | Borra la FK, el índice y las columnas |
| M3 | `2026_12_05_000003_unicidad_dependencia_por_padre.php` | Borra `dependencias_nombre_unique` y crea el índice de abajo | Ver H11 |
| M4 | `2026_12_05_000004_catalogos_tipos_dependencia_y_contacto.php` | Datos: 8 tipos de dependencia y 2 tipos de contacto (`direccion`, `horario`) | Borra solo los códigos que insertó, si ningún registro los usa |

```sql
-- M3 up. `dependencias_nombre_unique` es una RESTRICCIÓN (pg_constraint, contype = 'u'), no un índice suelto:
-- `DROP INDEX` falla. Verificado en la BD local y en la implementación del worktree (§12).
ALTER TABLE ent.dependencia DROP CONSTRAINT dependencias_nombre_unique;
CREATE UNIQUE INDEX dependencia_nombre_por_padre_unico
    ON ent.dependencia (entidad_id, dependencia_padre_id, nombre) NULLS NOT DISTINCT
    WHERE retirado_en IS NULL;
```

- `NULLS NOT DISTINCT` hace que dos dependencias raíz (`padre` nulo) de la misma entidad no puedan llamarse igual.
  Sin él, PostgreSQL trata cada `NULL` como distinto y permitiría el duplicado.
- M3 `down()`: si
  `SELECT nombre FROM ent.dependencia GROUP BY nombre HAVING count(*) > 1` devuelve filas, lanza
  `NombresDeDependenciaRepetidosException` con los nombres. Si no, borra el índice nuevo y recrea
  `UNIQUE (nombre)` con su nombre original. El motivo queda en un comentario dentro de la migración.
- Tipos de M4, sacados de los nombres oficiales del JSON: `despacho`, `secretaria`, `subsecretaria`, `direccion`,
  `oficina`, `alta_consejeria`, `gerencia`, `unidad_administrativa_especial`.
- M4 separa los datos de la estructura (regla 13). El precedente de `contactos_sedes_y_horarios.php`, que inserta
  catálogos en la misma migración que la estructura, no se repite.

### 4.2 Formato de los datos

**`secciones`**: se reutiliza la forma de `Politica::$secciones` (`Models/Politica.php:26`):

```json
[{ "id": "objetivos", "titulo": "Objetivos", "parrafos": ["…", "…"] }]
```

**`responsable_perfil`** (D6): usa los mismos nombres de campo que `per.formacion_academica` y
`per.experiencia_laboral`, para poder migrarlo a `per.*` sin transformar:

```json
{
  "formacion": [{ "titulo": "Abogado", "institucion": "Universidad del Magdalena" }],
  "experiencia": [{ "cargo": "Asesor jurídico", "entidad": "Gobernación del Magdalena", "desde": "2019-01-01", "hasta": null }]
}
```

No admite claves fuera de esta lista. No guarda documento de identidad, teléfono ni correo personal (Ley 1581 de 2012;
mismo criterio que `Support/Tramites/ContactoPublicable.php`).

**Dirección y horario** (D3): una fila de `ent.contacto` por cada uno, con `dependencia_id`, `tipo_contacto_id`
(`direccion` u `horario`) y el texto de la fuente en `valor` (máx. 240). `ent.horario_atencion` sigue siendo el horario
estructurado **de la sede**. El de la dependencia es texto publicado tal como lo da la fuente (H7).

### 4.3 Backend: piezas y responsabilidades

| Pieza | Cambio | Reutiliza |
|---|---|---|
| `App\Support\Contenido\ReglasDeSecciones` (nueva) | Reglas de validación y limpieza de párrafos vacíos de `secciones` | Se extrae de `ActualizarPoliticaRequest::prepareForValidation()`; políticas y dependencias la usan. **Commit de refactor aparte** |
| `App\Support\Dependencias\ReglasDePerfil` (nueva) | Reglas de `responsable_perfil` con claves en lista blanca | — |
| `GuardarDependenciaRequest` | `tipo_dependencia_id` (exists), `mision` y `vision` (`max:5000`, como `ActualizarEntidadRequest.php:36-37`), `secciones`, `responsable_perfil`, `fuente_url` (`url:https`, `max:2048`) y `Rule::unique` sobre (entidad, padre, nombre) entre activas, ignorando la propia fila | Devuelve 422 legible en lugar de un 500 por violar el índice |
| `Models\Dependencia` | Casts `secciones` y `responsable_perfil` a `array`. Relaciones `tipo()` y `contactos()`. Atributo `ruta` («Nombre — Padre») | Mismo patrón de casts que `Entidad.php:89-94` |
| `Models\TipoDependencia` (nueva) | Modelo de `ref.tipos_dependencia` | Igual que `TipoContacto` |
| `DependenciaResource` | Solo agrega `uuid` (ya está), `tipo` (código y nombre) y `ruta`. **No** agrega `secciones` ni `perfil` (H5) | — |
| `DependenciaDetalleResource` (nueva) | Todos los campos, más los contactos activos agrupados por tipo, el padre y las hijas | Usa `ContactoResource` |
| `CatalogoPublicoRepository::dependencia(string $uuid)` | Carga con `with(['tipo', 'padre', 'hijas', 'contactos.tipo'])`, solo activas | Evita N+1 (H8) |
| `PanelReferenciasController`, `PanelTramiteController::dependencias()` | La etiqueta usa `ruta` (H9) | — |
| `EntidadRepository` | Sin cambios | — |

### 4.4 API

| Método y ruta | Cambio |
|---|---|
| `GET /api/v1/dependencias` | Sin cambio de forma. Agrega `tipo` y `ruta` |
| `GET /api/v1/dependencias/opciones` (nueva) | Lista sin paginar de activas (`uuid`, `ruta`) para selectores. Corrige H3. Mismo `throttle` que las lecturas públicas |
| `GET /api/v1/dependencias/{uuid}` (nueva) | Detalle para la vista individual; 404 si está retirada o no existe |
| `POST` de radicación PQRSD | Nuevo campo `dependencia_uuid`. El campo `dependencia` (nombre) se sigue aceptando mientras el sitio migra y responde 422 «La dependencia es ambigua; elíjala de la lista» si el nombre coincide con más de una activa. `PqrsdRepository::buscarIdDeDependencia(string $nombre)` pasa a `buscarIdPorUuid(string $uuid)` (H1) |
| Panel `/catalogos/dependencias` | Acepta los campos nuevos |

El cambio en la radicación de PQRSD toca un **contrato que otros consumen** (riesgo, ítem 3). Por eso el campo
antiguo se mantiene durante una versión.

### 4.5 Seeders (trabajo del worktree `directorios-monteria`)

- `estructura_organizacional.json`: cada dependencia lleva `clave` (identificador local del archivo, no va a la BD),
  `padre` apunta a una `clave`, y se agregan `tipo`, `mision`, `vision`, `secciones`, `responsable_perfil`,
  `fuente_url`, `direccion` y `horario`. Los 5 nombres con sufijo vuelven a su nombre oficial.
- `EstructuraOrganizacionalSeeder`: resuelve el padre por `clave` y la fila existente por (entidad, padre, nombre).
  Conserva `nombre_anterior` para renombrar las 13 dependencias cortas del SUIT **sobre la misma fila** (los trámites
  apuntan por id). Dirección y horario se siembran con `sembrarContactos()`, ampliado a los tipos nuevos.
- `TramiteSeeder.php:284`: sustituye `where('nombre')->value('id')` por un buscador común,
  `DependenciaRepository::buscarUnicaPorNombre(int $entidadId, string $nombre)`, que lanza
  `DependenciaAmbiguaException` si hay más de una activa. Lo usan también los demás seeders. Los nombres de
  `DependenciaDeTramite` son de secretarías, que no se repiten.

### 4.6 Sitio

- Página `/dependencias/[uuid]`: misión, visión, funciones, secciones, contactos (teléfono, correo, dirección,
  horario), responsable con su perfil y enlace a la fuente. Responde a la petición anterior del usuario de tener «una
  vista individual» por dependencia.
- `dependencias.vue` y el organigrama enlazan a esa página.
- `realizar-una-peticion.vue`: lee `/dependencias/opciones`, muestra `ruta` y envía `dependencia_uuid` (H1, H3).

### 4.7 Panel

- `catalogos-logica.ts`: nuevos campos `tipo_dependencia_id` (selección, fuente `tiposDependencia`), `mision` y
  `vision` (área), `fuente_url` (texto). Nueva fuente `tiposDependencia` en `api/referencias.ts`.
- Editor de `secciones`: se extraen `SeccionEditable`, `parrafosDesdeTexto`, `textoDesdeParrafos` e `idDeApartado` de
  `politicas-logica.ts` a `utils/secciones.ts` (commit de refactor aparte) y lo usan los dos formularios.
- Editor de `responsable_perfil`: listas repetibles de formación y experiencia.

---

## 5. Matriz de trazabilidad

| Requisito | Diseño | Código | Prueba | Infraestructura |
|---|---|---|---|---|
| Ley 1712 / Matriz 1.1.a «Misión y visión» por dependencia | M2 `mision`, `vision` | `GuardarDependenciaRequest`, `DependenciaDetalleResource` | `PanelDependenciaTest`, `DependenciaPublicaTest::detalle` | M2 |
| Matriz 1.1.b «Funciones y deberes»; RF-F1-02 | Columna `funciones` (existe) + `secciones` | Ídem | Ídem | M2 |
| Matriz 1.2 / 1.2.a «Estructura orgánica – organigrama»; RF-F1-03 | Unicidad por padre (M3); `tipo` (M1) | Seeder, `/dependencias/opciones` | `MigracionUnicidadDependenciaTest`, `EstructuraOrganizacionalSeederTest` | M1, M3 |
| Matriz 1.5.3 «Formación académica» | `responsable_perfil` | `ReglasDePerfil` | `ReglasDePerfilTest` | M2 |
| Matriz: «ubicación de sus sedes y áreas … horas de atención» | Contactos `direccion` y `horario` | `sembrarContactos()`, `DependenciaDetalleResource` | `DependenciaPublicaTest::contactos` | M4 |
| D2 nombres sin sufijo | M3 | JSON sin sufijos | Prueba de duplicado bajo padres distintos → 201; bajo el mismo padre → 422 | M3 |
| D7 trámites conservan su dependencia | Renombrado sobre la misma fila | `EstructuraOrganizacionalSeeder`, `TramiteSeeder` | `TramiteSeederTest`: 91 de 123 antes y después | — |
| D7 up → down → up | `down()` de M1–M4 | Migraciones | Comandos de §8 | BD de pruebas |

---

## 6. Matriz de consistencia y colisiones

| Se comparó | Colisión | Resolución |
|---|---|---|
| Nueva unicidad ↔ búsquedas por nombre (PQRSD, seeders) | H1, H2 | `uuid` en API; `clave` y buscador común en seeders |
| `responsable_perfil` ↔ `per.formacion_academica` / `per.experiencia_laboral` | H6 | D6 manda; mismos nombres de campo; riesgo R1 |
| `responsable_nombre`/`responsable_cargo`/`responsable_id` ↔ `responsable_perfil` | El perfil no repite nombre ni cargo | El perfil guarda solo formación y experiencia |
| Contacto `horario` ↔ `ent.horario_atencion` | H7 | Alcances separados: dependencia vs. sede |
| `DependenciaResource` ↔ `/entidad` y selector PQRSD | H5 | Resource de detalle aparte |
| Paginación pública ↔ número de dependencias | H3 | `/dependencias/opciones` |
| `secciones` de dependencia ↔ `secciones` de política | Dos validaciones iguales | `ReglasDeSecciones` compartida |
| Trigger `ent.validar_dependencia()` ↔ nueva unicidad | Ninguna: el trigger valida entidad, ciclos y profundidad | Sin cambios |
| Índice `dependencia_responsable_activo_unico` ↔ M3 | Ninguna | Sin cambios |

---

## 7. Reporte de `sdd-verify`

| Campo | Valor |
|---|---|
| Estado | **BLOQUEADO** |
| Motivo | La skill (`~/.config/opencode/skills/sdd-verify/SKILL.md`) exige que todas las tareas estén completas y que la verificación se haga con pruebas ejecutadas: «If any task is pending, return `blocked`». Este documento es el diseño; no hay implementación. No existe un ejecutable `gentle-sdd-verify` en el `PATH`; la skill se lanza como subagente. |
| Recomendación | Ejecutar `sdd-verify` al cerrar las tareas de §10 contra este documento, `docs/sdd/specs/f1-entidad-dependencias.md` y el feature document del worktree. |

---

## 8. Pruebas y verificación

Ejecutar en el contenedor del backend contra la BD de pruebas:

```bash
# up → down → up de las migraciones nuevas
php artisan migrate --step
php artisan migrate:rollback --step=4
php artisan migrate --step

# Índice real después del up
psql -c "\d ent.dependencia"

# Trámites con dependencia antes y después de sembrar (deben coincidir: 91 en la BD local)
psql -c "select count(*) from tramites where deleted_at is null and dependencia_id is not null"
php artisan db:seed --class=SedeSeeder
psql -c "select count(*) from tramites where deleted_at is null and dependencia_id is not null"

# Pruebas
php artisan test --filter='Dependencia|Pqrsd|TramiteSeeder|EstructuraOrganizacional|Politica'
php artisan test
```

Pruebas nuevas, una por regla:

1. Dos dependencias activas con el mismo nombre y padres distintos se crean (201).
2. Mismo nombre bajo el mismo padre y la misma entidad → 422 (no 500).
3. Dos raíces con el mismo nombre en la misma entidad → 422 (`NULLS NOT DISTINCT`).
4. Una retirada no impide crear otra con su nombre (D5).
5. PQRSD con `dependencia_uuid` queda en esa dependencia; con un nombre ambiguo → 422.
6. `/dependencias/opciones` devuelve todas las activas (más de 50).
7. `/dependencias/{uuid}` devuelve los contactos `direccion` y `horario`; una retirada → 404.
8. `responsable_perfil` con una clave fuera de la lista → 422.
9. `down()` de M3 con nombres repetidos lanza `NombresDeDependenciaRepetidosException`.
10. Regresión: políticas siguen validando `secciones` igual después del refactor.

---

## 9. Riesgos residuales

| ID | Riesgo | Responsable | Condición de cierre |
|---|---|---|---|
| R1 | `responsable_perfil` y `per.*` divergen | Usuario (decisión D6) | Decidir si el perfil migra a `per.*` cuando el responsable se registre como servidor |
| R2 | Dos formas de horario (texto por dependencia, estructurado por sede) | Equipo backend | Documentado en `ent.contacto`; revisar si la Entidad pide horario estructurado por dependencia |
| R3 | El rollback de M3 no es posible con nombres repetidos | Equipo de despliegue | Aceptado y documentado en la migración |
| R4 | Clientes que envían `dependencia` por nombre en la PQRSD | Equipo sitio | Retirar el campo antiguo cuando el sitio envíe solo `dependencia_uuid` |
| R5 | El trabajo de `directorios-monteria` no tiene commits | Usuario | Autorizar commits de esa rama antes de aplicar §4.5 |

---

## 10. Tareas y checklist de aceptación

| ID | Tarea | Riesgo | Commit |
|---|---|---|---|
| T1 | Refactor: `ReglasDeSecciones` (backend) y `utils/secciones.ts` (panel), sin cambiar comportamiento | ítem 6 no aplica: hay pruebas de políticas | `refactor(politicas): extrae reglas de secciones` |
| T2 | M1 + M4 + `TipoDependencia` | — | `feat(dependencias): catálogo de tipos` |
| T3 | M2 + modelo + request + resources | ítem 3 (contrato de panel) | `feat(dependencias): misión, visión, secciones y perfil` |
| T4 | M3 + regla `unique` + `down()` protegido | ítem 1 (índice sobre datos existentes) | `feat(dependencias): unicidad por padre` |
| T5 | PQRSD por `uuid` + `/dependencias/opciones` | ítem 3 (contrato público) | `fix(pqrsd): identifica la dependencia por uuid` |
| T6 | Seeders (JSON sin sufijos, `clave`, buscador común) | — | `feat(seeders): estructura oficial sin sufijos` |
| T7 | Sitio: vista `/dependencias/[uuid]` y selector PQRSD | — | `feat(sitio): ficha de dependencia` |
| T8 | Panel: campos nuevos y editores | — | `feat(panel): campos de dependencia` |

- [ ] up → down → up sin errores en BD limpia
- [ ] 91 trámites con dependencia antes y después de sembrar
- [ ] Nombres oficiales sin sufijo en la BD
- [ ] Pruebas 1–10 en verde; suite completa en verde
- [ ] Typecheck y lint de backend, panel y sitio
- [ ] QA-UI de §3 diligenciado sobre T7 y T8
- [ ] `sdd-verify` ejecutado y su reporte anexado (§7)

---

## 11. Preguntas abiertas

1. ¿El campo `dependencia` (nombre) de la PQRSD se mantiene una versión, o el sitio y la API cambian a la vez (R4)?
2. ¿Se autorizan los commits del worktree `directorios-monteria` para construir sobre ese seeder (R5)?
3. ¿Tipo como enum + columna `tipo` (lo implementado) o catálogo `ref.tipos_dependencia` (D4)? Ver §12.3, C1.
4. ¿El `down` de la unicidad renombra los repetidos con su id (lo implementado) o falla con una excepción (H11)?
   Ver §12.3, C2.
5. ¿Se autoriza descargar el PDF de oferta institucional y directorio (51,3 MB) de santamarta.gov.co?
6. ~~Teléfonos móviles institucionales~~: cerrada por D8 y D9 (§14.7).
7. ~~Direcciones en conflicto de INRED, SETP e INDETUR~~: cerrada por D10 (§14.7).

---

## 12. Avance de implementación (sesión posterior)

Reporte de otra sesión, **verificado aquí** contra el worktree `sede-worktrees/directorios-monteria`, rama
`fix/directorios-referencia-monteria`, base `6a86ec6` (= `develop`). Nada tiene commit. Feature document:
`odd/tasks/estructura-real-santa-marta.md` (tareas T1–T11, specs S1–S11).

### 12.1 Investigación de santamarta.gov.co (según el reporte; no repetida aquí)

| Fuente | Qué aporta |
|---|---|
| /gabinete y perfiles | Responsable, cargo, foto, «Formación» y «Experiencia». Varios perfiles son plantillas vacías |
| Páginas de cada dependencia | Secciones propias: Misión, Visión, Objetivo, Alcance, información de interés, marco normativo, deberes |
| SVG oficial del organigrama | Jerarquía y niveles; los sectores del «Nivel de Coordinación» |
| «Directorio de dependencias y entidades descentralizadas» (transparencia) | La fuente más completa: teléfono, correos, dirección y horario por dependencia |
| Lista de /dependencias | Dos páginas que no salen del gabinete: ESSMAR (`…-0`) y Subsecretaría de Desarrollo Rural |
| PDF de oferta institucional y directorio | **No descargado**: pesa 51,3 MB y requiere permiso (pregunta 5) |

Datos que la fuente no publica y **no se inventan**: responsable de la Alta Consejería para la Sierra Nevada y la Zona
Rural; páginas de Hacienda y de la Sierra con texto de relleno. La CSP del sitio solo admite imágenes propias
(`img-src 'self' data:`), así que el responsable se muestra con avatar de iniciales, sin enlazar fotos del portal.

Supuestos registrados en el feature document:

- **A3**: los sectores del organigrama se modelan como dependencias de tipo `sector`. Protocolo y Gerencia de Ciudad
  cuelgan del Despacho (ubicación inferida y declarada en `procedencia`).
- **A4**: inspecciones, comisarías, alcaldías de localidad y Casa de Justicia no se cargan (solo están en el directorio
  de contacto). «Alcaldía Local 1-3», heredadas del SUIT, se retiran.
- **A5**: avatar de iniciales en lugar de fotos.

### 12.2 Hecho y verificado

| Pieza | Archivo | Verificación hecha aquí |
|---|---|---|
| Migración única | `backend/database/migrations/2026_12_05_000001_dependencia_ficha_completa.php` | Leída. Agrega `tipo` varchar(40), `mision`, `vision`, `secciones` jsonb, `responsable_perfil` jsonb, `fuente_url` varchar(500); `DROP CONSTRAINT dependencias_nombre_unique`; índice único parcial `(COALESCE(entidad_id,0), COALESCE(dependencia_padre_id,0), nombre) WHERE retirado_en IS NULL`; tipos de contacto `direccion` y `horario` con `insertOrIgnore` |
| Enum | `backend/app/Enums/TipoDependencia.php` | Leído. 12 casos: despacho, consejo, sector, secretaria, subsecretaria, direccion, oficina, gerencia, consejeria, unidad, instituto, descentralizado; `etiqueta()` y `valores()` |
| Modelo | `backend/app/Models/Dependencia.php` | Leído. Casts (`tipo` → enum, JSON → array), `scopeActivas`, `ancestros()`, `perfilDelResponsable()`, `seccionesPublicadas()`, relación `contactos()` (cierra H8) |
| Endpoint de detalle | `GET /api/v1/dependencias/{uuid}` en `routes/api.php`; `DependenciaPublicaController::show`; `CatalogoPublicoService`/`Repository::buscarDependencia()` | Leído. `whereUuid`, `throttle:lecturas-publicas`, carga `entidad`, `padre.padre.padre.padre`, `hijas` activas y `contactos.tipo` activos (sin N+1) |
| Resources | `DependenciaFichaResource`, `DependenciaEnlaceResource`, `DependenciaPanelResource` (nuevos); `DependenciaResource` (listado, agrega `tipo` y `tipo_etiqueta`) | Archivos presentes. El listado sigue liviano (cierra H5) |
| Validación del panel | `GuardarDependenciaRequest.php` | Leída. `tipo` con `Rule::enum`, `mision`/`vision` `max:10000`, `fuente_url` `url:https`, `secciones.*`, `responsable_perfil.*` |
| Pruebas | `DependenciaFichaEsquemaTest`, `DependenciaFichaPublicaTest`, `CatalogosPanelTest`, `CatalogoPublicoTest` | **Ejecutadas aquí: 37/37 pasan, 146 aserciones** (`php artisan test --filter=…`, BD `sede_pruebas`). Aviso del entorno: la BD de pruebas tiene una discordancia de *collation* (2.43 vs 2.44); no afecta el resultado |
| Contrato | `contract/openapi.yaml` | **Falla**: `DerivaDelContratoTest::test_ninguna_ruta_de_la_api_queda_fuera_del_contrato` → «GET /api/v1/dependencias/{uuid} … el contrato no declara». Ejecutado aquí |

PHPStan y la suite completa **no se ejecutaron** después de estos cambios (ni en la otra sesión ni aquí).

### 12.3 Diferencias con este diseño

| ID | Diseño (§4) | Implementado | Evaluación |
|---|---|---|---|
| C1 | D4: catálogo `ref.tipos_dependencia` con FK | Enum PHP + columna `tipo` varchar(40) | Contradice D4. El enum es razonable (el docblock lo justifica: cambia por acto de reestructuración, no a diario), pero **la BD no restringe el valor**: no hay CHECK, solo la validación del panel. Si se queda el enum, agregar `CHECK (tipo IN (…))`. Decisión del usuario (pregunta 3) |
| C2 | H11: `down()` falla con excepción si hay repetidos | `down()` agrega ` (id)` a los repetidos y restaura `UNIQUE (nombre)` | No pierde filas, pero **cambia datos** y vuelve a crear sufijos; un `up` posterior no los quita. up → down → up no es idempotente con datos reales. Decisión del usuario (pregunta 4) |
| C3 | Una migración por propósito (M1–M4) | Una sola migración: columnas + unicidad + datos de catálogo | Incumple la regla 13 («sin manipulación de datos en migraciones estructurales»). Hay precedente en `contactos_sedes_y_horarios.php`. Propuesta: separar los tipos de contacto en una migración de datos |
| C4 | `NULLS NOT DISTINCT` | `COALESCE(…, 0)` en un índice de expresiones | Equivalente en efecto. Válido |
| C5 | `responsable_perfil` con objetos alineados a `per.*` (`titulo`, `institucion`, `cargo`, `entidad`, fechas) | `{formacion: list<string>, experiencia: list<string>, resumen: list<string>}` | Más fiel a la fuente (texto libre), pero no se puede migrar a `per.*` sin transformar. Aumenta R1 |
| C6 | `secciones` con la forma de `Politica` (`id`, `titulo`, `parrafos`) | Sin `id` | No reutiliza `ReglasDeSecciones` ni el editor de políticas. Sin `id` no hay anclas estables para los apartados |
| C7 | `fuente_url` hasta 2048 | 500 | Válido para las URLs de la fuente |

### 12.4 Hallazgos nuevos

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H12 | infraestructura | alta | `contract/openapi.yaml` | `DerivaDelContratoTest` falla (ejecutado) | CI rojo; el endpoint no está documentado | Declarar `GET /dependencias/{uuid}` y los campos nuevos de `DependenciaItem` y del panel | `php artisan test --filter=DerivaDelContrato` en verde | propuesto |
| H13 | bug | alta | `GuardarDependenciaRequest.php` | No hay regla `unique` sobre (entidad, padre, nombre) | Un nombre repetido bajo el mismo padre llega al índice y responde 500 en vez de 422 | `Rule::unique` con `where` de entidad, padre y `retirado_en IS NULL`, ignorando la propia fila | Prueba: duplicado bajo el mismo padre → 422 | propuesto |
| H14 | seguridad | media | `GuardarDependenciaRequest.php` (`responsable_perfil` => `array`) | La regla no limita las claves del arreglo | Una clave fuera de `formacion`/`experiencia`/`resumen` podría guardarse en la columna y publicarse (riesgo de datos personales, Ley 1581) | `array:formacion,experiencia,resumen` | Prueba: clave extra → 422. **No probado aún** | propuesto |
| H15 | consistencia | media | `tipo` varchar sin CHECK | Ver C1 | Un valor escrito fuera del panel (seeder, SQL) no se rechaza y `TipoDependencia::from()` fallaría al leerlo | CHECK con los valores del enum, o catálogo (D4) | Prueba de esquema | propuesto |
| H16 | colisión | crítica | `RadicarPqrsdRequest.php:77,155-166` (worktree) | Sigue validando por nombre | H1 no está resuelto en la implementación; con nombres repetidos ya es posible el error | §4.4 | Prueba 5 de §8 | propuesto |
| H17 | bug latente | alta | `realizar-una-peticion.vue` | Sigue sin `/dependencias/opciones` | H3 no resuelto | §4.4 | Prueba 6 de §8 | propuesto |

### 12.5 Pendiente (orden del reporte, con lo que añade este documento)

1. **Contrato** (H12): declarar `GET /dependencias/{uuid}` y los campos nuevos.
2. **Correcciones del backend**: H13, H14, H15 y, según las respuestas, C1–C3.
3. **PQRSD por `uuid` y selector completo** (H16, H17).
4. **Datos reales v2**: JSON solo con dependencias reales, sectores del organigrama, nombres sin sufijo y `clave` para
   el padre (§4.5); sembrador en clases separadas; retirar «Alcaldía Local 1-3»; dirección y horario como contactos;
   limpiar la BD local, que tiene filas de la primera versión.
5. **Sitio**: índice `/dependencias` resumido y ficha `/dependencias/[uuid]`; extender `fichaDeRuta` para la miga;
   componentes compartidos (avatar de iniciales, etiqueta de tipo); organigrama por niveles y tipos. Antes de tocar
   estilos: autorización de diseño (regla 62 de `sitio/AGENTS.md`) y solo tokens de `tokens.css`.
6. **Panel**: tipo, misión, visión y fuente en el formulario. Secciones y perfil siguen sin editor (§4.7).
7. **Calidad**: PHPStan, suites completas de backend, panel y sitio; axe; capturas en móvil, tablet y escritorio;
   puerta visual; QA-UI de §3; `sdd-verify` (§7).

---

## 13. Análisis a profundidad (segunda pasada, 2026-12-02)

Revisión del resto del worktree `directorios-monteria` que la §12 no cubrió: resources y controlador nuevos, datos
sembrados, seeders, sitio y diseño 01. Se ejecutaron las herramientas que ninguna sesión había corrido.

### 13.1 Herramientas ejecutadas

| Herramienta | Comando | Resultado observado |
|---|---|---|
| PHPStan | `vendor/bin/phpstan analyse --memory-limit=2G` (backend) | **Falla: 6 errores**, todos en pruebas nuevas: `DependenciaFichaPublicaTest.php:147` (2, plantilla de `collect`) y `DependenciaFichaEsquemaTest.php:104-105` (4, acceso a índice posiblemente inexistente y `?->` sobre `mixed`) |
| Pruebas del sitio | `npx vitest run` (sitio) | **57 archivos, 1181 pasan, 14 omitidas** |
| Typecheck del sitio | `npx nuxi typecheck` | Sin errores; **aviso**: «Duplicated imports "ResultadoBusqueda"» entre `composables/resultadosBusqueda.ts:24` y `utils/organigrama.ts:8` |
| Suite completa del backend | `php artisan test` | 1255 pruebas: 1231 pasan, 9 fallan (2 por este cambio, 7 de entorno), 15 omitidas. Ver §13.5 |
| Contrato | `php artisan test --filter=DerivaDelContrato` | Falla (H12, §12.4) |

### 13.2 Datos sembrados (`estructura_organizacional.json`, versión 1)

Análisis del archivo con un script de solo lectura:

| Medida | Valor |
|---|---|
| Dependencias de la Alcaldía | 64 |
| Entidades adscritas | 6: INDETUR, INRED, DADSA, SETP, EDUS, ESSMAR |
| Padres sin resolver / padre declarado después del hijo | 0 / 0 |
| Sin responsable | 38 de 64 |
| Sin `fuente_url` | 40 de 64 |
| Texto «lorem» | 0 |
| Campos nuevos (`tipo`, `mision`, `vision`, `secciones`, `responsable_perfil`, `direccion`, `horario`, `clave`) | **ninguno**: el archivo es de la versión 1. La v2 está pendiente (§12.5, paso 4) |
| Teléfonos móviles (10 dígitos que empiezan por 3) | **2**: DADSA `316 249 5492`, EDUS `313 456 7852` |
| Correo de atención con nombre de persona | INRED `hideraldo.espinosa@santamarta.gov.co` |

### 13.3 Hallazgos nuevos

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H18 | seguridad | alta | `EstructuraOrganizacionalSeeder.php:156-158` (contactos) y `:188-191` (teléfono de la adscrita) | El seeder no usa `ContactoPublicable` (`grep` sin resultados); el JSON trae los dos móviles de §13.2 | Se publicarían números que pueden ser personales. Contradice la regla ya escrita en `Support/Tramites/ContactoPublicable.php` (Ley 1581 de 2012) | Pasar cada teléfono por `ContactoPublicable::telefono()` antes de sembrar, en contactos y en `ent.entidad.telefono` | Prueba: un móvil en el JSON no crea contacto ni llena `telefono` | propuesto |
| H19 | seguridad | media | JSON, INRED `correo_atencion` | Correo con nombre y apellido de una persona | Se publica como correo de atención de la entidad un buzón personal | Confirmar con la Entidad un buzón institucional; mientras tanto no sembrarlo | Revisión del JSON v2 | bloqueado (dato de la Entidad) |
| H20 | prueba | media | `DependenciaFichaPublicaTest.php:147`, `DependenciaFichaEsquemaTest.php:104-105` | PHPStan, 6 errores (§13.1) | CI con PHPStan falla | Corregir los tipos en las pruebas (sin `@phpstan-ignore`) | `phpstan analyse` sin errores | propuesto |
| H21 | consistencia | media | `sitio/app/components/TarjetaDependencia.vue:75,80,93`; `OrganigramaInteractivo.vue:132-289` | `var(--govcolor-cobalt, #0943b5)` y similares: el respaldo es un hex en crudo | Incumple `sitio/AGENTS.md:63` («Un color no se escribe en crudo fuera de `tokens.css`»). Además usan la capa `--govcolor-*` y no los tokens semánticos `--color-*` | Quitar los respaldos y usar tokens semánticos de `tokens.css` | `grep -E "#[0-9a-fA-F]{3,6}"` sin resultados en esos archivos | propuesto |
| H22 | colisión | baja | `utils/organigrama.ts:8` y `composables/resultadosBusqueda.ts:24` | Aviso del typecheck: dos `export interface ResultadoBusqueda`; Nuxt ignora el del composable en las importaciones automáticas | Hoy no rompe (ningún otro archivo usa el nombre), pero cualquier uso automático tomará el tipo equivocado | Renombrar el del organigrama, p. ej. `ResultadoBusquedaArbol` | Typecheck sin el aviso | propuesto |
| H23 | cumplimiento normativo | media | `pages/transparencia/informacion-entidad/organigrama.vue` | Sin `<img>`, sin `url_organigrama`, sin enlace «Descargar»; diseño 01 §5.2 pide la imagen oficial con `alt` y enlace de descarga con formato y peso | Matriz 1.2.a «Organigrama»: falta el documento oficial. La lista anidada accesible sí existe (`OrganigramaInteractivo.vue:117-120`, `NodoOrganigrama.vue:41-45` con `aria-expanded`) | Agregar imagen y enlace desde `ent.entidad.url_organigrama` | Prueba de página: la imagen tiene `alt` y el enlace muestra formato y peso | propuesto |
| H24 | consistencia | media | `DependenciaPanelResource.php` (`secciones` ⇒ `seccionesPublicadas()`, perfil ⇒ `perfilDelResponsable()`) | El panel recibe los datos ya filtrados (sin apartados vacíos) | Cuando exista el editor, un apartado guardado sin párrafos desaparecerá al abrirlo y se perderá al guardar | El panel debe recibir la columna tal cual; el filtrado es solo para el sitio | Prueba: apartado sin párrafos sobrevive a abrir y guardar en el panel | propuesto |
| H25 | consistencia | baja | `DependenciaFichaResource.php` (`'adscritas' => …hijas`) | Llama «adscritas» a las dependencias hijas | En el mismo cambio, «entidades adscritas» son otra cosa (`ent.entidad` con `entidad_padre_id`, S3). Dos significados para una palabra en el contrato público | Renombrar a `hijas` o `dependencias_internas` antes de declararlo en el contrato (H12) | Contrato y pruebas con el nombre nuevo | propuesto |
| H26 | colisión | media | `TramiteSeeder.php` (diff): `whereIn('nombre', nombresPosibles(...))->value('id')` | Sin filtro de entidad, sin `activas()` y sin orden | Con nombres repetidos (que ahora la BD permite), toma una fila arbitraria, incluso una retirada o de una entidad adscrita | Buscador común `buscarUnicaPorNombre()` con entidad raíz y activas (§4.5) | Prueba con un homónimo en una adscrita | propuesto |
| H27 | requisito | baja | Diseño 01 líneas 298-299 vs. `ref.tipos_contacto` | El diseño nombra `telefono_area` y `correo_area`; los códigos reales son `telefono` y `correo` | Diferencia previa a este cambio entre diseño y código | Actualizar el diseño 01 con los códigos reales | Revisión del documento | propuesto |
| H28 | requisito | media | Diseño 01 §5.5 (`/servidores?dependencia=`) y vista `per.v_servidor_publico` (`d.nombre AS dependencia`) | El directorio de servidores expone y filtra la dependencia por nombre | Con nombres repetidos, tres «Oficina de Apoyo a la Gestión» indistinguibles en el filtro y en la tabla | Exponer `uuid` y la ruta («— Secretaría de Salud») en la vista y en el filtro | Prueba del filtro con homónimos | propuesto |

### 13.4 Lo que la segunda pasada confirma como correcto

- Los resources nuevos componen `DependenciaResource` en vez de heredarlo (las clases son `final`), y el detalle
  precarga todo lo que usa (`CatalogoPublicoRepository::buscarDependencia`): sin N+1.
- `GET /dependencias/{uuid}` valida el formato (`whereUuid`), aplica `throttle:lecturas-publicas` y responde 404 para
  retiradas o inexistentes.
- El organigrama tiene la versión en texto obligatoria: lista anidada con botones nativos y `aria-expanded`.
- `TramiteSeeder` conserva el vínculo cuando la estructura oficial renombra la fila
  (`test_asigna_la_dependencia_aunque_ya_tenga_su_nombre_oficial`), y `EstructuraOrganizacionalSeeder` tiene
  `test_conserva_el_id_de_las_dependencias_que_ya_tienen_tramites`. Falta una prueba que cuente los 91 vínculos con
  todos los datos (D7).
- El esquema tiene 8 pruebas, incluidas up → down → up y homónimos bajo padres distintos.

### 13.5 Suite completa del backend

`php artisan test` en el worktree (BD `sede_pruebas`), 310 s: **1255 pruebas, 1231 pasan, 9 fallan, 15 omitidas**.

| Prueba que falla | Causa observada | ¿La causa este cambio? |
|---|---|---|
| `DerivaDelContratoTest::test_ninguna_ruta_de_la_api_queda_fuera_del_contrato` | `GET /api/v1/dependencias/{uuid}` sin operación en el contrato | **Sí** (H12) |
| `LimiteLecturasPublicasTest::test_solo_las_lecturas_publicas_cambian_de_limite` | La lista esperada de rutas con `throttle:lecturas-publicas` no incluye `v1.dependencias.show` | **Sí** (H29) |
| `ContratoServidorTest` (2), `PanelServidorTest` (3) | `MissingAppKeyException: No application encryption key has been specified` | No: falta `APP_KEY` en el entorno del worktree. No se comparó contra `develop` |
| `LimitesPorRolTest` (2) | Espera la BD `sede_pruebas` y lee `sede_f3_check`; 6 filas de ajustes del rol en vez de 1 | No: configuración del clúster local (ya anotado en L6 del feature document). No se comparó contra `develop` |

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H29 | prueba | alta | `tests/Feature/Api/V1/LimiteLecturasPublicasTest.php` | Falla con la ruta nueva `v1.dependencias.show` en la lista real | CI rojo | Agregar `v1.dependencias.show` a la lista esperada (la ruta sí debe llevar el límite de lecturas públicas) | La prueba pasa | propuesto |

Para descartar las 7 fallas de entorno hay que repetir la suite con `APP_KEY` definido y la BD de pruebas correcta, o
correr las mismas pruebas sobre `develop` y comparar.

### 13.6 Orden de corrección recomendado

1. H18 y H19 (datos personales) antes de sembrar en cualquier entorno compartido.
2. H12 (contrato), H29 (límite de lecturas) y H20 (PHPStan): CI en verde.
3. H13, H14, H15, H24, H25, H26: backend coherente antes de construir el panel y la ficha.
4. H16, H17, H28: identificar dependencias por `uuid` en PQRSD y en el directorio de servidores.
5. H21, H22: sitio. (H23 queda fuera de alcance: ver §14.1.)
6. H27: actualizar el diseño 01.

---

## 14. Investigación de los hallazgos (tercera pasada, 2026-12-02)

Cada hallazgo de §12–§13 se investigó con evidencia nueva: ejecución de pruebas sobre `develop`, prueba del validador
real y consulta de santamarta.gov.co y de los sitios oficiales de DADSA y EDUS. Las URLs consultadas están en §14.5.

### 14.1 Fuera de alcance por decisión del usuario

| ID | Decisión | Estado |
|---|---|---|
| H23 | «excepto el 4 no lo revises o corrijas, porque se va a hacer el organigrama de manera propia y digital» (`http://localhost:3017/transparencia/informacion-entidad/organigrama`). No se agrega la imagen ni el PDF oficial | **Fuera de alcance** |

### 14.2 Estado de cada hallazgo después de investigar

| ID | Investigación hecha | Resultado | Estado nuevo |
|---|---|---|---|
| H12 | Suite completa (§13.5) | Confirmado: la ruta falta en el contrato | propuesto |
| H13 | Lectura de `GuardarDependenciaRequest.php` del worktree | No hay regla `unique`; el índice responde con una excepción de BD | propuesto |
| H14 | **Prueba del validador real** en el worktree (`Validator::make` con las mismas reglas): entrada `{"formacion": ["Abogado"], "documento": ["1082000000"]}` | **Confirmado.** `fails() = false` y `validated()` devuelve también `documento`. Un número de identificación se guardaría y se publicaría. Severidad sube a **alta** | propuesto |
| H18 | Sitios oficiales (§14.3) | **Matizado**: no todos los móviles son personales. Ver §14.3 | propuesto, con decisión (P6) |
| H19 | santamarta.gov.co/entidades y organigrama | **Resuelto con evidencia**: `hideraldo.espinosa@…` es el buzón con el nombre del director de INRED (Hideraldo Altair Espinosa Viloria, organigrama). El correo institucional publicado es `atencionalciudadano@inredsantamarta.gov.co` | propuesto (reemplazar en el JSON) |
| H20 | PHPStan (§13.1) | Confirmado: 6 errores en pruebas nuevas | propuesto |
| H21 | `grep` (§13.3) | Confirmado | propuesto |
| H22 | Typecheck (§13.1) | Confirmado como aviso | propuesto |
| H24, H25 | Lectura de los resources | Confirmados | propuesto |
| H26 | Diff de `TramiteSeeder.php` | Confirmado: `whereIn('nombre', …)->value('id')` sin entidad, sin `activas()`, sin orden | propuesto |
| H27, H28 | Diseño 01 y vista `per.v_servidor_publico` | Confirmados | propuesto |
| H29 | Suite completa | Confirmado: causado por la ruta nueva | propuesto |
| Fallas «de entorno» (§13.5) | Mismas pruebas sobre `develop` (`/home/sacunapolo/Documentos/sede/backend`): 29 pruebas, 27 pasan | `ContratoServidorTest` y `PanelServidorTest` **pasan en `develop`**: sus 5 fallas en el worktree (`MissingAppKeyException`) son de la configuración del worktree, no del código. `LimitesPorRolTest` (2) **también falla en `develop`**: es previa a este cambio | Descartadas como regresión. El `.env` del worktree no se leyó (permiso denegado), así que la falta de `APP_KEY` se deduce del mensaje de la excepción |

### 14.3 Teléfonos móviles (H18): lo que publica cada fuente oficial

| Número | Fuente | Cómo aparece | Conclusión |
|---|---|---|---|
| 316 249 5492 (DADSA) | dadsa.gov.co (inicio y /contacto) | «**Teléfono**: 316 249 5492 – (605) 430 3090», sin nombre de persona | Línea **institucional** de la entidad, publicada por ella misma |
| 316 249 5492 | santamarta.gov.co/localizacion-… | Teléfono de DADSA | Coincide |
| 316 249 5492 | santamarta.gov.co/organigrama | En la fila de la directora, junto con 605-4303090 | Coincide |
| 313 456 7852 (EDUS) | santamarta.gov.co/organigrama | En la fila del gerente, Jorge Luis Sarmiento Peñaranda | Asociado a una persona |
| 313 456 7852 | edus.gov.co | Se muestra «3134567852» sin rótulo, pero el enlace `tel:` marca **3015751822** | No verificable como línea institucional |
| 301 575 1822 (EDUS) | santamarta.gov.co/localizacion-… y /entidades; enlace `tel:` de edus.gov.co | Teléfono de EDUS | Línea **institucional** publicada en tres lugares |

Otras líneas institucionales de 10 dígitos que publica la Alcaldía en `/localizacion-…`: Familias en Acción
301 653 4788; Salud, atención al ciudadano 301 273 7783 y 312 807 0326; OGRICC 317 255 6243. También aparecen móviles
en las inspecciones de policía.

**Consecuencia:** la regla por forma de `ContactoPublicable` («un móvil de diez dígitos no es institucional»)
descartaría también líneas que la Entidad publica oficialmente como suyas. Hay dos caminos:

| Opción | Efecto |
|---|---|
| A. Mantener la regla por forma | Sin riesgo de publicar un número personal; se pierden DADSA 316…, EDUS 301…, OGRICC y las líneas de Salud |
| B. Lista de números institucionales verificados (con su URL de fuente) que la regla admite | Se publican las líneas oficiales; exige mantener la lista. Contradice la decisión de diseño escrita en `ContactoPublicable.php` («no se guarda una lista») |

En ambos casos 313 456 7852 **no se siembra**. Pregunta P6.

### 14.4 Datos encontrados en santamarta.gov.co para completar el JSON v2

**Responsables resueltos:**

| Dependencia | Dato | Fuente |
|---|---|---|
| Despacho del Alcalde | Carlos Pinedo Cuello — «Alcalde Distrital de Santa Marta 2024 - 2027» | `/carlos-pinedo-2024-2027` |
| Secretaría de Hacienda | «Gonzalo Gutiérrez Díaz Granados» — «Secretario de Hacienda Distrital». Resuelve el conflicto de L2: el gabinete dice «Gonzalo Martín Gutiérrez» y el organigrama le pone el cargo «Secretaria de Gobierno»; el perfil propio de la dependencia es la fuente más directa | `/secretaria-de-hacienda` |
| Oficina de Gestión para la Atención al Ciudadano (Secretaría General) | Martha Ines Acosta Muñoz — «Jefe Oficina de Gestión para la Atención al Ciudadano» | `/organigrama` |
| Subsecretaría de Desarrollo Rural | Yorlys Suarez — «Subsecretaría De Desarrollo Economico y Rural» (sic) | `/organigrama` |
| Oficina de Protocolo | Luz Elena Dau Crespo — «Jefe de Oficina Protocolo» | `/organigrama` |

**Responsables que la fuente no publica** (se quedan vacíos, no se inventan): las 36 direcciones, oficinas y
subsecretarías internas restantes de §13.2, y la Alta Consejería para la Sierra Nevada y la Zona Rural. Las páginas de
Hacienda, Educación, Salud y General no nombran a los jefes de sus unidades internas. Secretaría General sí confirma
sus unidades: Despacho, Oficina SIG, Oficina de Gestión para la Atención al Ciudadano, Dirección Administrativa y de
Gestión Documental. Salud confirma «Oficina de Atencion al ciudadano y participación Social».

**Diferencias de grafía entre fuentes** (para el JSON se usa el perfil propio): Salud, «Silvana Correa Padilla»
(perfil) vs. «Silvana Patricia Correa Padilla» (organigrama).

**Dirección y horario (contactos tipados, D3).** Fuente: `/localizacion-fisica-sucursales-horarios-y-dias-de-atencion-al-publico`
(el encabezado de la página dice «Directorio de dependencias y entidades descentralizdas», sic).

| Dependencia | Dirección publicada | Horario publicado |
|---|---|---|
| Despacho; Dirección Jurídica; Dirección de Contratación; Dirección TIC; Comunicaciones; Control Interno; Secretaría General | Calle 14 # 2 - 49, Palacio Municipal, Centro Histórico | no publicado por dependencia |
| Secretaría de Hacienda | Calle 14 # 2 - 49 (principal); Casa de Rentas: Carrera 11 #17a-48, Barrio Territorial | no publicado |
| Planeación; Gobierno; Promoción Social; Movilidad; Subsecretaría de Desarrollo Rural | Diagonal 39 # 7-275, Casa Grande, Sector Mamatoco | Gobierno: «Lunes a Viernes de 08:00 a.m. a 11:30 a.m. y de 02:00 p.m. a 05:30 p.m.» |
| Desarrollo Económico y Competitividad | Calle 15 #3-67, Piso 1, Casa Gauthier | Igual que Gobierno |
| Seguridad y Convivencia | Calle 15 #3-67, Piso 3, Casa Gauthier; CPC: Calle 10C # 4-66 | no publicado |
| Gerencia de Infraestructura | Calle 15 #3-67, Piso 3, Casa Gauthier | no publicado |
| Asuntos Disciplinarios | Calle 15 #3-67, Piso 2, Casa Gauthier | no publicado |
| Alta Consejería Sierra Nevada | Calle 15 # 3 - 67, Casa Gauthier | no publicado |
| Alta Consejería para la Paz | Calle 11d #17-130, Piso 2, Barrio Riascos; CRAV: Calle 34 # 16 - 34 | no publicado |
| Cultura | Calle 16 # 5-10, Piso 2, Teatro Santa Marta | no publicado |
| Educación | Carrera 8 N° 28A - 60, Taminaca | no publicado |
| Salud | Calle 22 # 16-14 | no publicado |
| Mujer y Equidad de Género | Calle 16 # 3 - 77, Centro Histórico | no publicado |
| OGRICC | Calle 16 # 14A-08, segundo piso, El Cundí | no publicado |

Horario general de la Alcaldía (pie de santamarta.gov.co): «Lunes a Viernes de 8:00 a.m. a 12:00 p.m. y de 2:00 p.m.
a 6:00 p.m.». Solo se siembra un contacto `horario` donde la página lo publica por dependencia (Gobierno y Desarrollo
Económico). Copiar el horario general a todas sería un dato que la fuente no da por dependencia.

**Entidades adscritas: las dos páginas de la Alcaldía no coinciden.**

| Entidad | `/localizacion-…` | `/entidades` | Sitio propio | Dato que se toma |
|---|---|---|---|---|
| DADSA | Carrera 13 # 29-76; 316 2495492 | Carrera 17 # 11B-55; 301 593 6801; info@dadsa.gov.co | Carrera 13 #29-76, Bavaria; 316 249 5492 y (605) 430 3090; info@dadsa.gov.co; L-V 8:00-11:00 y 2:00-5:00 | Sitio propio (coincide con `/localizacion-…`) |
| EDUS | Carrera 11 #17a-56; 3015751822 | Calle 15 # 3-67; 301 575 1822; edus@santamarta.gov.co | Cra 11 No. 17A-56; edus@santamarta.gov.co; L-V 8:00-12:00 y 2:00-6:00 | Sitio propio; teléfono 301 575 1822 |
| INRED | Cra 19 # 18-00, Coliseo Mayor; PBX 4209901-4209902 | Complejo de Raquetas; 4209635; atencionalciudadano@inredsantamarta.gov.co | `inredsantamarta.gov.co` no se pudo leer (devuelve solo «Territoriales», se arma con JavaScript) | **No verificable**: dirección y teléfono en conflicto (P7). Correo: el de `/entidades` |
| ESSMAR | Km 7 Troncal del Caribe; línea 116 / 605 4209676 | Km 7 Troncal del Caribe; 301 265 5557; atencionalciudadano@essmar.gov.co | no consultado | `/entidades` para el correo |
| SETP | Patio Taller La Bolivariana; 4317777 | Calle 24 # 3-95, Edificio 4.24, Of. 1202; pqr@setpsantamarta.gov.co | no consultado | **No verificable** (dos direcciones) |
| INDETUR | Calle 15 #2-60, Piso 8, Edificio Bolívar; 4209600 ext. 1260-1261 | Calle 15 # 3-67, Casa Gauthier, piso 3 | no consultado | **No verificable** (dos direcciones) |

**Texto de relleno.** La página de la Secretaría de Hacienda (`/secretaria-de-hacienda-0`) tiene Misión, Visión y
Funciones con «Consectetur adipisicing elit…». El filtro actual solo busca «lorem». El JSON v1 no tiene ninguna
coincidencia (`grep -ci "consectetur|adipisicing"` = 0), pero la extracción de misión y visión de la v2 debe descartar
también «consectetur», «adipisicing» y «dolor sit amet».

**Correos de dependencias.** Están protegidos por Cloudflare en `/organigrama` y en `/localizacion-…`. En la lectura
de `/organigrama` no venía el valor cifrado, así que no se pudieron obtener. Quedan como **no verificable** hasta
leer el HTML original.

### 14.5 Fuentes consultadas

santamarta.gov.co: `/`, `/gabinete`, `/dependencias`, `/organigrama`, `/entidades`,
`/localizacion-fisica-sucursales-horarios-y-dias-de-atencion-al-publico`, `/transparencia-y-acceso-la-informacion-publica`,
`/carlos-pinedo-2024-2027`, `/secretaria-de-hacienda`, `/secretaria-de-hacienda-0`, `/secretaria-de-educacion`,
`/secretaria-de-educacion-dependencia`, `/secretaria-de-salud`, `/secretaria-de-salud-0`, `/secretaria-general`,
`/secretaria-general-0`, `/instituto-distrital-de-santa-marta-para-la-recreacion-y-el-deporte-inred-0`.
Otras: `dadsa.gov.co/`, `dadsa.gov.co/contacto/`, `edus.gov.co/`, `edus.gov.co/contacto`,
`inredsantamarta.gov.co/` (sin contenido legible). Devolvieron 404: `/transparencia`, `/directorio-de-dependencias`.

### 14.6 Preguntas nuevas

- **P6.** Teléfonos móviles: ¿opción A (regla por forma, no se publican) u opción B (lista de líneas institucionales
  verificadas con su fuente)? Ver §14.3.
- **P7.** INRED, SETP e INDETUR tienen dirección o teléfono distintos en dos páginas oficiales de la Alcaldía. ¿Se
  confirma con cada entidad, o se siembran sin dirección hasta confirmarla?

### 14.7 Decisiones del usuario (2026-12-02)

| ID | Decisión (textual) | Interpretación aplicada |
|---|---|---|
| D8 | «Publiquemos el numero telefoo fijo de la alcaldia de santa marta» | Cierra P6 con la **opción A**: no se publica ningún móvil. Como teléfono de una dependencia se publica el fijo de la Alcaldía, **(+57) 605 420 9600**: es el PBX que el directorio oficial (`/localizacion-…`) da a casi todas las dependencias y el conmutador que ya siembra `EntidadSeeder`. Si la fuente publica una extensión (Salud ext. 1414, TIC ext. 1210, Comunicaciones ext. 1028, INDETUR ext. 1260), se conserva en `extension` |
| D9 | «las dependencias que no tienen correos se llenan desde el panel cuando se tengan» | No se siembra ni se infiere ningún correo que la fuente no publique en claro. El campo queda vacío y la Entidad lo completa desde el panel (`/catalogos/dependencias`, campo `correo`, ya existente) |

**Cómo se implementa D8 sin duplicar datos.** No se crean 60 filas de `ent.contacto` con el mismo número. La ficha de
una dependencia sin teléfono propio muestra el conmutador de su entidad, que vive en un solo lugar (el contacto con
canal `conmutador` de `EntidadSeeder`). Si la Alcaldía cambia el número, se corrige una vez.

| Pieza | Cambio |
|---|---|
| `DependenciaFichaResource` | Agrega `telefono_entidad` (el contacto `conmutador` de la entidad) y lo marca como tal, para que el sitio diga «Conmutador de la Alcaldía» y no lo presente como línea directa |
| `CatalogoPublicoRepository::buscarDependencia` | Precarga el contacto `conmutador` de la entidad (una consulta, sin N+1) |
| `EstructuraOrganizacionalSeeder` | Pasa todo teléfono por `ContactoPublicable::telefono()` (cierra H18). Para las dependencias de la Alcaldía siembra solo la extensión |
| Pruebas | Dependencia sin teléfono → la ficha trae `telefono_entidad` = 605 420 9600; un móvil en el JSON → no crea contacto; una extensión → queda en `extension` |

**Entidades adscritas.** Son entidades distintas de la Alcaldía, así que no se les asigna el fijo de la Alcaldía. Cada
una publica su propio fijo cuando lo tiene:

| Entidad | Fijo que se siembra | Fuente |
|---|---|---|
| DADSA | (605) 430 3090 | dadsa.gov.co (el móvil 316 249 5492 no se siembra) |
| INDETUR | 605 420 9600 ext. 1260 | `/localizacion-…` y `/organigrama` |
| INRED | 605 420 9901 | `/organigrama` y `/localizacion-…` (`/entidades` dice 4209635: P7) |
| SETP | 605 431 7777 | las tres fuentes coinciden |
| ESSMAR | 605 441 0250 | `/organigrama` |
| EDUS | **ninguno**: solo publica móviles | el panel lo completa cuando la Entidad tenga un fijo (D9) |

**Correos (D9).** Se siembran solo los que la fuente publica en claro: los de `/entidades` para las adscritas
(DADSA `info@dadsa.gov.co`, ESSMAR `atencionalciudadano@essmar.gov.co`, INRED
`atencionalciudadano@inredsantamarta.gov.co`, SETP `pqr@setpsantamarta.gov.co`, INDETUR
`atencionalciudadano@indetur.gov.co`, EDUS `edus@santamarta.gov.co`) y los del JSON v1 que ya se sembraban. Los correos
cifrados por Cloudflare no se descifran para sembrarlos: llegan por el panel. La ficha no muestra un correo vacío.

Con D8 y D9, H18 y H19 pasan de «propuesto con decisión» a **propuesto, listo para implementar**. P6 queda cerrada.

| ID | Decisión (textual) | Interpretación aplicada |
|---|---|---|
| D10 | «hasta confirmar» (respuesta a P7) | INRED, SETP e INDETUR se siembran **sin contacto `direccion`** hasta que cada entidad confirme cuál de las dos direcciones publicadas por la Alcaldía es la vigente. Cuando se confirme, se carga desde el panel (contacto tipo `direccion`). El teléfono de INRED se mantiene en 605 420 9901, que coincide en dos fuentes (`/organigrama` y `/localizacion-…`) frente a una (`/entidades`, 4209635). DADSA y EDUS sí llevan dirección, porque su sitio propio confirma una de las dos |

P7 queda cerrada.

### 14.8 Respuestas a las preguntas abiertas (2026-12-02)

Antes de preguntar se investigó cada punto. La evidencia está en la columna central.

| ID | Pregunta | Evidencia | Decisión |
|---|---|---|---|
| D11 | PQRSD por nombre (§11.1) | El único cliente del campo `dependencia` en el repositorio es el sitio (`sitio/app/utils/pqrsd.ts:31,105`); el panel solo tiene tipos generados; el contrato lo documenta como «Nombre exacto de una dependencia» (`contract/openapi.yaml:434`). No se pudo verificar si hay clientes externos | **Cambio a la vez**: API y sitio pasan a `dependencia_uuid`, se quita el nombre, se sube la versión del contrato y se anota en su historial |
| D12 | Commit del worktree (§11.2) | Rama `fix/directorios-referencia-monteria`, sin push; `develop` sin commits nuevos desde la base; 37 archivos modificados (+674/−221) y 19 nuevos (~3500 líneas) | **Commits por unidad** (pie, entidad raíz, estructura y seeder, ficha backend, sitio), cada uno en verde, empezando por H12, H29 y H20. Sin push |
| D13 | Tipo: enum o catálogo (§11.3; reemplaza D4) | El proyecto usa enums PHP con `CHECK` (`App/Enums/*`, `pqrsd_esquema_y_solicitud.php:74-76`); ADR 0007 pide «un CHECK en cada enumeración». La guarda automática (`InspectorEsquema.php:110`) solo revisa el esquema `public`, así que no detectaría la falta en `ent.dependencia` | **Enum `TipoDependencia` + `CHECK (tipo IN (…))`**. D4 (catálogo `ref`) queda sin efecto; C1 y H15 se resuelven así |
| D14 | `down` con repetidos (§11.4) | Patrón del proyecto: fallar sin cambiar nada y listar las filas (`mediateca_contraer.php:33`, `requisito_con_paso_de_su_tramite.php:44`) | **Fallar y listar**: el `down` lanza una excepción con los nombres repetidos y no toca datos. C2 y H11 se resuelven así |

Nota sobre ADR 0007: también cuenta las columnas JSON como defecto del esquema. `secciones` y `responsable_perfil` son
JSON por decisión expresa del usuario (D1, D6). La guarda no las detecta porque están en `ent`, no en `public`. Queda
como riesgo aceptado (R1) y no se oculta.

§11.1 a §11.4 quedan cerradas. Sigue abierta §11.5 (descarga del PDF de 51,3 MB).

---

## 15. Implementación (2026-12-02)

Rama `fix/directorios-referencia-monteria`, 9 commits sobre `develop`, sin push.

| Entregado | Cierra |
|---|---|
| `CHECK` en `tipo`; el `down` falla y lista repetidos | D13, D14, H15 |
| Unicidad validada con 422; claves del perfil restringidas | H13, H14 |
| Contrato 1.4.0 y límite de lecturas | H12, H29 |
| Sectores, Consejo de Gobierno, nombres sin sufijo | D2 |
| PQRSD por `dependencia_uuid`; selector con `per_page=100` y superior en nombres repetidos | H1, H16, H17 (sin endpoint `/opciones`; revisar al superar 100) |
| Vista `/dependencias/{uuid}` con conmutador de la Alcaldía | D8 |
| `OrganigramaOficial` con la disposición de santamarta.gov.co/organigrama | Solicitud del usuario |
| Retiro de Alcaldía Local 1-3 y Gerencia de Ciudad (no figuran en la página oficial) | Solicitud del usuario |
| Correos, direcciones y horarios del directorio 2026; sin móviles | D8, D9, H18, H19 |

Verificación: backend 1266 pruebas, 1259 pasan, 2 fallan (`LimitesPorRolTest`, también en `develop`); sitio 1175 pasan,
14 omitidas (una corrida previa dio 10 fallos que no se reprodujeron; causa no determinada); PHPStan 0; typecheck del
sitio 0; axe sin violaciones y sin desbordamiento en organigrama y ficha (1366 px y 390 px); 91 trámites conservan su
dependencia tras sembrar en una base limpia.

Pendiente: campos nuevos en el panel; misión, visión, secciones y perfiles en los datos; H24, H28; QA con lector de
pantalla y comparación con monteria.gov.co; `sdd-verify`. D10 (INRED, SETP e INDETUR sin dirección) frente al
directorio 2026, que trae una dirección para cada una: la siembra actual no carga direcciones de entidades adscritas.
