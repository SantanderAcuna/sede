# Ficha de fase: Fase 1, entidad y dependencias (borrador, 2026-11-30)

Estado: **BORRADOR para aprobación de José. No se ha ejecutado nada.** El plan v3.5 (`claude/plan-correccion-bd-modulos-2026-11-13.md`,
`§7`) exige que José apruebe la ficha antes de ejecutar. Base verificada: `origin/develop` en `12cc7b4`. Entorno de
trabajo: solo staging. Los hallazgos con su evidencia están en `docs/verificacion-plan-jose.md` (B1–B9); aquí solo se
citan por su número.

**Regla de entrega:** cada tarea entra a `develop` por su PR (prueba primero, CI en verde). No se promueve a `staging`
ni a `main` hasta que José lo autorice o la fase esté terminada. Todo cambio de contrato (`contract/openapi.yaml`)
va antes que el código.

## 1. Decisiones resueltas

- **D-1.1 (2026-11-30, José):** la corrección del sembrador (B1) **no** va como entrega aparte: es la primera tarea de
  la Fase 1 (T1).
- **D-1.2:** la «Fase 1» vigente es la del plan v3.5, no la de la Sección 6 de la guía (`docs/verificacion-plan-jose.md §1.1`).
- **D-1.4 (2026-11-30, José):** los directorios de entidades del sector, agremiaciones y entes que vigilan (matriz ITA,
  filas 57, 58 y 67–73) **entran en la Fase 1**, con una tabla de entidades relacionadas.
- **D-1.5 (2026-11-30, José):** después de la Fase 1 la siguiente fase nueva es **PQRSD con backend** (hoy el formulario
  no registra nada). Citas y Participa quedan para después. El plan v3.5 no las tenía y se amplía con esta decisión.
- **D-1.3 (del plan, ya aprobadas):** dos niveles (`entidades` con `entidad_padre_id`, y `dependencias` con padre); una
  sola raíz; las 13 dependencias actuales pasan a la Alcaldía, sin padre y con tipo «sin clasificar»; datos sin fuente
  entran con `confirmado_en` vacío; el catálogo DANE solo trae departamentos y municipios.

## 2. Decisiones abiertas (bloquean tareas concretas)

| # | Pregunta | Bloquea |
|---|---|---|
| P2 | ¿Qué dependencia lleva la marca «destino de solicitudes» mientras no exista la jerarquía real? Hoy el formulario ofrece «Despacho del Alcalde», que no está entre las 13 (B4) | T9 |
| P3 | ¿Cuál es el número de la línea de atención y cuál el de la línea anticorrupción? El sembrador les pone el mismo valor (B8) | T6 |
| P6 | ¿Se versiona en git el archivo `docs/detalle-sede-ita/*.xlsx` (hoy no está en git)? Sin eso nadie más reproduce la revisión | La trazabilidad de H1–H7 |
| P7 | La matriz dice «Versión 2026» en el nombre del archivo y «Versión - 2023» dentro. ¿Cuál es la vigente y de dónde viene? | Cualquier campo nuevo que salga de ella |
| P5 | El logo hoy es una ruta de texto (`/logo-entidad.png`, un archivo de `sitio/public`). El plan lo manda a `file_media`. ¿Se sube el archivo desde el panel ahora, o se conserva la ruta hasta que alguien lo suba? | T6, T10 |

## 3. Alcance y tareas

**Límite conocido (matriz ITA, fila 40):** el organigrama exige el nombre, apellido y cargo del responsable de cada
área, y ese dato vive en `servidores_publicos`, que el plan crea en la Fase 3. Al cerrar la Fase 1 el organigrama
queda **incompleto por diseño**; no se declara cumplido el requisito 1.2.a hasta la Fase 3.

Las cinco entregas siguen el protocolo G12 del plan (expandir → migrar datos → cambiar la lectura → contraer en una
entrega posterior). La **1E** retira lo viejo y solo se hace cuando 1A–1D estén verificadas en staging.

