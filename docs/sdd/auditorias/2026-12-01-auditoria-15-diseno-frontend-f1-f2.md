# Auditoría — `15_Diseno_Frontend` frente a F1 y F2

**Fecha:** 2026-12-01
**Alcance:** paquete `AUDITORIA/elicitacion-deepseek/15_Diseno_Frontend/` (12 documentos, 3.918 líneas) y su relación con lo implementado en F1 (entidad/dependencias) y F2 (roles/permisos/menús).
**Repositorio auditado:** `sede` (`develop`), staging `https://staging.santamarta.gov.co`.
**Método:** revisión documental por estructura y secciones de estado; contraste con rutas, código, contrato, pruebas y respuestas HTTP reales.

## 1. Análisis previo

### Artefactos revisados

- `15_Diseno_Frontend/README.md`, `diseño-00-sistema-diseno.md`, `diseño-01` a `diseño-11`, `auditoria-monteria.md`, `analisis-contrato-publico-y-fuente-unica.md`.
- F1: `docs/sdd/specs/f1-entidad-dependencias.md`, archivo `docs/sdd/archive/2026-12-01-f1-entidad-dependencias/`, migraciones `ent`/`ref`, API `/api/v1/entidad`, `/dependencias`, `/contactos`, panel de entidad/dependencias/contactos/sedes y páginas `/dependencias`, `/sedes`.
- F2: `docs/sdd/changes/f2-roles-permisos-menus/`, migraciones de menú, API `/identidad/menu`, `/identidad/sitemap`, CRUD `/panel/menus`, panel de menús y páginas `/transparencia` y `/transparencia/{slug}`.
- Contrato `contract/openapi.yaml`, pruebas backend/panel/sitio, `package.json`, `router/index.ts`, `find sitio/app/pages`.

### Límites declarados

- No se auditó línea por línea el modelo PostgreSQL objetivo de 313 tablas: el repositorio `sede` solo contiene las migraciones de F1/F2; el resto del modelo vive en el paquete de elicitación y en F4–F7.
- No se verificó contenido institucional oficial (misión/visión, directorios, normas, contratos): la propia BD de staging los tiene nulos o de ejemplo.
- Los documentos de diseño marcan muchas piezas como **PROPUESTO / BLOQUEADO**; no son especificaciones aprobadas de F1/F2.

### Bloqueos

- **B-01:** los módulos 1–10 de `15_Diseno_Frontend` dependen de tablas, CRUD y APIs que pertenecen a F4–F7, no a F1/F2.
- **B-02:** faltan datos institucionales oficiales para validar el contenido de las páginas.
- **B-03:** el contrato de lectura pública `/api/v1/site/*` del diseño no existe en el OpenAPI actual ni en el backend.

