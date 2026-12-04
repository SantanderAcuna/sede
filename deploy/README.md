# Despliegue

Cómo se publica la Sede en el servidor y qué hay que hacer a mano.

## Las piezas

| Archivo | Dónde termina | Para qué |
|---|---|---|
| `droplet/preparar.sh` | Se ejecuta **en** el servidor, una vez | Prepara la máquina: docker, cortafuegos, fail2ban, la cuenta de despliegue y su llave restringida |
| `droplet/certificado.sh` | En el servidor | Emite y renueva el certificado del origen |
| `droplet/certificado-bd.sh` | En el servidor | Emite y renueva el certificado TLS de la base de datos (producción) |
| `droplet/despliegue-remoto.sh` | **`/usr/local/bin/desplegar.sh`** | Despliega una versión, **renderiza su entorno** y vuelve atrás si algo falla |
| `publicar-entorno.sh` | Se ejecuta desde tu máquina | Instala los **secretos** en `/etc/sede/<entorno>.secretos.env` y publica el arranque de `/opt/sede/<entorno>/` |
| `plantilla.env` | Dentro de la imagen de la app | La plantilla con la que se renderiza cada `.env`, en el servidor |
| `valores-<entorno>.env` | Dentro de la imagen de la app | Los valores **no secretos** de cada entorno (dominio, base, integraciones) |
| `secretos-requeridos.txt` | — | Los **nombres** de los secretos (ni un valor): la canalización comprueba con ella que nada falte y que ningún secreto viaje en la imagen |
| `pruebas/guarda-entorno.sh` | Canalización | Que las cuatro piezas del entorno encajen |
| `pruebas/prueba-render-entorno.sh` | Canalización | El renderizador real del servidor, con sus caminos de fallo |

La canalización (`.github/workflows/despliegue.yml`) sólo puede ejecutar **un**
comando en el servidor: `desplegar.sh <entorno> <versión>`. La llave de
despliegue está restringida a eso (`command="sudo -n /usr/local/bin/desplegar.sh"`
en `authorized_keys`), así que no puede copiar archivos ni ejecutar nada más. La
cuenta de despliegue **no** pertenece al grupo `docker`: el guion corre con `sudo`
(regla en `/etc/sudoers.d/20-deploy`, que conserva `SSH_ORIGINAL_COMMAND`).

## El orden, la primera vez

```bash
# 1. Preparar el servidor (una vez). `preparar.sh` instala también el guion de
#    despliegue desde el repositorio, así que se copian los dos juntos. Para
#    instalar la llave de la canalización, pasa LLAVE_DESPLIEGUE=<ruta pública>.
scp deploy/droplet/preparar.sh deploy/droplet/despliegue-remoto.sh ops@<servidor>:/tmp/
ssh -t ops@<servidor> 'sudo bash /tmp/preparar.sh'

# 2. Actualizar SOLO el guion de despliegue más adelante (ver la trampa, más abajo).
scp deploy/droplet/despliegue-remoto.sh ops@<servidor>:/tmp/
ssh ops@<servidor> 'sudo install -m 755 -o root -g root /tmp/despliegue-remoto.sh /usr/local/bin/desplegar.sh'

# 3. Publicar el entorno: instala los SECRETOS en el servidor y deja el arranque de
#    /opt/sede/<entorno>. Exige los valores en `.accesos.local.env`, que no se versiona.
#    Desde el ADR-0019 esto NO hay que repetirlo al cambiar una variable: sólo al
#    rotar un secreto.
./deploy/publicar-entorno.sh staging

# 4. Certificado.
scp deploy/droplet/certificado.sh ops@<servidor>:/tmp/ && ssh ops@<servidor> 'sudo bash /tmp/certificado.sh'

# 4b. Certificado de la BASE DE DATOS (sólo en entornos con POSTGRES_SSL=on: producción).
#     Es otro certificado que el de nginx: cifra el tramo aplicación → PostgreSQL, por la red
#     interna, y no pasa por Cloudflare. Sin él la base no arranca (a propósito). `--programar`
#     deja el temporizador semanal que lo renueva 60 días antes de caducar.
scp deploy/droplet/certificado-bd.sh ops@<servidor>:/tmp/ && ssh -t ops@<servidor> 'sudo bash /tmp/certificado-bd.sh produccion --programar'

# 5. Sembrar. Lo hace el despliegue solo desde que se añadió el paso, pero en un
#    entorno que ya existía hay que hacerlo una vez a mano (ver más abajo).
```

