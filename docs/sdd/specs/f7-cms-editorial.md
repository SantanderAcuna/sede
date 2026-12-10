# Especificación — Fase 7: CMS editorial completo

**Decisiones:** D-24 a D-31 (`docs/sdd/decisiones/2026-12-05-decisiones-cms.md`). **Estándar de revisión:**
`docs/sdd/criterios-de-revision-integral.md`. **Diseño:** `14_CMS_Laravel/{modelo_contenido_cms,panel_administrativo,
contrato_contenido_publico,migracion_cms_legado}.md`, ADR-004 y ADR-005, `04_BD_PostgreSQL18/` (57 tablas y 10 vistas
del esquema `cms`).

**Objetivo:** que **todo** el contenido que se publica se administre desde el panel, sin tocar código, con flujo
editorial profesional, y que el sitio lo lea del CMS. Se construye en las tres capas: base de datos, API, panel y sitio.

## Estado de partida (verificado el 2026-12-05)

| Aspecto | Hoy |
|---|---|
| Esquema `cms` | No existe: 0 de 57 tablas en las migraciones |
| Contenido | En tablas sueltas de `public`: `noticias`, `banners`, `politicas`, `menus`, `file_media`; la entidad vive en `ent.*` |
| Páginas del sitio escritas en código | `normativa.vue` (734 líneas), `accesibilidad.vue` (436), `atencion.vue` (247), `participa/[slug].vue`, `servicios.vue`, `portales.vue` y el respaldo del pie |
| Documentos de transparencia | `doc.documento` (#926), publicados desde el panel |
| Rutas del panel | Mezcladas: `contenido/`, `contenidos/`, `configuracion/`, `transparencia/`, `tramites`, `usuarios`, `auditoria` |

## Requisitos funcionales

| ID | Requisito | Fuente |
|---|---|---|
| RF-F7-01 | Gestionar el árbol de páginas: sin ciclos, máximo 8 niveles, una sola portada por sitio y ruta única por idioma | RF-CMS-01 |
| RF-F7-02 | Crear y versionar contenido por idioma: la versión publicada sigue visible mientras se edita una nueva; las versiones son inmutables | RF-CMS-02 |
| RF-F7-03 | Componer páginas con bloques tipados (10 subtipos: texto, medio, video, galería, enlace, acordeón, lista, aviso, documento, formulario), cada uno con exactamente un subtipo y un orden por región | RF-CMS-03 |
| RF-F7-04 | Administrar menús por ubicación (`principal`, `topbar`, `menu_destacado`, `lateral`, `pie`, `migas`, `mapa_sitio`): cada ítem con página o URL y profundidad máxima | RF-CMS-04, D-19 |
| RF-F7-05 | Administrar el pie completo (identidad, logos, columnas, enlaces, contactos con formato `+57` o `018000/019000`, redes y mapa del sitio) | RF-CMS-05 |
| RF-F7-06 | Administrar la información de la entidad por tipo de dato, con la bitácora del cambio | RF-CMS-06 |
| RF-F7-07 | Mediateca accesible: `alt` obligatorio en imágenes no decorativas, hash SHA-256, crédito, licencia, variantes responsivas y usos | RF-CMS-07 |
| RF-F7-08 | Gestionar noticias (categorías, imagen, destacada, programación) y avisos globales con vigencia | RF-CMS-08 |
| RF-F7-09 | Publicar, programar, retirar y archivar con el flujo de 7 estados y las 12 transiciones del paquete; la versión anterior pasa al historial | RF-CMS-09, D-28 |
| RF-F7-10 | Roles editoriales (`editor`, `revisor`, `aprobador`, `administrador_contenido`) con permisos por sección y auditoría inmutable de cada cambio | RF-CMS-10, D-18 |
| RF-F7-11 | Configurar el tema (colores HEX, tipografías, tamaño base 12 a 24) y los formularios (campos, opciones, ayudas, validaciones y mensajes de error) | RF-CMS-11 |
| RF-F7-12 | Redirecciones con origen único y mapa del sitio actualizado | RF-CMS-12 |
| RF-F7-13 | Micrositios por dependencia: exigen dependencia, slug y sitio padre; uno por dependencia | RF-CMS-13 |
| RF-F7-14 | El sitio renderiza páginas, menús, pie, avisos y redirecciones desde las vistas públicas `cms.v_*`, con el rol de lectura que solo ve esas vistas | contrato público, ADR-005 |
| RF-F7-15 | El panel se organiza por dominio (`/contenido`, `/transparencia`, `/entidad`, `/servicios`, `/administracion`) y las rutas actuales redirigen a las nuevas | D-27 |
| RF-F7-16 | La migración del contenido existente no pierde datos: se verifica la equivalencia registro por registro antes de retirar las tablas de `public` | D-24 |
| RF-F7-17 | Ninguna página o texto publicado queda fuera del CMS: las páginas hoy escritas en código pasan a ser páginas y bloques | D-29 |
| RF-F7-18 | Los módulos propios (trámites, servidores, dependencias, documentos y la futura normativa) se publican con el mismo flujo de 7 estados, los mismos roles y la misma auditoría, y el CMS los coloca en páginas con bloques de lista, documento o formulario | D-32 |
| RF-F7-19 | El revisor y el aprobador ven el borrador dentro del panel, con la misma estructura de bloques que usa el sitio | D-33 |
| RF-F7-20 | Solo `es-CO` está activo; el modelo conserva las versiones por idioma sin selector de idioma en el panel ni en el sitio | D-34 |

## Mapa de rutas del panel (D-27)

| Dominio | Rutas nuevas | Rutas actuales que redirigen |
|---|---|---|
| `/contenido` | `paginas`, `noticias`, `carrusel`, `menus`, `pie`, `medios`, `avisos`, `formularios`, `redirecciones`, `apariencia`, `micrositios`, `politicas` | `/contenido/menus`, `/contenidos/noticias`, `/contenidos/carrusel`, `/configuracion/politicas`, `/cms`, `/portal`, `/sede` |
| `/transparencia` | `documentos` y, en las fases siguientes, los módulos y el seguimiento ITA | `/transparencia/documentos` (se conserva) |
| `/entidad` | `datos`, `entes`, `dependencias`, `organigrama`, `contactos`, `sedes`, `servidores`, `escalas`, `hojas-vida` | `/configuracion/entidad`, `/configuracion/catalogos/*`, `/configuracion/servidores/*`, `/configuracion/escalas`, `/configuracion/hojas-vida` |
| `/servicios` | `tramites`, `pqrsd`, `citas`, `notificaciones` | `/tramites`, `/pqrsd`, `/citas`, `/notificaciones` |
| `/administracion` | `usuarios`, `roles`, `auditoria` | `/usuarios`, `/usuarios/roles`, `/auditoria` |
| Sin dominio | `/` (escritorio), `/perfil`, `/acceso/*` | — |

## Contenido que se migra al CMS (D-24, D-29)

| Origen | Destino | Nota |
|---|---|---|
| `public.menus` y `menu_role` | `cms.menu`, `cms.menu_item` | D-17, D-19, D-20; los roles del JSON son ámbito y acceso, no roles editoriales |
| `public.noticias`, `noticia_imagenes` | `cms.noticia`, `cms.categoria_noticia`, medios | Conserva slug, fecha, destacada y autor |
| `public.banners` | `cms.bloque_medio` (carrusel) y `cms.aviso_sitio` | Con `alt` y vigencia |
| `public.politicas`, `politica_documentos` | `cms.pagina` y `cms.bloque_documento` | Las cinco políticas obligatorias no se pueden eliminar |
| `ent.*` (datos de la entidad, pie, redes) | `cms.dato_entidad`, `cms.pie_*` | La fuente única de contactos, dirección y horarios sigue siendo `ent.sede`, `ent.contacto` y `ent.horario_atencion` (decisión de 2026-12-01) |
| `public.file_media` | `cms.medio`, `cms.medio_variante` | Mantiene `hash_sha256`; las referencias de dependencias y personas se reencaminan |
| Páginas del sitio en código | `cms.pagina` y bloques | `normativa`, `accesibilidad`, `atencion`, `participa`, `servicios`, `portales` |

## Fases (D-26)

Cada fase termina con su PR, el CI en verde, la revisión integral y la aprobación explícita de José antes de seguir.

| Fase | Contenido | Resultado verificable |
|---|---|---|
| F7.1 | Esquema `cms` completo: 17 catálogos, sitio, páginas, versiones, rutas, bloques y subtipos, mediateca, menús, pie, entidad, noticias, avisos, redirecciones, formularios, flujo, permisos y auditoría; 10 vistas, privilegios, disparadores y siembra de catálogos | Migraciones suben, bajan y suben; pruebas de las reglas de la base de datos (árbol, portada única, versión publicada única) |
| F7.2 | Núcleo editorial: sitio, páginas, versiones, rutas, bloques, flujo de 7 estados, roles editoriales, permisos por sección y auditoría inmutable, en capas con contratos | Pruebas de cada transición y de los permisos; contrato OpenAPI |
| F7.3 | Mediateca: medios, variantes, `alt`, hash, usos; integración con `file_media` | Pruebas de subida, accesibilidad y uso |
| F7.4 | Lectura pública: vistas, API pública y render del sitio por bloques, menús, pie, avisos, redirecciones, SEO y mapa | Páginas de prueba renderizadas; axe sin violaciones |
| F7.5 | Panel base: nuevo esquema de rutas por dominio con redirecciones, menú lateral por dominio, escritorio, páginas y editor de bloques | Pruebas del panel; rutas antiguas redirigen |
| F7.6 | Panel de módulos: menús, pie, entidad, noticias, avisos, formularios, apariencia, redirecciones, micrositios, roles editoriales y auditoría | Pantallas con permisos, estados vacío, error y carga |
| F7.7 | Migración del contenido existente con prueba de equivalencia; retiro de las tablas de `public` | Cuenta y contenido idénticos antes y después |
| F7.8 | Páginas fijas del sitio a CMS; micrositios por dependencia | Ninguna página con contenido en código |
| F7.9 | Flujo editorial en los módulos propios (D-32): trámites, servidores, dependencias, documentos de transparencia; sus bloques de lista y documento en las páginas | Cada módulo publica con borrador, revisión, aprobación y auditoría |
| F7.10 | Verificación integral (QA-UI, accesibilidad, Clean Code, SOLID, Ley 1712, `gentle-sdd-verify`) y promoción a staging | Informe de los 13 entregables |

### Tareas por fase (verificado el 2026-12-09)

Casillas marcadas solo con evidencia en `git log`, en los PR fusionados o en los `docs/seguimiento-f7-*.md`. «No verificado» es lo que esa evidencia no alcanza a comprobar.

- [x] **F7.1** Esquema `cms` completo — PR #929.
- [x] **F7.2** Núcleo editorial — PR #930 (páginas y rutas), versiones y flujo de siete estados (commit `6b0e4fb`), #932 (bloques tipados), #933 (roles editoriales por sección).
- [x] **F7.3** Mediateca — PR #934 (datos abiertos), #935 (mediateca sobre `file_media`); después, texto alternativo obligatorio (#1004), retiro en vez de borrado (#1007) y variantes responsivas (#1010).
- [x] **F7.4** Lectura pública — PR #936 (API pública) y render del sitio por bloques (commit `0d067a4`). `docs/seguimiento-f7-4-lectura-publica.md` todavía marca F7.4b como pendiente: ese documento está desactualizado.
- [ ] **F7.5** Panel base — fusionados: rutas por dominio (commit `c9aacd7`), lista de páginas (en la promoción #942), editor de página (#956), bloques sin medios (commit `28a3d99`), mediateca y bloques con medios (#964). Pendiente: F7.5a2, menú lateral por dominio con su correspondencia con la matriz ITA (`docs/seguimiento-f7-5-panel-base.md`); los commits `1d484d6` y `b936bf6` son avance parcial, no cierre (confirmado contra `origin/develop` el 2026-12-09).
- [ ] **F7.6** Panel de módulos — fusionados: roles editoriales y auditoría (#970), avisos (#975), redirecciones (#978), formularios (#986). Los menús pasaron a F7.7 y las noticias y los micrositios a F7.8. Pendiente: apariencia (no hay ruta `/contenido/apariencia` en el panel ni controlador, modelo o migración con ese nombre; confirmado contra `origin/develop` el 2026-12-09). No verificado: la pantalla de entidad como parte de esta fase. No hay un cierre escrito de F7.6.
- [x] **F7.7** Migración del contenido existente — PR #998, #999, #1002 y #1003 (menú del sitio con prueba de equivalencia); cierre en `docs/seguimiento-f7-8-paginas-fijas.md` §1 (pie cerrado sin migración por decisión de José; mapa, noticias, carrusel y políticas pasan a F7.8).
- [ ] **F7.8** Páginas fijas y micrositios — en curso: bloque de tabla (#1011), `servicios` y `portales` (#1014), última copia de las páginas (#1016, #1017), 410 de página retirada (#1018), datos de la entidad (#1019), `accesibilidad` (#1020, #1022 a #1024). `atención` en trabajo local, sin PR. Faltan participa y políticas, mapa del sitio, micrositios y el cierre.
- [ ] **F7.9** Flujo editorial en los módulos propios — sin empezar (solo sus decisiones D-32 a D-34, commit `db2bf69`).
- [ ] **F7.10** Verificación integral y promoción — sin empezar.

Staging está en el PR #1025 (`0e6f25d`); `develop` va 1 commit por delante (#1026).

Después de F7 viene el modelo ITA y, a continuación, los módulos de transparencia (`docs/plan-modulos-transparencia.md`);
`/panel/mfa` queda para el final.

## Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-F7-01 | Arquitectura Controller → FormRequest → Service → Repository → Model con contratos e implementaciones (D-31) |
| RNF-F7-02 | El rol de lectura solo accede a vistas públicas; nada de datos personales ni de borradores |
| RNF-F7-03 | Editor y vistas públicas accesibles (WCAG 2.1 AA): teclado, foco, etiquetas y mensajes de error asociados |
| RNF-F7-04 | Contrato OpenAPI actualizado, Redocly sin errores y tipos regenerados |
| RNF-F7-05 | Pruebas de backend, panel y sitio; sin llamadas reales a servicios externos |
| RNF-F7-06 | Seguimiento de cada fase en `docs/` y en español |
| RNF-F7-07 | La auditoría de cambios es inmutable y exportable |
| RNF-F7-08 | Migraciones reversibles y verificadas (subir, bajar, subir); `migrate:fresh` no deja esquemas huérfanos |

## Riesgos

- El esquema es grande (57 tablas): por eso F7.1 solo crea y prueba la base, y la lógica se construye por fases.
- Migrar noticias, carrusel, políticas y menús toca contenido ya en staging: F7.7 exige equivalencia comprobada y copia previa.
- Mover páginas fijas al CMS (F7.8) cambia lo que ve la ciudadanía: cada página se compara contra la versión actual antes de retirar el código.
- `FilesMediaService` guarda `csv`, `json` y `xml` como `.bin`: se resuelve en F7.3 porque la mediateca lo necesita.
- La vista previa dentro del panel (D-33) puede diferir del sitio: hay dos renderizados de los mismos bloques.
- Integrar el flujo editorial en los módulos propios (D-32) toca modelos ya en producción de trámites, servidores y documentos: F7.9 lleva copia previa y pruebas de equivalencia.
