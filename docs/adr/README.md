# Registro de Decisiones de Arquitectura (ADR)

> Formato: registro de decisiones. Cada entrada indica contexto, decisión,
> estado, consecuencias y la evidencia que la respalda.
>
> **Dos series de numeración (aviso).** Este archivo guarda el registro corrido `ADR-0001…ADR-0021`.
> Además hay archivos sueltos `NNNN-*.md` en esta carpeta (hoy 0001–0010) con su propia numeración,
> que **no coincide** con la del registro (p. ej. el archivo `0005-file-media…` no es `ADR-0005`
> de abajo). Hasta que el titular decida unificarlas, se cita siempre con el prefijo: `ADR-0005`
> para el registro y `archivo 0005` para los archivos sueltos.
>
> Base normativa: `docs/GUIA Maestra Sede Electronica Colombia.md` §6.3 paso 1.4
> («Aprobar la arquitectura: ADR») y `GUIA-MAESTRA-COMPLETA.md` (stack de casa).

---

## ADR-0001 — Stack de la Sede Electrónica

**Estado:** Aceptada

**Contexto.** El expediente `docs/` exige una sede con SPA, API REST, PostgreSQL
y autenticación mediante los Servicios Ciudadanos Digitales (§6.3 paso 1.4). La
guía de casa `GUIA-MAESTRA-COMPLETA.md` (reglas absolutas 2 y 3) obliga a
desacoplar backend y frontend en carpetas independientes, sin Inertia ni Blade,
con Laravel en el backend y Vue 3 + TypeScript en el frontend.

**Decisión.** Monorepo con `backend/` (Laravel 13, PHP 8.5, API REST) y
`frontend/` (Vue 3 + TypeScript + Vite, SPA). PostgreSQL 18 como base de datos,
Redis 7 para caché/sesión/colas, MinIO como almacenamiento compatible con S3.

**Consecuencias.** Ambas partes se acoplan únicamente al contrato OpenAPI. La
verificación de extremo a extremo requiere ambos servidores activos. El
cumplimiento de WCAG 2.1 AA es responsabilidad del frontend, que renderiza todo
el HTML público.

**Evidencia.** `composer show laravel/framework` → v13.34.0; `php -v` → 8.5.10.

---

## ADR-0002 — Kit UI gov.co v5 vendorizado localmente (corrige la URL del expediente)

**Estado:** Aceptada

**Contexto.** La `Sección 6 · Implementación paso a paso.md` (§6.12.2 y §6.12.6)
indica consumir el Kit desde
`https://cdn.www.gov.co/layout/v5/all.css` y `.../layout/v5/script.js`. La
verificación directa muestra que **esas rutas no sirven CSS ni JavaScript**:

```
$ curl -sSI https://cdn.www.gov.co/layout/v5/all.css
HTTP/2 200
content-type: text/html
content-length: 1908          <-- HTML de la aplicación BDC, no CSS
x-cache: Error from cloudfront
```

La base real del bundle v5 se obtiene del propio HTML de la Biblioteca Digital
de Componentes (`https://cdn.www.gov.co/v5/`, que referencia
`../layout-govco-v5/all.css`):

```
$ curl -sS -o /dev/null -w "%{http_code} %{content_type} %{size_download}\n" \
    https://cdn.www.gov.co/layout-govco-v5/all.css
200 text/css 266316

$ curl -sS -o /dev/null -w "%{http_code} %{content_type} %{size_download}\n" \
    https://cdn.www.gov.co/layout-govco-v5/script.js
200 text/javascript 111624
```

**Decisión.** Vendorizar el Kit completo desde el repositorio oficial
(`gitlab.com/govco/layout-govco`, rama `v5`) en `frontend/public/govco/`
— `all.css`, `script.js` y `assets/{fonts,icons,images}` — preservando la
estructura relativa que el CSS espera (`assets/fonts/...`, `assets/icons/...`).
La CDN queda configurable como alternativa, con la URL correcta.

**Consecuencias.** El sitio no depende de un tercero para renderizar su capa
visual (atributo de calidad «disponibilidad» y titularidad, art. 14 inc. 2 del
DL 2106/2019). Se incorporan ~7,8 MB de assets al repositorio (768 iconos SVG,
fuentes Nunito Sans y Verdana). El CSS del expediente (`docs/`) debe corregirse:
se anota en la sección 6.

**Evidencia.** `frontend/public/govco/` (266 316 B de `all.css`); los 21 tokens
`--govcolor-*` del CSS real coinciden exactamente con la tabla §2.2.1 de
`Sección 2 · Diseño.md`.

---

## ADR-0003 — Bootstrap 5.0.2 + tokens gov.co en lugar de Tailwind

**Estado:** Aceptada

**Contexto.** La guía de casa lista `tailwindcss` entre las dependencias del
frontend. Sin embargo, el criterio **CAG-33** es bloqueante: «El código debe
construirse sobre **Bootstrap 5.0.2** y los CSS variables `--govcolor-*`
declarados en `src/all.css`». La Resolución MinTIC 1519/2020 Anexo 2 impone el
uso del Kit.

**Decisión.** No se instala Tailwind. La capa visual es Bootstrap 5.0.2 + Kit UI
9.2 (`all.css`) + variables `--govcolor-*`, con una hoja propia mínima para
tematización por entidad. Los iconos usan la fuente `govco-font` y los 768 SVG
oficiales; se descarta FontAwesome.

**Consecuencias.** Se evita el conflicto entre el preflight de Tailwind y el
reset de Bootstrap, que alteraría el contraste y el espaciado validados por el
Kit. Toda utilidad de layout se expresa con clases de Bootstrap 5.

**Evidencia.** `all.css` declara `Bootstrap v5.0.2`; tabla §2.2.1 de la
documentación (21 tokens).

---

## ADR-0004 — Componentes gov.co como componentes Vue propios

**Estado:** Aceptada

**Contexto.** El Kit UI 9.2 define 24 componentes (8 transversales, 19 generales
y 4 de formulario) cuyo marcado y comportamiento son la base de la conformidad
WCAG y de los criterios CAG-01 a CAG-34.

**Decisión.** Cada componente se encapsula como componente Vue 3
(`<script setup lang="ts">`) que **reproduce el marcado oficial** y delega el
comportamiento en el `script.js` del Kit cuando existe, en lugar de
reimplementarlo. Se descartan `@tanstack/vue-table` y `@tanstack/vue-form` para
no duplicar los componentes de tablas y formularios del Kit. Se conservan
Pinia, Vue Router 4, TanStack Query, Zod, Axios y vue3-toastify para estado,
enrutado, datos de servidor y validación.

