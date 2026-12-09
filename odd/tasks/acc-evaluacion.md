# acc-evaluacion

Objective: record accessibility evaluations per criterion and the legal representative's certificate, and publish them on `/accesibilidad` (F7.8).
Delivery: three cuts, one PR each, base `develop`. Runners: `backend` → `php artisan test`, pint, phpstan; `panel` and `sitio` → `npx vitest run`, type check.

## Specs

- **S1 (cut 1)** Schema `acc` with `criterio` (CC1-CC32 seeded), `evaluacion` and `certificado`; nothing published is deleted, it is retired with a reason.
- **S2 (cut 1)** `GET /accesibilidad/evaluacion` returns the state of every criterion (`cumple`, `no_cumple`, `sin_evaluar`), a summary and the current certificate; it never returns the evaluator or the finding text.
- **S3 (cut 1)** The read role sees only the two public views.
- **S4 (cut 2)** Panel: list, create and retire evaluations, attach evidence, register and publish the certificate.
- **S5 (cut 3)** `/accesibilidad` lists each criterion with its state and date from that endpoint.
- **S6** `fila_ita` stays empty until the mapping to the matrix rows is decided.

## Tasks

| ID | Specs | Route | Status | Evidence |
|---|---|---|---|---|
| T1 | S1-S3, S6 | inline | done | sede#1022; review approved and acknowledged; 4 advisories fixed |
| T2 | S4 | inline, after T1 | done | sede#1023 (8/8 checks); review approved and acknowledged; 4 advisories fixed |
| T3 | S5 | inline, after T1 | done (pending merge) | real page with 2 evaluations and a certificate: 32 criteria rows, axe 0, no overflow at 320 and 1280 px; evidence linked next to the criterion; seeded pages are refreshed when nobody edited them |

## Log

- L1 (2026-12-09): user replied «aurorizo» to the plan: publish per criterion with a global summary, add `retirado_en` to `acc.evaluacion`, three cuts. `fila_ita` mapping was left open, so it stays empty.
- L2 (2026-12-09): evidence by attached document (`evidencia_documento_id`) is in the schema but not exposed in the panel yet; the evaluation carries the evaluated URL, the tool and the finding. Decided to leave the attachment for a later cut instead of guessing the document model.
- L3 (2026-12-09): user decisions on the open items: evidence is optional and **public** (published, non-retired transparency document linked next to the criterion); pages already created are updated only when nobody edited them (cut 3); `fila_ita` loads the proposal marked as a proposal; the legal source cites the accessibility duty (Decreto 1081/2015 art. 2.1.1.2.2.2; Res. 1519/2020 art. 3 and Annex 1). The audit texts for the new actions were missing and made CI fail on #1023; fixed.
