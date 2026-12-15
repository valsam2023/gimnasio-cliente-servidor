#!/usr/bin/env bash
# Prueba HTTP de extremo a extremo contra un servidor ya levantado.
# Uso: bin/smoke-http.sh http://localhost:8080 usuario clave
set -euo pipefail
BASE="${1:?url base}"; USER_="${2:?usuario}"; PASS="${3:?clave}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
fail() { echo "FALLO: $*" >&2; exit 1; }

[ "$(code "$BASE/index.php?controller=dashboard&action=index")" = 302 ] || fail "anónimo debe redirigir (302)"
[ "$(code "$BASE/index.php?controller=nope&action=index")" = 404 ] || fail "controlador desconocido 404"
[ "$(code -b "$JAR" "$BASE/index.php?controller=auth&action=authenticate")" = 405 ] || fail "login por GET 405"

TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$BASE/index.php?controller=auth&action=login" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' | head -1)
[ -n "$TOKEN" ] || fail "no se obtuvo token CSRF"
[ "$(code -c "$JAR" -b "$JAR" -d "username=$USER_&password=$PASS" "$BASE/index.php?controller=auth&action=authenticate")" = 419 ] || fail "POST sin CSRF debe dar 419"
[ "$(code -c "$JAR" -b "$JAR" --data-urlencode "username=$USER_" --data-urlencode "password=mala" -d "_csrf=$TOKEN" "$BASE/index.php?controller=auth&action=authenticate")" = 401 ] || fail "clave mala 401"
[ "$(code -c "$JAR" -b "$JAR" --data-urlencode "username=$USER_" --data-urlencode "password=$PASS" -d "_csrf=$TOKEN" "$BASE/index.php?controller=auth&action=authenticate")" = 302 ] || fail "login válido 302"
[ "$(code -b "$JAR" "$BASE/index.php?controller=dashboard&action=index")" = 200 ] || fail "miembros 200 autenticado"
[ "$(code -b "$JAR" "$BASE/index.php?controller=instructor&action=index")" = 200 ] || fail "instructores 200"
[ "$(code -b "$JAR" "$BASE/index.php?controller=member&action=delete&id=1")" = 405 ] || fail "borrar por GET 405"
[ "$(code -b "$JAR" "$BASE/index.php?controller=service&action=index")" = 200 ] || fail "servicios 200"
[ "$(code -b "$JAR" "$BASE/index.php?controller=service&action=toggle")" = 405 ] || fail "toggle por GET 405"
[ "$(code -b "$JAR" "$BASE/index.php?controller=locker&action=index")" = 200 ] || fail "casilleros 200"
for c in routine exercise nutrition access product; do
    [ "$(code -b "$JAR" "$BASE/index.php?controller=$c&action=index")" = 200 ] || fail "$c 200"
done
echo "OK: smoke HTTP superado"
