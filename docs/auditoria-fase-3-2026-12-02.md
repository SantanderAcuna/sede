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
