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

Para promover a staging, F7.7c y F7.7d van juntos (ver la sección F7.7d del documento de F7.5).

## 2. Cómo se sirve hoy una página del sitio

- El sitio (Nuxt) tiene una ruta comodín, `sitio/app/pages/[...ruta].vue` (F7.4b). Atiende cualquier dirección que ninguna otra página estática atienda: pregunta al CMS por `GET /cms/principal/paginas/{slug}`, dibuja los bloques si existe, redirige con 301 si la dirección es anterior y responde 404 o 503 reales si no.
- Por eso mover una página fija al CMS tiene un mecanismo claro: se crea y publica la página en el CMS con sus bloques, se compara contra la versión actual, y solo entonces se borra su archivo `.vue` para que la ruta comodín la sirva. El riesgo que la especificación ya nombra es que cada página se compara **antes** de retirar el código.
- Tipos de bloque disponibles hoy en el catálogo: `hero`, `texto_rico`, `imagen`, `video`, `galeria`, `enlace`, `acordeon`, `lista`, `aviso`, `documento`, `formulario`, `separador`.

## 3. Diagnóstico de las páginas del sitio

Medido sobre `sitio/app/pages` (34 archivos, unas 8 700 líneas): líneas, llamadas a la API y elementos de texto en la plantilla. Es una primera clasificación; cada página se confirma al abrirla para migrarla.

### 3.1 Candidatas: contenido fijo escrito en código

| Página | Líneas | API | Observación |
|---|---:|---:|---|
| `normativa` | 734 | 0 | Contenido editorial en código; usa componentes de filtro por tipo de norma |
| `pqrsd` | 403 | 0 | Texto institucional con una tabla ordenable |
| `accesibilidad` | 436 | 3 | Declaración de accesibilidad: texto largo; la API solo aporta datos sueltos |
| `atencion` | 247 | 3 | Canales y sedes; mezcla texto fijo con datos de la entidad |
| `participa/index` | 55 | 0 | Índice de las seis opciones de participación |
| `participa/[slug]` | 76 | 0 | Detalle de cada opción |
| `politicas/index` | 52 | 0 | Índice de políticas del sitio |
| `servicios`, `portales` | 17 c/u | 0 | Marcadores «Sección en preparación» (`SeccionEnPreparacion`): no tienen contenido que migrar; basta con crearlas en el CMS |

### 3.2 No se migran a páginas del CMS: son módulos con datos o flujos

| Página | Por qué |
|---|---|
| `index` (portada) | Compone módulos dinámicos (noticias, trámites, banners); se resuelve con bloques de lista y carrusel de F7.8, no se copia |
| `tramites/*`, `dependencias/*`, `funcionarios`, `transparencia/*`, `sedes`, `noticias/*`, `politicas/[slug]` | Leen módulos propios; en F7.9 reciben flujo editorial. Sus listados llegan como bloques de lista y documento |
| `realizar-una-peticion` (2 034 líneas), `seguimiento`, `verificar/[codigo]`, `buscar`, `mapa-del-sitio` | Flujos de aplicación o herramientas; no son contenido editorial |

## 4. Orden propuesto de los cortes de F7.8

1. **Preparación del renderizado:** confirmar que `BloqueCms` dibuja los bloques que necesitan las candidatas (acordeón, lista, tabla, documento) y definir qué falta, sin crear tipos nuevos si el catálogo alcanza.
2. **Páginas más simples primero:** `servicios`, `portales`, `participa` y `politicas/index`, con su comparación antes/después.
3. **Páginas largas:** `accesibilidad`, `atencion`, `pqrsd`, `normativa`, una por corte.
4. **Mapa del sitio:** pasa a leer `cms.v_mapa_sitio` y se comprueba su equivalencia; entonces `SitemapController` deja de leer `public.menus`.
5. **Micrositios por dependencia:** un sitio del CMS por dependencia, con su menú y su página de inicio.
6. **Cierre:** ninguna página con contenido en código; solo entonces se retiran las tablas de `public` que ya nada lee.

## 5. Riesgos y reglas del corte

- Cada página se compara contra la versión actual antes de borrar su `.vue` (lo que ve la ciudadanía cambia): texto, jerarquía de encabezados, enlaces y la accesibilidad (axe) tienen que quedar iguales o mejores.
- La dirección de cada página migrada no puede cambiar; si cambia, se crea una redirección (F7.6c) para no romper enlaces.
- Los textos legales se migran tal cual están, sin reescribirlos.
- Se hace una copia del contenido actual antes de retirar cada archivo, y la migración se puede repetir sin pisar lo que se edite en el CMS.
