# Ficha de fase 2 — Roles, permisos y menús

**Estado:** **decisiones D-16 a D-20 aprobadas por José el 2026-12-01** · pendiente generar
`specs.md`, `design.md` y `tasks.md` y abrir la rama de ejecución.
**Rama prevista:** `feat/f2-roles-permisos-menus` (desde `develop` con F1 archivada).
**Arquitectura:** D-10 = 24 esquemas. Esta fase usa `public.menus` normalizado y deja la
convergencia a `cms.menu`/`cms.menu_item` para F7 (ver D-17).
**Entorno de verificación:** staging (producción aplazada, D-12).
**Plan rector:** `claude/plan-correccion-bd-modulos-2026-11-13.md` §6 (Fase 2).
**Convergencia:** `AUDITORIA/elicitacion-deepseek/16_Plan_Correccion_Sede_Actual.md` §4 (F2).

---

## 0. Resumen ejecutivo

F2 convierte el menú del sitio en **dato administrable** y elimina el JSON de roles, sin
romper la autorización del panel. El objetivo no es «pintar un menú editable», sino que la
navegación publicada, el `sitemap.xml` y el mapa del sitio tengan una única fuente de verdad
en base de datos, con permisos y auditoría.

**Decisiones resueltas:** D-16 a D-20 (§2). No hay bloqueos: la ficha queda lista para
generar las especificaciones y ejecutar.

---

## 1. Estado actual verificado (código, no impresiones)

| # | Hecho | Evidencia (verificada en el repositorio) |
|---|---|---|
| 1 | El menú del sitio está escrito en código | `sitio/app/layouts/default.vue:105` → `const menu: MenuPrincipal = menuPrincipal`; `menuPrincipal` se declara en `sitio/app/config/sitemap.ts` |
| 2 | El `sitemap.xml` y el mapa del sitio leen la configuración estática | `sitio/server/routes/sitemap.xml.ts:15` importa `POLITICAS, todasLasRutas` de `app/config/sitemap`; `sitio/app/pages/mapa-del-sitio.vue` usa la misma fuente |
| 3 | Existe `public.menus` con roles en JSON | `backend/database/migrations/2026_10_02_142420_create_menus_table.php` (columna `roles` JSON, `visible`, `tipo`, `menu_id`) |
| 4 | El filtro por rol consulta el JSON | `backend/app/Models/Menu.php` → `scopeForRol()` usa `whereJsonContains('roles', …)` |
| 5 | El menú se siembra, no se administra | `backend/database/seeders/MenuSeeder.php`: 4 ítems de sitio + 4 de panel con `roles` `["panel","admin"]` / `["admin"]` |
| 6 | Hay endpoint público de menú, pero la cabecera no lo usa | `GET /api/v1/identidad/menu` (`IdentidadController@menu`) devuelve `MenuResource`; el sitio sigue usando `menuPrincipal` |
| 7 | Los roles reales son de Spatie y no coinciden con el JSON | `SuperAdminSeeder` crea `super-admin`; `PermissionSeeder` crea `admin`. El JSON usa `sitio`, `panel`, `admin` |
| 8 | El panel no tiene CRUD de menús | `php artisan route:list` no muestra rutas `panel/menus`; no hay controlador, request ni vista de menús |
| 9 | El menú del panel está en código y ya se filtra por permisos | `panel/src/layouts/AdminLayout.vue` (const `grupos`) + `panel/src/config/permisos.ts` (`PERMISO_POR_RUTA`) |
| 10 | El catálogo de permisos ya prevé el módulo `menus` | `backend/app/Support/Acceso/CatalogoPermisos.php`: `'menus' => ['Menús', ['ver','crear','editar','eliminar']]`; existe `menu_role` no: aún no existe la tabla |
| 11 | Las rutas del sitio declaradas en `sitemap.ts` son ~40 | `grep -c 'ruta:' sitio/app/config/sitemap.ts` → **40** (incluye Participa y rutas sueltas) |
| 12 | F1 quedó cerrada y archivada | `docs/sdd/archive/2026-12-01-f1-entidad-dependencias/`; `develop` limpio |

