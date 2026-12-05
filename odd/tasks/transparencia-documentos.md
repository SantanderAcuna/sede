# transparencia-documentos

Objective: first slice of F9 (transparency domain): publishable documents of the 10 Ley 1712 subsections, published from the panel and read by the public site.
Branch: `feat/transparencia-documentos` (base `origin/develop` 02be441).
Delivery: ask-on-risk. Runners: `backend` → `php artisan test`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`; `panel` → `npx vitest run`, `npx vue-tsc -b`, `npx eslint .`; `sitio` → `npx vitest run`.

## Specs

- **S1** «Dominio transparencia» — build the transparency domain, starting with the documents the 10 subsections publish (LEY-02: every item says «Contenido en preparación, publicado desde el panel»).
- **S2** «Sí, opción 1» — use the package model `doc.documento`, extended only with what Ley 1712 needs: `slug`, `subseccion`, `fecha_documento` (vigencia) and `formato_abierto`. State is published or withdrawn (no editorial workflow). The pending contract entries are adjusted to this model. Versions, metadata and the 5-state flow move to F7 (`cms.*`).
- **S3** Public API: `GET /transparencia/documentos` (filters `subseccion`, `vigencia`, `formato_abierto`, `tipo`) and `GET /transparencia/documentos/{slug}`; only published and not withdrawn documents; the file download is a public route.
- **S4** Panel API: `/panel/transparencia/documentos` list, show, create, update and withdraw, behind permissions of a new module, audited with `Huella`.
- **S5** Files are `file_media` rows referenced by uuid (`ON DELETE RESTRICT`), as in the dependencia and persona photos: «file_media centraliza todas las cargas del sistema». The package table `doc.archivo` is not created; `FileMedia::enUso` knows the new column.
- **S6** Privacy and access: `sede_lectura` reads only a public view; `sede_app` has the table privileges; no personal data.

Assumptions: the 15 document types come from `ref.tipos_documento_publicable` of the package seed (Res. 1519/2020 Anexo 2 §2.4.1 y §2.4.2); no real document content is invented.

## Tasks

| ID | Specs | Route | Status | Evidence |
|---|---|---|---|---|
| T1 | S2, S5, S6 | inline | done | migration `2026_12_09_000001` (up/down/up verified; drops `doc` first because `migrate:fresh` only clears `public`): `ref.tipos_documento_publicable` + seed, schema `doc`, `doc.documento`, view, privileges |
| T2 | S3 | inline | done | `DocumentoPublico` (view model), public controller/resource/request, 3 routes; `DocumentosTransparenciaPublicosTest` 9/9 |
| T3 | S4 | inline | done | module `documentos`, policy, request, `PanelDocumentoTransparenciaService`, panel controller, 5 routes; `PanelDocumentoTransparenciaTest` 9/9 |
| T4 | S2, S3, S4 | inline | done | 6 pending operations now implemented, 2 new operations (`archivo`, panel `show`), 7 schemas; 5 `pending` left in the contract (was 11) |
| T5 | S3, S4 | inline | done | panel: `api/documentos.ts`, list and form views, route, menu, permission map, `tipos_documento_publicable` in `/panel/catalogos/referencias`; `documentos-transparencia.test.ts` 15/15. Site: `[seccion].vue` lists the published documents of the block; `documentos-transparencia.test.ts` 8/8 |
| T6 | all | inline | partial | local: Pint and PHPStan clean; backend 1406 tests, 1400 pass, 5 skipped, 1 known env failure (`CopiasDeSeguridadTest`, local `.env`); panel 872 pass, `vue-tsc` and eslint clean; site 1231 pass, typecheck clean. NOT done: CI, a live run on staging, a screen reader |

## Log

- **L1** (2026-12-05) user: «Dominio transparencia»
- **L2** (2026-12-05) user: «Sí, empieza»
- **L3** (2026-12-05) user: «Sí, opción 1»
- **L4** (2026-12-05) known limits: `FilesMediaService` stores `csv`/`json`/`xml` as `.bin` (not in its extension list), so «formato abierto» documents must be linked with `url_externa` for now; no scheduled publication; the 5-state flow, versions and metadata are F7.
