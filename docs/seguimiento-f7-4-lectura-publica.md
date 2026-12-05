# Seguimiento · F7.4 Lectura pública del CMS

Fase de la especificación `docs/sdd/specs/f7-cms-editorial.md` (F7.4: vistas, API pública y render del sitio por bloques,
menús, pie, avisos, redirecciones, SEO y mapa). Se entrega por cortes, cada uno con su verificación y su aprobación (D-26).

| Corte | Alcance | Estado |
|---|---|---|
| F7.4a | API pública de lectura del CMS sobre las vistas públicas | Hecho en local |
| F7.4b | Render del sitio (Nuxt) por bloques, con menús, pie, avisos y SEO; axe sin violaciones | Pendiente |

## F7.4a · API pública de lectura

**El problema.** El sitio público lee solo vistas (ADR-005). Las vistas que trajo el paquete en F7.1 tenían huecos para
servir páginas de verdad: el contenido de los bloques traía identificadores internos (`medio_id`, `documento_id`…) en vez de
uuid, códigos y rutas, y le faltaban la galería, los formularios y los datos de los enlaces; no había vista de avisos
vigentes, de redirecciones ni de las rutas anteriores de una página.

| Pieza | Detalle |
|---|---|
| Migración | Rehace `v_bloques_publicados` con contenido completo y sin identificadores internos, y agrega `v_ruta_publica`, `v_avisos_vigentes` y `v_redirecciones_activas`, con su privilegio para `sede_lectura`; reversible, probada subiendo, bajando y volviendo a subir |
| Capas | `LecturaPublicaRepository` (solo vistas) y `LecturaPublicaService`, con contratos; `PaginaMovida` para el 301 |
| API | 7 rutas públicas bajo `/api/v1/cms`: página con sus bloques por región, mapa, menú, pie, avisos, redirección y archivo de un medio; limitadas por tasa como las demás lecturas públicas |
| Contrato | 7 operaciones y 5 esquemas |

Reglas: todo se pide por la clave del sitio (`principal` o el slug de un micrositio) y por rutas legibles; solo sale lo
publicado y vigente; un contenido sin publicar responde 404 igual que uno inexistente; una ruta anterior de una página
responde 301 con `Location` hacia la canónica; un aviso vencido no sale ni en la lista ni dentro de una página; cada medio y
documento trae su dirección de descarga (PDF e imágenes en línea, el resto como adjunto); el idioma mal escrito es 422.

Verificación del corte:

| Comprobación | Resultado |
|---|---|
| `LecturaPublicaCmsTest` | 16 pruebas con páginas publicadas por el flujo editorial real: bloques por región sin identificadores internos, lo no publicado, página inactiva y versión retirada, 301, aviso vencido, documento y formulario, mapa en árbol, menú, pie, avisos, redirecciones, archivo de medios, idioma, ítems de las listas (por tipo y por categoría) y un micrositio |
| `VistasDeLecturaPublicaMigracionTest` | Sube, baja y vuelve a subir; el rol de lectura lee las vistas nuevas y ninguna tabla |
| Las pruebas detectan el fallo | Sin el filtro de avisos vencidos y sin el 301 falla una prueba en cada caso |

## Revisión de F7.4a (hallazgos propios, corregidos antes de publicar)

| ID | Tipo | Severidad | Ubicación | Hallazgo | Estado |
|---|---|---|---|---|---|
| H-1 | bug | alta | `LecturaPublicaService::contenidoDelBloque` | El bloque `lista` entregaba su configuración (tipo, categoría, límite, orden) pero no sus ítems, así que el sitio no podía pintarlo | Corregido: `itemsDeLista()` resuelve páginas por tipo y noticias por categoría; cubierto por dos pruebas |
| H-2 | prueba | media | `LecturaPublicaCmsTest` | El camino de un micrositio (`/cms/{slug}/...`) no tenía prueba | Corregido: el micrositio se lee por su slug y no se mezcla con el principal |
| H-3 | clean-code | baja | `LecturaPublicaRepository::archivoDeMedio` | Encuentra el archivo por su ruta (`path`) porque `v_medio_publico` no trae el uuid de `file_media`; la ruta es única por construcción (nombres con uuid) pero es un acoplamiento frágil | Propuesto: agregar el uuid del archivo a la vista en una migración posterior |
| H-4 | requisito | media | Bloques de lista de noticias | Los ítems no traen imagen: `v_noticias_publicadas` expone la ruta interna de almacenamiento, que no debe salir por la API | Propuesto: la imagen vendrá por el uuid del medio al renderizar en F7.4b |
