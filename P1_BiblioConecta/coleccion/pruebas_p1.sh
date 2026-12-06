#!/usr/bin/env bash
# P1 BiblioConecta: las trece pruebas del enunciado.
# Uso:  bash pruebas_p1.sh
# Los tokens se imprimen enmascarados: la salida se puede capturar tal cual.

INT=http://127.0.0.1:8000/api
CUERPO=/tmp/p1_body.json
OK=0
FALLO=0

# --- utilidades -------------------------------------------------------------

peticion() {  # metodo url token cuerpo -> imprime el codigo HTTP
    local metodo=$1 url=$2 token=$3 cuerpo=$4
    local args=(-s -o "$CUERPO" -w '%{http_code}' -X "$metodo" "$url" -H 'Accept: application/json')
    [ -n "$token" ] && args+=(-H "Authorization: Bearer $token")
    [ -n "$cuerpo" ] && args+=(-H 'Content-Type: application/json' -d "$cuerpo")
    curl "${args[@]}"
}

campo() {  # ruta.separada.por.puntos sobre el ultimo cuerpo
    python3 - "$1" <<'PY' 2>/dev/null
import sys, json
try:
    d = json.load(open('/tmp/p1_body.json'))
except Exception:
    print(''); sys.exit()
for parte in sys.argv[1].split('.'):
    if isinstance(d, list):
        d = d[int(parte)] if parte.isdigit() else None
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

ejemplares() {  # libro_id -> existencias segun el catalogo publico
    curl -s -o /tmp/p1_cat.json "$INT/catalogo"
    python3 - "$1" <<'PY' 2>/dev/null
import sys, json
libro = int(sys.argv[1])
try:
    d = json.load(open('/tmp/p1_cat.json'))['data']
except Exception:
    print('n/d'); sys.exit()
print(next((l['ejemplares_disponibles'] for l in d if l['id'] == libro), 'n/d'))
PY
}

check() {  # id esperado obtenido nota
    if [ "$3" = "$2" ]; then
        OK=$((OK + 1));    printf '  %-7s %-4s -> %-4s  OK     %s\n' "$1" "$2" "$3" "$4"
    else
        FALLO=$((FALLO + 1)); printf '  %-7s %-4s -> %-4s  FALLO  %s\n' "$1" "$2" "$3" "$4"
    fi
}

titulo() { printf '\n%s\n' "$1"; }

# --- comprobacion previa ----------------------------------------------------

echo "P1 BiblioConecta - pruebas del enunciado"
echo "$(date '+%Y-%m-%d %H:%M')  ·  $(php -r 'echo "PHP ".PHP_VERSION;')"
echo "         esper obten"

if [ "$(peticion GET "$INT/catalogo")" != "200" ]; then
    echo; echo "La integradora no responde en 8000. Arranca las tres aplicaciones."; exit 1
fi

# --- P01 --------------------------------------------------------------------

titulo "P01  Consultas publicas y filtros"

e=$(peticion GET "$INT/catalogo")
check P01.1 200 "$e" "catalogo completo: $(campo data) libros"

e=$(peticion GET "$INT/catalogo?categoria=ciencia")
cats=$(python3 -c "import json;d=json.load(open('$CUERPO'))['data'];print(','.join(sorted({l['categoria'] for l in d})))" 2>/dev/null)
check P01.2 200 "$e" "filtro categoria -> categorias devueltas: $cats"

e=$(peticion GET "$INT/agenda")
check P01.3 200 "$e" "agenda publica"

e=$(peticion GET "$INT/agenda?fecha_desde=2026-01-01")
check P01.4 200 "$e" "filtro fecha_desde"

e=$(peticion GET http://127.0.0.1:8002/api/actividades)
check P01.5 200 "$e" "agenda directa, sin pasar por la integradora"

# --- P02 --------------------------------------------------------------------

titulo "P02  Login valido e invalido"

e=$(peticion POST "$INT/login" "" '{"email":"ana@example.com","password":"Password123!"}')
TOKEN=$(campo access_token)
check P02.1 200 "$e" "token emitido: ${TOKEN:0:12}... (enmascarado)"

e=$(peticion POST "$INT/login" "" '{"email":"ana@example.com","password":"incorrecta"}')
check P02.2 401 "$e" "credenciales incorrectas"

e=$(peticion POST "$INT/login" "" '{"email":"no-es-un-correo"}')
check P02.3 422 "$e" "entrada invalida en el login"

# --- P03 y P04 --------------------------------------------------------------

titulo "P03  Panel sin token o con token invalido"

e=$(peticion GET "$INT/mi-panel")
check P03.1 401 "$e" "sin cabecera Authorization"

e=$(peticion GET "$INT/mi-panel" "999|tokenQueNoExiste")
priv=$(campo usuario)
check P03.2 401 "$e" "token inventado; campo usuario: '${priv:-vacio}'"

titulo "P04  Panel valido"

e=$(peticion GET "$INT/mi-panel" "$TOKEN")
check P04 200 "$e" "biblioteca=$(campo estado_fuentes.biblioteca) agenda=$(campo estado_fuentes.agenda) parcial=$(campo parcial)"

# --- P05 --------------------------------------------------------------------

titulo "P05  Reserva valida (El Hobbit, id 7)"

ANTES=$(ejemplares 7)
e=$(peticion POST "$INT/reservas" "$TOKEN" '{"libro_id":7}')
RESERVA=$(campo data.id)
DESPUES=$(ejemplares 7)
check P05.1 201 "$e" "reserva id $RESERVA"
check P05.2 "$((ANTES - 1))" "$DESPUES" "existencias $ANTES -> $DESPUES"

# --- P06 --------------------------------------------------------------------

titulo "P06  Libro agotado y reserva duplicada"

e=$(peticion POST "$INT/reservas" "$TOKEN" '{"libro_id":7}')
check P06.1 409 "$e" "duplicada: $(campo message)"

e=$(peticion POST "$INT/reservas" "$TOKEN" '{"libro_id":8}')
check P06.2 409 "$e" "agotado: $(campo message)"

check P06.3 "$DESPUES" "$(ejemplares 7)" "las dos de 409 no tocaron existencias"

# --- P07 --------------------------------------------------------------------

titulo "P07  Entrada invalida"

e=$(peticion POST "$INT/reservas" "$TOKEN" '{}')
check P07.1 422 "$e" "cuerpo vacio"

e=$(peticion POST "$INT/reservas" "$TOKEN" '{"libro_id":99999}')
check P07.2 422 "$e" "libro inexistente"

# --- P08 --------------------------------------------------------------------

titulo "P08  Dos usuarios: nada ajeno"

e=$(peticion POST "$INT/login" "" '{"email":"bruno@example.com","password":"Password123!"}')
BRUNO=$(campo access_token)
check P08.1 200 "$e" "login de Bruno: ${BRUNO:0:12}... (enmascarado)"

e=$(peticion GET "$INT/mi-panel" "$BRUNO")
check P08.2 200 "$e" "panel de Bruno, usuario: $(campo usuario.email)"

e=$(peticion PATCH "$INT/reservas/1/cancelar" "$BRUNO")
check P08.3 404 "$e" "Bruno intenta cancelar la reserva 1, que es de Ana"

# --- P09 --------------------------------------------------------------------

titulo "P09  Cancelar dos veces"

e=$(peticion PATCH "$INT/reservas/$RESERVA/cancelar" "$TOKEN")
TRAS1=$(ejemplares 7)
check P09.1 200 "$e" "primera cancelacion"
check P09.2 "$ANTES" "$TRAS1" "existencias restauradas a $TRAS1"

e=$(peticion PATCH "$INT/reservas/$RESERVA/cancelar" "$TOKEN")
TRAS2=$(ejemplares 7)
check P09.3 409 "$e" "segunda cancelacion: $(campo message)"
check P09.4 "$ANTES" "$TRAS2" "sigue en $TRAS2, no se duplico"

# --- P10 --------------------------------------------------------------------

titulo "P10  Logout: se revoca solo el token usado"

e=$(peticion POST "$INT/login" "" '{"email":"ana@example.com","password":"Password123!"}')
TOKEN2=$(campo access_token)
check P10.1 200 "$e" "segundo token de Ana: ${TOKEN2:0:12}... (enmascarado)"

e=$(peticion GET "$INT/mi-panel" "$TOKEN2")
check P10.2 200 "$e" "el segundo token vale"

e=$(peticion POST "$INT/logout" "$TOKEN")
check P10.3 200 "$e" "logout con el PRIMER token"

e=$(peticion GET "$INT/mi-panel" "$TOKEN")
check P10.4 401 "$e" "el primero ya no sirve"

e=$(peticion GET "$INT/mi-panel" "$TOKEN2")
check P10.5 200 "$e" "el segundo SIGUE sirviendo"

# --- resumen ----------------------------------------------------------------

printf '\n  %s OK, %s FALLO  (P01-P10)\n' "$OK" "$FALLO"
printf '  P11, P12 y P13 van aparte: bash pruebas_p1_fallos.sh\n\n'
