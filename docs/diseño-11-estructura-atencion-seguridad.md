# Diseño 11 — Estructura global del sitio, accesibilidad, atención y servicios (PQRSD), noticias y seguridad

**Filas de la matriz cubiertas:** 6-14 (Anexo 1, accesibilidad), 17-36 (top bar, pie de página, políticas, menús),
248-272 (menú Atención y servicios, formulario PQRSD), 274 (noticias), 276-278 (Anexo 3, seguridad), 280-283 (informe adicional de solicitudes).
**Por qué existe este documento:** la auditoría de coherencia del 2026-12-01 encontró que esas 62 filas no tenían diseño por
módulo (hallazgo E-01). Los documentos 01 a 10 cubren las filas 38-246.
**Regla común:** el panel hace el CRUD (lista, nuevo, editar, retirar, publicar); el sitio solo muestra `index` y `show`
(`diseño-00-sistema-diseno.md` §3). Todo contenido se crea en el panel.
**Convención de evidencia:** «Verificado» = observado en la BD de `validate.sh`, en `sede/panel/src/router/index.ts`
o en `sede/sitio/app/pages`. Lo demás va marcado NO VERIFICADO.

## 1. Hallazgos de la auditoría de coherencia

| ID | Tipo | Severidad | Ubicación | Evidencia | Impacto | Corrección | Verificación | Estado |
|---|---|---|---|---|---|---|---|---|
| E-01 | Consistencia | Alta | `15_Diseno_Frontend/README.md` tabla de documentos (filas 38-246) | `SELECT count(*) FROM ita.requisito WHERE NOT es_encabezado AND (fila_excel < 38 OR fila_excel > 246)` → 62 filas sin documento | Un tercio de las exigencias de la sede (accesibilidad, pie de página, PQRSD, seguridad) no tenía diseño ni trazabilidad al panel y al sitio | Este documento y su fila en el README | La tabla del §3 lista cada fila 6-36, 248-278 y 280-283 | CORREGIDO |
| E-02 | Seguridad | Alta | `per.formacion_academica`, `per.experiencia_laboral`, `per.hoja_vida_publicada`, `per.vinculacion`, `per.vinculacion_contrato` | Prueba del 2026-12-01: persona sin `fecha_publicacion` + formación con `fecha_publicacion` → `sede_lectura` veía 1 fila de formación | La formación de una persona no publicada era legible por el rol público | `PUBLICATION_EXTRA` en `gen_rls.py` hereda la visibilidad del padre (`EXISTS` sobre `per.persona` o `per.vinculacion`) | Aserción «H-14» en `publico_smoke.sql` (0 filas con persona no publicada; 1 fila con persona publicada) | CORREGIDO |
| E-03 | Documentación | Media | `diseño-01` líneas 56, 67, 93, 304, 537, 589, 598 | Marcan 1.5 y 1.14 como BLOQUEADO por H-01; H-01 se resolvió con `per.v_servidor_publico` y `per.v_hoja_vida_publica` | Estado contradice la BD | Estados cambiados a «LISTO en BD» y nombre de vista corregido | `grep BLOQUEADO diseño-01` ya no lista 1.5 ni 1.14 | CORREGIDO |
| E-04 | Seguridad | Informativa | `pqrsd`, `ciu`, `seg`, `ita`, `cms` | `has_table_privilege('sede_lectura', …)` → 0 de 14, 1, 12, 4 y 57 tablas legibles; `atn.agenda_cita` no legible | El formulario PQRSD (documento, correo, teléfono) no es legible desde el sitio | Ninguna; se documenta como control existente | Consulta repetible en `validate.sh` paso 4 | VERIFICADO |
| E-05 | Requisito | Crítica | `sede/sitio/app/pages/realizar-una-peticion.vue` líneas 563-570 y 1447-1460; `sede/backend/routes/api.php` | La función `enviar()` declara «Enviar no radica nada»; el aviso dice «Su solicitud no ha sido enviada ni registrada»; `grep "Route::post(.*pqrsd\|peticion\|solicitud"` en `backend/routes` → 0 | Filas 252 (acuse de recibo), 255 (seguimiento) y 257 (integración) incumplidas: ninguna PQRSD llega a la entidad por la sede | Endpoint de radicación en el API que escriba `pqrsd.solicitud` (rol `sede_app`), devuelva `radicado_anio`/`radicado_consecutivo` y `codigo_seguimiento`, y envíe el acuse (`pqrsd.acuse_recibo`) | Prueba de integración: POST válido → 201 con radicado; fila en `pqrsd.solicitud`; acuse registrado | CORREGIDO (sede rama `fix/sitio-accesibilidad-kit`, 741de3f backend + 8df4eb2 sitio; verificador independiente: bloqueo B1 corregido) |
| E-06 | Colisión | Alta | `realizar-una-peticion.vue` líneas 120-150 (modelo `DatosDelFormulario`) vs `pqrsd.solicitud` | El modelo del sitio tiene `direccion` pero no barrio/vereda/corregimiento, municipio/distrito ni país (`grep -c -E "barrio\|vereda\|municipio\|pais"` → 0); la tabla sí tiene `barrio_vereda`, `municipio`, `pais`; la fila 267 los exige | El formulario no cumple la fila 267 y la BD recibiría esas columnas vacías | Añadir los tres campos al paso de datos de contacto, con país por defecto Colombia | Prueba de componente: los tres campos existen con `<label>` asociado y se envían | CORREGIDO (sede rama `fix/sitio-accesibilidad-kit`, aefbb06) |
| E-07 | Seguridad | Alta | Fila 254 (antispam); `realizar-una-peticion.vue`; `pqrsd.solicitud.captcha_superado`, `score_spam` | `grep -c -i -E "honeypot\|captcha\|turnstile"` en la página → 0; la BD ya tiene las columnas para registrarlo | Sin mecanismo antispam en el formulario; solo hay `throttle` en lecturas públicas | Campo trampa invisible y accesible; si se usa CAPTCHA, con alternativa no visual (WCAG 1.1.1, Perc. 1.1 de la guía) + límite de tasa en el endpoint de E-05; guardar el resultado en `captcha_superado` y `score_spam` | Prueba: envío con el campo trampa lleno → 422 y ninguna fila | CORREGIDO (sede rama `fix/sitio-accesibilidad-kit`, 741de3f + 8df4eb2) |
| E-09 | Requisito | Media | Formulario y backend PQRSD | Fila 261: «(Petición, Queja/Reclamo, Solicitud de Información, Denuncia, Sugerencia/ Propuesta)»; ninguna de las dos capas ofrecía «Solicitud de información» | Quien pide información pública tenía que disfrazarla de petición | Opción, enum, CHECK y contrato | `test_radica_una_solicitud_de_informacion` y `formulario-pqrsd.test.ts` | CORREGIDO (sede, 741de3f + 8df4eb2); la tarjeta en `pqrsd.vue` queda pendiente de autorización |
| E-08 | Requisito | Alta | `sede/sitio/app/pages/seguimiento.vue` | La página solo renderiza `<SeccionEnPreparacion>`; su comentario dice que la consulta «aún no está construida» | Fila 255 (seguimiento en línea) incumplida | Consulta por `codigo_seguimiento` que devuelva estado y fechas desde `pqrsd.evento`, sin datos del solicitante; depende de E-05 | Prueba: código válido → estado; código inexistente → mensaje sin revelar si existe | CORREGIDO (sede rama `fix/sitio-accesibilidad-kit`, 741de3f + 8df4eb2) |

