{{--
  Bienvenida al sistema nuevo. Se muestra arriba del dashboard y el piloto la
  puede cerrar (localStorage). Los enlaces se pintan solo si la ruta existe:
  asi no rompe en tests ni con marcas que desactivan modulos.
--}}
@php
    $guard = fn (string $name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : null;

    $items = [
        ['wallet2', 'Mi economía', 'Saldo, ingresos y el movimiento de cada vuelo.', $guard('vholar.wallet')],
        ['passport', 'Mi pasaporte', 'Países y aeropuertos que has visitado, con sus sellos.', $guard('vholar.passport')],
        ['graph-up-arrow', 'Mi progreso', 'Rango, horas, XP y homologaciones.', $guard('frontend.profile.index')],
        ['mortarboard', 'Formación OM-A', 'El manual convertido en cursos y evaluaciones.', $guard('vholar.learning.index')],
        ['calendar-check', 'Asignaciones', 'Tu programa de vuelos del mes.', $guard('vmsopenops.assignments.index')],
        ['airplane-engines', 'Despacho SimBrief', 'Planifica y reserva con el despacho directo.', $guard('frontend.flights.index')],
    ];
@endphp

<div class="card vholar-card mb-4" id="vholar-welcome" style="border-color: var(--vh-info); background: var(--vh-surface-2);">
    <div class="card-body">
        <div class="d-flex align-items-start gap-2">
            <div class="flex-grow-1">
                <h4 class="mb-1" style="color: var(--vh-text);">
                    <i class="bi bi-stars" style="color: var(--vh-info);"></i>
                    Bienvenido a la nueva VHOLAR
                </h4>
                <p class="mb-0" style="color: var(--vh-text);">
                    Esto no es una actualización de vaBase: es un sistema nuevo, con tu carrera de piloto en el centro.
                    Esto es lo que ya tienes aquí y antes no:
                </p>
            </div>
            <button type="button" id="vholar-welcome-close" class="btn btn-sm btn-outline-secondary" aria-label="Cerrar bienvenida">
                Entendido
            </button>
        </div>

        <div class="row g-3 mt-1">
            @foreach($items as [$icon, $title, $text, $url])
                <div class="col-12 col-md-6 col-xl-4">
                    @if($url)
                        <a href="{{ $url }}" class="d-block h-100 p-2 rounded text-decoration-none"
                           style="border: 1px solid var(--vh-border, rgba(255,255,255,.12)); color: var(--vh-text);">
                    @else
                        <div class="d-block h-100 p-2 rounded" style="border: 1px solid var(--vh-border, rgba(255,255,255,.12));">
                    @endif
                        <div class="d-flex gap-2">
                            <i class="bi bi-{{ $icon }} fs-5" style="color: var(--vh-info);"></i>
                            <div>
                                <div class="fw-semibold" style="color: var(--vh-text);">{{ $title }}</div>
                                <div class="small" style="color: var(--vh-text-muted, #94A3B8);">{{ $text }}</div>
                            </div>
                        </div>
                    @if($url)
                        </a>
                    @else
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="small mt-3" style="color: var(--vh-text-muted, #94A3B8);">
            <i class="bi bi-plug"></i>
            ¿Instalando vmsOpenAcars? La primera vez puedes entrar con tu usuario y contraseña;
            tu clave de API está en
            @if($guard('frontend.profile.index'))
                <a href="{{ route('frontend.profile.index') }}" style="color: var(--vh-info);">tu perfil</a>.
            @else
                tu perfil.
            @endif
            @if($guard('vholar.briefing'))
                <br>
                <i class="bi bi-journal-richtext"></i>
                Nuevo en VHOLAR: lee el
                <a href="{{ route('vholar.briefing') }}" style="color: var(--vh-info);">briefing del piloto</a>
                (qué tienes aquí, cómo se vuela y las reglas de oro).
                @if($guard('vholar.briefing.acars'))
                    · <i class="bi bi-airplane-engines"></i>
                    <a href="{{ route('vholar.briefing.acars') }}" style="color: var(--vh-info);">Guía del cliente ACARS</a>
                    @if($guard('vholar.briefing.acars.primeros_pasos'))
                        y <a href="{{ route('vholar.briefing.acars.primeros_pasos') }}" style="color: var(--vh-info);">primeros pasos</a>
                    @endif
                @endif
            @endif
        </div>
    </div>
</div>

<script>
    (() => {
        const el = document.getElementById('vholar-welcome');
        if (!el) {
            return;
        }

        if (localStorage.getItem('vholar.welcome.v1') === '1') {
            el.remove();
            return;
        }

        document.getElementById('vholar-welcome-close')?.addEventListener('click', () => {
            localStorage.setItem('vholar.welcome.v1', '1');
            el.remove();
        });
    })();
</script>
