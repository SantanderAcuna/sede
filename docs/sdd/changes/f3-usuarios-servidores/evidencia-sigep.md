# Evidencia — revisión del SIGEP (2026-12-01)

**URL revisada:** buscador HV del SIGEP, entidad `0043` (Alcaldía Distrital de Santa Marta),
`munSeleccionado=SANTA MARTA`.

## Comando

```bash
curl -ksSL -A 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36' \
  'https://www.funcionpublica.gov.co/dafpIndexerBHV/hvSigep/index?find=FindNext&query=santa+marta&dptoSeleccionado=&entidadSeleccionado=0043&munSeleccionado=SANTA+MARTA&tipoAltaSeleccionado=&bloquearFiltroDptoSeleccionado=&bloquearFiltroEntidadSeleccionado=&bloquearFiltroMunSeleccionado=&bloquearFiltroTipoAltaSeleccionado=' \
  -o /tmp/sigep_curl.html
```

## Resultados observados

- HTTP **200** con curl; **403** del WAF con navegador headless.
- Título: `Directorio Servidores Públicos - Buscador HV`.
- **324 resultados** para la entidad, 33 páginas de 10.
- Campos visibles: nombres y apellidos, tipo «Servidor Público», entidad, correo (algunos),
  teléfono y ciudad/departamento.
- No aparecen cargo, dependencia, tipo de vinculación, escala salarial, formación, experiencia
  ni datos del contrato; no se observa enlace individual a la hoja de vida.

## Conclusión

El SIGEP es útil como **fuente oficial complementaria**, pero no sustituye los campos mínimos del
ítem 1.5 del `diseño-01` §5.5. La decisión de usarlo solo como enlace debe declararse como
cumplimiento parcial, no pleno.
