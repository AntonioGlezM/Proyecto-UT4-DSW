#!/usr/bin/env bash
# P3 jwtVoluntariado: P01-P12.
# Uso:  bash pruebas_p3.sh
# Las dos aplicaciones tienen que estar arrancadas (8000 y 8001).

INT=http://127.0.0.1:8000/api
VOL=http://127.0.0.1:8001/api
CUERPO=/tmp/p3_body.json
OK=0
FALLO=0

peticion() {  # metodo url token cuerpo
    local metodo=$1 url=$2 token=$3 cuerpo=$4
    local args=(-s -o "$CUERPO" -w '%{http_code}' -X "$metodo" "$url" -H 'Accept: application/json')
    [ -n "$token" ] && args+=(-H "Authorization: Bearer $token")
    [ -n "$cuerpo" ] && args+=(-H 'Content-Type: application/json' -d "$cuerpo")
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

plazas() {  # oportunidad_id
    curl -s -o /tmp/p3_cat.json "$INT/actividades"
    python3 - "$1" <<'PY' 2>/dev/null
import sys, json
oid = int(sys.argv[1])
try:
    d = json.load(open('/tmp/p3_cat.json'))['data']
except Exception:
    print('n/d'); sys.exit()
print(next((o['plazas_disponibles'] for o in d if o['id'] == oid), 'n/d'))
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

echo "P3 jwtVoluntariado - pruebas del enunciado"
echo "$(date '+%Y-%m-%d %H:%M')  ·  $(php -r 'echo "PHP ".PHP_VERSION;')"
echo "         esper obten"

if [ "$(peticion GET "$INT/actividades")" != "200" ]; then
    echo; echo "La integradora no responde en 8000. Arranca las dos aplicaciones."; exit 1
fi

# --- P01 --------------------------------------------------------------------

titulo "P01  Consulta publica y filtros, sin JWT"

e=$(peticion GET "$INT/actividades")
check P01.1 200 "$e" "oportunidades: $(campo data)"

e=$(peticion GET "$INT/actividades?estado=abierta")
check P01.2 200 "$e" "abiertas: $(campo data)"

e=$(peticion GET "$INT/actividades?fecha_desde=2027-02-01")
check P01.3 200 "$e" "desde febrero: $(campo data)"

e=$(peticion GET "$INT/actividades/1")
check P01.4 200 "$e" "detalle: $(campo data.titulo)"

e=$(peticion GET "$INT/actividades/9999")
check P01.5 404 "$e" "oportunidad inexistente"

# --- P02 --------------------------------------------------------------------

titulo "P02  Login valido e invalido"

e=$(peticion POST "$INT/login" "" '{"email":"ana@example.com","password":"Password123!"}')
TOKEN=$(campo access_token)
TTL=$(campo expires_in)
check P02.1 200 "$e" "JWT emitido: ${TOKEN:0:16}... (enmascarado), expires_in=$TTL s"

e=$(peticion POST "$INT/login" "" '{"email":"ana@example.com","password":"incorrecta"}')
check P02.2 401 "$e" "credenciales incorrectas"

e=$(peticion POST "$INT/login" "" '{"email":"no-es-correo"}')
check P02.3 422 "$e" "entrada invalida"

# --- P03 --------------------------------------------------------------------

titulo "P03  Acceso con y sin token"

e=$(peticion GET "$INT/mi-perfil")
check P03.1 401 "$e" "sin cabecera Authorization"

e=$(peticion GET "$INT/mi-perfil" "$TOKEN")
check P03.2 200 "$e" "usuario: $(campo email), rol: $(campo rol)"

echo "         claims del token: iss=$(campo claims.iss)  aud=$(campo claims.aud)  sub=$(campo claims.sub)"

e=$(peticion GET "$INT/mis-actividades" "$TOKEN")
check P03.3 200 "$e" "inscripciones propias: $(campo data)"

# --- P04, P05, P06: tokens de ensayo ---------------------------------------

titulo "P04-P06  Tokens manipulados, caducados y con iss/aud ajenos"

( cd ../api-voluntariado && php artisan jwt:ensayo --email=ana@example.com >/dev/null 2>&1 )

if [ ! -f /tmp/jwt_ensayo.sh ]; then
    echo "  No se pudieron generar los tokens de ensayo."
    echo "  Lanza a mano:  cd ../api-voluntariado && php artisan jwt:ensayo"
else
    # shellcheck disable=SC1091
    source /tmp/jwt_ensayo.sh

    e=$(peticion GET "$INT/mi-perfil" "$JWT_VALIDO")
    check P04.0 200 "$e" "token valido de referencia"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_FIRMA_ALTERADA")
    check P04.1 401 "$e" "firma alterada; campo email: '$(campo email)'"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_ALG_NONE")
    check P04.2 401 "$e" "algoritmo none fuera de la lista blanca"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_CADUCADO")
    check P05   401 "$e" "token caducado"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_EMISOR_MALO")
    check P06.1 401 "$e" "iss incorrecto, con firma valida"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_AUDIENCIA_MALA")
    check P06.2 401 "$e" "aud incorrecto, con firma valida"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_SUJETO_INEXISTENTE")
    check P06.3 401 "$e" "sub que no corresponde a ningun usuario"

    e=$(peticion GET "$INT/mi-perfil" "$JWT_SIN_EXP")
    check P06.4 401 "$e" "token sin caducidad"
fi

# --- P07 --------------------------------------------------------------------

titulo "P07  Inscripcion valida"

OPORTUNIDAD=2
ANTES=$(plazas $OPORTUNIDAD)

e=$(peticion POST "$INT/inscripciones" "$TOKEN" "{\"oportunidad_id\":$OPORTUNIDAD}")
INSCRIPCION=$(campo data.id)
DESPUES=$(plazas $OPORTUNIDAD)

check P07.1 201 "$e" "inscripcion id $INSCRIPCION"
check P07.2 "$((ANTES - 1))" "$DESPUES" "plazas $ANTES -> $DESPUES"

# --- P08 --------------------------------------------------------------------

titulo "P08  Duplicado y sin plazas"

e=$(peticion POST "$INT/inscripciones" "$TOKEN" "{\"oportunidad_id\":$OPORTUNIDAD}")
check P08.1 409 "$e" "duplicada: $(campo message)"

e=$(peticion POST "$INT/inscripciones" "$TOKEN" '{"oportunidad_id":5}')
check P08.2 409 "$e" "sin plazas: $(campo message)"

check P08.3 "$DESPUES" "$(plazas $OPORTUNIDAD)" "los dos 409 no tocaron las plazas"

# --- P09 --------------------------------------------------------------------

titulo "P09  Acceso ajeno y cancelacion repetida"

e=$(peticion POST "$INT/login" "" '{"email":"bruno@example.com","password":"Password123!"}')
BRUNO=$(campo access_token)
check P09.1 200 "$e" "login de Bruno: ${BRUNO:0:16}... (enmascarado)"

e=$(peticion PATCH "$INT/inscripciones/$INSCRIPCION/cancelar" "$BRUNO")
check P09.2 404 "$e" "Bruno no cancela la inscripcion de Ana"

e=$(peticion PATCH "$INT/inscripciones/$INSCRIPCION/cancelar" "$TOKEN")
TRAS1=$(plazas $OPORTUNIDAD)
check P09.3 200 "$e" "Ana cancela la suya"
check P09.4 "$ANTES" "$TRAS1" "plazas restauradas a $TRAS1"

e=$(peticion PATCH "$INT/inscripciones/$INSCRIPCION/cancelar" "$TOKEN")
check P09.5 409 "$e" "segunda cancelacion: $(campo message)"
check P09.6 "$ANTES" "$(plazas $OPORTUNIDAD)" "sigue en $(plazas $OPORTUNIDAD), no se duplico"

# --- P10 y P11 --------------------------------------------------------------

titulo "P10-P11  Autorizacion por rol"

NUEVA='{"titulo":"Recogida de ropa de abrigo","descripcion":"Clasificacion y reparto de ropa donada.","fecha":"2027-03-01","lugar":"Nave municipal","plazas_disponibles":10,"estado":"abierta"}'

e=$(peticion POST "$INT/actividades" "$TOKEN" "$NUEVA")
check P10.1 403 "$e" "Ana es usuario: $(campo message)"

e=$(peticion POST "$INT/actividades" "$TOKEN" "$(echo "$NUEVA" | sed 's/^{/{"rol":"gestor",/')")
check P10.2 403 "$e" "el rol enviado en el cuerpo se ignora"

e=$(peticion POST "$INT/login" "" '{"email":"carla@example.com","password":"Password123!"}')
GESTOR=$(campo access_token)
check P11.1 200 "$e" "login de Carla (gestor): ${GESTOR:0:16}... (enmascarado)"

e=$(peticion POST "$INT/actividades" "$GESTOR" "$NUEVA")
CREADA=$(campo data.id)
check P11.2 201 "$e" "creada con id $CREADA"

e=$(peticion GET "$INT/actividades")
check P11.3 200 "$e" "ahora hay $(campo data) oportunidades en la consulta publica"

# --- P12 --------------------------------------------------------------------

titulo "P12  Datos invalidos"

e=$(peticion POST "$INT/inscripciones" "$TOKEN" '{}')
check P12.1 422 "$e" "cuerpo vacio"

e=$(peticion POST "$INT/inscripciones" "$TOKEN" '{"oportunidad_id":99999}')
check P12.2 422 "$e" "oportunidad inexistente"

e=$(peticion POST "$INT/actividades" "$GESTOR" '{"titulo":"x","estado":"inventado"}')
check P12.3 422 "$e" "oportunidad mal formada"

e=$(peticion GET "$INT/actividades?estado=inventado")
check P12.4 422 "$e" "filtro invalido"

printf '\n  %s OK, %s FALLO  (P01-P12)\n' "$OK" "$FALLO"
printf '  P13:  bash pruebas_p3_fallos.sh\n'
printf '  P14:  comparacion Sanctum/JWT, va en la memoria\n\n'
