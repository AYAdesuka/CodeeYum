<?php
// includes/phprunner.php — запуск PHP-решений пользователя в отдельном ограниченном процессе.
//
// Как это работает: решение — это функция. Код пользователя сохраняется во временную папку, туда же кладётся
// runner.php, и запускается ОТДЕЛЬНЫЙ процесс php (CLI) без php.ini (-n) и с жёсткими настройками:
//   • open_basedir = временная папка (нельзя читать/писать чужие файлы),
//   • disable_functions: exec/system/popen/proc_open/mail/... (нельзя запускать программы),
//   • allow_url_fopen = 0 (нет сетевых запросов), расширения БД не загружены (-n),
//   • memory_limit и ограничение по времени (процесс убивается по таймауту).
// ВАЖНО: это защита для учебного проекта на localhost. Если откроешь сайт в интернет — запускай решения
// в Docker/отдельном контейнере: средствами одного PHP полную изоляцию гарантировать нельзя.
declare(strict_types=1);

const PHPRUN_TIMEOUT  = 3;      // секунд
const PHPRUN_MAX_LEN  = 5000;   // символов кода
const PHPRUN_DISABLED = 'exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,mail,dl,putenv,'
    . 'symlink,link,curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,stream_socket_server,'
    . 'ini_set,ini_alter,set_time_limit,error_log,syslog,posix_kill,highlight_file,show_source,phpinfo';

/** Путь к php CLI. Можно задать вручную через переменную окружения CODEEYUM_PHP_CLI. */
function php_cli_path(): string
{
    if (($env = getenv('CODEEYUM_PHP_CLI')) !== false && $env !== '') {
        return $env;
    }
    if (PHP_BINARY !== '' && preg_match('~[\\\\/]php(\.exe)?$~i', PHP_BINARY)) {
        return PHP_BINARY;
    }
    // под Apache PHP_BINARY указывает на httpd.exe; в XAMPP php.exe лежит рядом с папкой ext
    $ext = (string) ini_get('extension_dir');
    if ($ext !== '') {
        $cand = dirname($ext) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'bin' . DIRECTORY_SEPARATOR . 'php');
        if (is_file($cand)) {
            return $cand;
        }
    }
    return 'php';
}

/** Сравнение результата с ожидаемым: числа сравниваются как числа (6 == 6.0), остальное строго. */
function php_equal(mixed $a, mixed $b): bool
{
    if ((is_int($a) || is_float($a)) && (is_int($b) || is_float($b))) {
        return $a == $b;
    }
    if (is_array($a) && is_array($b)) {
        if (array_keys($a) !== array_keys($b)) {
            return false;
        }
        foreach ($a as $k => $v) {
            if (!php_equal($v, $b[$k])) {
                return false;
            }
        }
        return true;
    }
    return $a === $b;
}

function phprun_cleanup(string $dir): void
{
    foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($dir);
}

/**
 * Запускает функцию пользователя на тестах.
 * @param array $cases  [['args'=>[...], 'expected'=>...], ...]
 * @return array{ok:bool, error:?string, cases:array}  cases[i] = args, expected, actual, pass, error
 */
