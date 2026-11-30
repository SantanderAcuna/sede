# Verificación de la Fase 1 (entidad y dependencias) contra el código — 2026-11-29

Base revisada: `origin/develop` en `4affc76` (entre ese commit y `12cc7b4` solo cambió monitoreo; lo revisado es igual). Todo lo que sigue se leyó en el repositorio o se reprodujo con pruebas.
Las dos reproducciones corrieron sobre una copia de `origin/develop` con Postgres 18 y Redis 8 desechables, igual que en
`ci.yml`. Ninguna prueba quedó en el repositorio. No se cambió código, base de datos ni servidores.

## 1. Qué «Fase 1» rige

En el repositorio hay dos numeraciones distintas. No son versiones una de otra, porque tratan de cosas diferentes:

| Documento | Fecha y versión | Qué numera | Su «Fase 1» |
|---|---|---|---|
| `docs/Sección 6 · Implementación paso a paso.md` §6.1 y §6.3 (y la copia en la guía maestra, §6.3) | Guía v1.0, 2026-09-27; sin cambios desde que se creó el repositorio (`b1f80fe`) | Etapas de un proyecto de sede: alcance, kickoff, UX, construcción, pruebas y piloto | Kickoff normativo y casos de uso: matriz caso de uso ↔ RN ↔ RF y journey |
| `claude/plan-correccion-bd-modulos-2026-11-13.md` | v3.5, 2026-11-13, **aprobado por José** (línea 3) | Fases técnicas de la corrección de base de datos y backend por módulo (0 a 8) | Entidad y dependencias (§6, línea 171) |

- El «v3.5» es la versión del propio plan, que menciona su v2 (§2) y la auditoría de la v3.4 (línea 5). No es una
  versión de la guía.
- El trabajo en curso sigue la numeración del plan v3.5: `claude/ficha-fase-0-cimiento-2026-11-13.md`,
  `docs/plan-pendientes-fase-0.md` y `docs/correcciones-fase-0-y-disp-01.md:24`.
- La Fase 1 que se va a empezar es, por lo tanto, **Entidad y dependencias**, la del plan v3.5.
- No existe todavía su ficha de fase. En `claude/` solo está la de la Fase 0. El plan exige que José la apruebe antes
  de ejecutar nada (§6, línea 159).

## 2. Alcance de la Fase 1 según el plan v3.5

Fuente: §5 (modelo) y §6, línea 171.

1. Renombrar `entidads` a `entidades` (G1), con `uuid` NOT NULL (G15) y una sola raíz (índice único parcial).
2. `entidades.entidad_padre_id`: dos niveles, con la Alcaldía como raíz y los entes adscritos como hijas.
3. Extender `dependencias` conservando sus ids: `entidad_id`, `dependencia_padre_id`, `tipo_dependencia_id`, código,
   sigla, descripción, orden, activa y destino de solicitudes. Trigger contra ciclos, profundidad ≤ 5 y misma entidad.
4. Catálogos nuevos: `tipos_dependencia`, `tipos_contacto`, `redes_sociales`, `departamentos`, `municipios` y
   `dominios_confianza`.
5. Tablas nuevas: `entidad_contactos`, `dependencia_contactos`, `sedes_fisicas`, `horarios_atencion` y `entidad_redes`.
6. Catálogo DANE con `divipola:importar <archivo>`: 33 departamentos y 1122 municipios.
7. El sitio lee de la API: pie, atención, accesibilidad, metadatos, cabecera, aviso de cookies y encabezado del PDF.
   Se eliminan `REDES_RESPALDO` y las copias de `atencion.vue` y `accesibilidad.vue` (G3, G13, G18, G19).
8. El formulario de petición toma sus dependencias de la API (G19).
9. Las pruebas del sitio y la puerta visual usan el simulador del contrato (A6).
10. La pantalla `/admin/configuracion/entidad` se adapta al nuevo modelo.

## 3. Estado actual en el código, punto por punto