**Consecuencias.** Menor riesgo de regresión de accesibilidad y una única
fuente de verdad visual. El coste es una capa de envoltura por componente.

---

## ADR-0005 — Integraciones externas mediante puertos y adaptadores

**Estado:** Aceptada

**Contexto.** §5.4 del expediente enumera 14 integraciones obligatorias (gov.co
OIDC, PSE, firma electrónica, correo certificado, SMS, captcha, AGN,
interoperabilidad SCD). La mayoría figura como **(a confirmar)** y no existen
credenciales productivas disponibles en este entorno.

**Decisión.** Cada integración se define como una **interfaz** en
`app/Contracts/Integraciones/` con tres implementaciones: `live` (cliente real),
`sandbox` (entorno de pruebas del proveedor) y `mock` (determinista, para
desarrollo y pruebas). El driver activo se selecciona por configuración
(`config/sede.php` → `integraciones`). Ninguna clase de dominio conoce al
proveedor concreto.

**Consecuencias.** Los flujos completos son ejecutables y verificables hoy
(incluida la radicación, el pago con webhook idempotente y la notificación con
acuse). El paso a producción exige únicamente credenciales y el cambio de
driver, sin tocar el dominio. **Riesgo declarado:** los comportamientos del
proveedor real deben validarse durante la Fase 3.

---

## ADR-0006 — La entidad titular y sus datos institucionales

**Estado:** Aceptada

**Contexto.** **FUN-014** exige que el pie de página publique los datos
completos de la entidad (nombre, dirección, código postal, teléfono, línea
gratuita, línea anticorrupción, correo de atención y correo de notificaciones
judiciales), y **SEG-006** exige las cinco políticas obligatorias.

**Decisión.** La entidad titular es la **Alcaldía Distrital de Santa Marta**
(Distrito Turístico, Cultural e Histórico). Los datos se centralizan en
`backend/config/entidad.php`, obtenidos de las fuentes oficiales del dominio
`santamarta.gov.co`, y se exponen al frontend por `GET /api/v1/entidad`. Los
valores que requieren ratificación formal se listan en la clave
`datos_por_confirmar` y se señalan en la interfaz de administración.

**Evidencia.** `santamarta.gov.co` (pie de página y página de localización
física): NIT 891780009; Calle 14 No. 2-49, Palacio Municipal; línea de atención
(+57) 605 4351719; PBX (+57) 605 420 9600; línea gratuita 01-8000-955-532;
`atencionalciudadano@santamarta.gov.co`;
`notificacionesalcaldiadistrital@santamarta.gov.co`; horario L-V 8:00-12:00 y
14:00-18:00.

---

## ADR-0007 — Remapeo de puertos en el entorno de desarrollo

**Estado:** Aceptada

**Contexto.** Las convenciones canónicas de infraestructura fijan app `8000`,
nginx `80/443`, PostgreSQL `5432` y Redis `6379`. En la máquina de desarrollo el
puerto `8000` ya está ocupado por otro servicio.

**Decisión.** Los puertos **internos** de los contenedores permanecen intactos
(8000, 8080, 5432, 6379). En el host de desarrollo se publican nginx en
`8080/8443`, la API en `8001` y el servidor Vite en `5173`.

**Consecuencias.** Las convenciones de infraestructura se conservan en
producción. `compose.override.yaml` (solo desarrollo) contiene el remapeo.

---

## ADR-0008 — Omisión deliberada de Public-Key-Pins (HPKP)

**Estado:** Aceptada

**Contexto.** **SEG-012** reproduce el criterio del PDF oficial, que menciona
`Public-Key-Pins (HPKP)` entre las cabeceras a habilitar. HPKP fue **eliminada**
de Chrome (72, 2019) y Firefox por riesgo de denegación de servicio por
*pinning* hostil, y el propio expediente lo reconoce en §4.2.7 («Deprecada… la
práctica actual es omitirla»).

**Decisión.** No se envía `Public-Key-Pins`. Se habilitan `Content-Security-Policy`
(con nonce), `Strict-Transport-Security`, `X-Content-Type-Options`,
`X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` y `X-XSS-Protection: 0`,
más los flags `Secure`, `HttpOnly` y `SameSite` en las cookies.

**Consecuencias.** Desviación **documentada y justificada** del texto literal de
SEG-012, con evidencia de la práctica actual de OWASP. Debe registrarse en la
declaración de conformidad del acta de aceptación.

---

## ADR-0009 — CMS profesional con Filament 5 como superficie editorial

**Estado:** Descartada por el titular (2026-10-29). **No se usa Filament.**

> **Nota de corrección.** Este ADR figuraba como «Aceptada», pero Filament nunca se
> incorporó: no está en `backend/composer.json` ni hay código que lo use. El titular
> confirma que no se va a usar. La superficie de administración es el panel Vue
> (`panel/`) sobre la API REST, protegido con Sanctum y permisos de Spatie. El texto
> original se conserva abajo como registro histórico de lo que se propuso.
>
> **Queda abierto (decisión del titular, no se asume aquí):** el ADR prometía flujo
> editorial (borrador → revisión → publicado), versionado con restauración y
> redirecciones 301. Sin Filament, esas capacidades —que alimentan T-24— hay que
> construirlas en el panel o descartarlas. Los documentos de `docs/investigacion/`
> que citan este ADR describen el expediente tal como se investigó y no se reescriben.

**Contexto.** El requisito del proyecto es que la sede se administre con un
**CMS profesional**, no con pantallas hechas a medida. La guía de casa (regla
absoluta 2) exige backend API REST y frontend SPA desacoplado, y no menciona una
superficie editorial.

**Decisión.** Se incorpora **Filament 5** (panel `/admin`, en español) como CMS
profesional: motor de contenidos con tipos y campos, flujo editorial
(borrador → revisión → programado → publicado → archivado), versionado con
restauración, biblioteca de medios, taxonomías, constructor de menús, bloques,
metadatos SEO, gestor de redirecciones 301, roles y permisos (Spatie), registro
de auditoría y publicación programada. El **frontend público sigue siendo la SPA
Vue** y se alimenta exclusivamente por la API REST: el panel es una superficie
interna, no el sitio.

**Consecuencias.** La regla absoluta 2 se mantiene para el sitio público (el
ciudadano nunca recibe HTML de Livewire). El panel aporta Livewire y Blade como
dependencias del backend. Filament 5.9 requiere Laravel `^13.0` y Livewire
`^4.4`, ambos compatibles con el stack elegido.

**Evidencia.** `filament/support v5.9.0` → `illuminate/contracts ^11.28|^12.0|^13.0`,
`livewire/livewire ^4.4.2`, `php ^8.2`.

---

