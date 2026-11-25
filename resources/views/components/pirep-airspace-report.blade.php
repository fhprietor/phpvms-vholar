{{--
  Informe automático de incursión de espacio aéreo.

  Lo genera AirspaceReportService cuando el PIREP llega a revisión por espacio
  aéreo: evidencia calculada con la traza del ACARS, mapa y resumen de la IA.
  Espera $airspaceReport (App\Models\PirepAirspaceReport). Si no viene, no pinta.

  COLORES: tokens --vh-* (el layout va en modo oscuro), nunca alert-* de Bootstrap.
--}}
@if(!empty($airspaceReport))
  @php
    $alert = (int) $airspaceReport->samples_inside > 0;
    $accent = $alert ? '--vh-danger' : '--vh-success';
    $soft = $alert ? '--vh-danger-soft' : '--vh-success-soft';
    $seconds = (int) $airspaceReport->seconds_inside;
    $dur = $seconds >= 60 ? intdiv($seconds, 60).' min '.($seconds % 60).' s' : $seconds.' s';
    $mapUrl = !empty($airspaceReport->image_path) ? route('frontend.pireps.airspace_map', [$airspaceReport->pirep_id]) : null;
    $ai = $airspaceReport->ai_summary;
  @endphp
  <div class="card vholar-card mt-3" style="border-color: var({{ $accent }})">
    <div class="card-header d-flex align-items-center gap-2 flex-wrap">
      <h5 class="mb-0"><i class="bi bi-shield-exclamation"></i> Revisión de espacio aéreo</h5>
      <span class="badge" style="background: var({{ $soft }}); color: var({{ $accent }}); border: 1px solid var({{ $accent }});">
        {{ $airspaceReport->ai_verdict ?: ($alert ? 'Incursión' : 'Sin incursión') }}
      </span>
      <span class="ms-auto small text-muted" title="Generado automáticamente a partir de la traza ACARS y NavData">
        <i class="bi bi-robot"></i> Generado automáticamente
        @if($airspaceReport->ai_model) · {{ $airspaceReport->ai_model }} @endif
      </span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-lg-5">
          <table class="table table-sm mb-0">
            <tr><th class="text-muted" style="width:45%">Área</th><td><strong>{{ $airspaceReport->area }}</strong></td></tr>
            <tr><th class="text-muted">Tipo</th><td>{{ $airspaceReport->area_type }}</td></tr>
            <tr><th class="text-muted">Límites</th><td>{{ $airspaceReport->limits }}</td></tr>
            <tr><th class="text-muted">Entrada</th><td>{{ $airspaceReport->entry_at?->format('H:i:s') ?? '—' }} UTC</td></tr>
            <tr><th class="text-muted">Salida</th><td>{{ $airspaceReport->exit_at?->format('H:i:s') ?? '—' }} UTC</td></tr>
            <tr><th class="text-muted">Dentro</th><td>{{ $dur }} · {{ $airspaceReport->samples_inside }} muestras</td></tr>
            <tr>
              <th class="text-muted">Altitud dentro</th>
              <td>
                @if($airspaceReport->min_alt_ft !== null)
                  {{ number_format($airspaceReport->min_alt_ft, 0, ',', '.') }}–{{ number_format($airspaceReport->max_alt_ft, 0, ',', '.') }} ft
                @else
                  —
                @endif
              </td>
            </tr>
          </table>
          @if($alert)
            <div class="small mt-2" style="color: var(--vh-danger);">
              <i class="bi bi-exclamation-octagon-fill"></i>
              {{ $airspaceReport->samples_inside }} muestras dentro y por debajo del techo del área.
            </div>
          @endif
        </div>
        <div class="col-lg-7">
          @if($mapUrl)
            <a href="{{ $mapUrl }}" target="_blank" rel="noopener">
              <img src="{{ $mapUrl }}" class="img-fluid rounded" alt="Mapa de la incursión de espacio aéreo">
            </a>
            <div class="small text-muted mt-1">Pulsa el mapa para verlo a tamaño completo.</div>
          @else
            <div class="small text-muted">El mapa no se pudo generar.</div>
          @endif
        </div>
      </div>

      @if($ai)
        <hr>
        <p class="mb-2">{{ $ai }}</p>
      @endif
      @if(!empty($airspaceReport->ai_points))
        <ul class="mb-2">
          @foreach($airspaceReport->ai_points as $point)
            <li>{{ $point }}</li>
          @endforeach
        </ul>
      @endif
      <div class="small text-muted">
        <i class="bi bi-info-circle"></i>
        El resumen es orientativo (IA). La decisión de aceptar o rechazar es del revisor.
      </div>
    </div>
  </div>
@endif
