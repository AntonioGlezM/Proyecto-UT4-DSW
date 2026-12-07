#!/usr/bin/env bash
# P3 jwtVoluntariado: P13 (fallo de dependencia).
# Uso:  bash pruebas_p3_fallos.sh

INT=http://127.0.0.1:8000/api
CUERPO=/tmp/p3_body.json

peticion() {
    local args=(-s -o "$CUERPO" -w '%{http_code}' -X "$1" "$2" -H 'Accept: application/json')
    [ -n "$3" ] && args+=(-H "Authorization: Bearer $3")
    curl "${args[@]}"
}

campo() {
    python3 - "$1" <<'PY' 2>/dev/null
import sys, json
try:
    d = json.load(open('/tmp/p3_body.json'))
except Exception:
    print(''); sys.exit()
for parte in sys.argv[1].split('.'):
    if isinstance(d, dict):
        d = d.get(parte)
    else:
        d = None
    if d is None:
        print(''); sys.exit()
print(d)
PY
}

pausa() { printf '\n  >>> %s\n      Pulsa Enter cuando este hecho.' "$1"; read -r; }

echo "P3 jwtVoluntariado - fallo de dependencia"
echo "$(date '+%Y-%m-%d %H:%M')"

curl -s -o "$CUERPO" -X POST "$INT/login" \
     -H 'Content-Type: application/json' -H 'Accept: application/json' \
     -d '{"email":"ana@example.com","password":"Password123!"}'
TOKEN=$(campo access_token)

if [ -z "$TOKEN" ]; then
    echo "No se pudo iniciar sesion. Arranca las dos aplicaciones."; exit 1
fi

echo "  token: ${TOKEN:0:16}... (enmascarado)"

pausa "P13: para api-voluntariado (Ctrl+C en su terminal, la del puerto 8001)."

e=$(peticion GET "$INT/mi-perfil" "$TOKEN")
echo "  P13.1  mi-perfil          -> $e   (esperado 503)"
echo "         mensaje: $(campo message)"
echo "         email:   '$(campo email)'   <- tiene que salir vacio"

e=$(peticion GET "$INT/actividades")
echo "  P13.2  consulta publica   -> $e   (esperado 503)"
echo "         mensaje: $(campo message)"

echo
echo "  Sin el servicio emisor no hay forma de validar nada: la integradora"
echo "  no tiene la clave de firma. Comprobacion:"
if grep -rnE "env\(\s*['\"]JWT_SECRET|config\(\s*['\"]jwt\." \
        ../api-integradora/config ../api-integradora/app 2>/dev/null; then
    echo "  ATENCION: la integradora lee la clave de firma."
elif grep -qE "^JWT_SECRET=.+" ../api-integradora/.env 2>/dev/null; then
    echo "  ATENCION: hay un JWT_SECRET con valor en el .env de la integradora."
else
    echo "  OK: la integradora no lee ninguna clave de firma ni la tiene en su .env."
    echo "  Su unica configuracion de servicio es la URL de Voluntariado:"
    grep -n "VOLUNTARIADO_URL" ../api-integradora/config/servicios.php
fi

pausa "Vuelve a arrancar api-voluntariado:  php artisan serve --port=8001"

e=$(peticion GET "$INT/mi-perfil" "$TOKEN")
echo "  P13.3  tras recuperar     -> $e   (esperado 200)"
echo "         usuario: $(campo email)"
echo
