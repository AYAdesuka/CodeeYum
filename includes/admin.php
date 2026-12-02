<?php
// includes/admin.php — роли и проверка заданий при создании/правке из админки.
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/users.php';

/** Роль текущего пользователя: student | teacher | admin. Берём из БД каждый раз, а не из сессии: смена роли действует сразу. */
function user_role(): string
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $u = current_user();
    if (!$u) {
        return $cache = 'guest';
    }
    try {
        $st = db()->prepare('SELECT role FROM users WHERE id = :id');
        $st->execute([':id' => $u['id']]);
        $r = $st->fetchColumn();
        return $cache = in_array($r, ['teacher', 'admin'], true) ? $r : 'student';
    } catch (Throwable) {
        return $cache = 'student';      // колонки role ещё нет — все ученики
    }
}

function is_admin(): bool   { return user_role() === 'admin'; }

/** Может проверять решения учеников: преподаватель или админ. */
function is_teacher(): bool { return in_array(user_role(), ['teacher', 'admin'], true); }

const ROLE_NAMES = ['student' => 'Ученик', 'teacher' => 'Преподаватель', 'admin' => 'Администратор', 'guest' => 'Гость'];

/** Пускает только преподавателя (и админа): гостя отправляет на вход, остальным — 403. */
function require_teacher(): void
{
    if (!is_logged_in()) {
        redirect('/login.php');
    }
    if (!is_teacher()) {
        http_response_code(403);
        $title = 'Нет доступа';
        require __DIR__ . '/header.php';
        echo '<div class="lc-empty"><h1>Нет доступа</h1><p>Эта страница только для преподавателей.</p><p><a href="' . e(BASE_URL) . '/">← К заданиям</a></p></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

/** Пускает только админа: гостя отправляет на вход, остальным — 403. */
function require_admin(): void
{
    if (!is_logged_in()) {
        redirect('/login.php');
    }
    if (!is_admin()) {
        http_response_code(403);
        $title = 'Нет доступа';
        require __DIR__ . '/header.php';
        echo '<div class="lc-empty"><h1>Нет доступа</h1><p>Эта страница только для администраторов.</p><p><a href="' . e(BASE_URL) . '/">← К заданиям</a></p></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

if (!function_exists('array_is_list')) {          // PHP < 8.1
    function array_is_list(array $a): bool { return $a === [] || array_keys($a) === range(0, count($a) - 1); }
}

const TASK_DIFFS = ['easy' => 'Легко', 'medium' => 'Средне', 'hard' => 'Сложно'];

/**
 * Проверяет форму задания. Возвращает ['errors' => [...], 'clean' => [...], 'notes' => [...]].
 * Эталонный SQL выполняется в песочнице; тесты PHP проверяются по структуре, а если указано
 * эталонное решение — запускаются на нём (так сразу видно, что тесты вообще проходимы).
 */
function admin_validate_task(array $in): array
{
    require_once __DIR__ . '/sandbox.php';
    require_once __DIR__ . '/phprunner.php';

    $errors = []; $notes = [];
    $track = (string) ($in['track'] ?? '');
    $c = [
        'track'          => $track,
        'title'          => trim((string) ($in['title'] ?? '')),
        'difficulty'     => (string) ($in['difficulty'] ?? ''),
        'description'    => trim((string) ($in['description'] ?? '')),
        'points'         => (int) ($in['points'] ?? 0),
        'sort_order'     => (int) ($in['sort_order'] ?? 0),
        'expected_query' => null,
        'starter'        => null,
        'tests'          => null,
    ];

    if (!in_array($track, ['sql', 'php'], true))            { $errors[] = 'Выбери ветку: SQL или PHP.'; }
    if (mb_strlen($c['title']) < 3 || mb_strlen($c['title']) > 120) { $errors[] = 'Название: от 3 до 120 символов.'; }
    if (!isset(TASK_DIFFS[$c['difficulty']]))               { $errors[] = 'Выбери сложность.'; }
    if ($c['description'] === '' || mb_strlen($c['description']) > 2000) { $errors[] = 'Описание: от 1 до 2000 символов.'; }
    if ($c['points'] < 1 || $c['points'] > 1000)            { $errors[] = 'Баллы: от 1 до 1000.'; }
    if ($c['sort_order'] < 0 || $c['sort_order'] > 100000)  { $errors[] = 'Порядок: число от 0 до 100000.'; }

    if ($track === 'sql') {
        $q = trim((string) ($in['expected_query'] ?? ''));
        if ($q === '') {
            $errors[] = 'Укажи эталонный SQL-запрос.';
        } else {
            $run = sandbox_run($q);
            if (!$run['ok']) {
                $errors[] = 'Эталонный запрос не выполняется: ' . $run['error'];
            } else {
                $c['expected_query'] = $q;
                $notes[] = 'Эталон выполнился: столбцов ' . count($run['cols']) . ', строк ' . count($run['rows']) . ($run['truncated'] ? '+' : '') . '.';
                if (!$run['rows']) { $notes[] = 'Внимание: эталон возвращает 0 строк — проверка будет принимать любой пустой результат.'; }
            }
        }
    } elseif ($track === 'php') {
        $c['starter'] = (string) ($in['starter'] ?? '');
        $json  = trim((string) ($in['tests'] ?? ''));
        $spec  = $json === '' ? null : json_decode($json, true);
        $solution = trim((string) ($in['solution'] ?? ''));

        if (!is_array($spec)) {
            $errors[] = 'Тесты: невалидный JSON. ' . ($json === '' ? 'Поле пустое.' : json_last_error_msg() . '.');
        } else {
            $fn = $spec['function'] ?? null;
            $cases = $spec['cases'] ?? null;
            if (!is_string($fn) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $fn)) {
                $errors[] = 'Тесты: "function" — имя функции (латиница, цифры, _).';
            } elseif (!is_array($cases) || !$cases || !array_is_list($cases) || count($cases) > 50) {
                $errors[] = 'Тесты: "cases" — непустой список (до 50 тестов).';
            } else {
                $bad = false;
                foreach ($cases as $i => $case) {
                    if (!is_array($case) || !isset($case['args']) || !is_array($case['args']) || !array_is_list($case['args']) || !array_key_exists('expected', $case)) {
                        $errors[] = 'Тест №' . ($i + 1) . ': нужны "args" (список) и "expected".';
                        $bad = true;
                        break;
                    }
                }
                if (!$bad) {
                    $c['tests'] = $json;
                    $notes[] = 'Тестов: ' . count($cases) . '. Функция: ' . $fn . '().';
                    if ($solution !== '') {
                        $run = phprun($solution, $fn, $cases);
                        if (!$run['ok']) {
                            $errors[] = 'Эталонное решение не запустилось: ' . $run['error'];
                        } else {
                            $failed = array_values(array_filter($run['cases'], static fn($r) => !$r['pass']));
                            if ($failed) {
                                $f = $failed[0];
                                $errors[] = 'Эталонное решение не проходит тесты (' . count($failed) . ' из ' . count($run['cases']) . '). Первый провал: '
                                    . $fn . '(' . implode(', ', array_map(static fn($a) => json_encode($a, JSON_UNESCAPED_UNICODE), $f['args']))
                                    . ') ожидалось ' . json_encode($f['expected'], JSON_UNESCAPED_UNICODE)
                                    . ', получено ' . ($f['error'] ?? json_encode($f['actual'], JSON_UNESCAPED_UNICODE)) . '.';
                            } else {
                                $notes[] = 'Эталонное решение прошло все тесты.';
                            }
                        }
                    } else {
                        $notes[] = 'Эталонное решение не указано — тесты проверены только по структуре.';
                    }
                }
            }
        }
    }
    return ['errors' => $errors, 'clean' => $c, 'notes' => $notes];
}
