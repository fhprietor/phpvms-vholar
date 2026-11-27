@extends('app')

@section('title', 'Briefing del piloto')

@php
    $guard = fn (string $name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : null;
    $link = function (string $name, string $text, string $class = '') use ($guard) {
        $url = $guard($name);

        return $url
            ? '<a href="'.e($url).'" class="'.e($class).'" style="color:var(--vh-info);">'.e($text).'</a>'
            : e($text);
    };
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            {{-- CABECERA --}}
            <div class="card vholar-card mb-4" style="border-color: var(--vh-info); background: var(--vh-surface-2);">
                <div class="card-body">
                    <h2 class="mb-2" style="color: var(--vh-text);">
                        <i class="bi bi-journal-richtext me-2" style="color: var(--vh-info);"></i>
                        Briefing del piloto · {{ brand()->name() }}
                    </h2>
                    <p class="mb-2" style="color: var(--vh-text);">
                        Bienvenido al sistema nuevo. No es una actualización de vaBase: es otra plataforma,
                        con tu carrera de piloto en el centro. Este briefing te cuenta, en orden, lo que
                        necesitas saber para volar aquí desde el primer día.
                    </p>
                    <p class="mb-0 small" style="color: var(--vh-text-muted, #94A3B8);">
                        Léelo una vez completo. Después vuelve a la sección que necesites: está pensado para consultarse.
                    </p>
                </div>
            </div>

            {{-- NOTA DE ACTUALIZACIÓN --}}
            <div class="card vholar-card mb-4" style="border-color: var(--vh-info); background: var(--vh-info-soft, rgba(96,165,250,.10));">
                <div class="card-body py-3">
                    <p class="mb-0" style="color: var(--vh-text);">
                        <i class="bi bi-info-circle me-2" style="color: var(--vh-info);"></i>
                        <strong>Nota de actualización:</strong> El OM-A hace referencia a la plataforma anterior
                        «crewsystem» y al cliente ACARS «FDA-ACARS». Ambos han sido reemplazados por la plataforma
                        actual (Vholar / phpVMS) y por vmsOpenAcars respectivamente. Este Briefing del Piloto
                        refleja el estado actual del sistema.
                    </p>
                </div>
            </div>

            {{-- ÍNDICE --}}
            <div class="card vholar-card mb-4">
                <div class="card-body py-2">
                    <div class="d-flex flex-wrap gap-3 small">
                        <a href="#primeros-pasos" style="color:var(--vh-info);">1 · Primeros pasos</a>
                        <a href="#como-vuelas" style="color:var(--vh-info);">2 · Cómo vuelas</a>
                        <a href="#reglas" style="color:var(--vh-info);">3 · Reglas de oro</a>
                        <a href="#carrera" style="color:var(--vh-info);">4 · Tu carrera</a>
                        <a href="#economia" style="color:var(--vh-info);">5 · Tu economía</a>
                        <a href="#extras" style="color:var(--vh-info);">6 · Extras</a>
                        <a href="#enlaces" style="color:var(--vh-info);">7 · Dónde está cada cosa</a>
                    </div>
                </div>
            </div>

            {{-- 1. PRIMEROS PASOS --}}
            <div class="card vholar-card mb-4" id="primeros-pasos">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-1-circle me-2" style="color:var(--vh-info);"></i>Primeros pasos</h4>
                    <ul class="list-unstyled mb-0 mt-3">
                        <li class="mb-3">
                            <i class="bi bi-check-circle-fill me-2" style="color:var(--vh-success);"></i>
                            <strong style="color:var(--vh-text);">Completa tu perfil.</strong>
                            <span style="color:var(--vh-text);">Revisa tus datos, tu firma y tu clave de API en
                                {!! $link('frontend.profile.index', 'tu perfil') !!}.</span>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle-fill me-2" style="color:var(--vh-success);"></i>
                            <strong style="color:var(--vh-text);">Instala vmsOpenAcars.</strong>
                            <span style="color:var(--vh-text);">La primera vez puedes entrar con tu usuario y contraseña:
                                el sistema te entrega tu clave y a partir de ahí el cliente se conecta solo.
                                No tienes que copiar nada a mano.</span>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-check-circle-fill me-2" style="color:var(--vh-success);"></i>
                            <strong style="color:var(--vh-text);">Reserva un vuelo.</strong>
                            <span style="color:var(--vh-text);">En {{-- --}}{!! $link('frontend.flights.index', 'Vuelos') !!} elige ruta y aeronave. Si el vuelo tiene tramos
                                (ida y vuelta con escala), el sistema te pide haber volado el tramo anterior.</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill me-2" style="color:var(--vh-success);"></i>
                            <strong style="color:var(--vh-text);">Despacha con SimBrief.</strong>
                            <span style="color:var(--vh-text);">El botón de despacho genera el plan en SimBrief con tu avión,
                                ruta y nivel de crucero. Desde ahí, a volar.</span>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- 2. CÓMO VUELAS --}}
            <div class="card vholar-card mb-4" id="como-vuelas">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-2-circle me-2" style="color:var(--vh-info);"></i>Cómo vuelas: el ciclo completo</h4>
                    <div class="row g-3 mt-1">
                        @foreach([
                            ['search', 'Reserva', 'Eliges vuelo y aeronave. El avión queda bloqueado para ti.'],
                            ['file-earmark-text', 'Despacho', 'SimBrief genera el plan; el sistema revisa la ruta y los espacios aéreos.'],
                            ['airplane', 'Prefile', 'El cliente avisa del inicio del vuelo: aquí empieza el seguimiento ACARS.'],
                            ['send-check', 'Presentación', 'Al aterrizar, el PIREP se envía con la telemetría y se calcula la puntuación.'],
                        ] as [$icon, $title, $text])
                            <div class="col-12 col-md-6 col-xl-3">
                                <div class="h-100 p-3 rounded" style="border:1px solid var(--vh-border, rgba(255,255,255,.12));">
                                    <i class="bi bi-{{ $icon }} fs-4" style="color:var(--vh-info);"></i>
                                    <div class="fw-semibold mt-2" style="color:var(--vh-text);">{{ $title }}</div>
                                    <div class="small" style="color:var(--vh-text-muted, #94A3B8);">{{ $text }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 mb-0 small" style="color:var(--vh-text-muted, #94A3B8);">
                        <i class="bi bi-info-circle"></i>
                        Los vuelos con escala se vuelan como tramos separados: cada tramo termina donde empieza el siguiente.
                    </p>
                </div>
            </div>

            {{-- 3. REGLAS --}}
            <div class="card vholar-card mb-4" id="reglas">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-3-circle me-2" style="color:var(--vh-info);"></i>Reglas de oro</h4>
                    <div class="mt-3">
                        <h6 style="color:var(--vh-text);"><i class="bi bi-shield-exclamation me-2" style="color:var(--vh-danger);"></i>Espacio aéreo</h6>
                        <p class="mb-3" style="color:var(--vh-text);">
                            Si tu ruta cruza un área restringida o prohibida, el sistema te avisa <strong>antes de despegar</strong>.
                            Si vuelas igual, el PIREP va a <strong>revisión</strong> (no se auto-aprueba) y queda constancia de que fuiste advertido.
                            Corregir el plan a tiempo es siempre la mejor opción.
                        </p>

                        <h6 style="color:var(--vh-text);"><i class="bi bi-speedometer2 me-2" style="color:var(--vh-info);"></i>Puntuación y análisis</h6>
                        <p class="mb-3" style="color:var(--vh-text);">
                            El cliente registra la telemetría y el sistema calcula bonificaciones y penalizaciones.
                            Recibirás un análisis del instructor (IA) de tu vuelo con lo que hiciste bien y qué mejorar.
                            Es orientativo: no cambia el estado del PIREP.
                        </p>

                        <h6 style="color:var(--vh-text);"><i class="bi bi-person-check me-2" style="color:var(--vh-info);"></i>Aprobación</h6>
                        <p class="mb-0" style="color:var(--vh-text);">
                            Los pireps se aprueban solos si cumplen las condiciones, salvo que haya algo que revisar
                            (espacio aéreo, incidencias). <strong>Nadie aprueba su propio vuelo</strong>: si eres del staff,
                            otro compañero revisará el tuyo.
                        </p>
                    </div>
                </div>
            </div>

            {{-- 4. CARRERA --}}
            <div class="card vholar-card mb-4" id="carrera">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-4-circle me-2" style="color:var(--vh-info);"></i>Tu carrera</h4>
                    <div class="row g-3 mt-1">
                        <div class="col-12 col-md-4">
                            <div class="h-100 p-3 rounded" style="border:1px solid var(--vh-border, rgba(255,255,255,.12));">
                                <i class="bi bi-graph-up-arrow" style="color:var(--vh-info);"></i>
                                <div class="fw-semibold mt-1" style="color:var(--vh-text);">Horas y rango</div>
                                <div class="small" style="color:var(--vh-text-muted, #94A3B8);">Tus horas de vuelo y la experiencia acumulada determinan tu rango.</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="h-100 p-3 rounded" style="border:1px solid var(--vh-border, rgba(255,255,255,.12));">
                                <i class="bi bi-stars" style="color:var(--vh-info);"></i>
                                <div class="fw-semibold mt-1" style="color:var(--vh-text);">XP</div>
                                <div class="small" style="color:var(--vh-text-muted, #94A3B8);">Cada vuelo suma XP según horas, calidad y aterrizaje. Lo ves en tu dashboard y en cada PIREP.</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="h-100 p-3 rounded" style="border:1px solid var(--vh-border, rgba(255,255,255,.12));">
                                <i class="bi bi-airplane-engines" style="color:var(--vh-info);"></i>
                                <div class="fw-semibold mt-1" style="color:var(--vh-text);">Habilitaciones</div>
                                <div class="small" style="color:var(--vh-text-muted, #94A3B8);">Según tu rango accedes a más tipos de la flota. La flota y sus requisitos están en Flota.</div>
                            </div>
                        </div>
                    </div>
                    <p class="mt-3 mb-0" style="color:var(--vh-text);">
                        Además, cada mes tienes un programa de <strong>asignaciones</strong>
                        ({!! $link('vmsopenops.assignments.index', 'ver mis asignaciones') !!}): una cadena de vuelos
                        que continúa donde aterrizaste, pensada para que no des vueltas sin sentido.
                    </p>
                </div>
            </div>

            {{-- 5. ECONOMÍA --}}
            <div class="card vholar-card mb-4" id="economia">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-5-circle me-2" style="color:var(--vh-info);"></i>Tu economía</h4>
                    <p style="color:var(--vh-text);">
                        Cada vuelo genera ingresos y gastos. En tu
                        <strong>{!! $link('vholar.wallet', 'billetera') !!}</strong> tienes el saldo, los movimientos y
                        el detalle de lo que dejó cada vuelo: tarifas cobradas, combustible y costes. No es un número
                        decorativo: lo que ganas (o pierdes) queda registrado.
                    </p>
                    <p class="mb-0 small" style="color:var(--vh-text-muted, #94A3B8);">
                        <i class="bi bi-lightbulb"></i>
                        Volar no es solo cumplir la ruta: la ocupación, la carga y el consumo del avión influyen en el resultado.
                    </p>
                </div>
            </div>

            {{-- 6. EXTRAS --}}
            <div class="card vholar-card mb-4" id="extras">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-6-circle me-2" style="color:var(--vh-info);"></i>Extras que ya tienes</h4>
                    <ul class="mt-3 mb-0" style="color:var(--vh-text);">
                        <li class="mb-2">
                            <i class="bi bi-passport me-2" style="color:var(--vh-info);"></i>
                            <strong>{!! $link('vholar.passport', 'Pasaporte') !!}:</strong> los países y aeropuertos que has
                            visitado, con un sello por cada uno.
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-mortarboard me-2" style="color:var(--vh-info);"></i>
                            <strong>{!! $link('vholar.learning.index', 'Formación') !!}:</strong> el OM-A convertido en
                            cursos y evaluaciones, para que sepas por qué se vuela como se vuela.
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-robot me-2" style="color:var(--vh-info);"></i>
                            <strong>Asistente IA:</strong> en el dashboard, «¿Qué volamos hoy?» te propone tres vuelos
                            con motivo; y cada PIREP recibe un análisis del instructor.
                        </li>
                        <li>
                            <i class="bi bi-chat-dots me-2" style="color:var(--vh-info);"></i>
                            <strong>Discord:</strong> los avisos de vuelo y los resultados llegan al canal de la aerolínea.
                        </li>
                    </ul>
                </div>
            </div>

            {{-- 7. ENLACES --}}
            <div class="card vholar-card mb-4" id="enlaces">
                <div class="card-body">
                    <h4 style="color:var(--vh-text);"><i class="bi bi-7-circle me-2" style="color:var(--vh-info);"></i>Dónde está cada cosa</h4>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm align-middle mb-0" style="color:var(--vh-text);">
                            <tbody>
                                @foreach([
                                    ['frontend.dashboard', 'Dashboard', 'Resumen, sugerencias y tu último vuelo'],
                                    ['frontend.flights.index', 'Vuelos', 'Buscar, reservar y despachar'],
                                    ['frontend.pireps.index', 'Mis vuelos', 'PIREPs, estados y análisis'],
                                    ['vholar.wallet', 'Billetera', 'Saldo y movimientos'],
                                    ['vholar.passport', 'Pasaporte', 'Países, aeropuertos y sellos'],
                                    ['vmsopenops.assignments.index', 'Asignaciones', 'Tu programa del mes'],
                                    ['vholar.learning.index', 'Formación', 'Cursos y evaluaciones del OM-A'],
                                    ['frontend.profile.index', 'Perfil', 'Datos, firma y clave de API'],
                                ] as [$route, $name, $desc])
                                    @if($guard($route))
                                        <tr>
                                            <td style="width:38%;">
                                                <a href="{{ route($route) }}" style="color:var(--vh-info);">
                                                    <i class="bi bi-arrow-right-short"></i> {{ $name }}
                                                </a>
                                            </td>
                                            <td class="small" style="color:var(--vh-text-muted, #94A3B8);">{{ $desc }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- SOPORTE --}}
            <div class="card vholar-card mb-4">
                <div class="card-body">
                    <h5 style="color:var(--vh-text);"><i class="bi bi-life-preserver me-2" style="color:var(--vh-info);"></i>¿Algo no funciona?</h5>
                    <p class="mb-0" style="color:var(--vh-text);">
                        Escríbenos por Discord o al staff con el número de vuelo y lo que viste. Si el problema es del
                        cliente ACARS, di también la versión de vmsOpenAcars: con eso podemos mirar el PIREP exacto.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