## ADR-0010 — Notificaciones en vivo por SSE en lugar de Reverb

**Estado:** Aceptada

**Contexto.** El catálogo de módulos de infraestructura contempla Reverb para
notificaciones en vivo. `laravel/reverb` no es instalable junto a Laravel 13:
sus versiones `v1.7.0–v1.12.0` exigen `guzzlehttp/psr7 ^2.6`, mientras Laravel
13 fija `guzzlehttp/psr7 3.1.0`.

**Decisión.** Las notificaciones en vivo del panel del ciudadano se sirven por
**Server-Sent Events** sobre la API (con *polling* de respaldo). Se reevalúa
Reverb cuando publique soporte para Laravel 13.

**Evidencia.** `composer require laravel/reverb` → conflicto de dependencias
reportado por Composer.

---

## ADR-0011 — El script global del Kit no se carga; Bootstrap aporta el comportamiento

**Estado:** Aceptada

**Contexto.** La `Sección 6` (§6.12.2, §6.12.6) indica incluir
`script.js` del Kit en todas las páginas. Ese archivo es un paquete de 111
funciones que se autoinicializa en `window.load` y llama a `addEventListener`
sobre el resultado de selectores como `.carrusel-govco` o
`.container-modal-govco`. En una página que no usa esos componentes el selector
devuelve `null` y el script lanza un error en **cada** carga.

Verificado en Chromium con Playwright sobre las seis vistas construidas, antes de
retirarlo:

```
Errores de consola:
  pageerror: Cannot read properties of null (reading 'addEventListener')
  pageerror: Cannot read properties of null (reading 'addEventListener')
  ... (uno por cada carga de página)
```

**Decisión.** No se carga `/govco/script.js` de forma global. El comportamiento
lo aporta Bootstrap 5.0.2 (menú desplegable, pestañas, modales) y los dos
componentes del Kit que sí se usan —barra de accesibilidad y «volver arriba»—
están implementados como componentes Vue (ADR-0004). Cuando se incorpore el
carrusel o los modales del Kit, su script se cargará bajo demanda en la vista que
los use.

**Consecuencias.** Cero errores de consola en las seis vistas verificadas. Se
evita que una auditoría de calidad o de accesibilidad registre errores de
JavaScript en todas las páginas.

**Evidencia.** `npm run test:shell` → «Errores de consola: ninguno».

---

## ADR-0012 — La barra de accesibilidad se implementa en Vue y no con el script oficial

**Estado:** Aceptada

**Contexto.** El script oficial de la barra de accesibilidad
(`src/transversal/barra-accesibilidad.js`) ajusta el tamaño de letra recorriendo
`document.querySelectorAll('body *')` y fijando `fontSize` **en línea** en cada
elemento. En una SPA eso tiene dos consecuencias: cualquier navegación reemplaza
nodos del DOM y el ajuste se pierde a mitad del recorrido del ciudadano, y el DOM
queda con un estilo en línea por elemento, lo que impide razonar sobre él y
dificulta las pruebas.

**Decisión.** Se conserva el **marcado y las clases oficiales** del Kit
(`barra-accesibilidad-govco`, botones `increase-font-size`, `decrease-font-size`
y `contrast`, clase `active` y `contrast-govco` sobre `body`), de modo que el
componente siga siendo el del Kit. El comportamiento lo gobierna un componente
Vue: la escala tipográfica se expone como variable CSS `--sede-escala` aplicada
al contenedor, y la preferencia se conserva en `localStorage`.

**Consecuencias.** El ajuste sobrevive a cualquier navegación y a cualquier
re-renderizado, no ensucia el DOM con estilos en línea y es verificable. El modo
de alto contraste se tematiza con los colores institucionales ya validados en
§2.2.1, porque el Kit solo estiliza `contrast-govco` para su página de ejemplo.

**Evidencia.** `npm run test:shell` comprueba los tres botones y el contraste
medido (21:1).

---

## ADR-0013 — Almacenamiento de objetos: S3 en lugar de una imagen concreta de MinIO

**Estado:** Aceptada

**Contexto.** La guía de infraestructura del proyecto y la documentación del
expediente proponen MinIO como almacenamiento de objetos. Al preparar la pila se
comprobó que su imagen oficial **ya no es descargable**:

```
$ docker manifest inspect minio/minio:latest
errors:
denied: requested access to the resource is denied
unauthorized: authentication required

$ docker manifest inspect quay.io/minio/minio:latest
NO disponible
```

Lo mismo ocurre con otras etiquetas publicadas anteriormente y con
`bitnami/minio`. El registro exige credenciales, de modo que una pila que
dependiera de esa imagen dejaría de construirse.

**Decisión.** El contrato con el almacenamiento es **S3**, no un producto. La
aplicación usa `league/flysystem-aws-s3-v3` y selecciona el proveedor por
configuración. Para la pila local se adopta **SeaweedFS** (licencia Apache-2.0),
que expone la misma API S3 y verifica el mismo camino de código. En producción la
entidad puede usar MinIO con sus propias credenciales, Ceph o el almacenamiento
de la nube estatal.

**Consecuencias.** La pila se construye sin depender de un registro con acceso
restringido. El código de la aplicación no cambia al cambiar de proveedor: solo
la configuración. La prueba de integración del almacenamiento debe ejecutarse
contra el proveedor real antes del despliegue, porque las implementaciones de S3
difieren en los detalles (URLs firmadas, bloqueo de objetos, cifrado en reposo).

**Evidencia.** `docker/s3/s3.json` define la identidad local; `docker/README.md`
documenta la operación; `compose.yaml` declara el servicio `s3` en la red de
datos.

---

## ADR-0014 — Nginx como único punto de entrada y la SPA servida desde disco

**Estado:** Aceptada

**Contexto.** La sede tiene tres superficies: la API REST, el panel de
administración y la SPA pública. Servir cada una desde un proceso distinto
obligaría a exponer varios orígenes, lo que contradice el art. 14 inc. 1 del
Decreto Ley 2106 de 2019 —una sola sede por autoridad— y repartiría las cabeceras
de seguridad entre varios servidores.

**Decisión.** Un único contenedor `nginx` es el punto de entrada. Sirve la SPA
compilada y los activos del Kit gov.co desde el sistema de archivos, y delega en
la aplicación las rutas `/api`, `/admin`, `/livewire` y `/storage`. Es el único
servicio que publica puertos al exterior.

**Consecuencias.** Un solo origen y un solo lugar donde se aplican las cabeceras
de SEG-012 y el límite de tasa de primera línea. La SPA se sirve sin tocar PHP,
lo que reduce la latencia de las páginas públicas y la carga de la aplicación.
Como contrapartida, cualquier cambio en la SPA exige reconstruir su imagen y
reiniciar nginx.

