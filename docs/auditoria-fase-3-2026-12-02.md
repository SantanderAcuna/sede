# Auditoría de cierre de la Fase 3 (2026-12-02)

Alcance: contrastar el checklist de cierre de F3 con `origin/develop` (`b38931f`), el CI, staging y las pruebas
ejecutadas. **Veredicto: F3 no está completamente realizada**; hay dos requisitos con evidencia insuficiente y
dos ítems del checklist que no se cumplen.

## Límites de esta auditoría

- **No ejecuté el backend:** el entorno tiene PHP 8.3 (el proyecto exige ^8.5) y Composer no autentica contra
  GitHub. Lo que se afirma del backend se apoya en el CI (`Backend` en verde) y en leer el código, no en haber
  corrido las pruebas. Las cifras «23 pruebas / 93 aserciones», «PHP 8.5.13» y «PHPStan/Pint limpios» del
  `verify-report` **no son verificables desde aquí**.
- No pude verificar las comprobaciones de navegadores de staging (el propio informe dice que no se vigilaron).
- **BLOQUEADO: las rutas `/home/sacunapolo/Documentos/...` no existen en este entorno** (contenedor en la nube). Usé la
  copia del diseño que está en el repositorio `elicitacion-deepseek` (`15_Diseno_Frontend`, rama de trabajo). Si la
  copia local difiere de esa, este contraste no la cubre.
- **El skill `gentle-sdd-verify` no está disponible** en esta sesión. Seguí a mano el formato de `verify-report.md`
  de las fases archivadas; no es una ejecución del skill.

## Checklist contrastado

| # | Afirmación | Evidencia | Resultado |
|---|---|---|---|
| 1 | H2 corregido y probado | `GET /panel/servidores/{persona:uuid}` en `routes/api.php`; `PanelServidorTest::test_obtiene_un_servidor_por_uuid_…`; CI `Backend` verde | **Cumple** (por CI) |
| 2 | H3 corregido y probado | `GET /panel/escalas/{id}` y `/panel/hojas-vida/{uuid}`; los formularios usan `obtener`; pruebas de `show` en `PanelEscalaTest` y `PanelHojaVidaTest` | **Cumple** (por CI) |
| 3 | H5 (RF-F3-06) incluido y probado | Rutas `/panel/servidores/{persona}/contrato`, `ContratoServidorTest`, contrato en la ficha pública | **Cumple**, con la salvedad del ítem 12 y del hallazgo A3 |
| 4 | H7 y H8 corregidos | `ServidorPublicoResource` usa `data_get`; sin `'guardado'` en el código revisado | **Cumple** (por lectura y CI) |
| 5 | H1 retirado con evidencia | Reproducido: `npm ci --dry-run` con npm 11 termina en 0 | **Cumple** |
| 6 | H4 documentado como regla | `docs/verificacion-fase-3-2026-12-02.md` y `archive-report.md`; migración sin renombrar | **Cumple** |
| 7 | OpenAPI actualizado, tipos regenerados | Rutas de contrato, escalas y hojas en `contract/openapi.yaml`; Redocly válido | **Cumple** |
| 8 | Backend, panel, sitio y contrato en verde | 7 checks verdes en `b38931f`; «Puerta visual» omitida. Reproducido: panel 772/772 y sitio 1135 (14 omitidas), tipos sin errores | **Cumple** |
| 9 | Staging desplegado y endpoints verificados | Reproducido: `/api/v1/servidores` 200, `/api/v1/hojas-vida` 200, `/api/v1/panel/servidores` 401 | **Cumple** |
| 10 | Revisión en `docs/verificacion-fase-3-2026-12-02.md` | El archivo existe; no menciona H7 ni H8 (están en `verify-report.md`) | **Cumple parcialmente** |
| 11 | Captura visual de contrato publicado en staging | No hay ninguna captura en el repositorio; `verify-report` O-02: «staging no tiene un contrato real» | **NO cumple** |
| 12 | Prueba de componente de la UI de contrato | `verify-report` O-01 admite que no existe; en `develop` ninguna prueba de panel o sitio toca los formularios o páginas de F3 | **NO cumple en `develop`**; corregido en esta rama |

