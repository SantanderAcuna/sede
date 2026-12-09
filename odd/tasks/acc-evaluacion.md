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
| T2 | S4 | inline, after T1 | in review | backend API 274 tests; panel 1751 tests, lint, type check, build; browser run: evaluation, draft, publish, axe 0, no overflow at 360 px |
| T3 | S5 | inline, after T1 | pending | |

## Log

- L1 (2026-12-09): user replied «aurorizo» to the plan: publish per criterion with a global summary, add `retirado_en` to `acc.evaluacion`, three cuts. `fila_ita` mapping was left open, so it stays empty.
- L2 (2026-12-09): evidence by attached document (`evidencia_documento_id`) is in the schema but not exposed in the panel yet; the evaluation carries the evaluated URL, the tool and the finding. Decided to leave the attachment for a later cut instead of guessing the document model.
