<?php

/**
 * Generates illustrated placeholder scenes (JPEG) in public/assets/img/scenes.
 * They are intentionally stylised and must be replaced with real, licensed photos
 * via Admin → Media / Homepage / Tours before launch.
 * Usage: php database/tools/generate_scenes.php
 */
$out = dirname(__DIR__, 2).'/public/assets/img/scenes';
@mkdir($out, 0775, true);
const W = 1800, H = 1200, S = 2; // drawn at 2× then downscaled for smooth edges

function canvas()
{
    $im = imagecreatetruecolor(W * S, H * S);
    imagealphablending($im, true);

    return $im;
}
function c($im, $hex, $a = 0)
{
    $hex = ltrim($hex, '#');

    return imagecolorallocatealpha($im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), $a);
}
function grad($im, $y0, $y1, array $stops)
{
    $h = max(1, $y1 - $y0);
    for ($y = $y0; $y < $y1; $y++) {
        $t = ($y - $y0) / $h;
        for ($i = 0; $i < count($stops) - 1; $i++) {
            [$p0, $c0] = $stops[$i];
            [$p1, $c1] = $stops[$i + 1];
            if ($t >= $p0 && $t <= $p1) {
                $k = ($t - $p0) / max(0.0001, $p1 - $p0);
                $a = sscanf(ltrim($c0, '#'), '%2x%2x%2x');
                $b = sscanf(ltrim($c1, '#'), '%2x%2x%2x');
                $col = imagecolorallocate($im, (int) ($a[0] + ($b[0] - $a[0]) * $k), (int) ($a[1] + ($b[1] - $a[1]) * $k), (int) ($a[2] + ($b[2] - $a[2]) * $k));
                imageline($im, 0, $y, W * S, $y, $col);
                break;
            }
        }
    }
}
function poly($im, array $pts, $col)
{
    imagefilledpolygon($im, array_map(fn ($v) => (int) ($v * S), $pts), $col);
}
function ell($im, $x, $y, $w, $h, $col)
{
    imagefilledellipse($im, (int) ($x * S), (int) ($y * S), (int) ($w * S), (int) ($h * S), $col);
}
function rect($im, $x, $y, $w, $h, $col)
{
    imagefilledrectangle($im, (int) ($x * S), (int) ($y * S), (int) (($x + $w) * S), (int) (($y + $h) * S), $col);
}
function ridge($im, $base, $amp, $freq, $seed, $col, $step = 20)
{
    $pts = [0, H];
    for ($x = 0; $x <= W; $x += $step) {
        $y = $base + sin($x * $freq + $seed) * $amp + sin($x * $freq * 2.7 + $seed * 1.3) * $amp * .35;
        array_push($pts, $x, $y);
    }
    array_push($pts, W, H);
    poly($im, $pts, $col);
}
function sunGlow($im, $x, $y, $r, $hex)
{
    for ($i = 8; $i >= 1; $i--) {
        ell($im, $x, $y, $r * (1 + $i * .35), $r * (1 + $i * .35), c($im, $hex, 110 + $i * 2));
    }
    ell($im, $x, $y, $r, $r, c($im, $hex));
}
function palm($im, $x, $y, $height, $lean, $col)
{
    $pts = [];
    for ($i = 0; $i <= 20; $i++) {
        $t = $i / 20;
        $pts[] = [$x + $lean * $t * $t, $y - $height * $t];
    }
    for ($i = 0; $i < 20; $i++) {
        $w = 16 - $i * 0.45;
        poly($im, [$pts[$i][0] - $w, $pts[$i][1], $pts[$i][0] + $w, $pts[$i][1], $pts[$i + 1][0] + $w, $pts[$i + 1][1], $pts[$i + 1][0] - $w, $pts[$i + 1][1]], $col);
    }
    [$tx, $ty] = $pts[20];
    foreach ([-160, -120, -75, -30, 15, 60, 110, 150] as $k => $ang) {
        $a = deg2rad($ang);
        $len = 230 + ($k % 3) * 40;
        $ex = $tx + cos($a) * $len;
        $ey = $ty + sin($a) * $len * .55 + 70;
        $mx = $tx + cos($a) * $len * .5;
        $my = $ty + sin($a) * $len * .3 - 30;
        poly($im, [$tx, $ty, $mx - 18, $my - 14, $ex, $ey, $mx + 18, $my + 16], $col);
    }
}
function acacia($im, $x, $y, $s, $col)
{
    poly($im, [$x - 9 * $s, $y, $x + 9 * $s, $y, $x + 5 * $s, $y - 120 * $s, $x - 3 * $s, $y - 120 * $s], $col);
    poly($im, [$x, $y - 100 * $s, $x - 70 * $s, $y - 160 * $s, $x - 60 * $s, $y - 168 * $s, $x + 2 * $s, $y - 118 * $s], $col);
    poly($im, [$x, $y - 100 * $s, $x + 80 * $s, $y - 165 * $s, $x + 70 * $s, $y - 172 * $s, $x - 2 * $s, $y - 118 * $s], $col);
    ell($im, $x - 10 * $s, $y - 175 * $s, 330 * $s, 48 * $s, $col);
    ell($im, $x + 60 * $s, $y - 185 * $s, 180 * $s, 40 * $s, $col);
    ell($im, $x - 90 * $s, $y - 168 * $s, 150 * $s, 34 * $s, $col);
}
function dhow($im, $x, $y, $s, $hull, $sail)
{
    poly($im, [$x - 160 * $s, $y - 20 * $s, $x + 190 * $s, $y - 34 * $s, $x + 120 * $s, $y + 22 * $s, $x - 110 * $s, $y + 22 * $s], $hull);
    poly($im, [$x - 10 * $s, $y - 26 * $s, $x - 4 * $s, $y - 26 * $s, $x - 4 * $s, $y - 270 * $s, $x - 10 * $s, $y - 270 * $s], $hull);
    poly($im, [$x - 150 * $s, $y - 70 * $s, $x + 150 * $s, $y - 330 * $s, $x + 40 * $s, $y - 40 * $s], $sail);
}
function finish($im, string $file, $grain = 7)
{
    $small = imagecreatetruecolor(W, H);
    imagecopyresampled($small, $im, 0, 0, 0, 0, W, H, W * S, H * S);
    // subtle film grain + vignette for a photographic feel
    mt_srand(crc32($file));
    for ($y = 0; $y < H; $y += 1) {
        for ($x = 0; $x < W; $x += 2) {
            $rgb = imagecolorat($small, $x, $y);
            $n = mt_rand(-$grain, $grain);
            $dx = ($x - W / 2) / (W / 2);
            $dy = ($y - H / 2) / (H / 2);
            $v = 1 - 0.22 * min(1, ($dx * $dx + $dy * $dy) * .55);
            $r = max(0, min(255, (int) ((($rgb >> 16) & 255) * $v) + $n));
            $g = max(0, min(255, (int) ((($rgb >> 8) & 255) * $v) + $n));
            $b = max(0, min(255, (int) (($rgb & 255) * $v) + $n));
            $col = ($r << 16) | ($g << 8) | $b;
            imagesetpixel($small, $x, $y, $col);
            imagesetpixel($small, $x + 1, $y, $col);
        }
    }
    imagejpeg($small, $file, 84);
    if (function_exists('imagewebp')) {
        imagewebp($small, preg_replace('/\.jpg$/', '.webp', $file), 78);
    }
    echo '  ✓ '.basename($file)."\n";
}

