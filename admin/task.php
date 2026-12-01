<?php
// Админка: создание и правка задания (admin/task.php — новое, admin/task.php?id=N — правка).
require __DIR__ . '/../includes/admin.php';
require __DIR__ . '/../includes/tasks.php';
require_admin();

$id   = (int) ($_GET['id'] ?? 0);
$task = $id > 0 ? find_task($id) : null;
if ($id > 0 && !$task) {
    http_response_code(404);
    $title = 'Задание не найдено';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="lc-empty"><h1>Задание не найдено</h1><p><a href="' . e(BASE_URL) . '/admin/tasks.php">← К списку</a></p></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// значения формы: из БД (правка), по умолчанию (новое) или из POST (после ошибки / проверки)
$form = $task ?: ['track' => 'sql', 'title' => '', 'difficulty' => 'easy', 'description' => '', 'expected_query' => '',
                  'starter' => "function name(): int\n{\n    // твой код\n}\n", 'tests' => "{\n  \"function\": \"name\",\n  \"cases\": [\n    {\"args\": [], \"expected\": 0}\n  ]\n}",
                  'points' => 10, 'sort_order' => 100];
$form['solution'] = '';
$errors = []; $notes = []; $checked = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $errors[] = 'Сессия устарела — отправь форму ещё раз.';
        $form = array_merge($form, $_POST);
    } else {
        $form = array_merge($form, array_intersect_key($_POST, array_flip(['track', 'title', 'difficulty', 'description', 'expected_query', 'starter', 'tests', 'points', 'sort_order', 'solution'])));
        $v = admin_validate_task($_POST);
        $errors = $v['errors']; $notes = $v['notes'];
        $checked = true;

        if (!$errors && ($_POST['action'] ?? '') === 'save') {
            $c = $v['clean'];
            $params = [':tr' => $c['track'], ':ti' => $c['title'], ':df' => $c['difficulty'], ':ds' => $c['description'],
                       ':eq' => $c['expected_query'], ':st' => $c['starter'], ':te' => $c['tests'], ':pt' => $c['points'], ':so' => $c['sort_order']];
            if ($task) {
                $params[':id'] = $id;
                db()->prepare('UPDATE tasks SET track=:tr, title=:ti, difficulty=:df, description=:ds, expected_query=:eq, starter=:st, tests=:te, points=:pt, sort_order=:so WHERE id=:id')->execute($params);
                flash('ok', 'Задание «' . $c['title'] . '» сохранено.');
            } else {
                db()->prepare('INSERT INTO tasks (track, title, difficulty, description, expected_query, starter, tests, points, sort_order) VALUES (:tr,:ti,:df,:ds,:eq,:st,:te,:pt,:so)')->execute($params);
                flash('ok', 'Задание «' . $c['title'] . '» создано.');
            }
            redirect('/admin/tasks.php');
        }
    }
}

$title   = $task ? 'Правка: ' . $task['title'] : 'Новое задание';
$css     = ['profile.css', 'admin.css'];
$scripts = ['admin.js'];
require __DIR__ . '/../includes/header.php';
$val = static fn(string $k): string => e((string) ($form[$k] ?? ''));
?>
<div class="ad">
  <div class="st-head">
    <h1 class="st-title"><?= $task ? 'Правка задания №' . (int) $task['id'] : 'Новое задание' ?></h1>
    <a class="pf-muted" href="<?= e(BASE_URL) ?>/admin/tasks.php">← К списку</a>
  </div>

  <?php foreach ($errors as $m): ?><div class="st-msg st-msg--bad" role="alert"><?= e($m) ?></div><?php endforeach; ?>
  <?php if ($checked && !$errors): ?>
    <?php foreach ($notes as $m): ?><div class="st-msg st-msg--ok" role="status"><?= e($m) ?></div><?php endforeach; ?>
    <?php if (($_POST['action'] ?? '') === 'check'): ?><div class="st-msg st-msg--ok" role="status">Проверка пройдена. Можно сохранять.</div><?php endif; ?>
  <?php endif; ?>

  <form class="pf-card st-card ad-form" method="post" action="" id="task-edit">
    <?= csrf_field() ?>

    <div class="ad-grid">
      <label>Ветка
        <select class="st-input" name="track" id="track">
          <option value="sql" <?= ($form['track'] ?? '') === 'sql' ? 'selected' : '' ?>>SQL</option>
          <option value="php" <?= ($form['track'] ?? '') === 'php' ? 'selected' : '' ?>>PHP</option>
        </select>
      </label>
      <label>Сложность
        <select class="st-input" name="difficulty">
          <?php foreach (TASK_DIFFS as $k => $name): ?><option value="<?= e($k) ?>" <?= ($form['difficulty'] ?? '') === $k ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Баллы<input class="st-input" type="number" name="points" min="1" max="1000" value="<?= $val('points') ?>"></label>
      <label>Порядок в списке<input class="st-input" type="number" name="sort_order" min="0" value="<?= $val('sort_order') ?>"></label>
    </div>

    <label class="ad-field">Название<input class="st-input" name="title" maxlength="120" value="<?= $val('title') ?>" placeholder="Например: JOIN и GROUP BY"></label>
    <label class="ad-field">Описание
      <textarea class="st-input st-textarea" name="description" rows="4" maxlength="2000" placeholder="Что нужно сделать. Для PHP — сигнатура функции и пример."><?= $val('description') ?></textarea>
    </label>

    <div class="ad-block" id="block-sql">
      <label class="ad-field">Эталонный запрос (результат ученика сравнивается с его результатом)
        <textarea class="st-input st-textarea ad-code" name="expected_query" rows="5" spellcheck="false" placeholder="SELECT ..."><?= $val('expected_query') ?></textarea>
      </label>
      <p class="pf-muted">Запрос выполняется в песочнице при сохранении. Порядок строк важен, только если в эталоне есть <code>ORDER BY</code>.</p>
    </div>

    <div class="ad-block" id="block-php">
      <label class="ad-field">Заготовка кода в редакторе
        <textarea class="st-input st-textarea ad-code" name="starter" rows="5" spellcheck="false"><?= $val('starter') ?></textarea>
      </label>
      <label class="ad-field">Тесты (JSON): <code>{"function": "имя", "cases": [{"args": [...], "expected": ...}]}</code>
        <textarea class="st-input st-textarea ad-code" name="tests" rows="9" spellcheck="false"><?= $val('tests') ?></textarea>
      </label>
      <label class="ad-field">Эталонное решение (не сохраняется; нужно, чтобы убедиться, что тесты проходимы)
        <textarea class="st-input st-textarea ad-code" name="solution" rows="5" spellcheck="false" placeholder="function name(...) { ... }"><?= $val('solution') ?></textarea>
      </label>
      <p class="pf-muted">Первые два теста показываются ученику как примеры, кнопка «Запустить» гоняет только их.</p>
    </div>

    <div class="st-actions">
      <button class="lc-btn" type="submit" name="action" value="check">Проверить</button>
      <button class="lc-btn lc-btn--primary" type="submit" name="action" value="save">Сохранить</button>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
