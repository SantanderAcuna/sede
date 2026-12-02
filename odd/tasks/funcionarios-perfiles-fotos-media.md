# funcionarios-perfiles-fotos-media

Objective: one public directory of officials (mayor, secretaries, directors and staff) with profile/cargo/dependencia/responsable filters; photos of dependencias and officials stored in `file_media`, with a user-icon fallback.
Branch: `feat/funcionarios-perfiles-fotos-media` (worktree `sede-worktrees/funcionarios-perfiles`, base `origin/develop` 44f231e).
Delivery: ask-on-risk. Runners: `backend` → `php artisan test`, `./vendor/bin/pint --test`; `sitio` → `npx vitest run`, `npx vue-tsc --noEmit`; `panel` → `npx vitest run`.

## Specs

- **S1** «un alcalde, secretarios , y perfiles directivos , como directores , no aparece con los funcionarios» — `/funcionarios` lists the mayor, secretaries, directors and staff together.
- **S2** «los funcionarios se puedan mostrar por su perfil ejemplo secretarios, alcaldes , directivos, funcionarios» — each row has a profile (`alcalde`, `secretario`, `directivo`, `funcionario`) derived from the cargo by one backend rule.
- **S3** «es importante que se puedan filtrar los funcionarios por su cargo y la dependencias que pertencen o si es responsale de la misma» — filters: perfil, cargo or name, dependencia, and «es responsable».
- **S4** «la foto de las dependencias , y otros funcionarios se debe colocar un flucover de users para que aparezca si no hay foto» — dependencia photo and official photo are shown; without a photo a user-icon fallback appears.
- **S5** «recuerda usar la tabla media que guarda y centraliza todos las cargas del sistema» — photos are `file_media` rows referenced by uuid FK (`ON DELETE RESTRICT`), uploaded through `FilesMediaService`; the unused-file cleanup and the in-use check know the new columns.
- **S6** «me refiero al organigrama de procedimientos que esta en una imagen» — each dependencia can carry a procedures-organigrama image (`file_media`), shown on its page with alt text.
- **S7** «cada dependencia tiene su propio organigrama , funciones , mision, vison» — the panel edits misión, visión, funciones, the procedures image and the photo; the public page shows what is stored (data for misión/visión is empty in staging: assumption, not invented here).
- **S8** «el panel no muestra los ultimos cambios crud» — the panel exposes the new upload and the profile filters.
- **S9** «continua primero con la prueba con lector de pantalla y las pruebas de las páginas de perfil y de funcionarios» — accessibility checks of the profile and directory pages (DOM/accessibility tree; a real screen reader is not available).

Assumptions: no personal identification number is ever invented; the mayor's name is data to be loaded in the panel (`Despacho del Alcalde` has no responsable in staging).

## Tasks

| ID | Specs | Route | Status | Evidence |
|---|---|---|---|---|
| T1 | S5, S6 | inline | done | migrations `2026_12_07_000001/2` (4 FK columns + `foto_uuid` in the public view); `FileMedia::enUso` and `LimpiarArchivosSinUso` know them; test `test_una_foto_en_uso_no_se_puede_borrar_de_la_mediateca` |
| T2 | S1-S3 | inline | done | `PerfilFuncionario` (15 unit cases), `DirectorioDeFuncionarios`, `GET /api/v1/funcionarios`, contract entries; `FuncionariosPublicosTest` 10/10 |
| T3 | S4-S7 | inline | done | `ImagenDeFichaService`, public image routes (no signed URLs), panel upload/remove routes, audit phrases `imagen_cambiada`/`imagen_quitada` |
| T4 | S1-S4, S6 | inline | done | `/funcionarios` rewritten, `AvatarFuncionario` (photo or user icon), card/ficha/profile use `imagen_url`, `responsable_foto_url`, `organigrama`; site suite 1212 passed, vue-tsc exit 0 |
| T5 | S8 | inline | done | `ImagenDeFicha.vue` in the dependencia and servidor forms; panel `vue-tsc` exit 0, eslint clean, `imagen-de-ficha.test.ts` 5/5 |
| T6 | S9 | inline | partial | axe checks pass in jsdom for the new pages; a real screen reader and a live run of the branch are NOT done |

## Log

- **L1** (2026-12-02, user): «Un alcalde, secretarios , y perfiles directivos , como directores , no aparece con los funcionarios. Lo que te estoy pidiendo debes hacerlo también , y la foto de las dependencias , y otros funcionarios se debe colocar un flucover de users para que aparezca si no hay foto , adicional recuerda usar la tabla media que guarda y centraliza todos las cargas del sistema». Earlier request pasted in the same message (dependencias design, per-dependencia organigrama image, funciones, misión, visión, profile view, filters).
- **L2** Evidence: staging `/api/v1/servidores` returns 2 test rows; the 30 «responsables» of `/funcionarios` come from `ent.dependencia.responsable_*` text columns, not from `per.persona`; `Despacho del Alcalde` has `responsable_nombre = null`; the interactive «Organigrama» on a dependencia page is the hierarchy, not the procedures image.
- **L3** Evidence: RED was not observed for the backend feature tests (implementation written first); the enum test failed with «Class ... not found» before the class existed. Backend feature tests were then run green. Test runs use a throwaway `APP_KEY` and the repository's own `phpunit.xml` database settings.
- **L4** Not done: photos, logos and procedures-organigram images (must be uploaded from the panel; there are no official files to import).
- **L5** (2026-12-02, user): «Organiza los dos primeros que hacen falta, constrúyelos y me avisas». Built: Alcalde and misión/visión. Source: the official pages of each dependencia (`fuente_url`) and the official home news («Alcalde Carlos Pinedo Cuello»), read 2026-12-02. The seeder runs only once, so a data migration `2026_12_07_000003` fills only empty fields (never overwrites panel edits). 19 dependencias have a misión, 3 have a visión (only those the official page publishes); the lorem-ipsum placeholders of two official pages were skipped. Tests: `MisionesVisionesTest` 6/6; `tests/Feature/Datos` 84/84; schema+contract 140/140; pint passes.
- **L6** (2026-12-02, user): «Estos están en las páginas oficiales así cargalos, así que revisa y organiza». Source read from santamarta.gov.co: 27 cards on `/dependencias` (each with a profile page and a dependency page). Found and loaded: 24 official photos of who leads each dependencia (3 oversized originals were reduced to 640 px JPG; Contratación's is a silhouette placeholder and Promoción Social's «photo» is its organigram, both skipped; Subsecretaría de Desarrollo Rural has none), 7 own logos (SETP, ESSMAR, EDUS, OGRICC, INDETUR, INRED, DADSA; the other 20 cards use the generic city logo, which the site already shows as fallback), 16 procedures organigrams and the formación/experiencia of the 9 profiles that publish structured text. The official organigrams are SVG: they are rasterized to PNG (ImageMagick/librsvg, ≤2400 px) so the mediateca keeps rejecting SVG (H-13); the Gobierno one was checked visually. Loader: `CargaDeContenidoOficial` (idempotent, fills only empty columns), command `dependencias:cargar-contenido-oficial`, `ContenidoOficialSeeder` inside `SedeSeeder` (runs on every deploy; off in tests with `SEDE_CARGAR_CONTENIDO_OFICIAL=false`). Tests: `ContenidoOficialTest` 8/8; `tests/Feature/Datos` 92/92; pint passes.
