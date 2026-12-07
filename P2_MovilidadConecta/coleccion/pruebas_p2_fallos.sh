#!/usr/bin/env bash
# P2 MovilidadConecta: P08, P09 y P10 (fallos de dependencia).
# Uso:  bash pruebas_p2_fallos.sh
# Va parando para que detengas servicios a mano.

INT=http://127.0.0.1:8000/api
GW=http://127.0.0.1:8001/api
CUERPO=/tmp/p2_body.json

peticion() {
    curl -s -o "$CUERPO" -w '%{http_code}' -X "$1" "$2" -H 'Accept: application/json'
}

campo() {
    python3 - "$1" <<'PY' 2>/dev/null
import sys, json
try:
    d = json.load(open('/tmp/p2_body.json'))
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

echo "P2 MovilidadConecta - fallos de dependencia"
echo "$(date '+%Y-%m-%d %H:%M')"

if [ "$(peticion GET "$GW/health")" != "200" ]; then
    echo "La pasarela no responde. Arranca las cinco aplicaciones."; exit 1
fi

# --- P08 --------------------------------------------------------------------

pausa "P08: para api-paradas (Ctrl+C en su terminal, la del puerto 8003)."

e=$(peticion GET "$GW/paradas")
echo "  P08.1  pasarela /paradas     -> $e   (esperado 503)"
echo "         mensaje: $(campo message)"

e=$(peticion GET "$GW/servicios/estado")
echo "  P08.2  servicios/estado      -> $e   (esperado 200)"
echo "         rutas=$(campo servicios.rutas.estado)  paradas=$(campo servicios.paradas.estado)  incidencias=$(campo servicios.incidencias.estado)"
echo "         global=$(campo global)"

e=$(peticion GET "$INT/rutas/1/detalle")
echo "  P08.3  integradora detalle   -> $e   (esperado 200 parcial)"
echo "         paradas=$(campo estado_fuentes.paradas)  parcial=$(campo parcial)"
echo "         advertencia: $(campo advertencias.0)"
echo "         la ruta y las incidencias si vienen: ruta=$(campo ruta.nombre), incidencias=$(campo resumen.incidencias)"

pausa "Vuelve a arrancar api-paradas:  php artisan serve --port=8003"

e=$(peticion GET "$INT/rutas/1/detalle")
echo "  P08.4  tras recuperar        -> $e   (esperado 200 completo)"
echo "         paradas=$(campo estado_fuentes.paradas)  parcial=$(campo parcial)"

# --- P09 --------------------------------------------------------------------

cat <<'TXT'

  P09: tiempo agotado, que es distinto de un servicio caido.

  1) Para api-incidencias (Ctrl+C en el puerto 8004).
  2) En una terminal libre, deja esto escuchando sin contestar nunca:

       python3 -c "
import socket
s = socket.socket()
s.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
s.bind(('127.0.0.1', 8004)); s.listen(5)
print('escuchando en 8004 - Ctrl+C para parar')
while True:
    c, _ = s.accept()
    print('conexion aceptada, no contesto')
"

  3) En api-gateway/.env pon INCIDENCIAS_TIMEOUT=2
  4) php artisan config:clear y reinicia api-gateway

TXT

pausa "P09: haz esos cuatro pasos."

e=$(peticion GET "$GW/incidencias")
echo "  P09.1  pasarela /incidencias -> $e   (esperado 504, no 503)"
echo "         mensaje: $(campo message)"

e=$(peticion GET "$INT/movilidad")
echo "  P09.2  integradora movilidad -> $e   (esperado 200 parcial)"
echo "         incidencias=$(campo estado_fuentes.incidencias)  parcial=$(campo parcial)"

cat <<'TXT'

  Para dejarlo como estaba:
    Ctrl+C en el python
    INCIDENCIAS_TIMEOUT=5 en api-gateway/.env
    php artisan config:clear y reinicia api-gateway
    vuelve a arrancar api-incidencias en el 8004

TXT

pausa "Deshaz el P09."

# --- P10 --------------------------------------------------------------------

pausa "P10: para api-gateway (Ctrl+C en su terminal, la del puerto 8001)."

e=$(peticion GET "$INT/movilidad")
echo "  P10.1  integradora movilidad -> $e   (esperado 503)"
echo "         mensaje: $(campo message)"

e=$(peticion GET "$INT/incidencias-activas")
echo "  P10.2  incidencias-activas   -> $e   (esperado 503)"

e=$(peticion GET "$INT/rutas/1/detalle")
echo "  P10.3  detalle de ruta       -> $e   (esperado 503)"

echo
echo "  Comprobacion de que no hay via alternativa: la integradora no tiene"
echo "  ninguna URL de backend en su configuracion."
if grep -rnE "https?://[^\"']*:(8002|8003|8004)" \
        ../api-integradora/config ../api-integradora/app 2>/dev/null; then
    echo "  ATENCION: aparece una URL de backend donde no deberia."
else
    echo "  OK: ninguna URL de Rutas, Paradas ni Incidencias en la integradora."
    echo "  El unico destino configurado es la pasarela:"
    grep -n "GATEWAY_URL" ../api-integradora/config/servicios.php
fi

pausa "Vuelve a arrancar api-gateway:  php artisan serve --port=8001"

e=$(peticion GET "$INT/movilidad")
echo "  P10.4  tras recuperar        -> $e   (esperado 200)"
echo "         parcial=$(campo parcial)"

echo
echo "  Queda P13:  cd ../api-integradora && php artisan experimento:pool"
echo