// 1. Hero — sunset over the Indian Ocean with a dhow
$im = canvas();
grad($im, 0, (int) (H * .62 * S), [[0, '#2c3350'], [.45, '#a4564a'], [.8, '#e98f4e'], [1, '#f6c07a']]);
sunGlow($im, 1180, 690, 170, '#ffd9a0');
grad($im, (int) (H * .62 * S), H * S, [[0, '#b86a3f'], [.3, '#5a3a3a'], [1, '#1c1a24']]);
for ($i = 0; $i < 40; $i++) {
    $yy = 760 + $i * 11;
    rect($im, 1180 - 160 + mt_rand(-40, 40), $yy, 320 - $i * 5 + mt_rand(-30, 30), 3, c($im, '#ffd39a', 40 + $i * 2));
}
ridge($im, 735, 6, .004, 2, c($im, '#3a2a30'));
grad($im, (int) (748 * S), H * S, [[0, '#7a4a3c'], [.5, '#3c2c33'], [1, '#17151d']]);
for ($i = 0; $i < 30; $i++) {
    rect($im, 1180 - 180 + mt_rand(-60, 60), 760 + $i * 13, 360 - $i * 9 + mt_rand(-20, 20), 2, c($im, '#ffcf8f', 50 + $i * 2));
}
dhow($im, 760, 880, 1.25, c($im, '#140f12'), c($im, '#1c1416'));
palm($im, 180, 1260, 760, 220, c($im, '#0f0c0e'));
palm($im, 60, 1260, 560, 260, c($im, '#120e10'));
finish($im, "$out/hero-zanzibar.jpg");

