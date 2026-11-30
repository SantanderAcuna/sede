# Revisión del plan frente a la matriz ITA (`docs/detalle-sede-ita/`)

Fecha: 2026-11-30. Base verificada: `origin/develop` en `7eecbe3`. Rama: `docs/matriz-ita`.

Este documento cruza la matriz ITA con el plan v3.5 y con el código real (BD, backend, panel y sitio). Cada hueco
indica la fila de la matriz que lo origina y la comprobación que se hizo en el código. Lo que no se pudo comprobar
está en la sección 6.

## 1. Qué es el archivo y cómo se leyó

- Archivo: `docs/detalle-sede-ita/Matriz vigilancia del Cumplimiento Normativo de la Ley 1712 de 2014 - Versión 2026.xlsx`
  (94 676 bytes). Dos hojas: `Matriz ITA 2023` (282 filas) e `Instrucciones Generales` (37 filas, «Nivel 0, Anexo 2»).
- **El archivo no está en git** (`git status` del repositorio principal lo muestra como carpeta sin seguimiento). Hasta
  que se versione, nadie más puede reproducir esta revisión (pregunta P6).
- Se leyó descomprimiendo el `.xlsx` y leyendo su XML con la biblioteca estándar de Python, sin ejecutar nada del archivo.
  Las filas que se citan son los números de fila de la hoja `Matriz ITA 2023`.
- **Discrepancia de versión (comprobada):** el nombre del archivo dice «Versión 2026», pero la hoja se llama
  `Matriz ITA 2023` y su encabezado (fila 1) dice «Versión - 2023». No se puede saber por el archivo cuál versión de
  la matriz aplica. Hay que confirmar la fuente y la fecha con quien lo entregó (pregunta P7).
- Contenido: 270 filas con un requisito. Por sección: Anexo 1 accesibilidad (9), Anexo 2 identidad, footer, políticas y
  menú destacado (20), 1 Información de la entidad (37), 2 Normativa (14), 3 Contratación (11), 4 Planeación y
  presupuesto (34), 5 Trámites (5), 6 Participa (50), 7 Datos abiertos (40), 8–10 Grupos de interés, normatividad
  especial y tributaria (17), Atención y servicios (25), Noticias (1), Anexo 3 seguridad (3), Informes de solicitudes (4).

## 2. Estado de cada sección frente al código y al plan

«Fase» es la que el plan v3.5 asigna. «Sin fase» significa que ningún apartado del plan la cubre.

| Sección de la matriz | BD | Backend | Panel | Sitio | Plan v3.5 |
|---|---|---|---|---|---|
| Anexo 2: top bar y footer | `entidads` (parcial) | `FooterResource`, `TopBarResource` | `EntidadView` | Pie con datos escritos en el código | **Fase 1** |
| 1.1–1.4 misión, estructura, directorio institucional | No existe nada | No | No | No | **Fase 1** (con huecos, sección 3) |
| 1.5 directorio de servidores | No | No | No | No | Fase 3 (con huecos, sección 4) |
| 1.6 directorio de entidades, 1.7 agremiaciones, 1.13 entes que vigilan | No | No | No | No | **Fase 1** (decisión de José, 2026-11-30) |
| 1.11 calendario, 1.14 hojas de vida | No | No | No | No | **Sin fase** |
| 2 Normativa | Solo `tramite_normas` (de trámites) | No | No | `normativa.vue`: 734 líneas, sin API | Fuera de alcance (Transparencia) |
| 3 Contratación, 4 Planeación y presupuesto | No | No | No | `transparencia.vue`: marcador «en preparación» | Fuera de alcance (Transparencia) |
| 5 Trámites | `tramites` y 8 tablas más | Sí | Sí | Sí | Fase 5 |
| 6 Participa | No | No | No | `participa/*`: sin API | **Sin fase** |
| 7 Datos abiertos, 8–10 grupos, normatividad especial, tributaria | No | No | No | No | Fuera de alcance (Transparencia) |
| Atención: canales y cita | `tramite_puntos_atencion`, `tramite_canales` (de trámites) | No hay citas | Marcador `citas` | `atencion.vue` con datos escritos | **Sin fase** |
| Atención: PQRSD (25 requisitos) | No | **No hay ruta** que reciba una petición | Marcador `pqrsd` | Formulario que **no registra nada** (lo declara él mismo) | **Sin fase** |
| Noticias | `noticias`, `noticia_imagenes` | Sí | Sí | Sí | Fase 7 |
| Anexo 1 accesibilidad, Anexo 3 seguridad | — | — | — | Trabajo transversal | Transversal |