## El entorno: qué viaja solo y qué hay que instalar a mano

Desde el ADR-0019 el entorno se parte en tres, según quién deba poder cambiarlo:

| Pieza | Dónde vive | Cómo llega |
|---|---|---|
| **Secretos** | `/etc/sede/<entorno>.secretos.env` (root, 600) | `./deploy/publicar-entorno.sh <entorno>`, una vez y al rotar un secreto |
| **Plantilla y valores** | `deploy/plantilla.env`, `deploy/valores-<entorno>.env` | **Solos**, dentro de la imagen de cada versión |
| **El guion que los junta** | `/usr/local/bin/desplegar.sh` | A mano, sólo al cambiar `CONTRATO_ENTORNO` |

Lo que eso significa en el día a día:

- **Cambiar una variable del entorno ya no exige tocar el servidor.** Se edita
  `deploy/plantilla.env` o `deploy/valores-<entorno>.env`, se incorpora y se despliega. El guion del
  servidor renderiza el `.env` de esa versión con los secretos que viven allí.
- **Volver atrás devuelve también la configuración** de la versión anterior.
- **Un secreto nuevo** se añade a `deploy/secretos-requeridos.txt` (sólo el NOMBRE), al guion del
  servidor y a `.accesos.local.env`; después se publica el entorno y se instala el guion. La puerta
  `deploy/pruebas/guarda-entorno.sh` falla si las listas no coinciden.
- **El dominio de producción**, cuando se decida, son dos líneas en
  `deploy/valores-produccion.env`. Mientras no estén, un despliegue a producción se detiene antes de
  tocar un contenedor y dice qué falta.
- **Por qué el guion no se autoactualiza:** si se extrajera de la imagen como el resto, quien pudiera
  empujar al registro ejecutaría código como `root` en el servidor. Es el ancla de confianza y se
  instala deliberadamente:

  ```bash
  scp deploy/droplet/despliegue-remoto.sh ops@<servidor>:/tmp/
  ssh ops@<servidor> 'sudo install -m 755 -o root -g root /tmp/despliegue-remoto.sh /usr/local/bin/desplegar.sh'
  ```

- **Cuidado al cambiar de rama antes de publicar.** `publicar-entorno.sh` renderiza TU copia local.
  Y si `git checkout` va a una rama que todavía versiona un archivo que en la rama actual está
  ignorado, git lo sobrescribe sin avisar.

## La trampa: el guion vive en dos sitios

`despliegue-remoto.sh` está en el repositorio **y** instalado como
`/usr/local/bin/desplegar.sh` en el servidor. La canalización ejecuta el del
servidor.

> **Cambiar el del repositorio no cambia el del servidor.** Si modificas el
> guion y no lo reinstalas, el despliegue sigue corriendo la versión vieja y
> nada lo dice.

Después de tocar `deploy/droplet/despliegue-remoto.sh`:

```bash
scp deploy/droplet/despliegue-remoto.sh ops@<servidor>:/tmp/
ssh ops@<servidor> 'sudo bash -n /tmp/despliegue-remoto.sh &&
                    sudo install -m 755 -o root -g root /tmp/despliegue-remoto.sh /usr/local/bin/desplegar.sh'
```

El `bash -n` valida la sintaxis **antes** de sustituir el guion que despliega: un
guion roto en `/usr/local/bin` deja el servidor sin poder desplegar.

