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
| H-3 | clean-code | baja | `LecturaPublicaRepository::archivoDeMedio` | Encuentra el archivo por su ruta (`path`) porque `v_medio_publico` no trae el uuid de `file_media`; la ruta es única por construcción (nombres con uuid) pero es un acoplamiento frágil | Corregido en F7.4b: `v_medio_publico.archivo_uuid`; el archivo se busca por uuid |
| H-4 | requisito | media | Bloques de lista de noticias | Los ítems no traen imagen: `v_noticias_publicadas` expone la ruta interna de almacenamiento, que no debe salir por la API | Corregido en F7.4b: `v_noticias_publicadas.imagen_medio_uuid`; el ítem trae `imagen` (`url` y `alt`) solo si el medio es público |

## F7.4b · Render del sitio por bloques

La ruta comodín del sitio (`sitio/app/pages/[...ruta].vue`) pregunta al CMS por cualquier dirección que ninguna otra página
atienda. Si hay una página publicada con ese slug la dibuja por bloques; si no, responde 404 real como antes. Una ruta
anterior llega con los datos de la canónica y se redirige con 301. Si la API no contesta, responde 503 (no un 200 con aviso).

| Pieza | Detalle |
|---|---|
| Backend | Migración `2026_12_11_000003`: `v_medio_publico.archivo_uuid` y `v_noticias_publicadas.imagen_medio_uuid` (columnas al final, conserva privilegios); la vista de noticias ya no entrega la ruta de un medio no público; reversible, probada subiendo, bajando y subiendo |
| Sitio | `BloqueCms.vue` dibuja texto, imagen/hero, video, galería, enlace, acordeón, lista, aviso, documento y separador con el Kit (acordeón) y Bootstrap, sin CSS ni colores nuevos; `utils/cms.ts` reúne la lógica pura |
| Seguridad | Enlaces solo `https`, `http`, `mailto`, `tel` o rutas propias; video solo de YouTube (sin cookies) y Vimeo, otros como enlace; HTML saneado otra vez en el servidor del sitio |
| SEO | Título, descripción y robots del CMS; canónica y vista previa por el composable existente |
| Simulador | La API simulada atiende `/cms/principal/paginas/{slug}` con 404 real para que la puerta no lo cuente como ruta desconocida |

Verificación: suite del backend en contenedor equivalente al CI (Pint, PHPStan nivel 8, 1629 pruebas); sitio con 65 archivos y
1255 pruebas, typecheck y build; la puerta visual local pasa en todas las rutas y anchos; prueba con navegador real de una
página con los 10 tipos de bloque: axe WCAG 2.1 A/AA sin violaciones, sin errores de consola ni reflujo horizontal a 390 px,
imágenes cargadas, script del HTML descartado, 301, 404, 503 y dos segmentos como 404.

Pendiente de F7.4b, por decisión de José: la cabecera (menú) y el pie del sitio salen hoy de `/identidad/menu` y
`/identidad/footer`; pasarlos a `/cms/principal/menus` y `/cms/principal/pie` cambia el origen del contenido institucional y
toca la disposición global, que el diseño aprobado protege. Los avisos del sitio (`/cms/principal/avisos`) igual.

