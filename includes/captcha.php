<?php
// includes/captcha.php — капча-картинка: текст с помехами. Своя, на GD, без внешних сервисов.
// Код хранится в сессии и действует ОДИН раз: любая проверка (верная или нет) его сбрасывает.
// Картинку рисует captcha_image.php и при каждом запросе выдаёт НОВЫЙ код.
// Это защита от простых ботов; от целенаправленных атак защищает ограничение попыток (ratelimit.php).
declare(strict_types=1);

const CAPTCHA_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // без похожих O/0, I/1
const CAPTCHA_LENGTH   = 5;

/** Новый случайный код; кладёт его в сессию и возвращает. */
function captcha_generate(): string
{
    $code = '';
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $code .= CAPTCHA_ALPHABET[random_int(0, strlen(CAPTCHA_ALPHABET) - 1)];
    }
    $_SESSION['captcha'] = $code;
    return $code;
}

/** Проверяет ответ (регистр не важен). После проверки код всегда сбрасывается. */
function captcha_check(?string $input): bool
{
    $code = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);
    $input = strtoupper(preg_replace('/\s+/', '', (string) $input));
    return is_string($code) && $input !== '' && hash_equals($code, $input);
}

/** Готовый кусок формы: картинка, поле ввода и ссылка «другая картинка». */
function captcha_field(): string
{
    $src = e(BASE_URL) . '/captcha_image.php';
    return '<div class="cy-field">'
        . '<label for="captcha">Введи символы с картинки</label>'
        . '<div class="captcha-row">'
        .   '<img class="captcha-img" id="captcha-img" src="' . $src . '?t=' . time() . '" width="220" height="70" alt="Капча: текст с помехами">'
        .   '<button type="button" class="captcha-reload" aria-label="Другая картинка" title="Другая картинка" '
        .     'onclick="document.getElementById(\'captcha-img\').src=\'' . $src . '?t=\'+Date.now()">&#8635;</button>'
        . '</div>'
        . '<input class="cy-input" id="captcha" name="captcha" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="8">'
        . '</div>';
}
