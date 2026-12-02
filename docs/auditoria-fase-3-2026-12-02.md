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