**Ya no depende de que te acuerdes.** La huella SHA-256 del guion
(`deploy/despliegue-remoto.sha256`) viaja en la imagen y el guion del servidor la compara con
la suya antes de tocar nada: si difieren, el despliegue se **rechaza** con el mensaje de
arriba y no hay nada que revertir. Dos consecuencias:

- Al cambiar `despliegue-remoto.sh` hay que regenerar la huella, o la CI falla
  (`deploy/pruebas/guarda-guion-instalado.sh`):
  `sha256sum deploy/droplet/despliegue-remoto.sh | cut -d' ' -f1 > deploy/despliegue-remoto.sha256`
- Una imagen anterior a esta comprobación no trae la huella: se avisa y se sigue. Y un servidor
  con el guion viejo (sin esta comprobación) no puede detectarse a sí mismo: **se reinstala una
  vez a mano** y desde entonces se vigila solo.

## Qué hace un despliegue

1. Trae las imágenes de la versión.
2. `php artisan migrate --force`.
3. **`php artisan db:seed --class=SedeSeeder --force`**.
4. `php artisan archivos:calcular-hash`: huella SHA-256 de los archivos que aún no la tienen (desde D10b
   la huella es obligatoria y no queda ninguno; la vigilancia nocturna es `archivos:verificar`). Es
   idempotente y **no revierte el despliegue** si algún archivo no se lee: avisa y sigue.
5. Levanta los contenedores y espera a que `/ready` responda.
   Con la versión de T9.7 hay un servicio más, `cache-barrido` (borra de la caché de nginx lo que lleva
   más de 24 h sin renovarse; ver el archivo 0010). Si aparece como `unhealthy`, el `healthcheck: disable`
   de `compose.yaml` se perdió. La caché vive en el volumen `<APP_NAME>-cache-sede`; se rellena sola con
   las peticiones, así que perderla no pierde datos.
6. Cuando la sede ya responde, **limpia las imágenes viejas**: conserva la versión desplegada y la anterior
   de cada entorno del servidor (`/var/lib/sede/*/version` y `version.anterior`) y borra con `docker rmi`
   (sin `-f`) las demás de `sede-app`, `sede-nginx` y `sede-sitio`; las colgantes se limpian con
   `image prune -f`. No toca `postgres`, `redis` ni nada ajeno al proyecto. Tiene un tope de 240 s
   (`SEDE_LIMPIEZA_SEGUNDOS`): lo que no alcance queda para el siguiente despliegue. Un fallo aquí es un
   aviso, nunca revierte un despliegue bueno, y en un despliegue fallido no se borra nada.
   Sin esta limpieza el disco se llenaba: el 2026-11-26 había 194 versiones de cada imagen (137 GB).
7. Si algo falla (migrar, sembrar o responder), vuelve solo a la versión anterior.

### Por qué siembra, y por qué así

El despliegue migraba y no sembraba. El resultado medido en `staging`: la API
devolvía `total: 0`, la portada decía «el catálogo no está disponible» y **cada
ficha respondía 404**. El código viajaba y los datos no, y el despliegue
terminaba en verde.

Se nombra `SedeSeeder` por su clase, y no se ejecuta `db:seed` a secas, porque
el sembrador por defecto (`DatabaseSeeder`) es el punto de entrada de Laravel y
el que usan las pruebas y `make preparar`: cualquier dato que mañana se añada
ahí para desarrollar viajaría a producción sin que nadie lo note.

Los cuatro sembradores que llama `SedeSeeder` son idempotentes, así que correrlo
en cada despliegue no duplica nada ni pisa lo que haya corregido una persona.
`TramiteSeeder` además respeta los trámites editados a mano.

## Sembrar un entorno que ya existe

Si el entorno se desplegó antes de que existiera el paso de siembra, su base
está vacía. Se siembra una vez a mano:

```bash
ssh ops@<servidor>
sudo docker compose -f /opt/sede/staging/compose.yaml --env-file /opt/sede/staging/.env \
  run --rm app php artisan db:seed --class=SedeSeeder --force
```

