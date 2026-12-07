<?php

namespace App\Console\Commands;

use App\Services\GatewayCliente;
use Illuminate\Console\Command;

/**
 * Experimento del enunciado: detalle de ruta en secuencial frente a
 * concurrente con Http::pool(), con los mismos datos y condiciones.
 */
class ExperimentoPool extends Command
{
    protected $signature = 'experimento:pool
                            {--ruta=1 : Id de la ruta a consultar}
                            {--repeticiones=5 : Mediciones por modo}
                            {--calentamiento=1 : Llamadas previas que no se miden}';

    protected $description = 'Compara el detalle de ruta en modo secuencial y concurrente';

    public function handle(): int
    {
        $ruta          = (int) $this->option('ruta');
        $repeticiones  = max(5, (int) $this->option('repeticiones'));
        $calentamiento = max(0, (int) $this->option('calentamiento'));

        $this->line('');
        $this->line("  Experimento secuencial vs concurrente  ·  ruta $ruta  ·  $repeticiones mediciones por modo");
        $this->line('  ' . now()->format('Y-m-d H:i'));

        // Las primeras llamadas pagan arranque de framework y conexiones:
        // se descartan para que las dos series compitan en igualdad.
        for ($i = 0; $i < $calentamiento; $i++) {
            $this->secuencial($ruta);
            $this->concurrente($ruta);
        }

        $secuenciales = [];
        $concurrentes = [];

        for ($i = 1; $i <= $repeticiones; $i++) {
            $secuenciales[] = $this->secuencial($ruta);
            $concurrentes[] = $this->concurrente($ruta);
        }

        $this->line('');
        $this->line('   #   secuencial   concurrente');

        for ($i = 0; $i < $repeticiones; $i++) {
            $this->line(sprintf('  %2d   %7d ms   %7d ms', $i + 1, $secuenciales[$i], $concurrentes[$i]));
        }

        $medSec = $this->mediana($secuenciales);
        $medCon = $this->mediana($concurrentes);

        $this->line('');
        $this->line(sprintf('  mediana   %7d ms   %7d ms', $medSec, $medCon));
        $this->line(sprintf('  minimo    %7d ms   %7d ms', min($secuenciales), min($concurrentes)));
        $this->line(sprintf('  maximo    %7d ms   %7d ms', max($secuenciales), max($concurrentes)));

        $this->line('');

        if ($medCon < $medSec) {
            $this->line(sprintf('  La concurrente es %d ms mas rapida en mediana (%.0f%%).',
                $medSec - $medCon, 100 * ($medSec - $medCon) / max($medSec, 1)));
        } else {
            $this->line(sprintf('  La concurrente NO mejora: %d ms mas lenta en mediana.', $medCon - $medSec));
        }

        $this->line('');
         $this->line('  Nota: php artisan serve usa el servidor embebido de PHP, que con un');
        $this->line('  solo trabajador atiende las peticiones de una en una. El cuello de');
        $this->line('  botella es la pasarela, que es quien recibe las tres a la vez: con un');
        $this->line('  trabajador las encola y Http::pool() no puede solapar nada, e incluso');
        $this->line('  sale peor por el coste del multiplexado.');
        $this->line('  Para contrastarlo, arranca la pasarela y los tres backends asi:');
        $this->line('      PHP_CLI_SERVER_WORKERS=4 php artisan serve');
        $this->line('');

        return self::SUCCESS;
    }

    /** Las tres consultas una detras de otra. */
    private function secuencial(int $ruta): int
    {
        $cliente  = new GatewayCliente();
        $arranque = microtime(true);

        $cliente->ruta($ruta);
        $cliente->paradas(['ruta_id' => $ruta]);
        $cliente->incidencias(['ruta_id' => $ruta]);

        return (int) round((microtime(true) - $arranque) * 1000);
    }

    /** Las tres a la vez con Http::pool(). */
    private function concurrente(int $ruta): int
    {
        $cliente  = new GatewayCliente();
        $arranque = microtime(true);

        $cliente->detalleConcurrente($ruta);

        return (int) round((microtime(true) - $arranque) * 1000);
    }

    private function mediana(array $valores): int
    {
        sort($valores);
        $n = count($valores);

        return $n % 2
            ? (int) $valores[intdiv($n, 2)]
            : (int) round(($valores[$n / 2 - 1] + $valores[$n / 2]) / 2);
    }
}
