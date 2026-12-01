<?php
// includes/ratelimit.php — защита входа от перебора паролей.
// Считаем НЕУДАЧНЫЕ попытки за окно времени:
//   • по паре «логин + IP»  — не больше 5   (подбор пароля к одному аккаунту);
//   • по IP целиком         — не больше 20  (перебор разных логинов с одного адреса).
// Ключ именно «логин + IP», а не просто логин: иначе любой мог бы заблокировать чужой аккаунт.
declare(strict_types=1);

require_once __DIR__ . '/users.php';   // db()

const LOGIN_WINDOW   = 900;   // 15 минут, секунд
const LOGIN_MAX_PAIR = 5;
const LOGIN_MAX_IP   = 20;
const LOGIN_CAPTCHA  = 2;     // после стольких неудач с одного IP требуем капчу

function client_ip(): string
{
    // Только REMOTE_ADDR: заголовкам вроде X-Forwarded-For верить нельзя, их подделывает клиент.
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Сколько секунд ждать до следующей попытки; 0 — можно пробовать. */
function login_wait(string $login, string $ip): int
{
    $since = time() - LOGIN_WINDOW;
    $login = mb_strtolower($login);
    $wait  = 0;

    $checks = [
        ['SELECT COUNT(*), MIN(at) FROM login_attempts WHERE ip = :ip AND login = :l AND at > :s', [':ip' => $ip, ':l' => $login, ':s' => $since], LOGIN_MAX_PAIR],
        ['SELECT COUNT(*), MIN(at) FROM login_attempts WHERE ip = :ip AND at > :s',                [':ip' => $ip, ':s' => $since],                 LOGIN_MAX_IP],
    ];
    foreach ($checks as [$sql, $params, $max]) {
        $st = db()->prepare($sql);
        $st->execute($params);
        [$count, $oldest] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
        if ($count >= $max) {
            $wait = max($wait, $oldest + LOGIN_WINDOW - time());   // освободится, когда протухнет самая старая попытка
        }
    }
    return max(0, $wait);
}

/** Нужна ли капча при входе: у этого IP уже есть неудачные попытки за окно. */
function login_needs_captcha(string $ip): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND at > :s');
    $st->execute([':ip' => $ip, ':s' => time() - LOGIN_WINDOW]);
    return (int) $st->fetchColumn() >= LOGIN_CAPTCHA;
}

function login_failed(string $login, string $ip): void
{
    db()->prepare('INSERT INTO login_attempts (ip, login, at) VALUES (:ip, :l, :t)')
        ->execute([':ip' => $ip, ':l' => mb_strtolower($login), ':t' => time()]);

    if (random_int(1, 50) === 1) {   // изредка чистим старьё, чтобы таблица не росла
        db()->prepare('DELETE FROM login_attempts WHERE at < :s')->execute([':s' => time() - LOGIN_WINDOW]);
    }
}

/** После удачного входа сбрасываем счётчик этой пары. */
function login_clear(string $login, string $ip): void
{
    db()->prepare('DELETE FROM login_attempts WHERE ip = :ip AND login = :l')
        ->execute([':ip' => $ip, ':l' => mb_strtolower($login)]);
}

function wait_text(int $seconds): string
{
    $m = (int) ceil($seconds / 60);
    return $m <= 1 ? 'минуту' : $m . ' мин.';
}