Sustituye `staging` por `produccion` donde corresponda. Es idempotente: repetirlo
no duplica nada.

## Noticias de prueba en staging

Para ver la portada, `/noticias` y el detalle con contenido hay un sembrador aparte,
`NoticiasDePruebaSeeder`, con diez noticias que dicen ser de prueba en su título y en
su texto. **No** está en `SedeSeeder`: el despliegue no las siembra, porque la sede no
publica noticias inventadas. Y `staging` y producción tienen `APP_ENV=production` los
dos, así que el sembrador se niega a correr sin `PERMITIR_DATOS_DE_PRUEBA=1`, que no
está en ningún archivo de `deploy/` y se pasa sólo en este comando:

```bash
sudo docker compose -f /opt/sede/staging/compose.yaml --env-file /opt/sede/staging/.env \
  run --rm -e PERMITIR_DATOS_DE_PRUEBA=1 app \
  php artisan db:seed --class=NoticiasDePruebaSeeder --force
```

**Nunca en `produccion`.** Es idempotente: repetirlo no duplica. Para quitarlas, se
eliminan desde el panel (Noticias) las que dicen «Noticia de prueba».

## Servidores, contrato y hoja de vida de prueba en staging

Para ver la ficha del servidor (1.5) con formación, experiencia y contrato, y la tabla de hojas
de vida (1.14) con una fila, existe `ServidoresDePruebaSeeder`: tres personas que dicen ser
ficticias en su nombre y en su cargo («Persona de prueba 01 (ficticia)»), sin documento de
identidad.

**El despliegue a `staging` las siembra solo.** La plantilla del entorno fija
`SEDE_ENTORNO=${ENTORNO}` (`staging` o `produccion`; `APP_ENV` vale `production` en los dos y no
distingue). `SedeSeeder`, que corre en cada despliegue, llama al sembrador de prueba solo si
`SEDE_ENTORNO` es `staging` (`config/datos_de_prueba.php`). Con cualquier otro valor, o sin él,
no se siembra: **en `produccion` nunca**. Si el sembrador de prueba falla, el despliegue no se
detiene. Es idempotente.

Para sembrarlas a mano (por ejemplo en una base que no pasó por el despliegue):

```bash
sudo docker compose -f /opt/sede/staging/compose.yaml --env-file /opt/sede/staging/.env \
  run --rm -e PERMITIR_DATOS_DE_PRUEBA=1 app \
  php artisan db:seed --class=ServidoresDePruebaSeeder --force
```

Para quitarlas, desde el panel se retiran los servidores y la hoja de vida que dicen
«(ficticia)»; mientras `staging` siga desplegándose, el sembrador las vuelve a crear si faltan.
Estos datos solo sirven para capturar la ficha poblada y probar la interfaz: no son los datos
reales que exige el cierre de la fase 3, que debe cargar la Entidad.

## Cuando la siembra no llega sola

`ingesta: tramites:ingerir` **no** es un sembrador y no corre en el despliegue.
Sale a la red pidiendo la ficha oficial de cada trámite a GOV.CO, así que se
ejecuta a propósito y no en cada publicación:

```bash
php artisan tramites:ingerir --detalle
```

El sembrador, en cambio, lee la copia congelada de SUIT y no toca la red: es lo
que permite que el despliegue sea reproducible.

## La verificación semanal de vínculos y el borde (Cloudflare)

`.github/workflows/vinculos.yml` rastrea la sede desde los ejecutores de GitHub. **Medido el
2026-11-10:** Cloudflare responde `403` con `cf-mitigated=challenge` («Just a moment...») a esos
ejecutores, así que el verificador no pasa de la portada y lo dice («No se pudo iniciar la
verificación»), sin culpar a un vínculo. Rayos de ejemplo: `a58886575b4df0b9-DFW`,
`a58884677f0deae8-ORD` (este último, desde otra red, sí pasó). Hasta que el borde lo permita, la
ejecución semanal fallará con ese mensaje.

