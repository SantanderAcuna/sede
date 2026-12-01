# Decisiones de José — Fase 2 (roles, permisos y menús)

**Fecha:** 2026-12-01
**Cambio:** `f2-roles-permisos-menus`
**Ficha:** `docs/sdd/changes/f2-roles-permisos-menus/ficha-fase-2.md`
**Base documental:** plan v3.5 §6 (F2); plan de convergencia §4 (F2);
`AUDITORIA/elicitacion-deepseek/11_Plan_Implementacion.md` §1;
`14_CMS_Laravel/{modelo_contenido_cms,migracion_cms_legado,panel_administrativo}.md`;
`04_BD_PostgreSQL18/{02_tables,07_seed_reference_data,08_views}.sql`; código de la sede.

| ID | Pregunta | Decisión | Razón |
|---|---|---|---|
| **D-16** | ¿Qué menú se vuelve editable? | **Menú público (cabecera, sitemap y mapa).** El menú del panel sigue en código con `PERMISO_POR_RUTA`. | Menor riesgo de bloqueo del panel; cumple el objetivo de menú administrable. |
| **D-17** | ¿Dónde vive el menú? | **`public.menus` + `public.menu_role` en F2; `cms.menu`/`cms.menu_item` en F7.** | El esquema CMS depende de `cms.sitio`, `cms.pagina` y `cms.rol_editorial`; el plan v3.5 y D-11 fijan el reparto por fases. Se declara la deuda y la tabla de conversión. |
| **D-18** | ¿Qué significan los roles del JSON? | **Ámbito (`sitio`/`panel`) + acceso (roles Spatie).** Los roles editoriales del CMS (`editor`, `revisor`, `aprobador`, `administrador_contenido`) se crean en F7. | El JSON real usa `sitio`, `panel`, `admin`, que no son roles editoriales; el paquete los mapea a `rol_editorial_requerido_id` y esa conversión se hará en F7 con el concepto correcto. |
| **D-19** | ¿Ubicaciones y validación de rutas? | **Catálogo de ubicaciones alineado con `cms.ubicacion_menu`; F2 implementa `principal` y `mapa_sitio`; las rutas se validan contra el registro del sitio.** | Evita enlaces muertos y prepara topbar/menú destacado/pie de F7. |
| **D-20** | ¿Fuente de los datos? | **Base real de staging (`public.menus`, 8 ítems) + `sitemap.ts` (40 rutas).** No se usa el `cms.menu` de prueba del paquete. | La app es la fuente de verdad; el menú migrado del paquete es contenido de prueba y no refleja los menús reales. |

## Hallazgo documental que motivó D-17/D-18

- `11_Plan_Implementacion.md` §1 propone un núcleo técnico con las 308 migraciones antes del
  CMS; el plan v3.5 reparte ese esquema por fases. Se mantiene el plan v3.5 por D-11.
- `14_CMS_Laravel/migracion_cms_legado.md` §2.1 mapea `menus.roles` a
  `cms.menu_item.rol_editorial_requerido_id`, pero los valores reales (`sitio`, `panel`,
  `admin`) son ámbitos/acceso. Se separa el concepto y se documenta la diferencia.
- `14_CMS_Laravel/migracion_cms_legado.md` §5.1 registra una migración de prueba al CMS
  (1 menú, 5 ítems, 13 micrositios); no se toma como origen (D-20).
- `cms.ubicacion_menu` define `principal`, `topbar`, `menu_destacado`, `lateral`, `migas`,
  `mapa_sitio` y `pie`; F2 adopta el catálogo y activa solo las ubicaciones necesarias.

## Consecuencias

1. F2 no crea el esquema `cms`; F7 lo hará y migrará `public.menus`/`menu_role` con la tabla de
   conversión de la ficha.
2. El panel conserva su navegación en código; no se puede dejar sin acceso por editar menús.
3. El menú del sitio, el `sitemap.xml` y el mapa del sitio tendrán una única fuente de datos.
4. Las rutas publicadas se validan contra el registro del sitio para impedir enlaces muertos.
