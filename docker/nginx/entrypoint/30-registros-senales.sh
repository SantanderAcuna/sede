#!/bin/sh
# Vacía los registros de señales que lee `monitoreo:nginx` (ADR-0010) cada vez que nginx arranca.
#
# nginx escribe `crit.log` (solo [crit] y peores) y `stale.log` (solo copias viejas) en el volumen registros-nginx,
# que el `scheduler` monta en solo lectura. Nadie los rota: este paso, antes de nginx (/docker-entrypoint.d/), los deja
# vacíos en cada arranque, es decir, en cada despliegue. `monitoreo:nginx` ve que el archivo encogió y vuelve a leer
# desde el principio. Con PHP sano y sin errores críticos los dos quedan vacíos. El directorio se puede cambiar con
# SEDE_REGISTROS_SENALES (solo lo usa una prueba).
set -eu

DIRECTORIO="${SEDE_REGISTROS_SENALES:-/var/log/sede}"

if [ ! -d "$DIRECTORIO" ] || [ ! -w "$DIRECTORIO" ]; then
  # Sin el directorio nginx no puede abrir sus registros y no arranca: lo dice nginx, con su propio error.
  echo "30-registros-senales: $DIRECTORIO no existe o no se puede escribir" >&2
  exit 0
fi

: > "$DIRECTORIO/crit.log"
: > "$DIRECTORIO/stale.log"