Lo que hay que hacer en Cloudflare (decisión del titular; no se hace desde el repositorio):

1. **Saber qué regla desafía.** Seguridad → Eventos, buscando el rayo de arriba. Dice si es una
   regla WAF propia, el nivel de seguridad o el *Bot Fight Mode*.
2. **Si es una regla WAF o el nivel de seguridad:** crear una regla personalizada con la acción
   *Omitir* (reglas personalizadas restantes y desafío administrado) cuando
   `http.request.headers["x-verificador-vinculos"][0] eq "<token>"`, y guardar el mismo `<token>`
   en GitHub → Settings → Secrets and variables → Actions → secreto `VERIFICADOR_VINCULOS_TOKEN`.
   El flujo ya envía la cabecera si el secreto existe, y **solo a la sede**, nunca a sitios externos.
3. **Si es el *Bot Fight Mode* (plan gratuito):** una regla personalizada no lo omite. Hay que
   decidir entre desactivarlo, subir de plan o correr el verificador desde el servidor.

Después de cualquiera de las dos, se vuelve a lanzar el flujo a mano (Actions → Verificación de
vínculos → Run workflow) y debe informar `0 vínculos internos rotos` con más de una página.

## Cloudflare en esta arquitectura: por qué está, qué cubre y qué no

**Por qué.** El dominio `santamarta.gov.co` ya está en Cloudflare: sus servidores de nombres son
`*.ns.cloudflare.com` y el sitio actual responde detrás de su proxy (HECHO, medido el 2026-09-30:
`docs/investigacion/tecnico.md` §1.6). `staging.santamarta.gov.co` es un subdominio de esa misma zona,
así que el DNS, el borde (CDN, WAF, protección contra bots) y la validación del certificado ya viven
ahí; no es una elección del repositorio sino el entorno de la entidad.

**Qué cubre, y dónde está en el código.**

| Función | Dónde |
|---|---|
| DNS y proxy HTTP(S) de la sede | zona de Cloudflare (panel; el repositorio no la gestiona) |
| Certificado del origen (nginx), validado por DNS con un token de Cloudflare | `deploy/droplet/certificado.sh` |
| Dirección real del ciudadano (`CF-Connecting-IP`) | `docker/nginx/snippets/cloudflare-realip.conf`, rangos generados por `scripts/actualizar-rangos-cloudflare.sh` y vigilados cada semana por `rangos-cloudflare.yml` |
| Que el HTML no reciba transformaciones del borde | `Cache-Control: no-transform` (sección siguiente) |

**Qué NO cubre: el tramo aplicación → PostgreSQL.** El proxy de Cloudflare sólo atiende puertos
HTTP/HTTPS (80, 443, 8080, 8443, 2052…2096; documentación de Cloudflare, «Network ports»); un puerto como el
5432 exigiría Spectrum (TCP, plan Enterprise) o un túnel. La base no publica ningún puerto en el
anfitrión (`compose.yaml` sólo publica 80 y 443 de nginx) y la conexión va por la red interna de Docker.
Por eso su certificado TLS es propio (`droplet/certificado-bd.sh`) y no depende de Cloudflare, ni de
una autoridad externa, ni del dominio.

**Decisión abierta: cerrar el origen a Cloudflare.** Hoy el cortafuegos (`ufw allow 80,443` y la cadena
`DOCKER-USER`, `droplet/preparar.sh` pasos 6 y 8) deja entrar a 80 y 443 a **cualquiera**. Quien conozca o
descubra la dirección del servidor puede hablarle directamente y saltarse el WAF, la protección contra
bots y las reglas de Cloudflare. Cloudflare recomienda restringir el origen a sus rangos («Cloudflare IP
addresses») o, mejor, usar Authenticated Origin Pulls (TLS mutuo; exige el modo SSL «Full» o «Full
(strict)» y, para que identifique **tu** zona y no a cualquier cliente de Cloudflare, un certificado
propio de zona o de nombre de host). No se aplica sin decisión porque un error aquí deja la sede fuera de
línea y hay que comprobar antes, en el panel de Cloudflare (el repositorio no lo ve): el modo SSL/TLS de
la zona, si Authenticated Origin Pulls está activo, y que ninguna comprobación del despliegue entre al
origen por su IP directa.

