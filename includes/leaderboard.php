<?php
// includes/leaderboard.php — рейтинг учеников по баллам.
// Балл засчитывается один раз за задание: в момент ПЕРВОГО верного решения (как и в профиле).
declare(strict_types=1);

require_once __DIR__ . '/users.php';

/**
 * Строки рейтинга, отсортированные по баллам. $since — учитывать только решения, впервые принятые с этой даты (null — за всё время).
 * Возвращает [['id','login','avatar','pts','solved','last','place'], ...]; место делится при равенстве (1, 1, 3).
 */
function leaderboard_rows(?string $since): array
{
    $first = 'SELECT user_id, task_id, MIN(created_at) AS first_at FROM attempts WHERE is_correct = 1 GROUP BY user_id, task_id'
           . ($since !== null ? ' HAVING MIN(created_at) >= :since' : '');
    $sql = static fn(string $cols) =>
        "SELECT u.id, u.login, $cols COALESCE(SUM(t.points), 0) AS pts, COUNT(t.id) AS solved, MAX(f.first_at) AS last
           FROM users u
           LEFT JOIN ($first) f ON f.user_id = u.id
           LEFT JOIN tasks t ON t.id = f.task_id
          GROUP BY u.id, u.login" . ($cols !== '' ? ', u.avatar' : '') . "
          ORDER BY pts DESC, solved DESC, last ASC, u.login ASC";
    $params = $since !== null ? [':since' => $since . ' 00:00:00'] : [];

    try {
        $st = db()->prepare($sql('u.avatar,'));
        $st->execute($params);
    } catch (PDOException) {                       // колонки avatar ещё нет — рейтинг без аватарок
        $st = db()->prepare($sql(''));
        $st->execute($params);
    }
    $rows = $st->fetchAll();

    $place = 0; $prev = null;
    foreach ($rows as $i => &$r) {
        $r['pts'] = (int) $r['pts'];
        $r['solved'] = (int) $r['solved'];
        $key = $r['pts'] . ':' . $r['solved'];
        if ($key !== $prev) { $place = $i + 1; $prev = $key; }
        $r['place'] = $place;
        $r['avatar'] = $r['avatar'] ?? null;
    }
    return $rows;
}