**Inferencia (no verificada en ejecución):** el `sitemap.xml` actual no incluye ninguna ruta
que no esté en `sitemap.ts`; al mover la publicación a BD hay que migrar las 40 rutas para no
perder posicionamiento (riesgo R-01).

---

## 2. Decisiones que José debe aprobar antes de ejecutar

### D-16 · Alcance del menú editable — **resuelta: opción A**

| Opción | Qué implica | Riesgo | Recomendación |
|---|---|---|---|
| **A. Menú público + sitemap + mapa; el menú del panel sigue en código** | Se administra la navegación del sitio; el panel conserva su mapa de permisos y no se puede dejar sin acceso | Bajo; no toca la seguridad de acceso al panel | **Recomendada** |
| B. También el menú del panel | Habría que modelar grupos, iconos y permisos por ítem; riesgo de bloqueo del panel si se edita mal | Alto para una fase de 4 semanas | No ahora; F7 lo puede absorber |
| C. Solo sitemap/mapa, menú de cabecera sigue en código | No cumple el objetivo de «menú administrable» | Medio | No |

**Elegida:** A. El menú público (cabecera, sitemap y mapa) se administra; el menú del panel
sigue en código con `PERMISO_POR_RUTA`.

### D-17 · Dónde viven los menús — **resuelta: opción A**

| Opción | Qué implica | Riesgo | Recomendación |
|---|---|---|---|
| **A. `public.menus` + `public.menu_role` (expand) y convergencia a `cms.menu` en F7** | Encaja con el modelo actual y con el protocolo de migración; F7 migra datos a `cms.menu`/`cms.menu_item` con tabla de conversión | Bajo; la deuda queda declarada | **Recomendada** |
| B. Crear ahora un subconjunto de `cms.menu`/`cms.menu_item` | Exige `cms.sitio`, `cms.pagina`, `cms.rol_editorial`, `cms.ubicacion_menu`: parte del CMS de F7 sin sus dependencias | Alto; esquema incompleto y migración doble | No |

**Elegida:** A. Se normaliza `public.menus` + `public.menu_role` en F2; F7 migra a
`cms.menu`/`cms.menu_item` con la tabla de conversión de este documento. La documentación del
paquete pide las 308 migraciones antes del CMS (`11_Plan_Implementacion` §1), pero el plan
v3.5 y D-11 fijan el reparto por fases; se elige el reparto incremental y se declara la deuda.

### D-18 · Semántica de los roles del menú — **resuelta: ámbito y acceso**

Propuesta recomendada: separar **ámbito** y **acceso**.

- `menus.ambito` ∈ {`sitio`, `panel`}: dónde se publica.
- `menu_role(menu_id, role_id)` referencia a `roles` de Spatie: **quién** lo ve en el panel.
- Regla de visibilidad:
  - sitio: `ambito = 'sitio' AND activo = true AND retirado_en IS NULL` (público, sin roles);
  - panel: `ambito = 'panel' AND activo = true` y, si tiene filas en `menu_role`, el usuario
    debe tener al menos uno de esos roles; si no tiene filas, lo ve cualquier usuario del panel.
- El permiso real de cada pantalla sigue siendo `modulo.accion` (Policies + `can()`), no el menú.

**Elegida:** ámbito y acceso. `sitio/panel` son **ámbito**; `admin` es **acceso**. El pivote
`menu_role` usa los roles de Spatie. La documentación del paquete
(`14_CMS_Laravel/migracion_cms_legado.md` §2.1) mapea el JSON a `rol_editorial_requerido_id`,
pero `sitio/panel` no son roles editoriales: esa conversión se hará en F7, creando los roles
editoriales (`editor`, `revisor`, `aprobador`, `administrador_contenido`) como concepto aparte.

### D-19 · Ubicaciones y validación de rutas — **resuelta: ubicaciones del CMS + validación**

**Elegida:** el modelo de F2 usa un catálogo de **ubicaciones** alineado con
`cms.ubicacion_menu` (`principal`, `topbar`, `menu_destacado`, `lateral`, `migas`,
`mapa_sitio`, `pie`). En F2 se implementan `principal` y `mapa_sitio`; las demás quedan en el
catálogo y se activan en F7. Las rutas publicadas se validan contra el registro del sitio (§7)
para no publicar enlaces muertos.