## La baliza de Cloudflare Web Analytics y el consentimiento (M01-4)

**Qué pasaba (HECHO, medido en staging el 2026-11-10):** el borde de Cloudflare inyectaba al final del
`<body>` su `beacon.min.js` (inyección automática de Web Analytics) antes de cualquier consentimiento,
y la sede no tenía nada que ver: no llevaba el id del plugin `analitica.client.ts` y la sede no define
`SEDE_ANALITICA_TOKEN`. Incumplía CA-01-017 («no se hace ninguna petición a dominios de analítica»).
`npm run test:cookies` lo detectaba (4 comprobaciones en rojo).

**Qué se hizo (decisión de José, 2026-11-10):** el HTML de la sede y del panel sale con
`Cache-Control: no-transform` (`docker/nginx/snippets/mapa-sin-transformar.conf` y `sin-transformar.conf`).
Según la documentación de Cloudflare, una respuesta así no se modifica en el borde y no recibe la baliza.
Sólo el HTML: la API y los activos conservan sus cabeceras.

**Resultado (HECHO, medido en staging tras el despliegue):** `tests/cookies.mjs` pasó de 4 comprobaciones en rojo
a todo en orden desde un Chromium local y, en el flujo de despliegue, desde el ejecutor de GitHub con firefox y
webkit. **Con chromium y msedge del ejecutor el resultado es «no concluyente»**: el banner nunca aparece, también
cuando el paso corre justo después del humo (HECHO), y en el despliegue previo a este cambio ya expiraban dos
`page.goto` de otros pasos, así que no es efecto del `no-transform`. **HECHO (ejecución 42959455809, diagnóstico de
`cookies.mjs`):** en chromium y msedge el sitio respondía «Just a moment…» a scripts cuyo User-Agent era
`HeadlessChrome/…`; los specs de Playwright (User-Agent de «Desktop Chrome») pasan en el mismo trabajo. Corrección:
`tests/ayudas/agente-usuario.mjs` quita sólo la marca `Headless` (conserva la versión real) y lo usan `cookies.mjs`,
`movil.mjs` y `kit-ui.mjs`. HIPÓTESIS hasta la siguiente ejecución del despliegue: que con ello Cloudflare deje de
desafiarlos; el diagnóstico de `cookies.mjs` (título y User-Agent) seguirá mostrándolo si no es así.
Ya no hay `beacon.min.js` ni la cookie `__cf_ob`.

**Efectos colaterales (HECHO, medidos en staging; la lista que Cloudflare documenta es más corta):**
- Desaparecen TODOS los scripts que el borde inyectaba en el HTML, no sólo la baliza: `email-decode.min.js`
  (los correos del pie salen en claro, como `mailto:`), `rum` y `challenge-platform/.../main.js`, que son las
  «detecciones de JavaScript» de los productos de bots; con ellas ausentes ya no se establece `cf_clearance`
  (según Cloudflare, esa cookie guarda el resultado de las detecciones).
- **Detecciones de JavaScript — qué se pierde (documentación de Cloudflare):** son una señal para la puntuación de
  bots (en Bot Fight Mode están siempre activas); por sí solas no bloquean nada. Sólo se aplican si una regla
  WAF usa `cf.bot_management.js_detection.passed`, y eso exige Bot Management Enterprise. Con `no-transform` el
  campo vale `missing`. **No evaluado:** el plan de la cuenta, sus reglas WAF ni cuánto pesa esa señal en la
  puntuación; hay que mirarlo en Cloudflare → Seguridad (desde aquí no hay sesión en el panel).
