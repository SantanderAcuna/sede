# sitio-accesibilidad-kit-pqrsd

Objective: apply the audited accessibility, Kit UI, print and PQRSD findings to `sede` (site + backend).
Branch: `fix/sitio-accesibilidad-kit` (worktree `sede-worktrees/fix-sitio-accesibilidad-kit`, base `develop` 767d580).
Delivery: ask-on-risk. Runners: `sitio` → `npx vitest run`, `npx vue-tsc --noEmit`, `npx stylelint "app/assets/css/*.css"`; `backend` → `php artisan test`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse --memory-limit=1G`; contract drift test in backend suite.

## Specs

Source of findings: `AUDITORIA/elicitacion-deepseek/15_Diseno_Frontend/diseño-00-sistema-diseno.md` §5.1, §6.1, §7.1 and `diseño-11-estructura-atencion-seguridad.md` §1.
Authorization (user, 2026-12-01, required by `sitio/AGENTS.md` §3): «A-01 enlace «Ver más», A-03 espacio entre párrafos, A-04 foco del buscador»; «K-02 Verdana en párrafos, K-04 + U-04 tokens y impresión, E-06 + E-07 formulario PQRSD»; «Construir módulo en sede».

- **S1 (A-01)** `app/pages/tramites/[slug].vue:196` link text «Ver más» is replaced by text that names the destination (guía de accesibilidad L1121-1122 forbids «Ver más»).
- **S2 (A-03)** `.espaciado-govco` adds paragraph spacing of at least 2× the font size (guía L747).
- **S3 (A-04)** Search field focus indicator reaches ≥ 3:1 (guía L1176-1178); `#00ADE7` on white is 2.59:1 (`sitio/AGENTS.md` §4). Raw hex colors in `BuscadorGovco.vue` move to tokens (`AGENTS.md` §3: no raw colors outside `tokens.css`).
- **S4 (K-02)** Paragraphs, captions and figure captions of content use Verdana; titles and section descriptions keep Nunito Sans (Kit K:1315-1316). `public/govco/*` is never edited.
- **S5 (K-04)** Level-2 status tokens for error and success use the Kit's informative Red and Green (`all.css` `--govcolor-red`, `--govcolor-green`), with measured contrast noted.
- **S6 (U-04)** `@media print` hides header bars, menu, accessibility controls and footer navigation; prints main content (usabilidad 4.7).
- **S7 (E-06)** PQRSD form asks barrio/vereda/corregimiento, municipio/distrito and país (país default Colombia) — matriz fila 267: «3.2.7. Dirección de correspondencia (Dirección, Barrio/ Vereda / Corregimiento, Municipio/ Distrito, País - en caso que sea diferente al de Colombia).»
- **S8 (E-07)** Anti-spam: honeypot field hidden from people and assistive tech, rejected server-side; rate limit on the write endpoint (fila 254 «3.1.3. Mecanismos para evitar SPAM.»).
- **S9 (E-05)** Backend PQRSD module: contract-first operation, migration, model, FormRequest, Service, Repository, controller; stores the request, returns a radicado (year + consecutive) and a tracking code; acuse de recibo (fila 252 «3.1. 1. Acuse de recibo.») on screen and by email when the citizen gives one; attachments (fila 270) stored privately with type/size validation; personal data never exposed by any public read.
- **S10 (E-08)** Public tracking by code (fila 255 «3.1.4. Mecanismo de seguimiento en línea.»): returns state and dates only, never personal data; unknown code gives a response that does not reveal whether a code exists.
- **S11** Site form `enviar()` calls the S9 endpoint and shows the radicado and tracking code; `seguimiento.vue` uses S10.

## Tasks

| ID | Specs | Route | Status | Evidence |
|---|---|---|---|---|
| T1 | S1-S6 | inline (parent) | done | commit 760e5e9; RED 9/9 → GREEN 9/9 (`tests/guias-mintic.test.ts`); suite 1094 passed, 14 skipped; vue-tsc exit 0; stylelint exit 0 |
| T2 | S8 (server), S9, S10 | delegated writer (parallel unit, disjoint surface `backend/`, `contract/`) | done | commit 741de3f; independent verifier: FAIL on B1 (DROP SCHEMA CASCADE in up()) → one correction batch → recheck `php artisan test --filter Pqrsd` 43/43; full suite 1165 passed, 2 known env failures (LimitesPorRolTest, reproduced on develop); pint and phpstan passed |
| T3 | S7, S8 (form), S11 | inline after T2 (depends on T2 contract) | done | commits aefbb06 (S7) and 8df4eb2 (S8 form, S11, E-09 option); RED→GREEN in `formulario-pqrsd`, `pqrsd-envio`, `seguimiento-pqrsd`; suite 1128 passed, 14 skipped; vue-tsc 0; stylelint 0 |

> Tasks note: commit hashes recorded for T2/T3 predate the backend split (L8). Current commits: T1 760e5e9; T2 89c18e7, 57ce519, b1816e0, ea099f7, f8de554 and the emitido_en fix; T3 aefbb06, d6209cc, c422477.

