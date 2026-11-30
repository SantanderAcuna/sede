# Verificación de la Fase 1 (entidad y dependencias) contra el código — 2026-11-29

Base revisada: `origin/develop` en `4affc76`. Entre ese commit y `12cc7b4` solo cambió monitoreo, así que lo revisado es igual.
**Segunda revisión (2026-11-29, `origin/develop` en `7eecbe3`):** desde `12cc7b4` solo entraron dos documentos
(`docs/ficha-fase-1-entidad-y-dependencias-2026-11-30.md` y `docs/verificacion-plan-jose.md`, PR #778); el código no
cambió. Se volvieron a comprobar todas las citas de este informe. Las correcciones están marcadas con **[Corregido]** y
lo nuevo está en §9.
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
- **[Corregido]** La ficha ya existe: `docs/ficha-fase-1-entidad-y-dependencias-2026-11-30.md`, en estado
  **borrador**, sin aprobar y sin ejecutar. El plan exige que José la apruebe antes de ejecutar (línea 3 y A10,
  línea 69). La cita anterior a la línea 159 era errónea: esa línea trata del cierre de cada fase.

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
| INRED y Alcaldías Locales | **INRED pasa a entidad hija** de la Alcaldía. Las Alcaldías Locales 1, 2 y 3 siguen siendo dependencias. La conversión conserva los trámites que hoy apuntan a INRED |
| «Despacho del Alcalde» | **[Corregido por José]** Se crea como dependencia, pero **no** es el destino de solicitudes |
| Destino de solicitudes | **[Nuevo, José]** El formulario abre una lista para escoger a qué dependencia se envía. Si no se escoge ninguna, se envía a **Atención al Ciudadano** |

**Confirmación de José (2026-11-29, segunda revisión), textual:** «1, pero DESPACHO NO ES EL DESTINO DE LAS
SOLICITUDES, ABRA UN SELECT PARA SCOGER A QUE DEPENDENCIA SE ENVIA Y EN CASO DE NO SELECCIONAR 1 , SE ENVIA A
ATENCION AL CIUDADANO». La opción 1 era: «INRED pasa a entidad hija y se crea "Despacho del Alcalde" como destino».

Antes de esta confirmación, estas decisiones no tenían respaldo escrito: no estaban en ningún documento fusionado ni en
la memoria del proyecto.

Lo que esto obliga a cambiar, comprobado en el código y en la ficha:

- **Ficha D-1.3** (`ficha…:17-19`) dice que «las 13 dependencias actuales pasan a la Alcaldía». Ahora pasan 12: INRED
  sale como entidad hija y conserva sus trámites (`tramites.dependencia_id` usa `restrictOnDelete`).
- **Ficha P2** (`ficha…:25`) queda resuelta: el destino por omisión es Atención al Ciudadano.
- **Atención al Ciudadano no existe como dependencia.** Las 13 filas son las de
  `tramites_con_base_propia.php:47-50`, y en `backend/database` solo aparece «Atención al ciudadano» como texto dentro
  de los JSON de trámites. Hay que crearla, igual que «Despacho del Alcalde».
- **La lista ya existe y ya es opcional.** `realizar-una-peticion.vue:1304-1314` tiene un `<select>` con la opción
  vacía «Que la Entidad la asigne», y `validar()` no exige dependencia. Lo que cambia es de dónde salen las opciones
  (de la API, no de `DEPENDENCIAS = ['Despacho del Alcalde']`, línea 256) y la regla cuando se deja en blanco.
- **El texto de ayuda contradice la decisión.** `realizar-una-peticion.vue:1316-1328` dice que el Despacho del
  Alcalde es el «destino por defecto (A-11 del módulo 04)». Hay que cambiarlo en T9.
- **La regla «en blanco → Atención al Ciudadano» tiene que vivir en el backend.** Hoy `enviar()` no envía nada y no
  hay endpoint de peticiones (§7.4). La regla del proyecto exige validar en los dos lados, así que asignar solo desde
  el sitio no basta.

## 7. Contraste con la matriz ITA de la Procuraduría

Fuente: `docs/detalle-sede-ita/Matriz vigilancia del Cumplimiento Normativo de la Ley 1712 de 2014 - Versión 2026.xlsx`.
Se leyó completa (hojas «Matriz ITA 2023 » e «Instrucciones Generales»). El archivo se llama «Versión 2026», pero
la hoja y su título dicen «Matriz de Cumplimiento Versión - 2023». Las columnas de cumplimiento (SI, NO, N/A y
observaciones) están vacías: es la plantilla, no una evaluación.

Aquí solo se cruzan los ítems que dependen de la entidad y de las dependencias. Leyenda de las columnas:
**BD** = `entidads` o `dependencias` hoy; **API** = lo que entregan `EntidadResource` y `FooterResource`;
**Sitio** = lo que se publica; **Plan** = lo que el plan v3.5 prevé y en qué fase.

### 7.1 Pie de página (Anexo 2 de la Resolución 1519 de 2020, filas 18-29 de la matriz)

| Ítem de la matriz | BD | API | Sitio | Plan |
|---|---|---|---|---|
| b. Nombre de la entidad, con dirección, departamento y municipio | Sí, en texto libre | Sí | Escrito en el código del pie | Fase 1 (dirección pasa a `sedes_fisicas` con `municipios`) |
| c. Redes sociales | Sí, en JSON `redes` | Sí | **Sí, desde la API**, con `REDES_RESPALDO` si falla | Fase 1 (`redes_sociales`, `entidad_redes`) |
| Conmutador | Sí (`telefono`) | Sí; en el pie la clave se llama `commutador` | Escrito en el código del pie | Fase 1 (`entidad_contactos`) |
| Línea gratuita o de servicio a la ciudadanía | Sí (`linea_gratuita`, `linea_atencion`) | **Solo en `/entidad`. `FooterResource` no la entrega** | Escrita en el código del pie (`018000 955 532`) | Fase 1 |
| Línea anticorrupción | Sí | Sí | Escrita en el código. Ver B3 | Fase 1 |
| d. Canales físicos y electrónicos | Parcial: un `horario` en texto y un correo de atención | Sí | Escritos en el código del pie | Fase 1 (`sedes_fisicas`, `horarios_atencion`) |
| e. Correo de notificaciones judiciales | Sí | Sí | Escrito en el código del pie | Fase 1 |
| f. Mapa del sitio | No aplica (es una página) | — | Sí, `/mapa-del-sitio` | Fase 2 lo lee del menú |
| g. Políticas | JSON `politicas` + `Politica::enlacesExtraDelPie()` | Sí | **Sí, desde la API** (políticas propias) | **[Corregido]** El JSON se retira en la Fase 1 (plan §5; ficha §4 y T11). La Fase 4 rehace las políticas en sí |

Evidencia: `create_entidads_table.php:16-38`; `FooterResource.php` (`toArray`); `EntidadResource.php` (`toArray`);
`layouts/default.vue:46-62` (solo pide redes y políticas a `/identidad/footer`); `PiePaginaGovco.vue:160-197`
(valores por defecto de la sede).

Hechos que salen de esta tabla:

- **H1.** Del pie, el sitio solo toma de la API las redes y las políticas. Nombre, dirección, horario, teléfonos y
  correos salen de los valores por defecto de `PiePaginaGovco.vue`. Cambiarlos en el panel no cambia el pie.
- **H2.** `FooterResource` no entrega `linea_gratuita` ni `linea_atencion`, y la matriz exige la línea gratuita en el
  pie. Cuando la Fase 1 haga que el pie lea de la API, hay que añadirla al recurso y al contrato, o el pie la pierde.
- **H3.** La clave `commutador` está mal escrita (lo correcto es «conmutador»). Es parte del contrato público, así que
  corregirla es un cambio de contrato. **Ya está cubierto:** la ficha lo trata como B7 (T8 añade `conmutador` y T11
  retira `commutador`).
- **H2 sigue abierto.** La ficha (T8 y T9) dice que el pie leerá de la API, pero no dice de qué recurso. Si sigue
  siendo `/identidad/footer` (`layouts/default.vue:48`), la línea gratuita no llega al pie.

### 7.2 Menú Transparencia, sección 1 «Información de la entidad» (filas 38-74)

`sitio/app/pages/transparencia.vue` es hoy una `SeccionEnPreparacion`: no publica ningún ítem. El plan v3.5 deja
Transparencia fuera de alcance (§6, «Fuera de alcance por ahora»), pero varios ítems dependen de tablas de la
Fase 1 y la Fase 3.

| Ítem | Qué exige la matriz | BD hoy | Plan v3.5 | Brecha |
|---|---|---|---|---|
| 1.1.a y 1.1.b | Misión, visión, funciones y deberes, con norma de creación y modificaciones | **No existe** | Fase 1: misión, visión y funciones en `entidades` (§5) | El plan no guarda la **norma de creación ni sus modificaciones** |
| 1.2.a | Organigrama legible con dependencias, **extensiones**, al menos un **correo** por área y **nombre, apellido y cargo del responsable** | `dependencias` sin padre, contacto ni responsable | Fase 1: árbol, `dependencia_contactos`, imagen en `file_media`. Fase 3: `dependencias.responsable_id` | Solo se completa al terminar la Fase 3 |
| 1.4.a-1.4.e | Contacto, nombre de la sede, dirección con departamento, municipio y **corregimiento si aplica**, horarios y días, contactos por dependencia | Texto libre en `entidads`; nada por dependencia | Fase 1: `sedes_fisicas`, `horarios_atencion`, `municipios`, `dependencia_contactos` | **Corregimiento**: el plan deja fuera los centros poblados del DANE (§1 línea 26, §5 y §6) |
| 1.5.1-1.5.10 | Directorio de servidores y contratistas | No existe | Fase 3 (ver 7.3) | Ver 7.3 |
| 1.6.1 | Entidades del sector, **con enlace a su sitio web** | No existe | Fase 1: `entidad_padre_id` y `dominio` | Sirve para los entes adscritos (INRED). No cubre entidades del sector que no sean hijas |
| 1.7.1 | Agremiaciones y asociaciones de las que la entidad es parte, con enlace | No existe | **No aparece** | Sin tabla ni fase |
| 1.13.1-1.13.7 | Entes de control: nombre, dirección, teléfono, correo, sitio web, **tipo de control** y mecanismos internos de supervisión | No existe | **No aparece** | Sin tabla ni fase |

Búsquedas que respaldan «no existe» y «no aparece»: `agremiac`, `entes de control`, `organismos de control` y
`Contralor` dan 0 resultados en `backend/app`, `backend/database`, `sitio`, `panel/src` y `contract`. **[Corregido,
más preciso]** `misión`, `visión` y `funciones` como palabra completa dan 0 resultados en `contract`,
`backend/app`, las migraciones, `panel/src` y `sitio/app`, salvo comentarios de código y textos de trámites y de
`pqrsd.vue`. La búsqueda anterior sin límite de palabra también encontraba «emisión», «comisión» y otras. En el plan v3.5, `vigilan`, `tipo de control`, `agremia` y
`sitio web` dan 0 resultados.

### 7.3 Directorio de servidores públicos (1.5, Decreto 1081 de 2015, art. 2.1.1.2.1.5)

La matriz pide diez campos. La especificación (`entidad-transparencia/.../requisitos-funcionales.md:495`, RF-02-006),
el plan (§3, línea 77, y Fase 3) y el contrato (`ServidorPublicoItem`, `openapi.yaml:4129-4147`) cubren estos:

| Campo de la matriz | Especificación y plan | Contrato |
|---|---|---|
| 1.5.1 Nombres y apellidos | Sí | Sí |
| 1.5.2 País, departamento y ciudad de nacimiento | **No** | **No** |
| 1.5.3 Formación académica | **No** | **No** |
| 1.5.4 Experiencia laboral y profesional | **No** | **No** |
| 1.5.5 Cargo | Sí | Sí |
| 1.5.6 Dependencia | Sí | Sí |
| 1.5.7 Correo institucional | Sí | Sí |
| 1.5.8 Teléfono institucional | Como extensión | `extension` |
| 1.5.9 Escala salarial | Fase 3, «alcance por confirmar con José» | **No** |
| 1.5.10 Contratistas: objeto, honorarios, fechas | **No** | **No** |

- **H4.** Hay una colisión directa: el plan restringe el directorio público a nombre, cargo, dependencia, correo y
  extensión (RN-01, plan §3 línea 77). La matriz exige además los campos 1.5.2, 1.5.3, 1.5.4, 1.5.9 y 1.5.10.
  La especificación pide sincronizar con SIGEP cada 24 horas hábiles (`SIGEP:Sincronizar`, línea 502). El plan
  no menciona esa sincronización: solo dice «SIGEP único parcial» (línea 178). La matriz no dice si un enlace a
  SIGEP basta para cumplir, así que esta decisión le corresponde a José.

### 7.4 Atención y servicios a la ciudadanía (filas 248-272)

| Ítem | Estado verificado |
|---|---|
| 2.2 Agendar cita presencial e indicar horarios de las sedes físicas | **[Corregido]** Hay un módulo «Citas y turnos» en el panel, pero es solo un **marcador** sin implementar: `panel/src/router/index.ts:50-53` («Comparten marcador hasta que cada uno se implemente»), el permiso `citas.ver` (`CatalogoPermisos.php:60`) y `/citas` (`panel/src/config/permisos.ts:24`). No hay rutas de API, tablas ni páginas en el sitio. El plan deja «los 16 módulos marcadores» fuera de alcance (§6). Los horarios por sede llegan con `horarios_atencion` (Fase 1) |
| 3.2.7 Dirección de correspondencia con barrio, vereda o corregimiento, municipio o distrito y país | El formulario solo tiene `direccion` en texto libre (`realizar-una-peticion.vue:110-131`). El catálogo `municipios` de la Fase 1 podría alimentarlo, pero el plan no lo dice, y los corregimientos quedan fuera |
| 3.1 Condiciones técnicas (acuse, seguimiento, integración) | `enviar()` (`realizar-una-peticion.vue:560-597`) valida y muestra un aviso, pero **no llama a ninguna API**. `routes/api.php` no tiene ruta de peticiones ni de PQRSD. Está fuera de la Fase 1, pero hoy el formulario no entrega nada |
| Destino de la solicitud | Ver §5, punto 2, y §6 («Despacho del Alcalde») |

### 7.5 Lo que la ficha de la Fase 1 debe decidir por esta matriz

Estas son decisiones, no hipótesis. Cada una sale de una brecha verificada arriba:

1. Si `entidades` guarda la **norma de creación y sus modificaciones** (1.1), o si eso queda para Transparencia.
2. Si entra el **corregimiento** (1.4.c y 3.2.7). Eso exige cargar al menos los centros poblados de Santa Marta, que
   hoy el plan excluye.
3. Si la Fase 1 crea **entes de control** (1.13) y **agremiaciones** (1.7), que no tienen fase. Su forma (nombre,
   dirección, teléfono, correo, web y tipo) se parece a `entidad_contactos`, pero no son entidades hijas. Meterlas en
   `entidades` rompería la regla de una sola raíz y el árbol de dos niveles.
4. Añadir `linea_gratuita` al recurso que lea el pie (H2). **[Corregido]** `commutador` ya lo resuelve la ficha (B7).
5. Fase 3: qué campos del 1.5 se publican y si basta un enlace a SIGEP (H4).
6. Que la ficha recupere **misión, visión y funciones**, que el plan sí incluye (H6, en §9).

## 8. Pendiente

- B1, B2 y B3 quedan como **hallazgos sin corregir**. Este documento es solo una auditoría: no cambia código.
- H1 a H10 y las decisiones de §7.5 quedan para la ficha de la Fase 1 (y la de la Fase 3 en el caso de H4).
- **[Corregido]** `contract/openapi.yaml`: `GET /entidad` documenta solo `200`. `PATCH /panel/entidad` documenta `200`,
  `401` y `422`; le faltan `403` (la ruta exige `can:entidad.editar`, `routes/api.php:179`), `404` y `500`.
- José aprueba la ficha de la Fase 1 antes de ejecutar (hoy está en borrador).

## 9. Segunda revisión: hallazgos nuevos y contraste con la ficha de la Fase 1

Cada punto se comprobó en `origin/develop` `7eecbe3`.

- **H5. La guardia no detecta la línea gratuita.** El patrón de teléfono solo reconoce números que empiezan por
  `(+57)` (`sitio/tests/ayudas/datos-institucionales.ts:40`). `018000 955 532` está escrito en
  `PiePaginaGovco.vue:176`, `atencion.vue:46` y `accesibilidad.vue:91`, y no figura en la línea base (18 entradas: 6 del
  pie permanentes, 6 de `atencion.vue`, 5 de `accesibilidad.vue` y 1 de `realizar-una-peticion.vue`). La lista de B6
  de `docs/verificacion-plan-jose.md:125-135` tampoco lo menciona. Si T9 limpia esas páginas, la guardia no avisará si
  la línea gratuita sigue escrita en el código.
- **H6. La ficha dejó fuera misión, visión y funciones.** El plan las pone en `entidades` (§5, línea 120). La ficha
  (T2, `ficha…:37`) solo dice renombrado, `uuid`, padre, raíz única y NIT único; `misi`, `visi` y `funciones` dan 0
  resultados en la ficha. Son el ítem 1.1 de la matriz.
- **H7. La ficha no trae la matriz de trazabilidad que pide el plan.** G10 (`plan:49`) exige una «ficha de fase con
  matriz RF → tabla → endpoint → prueba», y la línea 159 la repite («matriz RF→prueba»). La ficha no contiene ningún
  `RF-`: solo remite a `make trazabilidad` al cerrar cada entrega (`ficha…:48`).
- **H8. El comentario del despliegue cuenta mal los sembradores.** `despliegue-remoto.sh:599` dice «los cuatro
  sembradores que llama», pero `SedeSeeder.php:51-56` llama a seis: Entidad, Menu, Politica, Tramite, Permission y
  SuperAdmin.
- **H9. B1 de `docs/verificacion-plan-jose.md` dice «lo que se edite en el panel (Entidad y Menú)».** El menú no se
  puede editar: la API solo tiene `GET /identidad/menu` (`routes/api.php:87`) y el panel no tiene pantalla de menú. La
  prueba de esa auditoría editó la base de datos directamente. Hoy la pérdida real es solo de la Entidad; la del menú
  aparece cuando la Fase 2 lo haga editable. La ficha incluye `MenuSeeder` en T1, lo que es correcto como prevención.
- **H10. La matriz y la regla del proyecto no dicen lo mismo sobre el +57.** La matriz, en el conmutador (fila 24),
  dice «Todas las líneas telefónicas deberán incluir el prefijo de país +57». La regla RN-B1-017
  (`sede-electronica-doc/01-estructura-identidad/sede.md:125`) exceptúa las líneas 018000 y 019000, y el pie publica
  `018000 955 532` sin +57 (`PiePaginaGovco.vue:176-180`). Las dos citan el Anexo 2 de la Resolución 1519 de 2020. El
  texto del anexo no está en el repositorio, así que aquí no se puede decidir cuál tiene razón.

Lo que la ficha **sí** cubre de este informe: B1 (T1), raíz única (T7, su B3), `commutador` (T8, su B7), dominio único
(T9, su B5), «Despacho del Alcalde» (P2) y los teléfonos repetidos (P3, que es el B3 de aquí).

**Resuelto con José (2026-11-29):** ver §6. INRED pasa a entidad hija; «Despacho del Alcalde» y «Atención al
Ciudadano» se crean como dependencias; el destino por omisión es Atención al Ciudadano.

## 10. Tercera revisión (2026-11-29, `origin/develop` en `7eecbe3`)

**Método.** Se sacaron de §1 a §9 todas las citas `archivo:línea` y se volvió a leer cada línea en `origin/develop`.
Todas coinciden; ninguna necesitó corrección. También se confirmó que `IdentidadService.php:35,49` lanza
`ModelNotFoundException` con un mensaje propio («No se encontró la entidad configurada.»), así que el 404 de
`IdentidadController` no expone detalles internos. La comparación de B2 sigue siendo válida.

**Ítem «a» del pie, que faltaba en §7.1.** Los logos de GOV.CO y de la marca CO están en `PiePaginaGovco.vue:384-386`
(`govco-logo`, `govco-co`), y la barra superior enlaza a `https://www.gov.co/home/` (`BarraSuperior.vue:26`). No
dependen de la base de datos.

### Hallazgos nuevos

- **H11. El formulario no ofrece «Solicitud de información».** La matriz 3.2.1 exige las opciones «Petición,
  Queja/Reclamo, Solicitud de Información, Denuncia, Sugerencia/Propuesta». El formulario ofrece `peticion`, `queja`,
  `reclamo`, `sugerencia`, `denuncia` y `felicitacion` (`realizar-una-peticion.vue:57-64` y `:68-75`). «solicitud de
  información» y «acceso a la información» dan 0 resultados en `pqrsd.vue` y en el formulario. Es justo el tipo que
  regula la Ley 1712, y sin él tampoco se pueden producir los informes de la matriz 4.10.2 y de la hoja de solicitudes
  (filas 127-134 y 280-283: recibidas, trasladadas, tiempo de respuesta y negadas).
- **H12. Falta NUIP entre los tipos de documento.** La matriz 3.2.3 nombra cédula de ciudadanía, NUIP, cédula de
  extranjería, NIT y pasaporte. El formulario (`realizar-una-peticion.vue:165-171`) tiene cédula de ciudadanía, cédula
  de extranjería, NIT, pasaporte y tarjeta de identidad, pero no NUIP.
- **H13. No hay mecanismo contra el SPAM (matriz 3.1.3).** `captcha`, `honeypot` y `spam` dan 0 resultados en el
  formulario. Hoy no tiene consecuencias, porque el formulario no envía nada (`:550-558`, «Enviar no radica nada»), y
  `seguimiento.vue` es una `SeccionEnPreparacion`. Pero el día que exista el endpoint, la matriz y la regla de
  limitación de peticiones del proyecto lo exigen.
- **H14. INRED: ni la ficha ni el plan dicen a qué entidad queda su fila de `dependencias`.** Lo comprobado:
  - Los trámites no tienen `entidad_id`. Su único vínculo institucional es `tramites.dependencia_id`, que es nullable y
    usa `restrictOnDelete` (`tramites_con_base_propia.php:71`).
  - El sembrador **nunca** asigna INRED ni las Alcaldías Locales. `DependenciaDeTramite::REGLAS`
    (`DependenciaDeTramite.php:34-44`) solo conoce nueve dependencias. Con los datos sembrados, 0 trámites apuntan a
    INRED; solo el panel puede asignarlo (`GuardarTramiteRequest.php:59`). Cuántos hay en staging no se sabe hasta
    hacer la consulta de solo lectura que la ficha ya pide (§4).
  - El criterio de T3 dice «13 filas con `entidad_id` = la raíz» (`ficha…:38`). Con la decisión de José, eso deja la
    fila INRED colgando de la Alcaldía mientras INRED es otra entidad. El modelo del plan permite mover esa fila a
    `entidad_id` = INRED sin cambiar su id. Cuál de las dos cosas se hace es una decisión que falta.
- **H15. Los ítems PQRSD (H11-H13) no tienen fase en el plan.** PQRSD es un módulo marcador del panel
  (`panel/src/router/index.ts:51`) y el plan deja los 16 marcadores fuera de alcance (§6). Ninguna fase de la 1 a la
  8 trata la radicación.

### Lo que no cambió

§1 a §9 siguen siendo válidos con las correcciones ya marcadas. Las decisiones abiertas son las de §7.5.

**H14 resuelto con José (2026-11-29):** «Mover a INRED». La fila INRED de `dependencias` conserva su id y pasa a
`entidad_id` = INRED, y sus trámites quedan bajo INRED sin tocarlos. Hay que corregir el criterio de T3 de la ficha:
12 filas quedan en la raíz y 1 en INRED (más «Despacho del Alcalde» y «Atención al Ciudadano», que se crean en la raíz
según §6).
