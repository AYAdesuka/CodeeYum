<?php
// Страница задачи: слева условие, справа редактор и результат (как в LeetCode). Работает для SQL и PHP.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';
require __DIR__ . '/includes/tasks.php';
require __DIR__ . '/includes/sandbox.php';
require __DIR__ . '/includes/phprunner.php';

if (!is_logged_in()) {
    redirect('/login.php');
}
$user = current_user();
$id   = (int) ($_GET['id'] ?? 0);
$task = $id > 0 ? find_task($id) : null;

if (!$task || !task_ready($task)) {
    http_response_code(404);
    $title = 'Задание не найдено';
    require __DIR__ . '/includes/header.php';
    echo '<div class="lc-empty"><h1>Задание не найдено</h1><p><a href="' . e(BASE_URL) . '/">← К списку заданий</a></p></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$isPhp = $task['track'] === 'php';
$spec  = $isPhp ? json_decode((string) $task['tests'], true) : null;   // ['function' => ..., 'cases' => [...]]

// ---------- POST: «Запустить» (примеры) или «Отправить» (проверка и запись попытки) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash('error', 'Сессия устарела, отправь ещё раз.');
        redirect('/task.php?id=' . $id);
    }
    $maxLen = $isPhp ? PHPRUN_MAX_LEN : SANDBOX_MAX_LEN;
    $query  = mb_substr((string) ($_POST['query'] ?? ''), 0, $maxLen);
    $submit = ($_POST['action'] ?? '') === 'submit';

    if ($isPhp) {
        // «Запустить» гоняет только первые два теста (они же — примеры в условии), «Отправить» — все.
        $cases = $submit ? $spec['cases'] : array_slice($spec['cases'], 0, 2);
        $run   = phprun($query, (string) $spec['function'], $cases);
        $pass  = $run['ok'] && !in_array(false, array_column($run['cases'], 'pass'), true);
        $result = ['kind' => $submit ? 'submit' : 'run', 'php' => true, 'ok' => $run['ok'], 'error' => $run['error'],
                   'cases' => $run['cases'], 'correct' => $pass, 'total' => count($spec['cases'])];
        if ($submit) {
            $was = task_solved((int) $user['id'], $id);
            record_attempt((int) $user['id'], $id, $query, $pass);
            $result['earned'] = ($pass && !$was) ? (int) $task['points'] : 0;
        }
    } elseif ($submit) {
        $check  = sandbox_check($query, (string) $task['expected_query']);
        $was    = task_solved((int) $user['id'], $id);
        record_attempt((int) $user['id'], $id, $query, $check['correct']);
        $result = $check['result'] + [
            'kind'    => 'submit',
            'correct' => $check['correct'],
            'reason'  => $check['reason'],
            'earned'  => ($check['correct'] && !$was) ? (int) $task['points'] : 0,
        ];
    } else {
        $result = sandbox_run($query) + ['kind' => 'run'];
        $result['error'] ??= null;
    }
    $result['query'] = $query;
    flash('task_result', json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR));
    redirect('/task.php?id=' . $id);     // Post/Redirect/Get: F5 не отправит форму повторно
}

// ---------- GET ----------
$result = null;
if (($raw = flash('task_result')) !== null) {
    $result = json_decode($raw, true);
}
$code   = $result['query'] ?? last_query((int) $user['id'], $id) ?? ($isPhp ? (string) ($task['starter'] ?? '') : '');
$solved = task_solved((int) $user['id'], $id);
[$prev, $next] = task_neighbors($task);
$diff   = ['easy' => 'Легко', 'medium' => 'Средне', 'hard' => 'Сложно'];
$j      = static fn($v): string => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: 'null';