| ID | Tipo | Severidad | Hallazgo | Estado |
|---|---|---|---|---|
| H-5 | requisito | media | El bloque `formulario` llega por la API pero el sitio no lo dibuja | Corregido (opción A, decidida): el sitio dibuja el formulario y lo envía a su `accion`. Solo se dibuja si la `accion` es una ruta del propio sitio y el método es `POST`; si no, no se dibuja nada. Ver «Formularios del CMS» |
| H-6 | requisito | baja | El mapa del sitio (`sitemap.xml`) no incluye las páginas del CMS | Corregido: `sitemap.xml` consume `/cms/principal/mapa` y anuncia cada página publicada como `/{slug}` (`entradasDePaginasCms`); una ruta ya presente gana, sin `lastmod` inventado y, si el CMS no responde, se omite sin error. Verificado con servidor de producción y API simulada (con y sin CMS) |
| H-7 | requisito | baja | El sitemap anuncia toda página del CMS como `/{slug}`, también las de tipo `tramite`; `/funcionarios` existe como página fija y no está en `todasLasRutas()` | Pendiente: decidir en F7.9 cómo se anuncian las páginas de tipo `tramite` frente a `/tramites/{slug}` (evitar contenido duplicado) y registrar `/funcionarios` en la configuración de rutas |
| H-8 | informativo | baja | `visible_mapa_sitio` ahora también excluye la página de `sitemap.xml` (la vista `v_mapa_sitio` lo exige); el mapa HTML usa `/identidad/sitemap` y no cambia | Anotado: el editor del panel (F7.6) debe decir que ese indicador gobierna también el mapa XML |
| H-9 | bug | media | La dirección anterior de una página del CMS daba 503 en el sitio en lugar de redirigir con 301. Hallado en staging. El servidor del sitio llama a la API sin red y `ofetch` solo lanza error en 4xx y 5xx: el cuerpo del 301 (`slug_canonico`, sin regiones) llegaba como si fuera la página y su dibujo fallaba. La prueba de F7.4b simuló la redirección con una API falsa que devolvía 200, por eso no la vio | Corregido: `slugCanonicoDeRespuesta` reconoce ese cuerpo y la página redirige con 301 a la canónica. Verificado con un 301 real contra el servidor de producción: antes 503, ahora 301 a `/ruta-nueva` |
| H-10 | bug | baja | El aviso de tipo `advertencia` (código del catálogo `cms.tipo_aviso`) se dibujaba como informativo; la prueba usaba el código `informativo`, que no existe | Corregido: `advertencia` se dibuja como advertencia; la prueba usa los códigos del catálogo (`informacion`, `advertencia`, `urgente`, `mantenimiento`) |

## Formularios del CMS (H-5)

**Decisión (opción A):** el CMS no guarda envíos. El sitio dibuja el bloque `formulario` y lo envía a la `accion` configurada; lo que ocurra con los datos lo define el destino (si apunta a PQRSD, aplica el tratamiento de PQRSD). No hay almacenamiento ni retención en el CMS. Guardar envíos (opción B) exigiría una tabla nueva, tratamiento de datos personales (Ley 1581), retención, bandeja en el panel y antispam: queda fuera de F7.4 y, si se quiere, es una decisión propia de F7.9.

**Por qué hay reglas de seguridad:** `accion` es texto libre y ya sale por la API pública. Sin control, un editor (o una cuenta comprometida) podría enviar los datos del ciudadano a un tercero.

| Regla | Dónde | Prueba |
|---|---|---|
| `accion` solo ruta propia (no otro dominio, `//host`, `/\host`, `javascript:`, espacios, más de 500 caracteres) | `accionSegura` | `formulario-cms.test.ts` FC-1 |
| Solo `POST` (un `GET` deja los datos en la URL, el historial y el `Referer`) | `formularioSeguro` | FC-2 |
| `patron_validacion` con tope de 200 caracteres; el roto o con cuantificadores anidados se ignora | `patronSeguro` | FC-3 |
| Un campo de tipo o nombre inválido, o repetido, invalida el formulario entero | `formularioSeguro` | FC-4 |
| Mensajes del editor (o por defecto) y requeridos nunca vacíos | `errorDeCampo` | FC-5 |
| «Enviado» solo si el destino respondió 2xx de JSON y sin redirección de por medio | `envioAceptado` | FC-6 |

**Requisito del destino:** la `accion` debe ser un extremo que responda JSON y señale el rechazo con un estado distinto de 2xx. Una página HTML o una redirección cuentan como fallo, no como envío. Una casilla con `valor_defecto` `1`, `true`, `on` o `si` nace marcada. El patrón de validación inseguro es la única excepción a «fallar cerrado»: se descarta y el campo se dibuja sin esa validación del navegador.

**Accesibilidad y envío:** etiquetas asociadas, ayuda y error ligados con `aria-describedby`, resumen de errores con `role="alert"` al que se mueve el foco, éxito con `role="status"`. Con JavaScript se envía con `fetch` al mismo origen (`credentials: same-origin`) y se muestran los mensajes del editor; sin JavaScript queda el envío nativo a la misma `accion`.

**Pendiente (F7.6):** el formulario del panel debe imponer las mismas reglas al guardar (`accion` propia y `POST`); hoy la defensa está solo en el sitio. Verificado con navegador real: errores, envío correcto, axe WCAG 2.1 A/AA sin violaciones y acción ajena sin formulario.