Comprobaciones detrás de la tabla: tablas leídas de las migraciones; rutas de `backend/routes/api.php` (no hay ninguna
de peticiones ni de citas); `sitio/app/pages/{normativa,transparencia,participa,pqrsd,realizar-una-peticion,seguimiento}.vue`
sin llamadas a la API; marcadores `pqrsd`, `citas` y `transparencia` en `panel/src/router/index.ts:52-60`;
`realizar-una-peticion.vue:14-18,622` declara que no se registra nada.

## 3. Huecos que cambian la Fase 1 (entidad y dependencias)

Cada uno se contrastó con el plan (`claude/plan-correccion-bd-modulos-2026-11-13.md §5`, `:120-123`) y con el código.

| # | Fila | Qué exige la matriz | Qué hay hoy | Qué agregar a la Fase 1 |
|---|---|---|---|---|
| H1 | 38, 39 | «Misión y visión» y «**Funciones y deberes**», «incluyendo norma de creación y sus modificaciones» | Ningún campo en BD, API, panel ni sitio (búsqueda de «misión/visión» sin resultados reales) | `entidades` ya prevé misión, visión y funciones; **faltan `deberes` y la norma de creación y sus modificaciones** (acto: tipo, número, fecha, enlace) |
| H2 | 40 | Organigrama legible con dependencias, **extensiones**, al menos un correo y **nombre, apellido y cargo del responsable** de cada área | Nada. `dependencias` solo tiene nombre y orden | `extension` en `dependencia_contactos`; el responsable viene de `servidores_publicos`, que el plan crea en la Fase 3: **hasta entonces el organigrama no cumple** |
| H3 | 43–46 | Directorio de sedes, oficinas, sucursales o regionales: nombre de la sede, dirección con departamento y municipio o distrito (**y corregimiento**), horarios y días, contacto de cada área | Una sola dirección en texto en `entidads` | `sedes_fisicas` con **tipo de sede** (principal, oficina, sucursal, regional) y **corregimiento**; el catálogo DANE del plan no trae centros poblados, así que el corregimiento sería texto |
| H4 | 24, 26, 42 | Footer y directorio incluyen **línea gratuita** y **canales físicos y electrónicos de atención** | `Entidad` tiene `linea_gratuita` pero `FooterResource` **no la expone** (0 apariciones); el sitio la tiene escrita en el código | Exponer `linea_gratuita` y los canales en la API del pie; `tipos_contacto` debe cubrir canal físico y electrónico |
| H5 | 57, 58, 67–73 | Directorio de entidades del sector, de agremiaciones, y **entes y autoridades que vigilan** (nombre, dirección, teléfono, correo, enlace, tipo de control) | Nada. El plan solo tiene `entidad_padre_id` (entes adscritos), que es otra relación | Tabla de entidades relacionadas con su tipo de relación (sector, gremio, ente de control) y catálogo de tipos de control. José decidió el 2026-11-30 que **entra en la Fase 1** (`entidades_relacionadas`, `tipos_relacion_entidad`, `tipos_control`) |
| H6 | 250 | Mecanismo para **agendar cita** de atención presencial, con horarios de las sedes | No hay tabla ni ruta; solo un marcador del panel | `horarios_atencion` (plan) da los horarios; el agendamiento **no tiene fase** |
| H7 | 17–29 | Top bar y footer: nombre, redes, conmutador, línea gratuita, línea anticorrupción, canales, notificaciones judiciales, mapa del sitio, políticas | Pie con todo escrito en el código salvo redes y políticas (hallazgo B2 de `docs/verificacion-plan-jose.md`); el enlace al mapa del sitio sí existe (`PiePaginaGovco.vue:221`) | Ya cubierto por el plan; se suman H4 y las pruebas de contrato del pie |

