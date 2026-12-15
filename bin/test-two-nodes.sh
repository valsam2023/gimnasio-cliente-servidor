#!/usr/bin/env bash
# Prueba de extremo a extremo A TRAVÉS del nodo cliente (que reenvía al nodo servidor).
# Uso: bin/test-two-nodes.sh http://IP_CLIENTE:8081 usuario clave [IP_SERVIDOR]
set -euo pipefail
CLIENT="${1:?url del nodo cliente}"; USER_="${2:?usuario}"; PASS="${3:?clave}"; SERVER_HOST="${4:-}"
DIR="$(cd "$(dirname "$0")" && pwd)"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
fail() { echo "FALLO: $*" >&2; exit 1; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "1) El nodo cliente sirve los assets estáticos por sí mismo"
hdr=$(curl -sI "$CLIENT/assets/css/roble.css")
echo "$hdr" | head -1 | grep -q 200 || fail "roble.css no se sirve"
echo "$hdr" | grep -qi 'X-Roble-Node: cliente' || fail "los assets no los sirve el nodo cliente"

echo "2) Página dinámica reenviada al servidor (home pública)"
[ "$(code "$CLIENT/")" = 200 ] || fail "home 200"

echo "3) Autenticación, CSRF y router a través del cliente"
"$DIR/smoke-http.sh" "$CLIENT" "$USER_" "$PASS"

echo "4) Crear y consultar un registro (módulo Servicios) vía HTTP cliente→servidor"
TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$CLIENT/index.php?controller=auth&action=login" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' | head -1)
curl -s -o /dev/null -c "$JAR" -b "$JAR" --data-urlencode "username=$USER_" --data-urlencode "password=$PASS" -d "_csrf=$TOKEN" "$CLIENT/index.php?controller=auth&action=authenticate"
TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$CLIENT/index.php?controller=service&action=create" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' | head -1)
NAME="Prueba dos nodos $(date +%s)"
[ "$(code -c "$JAR" -b "$JAR" --data-urlencode "name=$NAME" -d "category=Asesor%C3%ADa&price=9.99&modality=virtual&active=1&_csrf=$TOKEN" "$CLIENT/index.php?controller=service&action=store")" = 302 ] || fail "crear servicio"
curl -s -b "$JAR" "$CLIENT/index.php?controller=service&action=index&status=all&q=$(printf '%s' "$NAME" | sed 's/ /+/g')" | grep -q "$NAME" || fail "el servicio creado no aparece"
echo "   creado y persistido: $NAME"

echo "5) Rechazo de solicitudes inválidas (precio negativo → 422)"
TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$CLIENT/index.php?controller=service&action=create" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' | head -1)
[ "$(code -c "$JAR" -b "$JAR" -d "name=Invalido&category=Bienestar&price=-5&modality=presencial&_csrf=$TOKEN" "$CLIENT/index.php?controller=service&action=store")" = 422 ] || fail "debía rechazar con 422"

if [ -n "$SERVER_HOST" ]; then
  echo "6) PostgreSQL no es accesible desde el nodo cliente ($SERVER_HOST:5432)"
  if (exec 3<>"/dev/tcp/$SERVER_HOST/5432") 2>/dev/null; then fail "el puerto 5432 está expuesto"; fi
fi
echo "OK: prueba de dos nodos superada"
