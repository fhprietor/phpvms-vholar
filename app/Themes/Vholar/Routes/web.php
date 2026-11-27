<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Vholar\DispatchSuggestionController;
use App\Http\Controllers\Vholar\FleetGridController;
use App\Http\Controllers\Vholar\PassportController;
use App\Http\Controllers\Vholar\WalletController;
use App\Http\Controllers\Vholar\NetworkMapController;

Route::middleware(['web'])->group(function () {
    Route::get('fleetgrid', [FleetGridController::class, 'index'])->name('vholar.fleet.grid');
    Route::get('fleetmap',  [FleetGridController::class, 'fleetMap'])->name('vholar.fleet.map');
    Route::get('networkmap', [NetworkMapController::class, 'index'])->name('vholar.network.map');
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('wallet', [WalletController::class, 'index'])->name('vholar.wallet');
    Route::get('passport', [PassportController::class, 'index'])->name('vholar.passport');
    Route::get('pilot-briefing', fn () => view('vholar::briefing'))->name('vholar.briefing');

    // Documentos del cliente ACARS (del equipo de vmsOpenAcars), alojados en la web.
    Route::get('pilot-briefing/acars', [\App\Http\Controllers\Vholar\PilotDocsController::class, 'acars'])
        ->name('vholar.briefing.acars');
    Route::get('pilot-briefing/acars/primeros-pasos', [\App\Http\Controllers\Vholar\PilotDocsController::class, 'primerosPasos'])
        ->name('vholar.briefing.acars.primeros_pasos');

    // Guia del usuario del cliente ACARS (documento del equipo de vmsOpenAcars).
    // Se renderiza desde docs/vmsopenacars/BRIEFING-ACARS.md; no es contenido de usuario.
    Route::get('pilot-briefing/acars', function () {
        $path = base_path('docs/vmsopenacars/BRIEFING-ACARS.md');
        abort_unless(is_file($path), 404);

        $html = \Illuminate\Support\Str::markdown((string) file_get_contents($path), [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);

        // Los enlaces relativos a otros .md del equipo no existen en la web: se
        // dejan como texto para no ofrecer enlaces rotos.
        $html = preg_replace('#<a[^>]+href="[^"]*\.md"[^>]*>(.*?)</a>#is', '$1', $html);

        // CommonMark no pone id a los encabezados y el indice del documento usa
        // anclas tipo GitHub. Se replican para que el indice funcione.
        $html = preg_replace_callback('#<h([1-6])>(.*?)</h\1>#s', function (array $m) {
            $text = strip_tags($m[2]);
            $slug = trim(preg_replace('/[^\p{L}\p{N}\s-]+/u', '', mb_strtolower($text)));
            $slug = preg_replace('/\s+/u', '-', $slug);

            return '<h'.$m[1].' id="'.e($slug).'">'.$m[2].'</h'.$m[1].'>';
        }, $html);

        return view('layouts.vholar.briefing-acars', ['html' => $html]);
    })->name('vholar.briefing.acars');

    // Sugerido de PAX/carga del modal de despacho (SimBrief).
    Route::get('dispatch/suggestion', [DispatchSuggestionController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('vholar.dispatch.suggestion');
});