## Hallazgos

| ID | Tipo | Sev. | Evidencia | Estado |
|---|---|---|---|---|
| A1 | requisito | alta | RF-F3-05: «la formación y la experiencia se **publican en la ficha**». `ServidorPublicoResource` no las incluye y la ficha del sitio no las muestra (0 coincidencias). AC-F3-05 figura PASS citando una prueba del **panel**, que no prueba publicación | **bloqueado**: no está implementado; ver preguntas |
| A2 | requisito/UI | media | La API del panel acepta formación y experiencia, pero el formulario de `develop` no tenía campos (0 usos de `ListaEditable`) | **corregido en esta rama** (`servidores-logica.ts`, formulario, 17 pruebas) |
| A3 | requisito | media | Existe `DELETE …/contrato` en el backend, pero ni el cliente `servidores.ts` ni el formulario lo usan: un contrato mal cargado no se puede retirar desde el panel | **propuesto** |
| A4 | prueba | media | T9 y T10 dicen «Vitest»; no había pruebas de frontend de F3 | **corregido en esta rama** (panel +17, sitio +12) |
| A5 | documentación | baja | `tasks.md` archivado cita `ServidorMigracionTest`, `PrivacidadServidorTest`, `ResponsableUnicoTest` y `ServidorPublicoVistaTest`, que no existen (la cobertura está en `PerEsquemaTest`) | **propuesto** (es un registro archivado; no lo reescribo) |
| A6 | documentación | baja | `docs/sdd/changes/f3-usuarios-servidores/apply-progress.md` seguía en `changes/` tras archivar (copia idéntica a la archivada) | **corregido** (eliminado) |
| A7 | consistencia | media | El `verify-report` da por cerrada la fase y marca PASS pese a A1, y su checklist cuenta como cumplidos los ítems 11 y 12 que sus propias observaciones O-01/O-02 niegan | **propuesto**: reabrir o enmendar el informe |

## Verificación de lo corregido en esta rama

```bash
cd panel && npx vitest run && npm run type-check && npm run lint
cd ../sitio && npx vitest run
```

Resultado: panel 789/789, tipos sin errores, lint 0 errores (15 avisos, el tope); sitio 1147 pasan, 14 omitidas.
Backend: no ejecutado (ver límites).

## Riesgos residuales

- A1 y A3 sin resolver: condición de cierre, decisión de José (preguntas) y CI del PR resultante.
- Cifras del backend sin reproducir: condición de cierre, CI del PR.

## Preguntas abiertas

1. A1: ¿qué campos de formación y experiencia se publican en la ficha (título, institución, año, entidad, cargo, fechas)?
   Es información personal; el requisito no lo precisa.
2. A3: ¿se debe poder retirar un contrato desde el panel? La retención documental (Ley 594/2000) sigue pendiente de jurídica.
3. ¿Se reabre F3, o se enmienda el informe de cierre y se registra A1 como deuda?

---

## Anexo B — Contraste contra el diseño `15_Diseno_Frontend` (§5.5 y §5.14)

Lo que el diseño exige para 1.5 y 1.14, frente a lo que está en `develop` (`b38931f`) y en staging.

