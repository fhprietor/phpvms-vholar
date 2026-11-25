<?php

namespace App\Services;

use App\Contracts\Service;
use App\Models\Acars;
use App\Models\Enums\AcarsType;
use App\Models\Pirep;
use App\Models\PirepAirspaceReport;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Informe automatico de una incursion de espacio aereo.
 *
 * Cuando un PIREP llega a revision por espacio aereo, calcula la evidencia con
 * datos duros (area de NavData, traza del ACARS, altitud), genera el mapa y pide
 * a la IA un resumen en lenguaje natural. Piloto y revisor lo ven en la ficha
 * del PIREP.
 *
 * La IA es ADVISORY: solo redacta a partir de los hechos calculados aqui; no
 * decide, y la recomendacion lo dice. Si no hay clave, falla o tarda, queda un
 * resumen determinista con las mismas cifras.
 *
 * Nada de esto puede romper el ciclo del PIREP: si falla, se registra y se sigue.
 */
final class AirspaceReportService extends Service
{
    private AirspaceService $airspaces;

    private AirspaceMapRenderer $renderer;

    public function __construct(?AirspaceService $airspaces = null, ?AirspaceMapRenderer $renderer = null)
    {
        $this->airspaces = $airspaces ?? app(AirspaceService::class);
        $this->renderer = $renderer ?? app(AirspaceMapRenderer::class);
    }

    public function generate(Pirep $pirep): ?PirepAirspaceReport
    {
        $violation = app(AirspaceReviewService::class)->violationFor($pirep);

        if ($violation === null) {
            return null;
        }

        $track = $this->track($pirep);

        if (count($track) < 2) {
            return null;
        }

        $area = $this->airspaces->areaNamed($violation, $track);

        if ($area === null) {
            Log::warning('AirspaceReportService: no se encontro el area de NavData', [
                'pirep_id'  => $pirep->id,
                'violation' => $violation,
            ]);

            return null;
        }

        $ceiling = $this->limitFt($area['upper'] ?? '');
        $floor = $this->limitFt($area['lower'] ?? '');

        foreach ($track as &$p) {
            $p['geo'] = $this->inAnyRing($p['lat'], $p['lon'], $area['rings']);
            $p['in'] = $p['geo']
                && ($floor === null || $p['alt'] >= $floor)
                && ($ceiling === null || $p['alt'] <= $ceiling);
        }
        unset($p);

        $incursion = array_values(array_filter($track, fn ($p) => $p['in']));
        $geo = array_values(array_filter($track, fn ($p) => $p['geo']));
        $used = $incursion !== [] ? $incursion : $geo;
        $entry = $used[0] ?? null;
        $exit = end($used) ?: null;

        $alts = array_map(fn ($p) => (float) $p['alt'], $incursion);
        $seconds = $entry && $exit ? max(0, $exit['ts'] - $entry['ts']) : 0;

        $stats = [
            'inside' => count($incursion),
            'geo_inside' => count($geo),
            'seconds' => $seconds,
            'min_alt' => $alts !== [] ? (int) round(min($alts)) : null,
            'max_alt' => $alts !== [] ? (int) round(max($alts)) : null,
            'ceiling_ft' => $ceiling,
            'floor_ft' => $floor,
        ];

        $verdict = $this->verdict($stats, $area);

        $imagePath = storage_path('app/auditoria/airspace/pirep-'.$pirep->id.'.png');

        try {
            $this->renderer->render([
                'title'    => 'Incursión de espacio aéreo — '.$area['name'],
                'subtitle' => 'Vuelo '.$pirep->ident.' · '.$pirep->dpt_airport_id.'–'.$pirep->arr_airport_id
                    .' · '.($pirep->submitted_at ? $pirep->submitted_at->format('d M Y') : '')
                    .' · '.$pirep->user?->rank?->name.' · '.$pirep->source_name,
                'area'     => [
                    'name'          => $area['name'],
                    'type'          => $this->typeLabel((string) $area['type']),
                    'limits'        => trim($area['lower'].' – '.$area['upper']),
                    'ceiling_ft'    => $ceiling,
                    'ceiling_label' => $area['upper'] ?: 'sin techo',
                ],
                'rings'  => $area['rings'],
                'points' => $track,
                'entry'  => $entry ? ['lat' => $entry['lat'], 'lon' => $entry['lon'], 'alt' => $entry['alt'], 'time' => $entry['time'], 'ts' => $entry['ts']] : null,
                'exit'   => $exit ? ['lat' => $exit['lat'], 'lon' => $exit['lon'], 'alt' => $exit['alt'], 'time' => $exit['time'], 'ts' => $exit['ts']] : null,
                'stats'  => [
                    'label'     => $this->statsLabel($stats),
                    'alt_label' => $stats['min_alt'] !== null ? number_format($stats['min_alt'], 0, ',', '.').'–'.number_format($stats['max_alt'], 0, ',', '.').' ft' : '—',
                ],
                'verdict' => $verdict,
            ], $imagePath);
        } catch (\Throwable $e) {
            Log::error('AirspaceReportService: no se pudo dibujar el mapa: '.$e->getMessage());
            $imagePath = null;
        }

        $facts = [
            'violation'    => $violation,
            'area'         => $area['name'],
            'area_type'    => $area['type'],
            'limits'       => trim($area['lower'].' – '.$area['upper']),
            'floor_ft'     => $floor,
            'ceiling_ft'   => $ceiling,
            'entry_utc'    => $entry['time'] ?? null,
            'exit_utc'     => $exit['time'] ?? null,
            'seconds'      => $seconds,
            'samples'      => $stats['inside'],
            'geo_samples'  => $stats['geo_inside'],
            'min_alt_ft'   => $stats['min_alt'],
            'max_alt_ft'   => $stats['max_alt'],
            'route_ack'    => $this->fieldValue($pirep, 'route_ack'),
            'route_area'   => $this->fieldValue($pirep, 'route_airspace'),
            'pirep'        => $pirep->ident,
            'route'        => $pirep->dpt_airport_id.'–'.$pirep->arr_airport_id,
            'date'         => $pirep->submitted_at?->toIso8601String(),
            'source'       => $pirep->source_name,
            'rank'         => $pirep->user?->rank?->name,
        ];

        [$aiModel, $aiVerdict, $aiSummary, $aiPoints] = $this->aiSummary($facts, $verdict);

        return PirepAirspaceReport::updateOrCreate(['pirep_id' => $pirep->id], [
            'area'           => $area['name'],
            'area_type'      => $area['type'],
            'limits'         => trim($area['lower'].' – '.$area['upper']),
            'ceiling_ft'     => $ceiling,
            'entry_at'       => $entry ? date('Y-m-d H:i:s', $entry['ts']) : null,
            'exit_at'        => $exit ? date('Y-m-d H:i:s', $exit['ts']) : null,
            'seconds_inside' => $seconds,
            'samples_inside' => $stats['inside'],
            'min_alt_ft'     => $stats['min_alt'],
            'max_alt_ft'     => $stats['max_alt'],
            'below_ceiling'  => $stats['inside'] > 0,
            'image_path'     => $imagePath,
            'ai_model'       => $aiModel,
            'ai_verdict'     => $aiVerdict,
            'ai_summary'     => $aiSummary,
            'ai_points'      => $aiPoints,
            'facts'          => $facts,
        ]);
    }

