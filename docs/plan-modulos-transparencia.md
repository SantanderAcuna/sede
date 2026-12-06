# Plan: dominio de transparencia completo

Fecha: 2026-12-05. Decisión de José: se construyen **todos** los módulos de transparencia, sin dejar ninguno,
y `/panel/mfa` queda **para el final**, cuando todo lo demás esté construido y él decida.

**Orden global (D-25, `docs/sdd/decisiones/2026-12-05-decisiones-cms.md`):** primero el **CMS editorial completo**
(F7, `docs/sdd/specs/f7-cms-editorial.md`), después el **modelo ITA** y, por último, los módulos de transparencia de
este plan. Los módulos publican y se administran desde el CMS. Este documento queda como la hoja de ruta de lo que
viene después de F7.

Fuentes: `15_Diseno_Frontend/diseño-01…11`, la matriz Ley 1712 2026, `contract/openapi.yaml`,
`04_BD_PostgreSQL18/02_tables.sql`, `16_Plan_Correccion_Sede_Actual.md` (fases F9 a F13) y
`docs/auditoria-ley-1712-fila-por-fila-2026-12-04.md`.

## Revisión del plan (2026-12-05)

Se contrastó el plan con las fuentes antes de construir. Cambios frente a la primera versión:

1. **Las cifras por módulo se recontaron.** El documento de auditoría parte 42 filas en varias líneas (celdas con
   saltos de línea); contadas completas, suman 17 cumplen + 57 parciales + 187 no cumplen + 7 no verificables = 268.
2. **El módulo 0 no inventa un catálogo.** El paquete ya trae el modelo ITA: `ita.requisito` (una fila por ítem de
   la matriz, con `fila_excel`), `ita.requisito_campo` (a qué tabla y columna corresponde cada ítem),
   `ita.evaluacion` (estado y evidencia por vigencia) e `ita.discrepancia`; y `act.registro_publicacion` con
   `ref.secciones_transparencia` (12 secciones) para registrar dónde se publica cada documento.
3. **Se retiró la afirmación de que «la mayoría de las filas pasan a cumple»**: no hay evidencia que la respalde.
   Lo verificable es que el vínculo documento ↔ ítem permite *medir* y *evidenciar* cada fila.
4. **`/transparencia/directorio` es el directorio de servidores (1.5)**, que ya existe en `/servidores`; no es el
   directorio de entidades (1.6).
5. **Faltaban frentes del plan 16 / matriz**: informes de solicitudes de acceso (filas 280-283), agenda de citas
   (fila 250), interoperabilidad (`interop.*`) y autoevaluación de accesibilidad (`acc.*`).
6. **Dependencia con F7**: en el plan 16, F9 a F13 dependen de F7 (CMS, `cms.*`), que no está construido. Una versión
   anterior de este plan proponía avanzar sin F7; **José lo descartó el 2026-12-05 (D-25)**: el CMS se construye
   primero. Las versiones, los metadatos y el flujo de siete estados llegan con F7.

## Qué ya existe