- **Compresión (recuperada):** sin la recompresión del borde, nginx comprime a su nivel por defecto (1). Se subió a 5
  (`docker/nginx/snippets/compresion.conf`): con el HTML real de la portada compilada (64,8 KB) el nivel 1 da 15,1 KB;
  el 5, 12,9 KB; zstd -3, 14,0 KB; brotli -q5, 12,2 KB. Queda por debajo de lo que daba el borde, salvo que éste
  usara zstd de nivel alto (no se sabe qué nivel usa).
- Sigue activo `cdn-cgi/speculation` (reglas de especulación del borde): no es analítica.
- El desafío a los ejecutores de GitHub (M01-2) sigue: `curl` desde GitHub recibe 403 `cf-mitigated: challenge`.

**Verificación:**
- `bash deploy/pruebas/prueba-sin-transformar.sh` (corre en el CI): nginx real con los archivos reales y un origen simulado.
  NO prueba que Cloudflare respete la cabecera: eso lo mide, tras cada despliegue, `tests/cookies.mjs` contra staging
  (paso «cookies y consentimiento» de los navegadores del flujo de despliegue).
- Si la baliza vuelve a aparecer (cambio de nameservers, de plan, de regla), la alternativa sin código es
  Cloudflare → Web Analytics → Manage site → Disable. Si algún día se activa la analítica, se hace con
  `SEDE_ANALITICA_TOKEN` y la compuerta de consentimiento del sitio, y se retira el `no-transform` sólo si hace falta.

## Lo que está pendiente

- **El dominio de producción.** `publicar-entorno.sh produccion` no publica sin
  `SEDE_DOMINIO_PRODUCTION`, y está sin decidir (D-20 · §21.A de `docs/archivo/plan.md`). El
  guion aborta a propósito en vez de inventarse el dominio.
- **La política de ramas del entorno `production`** permite `master`, que no
  existe en este repositorio, y `staging`, pero no `main`. El trabajo de producción
  exige `github.ref_name == 'main'` (`despliegue.yml`), así que hoy **ningún** despliegue
  a producción pasa: GitHub lo rechaza por la política (ejecución `40796242910`). Se
  corrige cambiando `master` por `main` en GitHub → Environments → production.
- **`SEDE_DOMINIO`** no está definida, así que el enlace del entorno en GitHub
  sale como `https://`.
- **La indexación en producción no se puede activar hoy (verificado el 2026-11-10).** Nada en el
  despliegue declara `SEDE_INDEXABLE` (ni `plantilla.env`, ni `valores-*.env`, ni los flujos, ni
  `docker/sitio/Dockerfile`), y por defecto es falsa. La leen dos mecanismos que **no coinciden en
  cuándo**: `robots.txt` la lee **en ejecución** (`NUXT_PUBLIC_INDEXABLE`), pero la cabecera
  `X-Robots-Tag` sale de `routeRules` en `nuxt.config.ts`, que Nitro **fija en la compilación**. La
  imagen se compila sin la variable, así que lleva `X-Robots-Tag: noindex, nofollow` para todos los
  entornos. Comprobado con una compilación por defecto y `NUXT_PUBLIC_INDEXABLE=true` en ejecución:
  `robots.txt` permite el rastreo y declara el mapa, pero la cabecera sigue en `noindex, nofollow`.
  Efecto probable: la sede de producción no se indexaría aunque se activara la variable en el
  servidor. **Antes del primer despliegue a producción:** decidir la cabecera en ejecución (por
  ejemplo, un manejador de Nitro que lea `runtimeConfig.public.indexable`) o compilar una imagen
  distinta, y declarar la variable en `valores-produccion.env`. La prueba que lo detecta ya existe:
  `BASE_URL=https://<dominio> INDEXABLE=1 npm run test:robots` falla si la cabecera sigue en `noindex`.
  (`SEDE_DOMINIO`, en cambio, sí está protegido: `plantilla.env` lo toma de `DOMINIO` y un
  despliegue a producción se detiene sin él.)