| ID | Tipo | Sev. | Diseño exige | Evidencia de `develop` | Estado |
|---|---|---|---|---|---|
| B1 | requisito | media | 1.5.2 país, departamento y ciudad de nacimiento en la ficha | La vista `per.v_servidor_publico` y `ServidorPublicoResource` no los incluyen; la migración `2026_12_03_000001` no tiene columna `pais_nacimiento_id` | **propuesto**: falta el dato y su publicación |
| B2 | requisito | media | 1.5.4 experiencia con «Actual» si `hasta` es nulo; 1.5.3 formación en tabla | Mismo hallazgo A1: no se publican | **bloqueado** (ver A1) |
| B3 | requisito | media | 1.5.9 valor con `Intl.NumberFormat('es-CO', COP)`; spec E3: «formateada en COP» | La ficha imprime `fila.escala.valor` y `fila.contrato.valor_total` tal cual llegan; no hay `NumberFormat` | **propuesto** |
| B4 | requisito | media | Filtros «Dependencia» y «Tipo de vinculación» en el índice | El índice solo tiene búsqueda por nombre (un `v-model`, sin `<select>`). La API acepta `dependencia`, no `tipo_vinculacion` | **propuesto** |
| B5 | requisito | baja | 1.14: `mailto:` con asunto «Comentario sobre aspirante a …»; fecha `es-CO`; «Formato DAFP» | `hojas-de-vida/index.vue` usa `mailto:` sin asunto y muestra la fecha ISO; no hay campo de formato DAFP | **propuesto** |
| B6 | colisión | media | Diseño §5.5: aviso «también puede consultarse en SIGEP»; §10.2: permisos `ver\|crear\|editar\|retirar\|publicar` | La decisión D-21 descartó el SIGEP; el catálogo implementa `ver\|crear\|editar\|eliminar` (sin `publicar`). El diseño no se actualizó | **propuesto**: enmendar el diseño o el catálogo; es decisión de José |
| B7 | prueba | media | Spec E2 (rol público no puede leer `per.persona`) y E4 (30 personas, `page=2&per_page=10`) | `PerEsquemaTest` y `ServidorPublicoTest` no las ejercitan: E4 solo crea 1 persona; E2 solo prueba la vista | **propuesto** (requiere ejecutar backend) |
| B8 | documentación | baja | Spec E6 cita `/site/hojas-vida` | La ruta real es `/api/v1/hojas-vida`; `/site/*` no existe | **propuesto**: corregir la spec |
| B9 | prueba | media | Verificación en staging de la ficha | Reproducido: `/api/v1/servidores` y `/api/v1/hojas-vida` responden 200 con `total: 0`. No hay un solo servidor ni hoja publicados: ninguna ficha ni 1.14 con datos se ha visto en staging | **no verificable**: falta cargar datos de prueba |

## Alcance global del diseño

El diseño `15_Diseno_Frontend` cubre 11 módulos (filas 38-283 de la matriz). F3 cubre solo 1.5 y 1.14, del módulo 1.
En el sitio hay páginas propias únicamente para esos dos ítems dentro de Transparencia; el resto cae en
`transparencia/[seccion].vue` (un menú lateral y texto) y `PUBLICADAS.transparencia = false` mantiene el módulo fuera
del sitemap. `archive-report.md` §8 reconoce que no hay ficha F4. **Hecho: «todo el diseño» no está construido**; lo
realizado son F1, F2 y F3, y lo restante no tiene alcance aprobado.

## Veredicto actualizado

**F3 no está completamente realizada.** Con A1, A3 y B1–B5 abiertos, el PASS del `verify-report` no se sostiene contra el
diseño; con A7, la contradicción entre su checklist y sus observaciones sigue. Lo que sí está sólido y reproducido:
esquema, privacidad del documento, CRUD de panel, contrato OpenAPI, CI, y las cifras de frontend (panel 772, sitio 1135
en `develop`).

## Preguntas abiertas (añadidas)

4. B1: ¿se publica el lugar de nacimiento? Es dato personal; el diseño lo pide, pero no está en la spec RF-F3.
5. B6: ¿prevalece el diseño (`retirar`/`publicar`, aviso SIGEP) o la decisión D-21 y el catálogo actual?
6. B9: ¿se cargan en staging un servidor, un contrato y una hoja de vida de prueba para poder capturarlos?

---

## Anexo C — Actualización tras las correcciones de `develop` (2026-12-02, tarde)

Verificado contra `develop` (`c507d37`), el CI de `develop` (8 checks verdes, «Puerta visual» omitida) y staging
(`https://staging.santamarta.gov.co`, con un servidor cargado). Reproducido: panel 794 pruebas, sitio 1147 (14 omitidas).

### C.0 Límites y bloqueos (Fase 0)

