<?php

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;

class LanguageController extends Controller
{
    public function switchLang(string $lang): RedirectResponse
    {
        $cookie = Cookie::make('lang', $lang, 60 * 24 * 365);

        // `back()` a secas es peligroso: el navegador puede mandar como referer
        // una URL que no es una pagina (el caso real: /sw.js?v=3, y el idioma
        // "cambiaba" aterrizando en el codigo del service worker). Solo se
        // vuelve al referer si es una pagina de la app; si no, al dashboard.
        $referer = request()->headers->get('referer');
        $host = $referer ? parse_url($referer, PHP_URL_HOST) : null;
        $path = $referer ? (string) parse_url($referer, PHP_URL_PATH) : '';
        $sameHost = $host && $host === request()->getHost();

        $isAsset = $path !== '' && preg_match(
            '#^/(sw\.js|offline\.html|assets|images|storage|disposable|uploads|api|admin|install|update|cron|build|favicon)#i',
            $path
        );

        if ($sameHost && $path !== '' && !$isAsset) {
            return redirect()->to($referer)->withCookie($cookie);
        }

        return redirect()->route('frontend.dashboard.index')->withCookie($cookie);
    }
}
