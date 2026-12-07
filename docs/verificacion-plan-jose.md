# Verificación del plan de José: qué es la Fase 1 y en qué estado está

Fecha: 2026-11-30. Base verificada: `origin/develop` en `12cc7b4`. Rama: `docs/verificacion-plan-jose`.

Este documento se hizo leyendo el código y los documentos del repositorio, sin partir de ninguna auditoría ni de la
memoria de sesiones anteriores, y sin copiar texto de otro documento. Cada afirmación lleva su evidencia (archivo y
línea, o la prueba que la comprobó). Lo que no se pudo comprobar está en la sección 7, con el motivo.

## 1. Respuesta a las dos dudas

### 1.1 Cuál numeración de «Fase 1» está vigente

La vigente es la del **plan v3.5**, no la de la Guía.

- `docs/correcciones-fase-0-y-disp-01.md:17` llama «plan vigente» a `plan-correccion-bd-modulos-2026-11-13.md` (v3.5,
  fases 0–8, aprobado el 2026-11-13), y `:24` dice que la siguiente fase es la Fase 1 (entidad y dependencias).
- Ese plan está en `claude/plan-correccion-bd-modulos-2026-11-13.md` (no en `docs/`). Su Fase 1 está en `:171-172` y
  su modelo en `§5` (`:95-155`). La ficha de la Fase 0 (`claude/ficha-fase-0-cimiento-2026-11-13.md`) la cita como la
  fase donde se paga la deuda de la guardia de datos institucionales.
- La «Fase 1» de `docs/Sección 6 · Implementación paso a paso.md:45` (kickoff normativo, matriz trámite↔artículo,
  journey, historias de usuario, ADR) es el calendario genérico de un proyecto de sede electrónica. Comparte el nombre
  con la otra y no tiene relación con el modelo de datos. No es lo que viene.

### 1.2 Qué cubre exactamente la Fase 1 (según el plan v3.5)

1. Modelo de `§5`: `entidades` (con `entidad_padre_id` y una sola raíz), `dependencias` extendida (con `entidad_id`,
   padre, tipo, código, sigla, descripción, orden, activa, destino de solicitudes), catálogos (`tipos_dependencia`,
   `tipos_contacto`, `redes_sociales`, `departamentos`, `municipios`, `dominios_confianza`), contactos, sedes físicas y
   horarios de atención.
2. Renombrar `entidads → entidades` y dejar `uuid` NOT NULL.
3. La pantalla `/admin/configuracion/entidad` se adapta al modelo nuevo.
4. El sitio lee de la API: pie, atención, accesibilidad, metadatos, cabecera, aviso de cookies y encabezado del PDF.
5. Se eliminan `REDES_RESPALDO` y las copias de `atencion.vue` y `accesibilidad.vue`; el pie conserva un único módulo
   de respaldo. El formulario de petición toma sus dependencias de la API.
6. Catálogo DANE (33 departamentos y 1122 municipios) con el comando `divipola:importar`.
7. Las pruebas del sitio y la puerta visual usan el simulador del contrato (A6 del plan).
8. Contrato `contract/openapi.yaml` primero, pruebas primero (TDD), y el protocolo de migración de datos del `§7`.

### 1.3 Regla del plan que condiciona todo

`§7` y `§1` dicen que cada fase arranca solo cuando José aprueba su **ficha de fase**. No existe ficha de la Fase 1: en
`claude/` solo hay `ficha-fase-0-cimiento-2026-11-13.md`. Antes de ejecutar nada hay que escribirla y que José la
apruebe. Este documento es el insumo de esa ficha, no la ficha.

## 2. Estado real del código frente a la Fase 1