    // ------------------------------------------------------------------ datos

    /**
     * @return array<int, array{lat: float, lon: float, alt: float, ts: int, time: string, in: bool, geo: bool}>
     */
    private function track(Pirep $pirep): array
    {
        $rows = Acars::where('pirep_id', $pirep->id)
            ->where('type', AcarsType::FLIGHT_PATH)
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->get(['sim_time', 'lat', 'lon', 'altitude_msl']);

        $out = [];

        foreach ($rows as $row) {
            $alt = (float) $row->altitude_msl;
            $ts = $row->sim_time ? strtotime((string) $row->sim_time) : false;

            if ($alt <= 0 || $ts === false) {
                continue;
            }

            $out[] = [
                'lat'  => (float) $row->lat,
                'lon'  => (float) $row->lon,
                'alt'  => $alt,
                'ts'   => $ts,
                'time' => gmdate('H:i:s', $ts),
                'in'   => false,
                'geo'  => false,
            ];
        }

        usort($out, fn ($a, $b) => $a['ts'] <=> $b['ts']);

        return $out;
    }

    private function inAnyRing(float $lat, float $lon, array $rings): bool
    {
        foreach ($rings as $ring) {
            $c = false;
            $n = count($ring);

            for ($i = 0; $i < $n; $i++) {
                [$x1, $y1] = $ring[$i];
                [$x2, $y2] = $ring[($i + 1) % $n];

                if ((($y1 > $lat) !== ($y2 > $lat)) && ($lon < ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1) + $x1)) {
                    $c = !$c;
                }
            }

            if ($c) {
                return true;
            }
        }

