# accesibilidad-cms

Objective: serve the accessibility declaration from the CMS (F7.8, third cut).
Branches: `feat/cms-accesibilidad-base` (T1), then the page (T2), base `develop`.
Delivery: ask-on-risk. Runners: `sitio` and `panel` → `npx vitest run`, type check; `backend` → `php artisan test`, pint, phpstan.

## Specs

- **S1** Text, notice and table blocks resolve `{entidad.nombre}`, `{entidad.nit}` and `{entidad.sede}` with `GET /entidad`; values are escaped in HTML. If the entity cannot be read, neutral words are shown, never raw braces or invented data.
- **S2** New block type `contactos_entidad`: stores no data and lists the phones and emails of `GET /entidad`.
- **S3** `/entidad` is part of the last-copy whitelist (ADR-0009).
- **S4** `cms.tipo_pagina` `accesibilidad` no longer cites a source that does not support it: it is marked as pending legal review, without inventing another one.
- **S5** The page moves to the CMS with its current table; it no longer cites «numeral 9.3» nor «12 elementos mínimos exigidos»; the auditor row does not ask for a name; it adds the WCAG 2.2 AA commitment and the claim procedure; unknown fields stay «Pendiente de auditoría».
- **S6** Without a published page and with the API down, `/accesibilidad` answers 200 with its title, a load failure note and how to report a barrier. `accesibilidad.vue` is removed.
- **S7** The screen reader test (two readers and people with disabilities) is recorded as pending human work; no conformity is declared without it.

## Tasks

| ID | Specs | Route | Status | Evidence |
|---|---|---|---|---|
| T1 | S1-S4 | inline | done | commit 67a83d2; backend 1777 passed (4 skipped), site 1369, panel 1730 |
| T2 | S5-S7 | inline, after T1 | done (S7 pending a person) | real seeded page: 200, no raw braces, no horizontal overflow at 320/1280, table reachable by Tab; fallback with API down: 200; visual diff against develop: only /accesibilidad |

## Log

- L1 (2026-12-08): user replied «AUTORIZADO» to the plan of the third cut with three adjustments (S4, S5 wording, S7). Earlier choices: sidebar «No aplica», `/design-sync` «Omitir», fallback «Respaldo mínimo», «CMS ahora».
- L2 (2026-12-08): the sentence citing «artículo 14 del Decreto Ley 2106» for the AA deadline was replaced by article 3 of Res. 1519: article 14 does not state a level or a date.
- L3 (2026-12-08): pending human work (S7): screen reader test with two readers and people with disabilities; no conformity is declared until then.
- L4 (2026-12-08): open for the user: at 320 px the Kit table block scrolls vertically inside its own box.
- L5 (2026-12-08, corrected 2026-12-09): the earlier note that the gates fail on `develop` was wrong. The accessibility gate failed because the local setup did not pass the API to its server; with it, 18 of 18 pages pass. The mobile gate fails only because the simulated API returns no procedures.
