# Plan: pendientes de la fase 0 (D2, D3, D6, D7, D8, sugerencias de las revisiones y auditoría 0C)

Rama de este documento: `docs/plan-pendientes-fase-0` (desde `origin/develop` `898e839`). Cada tarea tiene su propia
rama y su PR desde `develop`. TDD estricto (regla global del usuario): el backend se prueba con `php artisan test`
sobre Postgres y Redis desechables, como en `ci.yml`; las guardas de shell, con `bash`. Estado: **solo plan, nada
implementado**.

## Decisiones de José (2026-11-28)

| Punto | Decisión |
|---|---|
| D4 SMTP | No se hará. |
| D6 canal de las alertas | Una tarea en el servidor abre una incidencia de GitHub con un token de grano fino (solo incidencias), guardado únicamente en `/etc/sede/<entorno>.secretos.env` (ADR-0019). |
| D6 contenido del aviso (2026-11-29) | Aviso genérico: el repositorio es público, así que la incidencia dice solo qué tipo de señal saltó y remite al registro del servidor; las cifras y los mensajes de error se quedan en el registro. |
| D6 umbral de la caché | Avisar cuando nginx sirve copias `STALE` durante 5 minutos seguidos. |
| D2 medición | Prueba de carga en local contra la pila local, sin acceso al servidor. CAP-01 queda pendiente hasta que exista un entorno equivalente a producción. |
| D3, D7, D8 | Cambiar las citas sin fuente por las fuentes que existen y dejar constancia de que las fichas 0C y 0D no se conservan. |
| D9 secretos en GitHub | Fuera de este plan (la evidencia queda abajo). |
| Auditorías 0C | Verificar cada punto e incluir solo los abiertos. Las auditorías y los informes con datos del servidor van a `docs/privado/`, que no se versiona (PR #757). |

## Evidencia (verificada el 2026-11-28 sobre `origin/develop` `898e839`)

- **PHP-FPM.** El repositorio no configura ningún pool; rige el `www.conf` de la imagen: `pm = dynamic`,
  `pm.max_children = 5`, `start_servers = 2`, `min/max_spare = 1/3`. `docker/app/php.ini`: `memory_limit = 128M`.
  Servicio `app` en `compose.yaml`: `mem_limit: 1.5g`. Un worker en reposo en `sede-app-1` ocupa unos 5 MB de memoria
  anónima. `ab` está instalado en este equipo. Plan archivado `docs/archivo/plan.md` §15.3 (líneas 1839–1848):
  `max_children = límite del contenedor × 0,75 ÷ memory_limit` (= 9 con los valores de hoy); línea 2604:
  «recálculo con carga real (F10.3)».
- **Requisitos.** CAP-01 (`entidad-transparencia/.../criterios-aceptacion-fuente-de-verdad.md:322`): 1000 VUs ×
  10 min, 0 × 5xx, p95 ≤ 500 ms, «contra un entorno equivalente a producción, no contra staging compartido».
  REND-01: TTFB p95 ≤ 200 ms con 100 VUs × 5 min. Staging y producción comparten servidor: `DEPLOY_HOST` es un único
  secreto de repositorio. Ese servidor tiene 4 vCPU, 7,8 GB de RAM y 154 GB de disco, medido el 2026-11-26 según
  `docs/privado/informe-disco-imagenes-docker-2026-11-26.md` (líneas 3-5; dato de ese informe, no medido de nuevo).
- **Alertas hoy.** `sonda.yml` abre una incidencia asignada al dueño (no necesita SMTP). `VigilarRedis` envía
  `AvisoRedis` por correo (`VigilarRedis.php:98-104`); con `MAIL_MAILER=log` solo llega al registro. nginx escribe
  `cache=$upstream_cache_status` en su registro de accesos (`nginx.conf:75-81`); topes de caché: imágenes 1 GB,
  documentos 512 MB (`nginx.conf:198-199`). El ADR 0010, línea 34, deja «el umbral de alerta y el aviso de
  `[crit]`» a DISP-01 sin definirlos.
- **Fuentes revisadas para D3, D7 y D8, sin resultado:** el disco completo (home, `/tmp`, worktrees), las 10
  carpetas de proyectos de `~/.claude`, las sesiones de `~/.config/Claude`, Engram, todas las ramas locales y
  remotas y toda la historia de git, y los PR e issues de GitHub. Lo que sí existe: el nombre de la ficha 0D,
  `ficha-fase-0d-integridad-bd-2026-11-18` (PR #637–#642); las opciones de `ioredis` «de la ficha (H35, B4)» (cuerpo
  del PR #704); «(auditoría H3)», añadida por `a06ff56` (#741) sin fuente. Las fichas 0C y 0D salieron de sesiones
  en la nube cuyas transcripciones no están en este equipo.
- **D9 (fuera del plan, solo evidencia).** Los entornos `staging` y `production` guardan 8 secretos de la aplicación
  cada uno, creados el 2026-09-29/30 y nunca actualizados. Solo dos trabajos pueden recibirlos (`staging` y
  `produccion` de `despliegue.yml`; documentación de GitHub: «only available to workflow jobs that reference the
  environment»). Ninguna rama ni ningún commit de la historia lee esos nombres, `toJSON(secrets)`, `secrets[…]` ni
  `secrets: inherit`. No hay secretos de Dependabot ni de Codespaces, ni disparadores `pull_request_target` o
  `workflow_run`, ni ejecutores propios. Solo los escribe `deploy/rotar-secretos.py:214,385` (`--github`,
  `--empujar`). El ADR-0019 dice que no están en GitHub Actions: esa frase es falsa.

## Puntos de la auditoría 0C, verificados uno por uno

Fuente: `docs/privado/auditoria-pendientes-fase-0c-revision-2-2026-11-27.md`, §7 (carpeta privada, no se versiona).

| Punto de la auditoría | Estado hoy | Evidencia |
|---|---|---|
| El monitor de Redis no puede avisar con Redis caído | Corregido | #754: `Schedule::useCache('file')`, `withoutInterruptionPolling()` |
| `publicar-entorno.sh` reescribe `.env`/`compose.yaml`; `chown docker/` | Corregido | #750; `publicar-entorno.sh:28-31` respeta un entorno ya desplegado; ya no hay `chown` |
| La sonda toma `cf-mitigated` por caída; comprueba `X-Sede-Respaldo` | Corregido | #751; `sonda-sitio.sh:57,71` → «NO VERIFICABLE»; ADR 0009 línea 77 corregida |
| ADR 0009 «Redis 8 sin medir» | Corregido | ADR 0009 línea 79 |
| Contenedor local `sede-prism` | Corregido | no aparece en `docker ps -a` |
| Política de ramas y dominio de producción | **Ramas corregidas (J1); dominio abierto, bloquea D5** | Antes la política admitía `master` (no existe) y `staging`; el último despliegue a producción (ejecución `40796242910`) se rechazó: «Branch "main" is not allowed to deploy to production due to environment protection rules». El entorno `production` no tiene variables (`SEDE_DOMINIO` sin definir). |
| `SEDE_DESPLIEGUE_PRODUCCION=false` hasta estar listo | Corregido | Por orden de José vale `false` desde el 2026-11-29 (J2) |
| Destinatario y SMTP de las alertas de Redis | Sustituido | D4 descartado; lo reemplaza el canal de incidencias de D6 |
| Retirar `rotar-secretos.py --github` | Excluido | Es parte de D9, fuera del plan |
| Copia local al día | **Abierto (local)** | La copia principal está en `develop`, 12 commits por detrás de `origin/develop` |
| `horizon`/`scheduler` locales con imagen vieja | **Abierto (local)** | Ambos corren `6b1182752276`; `app` corre `sede/sede-app:dev` (`cb2d69c…`) |
| Documentación que contradice el código (§4.6) | **Abierto** | ver T4 |
| Consulta por la Ley 594/2000 | **Abierto (jurídico, José)** | fuera del código |

## Tareas

Heurística de tamaño: unas 400 líneas por tarea (solo orientativa). La ruta de cada tarea y la evidencia de cada
disparador de delegación van en su PR.

- [x] **T1 Pruebas de candados: límite inferior y margen** (directa, 1 archivo de prueba). En `AgendaCandadosTest`,
  un candado tomado en la primera corrida sigue tomado a mitad de una corrida legítima, y cada caducidad deja al
  menos 5 minutos antes de la corrida siguiente. RED: cambiar una caducidad en una copia y ver fallar cada aserción
  nueva. Comprobaciones: suite, Pint y PHPStan.
  - Hecho (PR #759, `a4d99f2`, fusionado como `6c1bc77`). RED con `backup:run` a 1 min (falla solo el límite inferior)
    y `monitoreo:redis` a 14 min (falla solo el margen); GREEN 4/4 con el código real. Margen elegido: 2 min. Suite
    1049/1049 (las 4 de `LectorRedisRealTest` dentro de la imagen `sede-app`); Pint y PHPStan limpios. Evaluación
    nativa: riesgo medio, `under_budget`.
- [x] **T2 Guarda de secretos: sugerencias de la revisión** (directa, 1 guion). Comentar por qué la autoprueba
  anida 3000 corchetes (`RecursionError`) y por qué los mensajes se cortan a 100 caracteres; un único ayudante para
  las autopruebas escritas a mano; `cargar_prohibidos()` devuelve el conjunto en vez de rellenar una variable
  global; una autoprueba de que una lista ilegible sale con 3. Primero el RED de la autoprueba nueva.
  Comprobaciones: `bash deploy/pruebas/guarda-secretos-workflows.sh` y la mutación sobre una copia de los flujos
  reales.
  - Hecho (PR #760, `cb67400` y `bed40c3`, fusionado como `f5ec927`). RED: la autoprueba de lista ilegible salía
    con 0. 37 autopruebas más los flujos reales. Mutaciones: error con salida 1 (fallan 6 autopruebas), lista
    alternativa ignorada (falla la nueva), revisión cortada tras un flujo ilegible (falla «informa la lectura de
    b.yml»). Revisión de 4 lentes aprobada dos veces; el aviso de la primera (salida engañosa de la autoprueba mixta)
    se corrigió en `bed40c3`.
- [x] **T3 Citas de D3, D7 y D8** (escritor delegado: 4 archivos). `docs/verificacion-fase-0c-2026-11-26.md:51` cita
  el plan archivado §15.3 y F10.3 en lugar de «auditoría H3», y dice que el tope global de conexión ya es de 2 s
  (`nginx.conf:162`). `ci.yml:206,211` y `sitio/server/utils/almacen-respaldo.ts:141` citan el PR #704 en lugar de
  «ficha 0C». Los dos documentos de verificación dejan constancia de que las fichas 0C y 0D no se conservan.
  `ci.yml` es configuración de CI: el cambio es solo de comentarios y se señala en el PR.
  - Hecho (PR #762, `9aca02b` y la aclaración `0abf766`, fusionado el 2026-11-29 como `02d0836`).
- [x] **T4 Documentación que contradice el código** (escritor delegado: 4 documentos).
  Verificado hoy:
  - `verificacion-fase-0c:53` dice que no se ha visto el barrido; la auditoría de la revisión 2 registra una prueba
    controlada el 2026-11-27 a las 01:50. Como esa auditoría es privada, el documento público dice qué se midió y
    cuándo, sin enlazarla.
  - `verificacion-fase-0c:57` dice que `SEDE_DESPLIEGUE_PRODUCCION` no se puede leer; se lee y vale `true`. El número
    de archivos se recalcula al escribirlo.
  - `docs/despliegue-secretos.md:25-36` habla de «seis» secretos obligatorios: hoy son siete, S3 es opcional y
    «la canalización» no genera ninguno. La línea 66 dice que no hay canalización (existe `despliegue.yml`), y la 83,
    que no hay reglas de protección (`production` tiene política de ramas).
  - `deploy/README.md:324-326` dice que producción se lanza a mano desde `staging`; el trabajo exige
    `github.ref_name == 'main'` (línea 478), así que no se ejecuta nunca.
  - Se corrige la frase del ADR-0019 sobre los secretos en GitHub Actions (`docs/adr/README.md:711`) con los hechos
    de D9.
  - Hecho (PR #762, `c1faea7` y la aclaración `0abf766`, fusionado el 2026-11-29 como `02d0836`).
- [x] **T5 D2 `pm.max_children`** (escritor delegado: archivo de pool, Dockerfile, prueba y ADR). Cargar la pila
  local con `ab` en `/`, `/api/v1/tramites` y `/api/v1/entidad` y muestrear el pico de memoria de cada worker de FPM;
  calcular el valor con la fórmula del §15.3 usando ese pico medido en vez de `memory_limit`, con el tope de
  1,5 GB × 0,75. Añadir un archivo de pool versionado que copie `docker/app/Dockerfile`, una guarda de que el
  `pm.max_children` efectivo de la imagen coincide con él (`php-fpm -tt`) y un registro de la decisión.
  **Compuerta:** José aprueba el número antes de fusionar el PR. CAP-01 sigue abierto.
  - Hecho (rama `feat/pool-fpm-9-workers`). José aprobó 9 el 2026-11-29. Dos desvíos del plan: la carga fue directa a
    PHP-FPM por FastCGI, porque nginx limita la API a 10 r/s por IP (`nginx.conf:130`); y la guarda es estática
    (`deploy/pruebas/guarda-pool-fpm.sh`), porque la CI no construye la imagen de la aplicación (#691). La
    comprobación con `php-fpm -tt` se hizo en local sobre la imagen. Medido: 2569 peticiones en 60 s con 5 workers y
    4494 con 9, con unos 24 MB privados por worker como pico. Decisión en
    `docs/adr/0011-pool-de-php-fpm-de-9-workers.md`.
- [x] **T6 Alertas de D6 como incidencias de GitHub** (escritor delegado; en dos PR).
  - **T6a** `monitoreo:redis` abre o actualiza una incidencia por tipo de señal en lugar de mandar correo, sin
    duplicarlas, como `sonda.yml` (una etiqueta y una sola incidencia abierta). Habla con la API de GitHub mediante
    el `Http` de Laravel, simulado en las pruebas (sin llamadas reales). Lee el token de la configuración y suma una
    entrada opcional a `deploy/secretos-requeridos.txt`; sin token registra el error y sale con 1, como hoy. Retira
    `AvisoRedis` y el envío de correo que este cambio deja sin uso.
    - Hecho en código (rama `feat/avisos-redis-por-incidencia`): `AvisoPorIncidencia` abre la incidencia con la etiqueta
      `alerta-redis` asignada al dueño, comenta si ya hay una abierta e ignora los PR. 18 pruebas con `Http::fake`.
      `AvisoRedis` y su vista se retiran, y el despliegue pasa de `MONITOREO_NOTIFICACION_CORREO` a
      `MONITOREO_GITHUB_TOKEN` (secreto) y `MONITOREO_GITHUB_REPOSITORIO` (`valores-<entorno>.env`), por la misma vía,
      sin reinstalar `despliegue-remoto.sh`. Pendiente: `backend/.env.example` (bloqueado por permisos) y la comprobación
      en vivo, que espera a J5.
  - **T6b** Líneas `[crit]` y copias `STALE` durante 5 minutos seguidos. nginx escribe el registro de accesos en
    stdout y el de errores en stderr (`nginx.conf:11,81`), así que el `scheduler` no puede leerlos. El diseño (un
    registro extra en un volumen compartido u otra fuente) se mide primero, dentro de esta tarea.
    **Compuerta:** el diseño medido se le muestra a José antes de escribir el código.
    - José aprobó «Archivos de nginx» (2026-11-29). Hecho en código (rama `feat/alertas-nginx`): `crit.log` y
      `stale.log` en el volumen `registros-nginx`, en solo lectura para el `scheduler`; `monitoreo:nginx` cada minuto,
      con su propia incidencia `alerta-nginx` (`CanalDeAviso` separa las de Redis y nginx) y su estado en disco.
      Detalle y contrapartidas en el archivo 0010. 22 pruebas en `VigilarNginxTest`; `prueba-cache-nginx.sh`
      comprueba con nginx real que la copia vieja queda en `stale.log` (en CI: en local el puerto 443 lo ocupa la
      pila). Comprobado en vivo en staging (2026-11-29): con los registros vacíos, `monitoreo:nginx` dio «sin
      novedades» (salida 0); tras añadir una línea `[crit]` a `crit.log` detectó 1 línea nueva (salida 1) y abrió la
      incidencia 773 (`alerta-nginx`, asignada al dueño, texto genérico). Queda sin probar en vivo la racha de
      copias `STALE`.
  - **José:** crea el token de grano fino (Issues: lectura y escritura, solo este repositorio) y lo instala con
    `publicar-entorno.sh`. La comprobación en vivo ya se hizo (ver T6b).

## Acciones de José (no son código)

- [x] J1 Política de ramas de producción: cambiar `master` por `main` (GitHub → Environments → production). Bloquea D5.
  - Hecho el 2026-11-29 por instrucción de José. `master` ya figuraba como `main` (id `61458609`) al aplicarlo.
    Además se retiró `staging` (id `61778161`), que el plan no mencionaba: producción solo se lanza desde `main`
    (`despliegue.yml:478`), así que `staging` sobraba en la lista. Verificado con
    `gh api repos/SantanderAcuna/sede/environments/production/deployment-branch-policies`: queda solo `main`.
- [ ] J2 Decidir `SEDE_DESPLIEGUE_PRODUCCION` (hoy `true`) y el dominio de producción `SEDE_DOMINIO` (D-20).
  - Por orden de José (2026-11-29), J2 se implementará más adelante. Mientras tanto, `SEDE_DESPLIEGUE_PRODUCCION`
    vale `false` (variable del repositorio, verificada con `gh api`): el trabajo de producción de
    `despliegue.yml:480` no se ejecuta. `SEDE_DOMINIO` sigue sin definir.
- [x] J3 En local: `git pull` en la copia principal (12 commits por detrás) y recrear `horizon`/`scheduler` con la
  imagen actual.
  - Hecho el 2026-11-29. `develop` local al día con `origin/develop` (`63899e1`); `horizon` y `scheduler` corren
    `sede/sede-app:dev` (`cb2d69ce7b27`), la misma imagen que `app`. Esa imagen es del 2026-11-26 y no trae el pool
    de 9 workers (`acd14bb`): para tenerlo en local hay que reconstruirla con `make local`.
- [ ] J4 Consulta por la Ley 594/2000 (jurídica).
  - Por orden de José (2026-11-29), J4 se implementará más adelante.
- [x] J5 Crear el token de GitHub de T6.
  - Hecho el 2026-11-29. José creó el token de grano fino (solo Issues, solo este repositorio) y lo guardó en
    `.accesos.local.env` como `MONITOREO_GITHUB_TOKEN`. Por instrucción de José se instaló solo en staging con
    `./deploy/publicar-entorno.sh staging`, desde la copia principal con T6a fusionado (#765). Antes se compararon
    las huellas sha256 de los 12 secretos locales con los del servidor: todas coincidían. Después,
    `/etc/sede/staging.secretos.env` tiene 13 claves (`root:root 600`) y la huella del token coincide. El `.env` y
    el `compose.yaml` desplegados se conservaron. El token se usa cuando llegue a staging una versión con T6a.
    Producción no se tocó. No se comprobó el permiso de escritura en incidencias (habría que crear una).
  - El cambio sin confirmar en `backend/.env.example` de la copia principal lo hizo José, no esta tarea.

## Fuera del alcance

D4 (SMTP), D9 (copias en GitHub de los secretos de la aplicación y `--github`) y la revisión nativa de la rama
completa contra `585bcde`.

## Orden

T1, T2, T3 y T4 son independientes. T5 y T6 no dependen entre sí; la comprobación en vivo de T6 espera a J5. D5
(promover a `main`) espera a J2, aplazada por orden de José; J1 ya está hecho.
