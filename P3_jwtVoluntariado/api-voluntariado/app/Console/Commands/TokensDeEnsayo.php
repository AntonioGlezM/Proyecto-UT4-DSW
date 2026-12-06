<?php

namespace App\Console\Commands;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Console\Command;

/**
 * Genera los tokens de ensayo de los experimentos P04, P05 y P06 en un
 * entorno controlado. Por pantalla solo se muestran las claims y el token
 * truncado: la salida se puede pegar en la memoria sin publicar nada.
 */
class TokensDeEnsayo extends Command
{
    protected $signature = 'jwt:ensayo
                            {--email=ana@example.com : Usuario para el que se emiten}
                            {--salida=/tmp/jwt_ensayo.sh : Fichero con los tokens completos}';

    protected $description = 'Genera tokens validos y manipulados para los experimentos';

    public function handle(): int
    {
        $usuario = User::where('email', $this->option('email'))->first();

        if ($usuario === null) {
            $this->error('No existe ese usuario. Siembra la base primero.');

            return self::FAILURE;
        }

        $clave     = (string) config('jwt.clave');
        $algoritmo = (string) config('jwt.algoritmo');
        $emisor    = (string) config('jwt.emisor');
        $destino   = (string) config('jwt.destinatario');
        $ahora     = time();
        $ttl       = (int) config('jwt.ttl_minutos') * 60;

        $base = [
            'iss' => $emisor,
            'aud' => $destino,
            'sub' => (string) $usuario->id,
            'iat' => $ahora,
            'exp' => $ahora + $ttl,
        ];

        $tokens = [];

        // 1. Valido, para contrastar con el resto.
        $tokens['VALIDO'] = ['token' => JWT::encode($base, $clave, $algoritmo),
                             'espera' => '200', 'por que' => 'firma y claims correctas'];

        // 2. Caducado: exp en el pasado.
        $tokens['CADUCADO'] = ['token' => JWT::encode(
            ['exp' => $ahora - 3600, 'iat' => $ahora - 7200] + $base, $clave, $algoritmo),
            'espera' => '401', 'por que' => 'exp anterior a ahora'];

        // 3. Firma alterada: el contenido es valido, la firma ya no cuadra.
        $tokens['FIRMA_ALTERADA'] = ['token' => $this->romperFirma($tokens['VALIDO']['token']),
            'espera' => '401', 'por que' => 'la firma no corresponde al contenido'];

        // 4. Algoritmo "none": token sin firma, el ataque clasico del RFC 8725.
        $tokens['ALG_NONE'] = ['token' => $this->sinFirma($base),
            'espera' => '401', 'por que' => 'algoritmo fuera de la lista blanca'];

        // 5. Emisor que no somos nosotros, con firma valida.
        $tokens['EMISOR_MALO'] = ['token' => JWT::encode(
            ['iss' => 'otro-emisor'] + $base, $clave, $algoritmo),
            'espera' => '401', 'por que' => 'iss distinto del configurado'];

        // 6. Audiencia ajena, con firma valida.
        $tokens['AUDIENCIA_MALA'] = ['token' => JWT::encode(
            ['aud' => 'otra-aplicacion'] + $base, $clave, $algoritmo),
            'espera' => '401', 'por que' => 'aud distinto del configurado'];

        // 7. Sujeto que no existe en la base.
        $tokens['SUJETO_INEXISTENTE'] = ['token' => JWT::encode(
            ['sub' => '999999'] + $base, $clave, $algoritmo),
            'espera' => '401', 'por que' => 'el sub no corresponde a ningun usuario'];

        // 8. Sin exp: un token sin caducidad no se acepta.
        $sinExp = $base;
        unset($sinExp['exp']);
        $tokens['SIN_EXP'] = ['token' => JWT::encode($sinExp, $clave, $algoritmo),
            'espera' => '401', 'por que' => 'falta la claim exp'];

        // --- Salida por pantalla: claims y token truncado ---------------

        $this->line('');
        $this->line('  Tokens de ensayo  ·  usuario ' . $usuario->email . ' (id ' . $usuario->id . ', rol ' . $usuario->rol . ')');
        $this->line('  ' . now()->format('Y-m-d H:i') . '  ·  alg ' . $algoritmo . '  ·  iss ' . $emisor . '  ·  aud ' . $destino);
        $this->line('');
        $this->line('  nombre                 espera  token (truncado)        motivo');

        foreach ($tokens as $nombre => $datos) {
            $this->line(sprintf('  %-22s %-6s  %-22s  %s',
                $nombre, $datos['espera'], substr($datos['token'], 0, 20) . '...', $datos['por que']));
        }

        // --- Fichero con los tokens completos ---------------------------

        $salida = (string) $this->option('salida');
        $lineas = ["# Tokens de ensayo generados el " . now()->format('Y-m-d H:i') . ".",
                   "# No subir este fichero al repositorio."];

        foreach ($tokens as $nombre => $datos) {
            $lineas[] = "export JWT_$nombre='" . $datos['token'] . "'";
        }

        file_put_contents($salida, implode("\n", $lineas) . "\n");

        $this->line('');
        $this->line('  Tokens completos en ' . $salida . ' (fuera del repositorio).');
        $this->line('  Para usarlos:  source ' . $salida);
        $this->line('');

        return self::SUCCESS;
    }

    /** Cambia un caracter de la firma sin tocar el contenido. */
    private function romperFirma(string $token): string
    {
        [$cabecera, $cuerpo, $firma] = explode('.', $token);

        $ultimo = substr($firma, -1);
        $nuevo  = $ultimo === 'A' ? 'B' : 'A';

        return $cabecera . '.' . $cuerpo . '.' . substr($firma, 0, -1) . $nuevo;
    }

    /** Token con alg "none" y firma vacia, construido a mano. */
    private function sinFirma(array $claims): string
    {
        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');

        return $b64(['typ' => 'JWT', 'alg' => 'none']) . '.' . $b64($claims) . '.';
    }
}
