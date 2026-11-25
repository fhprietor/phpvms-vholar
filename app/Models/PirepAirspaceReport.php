<?php

namespace App\Models;

use App\Contracts\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Informe automatico de incursion de espacio aereo (ver AirspaceReportService).
 *
 * Es la evidencia que ven piloto y revisor en la ficha del PIREP: area, tiempos,
 * altitud, muestras dentro, mapa y un resumen redactado por la IA. La IA es
 * advisory: la decision de aceptar o rechazar sigue siendo humana.
 *
 * @property int         id
 * @property string      pirep_id
 * @property string      area        Nombre en NavData, ej. "SKP32 / GUABITO"
 * @property string|null area_type   Prohibited / Restricted / Danger
 * @property string|null limits      Texto del area, ej. "GND - 8000ft MSL"
 * @property int|null    ceiling_ft  Techo en pies, cuando el area lo tiene
 * @property \Carbon\Carbon|null entry_at
 * @property \Carbon\Carbon|null exit_at
 * @property int         seconds_inside
 * @property int         samples_inside
 * @property int|null    min_alt_ft
 * @property int|null    max_alt_ft
 * @property bool        below_ceiling
 * @property string|null image_path
 * @property string|null ai_model
 * @property string|null ai_verdict
 * @property string|null ai_summary
 * @property array|null  ai_points
 * @property array|null  facts
 */
class PirepAirspaceReport extends Model
{
    public $table = 'pirep_airspace_reports';

    protected $fillable = [
        'pirep_id',
        'area',
        'area_type',
        'limits',
        'ceiling_ft',
        'entry_at',
        'exit_at',
        'seconds_inside',
        'samples_inside',
        'min_alt_ft',
        'max_alt_ft',
        'below_ceiling',
        'image_path',
        'ai_model',
        'ai_verdict',
        'ai_summary',
        'ai_points',
        'facts',
    ];

    protected $casts = [
        'ceiling_ft'   => 'integer',
        'seconds_inside' => 'integer',
        'samples_inside' => 'integer',
        'min_alt_ft'   => 'integer',
        'max_alt_ft'   => 'integer',
        'below_ceiling' => 'boolean',
        'entry_at'     => 'datetime',
        'exit_at'      => 'datetime',
        'ai_points'    => 'array',
        'facts'        => 'array',
    ];

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class, 'pirep_id');
    }
}