## Log

- **L1** (2026-12-01, user): «adjunto pdf para que en el sitio se aplique todo lo que se menciona y describe y tambien crees el diseño descrito» plus the pasted pending list «Accesibilidad: A-01 a A-04. Kit UI: K-02, K-04 y K-05. Hoja de impresión: U-04. PQRSD: E-05 a E-08.»
- **L2** A-02 refuted: every page sets `useHead` title «Página · Sede Electrónica»; `[...ruta].vue` throws 404 rendered by `error.vue`, which sets its title. K-05 (field component with six states) not authorized in this round.
- **L3** Backend has no PQRSD tables, models or routes (`grep -ri pqrsd backend/app` → only `CatalogoPermisos.php`).
- **L4** T1 measured contrasts: cobalt #0943B5 8.46:1 on white, 3.28:1 on #00ADE7; celeste #00ADE7 2.58:1 on white; red #A80521 7.75:1; green #158361 4.72:1. New finding A-07 (not changed, needs design approval): search icon `.btn-search-basic-govco` uses celeste (2.58:1), below the 3:1 for graphic components (guía 4.7, L712-717).
- **L5** E-09 found and fixed: matriz fila 261 «3.2.1 Selección de opción de la PQRSD (Petición, Queja/Reclamo, Solicitud de Información, Denuncia, Sugerencia/ Propuesta).» — neither site nor backend offered «Solicitud de información». Added to backend enum/CHECK/contract and to the form. The card on `pqrsd.vue` was NOT added (new visible content, not authorized).
- **L6** RN-B1-010 (`sede-electronica-doc/04-pqrsd/pqrsd.md:61`) overrides my T2 instruction to limit attachment types/count; backend now only enforces the 20 MB physical limit (`docker/app/php.ini`).
- **L7** Open decisions left for the user: N6 privileges (sede_app keeps DELETE on pqrsd; sede_lectura reads PII columns); N5 trustProxies absent (pre-existing; rate limit by proxy IP behind nginx); A-07 search icon celeste 2.58:1; `pqrsd.vue` card for «Solicitud de información»; pre-existing bug in `validar()`: the e-mail mismatch is not reported while `canalRespuesta` is empty (else-if chain). Test DB note: after B1, `migrate:fresh` keeps schema `pqrsd`; a shape change needs a manual `DROP SCHEMA pqrsd CASCADE` on test databases.
- **L8** (2026-12-01, user): «sí, parte el commit del backend, pero antes soluciona los pendientes». Decisions: «Quitar ambos (Recomendada)» (pqrsd privileges), «Cobalto del Kit (Recomendada)» (search icon), «Añadirla (Recomendada)» (pqrsd.vue card). N5 refuted: nginx restores CF-Connecting-IP and passes REMOTE_ADDR to PHP-FPM (`snippets/cloudflare-realip.conf:44-45`, `snippets/fastcgi.conf:28`). Backend commit split into 89c18e7 (schema+privileges), 57ce519 (service), b1816e0 (endpoints); final tree byte-identical to pre-split (backup branch `backup/fix-sitio-antes-de-partir`). Native reviews 1-3 approved and acknowledged.
- **L9** (2026-12-01, user): «si hazlo» (fix the six code advisories). Commit ea099f7: rollback guard outside local/testing, post-commit acuse fallback never fails the request, attachments written before reserving the consecutive and cleaned up on any failure, limiter falls back to 5/20 when config is empty or zero (RED proven against previous code: Laravel lets the first request through with maxAttempts 0), events ordered by date. Native review 4 approved and acknowledged. Full backend suite: 1177 passed, 2 known env failures; one earlier run showed 174 non-reproducible failures while another database (`sede_f3_check`) appeared on the shared PostgreSQL. Not done (design trade-offs kept): acuse to unverified address, tracking code in queue payload, unbounded attachments (RN-B1-010). Advisory follow-ups from review 4: silent no-op `down()` outside local/testing (no console warning), untested orphan-log branch.
- **L10** (2026-12-01, user): «si y usa gentle-sdd-verify para que todo funciones y corrige». sdd-verify run inline per `~/.config/opencode/skills/sdd-verify/SKILL.md` (no native sub-agent; no SDD artifacts, mode tasks+specs): PASS WITH WARNINGS, 11/11 specs with passing covering tests; sitio vitest 1134, vue-tsc 0, stylelint 0, `npm run build` 0; backend 1179 passed with the 2 known env failures; pint, phpstan 0. Fixed: `acuse.emitido_en` could be null against the contract. Smoke over real HTTP (PHP built-in server, test DB): POST multipart 201 with radicado/código/acuse, GET seguimiento with lowercase code without dashes 200 (only state and dates), unknown code 404, honeypot 422. Also: rollback outside local/testing now warns (log + console); disk tests mocked `putFile` while `store()` calls `putFileAs` — fixed so the write-failure test exercises the real path.
