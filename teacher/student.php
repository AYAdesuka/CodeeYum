<?php
// Решения одного ученика: код, результат, время. Фильтр «только неверные».
require __DIR__ . '/../includes/admin.php';
require __DIR__ . '/../includes/profile.php';
require_teacher();

$st = db()->prepare("SELECT id, login FROM users WHERE id = :id AND role = 'student'");
$st->execute([':id' => (int) ($_GET['id'] ?? 0)]);
$stu = $st->fetch();
if (!$stu) {
    http_response_code(404);
    $title = 'Ученик не найден';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="lc-empty"><h1>Ученик не найден</h1><p><a href="' . e(BASE_URL) . '/teacher/">← К списку</a></p></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$onlyWrong = ($_GET['f'] ?? '') === 'wrong';
$taskId    = (int) ($_GET['task'] ?? 0);
$where = 'a.user_id = :u' . ($onlyWrong ? ' AND a.is_correct = 0' : '') . ($taskId ? ' AND a.task_id = :t' : '');
$params = [':u' => $stu['id']] + ($taskId ? [':t' => $taskId] : []);
$q = db()->prepare("SELECT a.id, a.task_id, a.query, a.is_correct, a.created_at, t.title, t.track
                      FROM attempts a JOIN tasks t ON t.id = a.task_id
                     WHERE $where ORDER BY a.id DESC LIMIT 100");
$q->execute($params);
$rows = $q->fetchAll();

$tasks = db()->prepare('SELECT DISTINCT t.id, t.title FROM attempts a JOIN tasks t ON t.id = a.task_id WHERE a.user_id = :u ORDER BY t.title');
$tasks->execute([':u' => $stu['id']]);
$tasks = $tasks->fetchAll();

$today = db_today();
$title = 'Решения — ' . $stu['login'];
$css   = ['profile.css', 'admin.css', 'leaderboard.css'];
require __DIR__ . '/../includes/header.php';
$base = e(BASE_URL) . '/teacher/student.php?id=' . (int) $stu['id'];
?>
<div class="ad">
  <div class="st-head">
    <h1 class="st-title">Решения: <?= e($stu['login']) ?></h1>
    <a class="pf-muted" href="<?= e(BASE_URL) ?>/teacher/">← Все ученики</a>
  </div>
  <nav class="ad-tabs">
    <a href="<?= $base ?><?= $taskId ? '&amp;task=' . $taskId : '' ?>"<?= !$onlyWrong ? ' class="is-active"' : '' ?>>Все</a>
    <a href="<?= $base ?>&amp;f=wrong<?= $taskId ? '&amp;task=' . $taskId : '' ?>"<?= $onlyWrong ? ' class="is-active"' : '' ?>>Только неверные</a>
    <?php if ($tasks): ?>
    <form method="get" style="margin-left:auto">
      <input type="hidden" name="id" value="<?= (int) $stu['id'] ?>"><?php if ($onlyWrong): ?><input type="hidden" name="f" value="wrong"><?php endif; ?>
      <select name="task" onchange="this.form.submit()" class="ad-select">
        <option value="0">Все задания</option>
        <?php foreach ($tasks as $t): ?><option value="<?= (int) $t['id'] ?>"<?= $taskId === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['title']) ?></option><?php endforeach; ?>
      </select>
    </form>
    <?php endif; ?>
  </nav>

  <?php if (!$rows): ?>
    <div class="pf-card lb-empty"><p>Отправок нет.</p></div>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <div class="pf-card tc-attempt">
      <div class="tc-head">
        <span class="lc-chip"><?= e(strtoupper($r['track'])) ?></span>
        <a href="<?= e(BASE_URL) ?>/task.php?id=<?= (int) $r['task_id'] ?>"><b><?= e($r['title']) ?></b></a>
        <span class="lc-chip <?= $r['is_correct'] ? 'lc-chip--ok' : 'tc-bad' ?>"><?= $r['is_correct'] ? 'верно' : 'неверно' ?></span>
        <span class="pf-muted tc-time"><?= e(ru_date(new DateTimeImmutable($r['created_at']))) ?> · <?= e(ru_ago(new DateTimeImmutable($r['created_at']), $today)) ?></span>
      </div>
      <pre class="tc-code"><code><?= e($r['query']) ?></code></pre>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