| Pieza del plan | Estado en `develop` | Evidencia |
|---|---|---|
| Tabla `entidades` | **No existe.** La tabla es `entidads` | `database/migrations/2026_10_02_140000_create_entidads_table.php:16`; `app/Models/Entidad.php:46` |
| `entidad_padre_id`, raíz única, NIT único | No existen. `nit` es texto nulable sin índice | columnas leídas de la BD tras migrar (Postgres 18 desechable) |
| `uuid` NOT NULL | No. `entidads.uuid` es nulable con índice único | misma lectura; `2026_10_05_000000_add_uuid_columns.php:30`; `2026_11_10_000000_poblar_uuid_faltantes.php:23` lo rellena pero no cierra la columna |
| `dependencias` extendida | No. Solo `id`, `nombre` (único), `orden`, marcas de tiempo; 13 filas sembradas | `2026_11_13_000000_tramites_con_base_propia.php:48-58`; `app/Models/Dependencia.php` (`Fillable: nombre, orden`) |
| `tipos_dependencia`, `tipos_contacto`, `redes_sociales`, `departamentos`, `municipios`, `dominios_confianza`, `entidad_contactos`, `dependencia_contactos`, `sedes_fisicas`, `horarios_atencion`, `entidad_redes` | **Ninguna existe** (0 apariciones en migraciones, app, rutas, contrato, panel y sitio) | búsqueda en `backend/`, `contract/`, `panel/src`, `sitio/app` |
| `divipola:importar` | No existe | sin coincidencias en `backend/`, `Makefile`, `scripts/` |
| Datos institucionales fuera del código del sitio | Parcial: 12 literales de deuda en 3 archivos (más 6 permanentes del respaldo del pie) | `sitio/tests/datos-institucionales.linea-base.json` |
| Dependencias para el formulario de petición | No. Está fija en el código | `sitio/app/pages/realizar-una-peticion.vue:256` |
| Prerrequisitos de la Fase 0 | Cumplidos en lo que esta fase usa: roles de BD (`2026_11_19_000000`), `model_uuid` retirado (`2026_11_19_100000`), guardia con trinquete (`sitio/tests/datos-institucionales.test.ts`), guarda del esquema (`GuardaEsquemaTest.php`) | archivos citados |

Conclusión: **la Fase 1 no ha empezado.** El código de entidad que hay es el de antes del plan v3.5.

## 3. Errores encontrados

Severidad: **Alta** = pérdida o corrupción de datos, o un dato público incorrecto; **Media** = bloquea o rompe una
parte de la Fase 1; **Baja** = deuda o incoherencia sin efecto inmediato. «Probado» significa que se ejecutó y se vio
el resultado; «Leído» que se comprobó en el código sin ejecutarlo.

### B1. Cada despliegue pisa lo que se edite en el panel (Entidad y Menú) — Alta — Probado

- `deploy/droplet/despliegue-remoto.sh:606` ejecuta `db:seed --class=SedeSeeder` en **cada** despliegue.
- `SedeSeeder` llama a `EntidadSeeder`, que hace `Entidad::updateOrCreate(['id' => 1], [todos los campos])`, y a
  `MenuSeeder`, que hace `Menu::updateOrCreate(['slug' => …], $item)` (`MenuSeeder.php:50`).
- Prueba (Postgres 18 desechable, prueba temporal ya borrada): se sembró, se editó `entidads.horario` y
  `entidads.telefono`, se volvió a sembrar. Resultado: `horario` y `telefono` volvieron a los valores del sembrador.
  Lo mismo con la `etiqueta` de un menú (volvió a «Inicio»). El mismo ensayo con una política **no** perdió la edición,
  y los conteos no cambiaron (8 menús, 5 políticas): no hay duplicados.
- Contradice lo que el propio código afirma: el comentario de `despliegue-remoto.sh` anterior a la línea 606 dice que
  los sembradores que corren en cada despliegue (el comentario dice cuatro y `SedeSeeder` llama a seis) no pisan «lo que haya corregido una persona». Solo es cierto
  para trámites, políticas y super-admin.
- Efecto en la Fase 1: la pantalla de Entidad que ya existe y la nueva perderían sus cambios en el siguiente
  despliegue. Con `confirmado_en` (plan `§5`) sería peor: un dato ratificado volvería a no estar ratificado.
- **Corrección:** sembrar la Entidad y el Menú **solo si no existen** (el patrón de `SuperAdminSeeder`, que usa
  `firstOrNew` y asigna solo al crear). Prueba primero: sembrar, editar, sembrar de nuevo, afirmar que lo editado se
  conserva y que no hay duplicados. Es independiente de la Fase 1 y conviene hacerla antes (entrega 1.0).

### B2. Lo que se edita en «Entidad» no llega al pie ni a Atención ni a Accesibilidad — Alta — Leído

- `sitio/app/layouts/default.vue:300` monta `<PiePaginaGovco>` pasándole solo `redes-sociales` y `politicas-propias`.
  De `/identidad/footer` el sitio lee únicamente `redes` y `politicas` (`default.vue:48-55`).
- Dirección, código postal, horario, teléfonos y correos del pie salen de los valores por omisión del componente
  (`PiePaginaGovco.vue:171-192`). `atencion.vue:39-57` y `accesibilidad.vue:33-34,90-101` tienen sus propias copias.
