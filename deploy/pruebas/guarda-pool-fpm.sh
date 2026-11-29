#!/bin/bash
#
# Guarda: el pool de PHP-FPM de la imagen es el del repositorio y no puede quedarse sin memoria.
#
#   bash deploy/pruebas/guarda-pool-fpm.sh
#
# Sin un pool propio, rige el `www.conf` de la imagen oficial (`pm.max_children = 5`), un valor que nadie eligió.
# `docker/app/php-fpm.d/zz-sede.conf` lo fija, y esta guarda comprueba que:
#  1. el archivo existe y fija `pm.max_children` en la sección `[www]`;
#  2. `docker/app/Dockerfile` lo copia a `/usr/local/etc/php-fpm.d/`;
#  3. su nombre se carga el último (PHP-FPM incluye `php-fpm.d/*.conf` en orden alfabético y el último valor
#     manda), para que gane sobre `www.conf` y `zz-docker.conf` de la imagen;
#  4. el valor no supera la fórmula del plan archivado (`docs/archivo/plan.md`, §15.3): límite de memoria del
#     contenedor `app` (`compose.yaml`) × 0,75 ÷ `memory_limit` (`docker/app/php.ini`). Con ese tope, ni con todos
#     los workers a la vez en `memory_limit` se agota la memoria del contenedor.
#
# Autoprueba: antes de mirar los archivos reales comprueba que la guarda falla con un valor por encima del tope,
# sin la copia en el Dockerfile y con un nombre que se cargaría antes que `www.conf`.
set -uo pipefail
RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