---

## ADR-0015 — Desviaciones de diseño declaradas frente a los criterios CAG

**Estado:** Aceptada

**Contexto.** La `Sección 2 · Diseño.md` fija 34 criterios de aceptación de
diseño (CAG-01 a CAG-34). La puerta `frontend/tests/conformidad-diseno.mjs` mide
sobre el navegador real la tipografía, la paleta, el contraste, el carrusel, la
rejilla en los seis breakpoints, el área activa táctil y los componentes del Kit.
Algunos criterios no admiten cumplimiento literal en esta sede y varios más no
aplican porque el componente no existe en el producto. Afirmar que se cumplen
sería falso; callarlos dejaría la matriz de trazabilidad mintiendo por omisión.

**Decisión.**

1. **CAG-06 — botón de cambio de idioma: omitido.** §2.3.1 describe ese botón
   como *(opcional)* dentro de la barra superior, y **FUN-008** exige que la sede
   esté íntegramente en castellano. Un conmutador que no conmuta ninguna lengua
   sería un control falso y anunciaría una capacidad inexistente (WCAG 4.1.2). La
   barra superior conserva el logo GOV.CO y la galería de aplicaciones.

2. **CAG-18 — «máximo 5 elementos visibles» en los desplegables: umbral
   reexpresado.** La sede usa el `<select>` nativo, que aporta por sí solo el
   teclado, el lector de pantalla y el comportamiento del sistema. Sustituirlo
   por un *combobox* a medida sin implementar el patrón ARIA completo sería un
   retroceso de accesibilidad a cambio de una regla de presentación. Las listas
   reales de la sede van de 2 a 11 elementos. El criterio queda acotado así: por
   encima de **12 elementos** debe usarse el desplegable con filtro de búsqueda
   del Kit, y la puerta lo verifica.

3. **CAG-19, CAG-21, CAG-22, CAG-24 y CAG-25 — no aplican.** La sede no usa
   campos de calendario, no abre modales, no emite notificaciones *toast*, no
   publica tablas ni usa acordeones. La puerta lo comprueba como ausencia
   declarada: si alguno se incorpora, la verificación falla y obliga a
   satisfacer su criterio.

   > **Corrección (auditoría, 2026-10-01).** Esta declaración **ha caducado en dos
   > de sus cinco puntos**, y se deja escrito en lugar de borrarlo porque una
   > desviación sólo vale mientras sea cierta:
   >
   > - **CAG-21 ya aplica.** `components/ModalAvisoSalida.vue` abre un modal para
   >   el aviso de salida a sitio externo, que RF-B1-071 exige. Cumple CAG-21
   >   (cierra con `Esc`, cierra pulsando fuera, uno a la vez) y añade trampa y
   >   devolución del foco, que el criterio no pedía pero RF-B3-017 sí.
   > - **CAG-24 ya aplica.** `pages/pqrsd.vue` publica la tabla de términos legales
   >   del CPACA. La tabla está en `pdrsd.vue:222` desde antes de esta corrección,
   >   así que la afirmación «no publica tablas» era falsa cuando se escribió.
   > - CAG-19, CAG-22 y CAG-25 siguen sin aplicar, pero **§2.5 del expediente los
   >   exige en Trámites, Detalle y Notificaciones**, páginas que aún no existen:
   >   cuando se construyan, estos «no aplica» caducan también y hay que
   >   implementar sus componentes. Es una contradicción entre este ADR y §2.5
   >   que conviene resolver antes de construir esas páginas.
   >
   > Además, la evidencia que este ADR cita —`frontend/tests/conformidad-diseno.mjs`
   > y `make trazabilidad`— **no existe en el repositorio**: ver el aviso de
   > `docs/trazabilidad.md` y la auditoría (§3.3, D-06).