| # | Punto | Estado en `origin/develop` | Evidencia |
|---|---|---|---|
| 1 | Tabla `entidads` | **Sigue con ese nombre** | `create_entidads_table.php:16`; `Entidad.php:46` (`$table = 'entidads'`); 3 menciones en `backend/tests/Feature/Esquema/esquema.linea-base.json` |
| 1 | `uuid` de `entidads` | **Sigue nullable**. Hay relleno (`poblar_uuid_faltantes`), pero ninguna migración lo pasa a NOT NULL | `add_uuid_columns.php:30-31`; sin `SET NOT NULL` para `uuid` en ninguna migración |
| 1 | Una sola raíz | **No existe** en la base de datos. El singleton depende del sembrador (`id = 1`) y de que nadie cree otra fila | `EntidadSeeder.php:20`; `EntidadRepository.php:20` y `:32` (`Entidad::first()` sin orden) |
| 1 | Columnas a retirar | Siguen: `redes` y `politicas` en JSON, `datos_por_confirmar` en JSON, `pais`, y dirección, municipio y departamento en texto | `create_entidads_table.php:18-38` |
| 2 | `entidad_padre_id` | **No existe** | 0 apariciones en `backend/app` y `backend/database` |
| 3 | `dependencias` | Solo `id`, `nombre` (único), `orden` y fechas. Sin entidad, padre ni tipo | `tramites_con_base_propia.php:54-59` |
| 3 | Datos de `dependencias` | 13 filas que siembra la migración: DADSA, Dirección Jurídica, Movilidad, Gobierno, Planeación, Educación, Hacienda, Salud, Catastro Multipropósito, **INRED**, **Alcaldía Local 1, 2 y 3** | `tramites_con_base_propia.php:47-50` y `:209` |
| 3 | FK de trámites | `tramites.dependencia_id` con `restrictOnDelete`, así que los ids deben conservarse (el plan ya lo prevé) | `tramites_con_base_propia.php:71` |
| 4–5 | Catálogos y tablas nuevas | **Ninguna existe**: `tipos_dependencia`, `tipos_contacto`, `entidad_contactos`, `dependencia_contactos`, `sedes_fisicas`, `horarios_atencion`, `redes_sociales`, `entidad_redes`, `departamentos`, `municipios`, `dominios_confianza` | 0 apariciones de cada nombre en `backend/app` y `backend/database` |
| 6 | DANE | **No existe** `divipola:importar` | 0 apariciones de `divipola` |
| 7 | Respaldo de redes | `REDES_RESPALDO` sigue y lo usan el pie y el layout | `config/redes-sociales.ts:83`; `PiePaginaGovco.vue:57,197`; `layouts/default.vue:18,60` |
| 7 | Datos escritos en el sitio | Siguen en `atencion.vue` (teléfonos y correos, líneas 45-57), `accesibilidad.vue` (nombre, NIT, URL, teléfonos y correo, líneas 32-34 y 90-97), `CabeceraGovco.vue:53`, `useMetadatosComparticion.ts:27,107` y `useAvisoSalida.ts:41` | Leído en cada archivo |
| 7 | Línea base de la guardia | 18 entradas: 6 permanentes del pie y 12 a retirar en la Fase 1 (`atencion.vue` 6, `accesibilidad.vue` 5, `realizar-una-peticion.vue` 1). Coincide con el ADR-0006 | `sitio/tests/datos-institucionales.linea-base.json` |
| 7 | Dominio (G18) | `accesibilidad.vue:34` usa `https://www.santamarta.gov.co`; el sitio usa `SEDE_DOMINIO` con `staging.santamarta.gov.co` por defecto | `accesibilidad.vue:34`; `nuxt.config.ts:141` |
| 8 | Formulario de petición | Lista escrita a mano con una sola opción, `'Despacho del Alcalde'`, que **no está** entre las 13 dependencias de la base de datos | `realizar-una-peticion.vue:256` |
| 8 | API de dependencias | Solo existe `GET /api/v1/panel/dependencias`, con sesión y permiso `tramites.ver`. **No hay endpoint público**, así que la Fase 1 tiene que crearlo, junto con su contrato | `routes/api.php:203-204`; `contract/openapi.yaml:1647` |
| 9 | Simulador del contrato (A6) | **No se usa en el CI**. Del contrato solo se hace lint con Redocly y se generan tipos con `openapi-typescript`. La ficha de la Fase 0 lo pasa a la Fase 1 (H9) | `ci.yml:49,155,191,279`; `ficha-fase-0-cimiento-2026-11-13.md:19` |
| 10 | Panel | `panel/src/views/admin/EntidadView.vue`, `entidad-logica.ts` y `api/entidad.ts` editan el modelo plano actual | Ruta `configuracion/entidad` en `panel/src/router/index.ts:91-94` |

