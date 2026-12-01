<?php
// Рисует PNG с искажённым текстом. Каждый запрос = новый код в сессии.
// Любой посторонний вывод (предупреждения PHP, пробелы до <?php) ломает PNG, поэтому всё лишнее отбрасываем.
// Чтобы увидеть причину поломки, открой этот файл в браузере с ?debug=1
$debug = isset($_GET['debug']);
ini_set('display_errors', $debug ? '1' : '0');
ob_start();

require __DIR__ . '/includes/auth.php';      // запускает сессию (через config.php)
require __DIR__ . '/includes/captcha.php';

if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
    ob_end_clean();
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Расширение GD выключено. В XAMPP: Config у Apache → PHP (php.ini) → раскомментируй extension=gd (убери «;»), перезапусти Apache.');
}

$code = captcha_generate();
$W = 220; $H = 70;
$img = imagecreatetruecolor($W, $H);
imagealphablending($img, true);

// светлый фон: одинаково читается в любой теме сайта
$bg = imagecolorallocate($img, 236, 226, 200);
imagefilledrectangle($img, 0, 0, $W, $H, $bg);

$rnd   = static fn(int $a, int $b): int => random_int($a, $b);
$dark  = static fn() => imagecolorallocate($GLOBALS['img'], $GLOBALS['rnd'](20, 110), $GLOBALS['rnd'](20, 110), $GLOBALS['rnd'](20, 110));
$any   = static fn() => imagecolorallocate($GLOBALS['img'], $GLOBALS['rnd'](110, 200), $GLOBALS['rnd'](110, 200), $GLOBALS['rnd'](110, 200));

// фоновые пятна и точки
for ($i = 0; $i < 9; $i++) {
    imagefilledellipse($img, $rnd(0, $W), $rnd(0, $H), $rnd(15, 45), $rnd(10, 30), imagecolorallocatealpha($img, $rnd(120, 220), $rnd(120, 220), $rnd(120, 220), 90));
}
for ($i = 0; $i < 260; $i++) {
    imagesetpixel($img, $rnd(0, $W - 1), $rnd(0, $H - 1), $any());
}

// символы: свой угол, цвет, размер и высота у каждого
$font = __DIR__ . '/fonts/captcha.ttf';
$step = ($W - 24) / CAPTCHA_LENGTH;
for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
    $ch = $code[$i];
    $x  = (int) (12 + $i * $step + $rnd(-2, 3));
    if (is_file($font) && function_exists('imagettftext')) {
        imagettftext($img, $rnd(27, 32), $rnd(-18, 18), $x, $rnd(44, 54), $dark(), $font, $ch);
    } else {                                    // запасной вариант без шрифта: крупный встроенный
        $tmp = imagecreatetruecolor(9, 15);
        imagefilledrectangle($tmp, 0, 0, 9, 15, $bg);
        imagestring($tmp, 5, 0, 0, $ch, $dark());
        imagecopyresized($img, $tmp, $x, $rnd(10, 22), 0, 0, 28, 44, 9, 15);
    }
}

// волна: сдвигаем каждый столбец по синусоиде — буквы «плывут»
$out = imagecreatetruecolor($W, $H);
imagefilledrectangle($out, 0, 0, $W, $H, $bg);
$ph = $rnd(0, 628) / 100; $amp = $rnd(3, 5); $len = $rnd(55, 85);
for ($x = 0; $x < $W; $x++) {
    $dy = (int) round(sin($x / $len * 2 * M_PI + $ph) * $amp);
    imagecopy($out, $img, $x, $dy, $x, 0, 1, $H);
}
$img = $out;

// линии-помехи поверх текста
for ($i = 0; $i < 4; $i++) {
    imagesetthickness($img, 1);
    imageline($img, $rnd(0, 30), $rnd(0, $H), $rnd($W - 30, $W), $rnd(0, $H), $any());
}
// пара дуг
for ($i = 0; $i < 1; $i++) {
    imagearc($img, $rnd(20, $W - 20), $rnd(10, $H - 10), $rnd(60, 160), $rnd(30, 90), $rnd(0, 180), $rnd(181, 360), $any());
}

$junk = ob_get_clean();                      // всё, что напечатано до картинки
if ($debug && $junk !== '') {
    header('Content-Type: text/plain; charset=utf-8');
    exit("Лишний вывод до картинки (он и ломает PNG):\n" . $junk);
}
header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
imagepng($img);