// 2. Savanna — golden hour with acacia
$im = canvas();
grad($im, 0, (int) (760 * S), [[0, '#d98a4a'], [.55, '#f2b46c'], [1, '#f7d79b']]);
sunGlow($im, 560, 640, 150, '#fff0c4');
ridge($im, 700, 30, .003, 1, c($im, '#b07a52'));
ridge($im, 760, 18, .005, 3, c($im, '#8a5a36'));
grad($im, (int) (800 * S), H * S, [[0, '#9b6a35'], [.4, '#6d4521'], [1, '#2e1d10']]);
for ($i = 0; $i < 900; $i++) {
    $gx = mt_rand(0, W);
    $gy = mt_rand(820, H);
    $gh = mt_rand(10, 40);
    poly($im, [$gx, $gy, $gx + 3, $gy - $gh, $gx + 6, $gy], c($im, mt_rand(0, 1) ? '#3d2812' : '#7a5126', 30));
}
acacia($im, 1250, 900, 1.6, c($im, '#24170d'));
acacia($im, 300, 840, .7, c($im, '#3b2716'));
finish($im, "$out/savanna.jpg");

// 3. Kilimanjaro at dawn
$im = canvas();
grad($im, 0, H * S, [[0, '#7fa6c9'], [.45, '#f3c9a4'], [.62, '#f7dcc0'], [1, '#c49a6c']]);
poly($im, [0, 780, 420, 560, 760, 330, 900, 290, 1040, 300, 1320, 520, 1800, 760, 1800, 1200, 0, 1200], c($im, '#5c4a5a'));
poly($im, [690, 380, 760, 330, 900, 290, 1040, 300, 1110, 360, 1040, 352, 980, 380, 920, 340, 860, 384, 790, 360], c($im, '#f7f4f2'));
ridge($im, 820, 22, .004, 5, c($im, '#7b6a55'));
ridge($im, 900, 14, .006, 2, c($im, '#6a5537'));
grad($im, (int) (960 * S), H * S, [[0, '#7c5d34'], [1, '#2f2212']]);
acacia($im, 1480, 1000, .9, c($im, '#2a1d10'));
acacia($im, 260, 1020, .6, c($im, '#2a1d10'));
finish($im, "$out/kilimanjaro.jpg");

// 4. Stone Town at dusk
$im = canvas();
grad($im, 0, H * S, [[0, '#26405a'], [.5, '#c8794d'], [.75, '#f0b071'], [1, '#2a1f1d']]);
$b = c($im, '#1d1716');
$win = c($im, '#ffc47a', 30);
$xs = 0;
mt_srand(11);
while ($xs < W) {
    $w = mt_rand(140, 260);
    $h = mt_rand(280, 520);
    rect($im, $xs, H - $h, $w, $h, $b);
    for ($wy = H - $h + 50; $wy < H - 80; $wy += 90) {
        for ($wx = $xs + 25; $wx < $xs + $w - 40; $wx += 60) {
            if (mt_rand(0, 3)) {
                rect($im, $wx, $wy + 18, 26, 40, $win);
                ell($im, $wx + 13, $wy + 18, 26, 26, $win);
            }
        }
    }
    $xs += $w + mt_rand(0, 12);
}
ell($im, 1210, 650, 260, 230, $b);
rect($im, 1080, 650, 260, 300, $b);
rect($im, 1420, 380, 46, 600, $b);
poly($im, [1410, 380, 1476, 380, 1443, 300], $b);
ell($im, 1443, 420, 70, 26, $b);
ell($im, 1330, 210, 54, 54, c($im, '#fff3dc', 20));
ell($im, 1346, 202, 50, 50, c($im, '#3a4f69'));
finish($im, "$out/stone-town.jpg");

// 5. Ngorongoro crater — layered misty ridges
$im = canvas();
grad($im, 0, H * S, [[0, '#a9c1c8'], [.4, '#d9dfd2'], [1, '#e8e2cf']]);
ridge($im, 360, 40, .0035, 1, c($im, '#8f9e94'));
ridge($im, 470, 34, .004, 2.5, c($im, '#71836f'));
ridge($im, 600, 26, .005, 4, c($im, '#5d6d4c'));
grad($im, (int) (690 * S), (int) (760 * S), [[0, '#9db0a8'], [1, '#c7d3cc']]);
ridge($im, 760, 8, .01, 1, c($im, '#8e8a54'));
ridge($im, 860, 30, .004, 6, c($im, '#5d5a2d'));
grad($im, (int) (960 * S), H * S, [[0, '#4f4a25'], [1, '#231f10']]);
for ($i = 0; $i < 18; $i++) {
    $ex = 300 + $i * 70 + mt_rand(-20, 20);
    ell($im, $ex, 790, 18, 10, c($im, '#2b2618', 30));
}
finish($im, "$out/ngorongoro.jpg");

