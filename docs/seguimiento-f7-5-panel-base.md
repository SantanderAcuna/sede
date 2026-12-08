# Seguimiento · F7.5 Panel base del CMS

Fase de la especificación `docs/sdd/specs/f7-cms-editorial.md` (F7.5: nuevo esquema de rutas por dominio con
redirecciones, menú lateral por dominio, escritorio, páginas y editor de bloques). Se entrega por cortes, cada uno con
su verificación y su aprobación (D-26).

| Corte | Alcance | Estado |
|---|---|---|
| F7.5a1 | Mapa real de rutas, renombrado, redirecciones que conservan parámetros, permisos por ruta; sin tocar el menú | Hecho en local |
| F7.5b | Lista de páginas en `/contenido/paginas` con título y estado de la versión más reciente, resumen en el escritorio y redirección de `/cms`, `/portal`, `/sede` | Hecho en local |
| F7.5c1 | Editor de una página: datos, direcciones, versiones, SEO y flujo editorial | Hecho y fusionado (PR #956) |
| F7.5c2 | Bloques sin medios: crear, editar, eliminar y ordenar (texto, aviso, enlace, acordeón, lista, separador) | Hecho en local |
| F7.5d | Mediateca del panel: cliente de la API de medios, pantalla de subida y ficha, y selector reutilizable | Hecho en local |
| F7.5c3 | Bloques con medios y documentos (imagen, hero, galería, video, documento) | Hecho (sin publicar) |
| F7.6a | Roles editoriales por sección y auditoría del CMS en el panel | Hecho (sin publicar) |
| F7.6b | Avisos del sitio (API y pantalla) | Hecho (sin publicar) |
| F7.6c | Redirecciones del sitio (API y pantalla) | Hecho (sin publicar) |
| F7.6d | Formularios del sitio y sus campos (API y pantallas) | Hecho (sin publicar) |
| F7.5a2 | Menú lateral por dominio, con la correspondencia con la matriz ITA escrita | Pendiente (cuando `/contenido` tenga sus módulos) |

## F7.5a1 · Rutas por dominio (D-27)

**Qué cambia:** las rutas del panel pasan a cinco dominios. Los **nombres de ruta no cambian** (`panel.entidad`,
`panel.noticias`…), así que los enlaces por nombre no se tocan; solo cambia el `path`. Las rutas anteriores siguen
funcionando: redirigen a la nueva conservando lo que sigue al prefijo (parámetros), la consulta y el ancla.

| Ruta anterior | Ruta nueva |
|---|---|
| `/configuracion/entidad` | `/entidad/datos` |
| `/configuracion/entidad/entes` | `/entidad/entes` |
| `/configuracion/catalogos/dependencias` · `…/organigrama` | `/entidad/dependencias` · `/entidad/organigrama` |
| `/configuracion/catalogos/contactos` · `…/sedes` | `/entidad/contactos` · `/entidad/sedes` |
| `/configuracion/servidores` · `/escalas` · `/hojas-vida` | `/entidad/servidores` · `/entidad/escalas` · `/entidad/hojas-vida` |
| `/configuracion/politicas` | `/contenido/politicas` |
| `/contenidos/noticias` · `/contenidos/carrusel` | `/contenido/noticias` · `/contenido/carrusel` |
| `/tramites` · `/pqrsd` · `/citas` · `/notificaciones` | `/servicios/tramites` · `/servicios/pqrsd` · `/servicios/citas` · `/servicios/notificaciones` |
| `/usuarios` · `/usuarios/roles` · `/auditoria` | `/administracion/usuarios` · `/administracion/roles` · `/administracion/auditoria` |

Sin cambio: `/contenido/menus` (ya estaba en el dominio), `/transparencia/documentos` y los módulos en construcción de
`/transparencia/*`. `/cms`, `/portal` y `/sede` siguen siendo marcadores «En construcción» y la spec los manda a
`/contenido`; se redirigen en F7.5b, cuando exista `/contenido/paginas`. La tabla de la spec (D-27) los llama «rutas actuales»
y sí existen en el enrutador, como marcadores.

**Dónde vive:** `panel/src/config/rutas-panel.ts` es el único sitio donde aparece la ruta anterior; el enrutador la
registra con `redireccionesDeRutas()`. La ruta más específica gana (`/usuarios/roles` a `/usuarios`).

**El riesgo que se cerró:** `PERMISO_POR_RUTA` se indexa por la ruta literal y el enrutador hace
`permiso: PERMISO_POR_RUTA['/…']`. Una ruta renombrada cuya clave no se renombra queda con `meta.permiso` indefinido, y
la guardia (`if (destino.meta.permiso && …)`) deja de comprobarlo sin error ni aviso. Se renombraron las claves y los
ítems del menú (solo la cadena de ruta; el orden y la agrupación por la matriz no cambian) y se añadieron pruebas.

| Prueba | Qué fija |
|---|---|
| RD-1 | 39 rutas anteriores llegan a la nueva, con nombre, parámetros, consulta y ancla |
| RD-2 | toda pantalla con sesión tiene permiso (salvo `/sin-permiso`, por diseño) |
| RD-3 | ninguna clave de `PERMISO_POR_RUTA` apunta a una ruta que no existe |
| RD-4 | las rutas anteriores son solo redirecciones, no pantallas |
| RD-5 | cada ítem del menú lateral es una pantalla real |

**Cambio en una prueba existente:** `permisos.test.ts` exigía que dos rutas con el mismo permiso colgaran una de la otra.
Con `/entidad/datos` y `/entidad/entes` (permiso `entidad.ver`) y `/entidad/dependencias` y `/entidad/organigrama`
(`dependencias.ver`) son hermanas por diseño del dominio; se documentó como excepción explícita en vez de aflojar la regla.

**Verificación:** panel 1149 pruebas (nuevas: 277), lint sin avisos, `vue-tsc` y build. En navegador real (build servido,
API simulada): las rutas anteriores redirigen conservando consulta y ancla; con un perfil sin permisos, cada ruta
anterior termina en `/sin-permiso`.

## Hallazgos

| ID | Tipo | Severidad | Hallazgo | Estado |
|---|---|---|---|---|
| P-1 | accesibilidad | baja | axe (WCAG 2.5.3 etiqueta en el nombre): el botón de plegar el menú lateral tenía `aria-label="Plegar o desplegar el menú"` y un texto visible distinto («Colapsar») | Corregido en F7.5b: el nombre accesible es «Colapsar el menú» (contiene el texto visible) o «Expandir el menú» plegado; prueba `boton-plegar-menu.test.ts` |

## F7.5b · Lista de páginas y escritorio

**Decisión (opción B):** la lista de páginas trae, además de la clave, el tipo, las rutas y si está activa, **el título y el estado de la versión más reciente** de cada página. Esos datos viven en las versiones; se piden con una sola consulta adicional (`Pagina::versionActual()`, una relación `ofMany` por `numero_version` máximo en `es-CO`) y no con una por página. El detalle de una página no cambia.

| Capa | Cambio |
|---|---|
| Backend | `PaginaResource` añade `version_actual` (`uuid`, `numero_version`, `titulo`, `estado`, `updated_at`) solo cuando la relación está cargada, es decir, en la lista; `null` si la página no tiene versiones. `Idioma::CODIGO_POR_OMISION` |
| Contrato | `CmsPagina.version_actual` y el esquema `CmsPaginaVersionResumen`; Redocly sin errores |
| Panel | `api/cms.ts`, `PaginasListaView` (árbol con nivel, estado, dirección pública, búsqueda y selector de sitio si hay varios), `ResumenDePaginasCms` en el escritorio (solo con `paginas.ver`), ruta `/contenido/paginas` |
| Rutas | `/cms`, `/portal` y `/sede` redirigen a `/contenido/paginas` (D-27); sus marcadores «En construcción» y sus entradas del menú (`CMS`, `Portal Ciudadano`, `Sede Electrónica`) se retiran y queda una: `Páginas` |

**Consecuencia a conocer:** el menú pierde dos entradas que eran marcadores sin función (`Portal Ciudadano`, `Sede Electrónica`). El permiso de la ruta anterior `/cms` era `cms.ver`, que **sí existe** en el catálogo del backend; ahora la ruta usa `paginas.ver`, el mismo que exige la API de páginas. **Antes de desplegar:** un rol que tenía `cms.ver` y no `paginas.ver` pierde la pantalla, porque `PermissionSeeder` solo concede al rol `admin` los permisos recién creados (`paginas.ver` existe desde F7.2). Hay que revisar los roles existentes y concederles `paginas.ver` donde corresponda. `portal.publicar` y `sede.publicar` siguen en el catálogo; no se tocan.

**Honestidad del escritorio:** el resumen cuenta solo lo que devuelve la API (total, activas y por estado). Si no se puede leer, lo dice; no hay cifras estimadas. Los indicadores de PQRSD, trámites y ITA del escritorio siguen declarándose «Sin datos».

| Prueba | Qué fija |
|---|---|
| `ListaDePaginasConVersionTest` (backend) | versión más reciente por página, `null` sin versiones, sin una consulta por página (se mide con 1 y con 5 páginas), el detalle no cambia |
| PG-1 a PG-5 (`paginas-logica.test.ts`) | árbol en orden de lectura (padre ausente = raíz, ciclo sin colgar), estados, resumen con ceros, dirección pública |
| `paginas-vista.test.ts` | árbol, inactiva, sitio sin páginas ≠ sin sitio ≠ error con reintento, selector de sitio, búsqueda, resumen y error del escritorio |
| RD-1/RD-4 | `/cms`, `/portal`, `/sede` redirigen a `panel.paginas` |

**Verificación:** ver el informe de cierre del corte (backend en contenedor: Pint, PHPStan y suite completa; panel: pruebas, lint y build; navegador real: redirecciones, tabla, permisos, error y axe).

**Pendiente en F7.5c:** abrir una página para ver y editar sus versiones y bloques. La lista no tiene acciones todavía a propósito: no hay a dónde llevar.

**Comportamientos que conviene conocer:** la búsqueda aplana el árbol (un resultado conserva el aviso «Subpágina, nivel N» para el lector de pantalla pero se muestra sin su padre). El selector de sitio queda visible mientras carga, para no perder el foco, y una respuesta tardía de un sitio ya abandonado se descarta (prueba con dos cambios seguidos).

## Correcciones tras la prueba en staging

| ID | Tipo | Hallazgo | Corrección |
|---|---|---|---|
| P-2 | bug | Con un identificador mal formado (`/paginas/undefined`) unas 58 rutas de la API respondían 500 (CMS, servidores, hojas de vida, documentos, usuarios, noticias, banners, trámites, archivos). PostgreSQL rechaza el texto como `uuid` y la consulta fallaba | Un solo manejador (`UuidMalFormado` en `bootstrap/app.php`): SQLSTATE 22P02 de tipo uuid se responde 404 y no se registra como error. Las rutas de `archivos` (que atrapaban todo y devolvían su propio 500) llevan `whereUuid`. Cualquier otro error de base sigue su camino. La prueba `UuidInvalidoTest` recorre todas las rutas con uuid, no una lista fija |
| P-3 | permisos | `/cms` pasó a `/contenido/paginas` (`paginas.ver`); un rol o persona con `cms.ver` y sin `paginas.ver` perdía la pantalla | Migración `2026_12_12_000001` suma `paginas.ver` a quien tenía `cms.ver` (roles y permisos directos); solo suma, es idempotente y no se deshace. En staging solo existen `admin` y `super-admin`, así que no cambia nada allí |

**Transparencia / ITA:** `/admin/transparencia` es el marcador del módulo ITA. Es una fase propia que viene después de F7; no se cubre aquí.

## F7.5c1 · Editor de una página

**Qué entrega:** cada título de la lista de páginas abre `/contenido/paginas/:uuid`, con cinco partes:

| Parte | Qué hace | Quién |
|---|---|---|
| Datos de la página | Activa, en el mapa del sitio, exige sesión, es la portada y orden entre hermanas. La clave, el tipo y el lugar en el árbol no se editan: mover una página cambia las direcciones de sus descendientes | `paginas.editar` |
| Direcciones | Lista, agrega (se valida con el mismo patrón del servidor), hace canónica y elimina con confirmación; la canónica no se elimina | `paginas.editar` |
| Versiones | Historial con estado, elección de la que se ve o edita y creación de una en borrador, con la opción de copiar la elegida | `paginas.editar` |
| Versión elegida | Título, resumen y SEO (solo en borrador; las demás no se editan y lo explica) | `paginas.editar` y rol editorial |
| Flujo editorial | Un botón por cada paso que el servidor ofrece (`transiciones_disponibles`); motivo opcional (el servidor lo exige cuando corresponde y el mensaje sale junto al campo) y fecha para programar | `paginas.editar` y rol editorial |

Quién puede qué lo decide el servidor (permiso y rol editorial por sección); el panel solo oculta lo que no tendría efecto y muestra los errores del servidor en su campo. Los bloques de la versión se listan por región, solo lectura: su edición es F7.5c2.

**Decisiones:** el motivo siempre se ofrece como campo opcional en lugar de copiar al cliente la tabla de qué transiciones lo exigen, para no duplicar una regla del servidor. Las etiquetas de los pasos se traducen por destino (`aprobado` es «Aprobar»).

**Defectos que encontraron las pruebas al construirlo:** (1) tras guardar, el aviso «Versión guardada» desaparecía al instante porque la pantalla reemplazaba la versión y el editor reiniciaba sus mensajes; ahora solo los reinicia al cambiar de versión. (2) El texto gris de la fecha sobre la versión elegida no tenía contraste suficiente (axe); ahora es `slate-700`.

| Prueba | Qué fija |
|---|---|
| ED-1 a ED-8 (`pagina-editor-logica.test.ts`) | solo el borrador se edita, acciones del flujo, fecha de programación, validación de la dirección, cuerpo de la versión, fecha con zona, errores por campo, nombres de bloques y regiones |
| `pagina-editor-vista.test.ts` | carga, 404 y reintento, borrador editable y publicada no, error en su campo, pasos que ofrece el servidor, motivo y fecha, direcciones, versiones y solo lectura sin `paginas.editar` |

**Verificación:** panel 1252 pruebas, lint y build; en navegador real (build servido con una API simulada que cambia de estado): crear versión copiando, guardar con su aviso, borrador → revisión → aprobado, programar sin fecha, publicar, retirar sin motivo, direcciones y eliminar con confirmación; axe en 0 en los seis estados y sin desborde a 375 px.

**Ajustes tras la auditoría del corte:** (1) desmarcar la portada avisa de que el sitio quedará sin portada (el índice solo garantiza como máximo una, no al menos una; hasta F7.8 el sitio público no depende de ella). (2) «Hacer canónica» no envía dos peticiones con dos clics seguidos. (3) Crear una versión confirma con «Versión creada en borrador.». Cada uno con su prueba, vista fallar antes.

## Decisiones sobre los bloques y la mediateca

Al dimensionar c3 se vio que la mediateca del panel no tenía dueño: la especificación asigna la mediateca a F7.3 (solo backend) y la fila de F7.6 no la incluye. El seguimiento anterior decía que c3 «necesita el selector de la mediateca de F7.6»; era un error, porque ningún corte la tenía asignada. Decidido:

1. **La mediateca del panel es un corte propio (F7.5d)**, antes de c3: cliente de la API, pantalla de subida y ficha (con texto alternativo) y selector reutilizable. La necesitan los bloques y otros módulos.
2. **Orden:** F7.5c2 (bloques sin medios), F7.5d (mediateca), F7.5c3 (imagen, hero, galería, video y documento).
3. **El bloque formulario espera a F7.6**: no existe ninguna ruta de administración para listar o gestionar formularios, así que el editor no podría elegir uno.
4. **Permisos:** guardar un bloque exige `paginas.editar`; elegir un medio, `archivos.ver`; elegir un documento, `documentos.ver`. El selector degrada con un mensaje claro cuando falta el permiso; no oculta el bloque.
5. **Sitio:** la mediateca se lista por sitio; `PaginaResource` no trae el uuid del sitio, así que se añade `sitio_uuid` (cambio pequeño de backend con su contrato) al construir F7.5d.

## F7.5c2 · Bloques sin medios

**Qué entrega:** en el editor de una página, los bloques de la versión elegida se listan por región (en el orden en que se leen) y, en una versión en borrador y con `paginas.editar`, se pueden **agregar, editar, eliminar y ordenar**:

| Tipo | Campos |
|---|---|
| Texto enriquecido | Editor de texto del panel (títulos, negrita, listas, enlaces); el servidor sanea y el sitio vuelve a sanear |
| Aviso | Tipo (del catálogo), mensaje, vigencia opcional (desde y hasta, con comprobación de coherencia) y dirección opcional |
| Enlace | Tipo, texto, dirección o página de destino (una de las dos), pestaña nueva y descripción |
| Acordeón | Título, varias preguntas abiertas a la vez y una lista de preguntas con respuesta en texto enriquecido que se pueden agregar, subir, bajar y quitar |
| Lista | Título, categoría de noticias, tipo de página, orden, cuántos mostrar (1 a 50) y página de «Ver más» |
| Separador | Sin campos |

Todos llevan región, visibilidad, clase CSS y ancla (opciones avanzadas). El orden se cambia con «Subir» y «Bajar» dentro de la región (sin arrastrar, para que funcione con teclado y lector de pantalla); los extremos no se mueven hacia afuera. Eliminar pide confirmación. Los tipos de medios, documentos y formulario se listan y se pueden mover o eliminar, pero su edición es F7.5c3.

**Decisiones:** la validación del panel espeja las reglas del servidor para ahorrar el viaje y el servidor vuelve a validar; sus errores salen junto a cada campo sin el prefijo `contenido.`. Si no se pueden leer los tipos de aviso, los de enlace o las páginas del sitio, el editor lo dice y deja reintentar. Para el selector de páginas se añadió `sitio_uuid` a la página (backend y contrato), que también necesitará la mediateca (F7.5d).

**Defectos encontrados al probarlo:** en el navegador real el mensaje de validación del bloque nunca aparecía: los campos con `required` activan la validación nativa, que bloquea el envío antes de que corra la del formulario; jsdom no la ejecuta, por eso las pruebas no lo vieron. Los formularios del bloque y de la versión llevan ahora `novalidate`, con una prueba que lo fija. Aparte, una prueba intermitente del backend (`FuncionariosPublicosTest`) fallaba de vez en cuando porque el documento «111» aparecía por casualidad dentro de un UUID aleatorio; ahora usa un número largo.

| Prueba | Qué fija |
|---|---|
| BL-1 a BL-9 (`bloques-logica.test.ts`) | tipos editables, contenido inicial, de la API al formulario y de vuelta, validación por tipo, clase y ancla, errores sin prefijo, subir y bajar, agrupar por región, resumen |
| `bloques-vista.test.ts` | lista, solo lectura, alta de cada tipo con su validación, edición (sin tipo ni región si no cambian), orden, borrado con confirmación, error del servidor por campo y conflicto, `novalidate` |
| `ListaDePaginasConVersionTest` | la página trae `sitio_uuid` en la lista, el detalle y el alta |

**Verificación:** panel 1325 pruebas, lint, tipos y build; en navegador real (build servido con una API simulada y el editor de texto verdadero): validación, alta de aviso, texto, acordeón (incompleto no se envía), edición, orden, borrado con confirmación; axe en 0 en todos los estados y sin desborde a 375 px.

## F7.5d · Mediateca del panel

**Qué entrega:** la ruta `/contenido/medios` («Mediateca», en el menú junto a «Páginas», permiso `archivos.ver`) y un selector reutilizable.

| Parte | Qué hace | Permiso |
|---|---|---|
| Lista | Archivos del sitio con vista previa (solo imágenes públicas), nombre, tipo, tamaño, visibilidad y fecha; búsqueda por nombre o texto alternativo, filtro por tipo y paginación por el servidor | `archivos.ver` |
| Subida | Archivo con su ficha (nombre, texto alternativo, crédito, licencia, público). El archivo se comprueba antes de enviarlo (extensión y 20 MB); una imagen sin texto alternativo recibe una advertencia, no un bloqueo, porque puede ser decorativa | `archivos.crear` |
| Ficha | Datos del medio, medidas, dónde se usa, edición y eliminación con confirmación. Un medio en uso no se elimina: se muestra el mensaje del servidor | `archivos.crear` edita, `archivos.eliminar` elimina |
| `SelectorDeMedio` | Muestra el medio elegido y abre un diálogo para buscar y elegir otro; se puede limitar por tipo. Sin `archivos.ver` lo dice en lugar de mostrar una lista vacía. No sube archivos | `archivos.ver` |

**Decisiones:** la vista previa solo existe para imágenes públicas porque el panel no tiene una dirección autenticada para el archivo; los privados se muestran con su abreviatura de tipo. El selector degrada con un mensaje cuando falta el permiso (decidido antes del corte). El selector aún no lo usa ninguna pantalla: lo estrenan los bloques de F7.5c3.

**Defecto corregido al probarlo:** al cambiar de archivo, el nombre propuesto se quedaba con el del primero; ahora sigue al archivo mientras la persona no lo haya escrito.

| Prueba | Qué fija |
|---|---|
| MD-1 a MD-8 (`medios-logica.test.ts`) | comprobación del archivo, tamaños, ficha, `FormData` de la subida, advertencia por texto alternativo, vista previa, usos, tipos |
| `medios-vista.test.ts` | lista, búsqueda, filtro y paginación, vacío vs. sin coincidencias, subida con su validación y errores por campo, ficha, borrado en uso, permisos |
| `selector-de-medio.test.ts` | elegido, diálogo, filtro por tipo, quitar, sin permiso, errores |

**Verificación:** panel 1389 pruebas, lint, tipos y build; en navegador real (con un archivo de verdad por el campo de subida): lista, subida de un `.exe` rechazado y de un `.png` con su advertencia, ficha con foco en su título, edición, borrado de un medio en uso, búsqueda sin resultados; axe en 0 en todos los estados y sin desborde a 375 px.

## F7.5c3 · Bloques con medios y documentos

Solo panel; el backend no cambia. Se suman al editor de bloques los cinco tipos que faltaban: imagen, portada (`hero`), galería, video y documento. El bloque `formulario` sigue sin edición hasta F7.6.

**Qué se construyó**

- `bloques-logica.ts`: contenido inicial, lectura, cuerpo de envío y validación por tipo, con las reglas del servidor. Imagen decorativa sin texto alternativo; galería de 1 a 60 imágenes con medio y texto alternativo cada una y de 1 a 6 columnas; video con archivo o dirección `https://`, subtítulos y audiodescripción que exigen su dirección, duración mayor que cero; documento con documento y texto del enlace. `datosDeDocumento` toma título, formato (de la extensión) y peso.
- `SelectorDeDocumento.vue`: diálogo de búsqueda sobre la API de documentos de transparencia. Un documento no publicado se puede elegir, pero avisa que el bloque no se verá hasta publicarlo. Sin `documentos.ver` lo dice en lugar de mostrar una lista vacía.
- Subformularios en `pagina/contenido/`: `ContenidoImagen` (imagen y portada), `ContenidoGaleria` (agregar, quitar y ordenar con botones), `ContenidoVideo` (archivo o dirección externa y bloque de accesibilidad) y `ContenidoDocumento`. `BloqueFormulario` los delega y `BloquesEditor` le pasa el sitio de la página para la mediateca.
- Al elegir una imagen sin texto alternativo escrito se copia el de la mediateca. Al elegir un documento se toma su título, formato y peso, sin pisar lo que la persona escribió a mano.

**Verificación**

- Panel: 75 archivos y 1413 pruebas verdes; `vue-tsc` y `eslint --max-warnings=0` limpios.
- Navegador real (build servido con `vite preview` y API simulada): validación de imagen vacía, elección en el diálogo de la mediateca con copia del texto alternativo, galería con imagen sin elegir (no se envía), video con subtítulos sin dirección (no se envía), documento no publicado con advertencia, edición de una imagen existente, vista móvil sin desborde y axe (WCAG 2.1 A/AA) sin violaciones en cada pantalla. Sin errores de JavaScript.

**Hallazgos del propio corte**

- El error `origen` del video (sin archivo ni dirección) lo producía la validación pero ninguna pantalla lo mostraba: el envío se bloqueaba sin explicación. Corregido con un aviso y prueba.
- El texto del enlace de un documento tomado de una elección anterior se conservaba al cambiar de documento. Ahora se reemplaza lo vacío o lo que se tomó automáticamente, y se respeta lo escrito a mano.

## Permiso `archivos.editar`

Auditoría de permisos de lo construido hasta F7.5c3: todo lo que las pantallas y la API del CMS exigen está en `CatalogoPermisos` y lo siembra `PermissionSeeder` (`paginas.ver|crear|editar`, `archivos.ver|crear|eliminar`, `documentos.ver`). Faltaba uno: editar la ficha de un medio exigía `archivos.crear`, de modo que no se podía dar «subir» sin «editar» ni al revés.

- Se agrega `archivos.editar` al catálogo (el seeder lo crea y se lo da al rol `admin`), la ruta `PATCH /panel/cms/medios/{medio}` lo exige y el contrato lo dice. El panel ya decidía con `puedeEditar`; ya no mezcla `puedeCrear`.
- Migración `2026_12_12_000002`: quien tenía `archivos.crear` (rol o persona) recibe `archivos.editar`, para no perder la edición al desplegar. Solo suma, es idempotente y su `down` queda vacío (igual que la de `paginas.ver`).
- Sin cambio y a propósito: `paginas.eliminar` y `paginas.publicar` no existen porque no hay pantalla ni ruta que los pida; la publicación se rige por el rol editorial (D-35). Se crearán con el módulo que los use.

## Corrección: la subida a la mediateca no enviaba el archivo

Al subir un archivo desde `/admin/contenido/medios`, el servidor respondía 422 «El campo archivo es obligatorio.». Causa: el cliente HTTP del panel manda `Content-Type: application/json` por omisión y `subirMedio` no lo cambiaba, así que el `FormData` no viajaba como `multipart/form-data` y el archivo se perdía. Las pruebas de F7.5d no lo vieron porque simulaban la capa de API completa, y la prueba en navegador real simulaba también el servidor. Corregido en `panel/src/api/medios.ts` (encabezado `multipart/form-data` y plazo de subida de 60 s, igual que el módulo de documentos) con una prueba que fija el encabezado (`tests/medios-api.test.ts`). Lo que sigue sin cubrir es una subida contra el backend real: se comprueba en staging tras desplegar.

## F7.6a · Roles editoriales y auditoría

Solo panel; el backend no cambia y no hacen falta permisos nuevos (se usan `usuarios.ver|editar` y `paginas.ver`, que ya existen y siembra `PermissionSeeder`).

- **Roles editoriales por sección** (`SeccionesEditorialesDeUsuario.vue`, dentro de la pantalla de un usuario existente): lista lo que la persona tiene (sección, rol y quién lo otorgó), permite otorgar un rol sobre una sección y revocarlo con confirmación. La sección se elige entre las páginas del sitio principal; sin `paginas.ver` la pantalla lo dice y no ofrece otorgar. Un rol repetido no se envía; los rechazos del servidor (p. ej. «solo un administrador de contenido de la sección…») salen junto al campo. Aclara que las cuentas con rol `admin` administran todo el sitio sin necesitar uno (D-35). Cliente en `api/usuarios.ts`, reglas en `usuarios/secciones-editoriales-logica.ts`.
- **Auditoría:** la pantalla ya existía y el servidor ya describe las acciones del CMS; faltaba poder filtrar por ellas. El filtro ahora ofrece páginas, versiones, bloques, rutas y mediateca. Sigue descartado el visor de auditoría propio del CMS (alcance fijado por José en F7.2).
- **Verificación:** panel 78 archivos y 1431 pruebas (las nuevas cubren lógica, lista, alta, error del servidor, revocación y permisos); `vue-tsc` y `eslint` limpios. Navegador real con API simulada: lista, validación, error del servidor, otorgar, revocar con confirmación, vista móvil sin desborde y axe WCAG 2.1 A/AA sin violaciones, sin errores de JavaScript. Pendiente: probar contra el backend real en staging.

## F7.6b · Avisos del sitio

Primer módulo de F7.6 con escritura. El sitio ya leía los avisos vigentes (`cms.v_avisos_vigentes`, F7.4); faltaba quien los escribiera.

**Backend**
- API bajo `panel/cms`: listar y crear por sitio, ver, editar, retirar y reactivar (`CmsAvisoController`, `AvisoService`, `AvisoRepository`, contratos, `GuardarAvisoRequest`, `RetirarAvisoRequest` y `AvisoResource`). Contrato OpenAPI actualizado (Redocly sin errores).
- Un aviso **no se borra**: se retira con su motivo (obligatorio) y puede reactivarse; un retirado no se edita. El estado sale calculado en la respuesta: retirado, oculto, programado, vencido o vigente (el retiro manda sobre lo demás). El destino solo admite `https://…` o una ruta del sitio con una sola `/` (se rechazan `javascript:` y `//otro.sitio`). El mensaje llega hasta 500 caracteres y la vigencia final no puede ser anterior a la inicial, también al editar contra lo que el aviso ya tenía.
- **Permisos nuevos** del módulo `avisos`: `ver`, `crear`, `editar` y `publicar` (retirar o reactivar). Están en `CatalogoPermisos`, así que `PermissionSeeder` los crea y se los da al rol `admin` (también en una base que ya existía). No hace falta migración de concesión: es un módulo nuevo y nadie tenía acceso antes.
- Auditoría: `aviso_creado`, `aviso_actualizado`, `aviso_retirado` y `aviso_reactivado`, con el módulo «Avisos del sitio (CMS)».

**Panel**
- `/admin/contenido/avisos` (menú «Contenido» → «Avisos», permiso `avisos.ver`): tabla con filtro por estado y paginación, alta y edición en el mismo lugar, retiro con motivo y reactivación. Los tipos salen del catálogo del servidor y, si no se puede leer, de los cuatro sembrados. Sin permisos no hay botones. El filtro de la auditoría suma el módulo.

**Verificación**
- Backend en contenedor: Pint y PHPStan limpios; suite completa 1663 pruebas verdes (11 nuevas de avisos: permisos por acción, validación, destino, estados y filtro, vigencia, retiro y reactivación, vista pública y auditoría).
- Panel: 81 archivos y 1479 pruebas; `vue-tsc` y `eslint` limpios. Navegador real con la API simulada: lista, validación, destino inválido, alta, retiro con motivo obligatorio, reactivación, vista móvil sin desborde y axe WCAG 2.1 A/AA sin violaciones, sin errores de JavaScript. Pendiente: probar contra el backend real en staging.
- Cambio colateral: `UuidInvalidoTest` recorre ya más rutas que el tope por minuto del limitador y dio un 429 que no tiene que ver con el uuid; ahora no pasa por el limitador.

## F7.6c · Redirecciones del sitio

Segundo módulo de F7.6 con escritura. La tabla `cms.redireccion` y la lectura pública (`/cms/{sitio}/redirecciones?origen=`) existían desde F7.1/F7.4; faltaba quien las escribiera.

**Backend**
- API bajo `panel/cms`: listar y crear por sitio, ver, editar y eliminar (`CmsRedireccionController`, `RedireccionService`, `RedireccionRepository`, contratos, `GuardarRedireccionRequest`, `RedireccionResource`). Contrato OpenAPI actualizado (Redocly sin errores). El listado filtra por texto (origen o destino), tipo y estado.
- Reglas: el origen es una ruta del propio sitio (una sola `/` al inicio, sin espacios, `?` ni `#`); el destino, una ruta del sitio o una dirección `https://`/`http://` (se rechazan `javascript:` y `//otro.sitio`). El origen no se repite en el sitio. Una **410** (contenido eliminado) no lleva destino: se guarda vacío aunque llegue uno. No se acepta un destino igual al origen ni uno que forme un **ciclo** por varias redirecciones activas (se sigue la cadena hasta 10 saltos). Al editar se comprueba el **resultado completo**, no solo los campos enviados (p. ej. pasar a 301 una 410 sin destino da error).
- **Permisos nuevos** del módulo `redirecciones`: `ver`, `crear`, `editar` y `eliminar`, en `CatalogoPermisos`; `PermissionSeeder` los crea y se los da al rol `admin`. No hace falta migración de concesión (módulo nuevo). Auditoría: `redireccion_creada`, `redireccion_actualizada` y `redireccion_eliminada`.
- Una redirección apagada (`es_activa` falso) se conserva pero el sitio no la aplica ni cuenta para los ciclos; eliminar la borra de verdad y la pantalla sugiere apagarla si solo se quiere dejar de aplicar.

**Panel**
- `/admin/contenido/redirecciones` (Contenido → «Redirecciones», permiso `redirecciones.ver`): tabla con búsqueda y filtros de tipo y estado, paginación, alta y edición en el mismo lugar (al elegir 410 desaparece el destino), apagar o encender con un clic y eliminar con confirmación. Sin permisos no hay botones; con `editar` pero sin `eliminar` se puede apagar y no eliminar. El filtro de la auditoría suma el módulo.

**Verificación**
- Backend en contenedor: Pint y PHPStan limpios; suite completa 1678 pruebas verdes (15 nuevas: permisos, validación de origen y destino, repetidos, 410, ciclos directos e indirectos, edición del resultado completo, filtros, baja, vista pública y auditoría).
- Panel: 85 archivos y 1522 pruebas; `vue-tsc` y `eslint` limpios. Navegador real con la API simulada: lista, validación, origen repetido (error del servidor junto al campo), 410 sin destino, apagar, eliminar con confirmación, vista móvil sin desborde y axe WCAG 2.1 A/AA sin violaciones, sin errores de JavaScript. Pendiente: probar contra el backend real en staging.
- **Pendiente para que sirvan de algo:** el sitio público todavía no consulta estas redirecciones al resolver una dirección (la API de lectura existe, pero `sitio/` no la llama). Es parte de F7.8 y queda anotado; hasta entonces las redirecciones se guardan y se gestionan, pero no se aplican.

## F7.6d · Formularios del sitio

Tercer módulo de F7.6 con escritura, y primero del panel construido con **TanStack Form + Zod** (regla de José del 2026-12-07). Cierra el pendiente que dejó F7.4: el panel impone al guardar las mismas defensas que el sitio público aplica al dibujar.

**Backend**
- API bajo `panel/cms`: listar y crear por sitio, ver con sus campos, editar los datos, y agregar, editar, ordenar y quitar campos (`CmsFormularioController`, `FormularioService`, `FormularioRepository`, contratos, requests y recursos). Contrato OpenAPI actualizado (Redocly sin errores). Los campos se identifican por su `id` (la tabla no tiene uuid) con la ruta acotada a su formulario: quitar un campo de otro formulario da 404.
- Defensas al guardar: la **acción** solo admite una ruta propia (una sola `/`, sin otro dominio, `//host`, `/\host` ni espacios); el método es **siempre POST** (un `metodo` en el cuerpo se rechaza); el **nombre técnico** del campo usa minúsculas, números y guion bajo y no se repite en el formulario; el **patrón de validación** tiene tope de 200 caracteres, debe compilar y no puede repetir grupos dentro de grupos repetidos (`(a+)+`); una **selección** lleva opciones sin repetir y los demás tipos no; el orden exige la lista completa de ids. Al editar se comprueba el resultado completo (cambiar a selección sin opciones da error; dejar de serlo quita sus opciones).
- Un formulario **no se borra**: se desactiva con `activo` (una página puede estar usándolo); la clave no cambia. **Permisos nuevos** del módulo `formularios`: `ver`, `crear` y `editar` (que cubre los campos), en `CatalogoPermisos`; `PermissionSeeder` los crea y se los da a `admin`. Auditoría: seis acciones nuevas y el módulo «Formularios del sitio (CMS)».

**Panel**
- Se instaló **`zod` 4.6.7** (faltaba; `@tanstack/vue-form` ya estaba instalado y sin uso). Las reglas se declaran una vez como esquemas de Zod (`formularios-logica.ts`) y TanStack Form los aplica por Standard Schema, sin adaptadores; los errores del servidor salen junto a su campo. Los avisos usan `vue3-toastify`. Se reutilizan `FormField`, `BaseButton`, `BaseBadge`, `ConfirmModal` y `EmptyState`.
- `/admin/contenido/formularios` (lista con búsqueda y filtro de estado, alta y edición de datos en el lugar, activar o desactivar) y `/admin/contenido/formularios/:uuid` (campos: agregar, editar, subir y bajar, quitar con confirmación; las opciones de una selección se editan en el mismo formulario del campo).

**Verificación**
- Backend en contenedor: Pint y PHPStan limpios; suite completa 1697 pruebas verdes (19 nuevas de formularios).
- Panel: 88 archivos y 1575 pruebas (los formularios se prueban con TanStack Form y Zod reales, sin simularlos); `vue-tsc` y `eslint` limpios; prettier aplicado solo a lo nuevo. Navegador real con la API simulada: validación por esquema, acción ajena bloqueada, selección sin opciones bloqueada, nombre repetido (servidor) junto al campo, orden, quitar con confirmación, vista móvil sin desborde y axe WCAG 2.1 A/AA sin violaciones, sin errores de JavaScript. Pendiente: probar contra el backend real en staging.
- Fuera de alcance, anotado: las pantallas de avisos y redirecciones (F7.6b y F7.6c) y las de F7.5 siguen con validación manual y avisos en la propia pantalla; migrarlas a TanStack Form + Zod y a `vue3-toastify` es trabajo por módulos que aún no se ha hecho.

## Migración de los formularios a TanStack Form + Zod · F7.5 y F7.6a (piezas chicas)

Sigue la regla de José del 2026-12-07 (formularios con TanStack Form + Zod, avisos con `vue3-toastify`). Cada formulario declara sus reglas una vez como esquema de Zod y TanStack Form las aplica por Standard Schema; ya no hay validación manual ni mensajes de éxito escritos en la propia pantalla.

- **Migrados:** datos de la página (`PaginaDatos`), direcciones (`PaginaRutas`), nueva versión (`PaginaVersiones`), contenido de la versión (`VersionEditor`), paso del flujo editorial (`PasoDeVersion`, componente nuevo con motivo y fecha de programación) y roles editoriales de un usuario (`SeccionesEditorialesDeUsuario`). Esquemas en `paginas-logica.ts`, `pagina-editor-logica.ts` y `secciones-editoriales-logica.ts`; los topes del esquema de la versión son los del servidor (resumen 500, título SEO 200, descripción SEO 320, canónica 500 y `https://`, motivo 2000). El esquema de «otorgar un rol» lee lo que la persona ya tiene cuando se valida, para rechazar un rol repetido.
- **Ayudante común:** `composables/useErrorDeCampo.ts` decide qué error se muestra (el del servidor primero y el del esquema solo tras tocar el campo o intentar guardar). Los formularios de F7.6b a F7.6d tienen una copia de esta lógica; unificarlos es un cambio de forma, sin riesgo, que queda para cuando se vuelvan a tocar.
- **Sin cambios:** la lista de páginas no tiene formularios. El formulario de bloques (once tipos, 567 líneas de lógica) va en su propio PR.
- **Verificación:** panel 92 archivos y 1624 pruebas (nuevas: esquemas de página y del ayudante), `vue-tsc` y `eslint` limpios, prettier solo en lo tocado. Navegador real con la API simulada: editor de página (flujo editorial, direcciones, motivo exigido, fecha de programación) y roles editoriales, con axe WCAG 2.1 A/AA sin violaciones. Hallazgo del propio guion: axe marcó contraste en el aviso recién aparecido en móvil; era la animación de entrada, y una vez asentado queda limpio.

### Formulario de bloques (segundo corte de la migración)

- **Esquemas:** `esquemaDeContenido(tipo)` (once tipos, con los mismos mensajes de antes), `esquemaDeComunes`, `esquemaDeBloque(tipo)` y `esquemaDeNuevoBloque` en `bloques-logica.ts`. `validarContenido` y `validarComunes` quedan como adaptadores finos sobre los esquemas (`erroresDeEsquema`), así las 58 pruebas de reglas siguen siendo la red de seguridad de la migración.
- **Pantalla:** `BloqueFormulario` es un solo formulario de TanStack Form (región, opciones comunes y contenido) y `NuevoBloque` es el primer paso de «Agregar un bloque» (tipo y región). Los subformularios de imagen, galería, video y documento siguen siendo componentes con `v-model` y reciben los errores por ruta (`items.0.alt`). Los avisos de éxito pasan a `vue3-toastify`.
- **Hallazgo del navegador real:** tras un intento con errores, corregir y volver a guardar no enviaba nada. Causa: con un esquema pasado a TanStack Form, los problemas se reparten por campo, y el contenido de un bloque se arma con listas y subformularios cuyos campos no se registran uno a uno; el error de un campo inexistente dejaba el formulario inválido para siempre. Las pruebas con selectores simulados no lo vieron. Corrección: la validación del bloque llama al esquema de Zod con `safeParse` desde una función y devuelve el mapa completo de mensajes, sin pasar por el reparto por campo. Queda una prueba de regresión (enviar con errores, corregir, enviar).
- **Ajuste en los formularios del sitio:** el esquema de un campo de formulario ya no marca error por opciones sobrantes en un tipo que no es selección (no se envían, y no había dónde mostrar el error); queda una prueba.
- **Verificación:** panel 93 archivos y 1640 pruebas, `vue-tsc` y `eslint` limpios. Navegador real con la API simulada: guiones de bloques sin medios y con medios (alta de los once tipos, validaciones, edición, orden, eliminar con confirmación, móvil y axe WCAG 2.1 A/AA sin violaciones, sin errores de JavaScript). Nota del propio guion: los avisos de éxito se encolan de a cuatro (límite del plugin), así que el guion cierra cada aviso antes de esperar el siguiente.


## F7.7a · Menús del sitio en el CMS (backend)

Primer corte de F7.7. Antes de migrar el menú de `public.menus` a `cms.menu` hace falta que el CMS tenga su propio CRUD de menús; si se cambiara la lectura antes, lo que se editara en el panel viejo dejaría de verse en el sitio.

- **Hallazgos del mapeo:** `public.menus` guarda también la navegación del panel (`ambito = panel`), que no se migra, así que la tabla vieja no se retira entera. `cms.menu_item` exige página o dirección: los ítems agrupadores (sin ruta) usan `#` como destino y el sitio los leerá como «sin enlace». La base de datos prohíbe borrar lo publicado, así que «eliminar» un ítem lo retira (`retirado_en`).
- **API** (`/panel/cms`, permisos `menus.*` ya existentes): `GET/POST /sitios/{sitio}/menus`, `GET/PATCH /menus/{menu}`, `POST /menus/{menu}/items`, `PATCH/DELETE /menu-items/{item}`. Los ítems viajan planos con `padre_uuid`.
- **Reglas del servicio:** ubicación existente y fija tras crear; clave única por sitio; destino de página del mismo sitio o dirección (`https://`, ruta, ancla o `#`); profundidad máxima del menú; sin ciclos al mover un ítem (ni con sus descendientes fuera de la profundidad); una posición por hermano; no se retira un ítem con hijos activos; cada cambio queda en la auditoría.
- **Pendiente de F7.7:** pantallas del panel (TanStack Form + Zod), migración de datos con copia y prueba de equivalencia, cambio de lectura de `/identidad/menu` y del mapa del sitio, y después el pie y los avisos.
- **Verificación:** 11 pruebas nuevas (`MenusCmsTest`), con `UuidInvalidoTest` y las de permisos; Pint y PHPStan limpios; contrato validado como YAML.

## F7.7b · Pantalla de menús del sitio (panel)

- **Pantalla** `/contenido/menus/sitio` (`MenusSitioView`): lista de menús con su ubicación y cantidad de ítems; alta y edición de un menú; al elegir uno, su árbol de ítems con nivel, destino y acciones (agregar, agregar dentro, editar, mover cambiando el ítem padre, retirar). La ubicación de un menú no se cambia tras crearlo.
- **Formularios** con TanStack Form y Zod: `esquemaDeMenu` y `esquemaDeItem` (dirección completa, ruta del sitio, ancla o agrupador; se rechazan `javascript:` y las rutas de protocolo relativo `//`). Los errores del servidor salen junto a su campo; avisos con `vue3-toastify`.
- **Árbol:** `filasDelArbol` ordena cada padre seguido de sus hijos y `candidatosAPadre` solo ofrece como padre a ítems que dejan espacio en la profundidad del menú y no son el propio ítem ni su rama.
- **Sin entrada en el menú lateral a propósito:** la ruta existe y pide `menus.ver`, pero no se enlaza hasta que la lectura del sitio pase al CMS; mientras tanto lo que se edite aquí no se vería en el sitio. La pantalla del módulo anterior (`/contenido/menus`) sigue siendo la que gobierna el sitio.
- **Hallazgo de axe:** los botones «Ver ítems» y «Agregar dentro» tenían un nombre accesible que no contenía el texto visible (WCAG 2.5.3, etiqueta en el nombre); ahora lo contienen.
- **Verificación:** panel 96 archivos y 1687 pruebas (nuevas: 14 de lógica y 15 de la pantalla), `vue-tsc` y `eslint` limpios. Navegador real con la API simulada: lista, árbol de tres ítems en dos niveles, validaciones, dirección peligrosa, posición ocupada, mover un ítem, retiro con hijos, axe 0 violaciones (WCAG 2.1 A/AA) en lista, árbol, formulario con errores y tras las acciones, y móvil de 375 px sin desborde.

## F7.7c · Migración del menú del sitio al CMS (con prueba de equivalencia)

- **Qué se migra:** el menú de `public.menus` con `ambito = sitio`, un menú del CMS por ubicación (hoy `principal`, `lateral` y `mapa_sitio`) con sus ítems anidados. El menú del panel (`ambito = panel`) no se migra: es dato histórico y la navegación del panel vive en el código.
- **Comando** `cms:migrar-menu`: idempotente y no destructivo. La tabla de origen no se toca (es la copia previa); un menú que el CMS ya tiene no se vuelve a copiar, así que lo que se edite en el panel no se pisa. Con `--verificar` solo compara y termina con error si el CMS no equivale al menú anterior. Corre en cada despliegue desde `SedeSeeder`, después de sembrar el menú.
- **Equivalencia:** se compara, ubicación por ubicación, el árbol que leía el sitio contra el que leería del CMS (texto, ruta y orden relativo). Un ítem agrupador pasa con `#` y sale sin ruta. Un ítem con roles asignados no se copia y se reporta, porque el CMS no tiene ese concepto para el sitio público; la verificación lo delata.
- **Lectura:** `/identidad/menu` lee del CMS (`MenuPublicoDelSitio`, sobre las vistas públicas de F7.4) y conserva la forma de la respuesta. Mientras el CMS no tenga ese menú, lee el anterior: el encabezado no queda vacío si la migración aún no corrió. El menú de `rol=panel` o `rol=admin` sigue en la tabla vieja.
- **Pendiente antes de promover a staging:** retirar el CRUD anterior del menú del sitio (bloquear sus escrituras y cambiar la entrada del menú lateral a `/contenido/menus/sitio`); si no, lo que se edite en la pantalla vieja dejaría de verse en el sitio. Tampoco se ha movido el mapa del sitio (`SitemapController` sigue leyendo `public.menus`).
- **Verificación:** 10 pruebas nuevas (`MigracionDelMenuTest`: equivalencia en las tres ubicaciones, lectura desde el CMS, agrupador, idempotencia sin pisar lo editado, origen intacto, roles, profundidad, fallback, panel, sin sitio); 74 pruebas en total con las de identidad, menús, seeder y lecturas públicas; Pint y PHPStan limpios. Hallazgos al probar: la vista pública del sitio expone `sitio_id` (no `id`) y PostgreSQL no admite `DISTINCT` con `ORDER BY` fuera de la lista.

## F7.7d · Se retira el CRUD anterior del menú del sitio

- **Backend:** `PanelMenuService` rechaza con 422 (`ambito`) crear, editar o retirar un ítem del ámbito `sitio` en `public.menus`: lo que se guardara ahí ya no lo lee el sitio, que lee del CMS desde F7.7c. El menú del ámbito `panel` sigue editable con la misma API. Un ítem puede cambiar de ámbito solo si ninguno de los dos es `sitio`.
- **Panel:** la entrada «Menús» del menú lateral pasa a «Menús del sitio» (`/contenido/menus/sitio`, la pantalla de F7.7b). Las pantallas anteriores (`/contenido/menus`) siguen alcanzables por dirección y ya no se enlazan.
- **Decisión sobre el mapa del sitio (José, 2026-12-08):** espera a F7.8. `SitemapController` decide cada entrada con `en_sitemap` y `en_mapa_sitio`, casillas que `cms.menu_item` no tiene; añadirlas habría creado columnas que F7.8 deja obsoletas, porque el mapa saldrá de las páginas del CMS (`cms.v_mapa_sitio`, ya expuesto en `/cms/principal/mapa`). Mientras tanto sigue leyendo `public.menus`, y esa tabla no se retira todavía.
- **Pendiente:** mover el pie y los avisos heredados; retirar del todo las pantallas anteriores de menús; retirar las tablas de `public` cuando nada las lea (incluido el mapa, tras F7.8).
- **Para promover:** F7.7c y F7.7d van juntos; promover solo F7.7c dejaría ediciones de la pantalla vieja sin efecto en el sitio.
- **Verificación:** `PanelMenuTest` reescrito (el sitio se lista pero no se escribe; el panel sigue creando, editando y retirando), 32 pruebas del backend con menús, identidad, seeder y uuid; panel 97 archivos y 1694 pruebas; Pint y PHPStan limpios.
