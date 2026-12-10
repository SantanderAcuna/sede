# Especificación — F7.8, corte 4: canales de atención en el CMS

**Origen:** F7.8 («ninguna página con contenido en código»), plan del corte `atencion` autorizado por José el
2026-12-09. **Plan:** `docs/seguimiento-f7-8-paginas-fijas.md`.

## Requisitos y escenarios

| ID | Requisito | Prueba que lo cubre |
|---|---|---|
| AT-1 | Texto, aviso y tabla resuelven `{entidad.direccion}`, `{entidad.codigo_postal}` y `{entidad.horario}` con los campos que publica `GET /entidad` (los mismos del pie); sin dato se lee «no disponible» | `sitio/tests/entidad-en-pagina.test.ts` |
| AT-2 | `cms:migrar-paginas` publica `atencion` sin el nombre de la entidad escrito a mano, con la sede como variables, los contactos con `contactos_entidad` y los enlaces en bloques `enlace` | `MigracionDePaginasFijasTest` |
| AT-3 | Los servicios en línea (trámites, PQRSD, seguimiento) ya funcionan: la página no dice «en preparación» | `MigracionDePaginasFijasTest` |
| AT-4 | Sin página publicada o con la API caída, `/atencion` responde 200, avisa que no se pudo cargar y remite al pie y a PQRSD | `sitio/tests/respaldo-atencion.test.ts`, `secciones-en-preparacion.test.ts` |
| AT-5 | `/atencion` pasa axe sin violaciones graves | `tests/accesibilidad.mjs` |
| AT-6 | El panel anuncia las variables nuevas a quien edita | Texto de ayuda en `BloqueFormulario.vue` |

## Cambios respecto a la página en código

- El código postal salía vacío: se leía de `sedes[0]`, que no lo expone. Ahora sale de la entidad, como en el pie.
- «Canales telefónicos» y «Canales electrónicos» pasan a una sola lista, «Teléfonos y correos electrónicos», que es la que
  dibuja `contactos_entidad`.
- El texto «Mientras estos servicios no estén disponibles…» se reemplaza por «Si un servicio en línea no responde…».

## Fuera del corte

`sedes.vue`, `dependencias` y el pie de página.