function phprun(string $code, string $function, array $cases): array
{
    $res = ['ok' => false, 'error' => null, 'cases' => []];

    $code = trim($code);
    $code = preg_replace('/^<\?php\s*/i', '', $code);            // открывающий тег можно не писать
    $code = preg_replace('/\?>\s*$/', '', $code);
    if ($code === '') {
        $res['error'] = 'Код пустой.';
        return $res;
    }
    if (mb_strlen($code) > PHPRUN_MAX_LEN) {
        $res['error'] = 'Код слишком длинный.';
        return $res;
    }
    if (preg_match('/\bnamespace\b/i', $code)) {
        $res['error'] = 'namespace в заданиях не нужен — убери его.';
        return $res;
    }

    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cy_' . bin2hex(random_bytes(8));
    if (!@mkdir($dir, 0700) && !is_dir($dir)) {
        $res['error'] = 'Не удалось создать временную папку для запуска.';
        return $res;
    }

    try {
        file_put_contents($dir . '/user.php', "<?php\n" . $code . "\n");
        file_put_contents($dir . '/cases.json', json_encode(['fn' => $function, 'cases' => $cases], JSON_UNESCAPED_UNICODE));
        file_put_contents($dir . '/runner.php', <<<'RUNNER'
<?php
// Запускается в изолированном процессе. Читает cases.json, подключает user.php и вызывает функцию на каждом тесте.
set_error_handler(static function (int $no, string $msg): bool {
    throw new ErrorException($msg, 0, $no);
});
$dir   = __DIR__;
$input = json_decode(file_get_contents($dir . '/cases.json'), true);
$fn    = $input['fn'];
$out   = ['results' => [], 'fatal' => null];

ob_start();
try {
    require $dir . '/user.php';
    if (!function_exists($fn)) {
        $out['fatal'] = "Не найдена функция {$fn}(). Назови её именно так.";
    } else {
        foreach ($input['cases'] as $case) {
            try {
                $out['results'][] = ['ok' => true, 'actual' => $fn(...$case['args'])];
            } catch (Throwable $e) {
                $out['results'][] = ['ok' => false, 'error' => get_class($e) . ': ' . $e->getMessage()];
            }
        }
    }
} catch (Throwable $e) {
    $out['fatal'] = get_class($e) . ': ' . $e->getMessage();
}
ob_end_clean();
file_put_contents($dir . '/results.json', json_encode($out, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
RUNNER);

        $cmd = [
            php_cli_path(), '-n',
            '-d', 'display_errors=1', '-d', 'html_errors=0', '-d', 'log_errors=0',
            '-d', 'memory_limit=32M', '-d', 'max_execution_time=' . PHPRUN_TIMEOUT,
            '-d', 'open_basedir=' . $dir,
            '-d', 'disable_functions=' . PHPRUN_DISABLED,
            '-d', 'allow_url_fopen=0', '-d', 'allow_url_include=0',
            $dir . DIRECTORY_SEPARATOR . 'runner.php',
        ];
        // stdout/stderr пишем в файлы: на Windows через stream_select каналы proc_open не читаются
        $proc = @proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['file', $dir . '/stdout.txt', 'w'],
            2 => ['file', $dir . '/stdout.txt', 'a'],
        ], $pipes, $dir);
        if (!is_resource($proc)) {
            $res['error'] = 'Не удалось запустить PHP для проверки. Укажи путь к php.exe в переменной CODEEYUM_PHP_CLI.';
            return $res;
        }
        fclose($pipes[0]);

        $deadline = microtime(true) + PHPRUN_TIMEOUT + 1;
        $timedOut = false;
        while (true) {
            $st = proc_get_status($proc);
            if (!$st['running']) {
                break;
            }
            if (microtime(true) > $deadline) {
                $timedOut = true;
                proc_terminate($proc, 9);
                break;
            }
            usleep(20000);
        }
        proc_close($proc);

        if ($timedOut) {
            $res['error'] = 'Превышено время выполнения (' . PHPRUN_TIMEOUT . ' с). Нет ли бесконечного цикла?';
            return $res;
        }

        $raw = @file_get_contents($dir . '/results.json');
        $out = $raw !== false ? json_decode($raw, true) : null;
        if (!is_array($out)) {
            // процесс упал до записи результата: Fatal error, нехватка памяти и т.п.
            $text = trim((string) @file_get_contents($dir . '/stdout.txt'));
            $text = str_replace([$dir . DIRECTORY_SEPARATOR, $dir . '/', $dir], '', $text);
            $res['error'] = $text !== '' ? mb_substr($text, 0, 400) : 'Программа завершилась с ошибкой.';
            return $res;
        }
        if (!empty($out['fatal'])) {
            $res['error'] = (string) $out['fatal'];
            return $res;
        }

        foreach ($cases as $i => $case) {
            $r    = $out['results'][$i] ?? ['ok' => false, 'error' => 'нет результата'];
            $item = ['args' => $case['args'], 'expected' => $case['expected'], 'actual' => null, 'pass' => false, 'error' => null];
            if (!empty($r['ok'])) {
                $item['actual'] = $r['actual'] ?? null;
                $item['pass']   = php_equal($item['actual'], $case['expected']);
            } else {
                $item['error'] = (string) ($r['error'] ?? 'ошибка');
            }
            $res['cases'][] = $item;
        }
        $res['ok'] = true;
        return $res;
    } finally {
        phprun_cleanup($dir);
    }
}