- **BLOQUEADO: las rutas `/home/sacunapolo/...` no existen en este entorno.** Usé las copias del repositorio.
- **BLOQUEADO: los tres PDFs** (Guía de accesibilidad web, Kit UI 9.2, Guía de usabilidad) **no están en ningún
  repositorio accesible.** No es posible citar sus apartados. El QA-UI de este anexo se apoya en WCAG 2.1 AA mediante
  axe-core y en el Anexo 1 de accesibilidad de la matriz ITA; **no certifica** conformidad con los PDFs.
- La matriz Ley 1712 **sí** está: `docs/detalle-sede-ita/Matriz vigilancia del Cumplimiento Normativo de la Ley 1712 de 2014 - Versión 2026.xlsx`
  (hojas «Matriz ITA 2023» e «Instrucciones Generales»). Sus columnas de cumplimiento (SI/NO/N/A) están **vacías**: es una
  plantilla, no una evaluación previa.
- `gentle-sdd-verify` no existe como herramienta aquí; el informe `2026-12-02-verificacion-f3-completitud.md` declara haberlo
  ejecutado «inline». No es verificable que se haya aplicado ese skill.
- Backend no ejecutable aquí (PHP 8.3 frente a ^8.5): «48 pruebas / 362 aserciones» y «PHPStan/Pint limpios» del otro informe
  **no se reprodujeron**; se apoyan en el CI.

### C.1 Estado de los hallazgos anteriores

| ID | Estado antes | Estado ahora | Evidencia |
|---|---|---|---|
| A1 / B2 | bloqueado | **corregido** | La ficha de staging muestra «Formación académica» y «Experiencia laboral» con tablas (`caption`, `th scope`), «Actual» si `hasta` es nulo, y «No reportada» si no hay datos |
| B1 | propuesto | **corregido** | Ficha de staging: «Lugar de nacimiento: SANTA MARTA, MAGDALENA, Colombia» |
| B3 | propuesto | **corregido** | `formatoCOP` con `Intl.NumberFormat('es-CO', COP)` en la ficha |
| B4 | propuesto | **corregido** | Índice de staging: filtros «Dependencia» (14 opciones) y «Tipo de vinculación» (4) |
| B8 | propuesto | **corregido** | Alias `/api/v1/site/servidores` y `/site/hojas-vida` en `routes/api.php` |
| A2, A4, A6 | corregido | corregido | sin cambios |
| A3 | propuesto | **abierto** | `servidores.ts` solo tiene `obtenerContrato` y `actualizar`; no hay retiro de contrato en el panel |
| A5 | propuesto | **abierto** | `tasks.md` archivado conserva los 4 nombres de prueba inexistentes |
| A7 | propuesto | **parcial** | Se añadió `2026-12-02-verificacion-f3-completitud.md` como addendum; el `verify-report` archivado sigue diciendo PASS sin enmienda |
| B5 | propuesto | **abierto** | `hojas-de-vida/index.vue`: `mailto:` sin asunto, fecha ISO cruda, sin «Formato DAFP» |
| B6 | propuesto | **abierto** (decisión) | Permisos `ver\|crear\|editar\|eliminar`; el diseño pide `retirar\|publicar` y aviso SIGEP (descartado por D-21) |
| B7 | propuesto | **abierto** | Ninguna prueba ejercita `page=2` ni el rechazo directo a `per.persona` con el rol público |
| B9 | no verificable | **parcial** | Hay 1 servidor en staging; **0 hojas de vida** y sin formación, experiencia ni contrato: esas tablas nunca se han visto pobladas |

### C.2 Informe QA-UI (evidencia: axe-core 4.x contra staging, 3 páginas × escritorio 1280 px y móvil 320 px)

| Comprobación | Resultado |
|---|---|
| Violaciones WCAG 2.1 A/AA (axe) | **0** en las 6 combinaciones |
| `region` (buena práctica, moderada) | 3 nodos `.sr-only` fuera de un landmark, en las 3 páginas: viene del diseño de página, no de F3 |
| Reflow a 320 px (WCAG 1.4.10) | Sin desbordamiento horizontal (0 px) en las 3 páginas |
| Un solo `h1` por página | Cumple |
| Tablas con `caption` y `th scope` | Cumple (índice, formación, experiencia, hojas) |
| Campo de búsqueda con etiqueta | Cumple |