4. **La superficie semántica verde del Kit: no se adopta.** El *toast*
   de éxito del propio Kit combina `--govcolor-green` (#158361) con la superficie
   `#CDE6DF` y rinde **3,61:1**, por debajo del 4,5:1 que exige WCAG 1.4.3. La
   sede no reproduce esa combinación: usa borde y color de texto sobre blanco,
   que rinden 4,78:1 (verde) y 7,89:1 (rojo, sobre `#EECDD2` sería 5,35:1 pero
   tampoco es un token declarado). El mismo motivo llevó a no usar ningún fondo
   tintado inventado.

5. **CAG-33 — «solo los 21 tokens»: se reexpresa lo que el Kit deja en
   literales.** El bundle del Kit escribe `#3366cc`, `#4b4b4b`, `#E5ECF8`,
   `#004884`, `#E6EFFD`, `#B5C7E9`, `#CDE6DF` y `#EECDD2` como valores literales.
   Los componentes que la sede instancia —galería de aplicaciones, carrusel,
   botones de la barra de accesibilidad— se reexpresan con los tokens; el resto
   del bundle no se toca (§6.12.5 regla 1). La puerta mide la paleta **efectiva**
   de las vistas, no la del archivo.

6. **Los títulos del pie son `h2` y `h3`, no los `h4` y `h5` del ejemplo del
   Kit.** El Kit estiliza el pie sobre `h4` (Cobalt 22 px) y `h5` (Cobalt 20 px),
   pero en seis vistas el contenido termina en `h1` o `h2`: el salto a `h4`
   rompería el orden de encabezados y la auditoría lo marcaría. El elemento sigue
   el orden del documento y la apariencia del Kit se aplica por clase
   (`.titulo-pie-sede`, `.subtitulo-pie-sede`).

7. **El logo de la autoridad es el logotipo tipográfico de la entidad, no el
   marcador del Kit.** El Kit dibuja `.govco-logo-entidad` con
   `content: url(assets/images/Logo-v2-MinTIC.png)`: es el logo del Ministerio
   TIC puesto como ejemplo. Publicarlo en la sede del Distrito sería mostrar el
   logotipo de otro organismo. Mientras el Distrito no entregue su archivo
   oficial, el pie y la cabecera usan el nombre de la entidad con el tratamiento
   de marca del Kit. **Pendiente:** incorporar el logo oficial de la Alcaldía.

**Consecuencias.** La matriz de trazabilidad deja de listar criterios «pendientes»
que nunca se van a implementar y pasa a distinguir tres estados reales:
satisfecho, no aplica y desviación declarada. Cualquier cambio futuro que
incorpore un componente no aplicado rompe la puerta de conformidad, que es
exactamente la señal que se busca.

**Evidencia.** `frontend/tests/conformidad-diseno.mjs` — más de cincuenta
verificaciones, cada una con su criterio citado, entre ellas «La sede no abre
modales: CAG-21 no aplica», «La sede declara una sola lengua y no ofrece un
conmutador de idioma falso (CAG-06)» y «Ninguna lista nativa supera los 12
elementos que este ADR fija como umbral (CAG-18)». La matriz de trazabilidad
lista los 34 criterios de diseño con evidencia: `make trazabilidad`.

---

## ADR-0016 — Alcance de idioma: castellano, con la ruta de lenguas étnicas declarada

**Estado:** Aceptada

**Contexto.** La sede se publica en castellano y no ofrece conmutador de idioma.
Esa decisión estaba tomada **en el código** —`BarraSuperior.vue` explica por qué
no dibuja el botón que el Kit sí trae— pero no estaba escrita en ninguna parte, y
esa ausencia dejaba tres cosas colgando:

1. **CAG-06** («si la sede ofrece un conmutador de idioma, tiene que funcionar»)
   se daba por omitido sin que ningún documento lo declarara.
2. **FUN-010** y la GUIA Maestra piden «enlaces de traducción» en la barra
   superior, así que el expediente se contradecía consigo mismo (contradicción
   **C-08**, sin resolver hasta ahora).
3. **RN-TX-D05** (fallback al castellano marcando que es el texto original) y
   **RNF-TX-D02** (soporte de traducción, marcado como *Could* y diferido) existen
   en el corpus como requisitos diferidos, y un requisito diferido sin decisión
   escrita es un requisito que vuelve cada seis meses.

El marco que hay que respetar: el artículo 10 de la Constitución y la Ley 1381 de
2010 reconocen las lenguas nativas y piden garantizar su uso; el Decreto 1078 de
2015 (gobierno digital) y la Resolución 1519 de 2020 hablan de accesibilidad y
usabilidad, no de obligar a traducir el contenido legal. Y una traducción
automática de un término legal con apariencia oficial es **peor que no
ofrecerla**: crea obligaciones donde no las hay.

**Decisión.**

1. **La sede se publica en castellano**, declarado con `lang="es-CO"` en el
   documento. No se ofrece conmutador de idioma.
2. **No se maqueta para un solo idioma de forma irreversible.** Las cadenas
   visibles viven en los componentes y en `config/sitemap.ts`, no incrustadas en
   plantillas generadas ni duplicadas por idioma, de modo que incorporar un
   segundo idioma es añadir un catálogo de mensajes y una ruta de entrada, no
   reescribir el sitio.
3. **La incorporación de una lengua étnica requiere tres condiciones**, y no
   antes: traducción hecha por traductores reconocidos con revisión de la
   comunidad hablante; una persona responsable del contenido en esa lengua; y
   contenido real que traducir. La sede **no** traducirá automáticamente
   contenido legal ni de trámites.
4. **Cuando exista un segundo idioma, el fallback es el de RN-TX-D05**: si falta
   la traducción de un contenido, se muestra el castellano **marcado como texto
   original** en esa misma página, nunca una página vacía ni una mezcla sin
   avisar.
5. **FUN-010 queda sustituido por esta decisión.** El expediente debe corregir su
   enunciado: pedir «enlaces de traducción» en la barra superior de una sede que
   declara una sola lengua es pedir un enlace que no lleva a ninguna parte, que
   es exactamente el defecto que CAG-06 prohíbe.

**Consecuencias.** C-08 queda resuelta en la dirección que el propio corpus
recomendaba (la decisión sustituye a FUN-010 y a CAG-06, no convive con ellos).
Se retira la ambigüedad sobre RNF-TX-D02: se acepta como *Could* diferido, con la
ruta de entrada definida en el punto 3. El coste lo asume quien traduzca, y es el
coste correcto: una sede de una autoridad distrital no puede publicar en modo
experimental en la lengua de una comunidad sin hablantes que lo revisen.

**Evidencia.** `sitio/nuxt.config.ts` (`htmlAttrs.lang = 'es-CO'`),
`sitio/app/components/govco/BarraSuperior.vue` (por qué no hay botón),
`sitio/app/config/sitemap.ts` (rótulos en un solo sitio). La contradicción C-08 de
`auditoria-sede.md` §6 apunta aquí.

---

## ADR-0017 — Búsqueda de la sede con PostgreSQL (`pg_trgm`)

**Estado:** Aceptada (entrega 2 de T-22, 2026-10-29): el umbral se calibró con un banco medido; ver `docs/busqueda.md` §2.1 y sus límites declarados.

**Contexto.** La sede necesita sugerencias mientras se escribe, tolerancia a erratas y
resultados por pertinencia (RF-B1-005/006, RF-B2-035/036). Hoy busca con
`busqueda LIKE '%q%'` sobre texto sin tildes: acierta el texto exacto y nada más.
**Medido** con el catálogo real: 0 de 10 consultas con errata. El catálogo tiene 124
trámites y 5 políticas.

**Decisión.** Mantener la búsqueda dentro de PostgreSQL: extensión `pg_trgm`, índices GIN
sobre columnas de texto ya normalizado (`busqueda`, `busqueda_titulo`) y `word_similarity`
con el umbral fijado por transacción. No se instala `unaccent` y no se añade un servicio
de búsqueda.

**Alternativas.** (a) Meilisearch / Elasticsearch: tolerancia y ranking a medida, pero otra
pieza que desplegar, parchear y mantener sincronizada, para unos 130 documentos.
(b) Búsqueda de texto completo de PostgreSQL (`tsvector`) sola: stemming en español, pero no
tolera erratas; puede sumarse después para el ranking. (c) `unaccent()` en la consulta: está
declarada `STABLE`, no `IMMUTABLE`, y no se indexa sin envolverla.

**Consecuencias.** Una extensión más, de confianza: la crea el dueño de la base, sin
superusuario. El texto buscable es un dato derivado que mantienen los modelos; cambiar la
normalización exige reindexar (`busqueda:reindexar`). El umbral (0,45) y la cobertura por palabra
(0,40: cada palabra de ≥ 4 letras de la consulta debe aparecer en el contenido) viven en
`config/busqueda.php`, la fórmula de orden en el repositorio, y se prueban con bancos de
consultas versionados: 30 con errata, 12 negativas y 10 de validación, más un banco generado por
reglas (330 + 300) que corrige el optimismo de los otros (≈ 90 % de acierto, no 100 %). Un falso positivo
conocido queda documentado, no oculto. Si el contenido crece órdenes de magnitud, la
decisión se revisa con el p95 medido (AC-22.6), no antes.

**Evidencia.** `docs/busqueda.md` §2 y §2.1 (mediciones y calibración), `BancoDeErratasTest`,
`BusquedaApiTest`, `IndicesDeBusquedaTest`.

---

## ADR-0018 — El render en servidor consulta la API por un canal interno, con la IP del visitante

**Estado:** Aceptada (T-22, 2026-10-30). Tres reservas que tuvo, todas cerradas el mismo día en
staging: (1) el primer despliegue falló (ver «Incidente» abajo); quedó corregido en #404 y redesplegado
en verde con el `compose.yaml` nuevo (#408). (2) La IP que recibe el render no se había leído en un
registro del servidor: **HECHO**, tres cargas reales de `/tramites` desde un cliente externo, y en las
tres la llamada de render a `/api/v1/tramites` quedó registrada por nginx con la misma IP que la página
(3 de 3, ninguna interna). (3) La medición del cupo se había hecho una sola vez y antes de ese
redespliegue: **HECHO**, repetida con el entorno ya renderizado en el servidor (`docs/busqueda.md`
§2.5). Con la ráfaga de A (31 cargas correctas y el resto con el aviso de error del catálogo, hasta
que la ventana del minuto se desplazó) B cargó 44 páginas correctas en la misma ventana, sin aviso de
error, y una petición que falló al conectar (código 000) entre dos correctas. Como el límite lo aplica
Laravel con un cubo por IP, que B quedara libre mientras A estaba limitado es lectura del lado de la API.
**Límites que quedan:** son dos clientes y dos ejecuciones, no una prueba de carga; el cliente B sale
por el proxy de mi entorno, cuya IP de salida no controlo.

**Contexto.** El sitio renderiza en servidor y pide datos a la API. Se le dio la URL pública del
dominio; la petición sale a Internet, vuelve por Cloudflare y la API ve la dirección del servidor del
sitio, no la del visitante. **HECHO (staging, dos clientes):** el error de un cliente apareció en el
mismo segundo en que el otro cruzaba el umbral de peticiones. Todos los visitantes comparten un solo
cupo, y el tráfico normal basta para agotarlo.

**Decisión.** El sitio ofrece su propia ruta `/api/v1` (`sitio/server/routes/api/v1/[...path].ts`),
sólo para GET y HEAD, que reenvía a `http://nginx:8080` por la red de Docker añadiendo
`X-Sede-Cliente-Ip` con la IP que nginx ya restauró para el visitante (`X-Real-IP`). nginx expone un
segundo servidor en el 8080 (`conf.d/interno.conf`) que, sólo ahí, toma esa cabecera como dirección del
cliente. La URL pública del sitio vuelve a ser relativa (`NUXT_PUBLIC_API_URL=/api/v1`) y la interna
es otra variable (`NUXT_API_INTERNA`).

**Alternativas.** (B) Exención por secreto compartido: un secreto más que rotar y un atajo al límite.
(C) Caché `swr` en el sitio: no ayuda a búsquedas distintas por visitante. (D) Que el navegador pida
los resultados: pierde el resultado sin JavaScript. Detalle en `docs/busqueda.md` §2.5.

**Consecuencias.**
- **Frontera de confianza nueva.** `interno.conf` acepta la cabecera de cualquier origen
  (`set_real_ip_from 0.0.0.0/0`). Es seguro **sólo** mientras el 8080 no se publique. Una guarda de CI
  («El canal interno del sitio no se publica») lee la pila ya resuelta y falla si algún servicio
  publica el 8080, si la confianza amplia aparece fuera de `interno.conf`, o si el punto de entrada
  público deja de vaciar la cabecera.
- **Fallo seguro.** Si la cabecera falta o no es una IP, nginx conserva la del servidor del sitio:
  se comparte cupo (el defecto anterior), nunca se falsea una identidad. El sitio valida la IP antes de
  enviarla y sobrescribe siempre cualquier valor entrante.
- **El anfitrión y el esquema.** El `fetch` de Node ignora un `Host` que se le pida cambiar (medido), así
  que nginx lo reconstruye desde `X-Forwarded-Host` (con forma de nombre de anfitrión) y fija
  `https`/443 para la aplicación (`$esquema_publico`, `$puerto_publico`). Sin esto la API habría
  generado enlaces absolutos a `nginx:8080`.
- **Quien no tiene visitante** (por ejemplo `sitemap.xml`, que pide con `$fetch` simple) llega sin
  cabecera y comparte el cupo del servidor. Es poco tráfico y está documentado.
- **El registro de nginx** del 8080 muestra ya la IP del visitante, con la misma regla de ocultar la
  consulta de búsqueda que el resto (`$uri_registrable`).
- Una dependencia de despliegue más: `NUXT_API_INTERNA`. Si falta, la ruta responde 503 y el sitio
  muestra sus estados de error.
- **Incidente del primer despliegue (staging, 2026-10-30, HECHO).** Con `NUXT_API_INTERNA` puesto, el
  despliegue dejó el dominio entero en 521. Causa: la comprobación de salud del sitio pedía `/`, que
  consulta la API por `nginx:8080`; nginx espera a que el sitio esté sano y Compose recrea nginx ANTES de
  arrancar el sitio, así que la API interna no existía, la conexión se colgó, la comprobación se agotó a
  los 5 s y nginx no arrancó nunca. Pasaría en cada despliegue. Lo que lo ocultó: la prueba local con
  una API falsa y con un nombre que no resuelve (falla rápido) no reproduce un contenedor «Created»
  (cuelga). Corrección: la salud pide `/robots.txt` (no usa la API) con `-m 4`, y una guarda de CI la
  exige. **Coste aceptado:** la salud ya no prueba que las páginas se rendericen; eso lo cubren las
  pruebas de navegador del despliegue.
- **El entorno ya viaja con el despliegue de CI (ADR-0019).** Al desplegar este canal, `plantilla.env` y
  `compose.yaml` se escribían a mano con `deploy/publicar-entorno.sh` y un cambio no tenía efecto hasta
  repetirlo; así se perdió tiempo en el incidente. Desde ADR-0019 viajan dentro de la imagen y los
  renderiza el servidor en cada despliegue.

**Evidencia.** `docs/busqueda.md` §2.5; `sitio/tests/canal-interno.test.ts` (31 casos);
`docker/nginx/conf.d/interno.conf`; guarda en `.github/workflows/ci.yml`.

---

## ADR-0019 — El entorno del despliegue viaja con la versión y se renderiza en el servidor

**Estado:** Aceptada (2026-10-30). Implementada y probada en seco (ver «Evidencia»); **el primer
despliegue con ella todavía no ha ocurrido**, y exige instalar una vez el guion nuevo y el archivo
de secretos en el servidor.

**Contexto.** `.env` y `compose.yaml` los escribía en el servidor `deploy/publicar-entorno.sh`,
ejecutado **a mano** desde la máquina de operación. La canalización sólo puede ejecutar
`desplegar.sh <entorno> <versión>`, porque la llave de despliegue es un comando forzado. Tres
consecuencias, las tres medidas:

1. **Un cambio de configuración no tenía efecto** hasta acordarse de publicar el entorno, y el
   orden importaba. El 2026-10-30 la canalización desplegó la imagen nueva con el `compose.yaml`
   viejo y dejó el dominio entero en 521 (ADR-0018, «Incidente»).
2. **Volver atrás devolvía el código pero no su configuración.** La etiqueta de cada versión es la
   confirmación, así que el código es reproducible; el entorno era el último que alguien publicó.
3. **El entorno no era auditable por versión:** no había forma de saber con qué configuración corrió
   una versión dada.

**Decisión.** El entorno se parte en tres por **quién debe poder cambiarlo**:

| Pieza | Dónde vive | Cómo llega al servidor |
|---|---|---|
| Secretos | `/etc/sede/<entorno>.secretos.env`, `root`, 600 | Se instalan una vez con `publicar-entorno.sh`; sólo se vuelven a tocar al rotar un secreto. **Nunca viajan.** |
| Plantilla y valores no secretos | `deploy/plantilla.env`, `deploy/valores-<entorno>.env` | Dentro de la imagen de la aplicación (`/opt/sede-entorno/`), atados a la etiqueta de la versión |
| El guion que los junta | `/usr/local/bin/desplegar.sh` | A mano, deliberadamente (ver abajo) |

En cada despliegue, `desplegar.sh` extrae la configuración de la imagen de esa versión, la renderiza
con los secretos del servidor, valida y sólo entonces sustituye los archivos.

**Reparto de confianza, que es lo que hace esto seguro.**
- **Los secretos no se mueven.** No están en este repositorio —que es público—, no están en GitHub
  Actions y no entran en ninguna imagen. Es la propiedad más fuerte del diseño, y la razón por la
  que se descartó la alternativa cómoda (pasar el `.env` renderizado desde GitHub Secrets): habría
  puesto la clave de la aplicación, la de la base y la del super-admin en un tercero.
  **Corrección 2026-11-28:** los entornos `staging` y `production` de GitHub sí guardan 8 copias por entorno
  (`APP_KEY`, `DB_PASSWORD`, `REDIS_PASSWORD`, `S3_*`, `BACKUP_PASSPHRASE`, `SEDE_PAGOS_SECRETO`,
  `SEDE_CORREO_CERTIFICADO_SECRETO`), creadas el 2026-09-29/30 y nunca actualizadas. Ningún flujo de ninguna rama
  las lee, ni las leyó en toda la historia (lo vigila `deploy/pruebas/guarda-secretos-workflows.sh`). Solo las sube
  `deploy/rotar-secretos.py` con `--github` o `--empujar`. Retirarlas es una decisión pendiente (D9).
- **Lo que llega en la imagen es DATOS, no código.** La plantilla y los valores se interpretan con un
  analizador estricto (`CLAVE=valor`, valor literal) y **nunca** con `source`. Si se ejecutaran, quien
  pudiera empujar al registro ejecutaría órdenes como `root` en el servidor en el siguiente
  despliegue. Por el mismo motivo la sustitución es propia y no `envsubst`: `envsubst` expandiría
  cualquier variable del entorno del proceso que apareciera en la plantilla, y además obligaría a
  añadir `gettext` como dependencia del despliegue.
- **El guion del servidor es el ancla y no se autoactualiza.** Extraerlo de la imagen como el resto
  sería más cómodo y sería una escalada de privilegio. Por eso lleva escritos el registro de
  confianza, el nombre de la aplicación y la lista de nombres de secretos: **un archivo que viaja en
  una imagen no puede fijar un secreto ni redirigir de dónde se traen las imágenes**, y el guion
  rechaza el que lo intente.
- **Contrato explícito.** Los valores declaran `CONTRATO_ENTORNO` y el guion sólo acepta el que
  entiende: una imagen con un entorno de forma nueva detiene el despliegue con un mensaje que pide
  actualizar el guion, en lugar de renderizar a medias algo que nadie revisó.
- **Fallo cerrado.** Se renderiza en una carpeta temporal que sólo `root` puede leer, con la máscara
  cerrada; se comprueban dueño y permisos del archivo de secretos, los secretos obligatorios no
  vacíos, que toda variable de la plantilla tenga proveedor, que no quede ningún marcador y que la
  pila resuelva. Sólo entonces se intercambian los archivos con `mv` —un cambio de nombre, atómico—
  guardando `.env.anterior` y `compose.yaml.anterior`. En los trece caminos de fallo probados, el
  `.env` que ya estaba quedó intacto.

**Consecuencias.**
- La configuración pasa a ser inmutable y direccionable por versión, igual que el código, y **volver
  atrás devuelve también la configuración anterior** (`volver_atras` restaura los archivos guardados).
- Un cambio en la plantilla o en los valores se despliega como cualquier otro cambio: solicitud de
  incorporación, revisión, canalización. El dominio de producción, cuando se decida, es una línea en
  `deploy/valores-produccion.env`, no una sesión en el servidor.
- `publicar-entorno.sh` cambia de trabajo: ahora instala los secretos. Sigue publicando `.env` y
  `compose.yaml` como arranque, para la primera vez y para poder volver a una versión anterior a este
  mecanismo.
- **Dos pasos manuales quedan, y son deliberados:** instalar el guion del servidor cuando cambie el
  contrato, y el certificado del origen (F0.11), que lo emite `droplet/certificado.sh` en el servidor.
- Dos puertas nuevas en la canalización: `deploy/pruebas/guarda-entorno.sh` (las piezas encajan) y
  `deploy/pruebas/prueba-render-entorno.sh` (el renderizador real).

**Riesgos residuales, declarados.**
- **La imagen se identifica por su etiqueta**, que es la confirmación, no por su digestión. Quien
  tuviera permiso de escritura en el registro podría reemplazar el contenido de una etiqueta. Fijar
  por digestión exigiría que la canalización se la pasara al guion, y la llave de despliegue sólo
  admite dos argumentos. Mitigación actual: el guion no acepta de la imagen ni el registro ni los
  secretos, así que el daño queda acotado a los valores no secretos.
- **El primer despliegue con este mecanismo no ha ocurrido.** Lo probado es el renderizado y los
  caminos de fallo, con un sustituto de `docker` y sin PHP ni el contenedor real.
- Si una versión anterior a este cambio se despliega, su imagen no trae entorno: el guion lo dice en
  voz alta y sigue con el que haya en el servidor, que es el comportamiento de antes.

**Alternativas descartadas.** (a) *Dejarlo manual y documentado*: coste cero y el fallo se repite; la
regla ya estaba escrita cuando ocurrió el 521. (b) *El `.env` renderizado desde GitHub Secrets*: lo
más cómodo, y pone todos los secretos de la sede en un tercero, además de exigir ampliar lo que puede
hacer la llave de despliegue. (c) *Un gestor de secretos* (Vault y similares): es la respuesta
correcta a otra escala; para un servidor y dos entornos añade una pieza crítica más que operar y
parchear, y el ADR-0001 ya fija ese criterio.

**Evidencia.** `deploy/pruebas/prueba-render-entorno.sh` (27 comprobaciones del renderizador real,
extraído del guion del servidor, incluida la equivalencia con la sustitución anterior);
`deploy/pruebas/guarda-entorno.sh`; trece caminos de fallo ejercitados con un sustituto de `docker`
(permisos y dueño del archivo de secretos, secreto obligatorio ausente y vacío, imagen que intenta
fijar un secreto, contrato desconocido, registro distinto, variable sin proveedor, línea que no es
`CLAVE=valor`, pila que no resuelve, imagen sin entorno, producción sin dominio), con el `.env`
anterior intacto en todos.


---

## ADR-0020 — `/sitemap.xml` y `/robots.txt` quedan fuera del contrato de la API

**Estado:** Aceptada (decisión del titular, 2026-11-10: opción A)

**Contexto.** `contract/openapi.yaml` declara `servers: /api/v1`, y `DerivaDelContratoTest` exige una
ruta Laravel para toda operación marcada `x-status: implemented`. El mapa del sitio lo sirve Nuxt en la
raíz del dominio (`/sitemap.xml`), no Laravel bajo `/api/v1`. Mientras la operación figuró como
`pending` el contrato afirmaba que algo ya construido estaba pendiente; marcarla `implemented` habría
roto la puerta de deriva por una ruta que, por diseño, no existe en la API.

**Decisión.** `/sitemap.xml` sale del contrato de la API. El protocolo sitemaps.org y el `robots.txt`
(RFC 9309) son especificaciones de rastreo, no parte de la API REST, y OpenAPI describe la API.
RF-01-010 se traza y se verifica por sus propias pruebas: `sitio/tests/sitemap-xml.test.ts` y
`sitio/tests/sitemap.mjs` (mapa), `sitio/tests/robots-txt.test.ts` y `sitio/tests/robots.mjs`
(declaración en `robots.txt`).

**Alternativas descartadas.** (B) *Un estado nuevo `served-by-site`*: no exigía cambios de código
(el test de deriva solo trata `implemented` de forma especial y el generador copia el valor), pero
mantiene en el contrato de la API algo que no es de la API. (C) *Dejarlo `pending`*: el contrato
seguiría diciendo algo falso.

**Consecuencias.** Los tipos generados (`sitio/types/openapi.d.ts`, `panel/src/types/openapi.d.ts`;
no se versionan, se generan en CI y con `make tipos`) ya no incluyen `obtenerSitemap`. La fila `/sitemap.xml` desaparece de la tabla de operaciones de
`docs/trazabilidad.md`; RF-01-010 no pertenece a las familias que esa matriz mide (CAG, FUN, SEG, RT,
O, ACC), así que su trazabilidad vive ahora en las pruebas nombradas arriba y en
`entidad-transparencia/entidad-transp/02-requisitos/criterios-aceptacion-fuente-de-verdad.md`.

**Evidencia.** `redocly lint` del contrato: 0 errores y 24 avisos (eran 25 antes de retirar la
operación); tipos regenerados con `make tipos` sin la operación; matriz de trazabilidad regenerada
(37 operaciones, antes 38); la prueba de deriva se ejecuta en CI. Contexto de la decisión: benchmark de Bogotá,
Medellín y Cali (Project «sede», `claude/sitemap-benchmark-3-ciudades-y-contrato-2026-11-10.md`).

---

## ADR-0021 — Las secciones publicadas del sitio también salen en el desplegable del buscador

**Estado:** Aceptada (decisión del titular, 2026-11-10: «Desplegable y /buscar»). Enmienda la D-I10 de
`docs/busqueda-interaccion.md`.

**Contexto.** La D-I10 dejaba las secciones de la sede (PQRSD, Normativa…) solo en `/buscar`. El criterio
corregido CA-01-009 pide que «transparencia» devuelva la página homónima y que la tolerancia ortográfica
valga al escribir; la API solo indexa trámites y políticas, y por similitud de trigramas «transparencia»
devolvía «Duplicado licencia de tránsito…» (HECHO, medido en staging). Además, el mensaje de «sin
resultados» aparecía dos veces. Una revisión de Bogotá, Medellín y Montería (2026-11-10) no halló
sugerencias ni tolerancia a erratas en ninguna, con limitaciones: la búsqueda de Montería quedó tras una
comprobación anti-bots que no se resuelve; la decisión se apoya en RF-01-009, no en lo que hacen los pares.

**Decisión.** (1) Las secciones salen del propio sitio (`config/sitemap.ts`, fuente única), calzadas en el
cliente por `seccionesBusqueda.ts`: palabras completas, a medias o a una letra de distancia. (2) Van delante
de lo de la API en el desplegable (hasta 3; total 6) y como grupo en `/buscar`. (3) **Solo las páginas que
publican contenido**; las «en preparación» no se ofrecen (mismo criterio que el `sitemap.xml`). (4) «Sin
resultados» dice una vez el mensaje y ofrece enlaces a las secciones principales publicadas.

**Alternativas descartadas.** Indexar las páginas en la API (más peso en el servidor y en el límite de 120/min,
para páginas que cambian con el código y no con los datos); ofrecer también las páginas «en preparación»
(llevan a una página sin contenido); bajar el umbral de trigramas de la API (afectaría los bancos de
calibración).

**Consecuencias.** Sin peticiones nuevas. Cuando `PUBLICADAS.transparencia` pase a `true`, `/transparencia`
entra sola al buscador; mientras tanto **no** aparece (CA-01-009, escenario «Cobertura del índice», queda
cubierto por la prueba con un índice de juguete y por la invariante sobre la configuración real). Queda
vigente el falso positivo de la API «transparencia» → «licencia de tránsito», que no se corrige aquí.

**Evidencia.** `sitio/tests/secciones-busqueda.test.ts` (25), `sitio/tests/sugerencias-secciones.test.ts`
(18) y `sitio/tests/buscador-sugerencias.test.ts`; aceptación en navegador `sitio/tests/busqueda.mjs` (TC-BUS-37).