# revisar <raíz del repositorio>: imprime cada incumplimiento; sale con 0 si no hay ninguno y con 1 si hay alguno.
revisar() {
  python3 - "$1" <<'PY'
import pathlib
import re
import sys

import yaml

raiz = pathlib.Path(sys.argv[1])
POOL = "docker/app/php-fpm.d/zz-sede.conf"
DESTINO = "/usr/local/etc/php-fpm.d/zz-sede.conf"
# Los archivos de la imagen oficial con los que compite el pool (`docker exec … ls /usr/local/etc/php-fpm.d/`).
DE_LA_IMAGEN = ["docker.conf", "www.conf", "zz-docker.conf"]
FRACCION = 0.75
UNIDADES = {"k": 1 / 1024, "m": 1, "g": 1024}


def megas(valor: str) -> float:
    """Convierte `1.5g`, `512m` o `128M` a MiB."""
    coincide = re.fullmatch(r"\s*([0-9.]+)\s*([kmg])b?\s*", valor.lower())
    if coincide is None:
        raise ValueError(f"tamaño de memoria no reconocido: {valor!r}")
    return float(coincide.group(1)) * UNIDADES[coincide.group(2)]


fallos = []
pool = raiz / POOL
max_children = 0
if not pool.is_file():
    fallos.append(f"falta {POOL}")
else:
    seccion, valores = "", {}
    for linea in pool.read_text(encoding="utf-8").splitlines():
        linea = linea.split(";", 1)[0].strip()
        if linea.startswith("[") and linea.endswith("]"):
            seccion = linea[1:-1]
        elif "=" in linea and seccion == "www":
            clave, valor = (parte.strip() for parte in linea.split("=", 1))
            valores[clave] = valor
    if not valores.get("pm.max_children", "").isdigit():
        fallos.append(f"{POOL} no fija pm.max_children (entero) en [www]")
    else:
        max_children = int(valores["pm.max_children"])

dockerfile = (raiz / "docker/app/Dockerfile").read_text(encoding="utf-8")
if not re.search(rf"^COPY\s+(--\S+\s+)*{re.escape(POOL)}\s+{re.escape(DESTINO)}\s*$", dockerfile, re.M):
    fallos.append(f"docker/app/Dockerfile no copia {POOL} a {DESTINO}")

nombre = pathlib.PurePosixPath(DESTINO).name
if sorted([*DE_LA_IMAGEN, nombre])[-1] != nombre:
    fallos.append(f"{nombre} se carga antes que algún archivo de la imagen ({', '.join(DE_LA_IMAGEN)})")

compose = yaml.safe_load((raiz / "compose.yaml").read_text(encoding="utf-8"))
limite_contenedor = megas(str(compose["services"]["app"]["mem_limit"]))
php_ini = (raiz / "docker/app/php.ini").read_text(encoding="utf-8")
memory_limit = megas(re.search(r"^memory_limit\s*=\s*(\S+)", php_ini, re.M).group(1))
tope = int(limite_contenedor * FRACCION // memory_limit)
if max_children > tope:
    fallos.append(
        f"pm.max_children = {max_children} supera el tope {tope} "
        f"({limite_contenedor:g} MiB × {FRACCION} ÷ {memory_limit:g} MiB)"
    )

for fallo in fallos:
    print(f"  {fallo}")
sys.exit(1 if fallos else 0)
PY
}

T="$(mktemp -d)"; trap 'rm -rf "$T"' EXIT
fallos=0

# autoprueba <salida esperada> <descripción> <orden…>: ejecuta la orden y anota si salió con lo esperado.
autoprueba() {
  local esperada="$1" descripcion="$2" obtenida
  shift 2
  "$@" >/dev/null 2>&1; obtenida=$?
  if [ "$obtenida" = "$esperada" ]; then
    echo "  ✓ autoprueba (salida $obtenida): $descripcion"
  else
    echo "  ✗ autoprueba: se esperaba salida $esperada y fue $obtenida: $descripcion" >&2; fallos=$((fallos+1))
  fi
}

# copia <nombre>: una copia mínima del repositorio real (los cuatro archivos que la guarda lee) en $T/<nombre>.
copia() {
  mkdir -p "$T/$1/docker/app/php-fpm.d"
  cp "$RAIZ/compose.yaml" "$T/$1/"
  cp "$RAIZ/docker/app/Dockerfile" "$RAIZ/docker/app/php.ini" "$T/$1/docker/app/"
  printf '[www]\npm.max_children = 9\n' > "$T/$1/docker/app/php-fpm.d/zz-sede.conf"
  local linea='COPY docker/app/php-fpm.d/zz-sede.conf /usr/local/etc/php-fpm.d/zz-sede.conf'
  grep -q 'php-fpm.d/zz-sede.conf' "$T/$1/docker/app/Dockerfile" || echo "$linea" >> "$T/$1/docker/app/Dockerfile"
}

# --- Autoprueba ------------------------------------------------------------------------------
copia bueno
autoprueba 0 "un pool de 9 workers copiado por el Dockerfile se acepta" revisar "$T/bueno"
copia alto; printf '[www]\npm.max_children = 10\n' > "$T/alto/docker/app/php-fpm.d/zz-sede.conf"
autoprueba 1 "10 workers superan el tope (1,5 GiB × 0,75 ÷ 128 MiB = 9)" revisar "$T/alto"
copia sin-copia; sed -i '/php-fpm.d\/zz-sede.conf/d' "$T/sin-copia/docker/app/Dockerfile"
autoprueba 1 "un Dockerfile que no copia el pool se rechaza" revisar "$T/sin-copia"
copia sin-valor; printf '[global]\npm.max_children = 9\n' > "$T/sin-valor/docker/app/php-fpm.d/zz-sede.conf"
autoprueba 1 "pm.max_children fuera de [www] no cuenta" revisar "$T/sin-valor"

# --- Archivos reales -------------------------------------------------------------------------
if salida="$(revisar "$RAIZ")"; then
  echo "  ✓ el pool de PHP-FPM es el del repositorio y respeta el tope de memoria"
else
  echo "  ✗ el pool de PHP-FPM no cumple:" >&2
  printf '%s\n' "$salida" >&2; fallos=$((fallos+1))
fi

[ "$fallos" = 0 ] && exit 0
echo "$fallos fallo(s)." >&2; exit 1