## 2. Tabla de hallazgos

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| A-01 | Requisito / alcance | **Crítica** | `15_Diseno_Frontend/` completo | El diseño define 10 módulos de transparencia + portadas + CRUD; F1/F2 solo implementan entidad/dependencias y menús. `diseño-00` §3.1 dice: «Módulos de transparencia 1.2-1.14, 2, 3, 4, 6, 7, 8, 9, 10: No existen en el panel actual» | No se puede declarar implementado el 15 completo; la sede no publica la información mínima de los 10 módulos | Ejecutar F4–F7 y cargar contenido; no es una corrección de F2 | Checklist de módulos y CRUD por fase | **BLOQUEADO (B-01/B-02)** |
| A-02 | Requisito / API | **Crítica** | `14_CMS_Laravel/api_cms_openapi.yaml`, backend `routes/api.php` | `grep -c "/site/" contract/openapi.yaml` → **0**; `curl` a `/api/v1/site/entidad`, `/site/entidad/dependencias`, `/site/servidores` → **404**; los endpoints reales son `/api/v1/entidad`, `/dependencias`, `/contactos` | El sitio no puede leer por el contrato público definido; los endpoints actuales son de F1 y no cubren los 10 módulos | Definir si el contrato será `/api/v1/site/*` o el actual `/api/v1/*`; implementar endpoints por módulo en F4–F7 | Contrato + `curl` 200 y pruebas de contrato | **PROPUESTO** |
| A-03 | Requisito / panel | **Alta** | `panel/src/router/index.ts` | Solo hay rutas de entidad, dependencias, contactos, sedes, menús, políticas, noticias, carrusel, trámites, usuarios/roles y auditoría; no hay CRUD de normas, contratos, presupuesto, participación, datos abiertos, grupos de interés, reporte ni tributaria | El editor no puede crear el contenido que el diseño exige | Construir pantallas CRUD en F4–F7 | `grep path` del router + pruebas de CRUD | **BLOQUEADO (B-01)** |
| A-04 | Requisito / sitio | **Alta** | `sitio/app/pages/transparencia/[seccion].vue`; staging | `/transparencia` ya tiene 10 bloques y `/transparencia/{slug}` lista los 45 elementos C, pero cada elemento solo muestra «Contenido en preparación»; no existen las páginas por ítem (`/transparencia/informacion-entidad/mision-vision-funciones`, etc.) del `diseño-01` §2 | El ciudadano no accede al contenido mínimo; el ítem se anuncia pero no se publica | Portadas por módulo + páginas `show` + contenido CMS; `301` desde rutas antiguas | Navegación por los 45 ítems y contenido real | **PARCIAL / PROPUESTO** |
| A-05 | Consistencia / arquitectura | **Alta** | `15_Diseno_Frontend` frente a F2 | El diseño usa `cms.menu`/`cms.menu_item` y `/transparencia/{modulo}`; F2 usa `public.menus` + ubicación `lateral` y slugs `transparencia-seccion-N` (decisión D-17) | Deriva documental y de rutas; F7 tendrá que migrar y redirigir | Actualizar el diseño con D-17 y planificar `301`; ejecutar convergencia en F7 | Contraste de esquema y rutas | **PROPUESTO** |
| A-06 | Colisión / contrato | **Media** | `EntidadResource`, `MenuResource`; `diseño-01` §3 | La respuesta de `/api/v1/entidad` incluye `id`; `diseño-01` §3 regla 2 dice «Nunca se envían al sitio: `id`, `created_by`, …» | Dos reglas contradictorias; el override P-091 conserva ids enteros | Documentar la excepción P-091 o retirar `id` de los recursos públicos | Revisión de recursos y contrato | **PROPUESTO** |
| A-07 | Documentación | **Media** | `15_Diseno_Frontend/README.md` X-01/X-03 | X-01 afirma que las 10 secciones están vacías; hoy `/transparencia` tiene acordeón y las secciones listan 41 elementos. X-03 cita un contrato de «solo vistas `cms`», pero el contrato actual incluye 15 esquemas de dominio y banderas de publicación | El propio documento de auditoría quedó desactualizado y contradice el estado real | Actualizar X-01 a «parcial» y X-03 a «contrato actualizado»; conservar evidencia | Diff de documentos y `curl` | **PROPUESTO** |
| A-08 | Seguridad / datos | **Alta** | `15_Diseno_Frontend` X-04, X-05; `06_rls_policies.sql` | 13 tablas de los esquemas públicos no tienen `retirado_en`; `pol_lectura_publicada` solo filtra `fecha_publicacion`/`retirado_en` e ignora `publicado`, `publicable`, `estado`, `es_ejemplo` | Riesgo de publicar borradores o datos de ciudadanos cuando se activen los módulos | Corregir políticas/vistas en F4–F7 y añadir pruebas de fuga | `SELECT` con rol `sede_lectura` y pruebas SQL | **BLOQUEADO (B-01)** |
| A-09 | Accesibilidad / usabilidad | **Baja** | `sitio/app/pages/transparencia/index.vue` | El texto visible de cada enlace es «Ver más»; el diseño-01 §4.1 exige «Ver más sobre 1.x …» y WCAG 2.4.4 pide propósito claro; el `aria-label` actual sí lo describe | Riesgo de ambigüedad para lectores de pantalla y usuarios | Mantener `aria-label` o cambiar el texto visible; probar con axe/teclado | axe + revisión manual | **PARCIAL** |
| A-10 | Trazabilidad | **Baja** | `docs/sdd/changes/f2-roles-permisos-menus/` | F2 tiene `specs`, `design`, `tasks` y `apply-progress`, pero no `verify-report.md` ni `archive-report.md`; `docs/sdd/specs/` solo contiene F1 | El ciclo SDD de F2 no está cerrado; no hay spec canónica | Crear y archivar F2 con evidencia de staging | Diff de artefactos y `git log` | **PROPUESTO** |

## 3. Correcciones aplicadas o propuestas

No se aplicaron cambios de código en esta auditoría: las brechas A-01, A-02, A-03, A-04 y A-08 requieren fases F4–F7 o contenido institucional; implementarlas ahora sería inventar alcance.

Correcciones propuestas, en orden:

1. **A-10 (inmediata):** cerrar F2 con `verify-report.md`, `archive-report.md` y spec canónica.
2. **A-07 (inmediata):** actualizar el README del paquete para no afirmar que las 10 secciones están vacías y alinear X-03 con el contrato vigente.
3. **A-02 (decisión):** fijar el contrato público: `/api/v1/site/*` del diseño o `/api/v1/*` actual; documentarlo en OpenAPI.
4. **A-05/A-06 (F7):** migrar `public.menus` a `cms.menu`, redirigir slugs y documentar la excepción de ids.
5. **A-01/A-03/A-04/A-08 (F4–F7):** módulos, CRUD, páginas y RLS.

## 4. Matriz de trazabilidad