| Entrega | Tarea | Qué se hace | Prueba primero (RED) | Criterio de aceptación |
|---|---|---|---|---|
| 1A | **T1** Sembrador (B1) | `EntidadSeeder` y `MenuSeeder` siembran solo si no existen (patrón de `SuperAdminSeeder`) | Sembrar → editar → sembrar: lo editado se conserva; sin duplicados | Prueba en verde; en staging un cambio del panel sobrevive a un despliegue |
| 1A | **T2** `entidades` | Renombrar `entidads → entidades` con convivencia (el código viejo sigue funcionando durante el despliegue), `uuid` NOT NULL, `entidad_padre_id` (FK `restrictOnDelete`), raíz única (índice parcial), NIT único; **misión, visión, funciones, deberes y norma de creación y sus modificaciones** (matriz ITA, filas 38–39) | Una sola raíz; NIT duplicado rechazado; el código anterior lee y escribe durante la migración; `up → down → up` | Línea base del esquema ajustada (`esquema.linea-base.json:54,57,60`); 0 `uuid` nulos antes de cerrar la columna |
| 1A | **T3** `dependencias` | Extender con `entidad_id`, `dependencia_padre_id`, `tipo_dependencia_id`, código, sigla, descripción, activa, destino de solicitudes; crear `tipos_dependencia`; `CHECK (id <> padre)`; trigger de anticiclos, profundidad ≤ 5 y misma entidad | Ciclo rechazado; profundidad 6 rechazada; padre de otra entidad rechazado; los 13 ids y sus trámites se conservan | 13 filas con `entidad_id` = la raíz y tipo «sin clasificar»; trámites intactos |
| 1B | **T4** DANE | `departamentos`, `municipios`, comando repetible `divipola:importar <archivo>` (el archivo no se versiona) | Códigos como texto (`05`, `05001`); 33 y 1122 filas; segunda corrida sin duplicados; Santa Marta = `47001` | La fuente queda anotada («DANE, DIVIPOLA»). La tabla `municipios` también servirá al campo «Municipio o distrito» del formulario PQRSD (fila 267 de la matriz) |
| 1C | **T5** Catálogos | `tipos_contacto`, `redes_sociales` (facebook, instagram, x, youtube, linkedin), `dominios_confianza`, `tipos_relacion_entidad` (sector, gremio, ente de control) y `tipos_control` (fiscal, social, político, regulatorio, otro; fila 72) | Dominio único, en minúsculas, sin comodines ni esquema; permiso propio y auditoría | Permisos nuevos en `CatalogoPermisos` con Policy y prueba de autorización por recurso |
| 1C | **T6** Contactos, sedes, horarios y conversión | `entidad_contactos`, `dependencia_contactos` (con **extensión**, fila 40), `entidad_redes`, `sedes_fisicas` (con **tipo de sede** y **corregimiento**, filas 43–46), `horarios_atencion`, `entidades_relacionadas` (nombre, tipo de relación, dirección, teléfono, correo, enlace web, tipo de control; filas 57, 58, 67–73), `confirmado_en`; convertir los datos de `entidads` según la tabla de la sección 4 | Conversión con conteos antes y después, ensayada sobre una copia de staging; dato sin fuente entra con `confirmado_en` vacío | Ningún dato se pierde; la lectura vieja sigue disponible hasta la 1E |
| 1C | **T7** Raíz única (B3) | Una sola función resuelve «la raíz» y la usan el repositorio, `IdentidadService` y el controlador | Con dos filas, el `PATCH /panel/entidad` y el pie operan sobre la raíz | La auditoría registra el id de la raíz |
| 1C | **T8** Contrato y API | `contract/openapi.yaml` primero: recursos con lista blanca; el pie expone `linea_gratuita` y los canales de atención (filas 24 y 26; hoy `FooterResource` no la expone); `conmutador` junto a `commutador` (B7); endpoint público de dependencias; regla de redes contra el catálogo (B9) | Las operaciones `/entidad`, `/identidad/top-bar`, `/identidad/footer` y `/identidad/menu` hoy están `x-status: pending` aunque existen: pasan a `implemented` para que `DerivaDelContratoTest` las cubra. Pruebas de contrato y de autorización por recurso; sin identificación en la API pública | Tipos del panel regenerados en el mismo PR |
| 1D | **T9** Sitio | El pie, Atención y Accesibilidad leen de la API; el pie conserva su único respaldo; el formulario de petición toma las dependencias de la API; un solo dominio (B2, B4, B5) | Guardia ampliada **primero** (B6, incluida la línea `018000`, que hoy no detecta) para que la línea base nueva muestre toda la deuda; luego se limpia | Salen de la línea base las 12 entradas no permanentes; verificación en navegador en staging |
| 1D | **T10** Panel y documentos | Pantalla de Entidad nueva (`/admin/configuracion/entidad`); el encabezado del PDF y los metadatos de las políticas leen de la API (`PoliticaDocumentos.php:38,74,150`) | Pruebas de panel (Vitest) y de las políticas; el nombre ya no está escrito en el código | Verificación en navegador en staging |
| 1E | **T11** Contraer | Retirar las columnas y la vista de convivencia; retirar `commutador`; limpiar la línea base | Suite completa; `up → down → up` | Solo con 1A–1D verificadas en staging y copia previa verificada |

