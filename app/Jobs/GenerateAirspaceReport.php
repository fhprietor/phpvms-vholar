<?php

namespace App\Jobs;

use App\Models\Pirep;
use App\Services\AirspaceReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Genera el informe de incursion de espacio aereo de un PIREP en revision.
 *
 * Corre en cola porque dibujar el mapa y llamar a la IA tarda segundos y
 * `PirepService::submit()` se ejecuta dentro del request del cliente ACARS.
 * Un fallo aqui no puede afectar al PIREP: se registra y se deja pasar.
 */
class GenerateAirspaceReport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public $tries = 1;

    public $timeout = 180;

    public function __construct(public string $pirepId)
    {
    }

    public function handle(AirspaceReportService $service): void
    {
        $pirep = Pirep::find($this->pirepId);

        if ($pirep === null) {
            return;
        }

        $service->generate($pirep);
    }

    public function failed(Throwable $e): void
    {
        Log::error('GenerateAirspaceReport fallo para '.$this->pirepId.': '.$e->getMessage());
    }
}
