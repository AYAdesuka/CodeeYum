<?php
// includes/profile.php — данные для страницы профиля: статистика, график активности, серии, лента, достижения.
declare(strict_types=1);

require_once __DIR__ . '/users.php';
require_once __DIR__ . '/tasks.php';

const RU_MONTHS_GEN = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
const RU_MONTHS_SHORT = ['', 'янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];

/** Правильная форма слова: 1 отправка, 2 отправки, 5 отправок. */
function ru_plural(int $n, array $forms): string
{
    $n = abs($n) % 100;
    $d = $n % 10;
    if ($n > 10 && $n < 20) { return $forms[2]; }
    if ($d === 1)            { return $forms[0]; }
    if ($d >= 2 && $d <= 4)  { return $forms[1]; }
    return $forms[2];
}

function ru_date(DateTimeInterface $d, bool $withYear = true): string
{
    return (int) $d->format('j') . ' ' . RU_MONTHS_GEN[(int) $d->format('n')] . ($withYear ? ' ' . $d->format('Y') : '');
}

/** «сегодня», «вчера», «3 дня назад» или дата. */
function ru_ago(DateTimeInterface $when, DateTimeImmutable $now): string
{
    $days = (int) $now->setTime(0, 0)->diff(DateTimeImmutable::createFromInterface($when)->setTime(0, 0))->format('%r%a');
    $days = -$days;
    if ($days <= 0) { return 'сегодня'; }
    if ($days === 1) { return 'вчера'; }
    if ($days < 7)   { return $days . ' ' . ru_plural($days, ['день', 'дня', 'дней']) . ' назад'; }
    return ru_date($when, $when->format('Y') !== $now->format('Y'));
}

/**
 * «Сегодня» по часам БД — теми же, что проставляют created_at.
 * Часовой пояс PHP (php.ini) и MySQL в XAMPP часто расходятся; тогда сегодняшние отправки выпадали бы из графика.
 */
function db_today(): DateTimeImmutable
{
    $sql = db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? "SELECT date('now', 'localtime')" : 'SELECT CURDATE()';
    try {
        $d = (string) db()->query($sql)->fetchColumn();
        return new DateTimeImmutable($d !== '' ? $d : 'today');
    } catch (Throwable) {
        return new DateTimeImmutable('today');
    }
}

/** Пользователь по логину вместе с датой регистрации. */
function find_profile_user(string $login): ?array
{
    $st = db()->prepare('SELECT id, login, created_at FROM users WHERE login = :l LIMIT 1');
    $st->execute([':l' => $login]);
    return $st->fetch() ?: null;
}

/** Общая статистика пользователя. */
function profile_stats(int $userId): array
{
    $st = db()->prepare('SELECT COUNT(*), COALESCE(SUM(is_correct), 0), MIN(created_at) FROM attempts WHERE user_id = :u');
    $st->execute([':u' => $userId]);
    [$attempts, $correct, $first] = $st->fetch(PDO::FETCH_NUM);

    $st = db()->prepare('SELECT COUNT(DISTINCT task_id) FROM attempts WHERE user_id = :u AND is_correct = 1');
    $st->execute([':u' => $userId]);
    $solved = (int) $st->fetchColumn();

    $total = (int) db()->query('SELECT COUNT(*) FROM tasks WHERE expected_query IS NOT NULL OR tests IS NOT NULL')->fetchColumn();

    return [
        'attempts' => (int) $attempts,
        'correct'  => (int) $correct,
        'solved'   => $solved,
        'total'    => $total,
        'points'   => user_points($userId),
        'accept'   => $attempts > 0 ? (int) round(100 * $correct / $attempts) : null,
        'first'    => $first,
    ];
}

/** Сколько отправок было в каждый день начиная с даты $from: ['2026-11-28' => 3, ...]. */
function activity_by_day(int $userId, string $from): array
{
    $st = db()->prepare('SELECT DATE(created_at) AS d, COUNT(*) FROM attempts WHERE user_id = :u AND created_at >= :f GROUP BY DATE(created_at)');
    $st->execute([':u' => $userId, ':f' => $from . ' 00:00:00']);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_NUM) as [$d, $n]) {
        $out[(string) $d] = (int) $n;
    }
    return $out;
}

