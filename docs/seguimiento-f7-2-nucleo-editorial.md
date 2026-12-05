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

Pendiente del corte: suite completa en contenedores, PR y CI.

## Decisión de José: D-35

**Spatie para abrir la pantalla y rol editorial por sección.** Los permisos de Spatie (módulo × acción) abren las pantallas;
el rol editorial se asigna por usuario y página raíz en `cms.permiso_seccion`, y el rol `admin` de Spatie actúa como
administrador de contenido en todo el sitio. Para una transición, la aplicación busca el rol del usuario en la sección de la
página y en sus ancestros y lo compara con el rol mínimo de `cms.transicion_estado`.
