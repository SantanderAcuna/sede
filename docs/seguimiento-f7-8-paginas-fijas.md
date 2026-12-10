# Seguimiento F7.8 · Páginas fijas del sitio a CMS y micrositios

Fase F7.8 de `docs/sdd/specs/f7-cms-editorial.md`: «Páginas fijas del sitio a CMS; micrositios por dependencia. Resultado verificable: ninguna página con contenido en código». Este documento registra primero el cierre de F7.7 y después el diagnóstico con el que arranca F7.8.

## 1. Cierre de F7.7

| Pieza | Estado | Dónde queda |
|---|---|---|
| Menú del sitio (`public.menus`, ámbito `sitio`) | Migrado al CMS con prueba de equivalencia en las tres ubicaciones (`principal`, `lateral`, `mapa_sitio`); CRUD anterior retirado | F7.7a a F7.7d, en `docs/seguimiento-f7-5-panel-base.md` |
| Pie de página | **Cerrado sin migración, por decisión de José (2026-12-08).** `/identidad/footer` ya sale de `ent.entidad`, el mismo registro que se edita en «Datos de la entidad»: es una sola fuente. `cms.pie_pagina` queda sin uso para no tener dos lugares donde editar los mismos datos de contacto, y porque no tiene código postal ni algunos correos que el pie publica | Sin cambios de código |
| Mapa del sitio | Pasa a F7.8. `SitemapController` decide cada entrada con `en_sitemap` y `en_mapa_sitio`, que `cms.menu_item` no tiene; el mapa saldrá de las páginas del CMS (`cms.v_mapa_sitio`, ya expuesto en `/cms/principal/mapa`). Mientras tanto sigue leyendo `public.menus` | F7.8 |
| Noticias, carrusel (`banners`) y políticas | Pasan a F7.8: son páginas y bloques del CMS, así que su migración depende de ese trabajo | F7.8 |
| Avisos | No había avisos heredados: ninguna tabla de `public` los guardaba. Los del CMS (F7.6b) nacieron nuevos | Nada que migrar |

