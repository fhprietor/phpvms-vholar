<?php

namespace App\Http\Controllers\Vholar;

use App\Contracts\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Documentos del cliente ACARS alojados en la web.
 *
 * Son documentos del equipo de vmsOpenAcars que se reproducen como referencia
 * (no contenido de usuario). Se renderizan desde docs/vmsopenacars/.
 */
class PilotDocsController extends Controller
{
    private const DOCS = [
        'acars' => [
            'file'  => 'docs/vmsopenacars/BRIEFING-ACARS.md',
            'title' => 'Guía del cliente ACARS · vmsOpenAcars',
            'note'  => 'Documento del equipo de vmsOpenAcars (versión 1.0.3). Se reproduce aquí como referencia; la versión oficial es la que publica su equipo.',
            'links' => [['vholar.briefing.acars.primeros_pasos', 'Primeros pasos (guía rápida)']],
        ],
        'primeros-pasos' => [
            'file'  => 'docs/vmsopenacars/GUIA-PRIMEROS-PASOS.md',
            'title' => 'Primeros pasos · vmsOpenAcars',
            'note'  => 'Guía rápida del primer vuelo, del equipo de vmsOpenAcars.',
            'links' => [['vholar.briefing.acars', 'Guía completa del cliente']],
        ],
    ];

    public function acars()
    {
        return $this->showDoc('acars');
    }

    public function primerosPasos()
    {
        return $this->showDoc('primeros-pasos');
    }

    private function showDoc(string $doc)
    {
        abort_unless(isset(self::DOCS[$doc]), 404);

        $meta = self::DOCS[$doc];
        $path = base_path($meta['file']);

        abort_unless(is_file($path), 404);

        $html = Str::markdown((string) file_get_contents($path), [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);

        // Enlaces entre los .md del equipo: se mapean a las rutas que los sirven.
        $html = preg_replace_callback('#<a[^>]+href="([^"]*\\.md)"[^>]*>(.*?)</a>#is', function (array $m) {
            $href = strtoupper(basename($m[1]));
            $text = $m[2];

            $route = match (true) {
                str_contains($href, 'PRIMEROS-PASOS') => Route::has('vholar.briefing.acars.primeros_pasos') ? route('vholar.briefing.acars.primeros_pasos') : null,
                str_contains($href, 'BRIEFING')        => Route::has('vholar.briefing.acars') ? route('vholar.briefing.acars') : null,
                default                                => null,
            };

            return $route
                ? '<a href="'.e($route).'">'.$text.'</a>'
                : $text;
        }, $html);

        // CommonMark no pone id a los encabezados y los indices usan anclas tipo
        // GitHub: se replican para que funcionen.
        $html = preg_replace_callback('#<h([1-6])>(.*?)</h\\1>#s', function (array $m) {
            $text = strip_tags($m[2]);
            $slug = trim(preg_replace('/[^\\p{L}\\p{N}\\s-]+/u', '', mb_strtolower($text)));
            $slug = preg_replace('/\\s+/u', '-', $slug);

            return '<h'.$m[1].' id="'.e($slug).'">'.$m[2].'</h'.$m[1].'>';
        }, $html);

        $links = [];
        foreach ($meta['links'] as [$name, $label]) {
            if (Route::has($name)) {
                $links[] = ['url' => route($name), 'label' => $label];
            }
        }

        return view('layouts.vholar.briefing-doc', [
            'title' => $meta['title'],
            'note'  => $meta['note'],
            'html'  => $html,
            'links' => $links,
        ]);
    }
}
