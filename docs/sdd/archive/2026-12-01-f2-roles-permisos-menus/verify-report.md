# Verify report — `f2-roles-permisos-menus`

**Fecha:** 2026-12-01
**Alcance verificado:** F2 · roles, permisos y menús (nav público, índice de transparencia, API, panel, contrato y staging).
**Rama:** `develop` con los cambios de F2 fusionados; staging `https://staging.santamarta.gov.co`.
**Veredicto final:** **PASS — cambio archivable**, sin incidencias críticas ni altas abiertas.

## 1. Artefactos y entorno

| Elemento | Detalle |
|---|---|
| Especificación | `docs/sdd/specs/f2-roles-permisos-menus.md` (sincronizada sin diferencias) |
| Diseño | `design.md` |
| Tareas | T1–T11 cerradas |
| Backend | Laravel 13, PostgreSQL 18, `public.menus`, `menu_role`, `menu_ubicaciones` |
| Panel | Vue 3 + Vite; `/contenido/menus` |
| Sitio | Nuxt 4 SSR; `/transparencia`, `/transparencia/{slug}` |
| Contrato | `contract/openapi.yaml` (Redocly válido, 26 avisos preexistentes) |
| Staging | `https://staging.santamarta.gov.co` |

## 2. Criterios de aceptación

| ID | Criterio | Evidencia | Resultado |
|---|---|---|---|
| AC-F2-01 | `nav` público con 7 raíces; Transparencia sin submenú | API staging: 7 raíces (`inicio`, `transparencia`, `atencion-servicios`, `participa`, `nuestra-entidad`, `normativa`, `noticias`); `transparencia.hijos = 0` | **PASS** |
| AC-F2-02 | Índice de transparencia con 10 secciones y 41 elementos | API `ubicacion=lateral`: 1 raíz, 10 secciones, 41 elementos | **PASS** |
| AC-F2-03 | CRUD de menús con permisos y auditoría | `PanelMenuTest` (incluido en 17 pruebas F2) y `/admin/contenido/menus` en staging | **PASS** |
| AC-F2-04 | Sitemap y mapa del sitio desde datos publicados | `/api/v1/identidad/sitemap` 200; `/sitemap.xml` 200 | **PASS** |
| AC-F2-05 | Rutas internas validadas contra el registro del sitio | `RegistroRutasPublicasTest` + `GuardarMenuRequest` | **PASS** |
| AC-F2-06 | El panel conserva su navegación y permisos | El menú del panel sigue en `AdminLayout.vue` con `PERMISO_POR_RUTA`; D-16 | **PASS** |

## 3. Pruebas ejecutadas

| Comando | Resultado |
|---|---|
| `php artisan test --filter='PanelMenuTest|SedeSeederTest|RegistroRutasPublicasTest|DerivaDelContratoTest|GuardaEsquemaTest'` | **17 passed / 56 assertions** |
| `cd panel && npx vitest run` | **50 files, 732 tests passed** |
| `cd sitio && npx vitest run` | **48 files, 1.085 passed, 14 skipped** |
| `npx @redocly/cli lint contract/openapi.yaml` | válido, 26 warnings preexistentes |

## 4. Verificación en staging

| Comprobación | Resultado |
|---|---|
| `GET /api/v1/identidad/menu?ubicacion=principal` | 200; 7 raíces; Transparencia sin hijos |
| `GET /api/v1/identidad/menu?ubicacion=lateral` | 200; 1 raíz, 10 secciones, 41 elementos |
| `GET /api/v1/identidad/sitemap` | 200 |
| `GET /sitemap.xml` | 200 |
| `GET /transparencia` | 200; acordeón con 10 botones |
| `GET /transparencia/transparencia-seccion-1` | 200; «1. Información de la Entidad» con 14 elementos |
| `GET /transparencia/transparencia-seccion-10` | 200 |
| `/admin/contenido/menus` | lista operativa; total 87 registros (incluye retirados) |
| Panel API `/panel/menus` | 200; total 87 |

## 5. Desviaciones aprobadas respecto de la ficha inicial

| Punto | Ficha inicial | Implementación final | Decisión |
|---|---|---|---|
| Alcance del menú editable | Menú público + sitemap/mapa; panel en código | Igual | D-16 |
| Esquema | `public.menus` + `menu_role`; `cms.menu` en F7 | Igual | D-17 |
| Roles | Ámbito + acceso Spatie; editoriales en F7 | Igual | D-18 |
| Ubicaciones | Catálogo CMS; F2 activa `principal` y `mapa_sitio` | Se activó además `lateral` para el índice de transparencia | D-19 |
| Nav | 7 opciones con Transparencia y PQRSD | **Transparencia sin submenú**; **PQRSD dentro de Atención**; **Nuestra Entidad** como quinta opción | Aprobado por José |
| Índice de transparencia | No definido en la ficha inicial | 10 secciones B + 41 elementos C en `lateral`, acordeón en `/transparencia` | Aprobado por José |
| Fuente de datos | Staging real | Igual; no se usó el `cms.menu` de prueba | D-20 |

## 6. Observaciones no bloqueantes

| ID | Observación | Impacto | Seguimiento |
|---|---|---|---|
| O-01 | El menú del panel sigue en código (`AdminLayout.vue`) | Ninguno para F2; evita bloqueo de acceso | F7 puede absorberlo |
| O-02 | Los 41 elementos C se muestran como «Contenido en preparación» | El contenido real llega con F4–F7 | F4–F7 |
| O-03 | Las rutas del índice son `transparencia-seccion-N`, no las semánticas del diseño frontend | Deuda de URL/SEO | F7 + `301` |
| O-04 | La matriz de navegadores del despliegue puede quedar colgada tras el deploy | El despliegue se verifica manualmente | Operación |
| O-05 | El JSON `menus.roles` se conserva | Sin efecto; contracción en F7 | F7 |

## 7. Reproducción

```bash
# Backend
cd backend
php artisan test --filter='PanelMenuTest|SedeSeederTest|RegistroRutasPublicasTest|DerivaDelContratoTest|GuardaEsquemaTest'

# Panel y sitio
cd ../panel && npx vitest run
cd ../sitio && npx vitest run

# Staging
curl -s https://staging.santamarta.gov.co/api/v1/identidad/menu?ubicacion=principal
curl -s https://staging.santamarta.gov.co/api/v1/identidad/menu?ubicacion=lateral
curl -sI https://staging.santamarta.gov.co/transparencia
curl -sI https://staging.santamarta.gov.co/transparencia/transparencia-seccion-1
```

## 8. Veredicto

**PASS — cambio archivable.** No hay incidencias críticas ni altas abiertas. La deuda declarada
(`cms.menu`, JSON de roles, rutas semánticas del diseño frontend) está asignada a F7 y no impide
cerrar F2.
