# Propuesta SDD — Fase 2: roles, permisos y menús

**Cambio:** `f2-roles-permisos-menus`
**Fecha:** 2026-12-01
**Estado:** decisiones D-16 a D-20 aprobadas por José el 2026-12-01 · listo para especificar y ejecutar
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §6 (Fase 2)
**Plan de convergencia:** `AUDITORIA/elicitacion-deepseek/16_Plan_Correccion_Sede_Actual.md` §4 (F2)
**Depende de:** F1 cerrada y archivada (`docs/sdd/archive/2026-12-01-f1-entidad-dependencias/`)

## Por qué

Hoy el menú del sitio no se administra desde el panel: la cabecera usa
`menuPrincipal` escrito en `sitio/app/config/sitemap.ts` y el `sitemap.xml` y el mapa del
sitio leen esa misma configuración estática. En la base de datos existe `public.menus`, pero
guarda los roles en un JSON (`roles`) y el panel **no tiene CRUD de menús**: se siembra con
`MenuSeeder` y se consulta por `GET /api/v1/identidad/menu`, sin que nadie pueda cambiar
etiquetas, orden, visibilidad ni roles desde el panel.

Además, el JSON `menus.roles` mezcla dos conceptos: el ámbito de publicación (`sitio`,
`panel`) y el rol de acceso (`admin`), y no encaja con la tabla de roles de Spatie
(`admin`, `super-admin`), que es la fuente real de autorización.

## Resultado esperado

1. El menú del sitio se administra **desde el panel**, con orden, visibilidad y publicación.
2. `sitemap.xml` y el mapa del sitio se generan desde los datos, no desde una lista de código.
3. Los roles del menú pasan a una tabla pivote; el JSON desaparece por el protocolo
   expandir → migrar → cambiar lectura → contraer.
4. Los permisos del panel siguen siendo la única autorización real: editar el menú no puede
   conceder acceso a un módulo.

## Fuera de alcance

- Construir `cms.menu` / `cms.menu_item` completos: dependen de `cms.sitio`,
  `cms.pagina`, `cms.rol_editorial` y de las 57 tablas del CMS (F7).
- Hacer editable el menú del **panel** en esta fase: se mantiene en código con su mapa de
  permisos (`panel/src/config/permisos.ts`), salvo que José decida lo contrario (D-16).
- Pie de página, noticias, banners y demás contenido editorial (F7).


## Decisiones aprobadas (2026-12-01)

D-16 menú público editable y panel en código; D-17 `public.menus` + `menu_role` en F2 y
`cms.menu` en F7; D-18 ámbito + acceso con roles Spatie; D-19 ubicaciones del CMS y
validación de rutas; D-20 fuente real de staging. Detalle en
`docs/sdd/decisiones/2026-12-01-decisiones-f2.md`.