Conclusión: la Fase 1 **no ha empezado**. Ninguno de los diez puntos del alcance está hecho, y la nota de
`docs/correcciones-fase-0-y-disp-01.md:24` sigue siendo correcta.

## 4. Fallos encontrados y reproducidos

### B1. Cada despliegue borra lo que se edita de la Entidad en el panel

- **Qué pasa.** El despliegue ejecuta `db:seed --class=SedeSeeder` en cada corrida (`despliegue-remoto.sh:606`).
  `SedeSeeder` llama a `EntidadSeeder`, que hace `Entidad::updateOrCreate(['id' => 1], [...])` con **todos** los
  campos (`EntidadSeeder.php:20` y siguientes). Cualquier cambio hecho desde `PATCH /api/v1/panel/entidad` se
  sobrescribe con los valores del sembrador en el siguiente despliegue.
- **Contradicción.** El comentario de `despliegue-remoto.sh:601` dice que los sembradores «son idempotentes, así que
  correrlo en cada despliegue no duplica nada ni pisa lo que haya corregido una persona». Para la Entidad es falso.
  También choca con la decisión de José de que todo se pueda gestionar desde el panel (plan v3.5, §1).
- **Reproducción.** Se sembró la Entidad, se cambió el teléfono a `(+57) 605 000 0000` y se volvió a sembrar.
  Resultado: el teléfono volvió a `(+57) 605 420 9600`, y la prueba que exige conservar el cambio falló.
- **Alcance.** Afecta a staging hoy y afectaría a producción. `MenuSeeder` también usa `updateOrCreate` por `slug`,
  pero hoy el menú no se edita desde el panel (no hay ruta de escritura), así que ahí no hay pérdida de datos. Se
  vuelve un problema cuando la Fase 2 haga el menú editable.

### B2. Un fallo de la base de datos responde 404 y expone el SQL en un endpoint público

- **Qué pasa.** `EntidadController` atrapa `\RuntimeException` y responde `ApiResponse::notFound($e->getMessage())`
  (`EntidadController.php:51-52` en `mostrar` y `:86-87` en `actualizar`). `Illuminate\Database\QueryException`
  hereda de `PDOException`, que hereda de `RuntimeException` (comprobado con reflexión). Cualquier error de la base
  de datos sale entonces como 404, con el mensaje completo de la excepción.
- **Reproducción.** Se borró la tabla dentro de la transacción de la prueba y se llamó a `GET /api/v1/entidad`.
  Respuesta: **404** con
  `SQLSTATE[42P01]: Undefined table … select * from "entidads" limit 1 … (Connection: pgsql, Host: 127.0.0.1,
  Port: 5499, Database: sede_pruebas, SQL …`.
- **Impacto.** Se exponen la consulta, el host, el puerto y el nombre de la base de datos en una ruta pública y sin
  sesión. No depende de `APP_DEBUG`, porque el mensaje lo arma el controlador. El código de estado es falso: el
  sitio lo lee como «no hay entidad», cuando en realidad la base de datos falló. Esto incumple la regla del proyecto
  de no exponer detalles internos en los errores.
- **Comparación.** `IdentidadController` hace lo correcto: atrapa solo `ModelNotFoundException` y deja lo demás en un
  500 genérico (`IdentidadController.php:36-41` y `:57-62`). En `backend/app`, `EntidadController` es el único que
  atrapa `\RuntimeException`.

### B3. Dato del sembrador incoherente

- `EntidadSeeder.php:31` y `:33`: `linea_atencion` y `linea_anticorrupcion` tienen el mismo número,
  `(+57) 605 4351719`. El pie (`PiePaginaGovco.vue:178-181`) dice expresamente que ese es el número propio de la
  línea anticorrupción y que el conmutador es otro.
- La línea anticorrupción está escrita de dos formas: `605 4351719` en `atencion.vue:47`, el pie y el sembrador, y
  `605 435 1719` en `accesibilidad.vue:92` (G13 del plan).
