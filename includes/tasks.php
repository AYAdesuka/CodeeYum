<?php
// includes/tasks.php — выборки по заданиям и баллам.
declare(strict_types=1);

require_once __DIR__ . '/users.php';   // db()

/** Все задания; solved = пользователь уже решил это задание верно. */
function tasks_for_user(int $userId): array
{
    $st = db()->prepare(
        'SELECT t.id, t.track, t.title, t.difficulty, t.points,
                EXISTS (SELECT 1 FROM attempts a
                        WHERE a.user_id = :u AND a.task_id = t.id AND a.is_correct = 1) AS solved,
                EXISTS (SELECT 1 FROM attempts a
                        WHERE a.user_id = :u2 AND a.task_id = t.id) AS attempted,
                (SELECT COUNT(*) FROM attempts a WHERE a.task_id = t.id) AS total_attempts,
                (SELECT COUNT(*) FROM attempts a WHERE a.task_id = t.id AND a.is_correct = 1) AS ok_attempts,
                (t.expected_query IS NOT NULL OR t.tests IS NOT NULL) AS ready
           FROM tasks t
       ORDER BY t.track, t.sort_order, t.id'
    );
    $st->execute([':u' => $userId, ':u2' => $userId]);
    return $st->fetchAll();
}

/** Сумма баллов за решённые задания (каждое считается один раз). */
function user_points(int $userId): int
{
    $st = db()->prepare(
        'SELECT COALESCE(SUM(t.points), 0)
           FROM tasks t
          WHERE EXISTS (SELECT 1 FROM attempts a
                        WHERE a.user_id = :u AND a.task_id = t.id AND a.is_correct = 1)'
    );
    $st->execute([':u' => $userId]);
    return (int) $st->fetchColumn();
}

function find_task(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM tasks WHERE id = :id LIMIT 1');
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

function record_attempt(int $userId, int $taskId, string $query, bool $correct): void
{
    db()->prepare('INSERT INTO attempts (user_id, task_id, query, is_correct) VALUES (:u, :t, :q, :c)')
        ->execute([':u' => $userId, ':t' => $taskId, ':q' => $query, ':c' => $correct ? 1 : 0]);
}

/** Последний запрос пользователя по заданию — чтобы редактор не был пустым при возврате. */
function last_query(int $userId, int $taskId): ?string
{
    $st = db()->prepare('SELECT query FROM attempts WHERE user_id = :u AND task_id = :t ORDER BY id DESC LIMIT 1');
    $st->execute([':u' => $userId, ':t' => $taskId]);
    $q = $st->fetchColumn();
    return $q === false ? null : (string) $q;
}

function task_solved(int $userId, int $taskId): bool
{
    $st = db()->prepare('SELECT 1 FROM attempts WHERE user_id = :u AND task_id = :t AND is_correct = 1 LIMIT 1');
    $st->execute([':u' => $userId, ':t' => $taskId]);
    return (bool) $st->fetchColumn();
}

/** Соседние задания трека для кнопок «назад / дальше». */
function task_neighbors(array $task): array
{
    $st = db()->prepare('SELECT id FROM tasks WHERE track = :tr ORDER BY sort_order, id');
    $st->execute([':tr' => $task['track']]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    $i   = array_search((int) $task['id'], $ids, true);
    return [$ids[$i - 1] ?? null, $ids[$i + 1] ?? null];
}

/** Можно ли решать задание: у SQL есть эталонный запрос, у PHP — тесты. */
function task_ready(array $task): bool
{
    return $task['track'] === 'sql'
        ? !empty($task['expected_query'])
        : !empty($task['tests']) && is_array(json_decode((string) $task['tests'], true));
}