- Por tanto, editar teléfono, correo, horario o dirección en el panel cambia la API pero **no** lo que ve el
  ciudadano. El plan lo declara como alcance de la Fase 1; aquí queda comprobado que hoy no ocurre.
- **Corrección:** el pie, Atención y Accesibilidad leen de la API; el respaldo del pie queda como único módulo
  (orden API → caché → código). Las 12 entradas no permanentes de la línea base de la guardia salen de la lista.

### B3. `Entidad::first()` sin orden deja de ser válido en cuanto haya una entidad hija — Media — Leído

- `EntidadRepository::findFirst()` y `::update()` usan `Entidad::first()`; `IdentidadService` y
  `EntidadController::actualizar` (`Entidad::query()->value('id')` para la auditoría) hacen lo mismo.
- En Laravel `first()` es `limit(1)->get()` sin `ORDER BY` (`vendor/laravel/framework/src/Illuminate/Database/Concerns/BuildsQueries.php:425-428`).
  Hoy hay una sola fila y funciona. Con INRED como entidad hija (decisión del plan) el resultado es indeterminado: el
  pie, la cabecera y el `PATCH /panel/entidad` podrían leer o **modificar la fila equivocada**, y la auditoría
  registraría el id equivocado.
- **Corrección:** una única función que resuelva «la raíz» (`entidad_padre_id IS NULL`) y que se use en el repositorio,
  `IdentidadService` y el controlador. Prueba primero con dos filas.

### B4. El formulario de petición ofrece una dependencia que no existe en la tabla — Media — Leído

- `realizar-una-peticion.vue:256`: `DEPENDENCIAS = ['Despacho del Alcalde']`. La tabla `dependencias` trae 13 filas y
  ninguna se llama así (`2026_11_13_000000_tramites_con_base_propia.php:48-52`).
- No existe un endpoint público de dependencias: solo `/panel/dependencias` (`routes/api.php:203`, exige `tramites.ver`).
- **Corrección:** endpoint público de lectura con lista blanca (contract-first) y la marca «destino de solicitudes» del
  plan, y que el formulario la lea. Hasta que la Entidad cargue la jerarquía real, hay que decidir qué fila lleva esa
  marca (pregunta P2).

### B5. Cuatro fuentes distintas para el dominio de la sede — Media — Leído

- Sembrador: `https://staging.santamarta.gov.co` (`EntidadSeeder.php`, campo `dominio`).
- `sitio/nuxt.config.ts:141`: `SEDE_DOMINIO ?? 'staging.santamarta.gov.co'`.
- `sitio/server/routes/sitemap.xml.ts:54`: `config.public.dominio ?? 'www.santamarta.gov.co'`.
- `sitio/app/pages/accesibilidad.vue:34`: `https://www.santamarta.gov.co`.
- Los dos primeros apuntan a staging y los dos últimos a producción. La guardia no los ve (no busca dominios).
- **Corrección:** una sola fuente (el campo `dominio` de la raíz, leído por la API) y retirar los valores escritos.

### B6. Datos institucionales que la guardia no detecta — Media — Leído

- La guardia busca: correo `@santamarta.gov.co`, teléfono `(+57) …`, dirección (`Calle|Carrera|…`), código postal
  `4700xx`, `NIT …` y arreglos `DEPENDENCIAS`. **No detecta `018000 955 532`**, porque el patrón de teléfono exige `(+57)` (`sitio/tests/ayudas/datos-institucionales.ts:38-63`). Solo recorre el sitio.
- Quedan fuera y están en el código: el nombre de la Entidad escrito en los metadatos de los documentos de políticas
  (`backend/app/Services/Politicas/PoliticaDocumentos.php:38,74,150`), la lista `DOMINIOS_CONFIANZA`
  (`sitio/app/composables/useAvisoSalida.ts:24`), las URL de redes (`sitio/app/config/redes-sociales.ts:83`), el NIT en
  el pie del panel (`panel/src/layouts/AuthLayout.vue:29`) y el dominio por omisión (B5).
- El plan pide que el encabezado del PDF y el aviso de cookies lean de la API; hoy el nombre va escrito en
  `PoliticaDocumentos.php`.
- **Corrección:** ampliar la guardia a esos patrones **antes** de limpiar, para que la línea base nueva muestre la deuda
  completa (el trinquete solo deja bajar).

### B7. Contrato público con una errata: `commutador` — Baja — Leído