### D-20 · Fuente de los datos — **resuelta: base real de staging**

**Elegida:** la fuente es la base real de staging: `public.menus` (8 ítems sembrados) y las
rutas de `sitio/app/config/sitemap.ts` (40 rutas). El menú de prueba ya migrado al `cms.menu`
del paquete (1 menú, 5 ítems, 13 micrositios) **no** se usa como origen: es contenido de
prueba y no refleja la app real. Servirá como referencia para la conversión de F7.

---

## 3. Alcance propuesto (opción A de D-16 y D-17)

1. **Esquema**
   - `public.menus`: añadir `ambito` (`sitio`/`panel`), `ubicacion` (catálogo alineado con
     `cms.ubicacion_menu`), `activo` (sustituye semánticamente a `visible`; se conserva
     `visible` durante la transición), `icono` (nullable), `permiso` (nullable, solo panel),
     `en_sitemap`, `en_mapa_sitio`, `retirado_en`, `motivo_retiro`, `created_by`,
     `updated_by`.
   - Nueva `public.menu_role` (`menu_id`, `role_id`, único compuesto, FKs explícitas).
   - Migración de datos del JSON `roles` a `menu_role`/`ambito` (expandir; el JSON se conserva
     hasta la contracción en la misma fase o en F7).
2. **API pública**
   - `GET /api/v1/identidad/menu?ambito=sitio|panel` (compatible con el actual `rol`).
   - `GET /api/v1/identidad/sitemap` (o `/mapa-sitio`): entradas publicadas para
     `sitemap.xml` y mapa del sitio, con `ruta`, `etiqueta`, `prioridad`, `frecuencia`,
     `actualizado_en`.
3. **API del panel (CRUD de menús)**
   - `GET /api/v1/panel/menus`, `POST`, `PATCH /{menu}`, `DELETE /{menu}` (retiro lógico).
   - Permisos: `menus.ver`, `menus.crear`, `menus.editar`, `menus.eliminar`.
   - Validación: `slug` único, `ruta` interna empieza por `/`, tipo externo exige URL,
     sin ciclos de padre, profundidad ≤ 3 (sitio) y orden entero; no se puede publicar una
     ruta que no exista en el registro de páginas del sitio (ver §7).
   - Auditoría: `Huella::deSesion` con recurso `menus`; acciones ya previstas en
     `TextosDeAuditoria` (`creado`, `actualizado`, `retirado`).
4. **Panel**
   - Nueva pantalla `Configuración → Menús`: lista con `DataTable` (búsqueda, orden,
     paginación), alta/edición en vista propia con `FormField`/`SelectField`, confirmación de
     retiro con `ConfirmModal`, según la convención de CRUD ya establecida (F1).
   - Edición de etiqueta, ruta, ámbito, orden, padre, visibilidad, roles y flags de
     sitemap/mapa.
5. **Sitio**
   - `default.vue` consume `GET /identidad/menu` (SSR) con **respaldo estático** si la API
     falla (misma política que el pie: API → caché → código), para no dejar la cabecera vacía.
   - `sitemap.xml` y `mapa-del-sitio.vue` consumen la fuente de datos; `sitemap.ts` queda
     como respaldo y como registro de rutas válidas.
   - Pruebas de que una ruta retirada del menú no aparece en el sitemap.
6. **Contrato OpenAPI**
   - Nuevos paths del panel y públicos; esquemas `MenuPublicoItem`, `MenuPanelItem`,
     `MenuInput`, `SitemapItem`; `x-status: implemented`; tipos del panel y del sitio
     regenerados en la misma entrega.
7. **Pruebas mínimas**
   - Autorización por rol y permiso en cada endpoint del panel (401/403/200).
   - Migración de datos: los 8 ítems sembrados quedan con el ámbito/roles correctos.
   - Menú público: shape del contrato, retirados y no activos fuera.
   - Sitemap/mapa: incluye solo publicadas; no incluye retiradas; fallback si API cae.
   - Panel: CRUD, orden, rechazo de ciclos y de rutas inválidas.
   - Accesibilidad: navegación con teclado del menú y foco; sin regresión en axe.