Cada entrega cierra con ADR por decisión, `make trazabilidad`, prueba en Docker local, verificación en staging y
aprobación de José.

## 3 bis. Matriz de la matriz ITA → tabla → endpoint → prueba (G10 del plan)

Cada ficha debe traer esta trazabilidad. La fuente de requisitos es la matriz ITA (`docs/revision-matriz-ita-vs-plan-2026-11-30.md`);
las filas son las de la hoja `Matriz ITA 2023`. Los endpoints son propuestas que se fijan en el contrato (T8).

| Filas | Requisito | Tabla | Endpoint (propuesto) | Prueba |
|---|---|---|---|---|
| 20, 21 | Nombre de la entidad y redes en el pie | `entidades`, `entidad_redes`, `redes_sociales` | `GET /identidad/footer` | El pie renderiza lo que devuelve la API; sin respaldo, cae al respaldo único |
| 23–27 | Conmutador, línea gratuita, anticorrupción, canales y notificaciones judiciales | `entidad_contactos`, `tipos_contacto` | `GET /identidad/footer` | Cada tipo de contacto aparece; `linea_gratuita` se expone |
| 38, 39 | Misión, visión, funciones, deberes y norma de creación | `entidades` (campos nuevos) | `GET /entidad` | El campo editado en el panel aparece en el sitio |
| 40 | Organigrama con extensión, correo y responsable | `dependencias`, `dependencia_contactos` (el responsable llega en la Fase 3) | `GET /entidad/dependencias` | El árbol respeta padre e hijas; sin ciclos |
| 42–46 | Directorio institucional: sedes, dirección, municipio, corregimiento, horarios | `sedes_fisicas`, `municipios`, `horarios_atencion` | `GET /entidad/sedes` | Una sede con horario en dos tramos; municipio por código DANE |
| 57, 58, 67–73 | Entidades del sector, agremiaciones y entes que vigilan | `entidades_relacionadas`, `tipos_relacion_entidad`, `tipos_control` | `GET /entidad/relacionadas` | Una fila por tipo de relación; enlace web válido |
| 59, 249 | Servicio al público y canales de atención | `entidad_contactos`, `sedes_fisicas` | `GET /entidad/sedes` | La página de atención sale de la API, sin texto en el código |

Las filas 17, 19, 28–36 ya existen o dependen de otras fases (2 y 4) y no se tocan aquí.

## 4. Conversión de datos de `entidads` (columna por columna)

Se ensaya sobre una copia de staging. Los valores citados salen de `EntidadSeeder.php`; el valor real de staging
no se ha leído (hay que leerlo antes de migrar, con una consulta de solo lectura).

