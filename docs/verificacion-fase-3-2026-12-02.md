# Verificación de la Fase 3, usuarios y servidores públicos (2026-12-02)

Estado: **código completo; cierre pendiente de dos comprobaciones que no se pudieron hacer desde esta sesión** (ver al final).
Plan y tareas: `docs/sdd/changes/f3-usuarios-servidores/tasks.md`.

## Medido en esta sesión (HECHO)

| Comprobación | Resultado |
|---|---|
| CI de `develop` en `9f12fcf` | 7 checks en verde; «Puerta visual» omitida (`skipped`) |
| Panel, Vitest completo | 779 pruebas pasan (incluye `tests/f3-servidores-escalas-hojas.test.ts`, 14 pruebas nuevas) |
| Panel, `vue-tsc --noEmit` | sin errores |
| Panel, `eslint --max-warnings=15` | 0 errores, 15 avisos (el tope) |
| Sitio, Vitest completo | 1147 pasan, 14 omitidas (incluye `tests/paginas-servidores.test.ts`, 12 pruebas nuevas) |
| Contrato, Redocly 2.55.0 | válido; 27 avisos, los mismos que antes del cambio |

## Qué cambió

- El listado del panel ya devuelve `formaciones` y `experiencias`; antes las omitía.
- El formulario de servidor permite editar formación y experiencia. El servidor **reemplaza** las
  listas cuando las recibe, y por eso la precarga era imprescindible: sin ella, guardar habría
  borrado los datos existentes.
- Contrato: `ServidorFormacion` y `ServidorExperiencia`, y `ServidorPanelInput` las declara.
- Las pruebas de frontend de T9 y T10, que `tasks.md` daba por hechas, no existían. Una de las
  nuevas encontró un fallo real: una fila con solo espacios no se consideraba vacía.

## No verificado (honestidad)

1. **Prueba de backend nueva** (`PanelServidorTest::test_formacion_y_experiencia_viajan_en_el_listado_y_omitirlas_las_conserva`)
   y el cambio de `PanelServidorService::listar`: **no se ejecutaron** en esta sesión. El
   entorno tiene PHP 8.3 (el proyecto exige ^8.5) y Composer no puede autenticarse contra GitHub.
   Solo pasaron `php -l`. Su validación es la del CI.
2. **Capturas de T12 en staging:** no se tomaron. La verificación de staging registrada en
   `apply-progress.md` es manual (sidebar y respuestas 200), sin capturas.

## Hallazgos que no bloquean

- `sitio/package-lock.json` está desincronizado con `package.json` (faltan `ioredis@5.11.1` y sus
  dependencias): `npm ci` falla con `EUSAGE`. El CI está en verde, así que probablemente usa otra
  versión de npm; conviene sincronizarlo.
- La migración `2026_12_03_000001_per_personas_y_servidores.php` lleva fecha posterior a su
  creación. No se renombra: staging ya la aplicó y renombrarla la volvería a ejecutar.
- No existe `GET /panel/servidores/{uuid}`: el formulario busca al servidor en la primera página
  (100 filas). Con más servidores, los siguientes no se podrían editar.
- Las vinculaciones por contrato (`per.vinculacion_contrato`) no tienen API ni pantalla.
- Las rutas de transparencia siguen fuera del sitemap (`PUBLICADAS.transparencia = false`); es
  coherente, no un olvido.
