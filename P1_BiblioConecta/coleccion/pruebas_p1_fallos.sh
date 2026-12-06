#!/usr/bin/env bash
# P1 BiblioConecta: P11, P12 y P13 (fallos de dependencia).
# Uso:  bash pruebas_p1_fallos.sh
# Va parando por el camino para que detengas servicios a mano.

INT=http://127.0.0.1:8000/api
CUERPO=/tmp/p1_body.json

peticion() {
    local metodo=$1 url=$2 token=$3
    local args=(-s -o "$CUERPO" -w '%{http_code}' -X "$metodo" "$url" -H 'Accept: application/json')
    [ -n "$token" ] && args+=(-H "Authorization: Bearer $token")
    curl "${args[@]}"
}

campo() {
    python3 - "$1" <<'PY' 2>/dev/null
import sys, json
try:
    d = json.load(open('/tmp/p1_body.json'))
except Exception:
    print(''); sys.exit()
for parte in sys.argv[1].split('.'):
    if isinstance(d, list):
        d = d[int(parte)] if parte.isdigit() and int(parte) < len(d) else None
    elif isinstance(d, dict):
        d = d.get(parte)
    else:
        d = None
    if d is None:
        print(''); sys.exit()
if isinstance(d, bool):
    print('true' if d else 'false')
elif isinstance(d, list):
    print(len(d))
else:
    print(d)
PY
}

pausa() { printf '\n  >>> %s\n      Pulsa Enter cuando este hecho.' "$1"; read -r; }

echo "P1 BiblioConecta - fallos de dependencia"
echo "$(date '+%Y-%m-%d %H:%M')"

# Token para las pruebas privadas.
curl -s -o "$CUERPO" -X POST "$INT/login" \
     -H 'Content-Type: application/json' -H 'Accept: application/json' \
     -d '{"email":"ana@example.com","password":"Password123!"}'
TOKEN=$(campo access_token)

if [ -z "$TOKEN" ]; then
    echo "No se pudo iniciar sesion. Arranca las tres aplicaciones primero."; exit 1
fi

echo "  token: ${TOKEN:0:12}... (enmascarado)"

# --- P11 --------------------------------------------------------------------

pausa "P11: para api-agenda (Ctrl+C en su terminal, la del puerto 8002)."

e=$(peticion GET "$INT/mi-panel" "$TOKEN")
echo "  P11.1  mi-panel         -> $e   (esperado 200)"
echo "         biblioteca=$(campo estado_fuentes.biblioteca)  agenda=$(campo estado_fuentes.agenda)  parcial=$(campo parcial)"
echo "         advertencia: $(campo advertencias.0)"
echo "         usuario presente: $(campo usuario.email)"

e=$(peticion GET "$INT/agenda")
echo "  P11.2  agenda publica   -> $e   (esperado 503)"
echo "         mensaje: $(campo message)"

pausa "Vuelve a arrancar api-agenda:  php artisan serve --port=8002"

# --- P12 --------------------------------------------------------------------

pausa "P12: para api-biblioteca (Ctrl+C en su terminal, la del puerto 8001)."

e=$(peticion GET "$INT/mi-panel" "$TOKEN")
echo "  P12    mi-panel         -> $e   (esperado 503)"
echo "         mensaje: $(campo message)"
echo "         usuario:  '$(campo usuario)'    <- tiene que salir vacio"
echo "         reservas: '$(campo reservas)'   <- tiene que salir vacio"

pausa "Vuelve a arrancar api-biblioteca:  php artisan serve --port=8001"

# --- P13 --------------------------------------------------------------------

cat <<'TXT'

  P13: timeout de verdad, distinto de un servicio caido.

  1) En una terminal libre:   nc -l 8099
  2) En api-integradora/.env: AGENDA_URL=http://127.0.0.1:8099
                              AGENDA_TIMEOUT=2
  3) php artisan config:clear  y reinicia api-integradora

  nc acepta la conexion y no contesta nunca, asi que agota el tiempo
  en vez de rechazar la conexion.
TXT

pausa "P13: haz esos tres pasos."

e=$(peticion GET "$INT/agenda")
echo "  P13.1  agenda publica   -> $e   (esperado 504)"
echo "         mensaje: $(campo message)"

e=$(peticion GET "$INT/mi-panel" "$TOKEN")
echo "  P13.2  mi-panel         -> $e   (esperado 200 parcial)"
echo "         agenda=$(campo estado_fuentes.agenda)  parcial=$(campo parcial)"
echo "         advertencia: $(campo advertencias.0)"

cat <<'TXT'

  Para dejarlo como estaba:
    Ctrl+C en el nc
    AGENDA_URL=http://127.0.0.1:8002
    AGENDA_TIMEOUT=5
    php artisan config:clear  y reinicia api-integradora

TXT