| Columna actual | Destino | Regla de conversión |
|---|---|---|
| `id`, `created_at`, `updated_at` | `entidades` (igual) | Se conservan; `id = 1` es la raíz |
| `uuid` | `entidades.uuid` NOT NULL | Verificar 0 nulos antes de cerrar la columna |
| `nombre`, `sigla`, `nit`, `dominio` | `entidades` (igual) | `nit` pasa a único; `dominio` es la única fuente del dominio (B5) |
| `direccion`, `codigo_postal`, `municipio`, `departamento` | `sedes_fisicas` (sede principal) con `municipio_id` | El municipio se resuelve por nombre contra el catálogo DANE (Santa Marta = `47001`); el departamento sale del municipio (3FN). Si no resuelve, la fila queda con `confirmado_en` vacío y se avisa |
| `pais` | se retira | Lo dice el plan: país y direcciones en texto se retiran |
| `telefono`, `linea_atencion`, `linea_gratuita`, `linea_anticorrupcion`, `correo_atencion`, `correo_notificaciones_judiciales` | `entidad_contactos` con su `tipos_contacto` | Teléfono con número normalizado y formato al mostrar. `linea_atencion` y `linea_anticorrupcion` entran con `confirmado_en` vacío hasta resolver P3 |
| `horario` (texto) | `horarios_atencion` por sede | Si el texto coincide con el patrón conocido («Lunes a viernes de 8:00 a 12:00 y de 14:00 a 18:00»), se parte en filas; si no coincide (por ejemplo, ya editado en el panel), se conserva el texto en una columna de observaciones y la fila queda sin confirmar |
| `redes` (JSON) | `entidad_redes` + `redes_sociales` | Una fila por red. URL inválida o red fuera del catálogo: se omite y se lista en el informe de la migración |
| `politicas` (JSON) | se retira | Las 5 que siembra el sembrador son iguales a las claves de `Politica::COMPONENTES` (comprobado), y el pie ya suma las publicadas (`Politica::enlacesExtraDelPie`). Prueba: la salida del pie no cambia con y sin el JSON |
| `datos_por_confirmar` (JSON) | `confirmado_en` vacío en lo que nombre | Cada nombre de la lista deja su dato sin confirmar; además quedan sin confirmar la línea anticorrupción y el código postal (plan G13) |
| `logo` | `file_media`, colección `logo` | Pendiente de P5; hasta entonces se conserva la columna |

Las columnas nuevas de la matriz ITA (`deberes`, norma de creación, `extension`, tipo de sede, corregimiento) no tienen origen en `entidads`: nacen vacías y se ratifican desde el panel (`confirmado_en` vacío).

`dependencias`: las 13 filas se conservan con sus ids; reciben `entidad_id = 1`, sin padre y tipo «sin clasificar».

## 5. Retroceso

- Antes de cada entrega con datos: copia verificada (`backup:run`) y consulta de solo lectura de los conteos.
- `volver_atras` del despliegue restaura imágenes y entorno, **no** deshace migraciones. Por eso 1A–1D solo agregan o
  renombran con convivencia y el código anterior sigue siendo desplegable hasta la 1E.
- Ninguna `down()` destruye datos sin copia.

## 6. Riesgos

1. La vista de convivencia (T2) no está probada con los permisos de `sede_app`; se demuestra con su prueba o se cambia de
   diseño antes de seguir.
2. Un horario editado en staging no coincide con el patrón (sección 4): la conversión no puede ser total y el informe lo
   debe decir.
3. La guardia solo detecta patrones (B6): no ve lo que se escriba con otra forma. Se amplía antes de limpiar.
4. El valor real de `entidads` en staging es desconocido; si algún dato se editó, T1 aún no habrá corregido B1 y un
   despliegue ya pudo haberlo revertido.
5. El simulador del contrato (A6): la ficha de la Fase 0 dijo que el CI no lo usa (H9, 2026-11-17); no se ha vuelto a
   comprobar. Se mira al empezar T9.
6. Cada entrega rebasa con facilidad las 400 líneas de autoría que usa el proyecto como unidad de revisión; por eso
   hay cinco entregas y no una.

## 7. Estimación

No se da. El plan (A12) pide rotularla como estimación y el repositorio no tiene velocidad medida (la ficha de la
Fase 0 lo dijo igual). Si José la quiere de todos modos, se entrega con ese rótulo.

## 8. Cierre de cada entrega

ADR por decisión, `make trazabilidad`, prueba en Docker local, verificación en staging, aprobación de José y promoción
solo cuando él lo autorice o la fase esté terminada.
