#!/usr/bin/env bash
# Corre la suite de tests contra PostgreSQL (ver "Tests" en ai/context/architecture/backend.md).
#
# phpunit.xml fuerza SQLite en memoria; este script genera una copia que apunta a una base
# de PostgreSQL aparte (por defecto monorepo_test) y la crea si no existe. El nombre debe
# terminar en _test: RefreshDatabase vacía la base en la que corre.
#
# Uso, desde la raíz del monorepo y con el stack levantado:
#   docker compose exec backend bash tests/pgsql.sh
#   docker compose exec backend bash tests/pgsql.sh --filter=Usuario   # argumentos de phpunit
set -euo pipefail
cd "$(dirname "$0")/.."

# Variable de entorno o, si no está definida, su valor en .env (sin comillas)
leer() {
  local valor="${!1:-}"
  if [ -z "$valor" ] && [ -f .env ]; then
    valor="$(grep -E "^$1=" .env | tail -n 1 | cut -d= -f2- | tr -d "\"'\r" || true)"
  fi
  printf '%s' "$valor"
}

BASE="${DB_TEST_DATABASE:-monorepo_test}"
BASE_DESARROLLO="$(leer DB_DATABASE)"

if ! [[ "$BASE" =~ ^[A-Za-z0-9_]+_test$ ]]; then
  echo "❌ DB_TEST_DATABASE debe terminar en _test y tener solo letras, números y guion bajo: '$BASE'" >&2
  exit 1
fi

if [ "$BASE" = "$BASE_DESARROLLO" ]; then
  echo "❌ DB_TEST_DATABASE no puede ser la base de desarrollo ($BASE_DESARROLLO): los tests la vaciarían." >&2
  exit 1
fi

# Crea la base de tests si no existe (el usuario de Docker es dueño del servidor)
DB_HOST="$(leer DB_HOST)" DB_PORT="$(leer DB_PORT)" DB_USERNAME="$(leer DB_USERNAME)" DB_PASSWORD="$(leer DB_PASSWORD)" php -r '
$pdo = new PDO(
    sprintf("pgsql:host=%s;port=%s;dbname=postgres", getenv("DB_HOST") ?: "postgres", getenv("DB_PORT") ?: "5432"),
    getenv("DB_USERNAME") ?: "monorepo_user",
    getenv("DB_PASSWORD") ?: "secret",
);
$existe = $pdo->query("SELECT 1 FROM pg_database WHERE datname = " . $pdo->quote($argv[1]))->fetchColumn();
if (! $existe) {
    $pdo->exec("CREATE DATABASE \"{$argv[1]}\"");
    echo "Base {$argv[1]} creada.\n";
}
' "$BASE"

CONFIG=phpunit.pgsql.xml
trap 'rm -f "$CONFIG"' EXIT

sed -e 's/name="DB_CONNECTION" value="sqlite"/name="DB_CONNECTION" value="pgsql"/' \
    -e "s/name=\"DB_DATABASE\" value=\":memory:\"/name=\"DB_DATABASE\" value=\"$BASE\"/" \
    phpunit.xml > "$CONFIG"

# phpunit directo: `artisan test` ya agrega --configuration=phpunit.xml y PHPUnit
# rechaza la opción repetida (termina con código 1 aunque los tests pasen)
php vendor/bin/phpunit --configuration="$CONFIG" "$@"