- El sembrador carga `codigo_postal` `470004` (`:37`), que el plan declara sin fuente verificada (G13).
- El sembrador carga `dominio` `https://staging.santamarta.gov.co` (`:38`) en todos los entornos. Hoy solo lo muestra
  el panel; el sitio toma el dominio de `SEDE_DOMINIO`.

## 5. Colisiones que la ficha de la Fase 1 debe resolver

1. **INRED y las tres Alcaldías Locales son dependencias en la base de datos**, pero el plan v3.5 decide que «un ente
   como INRED es entidad hija» (§1, fila «Entes»). Además, §5 dice que «las 13 dependencias actuales pasan a la
   Alcaldía, sin padre». Las dos cosas no pueden cumplirse a la vez para INRED. Hay que elegir antes de diseñar la
   conversión de datos, que tiene que respetar `restrictOnDelete` de `tramites.dependencia_id`.
2. **«Despacho del Alcalde»**, el único destino del formulario de petición, no existe en `dependencias`. Cuando el
   formulario lea de la API, esa opción desaparece si no se crea la dependencia.
3. **B1 contra la Fase 1.** Si el sembrador sigue sobrescribiendo, toda la información que la Fase 1 haga editable
   (contactos, sedes, horarios, redes) se perderá en cada despliegue. Hay que corregir B1 antes de la Fase 1 o
   dentro de ella.
4. **El renombrado `entidads` → `entidades`** obliga a tocar a la vez `Entidad.php:46`, la línea base de la guardia
   del esquema, `fechas_con_zona_horaria.php:29` (lista de tablas), `poblar_uuid_faltantes.php:23`, `EntidadTest.php:92`
   y `UuidsFaltantesTest.php`. Las migraciones antiguas no se editan; el renombrado va en una migración nueva.
5. **Endpoint público de dependencias.** Hay que añadirlo al contrato (`contract/openapi.yaml`) antes de escribir
   código, y regenerar los tipos del panel y del sitio (regla contract-first del plan, §7).

## 6. Decisiones de José (2026-11-29)

| Tema | Decisión |
|---|---|
| B1 y B2 | Se corrigen ya, en una rama propia (`fix/entidad-siembra-y-errores`), antes de la Fase 1 |
| INRED y Alcaldías Locales | **INRED pasa a entidad hija** de la Alcaldía. Las Alcaldías Locales 1, 2 y 3 siguen siendo dependencias. La conversión conserva los trámites que hoy apuntan a INRED |
| «Despacho del Alcalde» | Se crea como dependencia y se marca como destino de solicitudes |

Esto corrige la contradicción de §5: el plan v3.5 decía que las 13 dependencias pasaban a la Alcaldía, pero solo
pasan 12, y además se crea «Despacho del Alcalde». Queda pendiente que José apruebe la ficha de la Fase 1 antes de
ejecutar.

## 7. Corrección de B1 y B2

Rama `fix/entidad-siembra-y-errores`, desde `origin/develop` `12cc7b4`. Se escribió primero cada prueba y se vio
fallar.

- **B1.** `EntidadSeeder` usa `firstOrCreate(['id' => 1], …)`: crea la Entidad si no existe y nunca la sobrescribe.
  Consecuencia aceptada: cambiar un valor del sembrador ya no corrige un entorno que tiene la Entidad; eso se hace
  desde el panel o con una migración de datos. Pruebas: `tests/Feature/Datos/SiembraDeEntidadTest.php`.
- **B2.** El servicio y el repositorio señalan «no hay entidad» con `ModelNotFoundException`, y el controlador atrapa
  solo esa excepción (404). Cualquier otra, incluida `QueryException`, termina en el 500 genérico, que no expone
  detalles. Los textos de los 404 no cambian. Pruebas: `tests/Feature/Api/V1/EntidadErrorTest.php`.
  `EntidadControllerErrorTest.php` se ajustó al nuevo contrato del servicio: antes fijaba que una
  `RuntimeException` cualquiera era un 404.

Pendiente de antes, no corregido aquí: `contract/openapi.yaml` no documenta los 404 ni los 500 de `GET /entidad` y
`PATCH /panel/entidad` (solo 200, 401 y 422).
