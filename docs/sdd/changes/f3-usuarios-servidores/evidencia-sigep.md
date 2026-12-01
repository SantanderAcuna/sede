> **DESCARTADO:** José decidió el 2026-12-01 no usar el SIGEP. Este documento se conserva solo como antecedente de la revisión.

# Evidencia — revisión del SIGEP (2026-12-01)

**URL del listado:** buscador HV del SIGEP, entidad `0043` (Alcaldía Distrital de Santa Marta),
`munSeleccionado=SANTA MARTA`.
**URL de detalle revisada:** `https://www.funcionpublica.gov.co/dafpIndexerBHV/hvSigep/detallarHV/S435791-0043-4`.

## Comandos

```bash
curl -ksSL -A 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36' \
  'https://www.funcionpublica.gov.co/dafpIndexerBHV/hvSigep/index?find=FindNext&query=santa+marta&dptoSeleccionado=&entidadSeleccionado=0043&munSeleccionado=SANTA+MARTA&tipoAltaSeleccionado=&bloquearFiltroDptoSeleccionado=&bloquearFiltroEntidadSeleccionado=&bloquearFiltroMunSeleccionado=&bloquearFiltroTipoAltaSeleccionado=' \
  -o /tmp/sigep_curl.html

curl -ksSL -A 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36' \
  'https://www.funcionpublica.gov.co/dafpIndexerBHV/hvSigep/detallarHV/S435791-0043-4' \
  -o /tmp/sigep_detail.html
```

## Listado

- HTTP **200** con curl; **403** del WAF con navegador headless.
- Título: `Directorio Servidores Públicos - Buscador HV`.
- **324 resultados**, 33 páginas de 10.
- Campos visibles: nombres y apellidos, tipo «Servidor Público», entidad, correo (algunos),
  teléfono y ciudad/departamento.
- Cada resultado tiene un enlace `detallarHV/{código}`.

## Detalle de una persona

Verificado en tres fichas:

| Campo | ¿Aparece? |
|---|---|
| Nombres y apellidos | Sí |
| Cargo | Sí (puede decir «No Reportado») |
| Entidad | Sí |
| Dependencia | Sí |
| Correo institucional | Sí (puede decir «No reportado») |
| Teléfono / fax | Sí |
| Municipio de nacimiento | Sí |
| Formación académica | Sí |
| Experiencia laboral | Sí (entidad, cargo, fechas) |
| Escala salarial | Sí, pero es la **tabla de rangos de la entidad**, no el grado/valor individual |
| Contrato de prestación (objeto, valor, fechas) | No se observa el objeto ni el valor; el historial de experiencia muestra cargos y fechas |
| Documento de identidad / PEP | No se muestra |
| Hoja de vida de aspirantes (1.14) | No: SIGEP es directorio de servidores/contratistas, no aspirantes |

## Conclusión corregida

El **detalle** del SIGEP sí cubre la mayor parte del ítem 1.5 (nombre, cargo, dependencia,
contacto, nacimiento, formación, experiencia y escala salarial de la entidad). No cubre el grado
salarial individual, el objeto/valor del contrato ni la hoja de vida de aspirantes (1.14).

Por tanto, un enlace al SIGEP puede **sustituir la duplicación del directorio** y ahorrar código,
pero el cumplimiento pleno de 1.5/1.14 debe declararse con sus límites. Si se exige el grado
salarial individual o el objeto/valor del contrato, se necesita dato local o una fuente adicional.