F7.7c y F7.7d debían promoverse juntos. F7.7c llegó primero a staging (#996) y F7.7d después (#1006, 2026-12-07); staging ya tiene los dos. Producción no se ha tocado.

## 2. Cómo se sirve hoy una página del sitio

- El sitio (Nuxt) tiene una ruta comodín, `sitio/app/pages/[...ruta].vue` (F7.4b). Atiende cualquier dirección que ninguna otra página estática atienda: pregunta al CMS por `GET /cms/principal/paginas/{slug}`, dibuja los bloques si existe, redirige con 301 si la dirección es anterior y responde 404 o 503 reales si no.
- Por eso mover una página fija al CMS tiene un mecanismo claro: se crea y publica la página en el CMS con sus bloques, se compara contra la versión actual, y solo entonces se borra su archivo `.vue` para que la ruta comodín la sirva. El riesgo que la especificación ya nombra es que cada página se compara **antes** de retirar el código.
- Tipos de bloque disponibles hoy en el catálogo: `hero`, `texto_rico`, `imagen`, `video`, `galeria`, `enlace`, `acordeon`, `lista`, `aviso`, `documento`, `formulario`, `separador` y `tabla`.
- **Las tablas van en el bloque `tabla`, no en `texto_rico`** (el saneador las descarta): leyenda obligatoria, de 2 a 8 columnas, de 1 a 100 filas, celdas de texto plano, primera columna como encabezado de fila y orden por columna opcionales. El sitio lo dibuja con `TablaOrdenableGovco`.

## 3. Diagnóstico de las páginas del sitio

Medido sobre `sitio/app/pages` (34 archivos, unas 8 700 líneas): líneas, llamadas a la API y elementos de texto en la plantilla. Es una primera clasificación; cada página se confirma al abrirla para migrarla.

### 3.1 Candidatas: contenido fijo escrito en código

| Página | Líneas | API | Observación |
|---|---:|---:|---|
| `normativa` | 734 | 0 | Texto fijo (criterios de publicación) más un visor con filtros por tipo; las listas de normas y proyectos están vacías en el código |
| `pqrsd` | 403 | 0 | Texto institucional con una tabla ordenable (`TablaOrdenableGovco`) |
| `accesibilidad` | 436 | 3 | Declaración de accesibilidad: texto largo con una tabla; la API solo aporta datos de la entidad |
| `atencion` | 247 | 3 | Canales y sedes; mezcla texto fijo con datos de la entidad |
| `participa/index` | 55 | 0 | Índice de las seis opciones; la lista sale de `config/sitemap.ts` |
| `participa/[slug]` | 76 | 0 | Marcador «Sección en preparación»; los seis títulos y propósitos están en el archivo y un slug desconocido responde 404 |
| `politicas/index` | 52 | 1 | Las cinco obligatorias salen de `config/sitemap.ts`; las propias, de `GET /politicas` (`usePoliticasPropias`) |
| `politicas/[slug]` | 274 | sí | El texto de cada política viene de la API, pero los propósitos de las cinco obligatorias (`PROPOSITOS`) están en código |
| `servicios`, `portales` | 17 c/u | 0 | Marcadores «Sección en preparación» (`SeccionEnPreparacion`): solo título y propósito |

### 3.2 No se migran a páginas del CMS: son módulos con datos o flujos

| Página | Por qué |
|---|---|
| `index` (portada) | Compone módulos dinámicos (noticias, trámites, banners); se resuelve con bloques de lista y carrusel de F7.8, no se copia |
| `tramites/*`, `dependencias/*`, `funcionarios`, `transparencia/*`, `sedes`, `noticias/*` | Leen módulos propios; en F7.9 reciben flujo editorial. Sus listados llegan como bloques de lista y documento |
| `realizar-una-peticion` (2 034 líneas), `seguimiento`, `verificar/[codigo]`, `buscar`, `mapa-del-sitio` | Flujos de aplicación o herramientas; no son contenido editorial |

## 4. Orden de los cortes de F7.8 (corregido el 2026-12-07)

1. **Preparación del renderizado (hecha el 2026-12-07):** se agregó el bloque `tabla`. Antes del corte 3 falta comprobar que las celdas de `accesibilidad` y `pqrsd` caben en texto plano (sin enlaces ni formato).
2. **`servicios` y `portales` (hecho el 2026-12-08):** las crea y publica `cms:migrar-paginas` (lo llama `SedeSeeder` en cada despliegue; no pisa lo editado). Las publica el sistema, sin autor ni aprobador registrados. Si la API falla o la página no está publicada, el sitio muestra el respaldo de `config/secciones-en-preparacion.ts` con 200: esas direcciones no responden 404 ni 503. Quedan fuera del mapa del sitio mientras estén vacías. Cambio de aspecto autorizado por José: aviso a ancho completo y «Volver a la portada» como enlace.
3. **Páginas largas, una por corte:** `accesibilidad` (hecha el 2026-12-08: `docs/sdd/specs/f7-8-accesibilidad.md`; falta la prueba humana con lector de pantalla; la evaluación por criterio y el certificado van en tres cortes: `odd/tasks/acc-evaluacion.md`), `atencion` (hecha el 2026-12-09: `docs/sdd/specs/f7-8-atencion.md`), `pqrsd` y `normativa`. En `normativa` el visor con filtros es funcionalidad, no texto: hay que decidir qué pasa al CMS y qué sigue en código.
4. **`participa` y políticas, tras decidir la fuente única:** `config/sitemap.ts` alimenta el menú principal, el pie, `sitemap.xml`, el mapa del sitio, la búsqueda y los metadatos. Copiar esas listas al CMS sin decidirlo crea dos fuentes (D-31). La decisión cubre también `PROPOSITOS` de `politicas/[slug]` y el listado dinámico de `politicas/index`.
5. **Mapa del sitio:** pasa a leer `cms.v_mapa_sitio` y se comprueba su equivalencia; entonces `SitemapController` deja de leer `public.menus`.
6. **Micrositios por dependencia:** un sitio del CMS por dependencia, con su menú y su página de inicio.
7. **Cierre:** ninguna página con contenido en código; solo entonces se retiran las tablas de `public` que ya nada lee.

## 5. Riesgos y reglas del corte

- Con la API caída, una página del CMS muestra su última copia (ADR 0009); el texto «en preparación» queda solo si no hay copia. Vale para lo que renderiza el servidor del sitio, no para la navegación dentro del navegador.
- La sonda consulta `/api/v1/cms/principal/paginas/servicios`; actúa cuando el cambio llegue a `main`. Si `servicios` cambia de dirección o se retira, hay que cambiar la ruta de la sonda.
- `servicios` y `portales` se publicaron sin autor ni aprobador: cuando tengan contenido real, una persona aprueba la versión nueva desde el panel (decisión de José, 2026-12-08).
- Verificación pendiente para el cierre de F7.8: `captura-visual.mjs`, lector de pantalla, matriz 1712 y `gentle-sdd-verify`.

- La página debe estar publicada en el CMS de cada entorno antes de que llegue allí el borrado de su `.vue`; si no, esa dirección responde 404.
- Cada página se compara contra la versión actual antes de borrar su `.vue` (lo que ve la ciudadanía cambia): texto, jerarquía de encabezados, enlaces y la accesibilidad (axe) tienen que quedar iguales o mejores.
- La dirección de cada página migrada no puede cambiar; si cambia, se crea una redirección (F7.6c) para no romper enlaces.
- Los textos legales se migran tal cual están, sin reescribirlos.
- Se hace una copia del contenido actual antes de retirar cada archivo, y la migración se puede repetir sin pisar lo que se edite en el CMS.
