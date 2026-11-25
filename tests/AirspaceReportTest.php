<?php

namespace Tests;

use App\Models\Acars;
use App\Models\Enums\AcarsType;
use App\Models\Enums\PirepState;
use App\Models\PirepAirspaceReport;
use App\Services\AirspaceMapRenderer;
use App\Services\AirspaceReportService;
use App\Services\AirspaceService;
use App\Services\PirepService;

/**
 * Informe automatico de incursion de espacio aereo.
 *
 * Se prueba sin red: el area se inyecta en un cache temporal y no hay clave de
 * IA, asi que el resumen debe salir determinista. La fila es unica por PIREP.
 */
final class AirspaceReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->addData('base');
        $this->addData('fleet');
    }

    private function service(): AirspaceReportService
    {
        $box = [[-74.2, 9.5], [-73.9, 9.5], [-73.9, 9.8], [-74.2, 9.8], [-74.2, 9.5]];

        $cache = tempnam(sys_get_temp_dir(), 'asp').'.json';
        file_put_contents($cache, json_encode([
            'areas' => [
                'SKP99 / TEST' => [
                    'name' => 'SKP99 / TEST', 'type' => 'Prohibited', 'lower' => 'GND', 'upper' => '8000ft MSL',
                    'rings' => [$box],
                ],
            ],
            'cells' => ['37,-297' => ['SKP99 / TEST'], '38,-297' => ['SKP99 / TEST'], '39,-297' => ['SKP99 / TEST']],
        ]));

        return new AirspaceReportService(new AirspaceService($cache), new AirspaceMapRenderer());
    }

    private function pendingPirep(): \App\Models\Pirep
    {
        $pirep = $this->createPirep();
        app(PirepService::class)->create($pirep);
        $pirep->update([
            'state'  => PirepState::PENDING,
            'notes'  => 'vmsOpenACars Report | AIRSPACE VIOLATION: PROHIBITED SKP99',
        ]);
        $pirep->refresh();

        $points = [
            ['2026-11-25 07:50:00', 9.40, -74.05, 7500],
            ['2026-11-25 07:52:00', 9.55, -74.05, 6200],
            ['2026-11-25 07:53:00', 9.70, -74.05, 5400],
            ['2026-11-25 07:54:00', 9.85, -74.05, 4600],
        ];

        foreach ($points as [$time, $lat, $lon, $alt]) {
            Acars::create([
                'pirep_id'     => $pirep->id,
                'type'         => AcarsType::FLIGHT_PATH,
                'sim_time'     => $time,
                'lat'          => $lat,
                'lon'          => $lon,
                'altitude_msl' => $alt,
                'altitude_agl' => $alt - 2000,
                'heading'      => 0,
                'gs'           => 180,
            ]);
        }

        return $pirep;
    }

    public function test_it_reports_the_incursion_with_altitude_evidence(): void
    {
        $pirep = $this->pendingPirep();

        $report = $this->service()->generate($pirep);

        $this->assertNotNull($report);
        $this->assertSame('SKP99 / TEST', $report->area);
        $this->assertGreaterThan(0, $report->samples_inside);
        $this->assertTrue($report->below_ceiling);
        $this->assertNotNull($report->entry_at);
        $this->assertNotNull($report->exit_at);
        $this->assertNotNull($report->min_alt_ft);
        $this->assertLessThan(8000, $report->min_alt_ft);
        $this->assertNotNull($report->ai_summary);
        $this->assertStringContainsString('SKP99', $report->ai_summary);
        $this->assertFileExists($report->image_path);
    }

    public function test_it_is_idempotent(): void
    {
        $pirep = $this->pendingPirep();
        $service = $this->service();

        $service->generate($pirep);
        $service->generate($pirep);

        $this->assertSame(1, PirepAirspaceReport::where('pirep_id', $pirep->id)->count());
    }

    public function test_a_pirep_without_airspace_violation_has_no_report(): void
    {
        $pirep = $this->createPirep();
        app(PirepService::class)->create($pirep);

        $this->assertNull($this->service()->generate($pirep->refresh()));
    }
}
