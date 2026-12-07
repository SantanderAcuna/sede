# Seguimiento: F7.2 · núcleo editorial del CMS

Fase 2 de 10 de F7 (`docs/sdd/specs/f7-cms-editorial.md`, decisiones D-24 a D-34). Rama `feat/cms-f7-2-nucleo`.
Estándar: `docs/sdd/criterios-de-revision-integral.md`. Depende de F7.1 (esquema `cms`, fusionado en #929).

## Qué es F7.2

La lógica y la API del panel sobre el esquema `cms`: sitios, páginas y rutas; versiones y flujo de siete estados;
bloques tipados; roles editoriales con permisos por sección; y la auditoría. Todo en capas (Controller → FormRequest →
Service → Repository → Model, con contratos). La lectura pública del sitio es F7.4 y las pantallas del panel son F7.5 y F7.6.

## Lo que la base ya hace y lo que debe hacer la aplicación (verificado en F7.1)

| La base de datos ya impone | La aplicación debe imponer |
|---|---|
| Transición permitida entre estados (12 filas de `cms.transicion_estado`) y motivo obligatorio donde corresponde | **Quién** puede hacer cada transición: la tabla guarda el rol mínimo (`rol_editorial_id`) pero el disparador no lo comprueba |
| Una sola versión publicada por página e idioma; versiones y bloques publicados inmutables | Crear la versión nueva copiando la publicada y llevarla por el flujo |
| Árbol sin ciclos y de máximo 8 niveles, una sola portada, ruta única | Mover páginas con mensajes claros (422) y no con el error crudo de la base |
| Bitácora inmutable (`cms.auditoria_cambio`) que lee `app.user_id`, `app.ip` y `app.user_agent` de la sesión de base de datos | **Fijar esos tres valores en cada petición del panel**; sin ellos la bitácora guarda `usuario_id` nulo |
| Un bloque tiene exactamente un subtipo; reglas de accesibilidad (alt, subtítulos) | Traducir cada violación a un error de validación del campo |

## Transiciones y rol que exige cada una (sembradas)

| Transición | Rol mínimo | Nota |
|---|---|---|
| borrador → en revisión | editor | |
| en revisión → borrador / aprobado | revisor | |
| aprobado → publicado / programado | aprobador | publica |
| programado → publicado | aprobador | publica |
| programado → aprobado | aprobador | |
| publicado → retirado | aprobador | motivo obligatorio |
| retirado → aprobado | aprobador | motivo obligatorio |
| borrador / publicado / retirado → archivado | administrador de contenido | motivo obligatorio |

## Cortes (un PR por corte, CI en verde)

| Corte | Contenido | Resultado verificable |
|---|---|---|
| F7.2a | Sitios, páginas (árbol), rutas por idioma: modelos, repositorios, servicios, API del panel | Pruebas HTTP y unitarias; contrato |
| F7.2b | Versiones y flujo de 7 estados: crear versión, editar, transiciones con rol y motivo, publicación programada (orden del planificador) | Una prueba por transición y por rol; rechazo con 403 y 422 |
| F7.2c | Bloques tipados: alta, edición, orden, 10 subtipos con sus reglas de accesibilidad | Una prueba por subtipo; inmutabilidad (409) |
| F7.2d | Roles editoriales, permisos por sección y visor de la auditoría; fijar `app.user_id`, `app.ip` y `app.user_agent` por petición | Prueba de que la bitácora guarda el usuario; prueba de alcance por sección |

## Avance

### F7.2a · sitios, páginas y rutas (hecho en local)

| Pieza | Detalle |
|---|---|
| Modelos | `App\Models\Cms\{Sitio, Pagina, PaginaRuta, TipoPagina, Idioma}` |
| Capas | `SitioRepository` y `SitioService`; `PaginaRepository` y `PaginaService`; `RutaPaginaRepository` y `RutaPaginaService`, cada uno con su contrato, y `EntradaDeRuta` como DTO |
| Errores de la base | `TraductorDeErroresDeBase` convierte ciclo, 8 niveles, portada repetida, clave repetida, slug repetido y ruta canónica repetida en un 422 con su campo; lo que no reconoce se vuelve a lanzar |
| Auditoría | `FijarActorDeAuditoria` fija `app.user_id`, `app.ip` y `app.user_agent` al empezar la petición y los limpia al terminar |
| Permisos | Módulo `paginas` (ver, crear, editar) y `PaginaPolicy`; abren la pantalla (D-35) |
| API | 9 rutas bajo `/panel/cms`: catálogos, sitios, páginas del sitio (listar y crear), página (ver y editar o mover) y rutas (crear, editar, eliminar) |
| Contrato | 9 operaciones y 8 esquemas; Redocly sin errores |

Reglas de negocio de las rutas: la primera ruta de un idioma es siempre canónica; marcar otra como canónica quita la anterior;
la ruta canónica no se elimina.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `PaginasPanelTest` (11) y `RutasDePaginaPanelTest` (7) | 18 de 18, junto con las 17 del esquema: 35 de 35 |
| Las pruebas detectan el fallo | Sin `FijarActorDeAuditoria` y sin el traductor fallan 5 de 11; restaurados, pasan |
| Contrato, permisos y límites | 163 de 163 en las pruebas relacionadas |
| Pint, PHPStan y Redocly | Sin errores |

Cierre del corte: suite completa en contenedor equivalente al CI con 1464 pruebas en verde, Pint y PHPStan sin errores; PR #930.

### F7.2b · versiones y flujo de siete estados (hecho en local)

| Pieza | Detalle |
|---|---|
| Modelos | `PaginaVersion` y `EstadoContenido` |
| Capas | `VersionPaginaRepository` y `VersionPaginaService`, cada uno con su contrato; `EntradaDeTransicion` como DTO; `VersionNoEditable` para el 409 |
| Roles | El rol editorial sale de `cms.permiso_seccion` en la página o en cualquiera de sus ancestros (consulta recursiva); `admin` tiene los cuatro roles (D-35) |
| API | 5 rutas: versiones de una página (listar y abrir), versión (ver y editar) y transiciones; abren con `paginas.ver` y `paginas.editar` |
| Planificador | `cms:publicar-programadas`, cada minuto: pasa a publicado lo programado cuya hora llegó y retira la versión anterior |
| Auditoría | Frases `version_creada`, `version_actualizada` y `version_transicion`; la bitácora de la base guarda al usuario |
| Contrato | 5 operaciones y 3 esquemas (`CmsVersion`, `CmsVersionEntrada`, `CmsTransicionEntrada`) |

Reglas de negocio:

- Abrir y editar una versión exige el rol `editor` en la sección; solo se edita en borrador (409 si no) y el idioma no cambia.
- Cada paso lo da quien tiene el rol que `cms.transicion_estado` exige para ese paso; sin él, 403. Un paso que el flujo no tiene, 422.
- Retirar, archivar y reabrir un retirado exigen motivo (422). Programar exige una fecha futura (422).
- Al publicar, la versión publicada en ese idioma pasa a retirada con el motivo «Sustituida por la versión N.»: queda una sola.
- Aprobar guarda al revisor; programar y publicar guardan al aprobador. Ninguna versión se borra.
- El detalle trae `transiciones_disponibles`: los estados a los que quien consulta puede llevarla, para que el panel muestre solo esos botones.

Al abrir una versión se pueden copiar los bloques de otra de la misma página (`copiar_de`), ver F7.2c.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `VersionesDePaginaTest` | 50 de 50: los 12 pasos del flujo con su rol y con un rol que no corresponde, motivo, fecha, sustitución, herencia por sección, administrador, planificador y bitácora |
| La prueba detecta el fallo | Con la comprobación del rol anulada fallan 14; restaurada, pasan |
| Contrato, permisos y auditoría | 146 de 146 en las pruebas relacionadas; Redocly sin errores |

### F7.2c · bloques tipados (hecho en local)

| Pieza | Detalle |
|---|---|
| Modelos | `Bloque`, `TipoBloque` y `RegionBloque`; los diez subtipos se leen y escriben con el constructor de consultas |
| Subtipos | Un `SubtipoDeBloque` por tipo (contrato + 10 implementaciones + separador) y `CatalogoDeSubtipos`; agregar un tipo no toca el servicio |
| Capas | `BloqueRepository`, `ReferenciasDeBloqueRepository` (lista blanca de tablas), `ResolvedorDeReferencias` y `BloqueService`, con contratos; `AutorizadorEditorial` compartido con las versiones |
| API | 6 rutas: catálogos del editor, bloques de una versión (listar y agregar), orden de una región, bloque (editar y eliminar) |
| Copia | `copiar_de` al abrir una versión copia los bloques con su contenido y sus hijos |
| Contrato | 6 operaciones y 4 esquemas; Redocly sin errores |

Qué subtipo guarda cada tipo: `hero` e `imagen` usan el de medio; `separador` no tiene tabla; los otros nueve, el suyo.

Reglas del corte:

- Solo se cambian bloques de una versión en borrador (409 si no) y por quien es editor de la sección (403 si no). La base ya impedía tocar los de una versión publicada; ahora la API lo impide desde el borrador.
- Accesibilidad: la imagen lleva texto alternativo o es decorativa; cada imagen de una galería lleva el suyo; el video lleva subtítulos o guion y no se reproduce solo; subtítulos declarados exigen su archivo.
- Seguridad: el HTML de texto y de acordeón se sanea con la lista blanca del sitio; los destinos solo pueden ser http, https, mailto, tel o una ruta propia (nunca `javascript:` ni `data:`); un enlace a otra pestaña lleva `noopener noreferrer`; las clases y el ancla se limitan por patrón.
- Referencias: medios, páginas, formularios y documentos se piden por uuid y deben existir (los tres primeros, en el mismo sitio); tipos y regiones, por código activo.
- Orden: un bloque nuevo va al final de su región; una posición ocupada es 422; reordenar exige la lista completa de la región.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `BloquesDePaginaTest` | 55 de 55: los doce tipos se guardan y se leen iguales, accesibilidad, destinos peligrosos, referencias, sitio ajeno, rol, los seis estados fuera del borrador, orden, baja, copia y bitácora |
| Las pruebas detectan el fallo | Sin la regla de borrador fallan 6; la regla del texto alternativo la repite la base de datos, y la API traduce su rechazo al mismo 422 |
| Un error real que encontraron | La versión cargaba la página sin `sitio_id`; al copiar bloques daba 500. Corregido en el repositorio |

### F7.2d · roles editoriales por sección (hecho en local)

**Alcance corregido por José:** el sistema ya tiene una auditoría de todo lo que se hace (`audit_log`, escrita con `Huella` y
consultada en `GET /panel/auditoria`) y ya tiene Spatie para roles y permisos (`PanelRolController`, `PanelUsuarioController`,
catálogo módulo × acción). Se verificó en el código y se **descartó el visor de auditoría del CMS** y cualquier módulo de
permisos aparte. Lo único que Spatie no expresa es el rol editorial por sección (D-35), y eso es lo que se agregó, dentro de
la gestión de usuarios.

| Pieza | Detalle |
|---|---|
| Modelos | `PermisoSeccion` y `RolEditorial` |
| Capas | `PermisoSeccionRepository` y `SeccionEditorialService`, con sus contratos; reutiliza `AutorizadorEditorial` |
| API | 4 rutas bajo usuarios: roles editoriales de un usuario (listar, otorgar, revocar) y catálogo de roles; abren con `usuarios.ver` y `usuarios.editar` |
| Auditoría | Se escribe en la auditoría existente con `Huella`: `seccion_editorial_otorgada` y `seccion_editorial_revocada` |
| Contrato | 4 operaciones y 2 esquemas |

Reglas: abrir la pantalla de usuarios no basta para otorgar; solo lo hace quien es administrador de contenido de esa sección
(el rol `admin` lo es en todo el sitio), así nadie se da a sí mismo ni a otro más poder del que tiene. Un rol repetido, una
página o un rol inexistentes son 422; un permiso de otro usuario no se revoca.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `SeccionesEditorialesTest` | 12 de 12: permisos, otorgar y listar, duplicados, escalada, alcance a hijas y no a ajenas, efecto real en el flujo, revocar, usuario inexistente y auditoría |
| La prueba detecta el fallo | Sin la comprobación de administrador fallan 3 |

## Decisión de José: D-35

**Spatie para abrir la pantalla y rol editorial por sección.** Los permisos de Spatie (módulo × acción) abren las pantallas;
el rol editorial se asigna por usuario y página raíz en `cms.permiso_seccion`, y el rol `admin` de Spatie actúa como
administrador de contenido en todo el sitio. Para una transición, la aplicación busca el rol del usuario en la sección de la
página y en sus ancestros y lo compara con el rol mínimo de `cms.transicion_estado`.