- `FooterResource.php` devuelve la clave `commutador`; el contrato la repite (`contract/openapi.yaml:445,3654`;
  `openapi-additional-schemas.yaml:36`). Nadie del sitio la consume (B2), pero es contrato público.
- Corregirla de golpe es un cambio de contrato (alto riesgo según el plan). **Corrección:** añadir `conmutador`,
  mantener `commutador` marcado como obsoleto una entrega, y retirarlo en la siguiente (expandir y contraer).

### B8. El sembrador deja dos teléfonos con el mismo valor — Baja — Leído, sin fuente para decidir

- `EntidadSeeder.php`: `linea_atencion` y `linea_anticorrupcion` valen ambos `(+57) 605 4351719`. El comentario de
  `PiePaginaGovco.vue:177-181` dice que ese es el número propio de la línea anticorrupción y que el conmutador es otro.
  El repositorio no dice cuál es el número de «línea de atención». Hay que preguntarlo (P3), no suponerlo.

### B9. La lista de redes está escrita en una regla de validación — Baja — Leído

- `ActualizarEntidadRequest.php`: `redes.*.red` solo admite `facebook,instagram,x,youtube,linkedin`. El plan lo sustituye
  por la tabla `redes_sociales` (catálogo editable). Al migrar hay que cambiar la regla a «existe en el catálogo».

### Correcciones a lo que dije antes en esta conversación

1. Dije que no había guardia de datos institucionales. Sí la hay, en el sitio y no en el backend
   (`sitio/tests/datos-institucionales.test.ts` y su línea base de 18 entradas: 6 permanentes del pie y 12 de deuda).
2. Dije que la guía podía ser una versión anterior a la v3.5. No lo es: la Sección 6 es otro tipo de documento (un
   calendario genérico de proyecto) y no compite con el plan v3.5.
3. Repetí «Fase 1 = entidad y dependencias» desde una nota del 2026-11-28 sin haberla contrastado. Ahora está
   contrastada con el plan (sección 1) y con el código (sección 2).

## 4. Colisiones y restricciones que la Fase 1 debe respetar

1. **El despliegue migra antes de recrear los contenedores.** `despliegue-remoto.sh` ejecuta el servicio `migrar` y solo
   después `up -d` (`:629`); mientras tanto, el código viejo sigue sirviendo. Un `Schema::rename('entidads', …)` deja
   al código viejo sin tabla hasta que arranque el nuevo, y `volver_atras` (`:475`) restaura imágenes pero no
   deshace migraciones. Esto es lo que el protocolo G12 del plan (`§7`) busca evitar. Requisito de diseño: el cambio de
   nombre debe convivir con el código viejo durante un despliegue (por ejemplo, una vista `entidads` actualizable que
   se retira en la entrega siguiente). Es un requisito con prueba propia en la entrega 1A, no una afirmación de que la
   vista funcione tal cual: se demuestra o se descarta ahí.
2. **La guarda del esquema es un trinquete.** Una entrada de la línea base que ya no existe en el esquema rompe la
   prueba (`GuardaEsquemaTest.php:53`). Hoy hay tres: `esquema.linea-base.json:54,57,60` (`json|entidads.datos_por_confirmar`,
   `…politicas`, `…redes`). Al renombrar y normalizar, esas entradas deben salir en el mismo cambio. Además, la guarda
   marca como hallazgo toda columna `json`: las tablas nuevas no pueden usarlas, y es coherente con la 3FN del plan.
3. **Los ids de `dependencias` se conservan** (los trámites apuntan a ellos con `restrictOnDelete`:
   `2026_11_13_000000_tramites_con_base_propia.php:71`). La extensión agrega columnas; no recrea la tabla.
4. **El nombre de la tabla no está en `file_media.model_type`** (guarda la clase del modelo, no la tabla:
   `2026_10_05_000001_create_file_media_table.php:25`). Renombrar la tabla no rompe esos archivos mientras la clase
   `Entidad` conserve su nombre.
5. **Alcance de la renombración en el código:** `Entidad.php:46`, `EntidadTest.php:92`, `UuidsFaltantesTest.php`
   (`entidads` en 7 líneas) y la línea base del esquema. Las migraciones históricas no se tocan.
6. **Contract-first y tipos generados:** `contract/openapi.yaml` primero; el panel regenera `src/types/openapi.d.ts`.
7. **Permisos y auditoría:** los permisos nuevos van en `CatalogoPermisos`, con Policy y prueba de autorización por
   recurso (plan `§7`, G9). `ActualizarEntidadRequest::authorize()` devuelve `true`; hoy la autorización la dan el
   middleware `can:entidad.editar` (`routes/api.php:179`) y `Gate::authorize` en el controlador, así que no es un
   agujero, pero las nuevas reglas no deben apoyarse en el `authorize()` del request.