        return false;
    }

    /**
     * "8000ft MSL" -> 8000; "FL100" -> 10000; "GND" -> null (sin limite).
     */
    private function limitFt(string $display): ?int
    {
        $display = strtoupper(trim($display));

        if ($display === '' || str_contains($display, 'GND') || str_contains($display, 'SFC') || str_contains($display, 'UNL')) {
            return null;
        }

        if (preg_match('/FL\s*(\d{2,3})/', $display, $m)) {
            return ((int) $m[1]) * 100;
        }

        if (preg_match('/(\d{3,6})/', $display, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    private function fieldValue(Pirep $pirep, string $name): ?string
    {
        foreach ($pirep->field_values()->get() as $value) {
            if ($value->name === $name) {
                return (string) $value->value;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------ juicio

    private function verdict(array $stats, array $area): array
    {
        if ($stats['inside'] > 0) {
            return [
                'alert' => true,
                'label' => 'INCURSIÓN CONFIRMADA',
                'text'  => $stats['inside'].' muestras dentro y por debajo del techo del área.',
            ];
        }

        if ($stats['geo_inside'] > 0) {
            return [
                'alert' => false,
                'label' => 'SIN INCURSIÓN EN EL VOLUMEN',
                'text'  => 'Cruzó sobre el área, pero por encima del techo: no invade el volumen restringido.',
            ];
        }

        return [
            'alert' => false,
            'label' => 'NO REPRODUCIDA',
            'text'  => 'La traza no entra en el área: posible falso positivo del cliente.',
        ];
    }

    private function statsLabel(array $stats): string
    {
        $min = (int) floor($stats['seconds'] / 60);
        $seg = $min > 0 ? $min.' min' : $stats['seconds'].' s';

        return $seg.' · '.$stats['inside'].' muestras';
    }

    private function typeLabel(string $type): string
    {
        return match (strtolower($type)) {
            'prohibited' => 'Prohibida',
            'restricted' => 'Restringida',
            'danger'     => 'Peligrosa',
            default      => $type,
        };
    }

    // ------------------------------------------------------------------ IA

    /**
     * @return array{0: string|null, 1: string|null, 2: string|null, 3: array<int, string>|null}
     */
    private function aiSummary(array $facts, array $verdict): array
    {
        $key = trim((string) setting('general.deepseek_api_key', ''));

        if ($key === '') {
            return [null, $verdict['label'], $this->deterministicSummary($facts, $verdict), null];
        }

        $model = trim((string) setting('general.deepseek_model', 'deepseek-flash')) ?: 'deepseek-flash';

        $system = 'Eres analista de operaciones de una aerolinea virtual. Recibes HECHOS ya calculados '
            .'(no inventes cifras, no cites datos que no esten en el JSON). Redacta en espanol, claro y '
            .'neutral. Responde SOLO un objeto JSON con: {"verdict": "frase corta", "summary": "2-4 frases", '
            .'"points": ["punto clave", "..."]}. La valoracion es orientativa: termina el summary (o un punto) '
            .'indicando que la decision final es del revisor humano. No insultes ni acuses al piloto; describe hechos.';

        try {
            $resp = Http::withToken($key)
                ->timeout(90)
                ->post('https://api.deepseek.com/chat/completions', [
                    'model'    => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => json_encode(['hechos' => $facts, 'veredicto_calculado' => $verdict['label']], JSON_UNESCAPED_UNICODE)],
                    ],
                    'max_tokens'       => 1200,
                    'temperature'      => 0.2,
                    'reasoning_effort' => 'low',
                    'response_format'  => ['type' => 'json_object'],
                ]);

            if (!$resp->ok()) {
                throw new \RuntimeException('HTTP '.$resp->status());
            }

            $body = $resp->json();
            $content = $body['choices'][0]['message']['content'] ?? null;
            $data = is_string($content) ? json_decode($content, true) : null;

            if (!is_array($data)) {
                throw new \RuntimeException('respuesta no parseable');
            }

            $points = array_values(array_filter(array_map('strval', (array) ($data['points'] ?? []))));

            return [
                (string) $model,
                trim((string) ($data['verdict'] ?? $verdict['label'])) ?: $verdict['label'],
                trim((string) ($data['summary'] ?? '')) ?: $this->deterministicSummary($facts, $verdict),
                $points,
            ];
        } catch (\Throwable $e) {
            Log::warning('AirspaceReportService: IA no disponible: '.$e->getMessage());

            return [null, $verdict['label'], $this->deterministicSummary($facts, $verdict), null];
        }
    }

    private function deterministicSummary(array $facts, array $verdict): string
    {
        $alt = $facts['min_alt_ft'] !== null
            ? 'entre '.number_format($facts['min_alt_ft'], 0, ',', '.').' y '.number_format($facts['max_alt_ft'], 0, ',', '.').' ft'
            : 'sin altitud registrada';

        $ack = !empty($facts['route_ack'])
            ? ' El piloto habia aceptado la ruta en el prefile (route_ack).'
            : '';

        return $verdict['label'].'. El vuelo '.$facts['pirep'].' ('.$facts['route'].') estuvo dentro de '
            .$facts['area'].' ('.$facts['limits'].') de '.($facts['entry_utc'] ?? '—').' a '.($facts['exit_utc'] ?? '—')
            .' UTC, '.$facts['seconds'].' s, '.$facts['samples'].' muestras '.$alt.'.'.$ack
            .' La decision final es del revisor humano.';
    }
}
