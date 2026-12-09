# Verificación — F7.8, corte 3 (declaración de accesibilidad)

Fecha: 2026-12-08. **Verificación en línea de quien implementó, no independiente.** El validador
`gentle-ai sdd-verify-validate` no existe en la versión instalada, así que no hay sobre nativo admitido.
Veredicto: **PASA CON PENDIENTES** (A-7 sin ejecutar).

## Ejecución

| Comprobación | Resultado |
|---|---|
| Backend, suite completa | 1778 pasan, 4 omitidas (antes del último ajuste de `seo_descripcion`; después, 94 pruebas afectadas pasan) |
| Sitio, suite y tipos | 1373 pasan, 14 omitidas; sin errores de tipos |
| Panel (sin cambios desde sede#1019) | 1730 pasan; tipos y lint sin errores |
| pint, phpstan, lint, stylelint | limpios |
| Migración del bloque nuevo | sube, baja y vuelve a subir |
| Página real sembrada (320 y 1280 px) | 200; sin llaves a la vista; sin desborde horizontal; tabla alcanzable con Tab, contorno 3 px |
| API caída | 200 con el respaldo |
| Panel en navegador | muestra la ayuda, agrega el bloque de contactos y aparece en la lista |
| Captura visual contra `develop` | solo cambia `/accesibilidad` |
| Puerta de axe con la API simulada (corregido el 2026-12-09) | pasa: 18 de 18 páginas |
| Puerta móvil con la API simulada | un fallo por datos: la simulada no devuelve trámites |

## Trazabilidad

| Requisito | Código | Prueba |
|---|---|---|
| A-1 variables | `sitio/app/utils/entidad-en-pagina.ts` | `entidad-en-pagina.test.ts` |
| A-2 contactos | `CatalogoDeSubtipos`, `BloqueCms.vue`, panel | `bloque-cms.test.ts`, `bloque-contactos-entidad.test.ts`, `BloquesDePaginaTest` |
| A-3 respaldo de `/entidad` | `respaldo-api.ts` | `respaldo-api.test.ts` |
| A-4 fundamento | migración `2026_12_17_000001` | `CmsEsquemaTest` |
| A-5 página | `DeclaracionDeAccesibilidad`, `MigradorDePaginasFijas` | `MigracionDePaginasFijasTest` |
| A-6 respaldo mínimo | `secciones-en-preparacion.ts`, `SeccionEnPreparacion.vue` | `respaldo-accesibilidad.test.ts` |

## WCAG 2.2 de `/accesibilidad` (no es una declaración de conformidad)

| Criterio | Estado | Evidencia |
|---|---|---|
| 1.3.1 Información y relaciones (A) | cumple en lo medido | tabla con leyenda y encabezados; un `h1` y niveles sin saltos |
| 1.4.10 Reflujo (AA) | cumple en lo medido | 320 px sin desborde de la página; la tabla se desplaza en su región |
| 2.1.1 Teclado (A) y 2.4.7 Foco visible (AA) | cumple en lo medido | región de la tabla enfocable, contorno 3 px |
| 3.1.1 Idioma (A) | cumple | `lang="es-CO"` |
| Reglas automáticas (axe) | una observación moderada `region` | en la cabecera global, no en esta página |
| 1.4.4, 1.4.12, modos de contraste | no verificado | |
| Lector de pantalla (1.3.1, 4.1.2) | **no verificado** | requiere una persona (A-7) |

## Ley 1712 (matriz ITA, filas 6 a 14: Anexo 1, accesibilidad)

Este corte publica la declaración; **no evalúa el cumplimiento de las filas 6 a 14 en todo el sitio**, que queda
**no verificado** hasta la auditoría. La matriz no tiene una fila que exija la declaración. La página no declara
conformidad.

## Componentes y dependencias

Reutilizados: `TablaOrdenableGovco`, `SeccionEnPreparacion` (ampliado), escritura de bloques del editor. Sin
componentes ni dependencias nuevas; Pinia no aplica; no hay formularios nuevos.

## Pendientes y riesgos

- A-7: lector de pantalla (NVDA y TalkBack o VoiceOver) con personas con discapacidad.
- Ningún workflow ejecuta `tests/accesibilidad.mjs`; solo se corre con `make`.
- Orden de despliegue: la página se publica en la siembra, antes de que suban los contenedores nuevos.