### C.3 Hallazgos nuevos

| ID | Tipo | Sev. | Evidencia | Corrección propuesta | Estado |
|---|---|---|---|---|---|
| C1 | usabilidad | **media** | Las **migas** de las 3 páginas repiten «Transparencia y acceso a la información pública» 3-4 veces: *Inicio > Transparencia > Transparencia > Transparencia (> Transparencia)*, en vez del nombre de la página. Medido en staging en índice, ficha y 1.14. Causa raíz: `construirMiga` → `nombreDeLaSeccion` usa el prefijo más largo del menú (`/transparencia`) para **todo** segmento que no esté en el menú; el defecto ya se corrigió para noticias, trámites y políticas (`SeccionConFicha`) pero no para estas rutas | Rotular `informacion-entidad`, `directorio-servidores` y `hojas-de-vida` con sus nombres oficiales y la ficha con el nombre del servidor. **Requiere decidir los rótulos** (no se inventan) | propuesto |
| C2 | consistencia | media | Fechas en ISO crudo: «Desde 2026-12-02» en la ficha y fecha de publicación en 1.14. El diseño pide formato `es-CO`; el COP sí se formateó | `Intl.DateTimeFormat('es-CO')` | propuesto |
| C3 | consistencia | baja | «SANTA MARTA, MAGDALENA» en mayúsculas sostenidas (vienen del catálogo DIVIPOLA) | Capitalizar al presentar | propuesto |
| C4 | prueba | media | Staging no tiene hoja de vida, formación, experiencia ni contrato: las tablas de 1.14 y de la ficha solo se han visto en estado vacío | Cargar datos de prueba y capturar | bloqueado (datos) |
| C5 | cumplimiento-normativo | media | La matriz exige, en 1.14.1, el correo para comentarios **y** la publicación de la hoja de vida; la página no se ha visto con ninguna publicada y el enlace al documento no tiene prueba de accesibilidad del PDF (Anexo 1, ítem i) | Verificar con un documento real | no verificable |

### C.4 Cobertura de la matriz Ley 1712 / ITA para F3 (filas 47-56 y 74)

| Ítem | Obligación | Implementación | Evidencia | Resultado |
|---|---|---|---|---|
| 1.5.1 | Nombres y apellidos | `nombres_apellidos` | ficha staging | **Cubre** |
| 1.5.2 | País, departamento y ciudad de nacimiento | `lugar_nacimiento` | ficha staging | **Cubre** (mayúsculas: C3) |
| 1.5.3 | Formación académica | tabla en la ficha | código; staging vacío | **Cubre en código; no visto con datos** (C4) |
| 1.5.4 | Experiencia laboral | tabla con «Actual» | código; staging vacío | **Cubre en código; no visto con datos** (C4) |
| 1.5.5 | Cargo | columna y ficha | staging | **Cubre** |
| 1.5.6 | Dependencia | columna y filtro | staging | **Cubre** |
| 1.5.7 | Correo institucional | `mailto:` | staging | **Cubre** |
| 1.5.8 | Teléfono institucional | `tel:` | staging | **Cubre** |
| 1.5.9 | Escala salarial | COP formateado | código; staging «No reportada» | **Cubre en código; no visto con datos** |
| 1.5.10 | Contrato (objeto, valor, fechas) | sección «Contrato» | código; staging «No reportado» | **Cubre en código; no visto con datos**; sin retiro desde el panel (A3) |
| 1.14.1 | Hojas de vida + correo de comentarios | página 1.14 | staging: «No hay hojas de vida publicadas» | **Cubre en código; no verificable con datos** (C4, C5) |
| Anexo 1 a-i | Accesibilidad web | axe 0 violaciones A/AA, reflow OK | C.2 | **Cubre a, d, e, f (parcial)**; g, h, i **no verificados** |

Las filas fuera de 1.5 y 1.14 (1.1-1.4, 1.6-1.13, módulos 2-11) **no están en el alcance de F3**; no se evaluaron.

## Veredicto actualizado (Anexo C)

