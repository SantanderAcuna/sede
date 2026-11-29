#!/bin/bash
#
# Guarda: el pool de PHP-FPM de la imagen es el del repositorio y no puede quedarse sin memoria.
#
#   bash deploy/pruebas/guarda-pool-fpm.sh
#
# Sin un pool propio, rige el `www.conf` de la imagen oficial (`pm.max_children = 5`), un valor que nadie eligió.
# `docker/app/php-fpm.d/zz-sede.conf` lo fija, y esta guarda comprueba que:
#  1. [valor] el archivo existe y fija `pm.max_children` (entero) en la sección `[www]`;
#  2. [copia] `docker/app/Dockerfile` lo copia a `/usr/local/etc/php-fpm.d/`;
#  3. [orden] el nombre de destino que usa esa copia se carga el último: PHP-FPM incluye `php-fpm.d/*.conf` en orden
#     alfabético y el último valor manda, así que debe ir después de `www.conf` y `zz-docker.conf` de la imagen;
#  4. [tope] el valor no supera la fórmula del plan archivado (`docs/archivo/plan.md`, §15.3): límite de memoria del
#     contenedor `app` (`compose.yaml`) × 0,75 ÷ `memory_limit` (`docker/app/php.ini`). Con ese tope, ni con todos
#     los workers a la vez en `memory_limit` se agota la memoria del contenedor.
#
# Salida: 0 sin incumplimientos, 1 con alguno (una línea `[etiqueta] detalle` por cada uno), 3 si la revisión no se
# pudo hacer (un archivo ilegible, `mem_limit` o `memory_limit` ausentes, PyYAML ausente). Un error nunca sale con 1.
#
# Límite conocido: es una guarda estática. La lista de archivos de la imagen está escrita a mano (`DE_LA_IMAGEN`): si
# una imagen base futura añade un `.conf` que se cargue después de `zz-sede.conf`, la guarda no lo verá. Lo cubriría
# comparar con `php-fpm -tt` sobre la imagen construida, que la CI no construye hoy (#691).
#
# Autoprueba: antes de mirar los archivos reales comprueba cada incumplimiento por su etiqueta, que un error sale con
# 3 y que el tope se recalcula si cambia `mem_limit`.
set -uo pipefail
RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