---

## 4. Tabla de conversión (columna por columna)

| Origen | Destino | Transformación | Validación |
|---|---|---|---|
| `menus.roles` JSON `["sitio"]` o `NULL` con ítem público | `menus.ambito = 'sitio'` | copia; sin filas en `menu_role` | 4 ítems del `MenuSeeder` de sitio |
| `menus.roles` JSON `["panel","admin"]` | `menus.ambito = 'panel'` + filas `menu_role` para `admin`, `super-admin` | `panel` no es rol Spatie: se interpreta como «todo el panel» y se materializan los roles administrativos existentes | 4 ítems del `MenuSeeder` de panel |
| `menus.roles` JSON `["admin"]` | `ambito='panel'` + `menu_role` para `admin`, `super-admin` | igual que la anterior | ítems administrativos |
| `menus.visible` | `menus.activo` | copia booleana | 8 filas |
| — | `menus.en_sitemap` / `en_mapa_sitio` | `true` para rutas declaradas publicadas en `sitemap.ts`; `false` para ítems de panel | 40 rutas declaradas |
| `menus.permiso` | (nuevo) | mapear desde `PERMISO_POR_RUTA` para futuros ítems de panel | opcional en F2 |
| `MenuSeeder` | sembrador idempotente actualizado | conserva los 8 ítems; si la tabla ya tiene datos, no duplica | `SedeSeederTest` |

**Fuente:** base real de staging (`public.menus`, 8 filas) y las 40 rutas de
`sitio/app/config/sitemap.ts`. No se usa el `cms.menu` de prueba del paquete (D-20).

**Protocolo G12:** expandir → copiar/convertir con prueba → cambiar la lectura (API y sitio) →
contraer el JSON. La contracción del JSON puede hacerse al final de F2 si la verificación en
staging está en verde; si no, se difiere a F7 con la deuda declarada.

---

## 5. Endpoints y contrato (detalle)

| Método | Ruta | Permiso | Respuesta |
|---|---|---|---|
| GET | `/api/v1/identidad/menu?ambito=sitio` | público, throttle `lecturas-publicas` | `MenuItem[]` (shape actual) |
| GET | `/api/v1/identidad/sitemap` | público, throttle | `SitemapItem[]` |
| GET | `/api/v1/panel/menus` | `menus.ver` | página de menús del panel |
| POST | `/api/v1/panel/menus` | `menus.crear` | 201 + menú |
| PATCH | `/api/v1/panel/menus/{menu}` | `menus.editar` | 200 + menú |
| DELETE | `/api/v1/panel/menus/{menu}` | `menus.eliminar` | 200 + menú retirado |

Reglas de contrato: PATCH, nunca PUT (P-053); `id` entero (override P-091 registrado);
envoltura `{success,message,data,errors}`; seguridad por cookies para el panel.

---

## 6. Permisos y auditoría

- `CatalogoPermisos` ya tiene el módulo `menus`; F2 lo activa en Policies (`MenuPolicy`).
- Nuevo permiso no necesario; se reutilizan `menus.ver/crear/editar/eliminar`.
- Auditoría de cada alta/edición/retiro con `Huella::deSesion('creado|actualizado|retirado','menus',…)`.
- Prueba de que un usuario con `menus.editar` **no** puede cambiar roles ni conceder permisos
  ajenos (no hay escalada por editar el menú).
- El menú del panel sigue mostrando/ocultando por permisos reales; editar el menú **no**
  cambia `PERMISO_POR_RUTA`.

---

## 7. Validación de rutas publicadas (evita enlaces muertos)

El panel no puede saber si `/transparencia` existe en Nuxt desde Laravel. Propuesta:

1. El sitio publica su registro de rutas (`sitemap.ts`) en un endpoint interno o en un archivo
   de contrato generado en build (`sitio/app/config/sitemap.ts` → JSON versionado).
2. El backend valida `ruta` contra ese registro; si no existe, rechaza la publicación (422) y
   sugiere las rutas válidas.
3. Prueba de contrato: toda ruta publicada en BD existe en el registro del sitio; toda ruta
   publicada del sitio está en BD. Una ruta nueva sin registrar rompe CI.