El alcance F3 del requisito (RF-F3-01 a 10) **queda cubierto en código**, y los huecos A1, B1-B4 y B8 se corrigieron. **No se puede
declarar la fase cerrada** mientras estén abiertos C1 (migas), C4 (nada visto con datos reales), A3, B5, B6 y B7. Ningún
cumplimiento frente a los tres PDFs es verificable.

## Qué falta por corregir (ordenado)

1. **C1 migas** (usabilidad, media): decidir los rótulos y corregir `construirMiga`. Afecta a las 3 páginas.
2. **C2 fechas es-CO** y **B5** (asunto del `mailto:`, «Formato DAFP»): ajuste de presentación.
3. **A3** retiro de contrato en el panel (requiere decisión sobre retención, Ley 594/2000).
4. **B7** pruebas de `page=2` y de aislamiento del rol público (requieren backend; las valida el CI).
5. **C4/C5** cargar en staging una hoja de vida, formación, experiencia y contrato de prueba, y capturar.
6. **A5/A7** enmendar `tasks.md` y el `verify-report` archivados.
7. **B6** decidir permisos `retirar|publicar` y aviso SIGEP (diseño frente a D-21).
8. **C3** capitalización de DIVIPOLA.
9. Aportar los tres PDFs para poder emitir el QA-UI normativo.

---

## Anexo D — Correcciones tras las decisiones de José (2026-12-02)

Decisiones: rótulos de migas de la matriz ITA; retiro lógico de contrato con motivo; mantener D-21 y el catálogo de permisos.

| ID | Estado | Qué se hizo y cómo se verifica |
|---|---|---|
| C1 migas | **corregido** | `sitemap.ts` registra «Información de la entidad», «Directorio de servidores públicos, empleados o contratistas» y «Publicación de hojas de vida»; `construirMiga` da prioridad al rótulo registrado sobre el heredado de la sección; la ficha termina en el nombre del servidor (reutiliza la lectura del middleware, sin consulta extra). Pruebas: `miga-de-pan.test.ts` (+5). **Pendiente: confirmar en staging tras el despliegue** |
| C2 / B5 fechas y `mailto` | **corregido** | `utils/formato-es-co.ts` (fecha sin hora en UTC, con hora en Bogotá); asunto «Comentario sobre aspirante a {cargo}». Pruebas: `formato-es-co.test.ts`, `paginas-servidores.test.ts`. «Formato DAFP» **no** se implementó: no estaba en la decisión |
| C3 capitalización | **corregido** | `nombrePropio` en el lugar de nacimiento |
| A3 retiro de contrato | **corregido** | Backend: `RetirarContratoRequest` (motivo obligatorio, 3-500), el controlador lo guarda; contrato OpenAPI con `requestBody` y 422. Panel: botón «Retirar contrato» (solo con contrato publicado y permiso `servidores.eliminar`), modal con motivo, aviso. Pruebas: `ContratoServidorTest` (422 sin motivo, motivo guardado, registro conservado, deja de publicarse) y 6 de panel. **Backend no ejecutado aquí** |
| B6 permisos y SIGEP | **resuelto (documentación)** | Se mantiene D-21 y el catálogo; `diseño-01` §5.5 y §10.1 enmendados en `elicitacion-deepseek` (commit `44cefdc`): `eliminar` es el retiro lógico y no hay permiso `publicar` aparte |
| B7 E2 / E4 | **corregido (sin ejecutar)** | `PerPrivilegiosTest` (E2: `sede_lectura` no lee tablas ni columnas sensibles de `per`, sí las dos vistas) y `ServidorPublicoTest::test_la_segunda_pagina_…` (E4: 30 publicados + 1 retirado, `page=2`, total 30). Validan el CI |
| A5 / A7 | **corregido** | `tasks.md` y `verify-report.md` archivados llevan una enmienda explícita |

### Verificado en esta tanda