# revisar <raíz del repositorio> [tope]: revisa el pool (salida 0, 1 o 3, arriba). Con `tope`, solo imprime el tope.
revisar() {
  python3 - "$@" <<'PY'
import pathlib
import re
import sys

ERROR = 3

try:
    import yaml
except ImportError as error:
    print(f"  no se puede revisar: falta PyYAML ({error})", file=sys.stderr)
    sys.exit(ERROR)

POOL = "docker/app/php-fpm.d/zz-sede.conf"
DIRECTORIO_DESTINO = "/usr/local/etc/php-fpm.d/"
# Los archivos de la imagen oficial con los que compite el pool (`docker exec … ls /usr/local/etc/php-fpm.d/`).
DE_LA_IMAGEN = ["docker.conf", "www.conf", "zz-docker.conf"]
FRACCION = 0.75
UNIDADES = {"k": 1 / 1024, "m": 1, "g": 1024}


def megas(valor: str) -> float:
    """Convierte `1.5g`, `512m` o `128M` a MiB; lanza ValueError si no es un tamaño positivo."""
    coincide = re.fullmatch(r"\s*([0-9]+(?:\.[0-9]+)?)\s*([kmg])b?\s*", valor.lower())
    if coincide is None or float(coincide.group(1)) <= 0:
        raise ValueError(f"tamaño de memoria no reconocido: {valor!r}")
    return float(coincide.group(1)) * UNIDADES[coincide.group(2)]


def tope(raiz: pathlib.Path) -> int:
    """Máximo de workers según el §15.3: mem_limit del servicio `app` × 0,75 ÷ memory_limit de PHP."""
    compose = yaml.safe_load((raiz / "compose.yaml").read_text(encoding="utf-8"))
    limite_contenedor = megas(str(compose["services"]["app"]["mem_limit"]))
    php_ini = (raiz / "docker/app/php.ini").read_text(encoding="utf-8")
    memory_limit = re.search(r"^memory_limit\s*=\s*(\S+)", php_ini, re.M)
    if memory_limit is None:
        raise ValueError("docker/app/php.ini no fija memory_limit")
    return int(limite_contenedor * FRACCION // megas(memory_limit.group(1)))


def max_children(raiz: pathlib.Path) -> int:
    """`pm.max_children` de la sección `[www]` del pool, o -1 si falta o no es un entero."""
    pool = raiz / POOL
    if not pool.is_file():
        return -1
    seccion, valores = "", {}
    for linea in pool.read_text(encoding="utf-8").splitlines():
        linea = linea.split(";", 1)[0].strip()
        if linea.startswith("[") and linea.endswith("]"):
            seccion = linea[1:-1]
        elif "=" in linea and seccion == "www":
            clave, valor = (parte.strip() for parte in linea.split("=", 1))
            valores[clave] = valor
    valor = valores.get("pm.max_children", "")
    return int(valor) if valor.isdigit() else -1


def destino_copiado(raiz: pathlib.Path) -> str:
    """Destino de la orden `COPY` del Dockerfile que copia el pool, o '' si ninguna lo copia."""
    dockerfile = (raiz / "docker/app/Dockerfile").read_text(encoding="utf-8")
    copia = re.search(rf"^COPY\s+(?:--\S+\s+)*{re.escape(POOL)}\s+(\S+)\s*$", dockerfile, re.M)
    return copia.group(1) if copia else ""


def revisar(raiz: pathlib.Path) -> list[str]:
    """Incumplimientos del pool, cada uno con su etiqueta."""
    fallos = []
    valor = max_children(raiz)
    if valor < 0:
        fallos.append(f"[valor] {POOL} no existe o no fija pm.max_children (entero) en [www]")
    destino = destino_copiado(raiz)
    # Con el directorio a secas como destino, Docker conserva el nombre del archivo de origen.
    if destino == DIRECTORIO_DESTINO or destino == DIRECTORIO_DESTINO.rstrip("/"):
        destino = DIRECTORIO_DESTINO + pathlib.PurePosixPath(POOL).name
    nombre = pathlib.PurePosixPath(destino).name
    if not destino.startswith(DIRECTORIO_DESTINO) or "/" in destino[len(DIRECTORIO_DESTINO):]:
        fallos.append(f"[copia] docker/app/Dockerfile no copia {POOL} a {DIRECTORIO_DESTINO}")
    elif not nombre.endswith(".conf"):
        fallos.append(f"[copia] el destino {nombre} no acaba en .conf: PHP-FPM solo incluye php-fpm.d/*.conf")
    else:
        if sorted([*DE_LA_IMAGEN, nombre])[-1] != nombre:
            imagen = ", ".join(DE_LA_IMAGEN)
            fallos.append(f"[orden] {nombre} se carga antes que algún archivo de la imagen ({imagen})")
    maximo = tope(raiz)
    if valor > maximo:
        formula = "§15.3: mem_limit × 0,75 ÷ memory_limit"
        fallos.append(f"[tope] pm.max_children = {valor} supera el tope {maximo} ({formula})")
    return fallos


try:
    raiz = pathlib.Path(sys.argv[1])
    if sys.argv[2:] == ["tope"]:
        print(tope(raiz))
        sys.exit(0)
    fallos = revisar(raiz)
except Exception as error:  # Frontera del proceso: un fallo del revisor no puede salir con 1 (incumplimiento).
    print(f"  no se pudo revisar ({type(error).__name__}: {error})", file=sys.stderr)
    sys.exit(ERROR)
for fallo in fallos:
    print(f"  {fallo}")
sys.exit(1 if fallos else 0)
PY
}

T="$(mktemp -d)"; trap 'rm -rf "$T"' EXIT
fallos=0

# autoprueba <salida esperada> <texto esperado en el informe, o ''> <descripción> <raíz>: revisa la copia y anota si
# salió con lo esperado y, cuando se pide, si el informe nombra el incumplimiento esperado.
autoprueba() {
  local esperada="$1" texto="$2" descripcion="$3" informe obtenida
  informe="$(revisar "$4" 2>&1)"; obtenida=$?
  if [ "$obtenida" = "$esperada" ] && { [ -z "$texto" ] || grep -qF -- "$texto" <<< "$informe"; }; then
    echo "  ✓ autoprueba (salida $obtenida): $descripcion"
  else
    echo "  ✗ autoprueba: se esperaba salida $esperada${texto:+ con «$texto»} y fue $obtenida: $descripcion" >&2
    printf '%s\n' "$informe" | sed 's/^/      /' >&2
    fallos=$((fallos+1))
  fi
}

# copia <nombre> <workers>: una copia mínima del repositorio real (los cuatro archivos que la guarda lee) en
# $T/<nombre>, con un pool de <workers> workers que el Dockerfile copia a php-fpm.d/zz-sede.conf.
copia() {
  local linea='COPY docker/app/php-fpm.d/zz-sede.conf /usr/local/etc/php-fpm.d/zz-sede.conf'
  mkdir -p "$T/$1/docker/app/php-fpm.d"
  cp "$RAIZ/compose.yaml" "$T/$1/"
  cp "$RAIZ/docker/app/Dockerfile" "$RAIZ/docker/app/php.ini" "$T/$1/docker/app/"
  printf '[www]\npm.max_children = %s\n' "$2" > "$T/$1/docker/app/php-fpm.d/zz-sede.conf"
  grep -q 'php-fpm.d/zz-sede.conf' "$T/$1/docker/app/Dockerfile" || echo "$linea" >> "$T/$1/docker/app/Dockerfile"
}

# --- Autoprueba ------------------------------------------------------------------------------
# El tope se calcula con los archivos reales: las autopruebas siguen valiendo si cambian mem_limit o memory_limit.
if ! TOPE="$(revisar "$RAIZ" tope 2>/dev/null)"; then
  echo "  ✗ no se pudo calcular el tope con los archivos reales" >&2; exit 1
fi
copia bueno "$TOPE"
autoprueba 0 "" "un pool con el tope ($TOPE workers) copiado por el Dockerfile se acepta" "$T/bueno"
copia alto "$((TOPE + 1))"
autoprueba 1 "[tope]" "$((TOPE + 1)) workers superan el tope" "$T/alto"
copia sin-copia "$TOPE"; sed -i '/php-fpm.d\/zz-sede.conf/d' "$T/sin-copia/docker/app/Dockerfile"
autoprueba 1 "[copia]" "un Dockerfile que no copia el pool se rechaza" "$T/sin-copia"
copia temprano "$TOPE"; sed -i 's|php-fpm.d/zz-sede.conf$|php-fpm.d/aa-sede.conf|' "$T/temprano/docker/app/Dockerfile"
autoprueba 1 "[orden]" "un destino que se carga antes que www.conf se rechaza" "$T/temprano"
copia extension "$TOPE"
sed -i 's|php-fpm.d/zz-sede.conf$|php-fpm.d/zz-sede.conf.bak|' "$T/extension/docker/app/Dockerfile"
autoprueba 1 "no acaba en .conf" "un destino sin .conf (PHP-FPM no lo cargaría) se rechaza" "$T/extension"
copia directorio "$TOPE"; sed -i 's|php-fpm.d/zz-sede.conf$|php-fpm.d/|' "$T/directorio/docker/app/Dockerfile"
autoprueba 0 "" "copiar al directorio php-fpm.d/ conserva el nombre zz-sede.conf y se acepta" "$T/directorio"
copia sin-valor "$TOPE"
printf '[global]\npm.max_children = %s\n' "$TOPE" > "$T/sin-valor/docker/app/php-fpm.d/zz-sede.conf"
autoprueba 1 "[valor]" "pm.max_children fuera de [www] no cuenta" "$T/sin-valor"
copia mas-memoria "$TOPE"; sed -i '/^  app:/,/^  [a-z]/ s/mem_limit: .*/mem_limit: 2g/' "$T/mas-memoria/compose.yaml"
# El tope esperado sale del memory_limit real (en MiB), no de un número fijo: 2048 × 0,75 ÷ memory_limit.
memory_limit="$(grep -m1 -oE '^memory_limit *= *[0-9]+M' "$RAIZ/docker/app/php.ini" | grep -oE '[0-9]+')"
esperado=$(( 2048 * 3 / 4 / ${memory_limit:-1} ))
copia_tope="$(revisar "$T/mas-memoria" tope 2>/dev/null)"
if ! grep -A3 '^  app:' "$T/mas-memoria/compose.yaml" | grep -q 'mem_limit: 2g'; then
  echo "  ✗ autoprueba: no se pudo poner mem_limit 2g en app (el sed no cambió compose.yaml)" >&2; fallos=$((fallos+1))
elif [ -z "$memory_limit" ] || [ "$copia_tope" != "$esperado" ]; then
  echo "  ✗ autoprueba: con mem_limit 2g el tope debía ser $esperado y fue «$copia_tope»" >&2; fallos=$((fallos+1))
else
  echo "  ✓ autoprueba: con mem_limit 2g el tope se recalcula ($esperado)"
fi
copia sin-limite "$TOPE"; sed -i '/^  app:/,/^  [a-z]/ {/mem_limit:/d}' "$T/sin-limite/compose.yaml"
autoprueba 3 "no se pudo revisar" "sin mem_limit en app la revisión sale con 3, no con 1" "$T/sin-limite"

# --- Archivos reales -------------------------------------------------------------------------
salida="$(revisar "$RAIZ" 2>&1)"; estado=$?
if [ "$estado" = 0 ]; then
  echo "  ✓ el pool de PHP-FPM es el del repositorio y respeta el tope de memoria ($TOPE)"
else
  echo "  ✗ el pool de PHP-FPM no cumple (salida $estado):" >&2
  printf '%s\n' "$salida" >&2; fallos=$((fallos+1))
fi

[ "$fallos" = 0 ] && exit 0
echo "$fallos fallo(s)." >&2; exit 1