## 4. Huecos que afectan a otras fases (no se tocan en la Fase 1)

- **Fase 3, directorio de servidores (filas 47–56):** la matriz pide lugar de nacimiento (país, departamento, ciudad),
  formación académica, experiencia laboral, teléfono institucional, escala salarial y, para contratistas, objeto,
  valor de los honorarios y fechas. El modelo del plan trae dependencia, SIGEP, identificación, nombres, cargo, correo,
  extensión, ingreso y salida (plan `:77`). **Faltan** nacimiento, formación, experiencia, teléfono y los datos del
  contrato. Además el plan fija que el directorio público solo muestra nombre, cargo, dependencia, correo y extensión
  (RN-01): la matriz exige publicar más. La colisión entre RN-01 y las filas 48–50 se resuelve en la ficha de la Fase 3,
  con José, antes de diseñar la tabla.
- **PQRSD (filas 251–272):** el plan no tiene fase para el backend. La matriz pide acuse con fecha y hora, validación,
  anti-spam, seguimiento en línea, mensaje de falla, integración con el sistema de PQRSD, queja anónima, tipos de
  documento, modalidad de respuesta, dirección con barrio, vereda o corregimiento, adjuntos y aviso de aceptación.
  Hoy el formulario del sitio no envía nada. Es el mayor hueco funcional frente a la matriz.
- **Participa (50 requisitos), Transparencia (contratación, planeación, normativa, datos abiertos, tributaria):** el plan
  los declara fuera de alcance «por ahora» (decisión de José). La matriz muestra que son 166 de las 270 filas (normativa 14, contratación 11, planeación 34, participa 50, datos abiertos 40 y grupos, normatividad especial y tributaria 17).

## 5. Cambios propuestos a la ficha de la Fase 1

La ficha se actualiza en `docs/ficha-fase-1-entidad-y-dependencias-2026-11-30.md` con lo siguiente (ya aplicado):

1. `entidades` suma `deberes` y la norma de creación y sus modificaciones (H1), antes de cerrar la tarea T2.
2. `dependencia_contactos` suma `extension` (H2); el organigrama se declara incompleto hasta la Fase 3 (responsable).
3. `sedes_fisicas` suma tipo de sede y corregimiento (H3).
4. El pie de la API expone `linea_gratuita` y los canales (H4).
5. Los directorios de la sección 1.6, 1.7 y 1.13 entran en la Fase 1 (decisión D-1.4).
6. José decidió el 2026-11-30 que, después de la Fase 1, la siguiente fase nueva es **PQRSD con backend**; citas y
   Participa quedan para después (decisión D-1.5).
7. Preguntas abiertas en la ficha: P6 (versionar el `.xlsx`) y P7 (qué versión de la matriz manda).

## 5 bis. Hallazgos adicionales de la segunda pasada (fila por fila)

El detalle de las 270 filas está en `docs/matriz-ita-fila-por-fila-2026-11-30.md`. Resultado del conteo (suma 270): 91 filas sin
ninguna implementación, 94 que son marcadores o páginas sin contenido, 39 con interfaz solo en el sitio, 13 parciales,
19 que existen (completas o con el dato escrito en el código), 12 transversales y 2 encabezados. Además:

| # | Hallazgo | Evidencia | Severidad |
|---|---|---|---|
| C1 | **Siete endpoints que sí existen están marcados `x-status: pending` en el contrato:** `/entidad`, `/identidad/top-bar`, `/identidad/footer`, `/identidad/menu`, `/panel/login`, `/panel/logout` y `/panel/perfil`. `DerivaDelContratoTest` solo exige ruta a las operaciones `implemented` y las `pending` las ignora, así que **borrar esas rutas no rompería ninguna prueba**. Son justo los de la Fase 1 | `contract/openapi.yaml` (`x-status` de cada ruta); `backend/tests/Feature/Contrato/DerivaDelContratoTest.php:10-48,70-88` (leído, no ejecutado) | Media |
| C2 | **El formulario PQRSD se aparta de la matriz (filas 261–272):** no tiene el tipo «Solicitud de información» (tiene Petición, Queja, Reclamo, Sugerencia, Denuncia y Felicitación); la lista de documentos trae «Tarjeta de identidad» y no el NUIP que pide la fila 263; la dirección de correspondencia es un solo texto y la fila 267 pide dirección, barrio, vereda o corregimiento, municipio o distrito y país | `realizar-una-peticion.vue:57-72,106-130,165-171` | Media |
| C3 | La guardia de datos institucionales no detecta la línea gratuita `018000 955 532`: su patrón de teléfono exige `(+57)`. El número está escrito en `atencion.vue:46`, `accesibilidad.vue:91` y `PiePaginaGovco.vue:176`, y la línea base no lo lista | `sitio/tests/ayudas/datos-institucionales.ts:40`; `datos-institucionales.linea-base.json` | Baja |
| C4 | El comentario del despliegue habla de «los cuatro sembradores» y `SedeSeeder` llama a seis (Entidad, Menú, Política, Trámite, Permisos y SuperAdmin) | `deploy/droplet/despliegue-remoto.sh` (comentario previo a la línea 606); `SedeSeeder.php` | Baja |
| C5 | La API de PQRSD que necesita la matriz (filas 252–257 y 280–283) exige guardar fecha y hora de recepción, traslado a otra entidad, tiempo de respuesta y negación de acceso, porque los informes de las filas 127–134 y 280–283 salen de ahí. Cuando se abra esa fase, el modelo debe nacer con esos campos | filas de la matriz citadas | Diseño |
| C6 | El catálogo DANE de la Fase 1 (departamentos y municipios) alimenta el campo «Municipio o distrito» del formulario PQRSD (fila 267): conviene que la tabla se diseñe para las dos cosas | fila 267; plan `§5` | Diseño |

### Cruce con la memoria

La memoria tiene dos notas de una sesión paralela sobre este mismo tema (#163 y #165). Se contrastaron con el código y
**coinciden**: el pie solo lee redes y políticas de la API (`default.vue:48-55`), `FooterResource` no entrega
`linea_gratuita`, la clave se llama `commutador`, el plan no tiene entes de control, agremiaciones, norma de creación,
corregimiento ni citas, y el formulario no envía nada. Dos puntos de esas notas se verificaron aparte y también se
confirman: la guardia no detecta `018000` (C3) y el comentario de los sembradores no coincide con el código (C4). Los
demás puntos de esas notas (la tabla de otro documento sobre INRED y «Despacho del Alcalde») no se evaluaron aquí.

## 6. Lo que no se pudo comprobar

- **Qué versión de la matriz aplica** (2023 o 2026): el archivo se contradice (sección 1).
- **Las columnas de «Cumplimiento» (SI/NO/N/A) de la matriz** vienen vacías: la hoja es el cuestionario, no una
  evaluación de la sede. No se puede decir qué porcentaje cumple hoy sin diligenciarla.
- **Los criterios de accesibilidad y seguridad (filas 6–14 y 276–278).** Son criterios técnicos o declaraciones de la
  entidad, no datos de BD. Esta revisión no los evaluó.
- **El aspecto visual del pie (filas 17 y 19).** Se comprobó que los componentes existen, no cómo se ven.

## 7. Cómo repetir la lectura

El guion de lectura fue de un solo uso y no está en el repositorio. El método, con herramientas estándar:

```bash
unzip -p "docs/detalle-sede-ita/Matriz vigilancia del Cumplimiento Normativo de la Ley 1712 de 2014 - Versión 2026.xlsx" xl/workbook.xml
unzip -p "docs/detalle-sede-ita/Matriz vigilancia del Cumplimiento Normativo de la Ley 1712 de 2014 - Versión 2026.xlsx" xl/sharedStrings.xml
```

Cada celda de `xl/worksheets/sheetN.xml` con `t="s"` apunta por su índice a una cadena de `sharedStrings.xml`. Las filas
citadas son los números de fila de esa hoja.
