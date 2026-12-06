<?php

namespace App\Services;

use App\Exceptions\TokenInvalido;
use App\Models\User;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;

/**
 * Emision y verificacion de JWT con firebase/php-jwt. No se implementa
 * criptografia propia: la biblioteca firma y comprueba la firma.
 */
class ServicioJwt
{
    /** Token firmado para un usuario, con las claims minimas del enunciado. */
    public function emitir(User $usuario): array
    {
        $ahora = time();
        $ttl   = (int) config('jwt.ttl_minutos') * 60;

        $claims = [
            'iss' => (string) config('jwt.emisor'),        // quien lo emite
            'aud' => (string) config('jwt.destinatario'),  // para quien es
            'sub' => (string) $usuario->id,                // de quien habla
            'iat' => $ahora,                               // cuando se emitio
            'exp' => $ahora + $ttl,                        // hasta cuando vale
        ];

        return [
            'access_token' => JWT::encode($claims, $this->clave(), (string) config('jwt.algoritmo')),
            'token_type'   => 'Bearer',
            'expires_in'   => $ttl,
            'claims'       => $claims,
        ];
    }

    /**
     * Verifica criptograficamente el token y comprueba las claims.
     * Decodificar no es verificar: aqui se hacen las dos cosas.
     */
    public function verificar(string $token): array
    {
        JWT::$leeway = (int) config('jwt.margen_segundos');

        $algoritmos = (array) config('jwt.algoritmos_admitidos');

        // La cabecera se mira antes para rechazar "none" y cualquier
        // algoritmo fuera de la lista blanca.
        $algoritmo = $this->algoritmoDeLaCabecera($token);

        if (! in_array($algoritmo, $algoritmos, true)) {
            throw new TokenInvalido('algoritmo_no_permitido');
        }

        try {
            // Esta llamada comprueba la firma, y tambien exp y nbf si existen.
            $claims = (array) JWT::decode($token, new Key($this->clave(), $algoritmo));
        } catch (ExpiredException $e) {
            throw new TokenInvalido('caducado');
        } catch (SignatureInvalidException $e) {
            throw new TokenInvalido('firma_invalida');
        } catch (\UnexpectedValueException|\DomainException $e) {
            throw new TokenInvalido('malformado');
        }

        foreach (['iss', 'aud', 'sub', 'iat', 'exp'] as $obligatoria) {
            if (! array_key_exists($obligatoria, $claims)) {
                throw new TokenInvalido("falta_$obligatoria");
            }
        }

        if (! is_numeric($claims['iat']) || ! is_numeric($claims['exp'])) {
            throw new TokenInvalido('tipo_de_claim_incorrecto');
        }

        if ($claims['iss'] !== config('jwt.emisor')) {
            throw new TokenInvalido('emisor_incorrecto');
        }

        // aud puede ser texto o lista, segun la RFC 7519.
        $destinatarios = (array) $claims['aud'];

        if (! in_array(config('jwt.destinatario'), $destinatarios, true)) {
            throw new TokenInvalido('audiencia_incorrecta');
        }

        return $claims;
    }

    /** Usuario del sub, comprobando que todavia existe. */
    public function usuarioDe(array $claims): User
    {
        if (! is_string($claims['sub']) && ! is_int($claims['sub'])) {
            throw new TokenInvalido('sub_con_tipo_incorrecto');
        }

        $usuario = User::find((int) $claims['sub']);

        if ($usuario === null) {
            throw new TokenInvalido('sujeto_inexistente');
        }

        return $usuario;
    }

    private function clave(): string
    {
        $clave = (string) config('jwt.clave');

        if ($clave === '') {
            throw new \RuntimeException('Falta JWT_SECRET en el entorno.');
        }

        return $clave;
    }

    /** Lee el "alg" de la cabecera sin dar por buena ninguna otra parte. */
    private function algoritmoDeLaCabecera(string $token): string
    {
        $partes = explode('.', $token);

        if (count($partes) !== 3) {
            throw new TokenInvalido('formato_incorrecto');
        }

        $cabecera = json_decode(
            base64_decode(strtr($partes[0], '-_', '+/'), true) ?: '',
            true
        );

        if (! is_array($cabecera) || ! isset($cabecera['alg']) || ! is_string($cabecera['alg'])) {
            throw new TokenInvalido('cabecera_invalida');
        }

        return $cabecera['alg'];
    }
}