## 2. Reglas de esta sección del sitio

- **Contenido solo publicado:** el sitio lee únicamente filas con `fecha_publicacion <= now()` y `retirado_en IS NULL`; las
  tablas hijas heredan la visibilidad de su padre (E-02).
- **Datos de ciudadanos:** nunca se leen desde el sitio. El formulario PQRSD escribe por el API con el rol de aplicación.
- **Una fuente por dato (S9):** contactos, dirección y horarios salen de `ent.sede`, `ent.contacto`, `ent.horario_atencion`;
  el pie de página (`cms.pie_contacto`) los referencia y no los copia.

## 3. Matriz de filas, tablas, panel y sitio

| Filas | Exigencia | Tablas (de `ita.requisito_campo`) | Panel (CRUD) | Sitio (index / show) | Estado |
|---|---|---|---|---|---|
| 6-14 | Anexo 1: texto alternativo, subtítulos, contraste y 12 pt, código ordenado, formularios claros, orden de tabulación, control de movimiento, lenguaje claro, documentos accesibles | `acc.criterio`, `acc.evaluacion`, `acc.certificado`, `acc.recurso_multimedia`, `cms.medio`, `cms.pagina_version`, `doc.documento` | Verificación y evidencia de cada criterio por el responsable de accesibilidad: NO VERIFICADO en `router/index.ts` (sin ruta de accesibilidad) | `accesibilidad.vue` existe en el sitio; declaración pública por criterio | Parcial |
| 17 | Top bar con enlace al Portal Único del Estado | `cms.menu`, `cms.menu_item`, `cms.ubicacion_menu` | Menús: `contenido/menus` (lista, nuevo, editar) existe | Barra superior en todas las páginas | LISTO en panel |
| 18-21 | Pie de página: logos Portal Único y marca país, nombre de la entidad, redes sociales | `cms.pie_pagina`, `cms.pie_red_social`, `ref.redes_sociales`, `ent.entidad` | NO VERIFICADO (sin ruta de pie de página en el router) | Pie común | Por construir |
| 22-27 | Datos de contacto: conmutador, línea gratuita, línea anticorrupción, canales de atención, correo de notificaciones judiciales | `cms.pie_contacto`, `ent.contacto` | `configuracion/catalogos/contactos` existe | Pie y `atencion.vue` | LISTO en panel |
| 28 | Enlace al mapa del sitio | `cms.pagina`, `cms.pie_pagina` | Páginas (NO VERIFICADO) | `mapa-del-sitio.vue` existe | LISTO en sitio |
| 29-33 | Políticas: términos, privacidad y datos personales, derechos de autor, otras | `ent.politica_web`, `cms.pie_enlace`, `ref.tipos_politica_web` | `configuracion/politicas` (lista, nueva, editar por `slug`) existe | `politicas/index.vue` y `politicas/[slug].vue` existen | LISTO |
| 34-36 | Menús de Transparencia, de Atención y servicios y de Participa | `cms.menu`, `cms.menu_item`, `cms.ubicacion_menu` | `contenido/menus` existe | Menú principal | LISTO en panel |
| 248 | Trámites, otros procedimientos y consultas de acceso a la información | `tram.tramite`, `ref.categorias_tramite` | `tramites` (lista, nuevo, editar) existe | `tramites/index.vue` y `tramites/[slug].vue` existen | LISTO (ver `diseño-05`) |
| 249-250 | Canales oficiales de atención y agenda de citas presenciales | `atn.canal_oficial`, `tram.canal_tramite`, `atn.agenda_cita`, `tram.punto_atencion` | Sin ruta en el router | `atencion.vue` y `sedes.vue` existen | Por construir en panel |
| 251-259 | PQRSD, condiciones técnicas: acuse de recibo, validación de campos, antispam, seguimiento en línea, mensaje de falla, integración, dispositivos móviles, seguridad digital | `pqrsd.solicitud`, `pqrsd.acuse_recibo`, `pqrsd.campo_formulario`, `pqrsd.evento`, `pqrsd.incidente_sistema` | Bandeja de PQRSD para funcionarios: sin ruta en el router (NO VERIFICADO) | `pqrsd.vue` y `realizar-una-peticion.vue` existen pero no radican (E-05); `seguimiento.vue` está en preparación (E-08); sin antispam (E-07) | INCUMPLE |
| 260-272 | Formulario PQRSD: tipo, nombre o razón social (o queja anónima), tipo y número de documento, modalidad de respuesta, correo, dirección, teléfono, objeto, anexos, aceptación de condiciones, botón Enviar | `pqrsd.solicitud`, `pqrsd.campo_formulario`, `ciu.ciudadano`, `pqrsd.condicion_queja_anonima`, `pqrsd.anexo` | La entidad configura los campos en `pqrsd.campo_formulario` (pantalla por construir) | Formulario público en `realizar-una-peticion.vue`; faltan barrio/vereda, municipio y país (E-06) | Parcial |
| 274 | Sección de noticias | `cms.noticia`, `cms.categoria_noticia`, `cms.estado_contenido` | `contenidos/noticias` (lista, nueva, editar por `uuid`) existe | `noticias/index.vue` y `noticias/[slug].vue` existen | LISTO |
| 276-278 | Anexo 3: política de seguridad digital, MSPI, incidentes de seguridad | `seg.sistema_gestion_seguridad`, `seg.evaluacion_control`, `seg.incidente`, `seg.incidente_reporte`, `ref.controles_anexo3` | Sin ruta en el router | Sin lectura pública (esquema `seg` cerrado al rol público); se reporta a MinTIC, no se publica | Por construir en panel |
| 280-283 | Informe de solicitudes: recibidas, trasladadas, tiempo de respuesta, accesos denegados | `pqrsd.informe_periodico`, `pqrsd.respuesta`, `pqrsd.traslado`, `pqrsd.denegacion_acceso` | Sin ruta en el router | Solo agregados en el sitio (cantidades, nunca datos del solicitante) | Por construir |

