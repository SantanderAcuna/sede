# Revisión: responsable de dependencia como servidor, vistas por perfil y estructura orgánica (2026-12-02)

Alcance: el responsable de cada dependencia (Alcalde, secretarios, directivos), las vistas por perfil del panel, la
pantalla «Estructura orgánica - organigrama» con CRUD y el organigrama de procedimientos del sitio. Rama
`feat/panel-funcionarios-organigrama` (PR #901 contra `develop`; ver el anexo al final para la revisión de esquema).

## 1. Análisis previo

| Insumo | Estado | Evidencia |
|---|---|---|
| `gentle-sdd-verify` | **BLOQUEADO: falta el ejecutable.** `docs/sdd` contiene especificaciones, decisiones y auditorías (documentación SDD), no un comando; no está en el `PATH` ni hay un archivo `*verify*`. No se simuló su resultado. | `ls docs/sdd`, `command -v gentle-sdd-verify` |
| Matriz Ley 1712 2026 | Leída (xlsx, hoja «Matriz ITA 2023», 286 filas). Filas usadas: 40 (1.2.a), 47-56 (1.5.1-1.5.10), 74 (1.14.1). | Lectura directa del xlsx |
| `15_Diseno_Frontend` | Leído: `README`, `diseño-01` §5.2 (organigrama) y §5.5 (directorio) y `auditoria-monteria.md`. | Archivos locales |
| Guías PDF | Las tres existen (accesibilidad, usabilidad y kit UI). Se consultó la pauta 1.1 de accesibilidad (p. 10). La guía de usabilidad y el kit UI no se recorrieron completos. | `pdftotext`, `find` |
| `https://www.monteria.gov.co/` | Accesible (HTTP 200). En esta corrida **no** se navegó su organigrama ni su directorio: el benchmarking usa la auditoría existente `auditoria-monteria.md` (2026-12-01) con sus límites declarados. | `curl`, auditoría |
| Lector de pantalla (NVDA/VoiceOver) | **No disponible**: no se hizo prueba manual. | — |

## 2. Hallazgos

| ID | Tipo | Sev. | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H-01 | requisito | alta | `ent.dependencia.responsable_*` | Matriz fila 40: el organigrama debe informar «nombres, apellido y cargo de la persona que sea responsable de la respectiva área». El responsable era solo texto, sin relación con el directorio. | El Alcalde, los secretarios y los directivos no eran servidores; no se podían listar por perfil. | `per.vinculacion.es_responsable` + índice único parcial; servicio `ResponsableDeDependencia`; siembra idempotente. | `ResponsableDeDependenciaTest` 13/13 | corregido |
| H-02 | bug | alta | Panel «Servidores públicos» | Captura de staging: solo 2 servidores de prueba, sin los responsables sembrados. | El panel no mostraba lo sembrado. | Los responsables son servidores y aparecen en la lista con su perfil y foto. | `responsables-y-organigrama.test.ts` | corregido |
| H-03 | requisito | alta | Menú «Estructura orgánica - organigrama» | Captura: «Vista en construcción». | No había dónde organizar la estructura. | Pantalla con datos completos y CRUD (crear, adscrita, subir/bajar, editar, retirar). | 28 pruebas del panel | corregido |
| H-04 | accesibilidad | media | Imagen del organigrama de procedimientos | Guía pauta 1.1 (Nivel A): alternativa textual que identifique el propósito de diagramas; `diseño-01` §5.2 pide «Organigrama en texto (versión accesible)». El `alt` es genérico («Organigrama de procedimientos de X»). | Un diagrama con decenas de procedimientos no tiene equivalente textual. | Se añadió formato y peso al enlace de descarga (§5.2). **Falta** el texto accesible por dependencia: es contenido que debe redactar la Entidad (no se inventa). | `FuncionariosPublicosTest`, `pesoLegible` | propuesto |
| H-05 | requisito | media | `per.persona` documento | La matriz 1.5 pide datos del servidor; el portal oficial no publica la cédula de los responsables. Se hizo opcional el documento (decisión del usuario) con un CHECK de «completo o ausente». | Hay servidores sin documento; el panel lo sigue exigiendo al crear. | Migración `2026_12_08_000001`; el `down` se niega si hay personas sin documento. | `ResponsableDeDependenciaTest` | corregido (decisión registrada) |
| H-06 | colisión | media | Mismo dato en dos lugares | Nombre, cargo y foto del responsable existen en la dependencia (copia publicada) y en el servidor. | Pueden divergir si alguien escribe directo en la base. | `ResponsableDeDependencia` es el único punto de sincronización en las 6 rutas de escritura. | 13 pruebas | corregido; riesgo residual |
| H-07 | clean-code | baja | `PanelServidorService` | 254 líneas; mezcla alta/edición, contrato y ahora sincronización del responsable. | Más de una razón de cambio. | Se aisló la lógica nueva en un servicio; no se refactorizó lo anterior (fuera de alcance). | — | propuesto |
| H-08 | prueba | baja | `LimitesPorRolTest` (2 pruebas) | Fallan igual en `develop`: ajustes por rol que otra sesión dejó en el clúster (`sede_f3_check`). | Ruido en la suite. | Ninguna: es del entorno, no del cambio. | Se reprodujo en `develop` | no verificable de forma aislada |
| H-09 | QA-UI | media | Pantallas nuevas del panel | No se probaron con lector de pantalla ni en navegadores reales. | No se puede afirmar conformidad. | — | — | no verificable |

## 3. Correcciones aplicadas

- **Esquema:** documento opcional con CHECK; `es_responsable` con índice único parcial (a lo sumo un responsable vigente por dependencia); vista pública con `es_responsable`.
- **Servicio:** `ResponsableDeDependencia` (`asegurar`, `desdeLaDependencia`, `haciaLaDependencia`, `reflejar`, `liberar`). Conectado a: guardar dependencia, guardar y retirar servidor, mover al responsable de dependencia, foto del servidor, foto del responsable de la dependencia, siembra y carga de contenido oficial.
- **Directorio público:** sale solo de `per.v_servidor_publico`; se eliminó la unión por nombre.
- **Panel:** cuatro vistas por perfil (Alcaldes, Secretarios, Directivos, Funcionarios) justo después de «Servidores públicos»; casilla «Es el responsable de esta dependencia»; pantalla de estructura con CRUD.

## 4. Trazabilidad

| Requisito | Diseño | Código | Prueba |
|---|---|---|---|
| Matriz 1.2.a: responsable por área | `diseño-01` §5.2 | `per.vinculacion.es_responsable`, `ResponsableDeDependencia` | `ResponsableDeDependenciaTest` |
| Matriz 1.5.1-1.5.6: directorio con cargo y dependencia | `diseño-01` §5.5 | `v_servidor_publico`, `DirectorioDeFuncionarios` | `FuncionariosPublicosTest`, `ServidorPublicoTest` |
| Vistas por perfil (usuario) | Decisión: 4 entradas bajo «Servidores públicos» | `ServidoresListaView` (prop `perfil`), rutas, `navegacion.ts` | `responsables-y-organigrama.test.ts` |
| CRUD de la estructura (usuario) | Decisión del usuario | `OrganigramaView`, `organigrama-logica.ts` | 28 pruebas |
| Contrato | `contract/openapi.yaml` | rutas y esquemas | `DerivaDelContratoTest` |

## 5. Consistencia / colisiones

| Se comparó | Resultado |
|---|---|
| Sidebar vs docs (un nivel de agrupación, orden de la matriz) | Coherente: entradas planas tras «Servidores públicos» (elección del usuario). Tres pruebas existentes se ajustaron (cuenta de rutas con permiso, lista de módulos). |
| Regla «dos rutas comparten permiso solo si una cuelga de la otra» | La ruta del organigrama se movió a `/configuracion/catalogos/dependencias/organigrama` para cumplirla. |
| Documento obligatorio vs responsables sin cédula | Resuelto con documento opcional; exigido al crear. |
| SVG del portal oficial vs H-13 (sin SVG) | Se convirtieron a PNG; la regla de seguridad no cambia. |

## 6. QA-UI, accesibilidad, usabilidad y benchmarking

- **Montería (según `auditoria-monteria.md`):** 1.2 Organigrama es una publicación (`/publicaciones/50/organigrama/`); 1.5 Directorio es un **enlace externo** a SIGEP (M-10: la entidad no custodia esa información). **Se adopta** la idea de organigrama como página propia; **se descarta** delegar el directorio: aquí se custodia, con perfil y filtros. No se copió su diseño.
- **Estados de interfaz (panel):** vacío, error con «Reintentar», cargando y éxito cubiertos por pruebas para la estructura y las listas por perfil.
- **Accesibilidad verificable:** `<caption>` en tablas, `th scope`, nombres accesibles en acciones («Subir Secretaría de Gobierno»), insignias con texto «cargado / sin cargar» (no solo color), icono de usuario con `aria-hidden`, foto con `alt=""` por llevar el nombre al lado (pauta 1.1: decorativo/redundante). Pruebas automáticas de axe en las páginas del sitio.
- **Navegadores (CI, despliegue anterior a esta rama):** chromium, firefox, webkit y msedge en verde; **no aplica a esta rama** hasta que se publique.
- **No verificable:** lector de pantalla, contraste medido de las pantallas nuevas, regresión visual del panel, tamaños de texto al 200 %.

## 7. Clean Code y SOLID

| Criterio | Evidencia | Juicio |
|---|---|---|
| Tamaño de funciones | `guardarVinculacion` 29 líneas, `sincronizarResponsable` 15, `crearOMarcar` 35, `desdeLaDependencia` 23 | Dentro de ~30-40 líneas |
| SRP | `ResponsableDeDependencia` tiene un solo concepto (la relación) con 5 operaciones; `PanelServidorService` ya acumulaba varias razones de cambio (H-07) | Parcial |
| OCP | `PerfilFuncionario` es un conjunto cerrado; añadir un perfil exige editar el enum | Aceptable |
| DIP | Los servicios nuevos inyectan clases concretas; el resto del código usa interfaces para servicios (`CatalogoAdminServiceInterface`) | **Inconsistencia** (baja) |
| LSP / ISP | No se añadieron interfaces ni jerarquías | No aplica |
| Duplicación | La copia publicada (nombre, cargo, foto) es duplicación deliberada, concentrada en un servicio | Documentada en H-06 |

## 8. Pruebas y verificación

| Comprobación | Resultado |
|---|---|
| Backend, suite completa (repetida tras la última corrección) | 1335 pruebas: 1328 pasan, 2 fallan (H-08, entorno, las mismas de `develop`) y 5 se omiten |
| `phpstan` nivel 8 | 0 errores |
| `pint --test` | pasa |
| Panel, suite completa | 838/838; `vue-tsc` y eslint limpios |
| Sitio, suite completa | 1220 pasan, 14 omitidas; `vue-tsc` sin errores |
| `gentle-sdd-verify` | **BLOQUEADO** (ver §1) |

Las pruebas del backend usan la base `sede_pruebas` y una `APP_KEY` desechable. No se tocó la base de la pila local.

## 9. Ley 1712 (matriz)

- **1.2.a Organigrama:** la estructura, extensiones, correo y responsable por dependencia salen de datos; el organigrama de procedimientos está como imagen. **Parcial**: falta la versión textual del diagrama (H-04).
- **1.5.1-1.5.10 Directorio:** nombre, cargo, dependencia, formación, experiencia, correo, teléfono, escala y contrato ya existen en el modelo; los responsables sembrados solo tienen nombre, cargo, foto y dependencia. **Parcial**: faltan país/departamento/ciudad de nacimiento, formación estructurada y escala de los responsables (no publicados por el portal).
- No se afirma cumplimiento: ninguna fila quedó verificada contra una publicación real completa.

## 10. Riesgos residuales

| Riesgo | Responsable | Condición de cierre |
|---|---|---|
| Texto accesible del organigrama de procedimientos | Entidad (contenido) | Redactar y cargar la descripción por dependencia |
| Lector de pantalla y contraste de pantallas nuevas | QA | Prueba manual con NVDA o VoiceOver |
| `gentle-sdd-verify` sin ejecutable | Equipo SDD | Proveer el comando o el procedimiento |
| Escrituras directas en la base saltan la sincronización | Desarrollo | Operar solo por el panel y el servicio |

## 11. Checklist de aceptación

- [x] El responsable es un servidor, con un solo vigente por dependencia (índice único).
- [x] Alcaldes, Secretarios, Directivos y Funcionarios tienen vista propia.
- [x] La estructura orgánica deja crear, mover, editar y retirar.
- [x] El panel muestra lo sembrado.
- [x] phpstan, pint, vue-tsc y eslint limpios.
- [x] Suite completa del backend repetida tras la corrección (1328 de 1335; las 2 fallas son del entorno).
- [ ] Texto accesible del organigrama (H-04).
- [ ] Prueba con lector de pantalla.
- [ ] `gentle-sdd-verify`.

## 12. Preguntas abiertas

1. ¿Quién redacta el texto accesible del organigrama de procedimientos de cada dependencia?
2. ¿Dónde está el ejecutable de `gentle-sdd-verify`, o cómo se invoca?
3. ¿Se publica la rama (push, PR y promoción a staging)? Hasta ahora no se subió nada.

## Anexo — Revisión del esquema (documento opcional, `es_responsable` y migraciones)

Revisión posterior a la apertura del PR #901, sobre `per.persona` (documento opcional con CHECK), `per.vinculacion.es_responsable`
con su índice único parcial, la vista `per.v_servidor_publico` y las migraciones `2026_12_08_000001` y `000002`.

**Decisión del usuario (2026-12-02):** un responsable es **vigente** si su vinculación no tiene fecha `hasta`, o hasta esa fecha
inclusive. Es la misma regla que ya aplica la vista pública (`hasta IS NULL OR hasta >= CURRENT_DATE`).

| ID | Tipo | Sev. | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H-10 | bug | media | `GuardarServidorRequest` | PATCH con solo `tipo_documento_id` o solo `numero_documento` a una persona sin documento respondía **500** (CHECK 23514 sin validar). | Error opaco para quien edita. | El campo que falta se pide con **422** (`completaElDocumento`). A quien ya tiene documento se le puede cambiar una mitad. | `DocumentoOpcionalServidorTest` (5) | corregido |
| H-11 | consistencia | baja | `ResponsableDeDependencia::vigente()` | Ignoraba `hasta`: un vínculo terminado seguía siendo «responsable» para el panel y la dependencia seguía copiando su nombre, aunque la vista pública ya lo ocultaba. | Responsable que ya no dirige. | `Vinculacion::scopeVigentes()` y `estaVigente()` con la regla del usuario; `vigente()` los usa; el panel no deja marcar como responsable a un vínculo terminado; el comando diario `responsables:liberar-vencidos` (00:10 Bogotá) suelta a quien pasó su `hasta` y deja a la dependencia sin responsable publicado. El índice único no puede mirar la fecha de hoy (no es inmutable), por eso la tarea. | `ResponsableVigenciaTest` (8) | corregido |
| H-12 | prueba | baja | `LimitesPorRolTest` (2 pruebas) | Fallaban en el Postgres local por seis bases de verificación viejas (`sede_f1_check`, `sede_f1_verify_tests`, `sede_f2_check`, `sede_f3_check`, `sede_pruebas_banner`, `sede_vista_tmp`) que tienen sus propios ajustes de `sede_app`: las pruebas exigían que **todas** las filas del clúster fueran de la base actual. | Ruido en la suite local; no fallaba en un clúster limpio (CI). | Las pruebas verifican lo que importa: ningún ajuste vale para todo el clúster, esta base tiene los suyos y `aplicar()` dos veces deja **una** fila en esta base. No se tocó el clúster. | `LimitesPorRolTest` (9) | corregido |
| H-13 | accesibilidad | media | Pantallas nuevas del panel | Sin lector de pantalla ni navegadores reales. | No se puede afirmar conformidad. | — | — | bloqueado |

**Comprobado sin hallazgo:** el CHECK rechaza tipo sin número (23514); dos personas sin documento conviven (el único aplica solo a huellas no nulas);
un segundo responsable vigente en la misma dependencia da 23505 y con el anterior retirado se acepta; la vista no expone documento;
`down` se niega con personas sin documento sin borrarlas y, sin ellas, `down` y `up` de nuevo restauran el esquema.

**Cambio de comportamiento de H-10 (anotado y fijado con prueba):** a quien ya tiene documento, enviar `numero_documento` vacío o nulo
ahora responde 200 y conserva su documento; antes respondía 422 porque `sometimes` + `string` rechazaba el nulo. Es más tolerante y no borra datos.
El documento no lo exige la matriz Ley 1712 para el directorio (filas 1.5.1 a 1.5.10); la cédula solo aparece en 3.2.3 y 3.2.4 (formulario de
PQRSD del ciudadano), así que hacerlo opcional para los responsables no contradice la matriz.


## Adenda: accesibilidad en staging (2026-12-02)

Axe 4.x en Chrome real (WCAG 2.0, 2.1 y 2.2 A y AA, escritorio y 375 px) sobre `/funcionarios`, `/dependencias`, la ficha de Gobierno,
el perfil del Alcalde y el organigrama de transparencia: 0 violaciones. Panel (sesión autenticada, solo lectura, comprobaciones propias sobre el
DOM, no axe): Alcaldes, Secretarios, Directivos, Funcionarios, Dependencias y Estructura orgánica sin controles sin nombre, sin IDs duplicados.

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| H-14 | accesibilidad | media | Sitio: insignia "Responsable" (`funcionarios.vue`) y de tipo (`dependencias/[uuid]`) | Usaban `text-bg-light`, clase que Bootstrap 5.0.2 no incluye: color computado blanco sin fondo. | Insignia invisible. | Clase `.etiqueta-neutra` con tokens. | `sitio/tests/etiqueta-neutra.test.ts` | corregido |
| H-15 | accesibilidad | media | Panel: `BaseButton`, `SubirImagen`, `OrganigramaView` | Anillo de foco `ring-gov-blue/40` (azul al 40 %); `box-shadow` medido en Tab real. | Foco bajo 3:1 (WCAG 1.4.11). | Anillos sólidos. | `panel/tests/anillo-de-foco.test.ts` | corregido |
| H-04 | accesibilidad | alta | Ficha: organigrama de procedimientos | `alt` solo nombra la imagen; no había texto con su contenido. | Quien no ve la imagen no accede al contenido (WCAG 1.1.1). | Columna `ent.dependencia.organigrama_descripcion` (opcional), campo en el formulario de dependencias, párrafo visible enlazado con `aria-describedby`. | `CatalogosPanelTest`, `DependenciaFichaPublicaTest`, `organigrama-descripcion.test.ts` | corregido en código; **el texto de cada organigrama debe redactarlo la Entidad** |
| H-16 | accesibilidad | baja | Panel: `CatalogoFormularioView`, `FormField`, `SelectField` | El formulario no pasaba `campo.ayuda` a los controles: la ayuda de "Tipo de unidad" y del campo nuevo del organigrama no se mostraba; con error, `aria-describedby` apuntaba a un `-hint` inexistente. | Ayuda invisible para todos; referencia ARIA colgante (WCAG 1.3.1, 3.3.2). | `:hint="campo.ayuda"` en los tres controles; el id de ayuda solo se referencia mientras se muestra. | `panel/tests/ayuda-de-campos.test.ts` (falla sin el arreglo) | corregido |

**No verificado:** NVDA y VoiceOver reales; axe sobre el panel; el resto de pantallas del panel. Sin descripción cargada la ficha se ve igual que antes.