8. **Datos sin fuente:** se cargan con `confirmado_en` vacío (plan `§7`). El sembrador actual carga la Entidad como si
   estuviera confirmada (`datos_por_confirmar` vacío); eso debe cambiar en la migración de datos.
9. **El repositorio es público:** el aviso y los textos públicos no llevan datos internos (regla ya aplicada en T6b).
   `backend/config/superadmin.php` trae un correo de persona como valor por omisión; es un hecho a tener presente al
   publicar fichas, no un cambio de esta fase.

## 5. Plan de ejecución

El plan por entregas (1A–1E), con sus pruebas primero, su criterio de aceptación, la conversión de datos columna por
columna y el retroceso, está en `docs/ficha-fase-1-entidad-y-dependencias-2026-11-30.md`. Es un borrador que José debe
aprobar antes de ejecutar (plan v3.5, `§7`). Aquí solo se fija el orden que imponen los hallazgos:

1. Primero el sembrador (B1), porque todo lo que se edite después en el panel se perdería en el siguiente despliegue.
2. Después el modelo con convivencia (sección 4, punto 1), el catálogo DANE y la conversión de datos.
3. Después la API y el contrato, y al final el sitio y el panel, con la guardia ampliada **antes** de limpiar (B6).
4. Lo viejo se retira en una entrega posterior (expandir y contraer).

Por ahora solo se trabaja con staging; no se promueve a `staging` ni a `main` sin la autorización de José.

## 6. Decisiones abiertas para José

- **P1 (resuelta, 2026-11-30).** B1 no va como entrega aparte: se corrige dentro de la Fase 1 y se escribió la ficha
  (`docs/ficha-fase-1-entidad-y-dependencias-2026-11-30.md`). Las preguntas siguientes pasaron a esa ficha (P2, P3, P5).
- **P2.** ¿Qué fila de `dependencias` lleva la marca de «destino de solicitudes» mientras no exista la jerarquía real?
- **P3.** ¿Cuál es el número de «línea de atención» y cuál el de «línea anticorrupción»? Hoy valen lo mismo (B8).
- **P4.** ¿Se acepta partir la Fase 1 en las cinco entregas de la ficha (1A–1E)? El plan dice que el merge es de José; una
  sola entrega no sería revisable.
- **P5.** ¿Se sube el logo a `file_media` ahora o se conserva la ruta de texto hasta que alguien lo suba? (ver la ficha)

## 7. Lo que no se pudo comprobar

- **Estado real de staging.** No se leyó la base de staging (no hay acceso desde la sesión; se hace por `ssh ops`).
  Por eso no se sabe si ya hubo ediciones en Entidad o Menú que un despliegue haya revertido (B1).
- **Que la vista de convivencia (sección 4, punto 1) funcione con los permisos de `sede_app`.** Se verifica en la
  entrega 1A con su prueba; aquí solo se establece el requisito.
- **A6, el simulador del contrato.** La ficha de la Fase 0 (H9, 2026-11-17) dice que el CI no lo usa. Hoy no se
  comprobó si cambió; se mira al escribir la ficha de la Fase 1.
- **El cálculo de `confirmado_en` y la fuente de cada dato institucional.** Dependen de documentos que no están en el
  repositorio (plan `§4` y `§7`).
- **La suite completa.** No se corrió entera en esta verificación; sí la prueba temporal de B1 y la lectura del esquema
  en una base desechable, ya eliminada junto con su contenedor.

## 8. Cómo repetir las comprobaciones

```bash
# Esquema real (Postgres 18 desechable, nunca la base local):
docker run -d --rm --name pg-verif -e POSTGRES_USER=sede -e POSTGRES_PASSWORD=prueba \
  -e POSTGRES_DB=sede_pruebas -p 127.0.0.1::5432 postgres:18-alpine
# B1: sembrar dos veces después de editar una columna de `entidads` o `menus`, con
# DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=<puerto> DB_DATABASE=sede_pruebas DB_USERNAME=sede DB_PASSWORD=prueba
# CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync php artisan test <prueba temporal>
# Deuda de la guardia:
python3 -c "import json;d=json.load(open('sitio/tests/datos-institucionales.linea-base.json'));print(len(d['entradas']))"
```