## 4. Diseño de las vistas (descriptivo)

### 4.1 Páginas públicas

- **Pie de página:** tres columnas (identidad y redes; contacto; políticas y mapa del sitio). Los datos de contacto se leen
  de `ent.contacto` y `ent.sede`. Debe verse completo con zoom al 200 % sin desplazamiento horizontal.
- **Declaración de accesibilidad (`accesibilidad.vue`):** lista de criterios del Anexo 1 con su estado y la fecha de la última
  evaluación (`acc.evaluacion`). El sitio no muestra el nombre de la persona evaluadora (`evaluado_por` es dato personal).
- **Formulario PQRSD:** un campo por fila de `pqrsd.campo_formulario`; etiqueta visible asociada a cada campo; error junto al
  campo y resumen al inicio; acuse de recibo con número de radicado; opción de queja anónima. El mensaje de falla del sistema
  (fila 256) se muestra con la misma estructura de alerta del Kit UI.
- **Seguimiento (`seguimiento.vue`):** consulta por número de radicado y código; muestra estado y fechas, sin datos del
  solicitante.

### 4.2 Pantallas del panel (por construir salvo indicación)

| Pantalla | Operaciones | Datos que escribe |
|---|---|---|
| Campos del formulario PQRSD | lista, nuevo, editar, retirar | `pqrsd.campo_formulario` |
| Bandeja de PQRSD | lista, ver, asignar, responder, prorrogar, trasladar | `pqrsd.solicitud`, `pqrsd.respuesta`, `pqrsd.prorroga`, `pqrsd.traslado` |
| Informe periódico de solicitudes | lista, nuevo corte, publicar | `pqrsd.informe_periodico` |
| Evaluación de accesibilidad | lista, nueva evaluación, adjuntar evidencia | `acc.evaluacion`, `acc.certificado` |
| Controles y incidentes de seguridad | lista, nuevo, editar | `seg.evaluacion_control`, `seg.incidente` |