| Comprobación | Resultado |
|---|---|
| Panel: Vitest, `vue-tsc`, ESLint | 800 pruebas; tipos sin errores; 0 errores (15 avisos, el tope) |
| Sitio: Vitest, `nuxt typecheck`, stylelint (`app/assets/css/*.css`), `nuxt build` | 1160 pruebas (14 omitidas); sin errores; build correcto |
| Contrato: Redocly 2.55.0 | válido, 29 avisos (los mismos que `develop`) |
| Backend | **no ejecutable aquí** (PHP 8.3 frente a ^8.5); `php -l` limpio en los 5 archivos tocados |
| Captura visual (`scripts/captura-visual.mjs`) | **no ejecutada**: la corre la «Puerta visual» del CI en el PR. Los cambios son de texto y formato, no de diseño |

### Observación nueva (sin corregir)

`RolesBaseDeDatos::aplicar()` concede por defecto `SELECT` a `sede_lectura` en las tablas **futuras** de todo esquema, `per`
incluido; la regla que lo revierte corre en el siguiente `aplicar()`. Una tabla nueva de `per` sería legible por ese rol hasta
entonces. `PerPrivilegiosTest` cubre solo las tablas actuales.

### Pendiente real

1. **C4/C5:** cargar en staging una hoja de vida, formación, experiencia y contrato de prueba y capturar la ficha poblada (necesita datos de prueba, que no puedo crear).
2. Confirmar C1 en staging tras el despliegue.
3. Los tres PDFs (accesibilidad, kit UI, usabilidad) para emitir el QA-UI normativo.
4. «Formato DAFP» en 1.14, si José lo quiere.

---

## Anexo E — Estado a 2026-12-03 (verificado en staging y en `origin/develop` `0dff039`)

Sustituye, para el cierre de la fase, el «Veredicto actualizado (Anexo C)» y la lista «Qué falta por corregir», que quedaron
desactualizados frente al Anexo D (C1, C2, C3, A3, A5, A7, B5, B6 y B7 ya están corregidos).

| # | Pendiente de cierre | Estado verificado | Bloquea |
|---|---|---|---|
| 1 | Datos reales para 1.5 y 1.14 | **No cumple.** `GET /api/v1/servidores`: 32 servidores, 0 con formación, 0 con experiencia, 0 con contrato. `GET /api/v1/hojas-vida`: 1 hoja de vida publicada, de aspecto de prueba. | Sí |
| 2 | Captura de la ficha poblada | **No cumple:** ninguna ficha tiene contrato, formación o experiencia. | Sí |
| 3 | C1 (migas) en staging | **Cumple.** Directorio, ficha y 1.14 muestran `Inicio > Transparencia y acceso a la información pública > Información de la entidad > {página}`; la ficha termina en el nombre del servidor. | No |
| 4 | QA-UI normativo contra los PDFs | Los tres PDF **existen** en `/home/sacunapolo/Documentos/AUDITORIA`; el contraste formal criterio por criterio sigue sin hacerse. | Sí |
| 5 | Lector de pantalla y contraste | **Parcial.** `axe-core` (WCAG 2.0, 2.1 y 2.2 A y AA) sin violaciones en las 3 páginas de F3 a 1280, 375 y 320 px, sin desplazamiento horizontal. Contraste medido a mano en la tabla móvil: 15,4:1 (texto) y 8,5:1 (enlaces). Sin NVDA ni VoiceOver. | Sí |
| 6 | Texto accesible del organigrama de procedimientos (H-04) | **Código desplegado** (columna `organigrama_descripcion`, campo en el panel, párrafo en la ficha). **Sin contenido:** lo debe redactar la Entidad. | Sí (contenido) |
| 7 | Cierre documental | `archive-report.md` enmendado (2026-12-03); este anexo reemplaza el veredicto del Anexo C. | No |
| 8 | H4: fecha de la migración `per` | Regla documentada en `docs/verificacion-fase-3-2026-12-02.md`; no se renombra sin ventana controlada. | No |
| 9 | Formato DAFP en 1.14 | No implementado (opcional, sin decisión). | No |

**Veredicto:** F3 **no se puede declarar cerrada**. Lo que queda abierto son los ítems 1, 2, 4, 5 y 6, que dependen de datos y contenido de la
Entidad o de pruebas con lector de pantalla real; ya no depende de hallazgos de código.

