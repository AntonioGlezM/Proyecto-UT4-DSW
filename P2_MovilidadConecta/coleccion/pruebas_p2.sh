#!/usr/bin/env bash
# P2 MovilidadConecta: P01-P07, P11 y P12.
# Uso:  bash pruebas_p2.sh
# Las cinco aplicaciones tienen que estar arrancadas.

INT=http://127.0.0.1:8000/api
GW=http://127.0.0.1:8001/api
CUERPO=/tmp/p2_body.json
LOG_GW=../api-gateway/storage/logs/laravel.log
LOG_INT=../api-integradora/storage/logs/laravel.log
OK=0
FALLO=0

peticion() {  # metodo url cuerpo [cabecera_extra]
    local metodo=$1 url=$2 cuerpo=$3 extra=$4
    local args=(-s -o "$CUERPO" -w '%{http_code}' -X "$metodo" "$url" -H 'Accept: application/json')
    [ -n "$cuerpo" ] && args+=(-H 'Content-Type: application/json' -d "$cuerpo")
    [ -n "$extra" ] && args+=(-H "$extra")
    curl "${args[@]}"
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

check() {
    if [ "$3" = "$2" ]; then
        OK=$((OK + 1));       printf '  %-7s %-4s -> %-4s  OK     %s\n' "$1" "$2" "$3" "$4"
    else
        FALLO=$((FALLO + 1)); printf '  %-7s %-4s -> %-4s  FALLO  %s\n' "$1" "$2" "$3" "$4"
    fi
}

titulo() { printf '\n%s\n' "$1"; }

echo "P2 MovilidadConecta - pruebas del enunciado"
echo "$(date '+%Y-%m-%d %H:%M')  ·  $(php -r 'echo "PHP ".PHP_VERSION;')"
echo "         esper obten"

if [ "$(peticion GET "$GW/health")" != "200" ]; then
    echo; echo "La pasarela no responde en 8001. Arranca las cinco aplicaciones."; exit 1
fi

# --- P01 --------------------------------------------------------------------

titulo "P01  GET de cada backend a traves de la pasarela"

e=$(peticion GET "$GW/rutas");       check P01.1 200 "$e" "rutas: $(campo data) registros"
e=$(peticion GET "$GW/paradas");     check P01.2 200 "$e" "paradas: $(campo data) registros"
e=$(peticion GET "$GW/incidencias"); check P01.3 200 "$e" "incidencias: $(campo data) registros"
e=$(peticion GET "$GW/health");      check P01.4 200 "$e" "health de la pasarela: $(campo estado)"

e=$(peticion GET "$GW/servicios/estado")
check P01.5 200 "$e" "sondeo global: $(campo global)"

# --- P02 --------------------------------------------------------------------

titulo "P02  Filtros y recurso individual"

e=$(peticion GET "$GW/rutas?zona=norte")
check P02.1 200 "$e" "rutas de la zona norte: $(campo data)"

e=$(peticion GET "$GW/paradas?ruta_id=1")
check P02.2 200 "$e" "paradas de la ruta 1: $(campo data)"

e=$(peticion GET "$GW/incidencias?estado=activa")
check P02.3 200 "$e" "incidencias activas: $(campo data)"

e=$(peticion GET "$GW/rutas/1")
check P02.4 200 "$e" "detalle ruta 1: $(campo data.nombre)"

e=$(peticion GET "$GW/rutas/999")
check P02.5 404 "$e" "ruta inexistente"

# --- P03 --------------------------------------------------------------------

titulo "P03  POST y PATCH de incidencias por la pasarela"

e=$(peticion POST "$GW/incidencias" '{"ruta_id":2,"descripcion":"Prueba desde la pasarela","estado":"activa","fecha":"2026-12-06"}')
NUEVA=$(campo data.id)
check P03.1 201 "$e" "creada con id $NUEVA"

e=$(peticion PATCH "$GW/incidencias/$NUEVA" '{"estado":"resuelta"}')
check P03.2 200 "$e" "estado ahora: $(campo data.estado)"

e=$(peticion GET "$GW/incidencias/$NUEVA")
check P03.3 200 "$e" "releida: $(campo data.descripcion)"

# --- P04 --------------------------------------------------------------------

titulo "P04  Entrada invalida y recurso inexistente"

e=$(peticion POST "$GW/incidencias" '{"ruta_id":1,"descripcion":"x","estado":"inventado","fecha":"no-es-fecha"}')
check P04.1 422 "$e" "422 del backend trasladado"

e=$(peticion GET "$GW/incidencias/99999")
check P04.2 404 "$e" "incidencia inexistente"

# --- P05 --------------------------------------------------------------------

titulo "P05  Ruta desconocida o metodo no permitido"

e=$(peticion GET "$GW/vehiculos")
check P05.1 404 "$e" "recurso no registrado: $(campo message)"

e=$(peticion POST "$GW/rutas" '{"nombre":"L9"}')
check P05.2 405 "$e" "POST sobre rutas no esta registrado"

e=$(peticion PATCH "$GW/paradas/1" '{"zona":"norte"}')
check P05.3 405 "$e" "PATCH sobre paradas no esta registrado"

# --- P06 --------------------------------------------------------------------

titulo "P06  Destinos arbitrarios"

e=$(peticion GET "$GW/RUTAS")
check P06.1 404 "$e" "mayusculas fuera del patron"

e=$(peticion GET "$GW/rutas/abc")
check P06.2 404 "$e" "identificador no numerico"

e=$(peticion GET "$GW/rutas/1/extra")
check P06.3 404 "$e" "segmentos de mas"

e=$(peticion GET "$GW/rutas?zona=norte&url=http://destino-ajeno.test")
check P06.4 200 "$e" "el parametro url se descarta (ver el log mas abajo)"

# --- P07 --------------------------------------------------------------------

titulo "P07  Integracion: zona y detalle de ruta"

e=$(peticion GET "$INT/movilidad?zona=norte")
check P07.1 200 "$e" "rutas=$(campo resumen.rutas) paradas=$(campo resumen.paradas) incidencias=$(campo resumen.incidencias) parcial=$(campo parcial)"

e=$(peticion GET "$INT/rutas/1/detalle")
CORRELACION=$(campo correlacion)
check P07.2 200 "$e" "modo=$(campo resumen.modo) paradas=$(campo resumen.paradas) activas=$(campo resumen.incidencias_activas)"

e=$(peticion GET "$INT/rutas/1/detalle?concurrente=1")
check P07.3 200 "$e" "modo=$(campo resumen.modo), mismos datos"

e=$(peticion GET "$INT/rutas/999/detalle")
check P07.4 404 "$e" "ruta principal inexistente"

e=$(peticion GET "$INT/incidencias-activas")
check P07.5 200 "$e" "activas via integradora: $(campo resumen.total)"

e=$(peticion POST "$INT/incidencias" '{"ruta_id":999,"descripcion":"Ruta que no existe","estado":"activa","fecha":"2026-12-06"}')
check P07.6 422 "$e" "la integradora valida que la ruta existe"

# --- P12 --------------------------------------------------------------------

titulo "P12  Correlacion de peticiones"

MIA="prueba-$(date +%s)"
e=$(peticion GET "$GW/rutas" "" "X-Correlation-Id: $MIA")
check P12.1 200 "$e" "identificador propio enviado: $MIA"

if [ -f "$LOG_GW" ] && grep -q "$MIA" "$LOG_GW"; then
    echo "  P12.2   log  -> log   OK     aparece en el log de la pasarela:"
    grep -h "$MIA" "$LOG_GW" | tail -1 | cut -c1-200
    OK=$((OK + 1))
else
    echo "  P12.2   log  -> --    FALLO  no aparece en $LOG_GW"
    FALLO=$((FALLO + 1))
fi

if [ -n "$CORRELACION" ] && [ -f "$LOG_INT" ] && grep -q "$CORRELACION" "$LOG_INT" \
   && grep -q "$CORRELACION" "$LOG_GW"; then
    echo "  P12.3   dos  -> dos   OK     la correlacion $CORRELACION esta en los dos logs"
    OK=$((OK + 1))
else
    echo "  P12.3   dos  -> --    FALLO  la correlacion no aparece en los dos logs"
    FALLO=$((FALLO + 1))
fi

echo "  P12.4   el destino queda registrado en cada entrada de la pasarela:"
grep -h '"servicio"' "$LOG_GW" 2>/dev/null | tail -2 | cut -c1-200

# --- P11 (el ultimo: deja la pasarela limitada durante un minuto) ------------

titulo "P11  Limite de peticiones (429)"

LIMITE=$(grep -oP '^GATEWAY_RATE_LIMIT=\K[0-9]+' ../api-gateway/.env 2>/dev/null)
LIMITE=${LIMITE:-60}
TOTAL=$((LIMITE + 10))

echo "  enviando $TOTAL peticiones con un limite de $LIMITE por minuto..."

PRIMER429=0
for i in $(seq 1 $TOTAL); do
    c=$(curl -s -o /dev/null -w '%{http_code}' "$GW/rutas" -H 'Accept: application/json')
    if [ "$c" = "429" ] && [ "$PRIMER429" = "0" ]; then PRIMER429=$i; fi
done

if [ "$PRIMER429" != "0" ]; then
    check P11 429 429 "primer 429 en la peticion numero $PRIMER429 (limite $LIMITE)"
else
    check P11 429 "---" "no se alcanzo el limite en $TOTAL peticiones"
fi

echo
echo "  A partir de aqui la pasarela te va a devolver 429 durante un minuto."
echo "  Es lo esperado: el limite esta por IP."

printf '\n  %s OK, %s FALLO  (P01-P07, P11, P12)\n' "$OK" "$FALLO"
printf '  P08, P09 y P10:  bash pruebas_p2_fallos.sh\n'
printf '  P13:             cd ../api-integradora && php artisan experimento:pool\n\n'