| Pieza | Estado |
|---|---|
| Documentos publicables (`doc.documento`), API pública, panel y sitio | Fusionado (#926). Base de los módulos que publican documentos |
| Subsecciones y búsqueda (`/transparencia/subsecciones`, `/buscar`) | Fusionado (#922) |
| Directorio de servidores (1.5), hojas de vida (1.14), dependencias, organigrama, contactos, sedes, entes | Construido (F1 a F3) |
| Trámites (módulo 5), PQRSD parcial, políticas y pie de página | Construido |

## Estado de la matriz por módulo (medido en la auditoría del 2026-12-04)

| Módulo | Filas | Cumple | Parcial | No cumple | No verif. |
|---|---|---|---|---|---|
| Accesibilidad, identidad visual y políticas (6-36) | 27 | 10 | 13 | 0 | 4 |
| 1 Información de la entidad (38-74) | 37 | 0 | 20 | 17 | 0 |
| 2 Normativa (75-88) | 14 | 0 | 0 | 14 | 0 |
| 3 Contratación (89, 91-100) | 11 | 0 | 0 | 11 | 0 |
| 4 Planeación, presupuesto e informes (101-134) | 34 | 0 | 0 | 34 | 0 |
| 5 Trámites (135-139) | 5 | 5 | 0 | 0 | 0 |
| 6 Participa (140-189) | 50 | 0 | 1 | 49 | 0 |
| 7 Datos abiertos (190-229) | 40 | 0 | 0 | 40 | 0 |
| 8 Grupos de interés (230-232) | 3 | 0 | 0 | 3 | 0 |
| 9 Reporte específico (233) | 1 | 0 | 0 | 1 | 0 |
| 10 Tributaria (234-246) | 13 | 0 | 0 | 13 | 0 |
| Atención, noticias y anexos (247-283) | 33 | 2 | 23 | 5 | 3 |
| **Total** | **268** | **17** | **57** | **187** | **7** |

## Frentes por construir

| # | Frente | Filas | Esquemas del paquete | Contrato pendiente |
|---|---|---|---|---|
| 0 | **Modelo ITA y vínculo documento ↔ ítem**: carga de `ita.requisito` desde la matriz, registro de publicación, evaluación por ítem | las 268 | `ita.*`, `act.registro_publicacion`, `ref.secciones_transparencia` | — |
| 1 | Información de la entidad: lo que falta (funciones, mapas de procesos, directorio de entidades, agremiaciones, formularios y protocolos, decisiones, calendario de actividades, entes de control) | 39, 41, 57-58, 60-63, 65-73 | `ent.*`, `atn.*`, `inf.enlace_ente_control` | `/transparencia/directorio` (alias del directorio de servidores existente, o retirarlo) |
| 2 | Normativa: normas, búsqueda y proyectos para comentarios | 75-88 | `norm.*` (7) | — |
| 3 | Contratación: PAA, contratos, ejecución, manual, pliegos | 89, 91-100 | `contr.*` (8) | — |
| 4 | Planeación, presupuesto e informes | 101-134 | `plan.*` (8), `inf.*` (11) | — |
| 5 | Trámites | 135-139 | `tram.*` | ya construido |
| 6 | Participa: seis fases | 140-189 | `part.*` (29) | — |
| 7 | Datos abiertos e instrumentos de gestión de la información | 190-229 | `act.*` (11), `da.*` (5), `gi.*` (1) | — |
| 8 | Información para grupos de interés | 230-232 | `esp.grupo_interes` | — |
| 9 | Reporte de información específica | 233 | `esp.normativa_especial` | — |
| 10 | Información tributaria y calendario | 234-246 | `trib.*` (4) | `/transparencia/calendario-tributario` |
| 11 | Informes de solicitudes de acceso, agenda de citas y seguridad digital | 250, 276-278, 280-283 | `pqrsd.*`, `atn.*`, `inf.informe_trimestral_acceso` | — |
| 12 | Interoperabilidad y autoevaluación de accesibilidad | transversal | `interop.*` (10), `acc.*` (4) | — |
| 13 | Alertas de publicación y tablero ITA interno | todas | `ita.*`, `act.registro_publicacion` | `/panel/alertas`, `/panel/ita/tablero` |
| 14 | `/panel/mfa` | — | — | `/panel/mfa`: **al final, decide José** |

## Orden (D-25)

0. **F7 · CMS editorial completo** (`docs/sdd/specs/f7-cms-editorial.md`), por fases con aprobación de José entre
   fase y fase. Incluye el panel y el sitio, y migra el contenido existente.
1. **Frente 0 · modelo ITA** y vínculo documento ↔ ítem: deja medible cada fila de la matriz.
2. **Frentes 2, 3 y 4**: son los que más filas aportan (59) y reutilizan los documentos.
3. **Frente 10** (con el calendario tributario), después **8 y 9**, que son pequeños.
4. **Frente 7** y **frente 6** (el más grande: 29 tablas, 50 filas).
5. **Frente 11 y frente 1**, incluido el directorio.
6. **Frente 12 y frente 13**, porque las alertas y el tablero necesitan los datos de los demás.
7. **Frente 14** (`/panel/mfa`), cuando José lo decida.

## Cómo se construye cada frente

Mismo patrón del primer corte, sin excepciones:

- Arquitectura **Controller → FormRequest → Service → Repository → Model**, con contrato e implementación de
  service y repository, DTO para entradas largas y excepciones de dominio para la ausencia.
- Migración con `DROP SCHEMA IF EXISTS … CASCADE` previo (`migrate:fresh` solo limpia `public`), vista pública
  `security_invoker`, privilegios de `sede_lectura` solo sobre la vista, sin datos personales.
- Panel: permisos propios, auditoría con `Huella`, retiro lógico con motivo.
- Contrato OpenAPI actualizado; el CI valida con Redocly y regenera los tipos.
- Pruebas HTTP y unitarias; sitio y panel con sus pruebas.
- Seguimiento del frente en `docs/` y en español; un PR por frente; fusión solo con el CI en verde.

## Colisiones y riesgos ya detectados

- `/transparencia/directorio` repite lo que ya publica `/servidores` (F3): decidir alias o retiro.
- El contrato describe un `DocumentoItem` con flujo de cinco estados, versiones y metadatos; lo construido usa
  publicado o retirado. Versiones y metadatos quedan para F7.
- `FilesMediaService` guarda `csv`, `json` y `xml` como `.bin`: el frente 7 (datos abiertos) lo necesita resuelto.
- `doc.documento.subseccion` (número 1 a 10) y `ref.secciones_transparencia` (12 secciones) son dos clasificaciones
  distintas: el frente 0 debe decidir cuál manda para no duplicar la fuente.
- `contr.contratista` y `part.*` guardan datos de personas: la decisión C-01 (solo NIT de jurídicas) y la política de
  la Ley 1581 aplican antes de publicar.

## Límites

- Los documentos y datos reales los carga la Entidad; el código solo deja el mecanismo.
- No hay prueba con lector de pantalla ni en staging hasta promover.
