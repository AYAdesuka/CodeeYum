<?php
// includes/sandbox.php — безопасный запуск SQL пользователя и сравнение с эталоном.
//
// Защита в три слоя:
//   1) отдельная БД codeeyum_sandbox и MySQL-пользователь cy_sandbox ТОЛЬКО с правом SELECT;
//   2) только одна команда SELECT/WITH, опасные функции запрещены, длина ограничена;
//   3) лимит времени на запрос и лимит строк в ответе.
declare(strict_types=1);

const SANDBOX_MAX_ROWS = 200;
const SANDBOX_MAX_LEN  = 2000;

function sandbox_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = getenv('CODEEYUM_SANDBOX_DSN') ?: 'mysql:host=localhost;dbname=codeeyum_sandbox;charset=utf8mb4';
        $pdo = new PDO(
            $dsn,
            getenv('CODEEYUM_SANDBOX_USER') ?: 'cy_sandbox',
            getenv('CODEEYUM_SANDBOX_PASS') ?: 'sandbox_pass',
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
                PDO::ATTR_EMULATE_PREPARES   => false,   // нативные запросы: несколько команд через «;» не пройдут
            ]
        );
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            // Лимит времени: MariaDB (XAMPP) знает max_statement_time, MySQL — max_execution_time (мс).
            foreach (['SET SESSION max_statement_time = 2', 'SET SESSION max_execution_time = 2000'] as $sql) {
                try { $pdo->exec($sql); break; } catch (PDOException) { /* такой переменной нет — пробуем следующую */ }
            }
        }
    }
    return $pdo;
}

/** Схема песочницы — показывается на странице задачи. */
function sandbox_schema(): array
{
    return [
        'customers' => ['id', 'name', 'city'],
        'orders'    => ['id', 'customer_id', 'total', 'created_at'],
    ];
}

/**
 * Выполняет запрос пользователя.
 * @return array{ok:bool, error:?string, cols:string[], rows:array<int,array>, truncated:bool}
 */
function sandbox_run(string $sql): array
{
    $res = ['ok' => false, 'error' => null, 'cols' => [], 'rows' => [], 'truncated' => false];

    $sql = trim($sql);
    $sql = rtrim($sql, "; \t\r\n");              // завершающая «;» — нормально
    if ($sql === '') {
        $res['error'] = 'Запрос пустой.';
        return $res;
    }
    if (mb_strlen($sql) > SANDBOX_MAX_LEN) {
        $res['error'] = 'Запрос слишком длинный.';
        return $res;
    }
    if (str_contains($sql, ';')) {
        $res['error'] = 'Можно выполнить только одну команду за раз.';
        return $res;
    }
    if (!preg_match('/^\s*(select|with)\b/i', $sql)) {
        $res['error'] = 'Разрешены только запросы SELECT.';
        return $res;
    }
    if (preg_match('/\b(into\s+(outfile|dumpfile)|load_file|sleep|benchmark)\b/i', $sql)) {
        $res['error'] = 'Эта конструкция в песочнице запрещена.';
        return $res;
    }

    try {
        $st = sandbox_db()->query($sql);
        for ($i = 0, $n = $st->columnCount(); $i < $n; $i++) {
            $res['cols'][] = (string) ($st->getColumnMeta($i)['name'] ?? ('col' . $i));
        }
        while (($row = $st->fetch()) !== false) {
            if (count($res['rows']) >= SANDBOX_MAX_ROWS) {
                $res['truncated'] = true;
                break;
            }
            $res['rows'][] = $row;
        }
        $res['ok'] = true;
    } catch (PDOException $e) {
        // «SQLSTATE[42S22]: Column not found: 1054 …» → оставляем понятную часть
        $res['error'] = preg_replace('/^SQLSTATE\[[^\]]+\]:\s*/', '', $e->getMessage());
    }
    return $res;
}

/** Приводит значение к строке так, чтобы 1450, "1450" и "1450.00" совпали. */
function sandbox_norm(mixed $v): string
{
    if ($v === null) {
        return 'NULL';
    }
    $s = trim((string) $v);
    return is_numeric($s) ? (string) (0 + $s) : $s;
}

/**
 * Сравнивает результат пользователя с результатом эталонного запроса.
 * Порядок строк важен, только если в эталоне есть ORDER BY.
 * @return array{correct:bool, reason:?string, result:array}
 */
function sandbox_check(string $userSql, string $expectedSql): array
{
    $user = sandbox_run($userSql);
    $out  = ['correct' => false, 'reason' => null, 'result' => $user];
    if (!$user['ok']) {
        $out['reason'] = $user['error'];
        return $out;
    }

    $exp = sandbox_run($expectedSql);
    if (!$exp['ok']) {
        $out['reason'] = 'Ошибка в самом задании — напиши администратору.';
        error_log('CodeeYum: эталонный запрос не выполнился: ' . $exp['error']);
        return $out;
    }

    $uc = array_map('mb_strtolower', $user['cols']);
    $ec = array_map('mb_strtolower', $exp['cols']);
    if ($uc !== $ec) {
        $out['reason'] = 'Не те столбцы. Ожидалось: ' . implode(', ', $exp['cols']) . '.';
        return $out;
    }

    $norm = static fn(array $rows): array => array_map(static fn($r) => array_map('sandbox_norm', $r), $rows);
    $ur = $norm($user['rows']);
    $er = $norm($exp['rows']);

    if (count($ur) !== count($er)) {
        $out['reason'] = 'Не то количество строк: у тебя ' . count($ur) . ', ожидалось ' . count($er) . '.';
        return $out;
    }
    if (!preg_match('/\border\s+by\b/i', $expectedSql)) {
        sort($ur);
        sort($er);
    }
    if ($ur !== $er) {
        $out['reason'] = 'Количество строк совпало, но данные отличаются.';
        return $out;
    }

    $out['correct'] = true;
    return $out;
}
