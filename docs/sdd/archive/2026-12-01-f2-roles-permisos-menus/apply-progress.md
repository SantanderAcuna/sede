# Progreso de aplicación — Fase 2

**Fecha:** 2026-12-01
**Rama:** `feat/f2-roles-permisos-menus` (fusionada en `develop`; desplegada en staging)
**Estado:** implementación cerrada; verificación y archivo en curso.

## Implementado

1. **Esquema de menú**
   - `menu_ubicaciones` con las siete ubicaciones de `cms.ubicacion_menu`.
   - Columnas nuevas en `menus`: `ambito`, `ubicacion_id`, `activo`, `en_sitemap`, `en_mapa_sitio`, `icono`, `permiso`, `retirado_en`, `motivo_retiro`, `created_by`, `updated_by`.
   - `menu_role` con FK a `roles` de Spatie y conversión del JSON legado (`sitio/panel/admin`), que se conserva hasta F7.
2. **Modelos y repositorio**
   - `Menu` y `MenuUbicacion`; `Menu::rolesAsignados()`, scope `sitio`, carga de dos niveles de hijos para el índice de transparencia.
3. **Seeder**
   - `MenuUbicacionSeeder` con las siete ubicaciones.
   - `MenuSeeder` con el `nav` de 7 opciones: Inicio, Transparencia, Atención y Servicios (5 hijos, incluido PQRSD), Participa (6 hijos), Nuestra Entidad (4 hijos), Normativa y Noticias.
   - `MenuTransparenciaSeeder` con las 10 secciones B y 41 elementos C de la matriz ITA, en la ubicación `lateral`.
   - Idempotente: no duplica, no retira el índice de transparencia y limpia `retirado_en`.
4. **Registro de rutas públicas**
   - `sitio/scripts/exportar-rutas.mjs` genera `backend/resources/rutas-publicas.json` (24 rutas).
   - El backend valida las rutas internas del menú contra ese registro.
5. **API pública**
   - `GET /api/v1/identidad/menu` con `ubicacion`; solo ítems activos y no retirados del ámbito sitio.
   - `GET /api/v1/identidad/sitemap`.
6. **CRUD del panel**
   - `GET/POST/PATCH/DELETE /api/v1/panel/menus`.
   - Permisos `menus.ver/crear/editar/eliminar`, `MenuPolicy`, auditoría y validación de ciclos/profundidad ≤3.
7. **Panel**
   - `MenusListaView` y `MenuFormularioView` con `DataTable`, `FormField`, `SelectField` y `ConfirmModal`.
   - Rutas `/contenido/menus` y entrada en el menú del panel.
8. **Sitio**
   - Cabecera desde la API con respaldo estático.
   - `sitemap.xml` y mapa del sitio con las entradas publicadas.
   - `/transparencia`: acordeón con 10 bloques y «Ver más» por bloque.
   - `/transparencia/{slug}`: página del bloque con sus elementos C.
9. **Contrato**
   - OpenAPI ampliado y tipos del panel y sitio regenerados.

## Verificación

- Backend F2: **17 pruebas / 56 aserciones**.
- Panel: **732 pruebas**.
- Sitio: **1.085 pruebas / 14 saltadas**.
- Staging: `nav` 7 raíces; transparencia 0 hijos; atención 5; nuestra entidad 4; lateral 10 secciones y 41 elementos; `/transparencia` y secciones 200; sitemap 200.

## Deuda declarada (no bloquea el cierre)

- `cms.menu`/`cms.menu_item` y retiro físico del JSON `menus.roles`: **F7**.
- El menú del panel sigue en código (`AdminLayout.vue`): decisión D-16.
- La convergencia de rutas `/transparencia/transparencia-seccion-N` a las rutas semánticas del diseño frontend: **F7**.
- La matriz de navegadores del despliegue puede quedar colgada; se verifica manualmente y no afecta el despliegue.