/** Даты всех дней с активностью (за всё время) — для серий. */
function activity_days(int $userId): array
{
    $st = db()->prepare('SELECT DISTINCT DATE(created_at) FROM attempts WHERE user_id = :u');
    $st->execute([':u' => $userId]);
    return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Серии дней подряд: текущая (если сегодня ещё не занимался — считаем от вчера, серия не обрывается) и рекорд.
 * @return array{current:int, longest:int}
 */
function activity_streaks(array $days, DateTimeImmutable $today): array
{
    $set = array_flip($days);
    $cur = 0;
    $d   = $today;
    if (!isset($set[$d->format('Y-m-d')])) {
        $d = $d->modify('-1 day');
    }
    while (isset($set[$d->format('Y-m-d')])) {
        $cur++;
        $d = $d->modify('-1 day');
    }

    $sorted = $days;
    sort($sorted);
    $longest = 0; $run = 0; $prev = null;
    foreach ($sorted as $s) {
        $dt  = new DateTimeImmutable($s);
        $run = ($prev && $prev->modify('+1 day')->format('Y-m-d') === $s) ? $run + 1 : 1;
        $longest = max($longest, $run);
        $prev = $dt;
    }
    return ['current' => $cur, 'longest' => $longest];
}

/**
 * Сетка графика: недели колонками (понедельник — сверху), последние ~53 недели, заканчивая сегодняшним днём.
 * @return array{weeks:array, months:array, total:int, active:int}
 */
function heatmap_grid(array $byDay, DateTimeImmutable $today, int $weeks = 53): array
{
    $dow    = (int) $today->format('N');                        // 1 = пн … 7 = вс
    $start  = $today->modify('-' . ($dow - 1) . ' days')->modify('-' . ($weeks - 1) . ' weeks');   // понедельник первой колонки
    $grid   = []; $months = []; $total = 0; $active = 0; $lastLabel = -10; $lastMonth = null;

    for ($w = 0; $w < $weeks; $w++) {
        $col = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $start->modify('+' . ($w * 7 + $i) . ' days');
            if ($d > $today) {                                   // будущее — пустая клетка
                $col[] = null;
                continue;
            }
            $key = $d->format('Y-m-d');
            $n   = $byDay[$key] ?? 0;
            $total += $n;
            $active += $n > 0 ? 1 : 0;
            $col[] = ['date' => $d, 'key' => $key, 'n' => $n, 'level' => heat_level($n)];
        }
        $grid[] = $col;

        $m = (int) $start->modify('+' . ($w * 7) . ' days')->format('n');
        if ($m !== $lastMonth && $w - $lastLabel >= 3) {
            $months[$w] = RU_MONTHS_SHORT[$m];
            $lastLabel  = $w;
        }
        $lastMonth = $m;
    }
    return ['weeks' => $grid, 'months' => $months, 'total' => $total, 'active' => $active];
}

function heat_level(int $n): int
{
    return match (true) { $n <= 0 => 0, $n === 1 => 1, $n <= 3 => 2, $n <= 6 => 3, default => 4 };
}

/** Последние события: попытки с названиями заданий. 'first' — первое верное решение (за него дали баллы). */
function recent_events(int $userId, int $limit = 12): array
{
    $st = db()->prepare(
        'SELECT a.id, a.task_id, a.is_correct, a.created_at, t.title, t.track, t.points,
                (a.is_correct = 1 AND a.id = (SELECT MIN(a2.id) FROM attempts a2
                                              WHERE a2.user_id = a.user_id AND a2.task_id = a.task_id AND a2.is_correct = 1)) AS first_solve
           FROM attempts a
           JOIN tasks t ON t.id = a.task_id
          WHERE a.user_id = :u
          ORDER BY a.id DESC
          LIMIT ' . (int) $limit
    );
    $st->execute([':u' => $userId]);
    return $st->fetchAll();
}

/** Решённые задания по сложности: ['easy' => [решено, всего], ...]. */
function solved_by_difficulty(int $userId): array
{
    $out = ['easy' => [0, 0], 'medium' => [0, 0], 'hard' => [0, 0]];
    foreach (tasks_for_user($userId) as $t) {
        if (!$t['ready'] || !isset($out[$t['difficulty']])) { continue; }
        $out[$t['difficulty']][1]++;
        if ($t['solved']) { $out[$t['difficulty']][0]++; }
    }
    return $out;
}

/** Достижения: [код, название, описание, получено?]. */
function profile_badges(array $stats, array $streaks): array
{
    return [
        ['first',   'Первый шаг',   'Решить первое задание',        $stats['solved'] >= 1],
        ['five',    'Разогнался',   'Решить 5 заданий',             $stats['solved'] >= 5],
        ['all',     'Всё решено',   'Решить все доступные задания', $stats['total'] > 0 && $stats['solved'] >= $stats['total']],
        ['streak3', 'Три дня подряд', 'Серия из 3 дней',           $streaks['longest'] >= 3],
        ['streak7', 'Неделя огня',  'Серия из 7 дней',              $streaks['longest'] >= 7],
        ['points',  '100 баллов',   'Набрать 100 баллов',           $stats['points'] >= 100],
    ];
}

/** Цвет аватара по логину: стабильный, из палитры темы. */
function avatar_color_var(string $login): string
{
    $vars = ['--t-brand', '--t-orange', '--t-green', '--t-purple', '--t-aqua', '--t-yellow', '--t-red'];
    return $vars[crc32($login) % count($vars)];
}