## 5. Verificación de este documento

| Afirmación | Comando o fuente | Resultado del 2026-12-01 |
|---|---|---|
| 62 filas sin diseño antes de este documento | consulta de E-01 | 62 |
| Esquemas de datos ciudadanos cerrados al sitio | `has_table_privilege('sede_lectura', …)` por esquema | `pqrsd` 0/14, `ciu` 0/1, `seg` 0/12 |
| Páginas del sitio existentes | `find sitio/app/pages` | `pqrsd`, `realizar-una-peticion`, `seguimiento`, `atencion`, `sedes`, `accesibilidad`, `mapa-del-sitio`, `politicas/*`, `noticias/*`, `tramites/*` |
| Rutas del panel existentes | `router/index.ts` | menús, políticas, noticias, carrusel, sedes, contactos, dependencias, trámites, usuarios, auditoría |

## 5bis. Descargas y multimedia de esta sección

- Documentos (políticas en PDF, anexos de PQRSD, informes de solicitudes, certificados de accesibilidad) se descargan por
  `doc.v_documento_publico`: el enlace muestra nombre, formato y peso, como en `diseño-00` §5. El anexo que adjunta un
  ciudadano en PQRSD (`pqrsd.anexo`) **nunca** se publica.
- Fila 14 (Anexo 1): cada documento descargable debe ser accesible; el panel exige marcarlo al subirlo (`acc.evaluacion`; regla de diseño, por construir).
- Fila 7: los videos llevan subtítulos y audiodescripción (`acc.recurso_multimedia`); el panel no permite publicar un video
  sin pista de subtítulos (regla de diseño; por construir en el panel).

