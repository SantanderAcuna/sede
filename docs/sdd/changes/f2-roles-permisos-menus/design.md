# Diseño — Fase 2: roles, permisos y menús

## 1. Esquema (expand)

```sql
public.menu_ubicaciones (id, codigo unique, nombre, orden, timestamps)
  -- principal, topbar, menu_destacado, lateral, migas, mapa_sitio, pie

public.menus (alter)
  + ambito varchar(10) default 'sitio' check in ('sitio','panel')
  + ubicacion_id bigint FK menu_ubicaciones default principal
  + activo boolean default true            -- copia de visible; visible se conserva
  + en_sitemap boolean default true
  + en_mapa_sitio boolean default true
  + icono varchar(80) null
  + permiso varchar(120) null              -- solo panel; no otorga permisos
  + retirado_en timestamptz null
  + motivo_retiro text null
  + created_by bigint FK users null
  + updated_by bigint FK users null

public.menu_role (id, menu_id FK menus cascade, role_id FK roles cascade,
                  unique(menu_id, role_id), timestamps)
```

Conversión de datos (solo bases existentes; en limpio la hace el seeder):
- `roles` contiene `sitio` o es nulo → `ambito='sitio'`; sin filas en `menu_role`.
- `roles` contiene `panel` → `ambito='panel'`; sin filas en `menu_role` (todo el panel).
- `roles` contiene `admin` → `ambito='panel'` + filas para `admin` y `super-admin`.
- `visible` → `activo`; ubicación `principal`; flags true.
- El JSON `roles` **no se elimina** en F2 (contracción en F7).

## 2. Capas

- Modelos: `Menu`, `MenuUbicacion`; `Menu::rolesAsignados()` belongsToMany Role.
- Repositorio: `CatalogoMenuRepository` (público) y `PanelMenuRepository`.
- Servicios: `MenuPublicoService`, `MenuPanelService`.
- Recursos: `MenuPublicoResource`, `MenuPanelResource`.
- Requests: `GuardarMenuRequest`, `ListarMenusRequest`, `ListarMenuPublicoRequest`.
- Controladores: `IdentidadController@menu` (adaptado), `SitemapController`, `PanelMenuController`.
- Policy: `MenuPolicy` con `menus.ver/crear/editar/eliminar`.

## 3. API

| Ruta | Permiso | Notas |
|---|---|---|
| `GET /api/v1/identidad/menu?ubicacion=principal` | público | Solo `ambito=sitio`, activo y no retirado; árbol con hijos |
| `GET /api/v1/identidad/sitemap` | público | ítems activos con `en_sitemap`, ruta y actualizado_en |
| `GET /api/v1/panel/menus` | `menus.ver` | página, filtros ambito/ubicacion |
| `POST /api/v1/panel/menus` | `menus.crear` | valida ruta, slug, ciclo, profundidad ≤3 |
| `PATCH /api/v1/panel/menus/{menu}` | `menus.editar` | PATCH, nunca PUT |
| `DELETE /api/v1/panel/menus/{menu}` | `menus.eliminar` | retiro lógico |

## 4. Validación de rutas

- `backend/resources/rutas-publicas.json` se genera desde `sitio/app/config/sitemap.ts`
  mediante `sitio/scripts/exportar-rutas.mjs`.
- El backend valida `ruta` contra esa lista; el sitio tiene una prueba que compara su
  `sitemap.ts` con el JSON (CI falla si divergen).
- Si no hay JSON (entorno sin contrato), el request falla cerrado con 422 explicativo.

## 5. Panel

- Lista `MenusListaView` sobre `DataTable` (búsqueda, paginación), filtro de ubicación.
- Formulario `MenuFormularioView` con `FormField`/`SelectField`, roles múltiples, aviso de
  ruta válida, confirmación de retiro con `ConfirmModal`.
- Ruta `/contenido/menus`; permiso en `PERMISO_POR_RUTA`; entrada «Menús» en el grupo Contenidos.

## 6. Sitio

- `default.vue` pide `/identidad/menu` con `useAsyncData`; si falla, `menuPrincipal` estático.
- `server/routes/sitemap.xml.ts` pide `/identidad/sitemap`; si falla, `todasLasRutas()`.
- `mapa-del-sitio.vue` usa el endpoint con el mismo respaldo.
- El menú de la API se mapea a `MenuPrincipal`; los ítems sin hijos mantienen su forma.

## 7. Pruebas

- Backend: CRUD autorizado, roles, retiro, sitemap, ruta inválida, migración de datos.
- Panel: API, vista, permisos, formulario.
- Sitio: layout con menú API y fallback; sitemap y mapa desde datos; paridad de rutas.
- Contrato: Redocly y `DerivaDelContratoTest`.

## 8. Retroceso

`migrate:rollback` revierte solo columnas/tablas añadidas; el JSON `roles` se conserva y el
servicio público puede volver a leerlo en la versión anterior de la app.