Esto evita el defecto clásico de un CMS: publicar un enlace que da 404.

---

## 8. Retroceso

1. Restaurar la copia verificada de staging previa a F2.
2. `php artisan migrate:rollback` de las migraciones de la fase: devuelve `menus` a su forma
   anterior y elimina `menu_role`; el JSON de roles se conserva hasta la contracción.
3. Revertir el merge de la rama.
4. El sitio conserva el respaldo estático de los menús, así que una caída de la API no deja la
   navegación vacía.

---

## 9. Estimación y equipo

- **4 persona-semana** (plan v3.5): backend 2, panel 1, sitio/pruebas 1.
- Desglose: migraciones/datos 0,5; API/CRUD 1; panel 0,75; sitio/sitemap 0,75; pruebas,
  contrato y staging 1.
- Supone la ficha aprobada y el acceso a staging para verificar.

---

## 10. Criterios de aceptación

- [x] Ficha y decisiones D-16 a D-20 aprobadas y registradas (`docs/sdd/decisiones/2026-12-01-decisiones-f2.md`).
- [ ] Migraciones `up`/`down` verificadas en base limpia y sobre copia de staging.
- [ ] Los 8 ítems del menú actual migrados sin pérdida; JSON conservado hasta la contracción.
- [ ] CRUD de menús en el panel con permisos, auditoría y pruebas 401/403/200.
- [ ] Menú del sitio, `sitemap.xml` y mapa del sitio leen de la misma fuente; sin rutas muertas.
- [ ] Contrato OpenAPI actualizado y Redocly válido; tipos del panel y sitio regenerados.
- [ ] Suites backend, panel y sitio en verde; Pint/PHPStan; build; axe sin regresiones.
- [ ] Verificación en staging y aprobación de José antes del merge.

---

## 11. Riesgos y mitigaciones

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| R-01 · Perder rutas del sitemap al mover a BD | Media | Alto (SEO) | Migrar las 40 rutas con tabla de conversión y prueba de paridad antes/después |
| R-02 · Cabecera en blanco si la API falla | Media | Alto (navegación) | Respaldo estático + caché de última respuesta válida (misma política del pie) |
| R-03 · Editar el menú como vía de escalada de permisos | Baja | Alto | El menú no otorga permisos; Policies siguen mandando; prueba explícita |
| R-04 · Doble migración del menú a `cms.menu` en F7 | Alta | Medio | D-17: deuda declarada y tabla de conversión preparada |
| R-05 · Menú del panel desincronizado si se edita en BD | Baja (A) | Medio | D-16: panel sigue en código con `PERMISO_POR_RUTA` |
| R-06 · Roles JSON y Spatie no coinciden | Alta | Medio | Mapeo explícito `sitio`/`panel`/`admin` → ámbito + roles Spatie; prueba de equivalencia |

---

## 12. Dependencias y siguiente fase

- **Depende de:** F1 cerrada y archivada; D-10 aplicado; `develop` limpio.
- **Habilita:** F3 (usuarios/servidores) usa roles y menús; F7 migra menús a `cms.menu`.
- **Siguiente después de F2:** F3 · Usuarios y servidores públicos (requiere decidir el
  alcance de `escalas_salariales`).

---

## 13. Decisiones resueltas y siguiente paso

| Decisión | Resolución (2026-12-01) |
|---|---|
| D-16 · Alcance | Menú público + sitemap/mapa; panel en código |
| D-17 · Esquema | `public.menus` + `menu_role` en F2; `cms.menu` en F7 |
| D-18 · Roles | Ámbito (`sitio`/`panel`) + acceso con roles Spatie; editoriales en F7 |
| D-19 · Ubicaciones y rutas | Catálogo alineado con `cms.ubicacion_menu`; F2 implementa `principal` y `mapa_sitio`; validación de rutas |
| D-20 · Fuente | Base real de staging + `sitemap.ts`; no el CMS de prueba |

**Siguiente paso:** generar `specs.md`, `design.md` y `tasks.md` de F2, abrir
`feat/f2-roles-permisos-menus` y ejecutar con TDD, contrato primero y verificación en staging.
