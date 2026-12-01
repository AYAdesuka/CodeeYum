<?php
// includes/avatar.php — аватарки и «о себе».
//   NULL      — буква на цветном фоне (цвет зависит от логина)
//   'c:N'     — буква на фоне N-го цвета палитры (0–6)
//   'e:🦊'    — эмодзи из списка
//   'u'       — своё фото: uploads/avatars/{id}.png (перекодированное, 256×256)
// Если колонок avatar/bio в БД ещё нет, всё работает как «буква» — страницы не падают.
declare(strict_types=1);

require_once __DIR__ . '/users.php';

const AVATAR_COLORS = ['--t-brand', '--t-orange', '--t-green', '--t-purple', '--t-aqua', '--t-yellow', '--t-red'];
const AVATAR_EMOJI  = ['🦊', '🐼', '🐙', '🦉', '🐧', '🐸', '🦄', '🐱', '🐶', '🤖', '👾', '🚀'];
const AVATAR_MAX_BYTES = 1500000;
const BIO_MAX = 160;

function avatar_dir(): string { return __DIR__ . '/../uploads/avatars'; }

/** Доп. поля пользователя: ['avatar' => ?string, 'bio' => ?string]. Один запрос на страницу. */
function user_extra(int $userId): array
{
    static $cache = [];
    if (!isset($cache[$userId])) {
        try {
            $st = db()->prepare('SELECT avatar, bio FROM users WHERE id = :id');
            $st->execute([':id' => $userId]);
            $cache[$userId] = $st->fetch() ?: ['avatar' => null, 'bio' => null];
        } catch (Throwable) {
            $cache[$userId] = ['avatar' => null, 'bio' => null];      // миграция ещё не выполнена
        }
    }
    return $cache[$userId];
}


/** Разбор значения avatar → [тип, параметр]. */
function avatar_parse(?string $v, string $login): array
{
    if ($v === 'u')                                              { return ['u', null]; }
    if ($v !== null && preg_match('/^c:([0-6])$/', $v, $m))      { return ['c', (int) $m[1]]; }
    if ($v !== null && str_starts_with($v, 'e:') && in_array(substr($v, 2), AVATAR_EMOJI, true)) { return ['e', substr($v, 2)]; }
    return ['c', crc32($login) % count(AVATAR_COLORS)];
}

/** Значение для style="" : фон кружка. */
function avatar_style(array $u): string
{
    [$type, $p] = avatar_parse($u['avatar'] ?? null, (string) $u['login']);
    return match ($type) {
        'c'     => '--av: var(' . AVATAR_COLORS[$p] . ')',
        'e'     => '--av: var(--t-surface-2)',
        default => '--av: var(--t-surface-2)',
    };
}

/** Содержимое кружка: буква, эмодзи или <img>. */
function avatar_inner(array $u): string
{
    [$type, $p] = avatar_parse($u['avatar'] ?? null, (string) $u['login']);
    if ($type === 'u') {
        $file = avatar_dir() . '/' . (int) $u['id'] . '.png';
        if (is_file($file)) {
            return '<img src="' . e(BASE_URL) . '/uploads/avatars/' . (int) $u['id'] . '.png?v=' . filemtime($file) . '" alt="" loading="lazy">';
        }
    }
    if ($type === 'e') {
        return '<span class="av-emoji">' . e((string) $p) . '</span>';
    }
    return e(mb_strtoupper(mb_substr((string) $u['login'], 0, 1)));
}

/** Пользователь из сессии + его аватар и bio. */
function user_with_extra(array $user): array
{
    return $user + user_extra((int) $user['id']);
}

function save_avatar_value(int $userId, ?string $value): void
{
    db()->prepare('UPDATE users SET avatar = :a WHERE id = :id')->execute([':a' => $value, ':id' => $userId]);
}

function save_bio(int $userId, string $bio): void
{
    db()->prepare('UPDATE users SET bio = :b WHERE id = :id')->execute([':b' => $bio === '' ? null : $bio, ':id' => $userId]);
}

function delete_avatar_file(int $userId): void
{
    $f = avatar_dir() . '/' . $userId . '.png';
    if (is_file($f)) { @unlink($f); }
}

/**
 * Принимает загруженное фото: проверяет, обрезает до квадрата 256×256 и ПЕРЕКОДИРУЕТ в PNG через GD
 * (так в файле не остаётся ничего, кроме пикселей). Возвращает текст ошибки или null.
 */
function save_avatar_upload(int $userId, array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return 'Файл не выбран.'; }
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK)                        { return 'Не удалось загрузить файл (слишком большой или ошибка передачи).'; }
    if (!is_uploaded_file($file['tmp_name']))                           { return 'Файл не прошёл проверку.'; }
    if ($file['size'] > AVATAR_MAX_BYTES)                               { return 'Файл больше 1,5 МБ.'; }
    if (!extension_loaded('gd'))                                        { return 'На сервере выключено расширение GD — фото загрузить нельзя.'; }

    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        return 'Нужна картинка JPG, PNG, GIF или WebP.';
    }
    if ($info[0] > 6000 || $info[1] > 6000 || $info[0] < 16 || $info[1] < 16) { return 'Недопустимый размер картинки.'; }

    $src = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
        IMAGETYPE_PNG  => @imagecreatefrompng($file['tmp_name']),
        IMAGETYPE_GIF  => @imagecreatefromgif($file['tmp_name']),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
    };
    if (!$src) { return 'Не удалось прочитать картинку.'; }

    $w = imagesx($src); $h = imagesy($src); $side = min($w, $h);
    $dst = imagecreatetruecolor(256, 256);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), 256, 256, $side, $side);

    $dir = avatar_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) { return 'Не удалось создать папку uploads/avatars.'; }
    @file_put_contents($dir . '/.htaccess', "# в этой папке только картинки: скрипты не выполняем\n<FilesMatch \"\\.(php|phtml|phar)$\">\n  Require all denied\n</FilesMatch>\nOptions -ExecCGI\n");
    if (!imagepng($dst, $dir . '/' . $userId . '.png', 6)) { return 'Не удалось сохранить файл.'; }
    return null;
}