## 5ter. Cotejo con Montería (consulta del 2026-12-01 con `curl` a `https://www.monteria.gov.co/`)

| Elemento | Montería (observado) | Sede Santa Marta (diseño) | Decisión |
|---|---|---|---|
| Top bar GOV.CO y barra de accesibilidad | Enlace a `https://www.gov.co/` y hoja `bloqueAccesibilidad.min.css` presentes | Igual (Kit UI) | Adoptar |
| Pie: dirección, horario, línea de atención, anticorrupción, notificaciones judiciales, correo de atención, redes, mapa del sitio | Presentes en el texto del pie | Filas 18-28 | Adoptar |
| Pie: línea gratuita (fila 24) | No aparece en el texto del pie | Obligatoria: se muestra desde `ent.contacto` | Corregir (no copiar) |
| Pie: políticas separadas (filas 30-32) | Un solo enlace «Políticas y Términos de Uso» | Tres enlaces (términos, privacidad, derechos de autor) desde `ent.politica_web` | Corregir (no copiar) |
| Logo de marca país (fila 19) | Enlace a `https://www.colombia.co/` presente | Igual | Adoptar |
| Formulario PQRSD | Sistema externo `https://tamias.monteria.gov.co/pqrsdf` (HTTP 200); sus campos se cargan por JavaScript y no se pudieron leer con `curl` | Formulario propio en la sede (filas 260-272) | NO VERIFICABLE el contenido de Montería |
| Noticias | `https://monteria.gov.co/publicaciones/noticias/?tema=0` (index con filtro por tema) | `noticias/index.vue` con filtro por categoría y `noticias/[slug].vue` | Adoptar el filtro |

## 6. Pendientes y no verificado

- Verificado el 2026-12-01: `realizar-una-peticion.vue` contiene tipo de solicitud, anónima, persona natural/jurídica, documento, correo, teléfono, dirección, objeto, anexos, aceptación y botón Enviar (filas 261-266, 268-272); fallan E-05 a E-08.
- Por construir en el panel: pie de página, campos del formulario PQRSD, bandeja de PQRSD, informe de solicitudes, accesibilidad, seguridad.
- Decisión abierta: si la declaración de accesibilidad se publica por criterio o solo con el resultado global.
