<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Valida las areas de Colombia de la cache de NavData contra la tabla ENR 5.1
 * del AIP (limites verticales). Solo lectura.
 *
 *   php artisan phpvms:airspace-validate
 *   php artisan phpvms:airspace-validate --json
 *
 * La tabla de referencia esta copiada del AIP Colombia, ENR 5.1 (limites
 * superior/inferior). Si el AIP cambia, se actualiza esta constante.
 *
 * La geometria (centro/radio) NO se puede validar con la tabla resumen: hay que
 * mirar las cartas ENR 5.1-x. Las correcciones conocidas viven en
 * config/airspace_overrides.php.
 */
class AirspaceValidate extends Command
{
    protected $signature = 'phpvms:airspace-validate {--json}';

    protected $description = 'Compara las areas de Colombia de NavData con los limites del AIP ENR 5.1';

    /** AIP Colombia ENR 5.1: codigo => [limite inferior, limite superior] */
    private const AIP = [
        'SKD36' => ['GND', '10000 FT AGL'],
        'SKD37' => ['GND', '4500 FT AGL'],
        'SKD41' => ['GND', '20000 FT AGL'],
        'SKD43' => ['GND', '6500 FT AGL'],
        'SKD46' => ['GND', '8000 FT AGL'],
        'SKP28' => ['GND', '9000 FT AGL'],
        'SKP29' => ['GND', '10500 FT AMSL'],
        'SKP30' => ['GND', '8500 FT AMSL'],
        'SKP31' => ['GND', '14000 FT AMSL'],
        'SKP32' => ['GND', '8000 FT AMSL'],
        'SKP35' => ['GND', '12000 FT AMSL'],
        'SKP48' => ['GND', '12500 FT AMSL'],
        'SKR1'  => ['500 FT AMSL', '3500 FT AMSL'],
        'SKR5'  => ['GND', '8000 FT AMSL'],          // SUR (fila del resumen)
        'SKR5 NORTE'    => ['GND', '6500 FT AMSL'],  // carta ENR 5.1-16
        'SKR5 CORREDOR' => ['GND', '5000 FT AMSL'],  // carta ENR 5.1-16
        'SKR6'  => ['GND', '17500 FT AGL'],
        'SKR7'  => ['9000 FT AMSL', 'FL190'],
        'SKR8'  => ['GND', '7000 FT AMSL'],
        'SKR9'  => ['GND', '11500 FT AMSL'],
        'SKR10' => ['GND', 'UNL'],
        'SKR11' => ['9000 FT AMSL', 'FL190'],
        'SKR12' => ['10500 FT AMSL', '17500 FT AMSL'],
        'SKR16' => ['GND', '4500 FT AMSL'],
        'SKR17' => ['GND', '2000 FT AMSL'],
        'SKR18' => ['GND', '5500 FT AMSL'],
        'SKR19' => ['GND', '7500 FT AMSL'],
        'SKR23' => ['5000 FT AMSL', '18000 FT AMSL'],
        'SKR24' => ['10000 FT AMSL', '18000 FT AMSL'],
        'SKR25' => ['GND', '5000 FT AMSL'],
        'SKR26' => ['GND', '12500 FT AMSL'],
        'SKR27' => ['GND', '9000 FT AMSL'],
        'SKR33' => ['GND', '13000 FT AMSL'],
        'SKR39' => ['GND', '2500 FT AMSL'],
        'SKR40' => ['GND', '18500 FT AMSL'],
        'SKR44' => ['GND', '8500 FT AMSL'],
        'SKR45' => ['GND', '1000 FT AMSL'],
        'SKR47' => ['GND', '6500 FT AMSL'],
        'SKR49' => ['GND', '2000 FT AMSL'],
        'SKR50' => ['GND', '18000 FT AGL'],
    ];

    public function handle(): int
    {
        $file = storage_path('app/auditoria/airspaces.json');

        if (!File::exists($file)) {
            $this->error('No existe la cache de areas: '.$file);

            return self::FAILURE;
        }

        $cache = json_decode((string) File::get($file), true);
        $areas = [];

        foreach (($cache['areas'] ?? []) as $name => $area) {
            if (str_starts_with(strtoupper($name), 'SK')) {
                $areas[] = ['name' => $name, 'lower' => $area['lower'] ?? '', 'upper' => $area['upper'] ?? ''];
            }
        }

        $rows = [];
        $issues = 0;
        $used = [];

        foreach ($areas as $area) {
            $key = $this->aipKeyFor($area['name']);

            if ($key === null) {
                $rows[] = [$area['name'], '—', trim($area['lower'].' / '.$area['upper']), 'EXTRA (no en AIP)'];
                $issues++;

                continue;
            }

            $used[$key] = true;
            [$aipLower, $aipUpper] = self::AIP[$key];
            $ok = $this->feet($area['lower']) === $this->feet($aipLower)
                && $this->feet($area['upper']) === $this->feet($aipUpper);

            if (!$ok) {
                $issues++;
            }

            $rows[] = [$area['name'], $aipLower.' / '.$aipUpper, trim($area['lower'].' / '.$area['upper']), $ok ? 'OK' : 'DIFERENTE'];
        }

        foreach (self::AIP as $code => [$aipLower, $aipUpper]) {
            if (!isset($used[$code])) {
                $rows[] = [$code, $aipLower.' / '.$aipUpper, '—', 'FALTA EN NAVDATA'];
                $issues++;
            }
        }

        usort($rows, fn ($a, $b) => strcmp($a[0], $b[0]));

        if ($this->option('json')) {
            $this->line(json_encode(['rows' => $rows, 'issues' => $issues], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->table(['Área', 'AIP ENR 5.1', 'NavData', 'Estado'], $rows);
        $this->line(sprintf('%d discrepancias de %d entradas del AIP', $issues, count(self::AIP)));

        return self::SUCCESS;
    }

    /**
     * Clave del AIP que corresponde al area: la coincidencia de prefijo mas larga.
     */
    private function aipKeyFor(string $name): ?string
    {
        $name = strtoupper($name);
        $best = null;

        foreach (array_keys(self::AIP) as $key) {
            // El nombre puede seguir con espacio, barra, guion... pero no con otro
            // digito o letra (SKR5 no debe casar con SKR50).
            if ($name === $key || preg_match('/^'.preg_quote($key, '/').'(?![A-Z0-9])/', $name)) {
                if ($best === null || strlen($key) > strlen($best)) {
                    $best = $key;
                }
            }
        }

        return $best;
    }

    private function feet(string $display): ?int
    {
        $display = strtoupper(trim($display));

        if ($display === '' || str_contains($display, 'GND') || str_contains($display, 'SFC')) {
            return 0;
        }

        if (str_contains($display, 'UNL') || str_contains($display, 'FL999')) {
            return 99999;
        }

        if (preg_match('/FL\s*(\d{2,3})/', $display, $m)) {
            return ((int) $m[1]) * 100;
        }

        if (preg_match('/(\d{3,6})/', $display, $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