// 6. Beach — turquoise water, white sand, palm
$im = canvas();
grad($im, 0, (int) (520 * S), [[0, '#8fc6e2'], [1, '#e9f4f6']]);
grad($im, (int) (520 * S), (int) (860 * S), [[0, '#1f8fa6'], [.5, '#2fb7bf'], [1, '#8fe0d6']]);
for ($i = 0; $i < 14; $i++) {
    rect($im, 0, 560 + $i * 22, W, 2, c($im, '#ffffff', 100));
}
ridge($im, 860, 14, .003, 2, c($im, '#f3e6cf'));
grad($im, (int) (900 * S), H * S, [[0, '#efdcbd'], [1, '#d6bb8e']]);
ridge($im, 850, 6, .01, 4, c($im, '#ffffff', 60));
palm($im, 1540, 1250, 900, -380, c($im, '#2d3a2a'));
dhow($im, 620, 640, .35, c($im, '#3a2b20'), c($im, '#f2ead9'));
finish($im, "$out/beach.jpg");

// 7. Spiritual — dusk silhouette of a mosque, crescent, stars
$im = canvas();
grad($im, 0, H * S, [[0, '#141b36'], [.55, '#3b3456'], [.82, '#c67a52'], [1, '#e7a364']]);
mt_srand(7);
for ($i = 0; $i < 160; $i++) {
    ell($im, mt_rand(0, W), mt_rand(0, 600), 3, 3, c($im, '#ffffff', mt_rand(20, 80)));
}
ell($im, 1380, 220, 90, 90, c($im, '#fff1d1'));
ell($im, 1408, 206, 84, 84, c($im, '#1a2140'));
$m = c($im, '#120f16');
rect($im, 0, 980, W, 220, $m);
ell($im, 900, 760, 420, 380, $m);
rect($im, 690, 760, 420, 240, $m);
foreach ([520, 1280] as $mx) {
    rect($im, $mx - 22, 430, 44, 560, $m);
    poly($im, [$mx - 30, 430, $mx + 30, 430, $mx, 330], $m);
    ell($im, $mx, 500, 66, 22, $m);
}
poly($im, [895, 570, 905, 570, 900, 520], $m);
rect($im, 330, 860, 140, 130, $m);
ell($im, 400, 860, 140, 120, $m);
rect($im, 1330, 860, 140, 130, $m);
ell($im, 1400, 860, 140, 120, $m);
finish($im, "$out/spiritual.jpg");

// 8. Dhow in daylight
$im = canvas();
grad($im, 0, (int) (600 * S), [[0, '#79b7d8'], [1, '#d8eef3']]);
ridge($im, 588, 10, .006, 3, c($im, '#6e8f6b'));
grad($im, (int) (606 * S), H * S, [[0, '#2aa3b5'], [.6, '#167d93'], [1, '#0d5466']]);
for ($i = 0; $i < 40; $i++) {
    rect($im, mt_rand(0, W), 640 + $i * 14, mt_rand(60, 240), 2, c($im, '#ffffff', 90));
}
dhow($im, 900, 860, 1.6, c($im, '#4a3020'), c($im, '#f6efe0'));
finish($im, "$out/dhow.jpg");

// 9. Spices — top view of spice bowls
$im = canvas();
grad($im, 0, H * S, [[0, '#6b3f22'], [1, '#3a2213']]);
mt_srand(3);
$spices = ['#e0a526', '#b5452b', '#8c4a22', '#d8c08a', '#5e3a1c', '#c96a2a', '#7b2d1f', '#e9d6a8'];
for ($i = 0; $i < 12; $i++) {
    $cx = 180 + ($i % 4) * 470 + mt_rand(-40, 40);
    $cy = 200 + intdiv($i, 4) * 400 + mt_rand(-30, 30);
    $r = mt_rand(260, 330);
    ell($im, $cx + 12, $cy + 16, $r + 40, $r + 40, c($im, '#000000', 90));
    ell($im, $cx, $cy, $r + 40, $r + 40, c($im, '#a87a4c'));
    ell($im, $cx, $cy, $r, $r, c($im, $spices[$i % 8]));
    for ($k = 0; $k < 60; $k++) {
        ell($im, $cx + mt_rand(-$r / 3, $r / 3), $cy + mt_rand(-$r / 3, $r / 3), 8, 8, c($im, '#ffffff', 105));
    }
}
finish($im, "$out/spice.jpg");

// OG default (1200×630) from the hero scene
$src = imagecreatefromjpeg("$out/hero-zanzibar.jpg");
$og = imagecreatetruecolor(1200, 630);
imagecopyresampled($og, $src, 0, 0, 0, 220, 1200, 630, 1800, 945);
imagejpeg($og, dirname($out).'/og-default.jpg', 84);
echo "  ✓ og-default.jpg\n";
