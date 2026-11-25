<?php

namespace App\Services;

use App\Contracts\Service;
use Illuminate\Support\Facades\DB;

/**
 * Dibuja el mapa de una incursion de espacio aereo (GD, sin dependencias).
 *
 * Recibe la traza ya evaluada (`in`) y el poligono del area tal como lo da
 * NavData, y produce un PNG con: poligono, traza (roja dentro del area),
 * entrada/salida, datos del incidente y perfil de altitud con el techo del area.
 * Es el adjunto que ven piloto y revisor.
 */
final class AirspaceMapRenderer extends Service
{
    private const W = 1500;

    private const H = 1220;

    /**
     * @param array<string, mixed> $d
     */
    public function render(array $d, string $outPath): string
    {
        $rings = $d['rings'];
        $pts = $d['points'];
        $entry = $d['entry'] ?? null;
        $exit = $d['exit'] ?? null;
        $area = $d['area'];
        $ceiling = $area['ceiling_ft'] ?? null;

        $lats = [];
        $lons = [];
        foreach ($rings as $r) {
            foreach ($r as [$lo, $la]) {
                $lats[] = $la;
                $lons[] = $lo;
            }
        }

        $minLat = min($lats) - 0.06;
        $maxLat = max($lats) + 0.06;
        $minLon = min($lons) - 0.06;
        $maxLon = max($lons) + 0.06;

        foreach ($pts as $p) {
            if ($p['lat'] > $minLat - 0.05 && $p['lat'] < $maxLat + 0.05 && $p['lon'] > $minLon - 0.05 && $p['lon'] < $maxLon + 0.05) {
                $minLat = min($minLat, $p['lat']);
                $maxLat = max($maxLat, $p['lat']);
                $minLon = min($minLon, $p['lon']);
                $maxLon = max($maxLon, $p['lon']);
            }
        }

        $midLat = ($minLat + $maxLat) / 2;
        $midLon = ($minLon + $maxLon) / 2;
        $spanLatNm = ($maxLat - $minLat) * 60;
        $spanLonNm = ($maxLon - $minLon) * 60 * cos(deg2rad($midLat));

        $W = self::W;
        $H = self::H;
        $pad = 46;
        $top = 104;
        $panelW = 470;
        $mapW = $W - $pad * 2 - $panelW - 24;
        $mapH = 640;
        $pxPerNm = min($mapW / max($spanLonNm, 1), $mapH / max($spanLatNm, 1));
        $cx = $pad + $mapW / 2;
        $cy = $top + $mapH / 2;

        $xy = function ($lat, $lon) use ($cx, $cy, $midLat, $midLon, $pxPerNm) {
            return [
                $cx + ($lon - $midLon) * 60 * cos(deg2rad($midLat)) * $pxPerNm,
                $cy - ($lat - $midLat) * 60 * $pxPerNm,
            ];
        };

        $im = imagecreatetruecolor($W, $H);
        imageantialias($im, true);
        imagealphablending($im, true);
        imagesavealpha($im, true);

        $c = fn ($r, $g, $b, $a = 0) => imagecolorallocatealpha($im, $r, $g, $b, $a);
        $white = $c(255, 255, 255);
        $ink = $c(28, 32, 38);
        $muted = $c(112, 120, 130);
        $grid = $c(229, 232, 236);
        $blue = $c(30, 90, 170);
        $red = $c(196, 40, 40);
        $redSoft = $c(210, 60, 60, 88);
        $panel = $c(249, 250, 251);
        $amber = $c(190, 130, 15);

        imagefilledrectangle($im, 0, 0, $W, $H, $white);

        $fReg = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        $fBold = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
        $txt = function ($t, $x, $y, $s, $col, $bold = false, $align = 'left') use ($im, $fReg, $fBold) {
            $f = $bold ? $fBold : $fReg;
            $b = imagettfbbox($s, 0, $f, $t);
            $w = $b[2] - $b[0];
            if ($align === 'center') {
                $x -= $w / 2;
            }
            if ($align === 'right') {
                $x -= $w;
            }
            imagettftext($im, $s, 0, (int) $x, (int) $y, $col, $f, $t);

            return $w;
        };

        // Rejilla
        for ($lat = ceil($minLat * 20) / 20; $lat <= $maxLat; $lat += 0.05) {
            [$x1, $y1] = $xy($lat, $minLon);
            [$x2, $y2] = $xy($lat, $maxLon);
            imageline($im, (int) $x1, (int) $y1, (int) $x2, (int) $y2, $grid);
            $txt(sprintf('%.2f°N', $lat), $pad - 6, (int) $y1 + 3, 8, $muted, false, 'right');
        }
        for ($lon = ceil($minLon * 20) / 20; $lon <= $maxLon; $lon += 0.05) {
            [$x1, $y1] = $xy($minLat, $lon);
            [$x2, $y2] = $xy($maxLat, $lon);
            imageline($im, (int) $x1, (int) $y1, (int) $x2, (int) $y2, $grid);
            $txt(sprintf('%.2f°W', abs($lon)), (int) $x1, $cy + $mapH / 2 + 16, 8, $muted, false, 'center');
        }

        // Poligono
        foreach ($rings as $ring) {
            $poly = [];
            foreach ($ring as [$lo, $la]) {
                [$px, $py] = $xy($la, $lo);
                $poly[] = (int) $px;
                $poly[] = (int) $py;
            }
            imagefilledpolygon($im, $poly, $redSoft);
            imagesetthickness($im, 3);
            imagepolygon($im, $poly, $red);
            imagesetthickness($im, 1);
        }

        // Traza
        $prev = null;
        foreach ($pts as $p) {
            [$x, $y] = $xy($p['lat'], $p['lon']);
            if ($prev && abs($p['ts'] - $prev[2]) < 90) {
                imageline($im, (int) $prev[0], (int) $prev[1], (int) $x, (int) $y, $p['in'] ? $red : $blue);
            }
            $prev = [$x, $y, $p['ts']];
        }

        imagesetthickness($im, 6);
        $prev = null;
        foreach ($pts as $p) {
            if (!$p['in']) {
                $prev = null;
                continue;
            }
            [$x, $y] = $xy($p['lat'], $p['lon']);
            if ($prev && abs($p['ts'] - $prev[2]) < 90) {
                imageline($im, (int) $prev[0], (int) $prev[1], (int) $x, (int) $y, $red);
            }
            $prev = [$x, $y, $p['ts']];
        }
        imagesetthickness($im, 1);

        // Marcadores
        $mark = function ($p, $label, $col, $dx, $dy) use ($im, $xy, $txt, $white) {
            [$x, $y] = $xy($p['lat'], $p['lon']);
            imagefilledellipse($im, (int) $x, (int) $y, 15, 15, $col);
            imageellipse($im, (int) $x, (int) $y, 15, 15, $white);
            $txt($label, $x + $dx, $y + $dy, 10, $col, true);
        };
        if ($entry) {
            $mark($entry, 'ENTRADA '.$entry['time'].' · '.number_format((float) $entry['alt'], 0, ',', '.').' ft', $red, 12, -14);
        }
        if ($exit) {
            $mark($exit, 'SALIDA '.$exit['time'].' · '.number_format((float) $exit['alt'], 0, ',', '.').' ft', $amber, 12, 18);
        }

        // Etiqueta del area, fuera del poligono
        $txt($area['name'], $cx - 170, $cy - 6, 14, $red, true, 'right');
        $txt(strtoupper($area['type']).' · '.$area['limits'], $cx - 170, $cy + 14, 10, $red, false, 'right');

        // Aeropuertos
        foreach (DB::table('airports')->whereBetween('lat', [$minLat, $maxLat])->whereBetween('lon', [$minLon, $maxLon])->get(['id', 'name', 'lat', 'lon']) as $ap) {
            [$x, $y] = $xy($ap->lat, $ap->lon);
            imagefilledrectangle($im, (int) $x - 3, (int) $y - 3, (int) $x + 3, (int) $y + 3, $ink);
            $w = $txt($ap->id.' '.$ap->name, $x + 8, $y + 4, 8, $muted);
            imagefilledrectangle($im, (int) $x + 6, (int) $y - 8, (int) $x + 10 + $w, (int) $y + 6, $white);
            $txt($ap->id.' '.$ap->name, $x + 8, $y + 4, 8, $muted);
        }

        // Cabecera
        imagefilledrectangle($im, 0, 0, $W, 88, $panel);
        imageline($im, 0, 88, $W, 88, $grid);
        $txt($d['title'], $pad, 40, 21, $ink, true);
        $txt($d['subtitle'], $pad, 66, 11, $muted);

        // Panel de datos
        $px0 = $W - $pad - $panelW;
        $py0 = 104;
        $ph = 340;
        imagefilledrectangle($im, $px0, $py0, $px0 + $panelW, $py0 + $ph, $panel);
        imagerectangle($im, $px0, $py0, $px0 + $panelW, $py0 + $ph, $grid);

        $yy = $py0 + 30;
        $txt('DATOS DEL INCIDENTE', $px0 + 16, $yy, 10, $ink, true);
        $yy += 28;

        $stats = $d['stats'];
        $rows = [
            'Área'            => $area['name'],
            'Tipo'            => $area['type'],
            'Límites'         => $area['limits'],
            'Entrada'         => $entry ? $entry['time'].' UTC' : '—',
            'Salida'          => $exit ? $exit['time'].' UTC' : '—',
            'Dentro'          => $stats['label'],
            'Altitud dentro'  => $stats['alt_label'],
            'Techo del área'  => $area['ceiling_label'],
        ];
        foreach ($rows as $k => $v) {
            $txt($k, $px0 + 16, $yy, 9, $muted);
            $txt((string) $v, $px0 + 150, $yy, 10, $ink, true);
            $yy += 24;
        }

        $yy += 6;
        $verdict = $d['verdict'];
        $boxColor = $verdict['alert'] ? $c(252, 238, 238) : $c(238, 246, 240);
        $lineColor = $verdict['alert'] ? $c(220, 120, 120) : $c(120, 180, 140);
        imagefilledrectangle($im, $px0 + 16, $yy - 16, $px0 + $panelW - 16, $yy + 42, $boxColor);
        imagerectangle($im, $px0 + 16, $yy - 16, $px0 + $panelW - 16, $yy + 42, $lineColor);
        $txt($verdict['label'], $px0 + 28, $yy + 2, 11, $verdict['alert'] ? $red : $c(30, 120, 70), true);
        $txt($verdict['text'], $px0 + 28, $yy + 24, 9, $verdict['alert'] ? $red : $c(30, 120, 70));

        // Perfil de altitud
        $sx0 = $pad;
        $sx1 = $W - $pad;
        $sy0 = $top + $mapH + 40;
        $sy1 = $sy0 + 210;

        if ($entry && $exit) {
            $t0 = $entry['ts'] - 150;
            $t1 = $exit['ts'] + 150;
            $rel = array_values(array_filter($pts, fn ($p) => $p['ts'] >= $t0 && $p['ts'] <= $t1));
            $altsIn = array_map(fn ($p) => (float) $p['alt'], $rel);
            $loAlt = $ceiling ? min(3000, min($altsIn) - 500) : 0;
            $hiAlt = max(9000, max($altsIn) + 1000);
            if ($ceiling) {
                $hiAlt = max($hiAlt, $ceiling + 1000);
            }

            imagefilledrectangle($im, $sx0, $sy0, $sx1, $sy1, $panel);
            imagerectangle($im, $sx0, $sy0, $sx1, $sy1, $grid);
            $txt('PERFIL DE ALTITUD AL CRUZAR EL ÁREA', $sx0 + 14, $sy0 + 24, 11, $ink, true);

            $gx = fn ($t) => $sx0 + 90 + ($t - $t0) / max(1, ($t1 - $t0)) * ($sx1 - $sx0 - 160);
            $gy = fn ($a) => $sy1 - 34 - min(1, max(0, ($a - $loAlt) / max(1, ($hiAlt - $loAlt)))) * ($sy1 - $sy0 - 70);

            $bx1 = $gx($entry['ts']);
            $bx2 = $gx($exit['ts']);
            imagefilledrectangle($im, (int) $bx1, (int) $gy($hiAlt), (int) $bx2, (int) $gy($loAlt), $c(252, 232, 232));

            $marks = [4000, 6000, 8000];
            if ($ceiling) {
                $marks[] = (int) $ceiling;
            }
            $marks = array_unique(array_filter($marks, fn ($a) => $a >= $loAlt && $a <= $hiAlt));
            sort($marks);
            foreach ($marks as $a) {
                $y = (int) $gy($a);
                $isCeil = $ceiling && (int) $a === (int) $ceiling;
                for ($x = $sx0 + 80; $x < $sx1 - 60; $x += 12) {
                    imageline($im, $x, $y, $x + 6, $y, $isCeil ? $red : $grid);
                }
                $txt(number_format($a, 0, ',', '.').' ft', $sx0 + 72, $y + 4, 8, $isCeil ? $red : $muted, false, 'right');
            }
            if ($ceiling) {
                $txt('Techo '.number_format((float) $ceiling, 0, ',', '.').' ft MSL', $sx1 - 70, (int) $gy($ceiling) - 8, 9, $red, true, 'right');
            }

            $prev = null;
            foreach ($rel as $p) {
                $x = $gx($p['ts']);
                $y = $gy((float) $p['alt']);
                if ($prev && abs($p['ts'] - $prev[2]) < 90) {
                    imageline($im, (int) $prev[0], (int) $prev[1], (int) $x, (int) $y, $p['in'] ? $red : $blue);
                }
                $prev = [$x, $y, $p['ts']];
            }

            $txt($entry['time'], $gx($entry['ts']), $sy1 - 12, 9, $red, true, 'center');
            $txt($exit['time'], $gx($exit['ts']), $sy1 - 12, 9, $amber, true, 'center');
            $txt('hora UTC', $sx1 - 70, $sy1 - 12, 8, $muted, false, 'right');
        }

        // Leyenda
        $ly = $sy1 + 50;
        imagefilledrectangle($im, $pad, $ly - 18, $pad + 430, $ly + 78, $panel);
        imagerectangle($im, $pad, $ly - 18, $pad + 430, $ly + 78, $grid);
        $txt('Leyenda', $pad + 14, $ly, 9, $ink, true);
        imageline($im, $pad + 14, $ly + 20, $pad + 56, $ly + 20, $blue);
        $txt('Traza fuera del área', $pad + 64, $ly + 24, 9, $ink);
        imagesetthickness($im, 5);
        imageline($im, $pad + 14, $ly + 40, $pad + 56, $ly + 40, $red);
        imagesetthickness($im, 1);
        $txt('Traza dentro del área', $pad + 64, $ly + 44, 9, $ink);
        imagefilledrectangle($im, $pad + 14, $ly + 52, $pad + 56, $ly + 64, $redSoft);
        imagerectangle($im, $pad + 14, $ly + 52, $pad + 56, $ly + 64, $red);
        $txt($area['name'].' (NavData)', $pad + 64, $ly + 62, 9, $ink);

        // Escala y norte
        $sNm = 5;
        $sPx = $sNm * $pxPerNm;
        $scx = $W - $pad - $sPx;
        $scy = $sy1 + 40;
        imageline($im, (int) $scx, $scy, (int) ($scx + $sPx), $scy, $ink);
        imageline($im, (int) $scx, $scy - 5, (int) $scx, $scy + 5, $ink);
        imageline($im, (int) ($scx + $sPx), $scy - 5, (int) ($scx + $sPx), $scy + 5, $ink);
        $txt($sNm.' nm', $scx + $sPx / 2, $scy - 8, 9, $ink, true, 'center');

        $nx = $W - 70;
        $ny = 38;
        imagefilledpolygon($im, [$nx, $ny - 20, $nx - 8, $ny + 8, $nx, $ny + 2, $nx + 8, $ny + 8], 4, $ink);
        $txt('N', $nx, $ny + 26, 11, $ink, true, 'center');

        if (!is_dir(dirname($outPath))) {
            @mkdir(dirname($outPath), 0775, true);
        }

        imagepng($im, $outPath);
        imagedestroy($im);

        return $outPath;
    }
}