$title = $task['title'];
$wide  = true;
$bodyClass = 'is-app';
$scripts   = ['confetti.js', 'task.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="lc">
  <section class="lc-pane lc-desc" aria-label="Условие">
    <div class="lc-tabs"><span class="is-active">Описание</span></div>
    <div class="lc-body">
      <h1 class="lc-title"><?= (int) $task['id'] ?>. <?= e($task['title']) ?></h1>
      <div class="lc-meta">
        <span class="lc-diff lc-diff--<?= e($task['difficulty']) ?>"><?= e($diff[$task['difficulty']]) ?></span>
        <span class="lc-chip"><?= (int) $task['points'] ?> баллов</span>
        <?php if ($solved): ?><span class="lc-chip lc-chip--ok">✓ Решено</span><?php endif; ?>
      </div>

      <p class="lc-text"><?= nl2br(e($task['description'])) ?></p>

      <?php if ($isPhp): ?>
        <h2 class="lc-h">Примеры</h2>
        <?php foreach (array_slice($spec['cases'], 0, 2) as $c): ?>
          <div class="lc-schema"><?= e($spec['function']) ?>(<?= e(implode(', ', array_map($j, $c['args']))) ?>) → <b><?= e($j($c['expected'])) ?></b></div>
        <?php endforeach; ?>
        <p class="lc-hint">Пиши только функцию, без <code>&lt;?php</code>. «Запустить» проверяет примеры, «Отправить» — все тесты. Код выполняется в изолированном процессе с лимитом времени.</p>
      <?php else: ?>
        <h2 class="lc-h">Таблицы</h2>
        <?php foreach (sandbox_schema() as $table => $cols): ?>
          <div class="lc-schema">
            <b><?= e($table) ?></b>
            <ul><?php foreach ($cols as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endforeach; ?>
        <p class="lc-hint">Разрешён один запрос <code>SELECT</code>. Порядок строк важен, только если в задании просят сортировку.</p>
      <?php endif; ?>

      <div class="lc-nav">
        <?php if ($prev): ?><a href="<?= e(BASE_URL) ?>/task.php?id=<?= $prev ?>">← Назад</a><?php else: ?><span></span><?php endif; ?>
        <a href="<?= e(BASE_URL) ?>/?track=<?= e($task['track']) ?>">Все задания</a>
        <?php if ($next): ?><a href="<?= e(BASE_URL) ?>/task.php?id=<?= $next ?>">Дальше →</a><?php else: ?><span></span><?php endif; ?>
      </div>
    </div>
  </section>

  <section class="lc-pane lc-work" aria-label="Решение">
    <form method="post" action="<?= e(BASE_URL) ?>/task.php?id=<?= $id ?>" class="lc-form" id="task-form">
      <?= csrf_field() ?>
      <div class="lc-tabs"><span class="is-active"><?= $isPhp ? 'PHP' : 'SQL' ?></span></div>
      <textarea name="query" id="code" class="lc-code" spellcheck="false" autocomplete="off"
                autocapitalize="off" placeholder="<?= $isPhp ? 'function ...' : 'SELECT ...' ?>" aria-label="Твой код"><?= e($code) ?></textarea>
      <div class="lc-bar">
        <span class="lc-keys">Ctrl+Enter — запустить</span>
        <button type="submit" name="action" value="run" class="lc-btn">Запустить</button>
        <button type="submit" name="action" value="submit" class="lc-btn lc-btn--primary">Отправить</button>
      </div>
    </form>

    <div class="lc-result" aria-live="polite">
      <?php if ($err = flash('error')): ?>
        <div class="lc-status lc-status--bad"><?= e($err) ?></div>
      <?php endif; ?>

      <?php if ($result && !empty($result['php'])): ?>
        <?php
          $cases  = $result['cases'] ?? [];
          $passed = count(array_filter($cases, static fn($c) => !empty($c['pass'])));
          $kind   = $result['kind'] ?? 'run';
        ?>
        <?php if (!empty($result['error'])): ?>
          <div class="lc-status lc-status--bad">Ошибка: <?= e((string) $result['error']) ?></div>
        <?php elseif ($kind === 'submit' && !empty($result['correct'])): ?>
          <div class="lc-status lc-status--ok" data-celebrate="<?= !empty($result['earned']) ? 'big' : 'small' ?>">
            Верно! Пройдено тестов: <?= $passed ?> из <?= count($cases) ?>.
            <?= !empty($result['earned']) ? '+' . (int) $result['earned'] . ' баллов' : 'Это задание уже было засчитано раньше.' ?>
            <?php if ($next): ?><a href="<?= e(BASE_URL) ?>/task.php?id=<?= $next ?>">Следующее →</a><?php endif; ?>
          </div>
        <?php elseif ($kind === 'submit'): ?>
          <div class="lc-status lc-status--bad">Неверно. Пройдено тестов: <?= $passed ?> из <?= count($cases) ?>.</div>
        <?php else: ?>
          <div class="lc-status">Примеры: пройдено <?= $passed ?> из <?= count($cases) ?></div>
        <?php endif; ?>

        <?php if (empty($result['error']) && $cases): ?>
          <div class="lc-tablewrap">
            <table class="lc-table">
              <thead><tr><th></th><th>Вызов</th><th>Ожидалось</th><th>Получено</th></tr></thead>
              <tbody>
              <?php foreach ($cases as $c): ?>
                <tr>
                  <td class="<?= !empty($c['pass']) ? 'lc-pass' : 'lc-fail' ?>"><?= !empty($c['pass']) ? '✓' : '✗' ?></td>
                  <td><?= e($spec['function']) ?>(<?= e(implode(', ', array_map($j, $c['args']))) ?>)</td>
                  <td><?= e($j($c['expected'])) ?></td>
                  <td><?= !empty($c['error']) ? '<span class="lc-fail">' . e((string) $c['error']) . '</span>' : e($j($c['actual'])) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      <?php elseif ($result): ?>
        <?php if (($result['kind'] ?? '') === 'submit' && !empty($result['correct'])): ?>
          <div class="lc-status lc-status--ok" data-celebrate="<?= !empty($result['earned']) ? 'big' : 'small' ?>">
            Верно!
            <?= !empty($result['earned']) ? '+' . (int) $result['earned'] . ' баллов' : 'Это задание уже было засчитано раньше.' ?>
            <?php if ($next): ?><a href="<?= e(BASE_URL) ?>/task.php?id=<?= $next ?>">Следующее →</a><?php endif; ?>
          </div>
        <?php elseif (($result['kind'] ?? '') === 'submit'): ?>
          <div class="lc-status lc-status--bad">Неверно. <?= e((string) ($result['reason'] ?? '')) ?></div>
        <?php elseif (!empty($result['error'])): ?>
          <div class="lc-status lc-status--bad">Ошибка: <?= e((string) $result['error']) ?></div>
        <?php else: ?>
          <div class="lc-status">Результат запроса · строк: <?= count($result['rows'] ?? []) ?><?= !empty($result['truncated']) ? '+' : '' ?></div>
        <?php endif; ?>

        <?php if (!empty($result['ok'])): ?>
          <div class="lc-tablewrap">
            <table class="lc-table">
              <thead><tr><?php foreach ($result['cols'] as $c): ?><th><?= e((string) $c) ?></th><?php endforeach; ?></tr></thead>
              <tbody>
              <?php foreach ($result['rows'] as $row): ?>
                <tr><?php foreach ($row as $cell): ?><td><?= $cell === null ? '<i>NULL</i>' : e((string) $cell) ?></td><?php endforeach; ?></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if (!empty($result['truncated'])): ?><p class="lc-hint">Показаны первые <?= SANDBOX_MAX_ROWS ?> строк.</p><?php endif; ?>
        <?php endif; ?>
      <?php else: ?>
        <div class="lc-status lc-status--idle">Нажми «Запустить», чтобы увидеть результат, или «Отправить», чтобы проверить решение.</div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
  (function () {
    var ta = document.getElementById('code'), form = document.getElementById('task-form');
    ta.addEventListener('keydown', function (e) {
      if (e.key === 'Tab' && !e.shiftKey) {                       // Tab вставляет отступ, а не уходит из поля
        e.preventDefault();
        var s = ta.selectionStart;
        ta.setRangeText('  ', s, ta.selectionEnd, 'end');
      }
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {        // Ctrl+Enter = Запустить
        e.preventDefault();
        var run = form.querySelector('button[value="run"]');
        form.requestSubmit ? form.requestSubmit(run) : run.click();
      }
    });
  })();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
