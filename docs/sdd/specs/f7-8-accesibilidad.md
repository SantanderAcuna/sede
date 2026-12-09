# Especificación — F7.8, corte 3: declaración de accesibilidad en el CMS

**Origen:** F7.8 («ninguna página con contenido en código»), decisiones de José del 2026-12-08 («CMS ahora», «Respaldo
mínimo», sin panel lateral, sin `/design-sync`). **Plan:** `docs/seguimiento-f7-8-paginas-fijas.md`.

## Requisitos y escenarios

| ID | Requisito | Prueba que lo cubre |
|---|---|---|
| A-1 | Texto, aviso y tabla resuelven `{entidad.nombre}`, `{entidad.nit}` y `{entidad.sede}`; el valor va escapado en HTML y sin datos no quedan llaves | `sitio/tests/entidad-en-pagina.test.ts` |
| A-2 | El bloque `contactos_entidad` no guarda datos y lista correos y teléfonos de la entidad | `sitio/tests/bloque-cms.test.ts`, `panel/tests/bloque-contactos-entidad.test.ts`, `BloquesDePaginaTest` |
| A-3 | `/entidad` tiene copia de respaldo (ADR 0009) | `sitio/tests/respaldo-api.test.ts` |
| A-4 | El tipo de página `accesibilidad` no cita un fundamento sin respaldo | `CmsEsquemaTest` |
| A-5 | La página la publica `cms:migrar-paginas`, sin «numeral 9.3» ni «mínimos», con el compromiso WCAG 2.2 AA y el procedimiento de reclamación | `MigracionDePaginasFijasTest` |
| A-6 | Sin página publicada o con la API caída, `/accesibilidad` responde 200 y dice cómo reportar una barrera | `sitio/tests/respaldo-accesibilidad.test.ts`, `secciones-en-preparacion.test.ts` |
| A-7 | Prueba con dos lectores de pantalla y personas con discapacidad antes de declarar conformidad | **Pendiente: la hace una persona** |

## Tareas

- [x] T1 · Base (A-1 a A-4): sede#1019.
- [x] T2 · Página y respaldo (A-5, A-6).
- [ ] T3 · A-7.
- [x] T4 · Lista por criterio y certificado en la página (`criterios_accesibilidad`), de `docs/sdd/specs/` y `odd/tasks/acc-evaluacion.md`.

## Fuera de este corte

- Módulo `acc.evaluacion` y `acc.certificado` (resultado por criterio y certificado del representante legal): corte propio.
  Hasta entonces la tabla declara «Pendiente de auditoría».
- Decidir si la declaración se publica por criterio o con el resultado global (diseño 11, decisión abierta).
- Revisión jurídica: si una «declaración» es exigible y bajo qué norma (el art. 8 de la Ley 1712 no está en las normas locales y no se pudo leer). Resuelto con el texto local: la lengua de señas (Anexo 1 §1.5 y fila 7 de la matriz) obliga a las entidades del Gobierno Nacional, no a la Alcaldía; el fundamento de la página cita el deber de accesibilidad (Decreto 1081/2015 art. 2.1.1.2.2.2 y Res. 1519/2020 art. 3 y Anexo 1).
- `fila_ita`: cruce **propuesto**, no oficial, pendiente de confirmar con quien lleva la matriz; CC6, CC18, CC22, CC27, CC30 y CC31 quedan vacíos.

## Diseño: cambios visibles frente a `accesibilidad.vue`

Tabla de dos columnas (sin «#» y sin colores de estado), fila nueva «Limitaciones conocidas», contenido a todo el ancho,
«Volver a la portada» como enlace. La tabla se ve completa y, en el teléfono, apilada por fila (decisión de José, 2026-12-09; el Kit pide no desplazar las columnas de lado). Cambia también la tabla de `pqrsd`. La fecha de exigibilidad del
nivel AA cita el art. 3 de la Res. 1519 (el art. 14 del Decreto 2106, citado antes, no fija nivel ni fecha).