| Requisito / diseño | Diseño | Código actual | Prueba | Estado |
|---|---|---|---|---|
| F1 RF-F1-01…05 (entidad, jerarquía, DANE, retiro lógico) | `docs/sdd/specs/f1` | Migraciones `ent`/`ref`, API `/entidad`, `/dependencias`, panel entidad/entes/dependencias/contactos/sedes | `EntidadTest`, `PanelEntidadesTest`, `CatalogosPanelTest`, 46 pruebas F1/F2 | **IMPLEMENTADO (F1)** |
| F2 RF-F2-01…06 (menú, roles, sitemap, ubicaciones) | `docs/sdd/changes/f2` | `menu_ubicaciones`, `menu_role`, `/identidad/menu`, `/identidad/sitemap`, CRUD `/panel/menus`, páginas de transparencia | `PanelMenuTest`, `SedeSeederTest`, `DerivaDelContratoTest`, pruebas panel/sitio | **IMPLEMENTADO (F2)** |
| Diseño 1–10: páginas por ítem, CRUD, endpoints `/site/*` | `15_Diseno_Frontend` | No existen páginas por ítem ni CRUD de módulos | No hay pruebas de esos flujos | **NO IMPLEMENTADO** |
| X-04/X-05 (RLS/banderas) | `15_Diseno_Frontend` | Políticas del paquete objetivo, no aplicadas en `sede` (solo F1/F2) | No verificable en este repo | **BLOQUEADO** |

## 5. Matriz de consistencia / colisiones

| Comparación | Resultado | Resolución |
|---|---|---|
| `15` (10 módulos) vs F1/F2 | El 15 no es el alcance de F1/F2 | A-01: planificar F4–F7; no declarar completo |
| `/site/*` diseño vs API real `/api/v1/*` | Colisión de contrato | A-02: decidir y documentar |
| `cms.menu` diseño vs `public.menus` F2 | Divergencia deliberada D-17 | A-05: actualizar diseño y converger en F7 |
| `diseño-01` «nunca id» vs contrato P-091 (ids enteros) | Colisión normativa interna | A-06: documentar excepción o quitar ids |
| X-01 «secciones vacías» vs staging actual | Documento desactualizado | A-07: actualizar estado |
| Miga de pan / layout | Página `/transparencia` ya no duplica la miga del layout | Verificado por captura y pruebas de sitio |

## 6. Pruebas y verificación

| Comando | Resultado |
|---|---|
| `php artisan test --filter='EntidadTest|PanelEntidadesTest|CatalogosPanelTest|PanelMenuTest|SedeSeederTest|DerivaDelContratoTest|GuardaEsquemaTest|IdentidadDatosTest'` | **46 passed / 179 assertions** |
| `cd panel && npx vitest run` | **50 files, 732 tests passed** |
| `cd sitio && npx vitest run` | **48 files, 1085 passed, 14 skipped** |
| `npx @redocly/cli lint contract/openapi.yaml` | válido, **26 warnings** |
| `curl /api/v1/entidad`, `/dependencias`, `/contactos` | **200** |
| `curl /api/v1/site/entidad`, `/site/entidad/dependencias`, `/site/servidores` | **404** |
| `curl /transparencia`, `/transparencia/transparencia-seccion-1`, `/transparencia/transparencia-seccion-10` | **200** |
| API menú lateral | 1 raíz, **10 secciones, 41 elementos** |

## 7. Riesgos residuales

| Riesgo | Impacto | Responsable | Cierre |
|---|---|---|---|
| Declarar el 15 «completo» sin módulos 1–10 | Muy alto: incumplimiento ITA y expectativa falsa | Arquitectura / José | F4–F7 implementados y verificados |
| Contrato público sin definir (`/site` vs `/api`) | Alto: retrabajo de backend/sitio | Arquitectura | Decisión y OpenAPI |
| RLS/banderas de publicación sin corregir | Alto: fuga de borradores/datos | F4–F7 | Pruebas SQL con `sede_lectura` |
| Rutas antiguas sin redirección | Medio: SEO/enlaces rotos | F7 | `301` verificados |
| Documentación de auditoría desactualizada | Medio: decisiones con datos falsos | Arquitectura | Actualizar `15` README |

## 8. Checklist de aceptación

- [x] Artefactos inventariados con rutas y evidencia.
- [x] Hallazgos con ubicación, evidencia, impacto, corrección y estado.
- [x] Pruebas y respuestas HTTP reproducibles.
- [x] Colisiones y documentos desactualizados declarados.
- [ ] **15_Diseno_Frontend completo implementado en F1/F2:** **NO**. F1/F2 implementan su alcance; los módulos 1–10 siguen en F4–F7.
- [ ] Contrato público único (`/site/*` o `/api/*`): pendiente de decisión.
- [ ] F2 cerrada formalmente: pendiente de verify/archive.

## 9. Preguntas abiertas / información faltante

1. ¿El contrato público definitivo será `/api/v1/site/*` (diseño) o el actual `/api/v1/*` (F1/F2)?
2. ¿Los 10 módulos del 15 se implementan en F4–F7 en el orden del plan v3.5 o se adelanta alguno?
3. ¿Se mantiene la excepción P-091 de ids enteros en respuestas públicas?
4. ¿Quién actualiza los estados X-01/X-03 del paquete `15_Diseno_Frontend`?
