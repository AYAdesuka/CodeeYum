<?php
// Админка: список заданий и удаление.
require __DIR__ . '/../includes/admin.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash('error', 'Сессия устарела, повтори действие.');
        redirect('/admin/tasks.php');
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT COUNT(*) FROM attempts WHERE task_id = :id');
        $st->execute([':id' => $id]);
        if ((int) $st->fetchColumn() > 0) {
            // решения учеников и их баллы нельзя терять: такое задание можно только править
            flash('error', 'У задания есть отправки учеников — удалять нельзя. Отредактируй его вместо этого.');
        } else {
            $del = db()->prepare('DELETE FROM tasks WHERE id = :id');
            $del->execute([':id' => $id]);
            flash($del->rowCount() ? 'ok' : 'error', $del->rowCount() ? 'Задание удалено.' : 'Задание не найдено.');
        }
    }
    redirect('/admin/tasks.php');
}

$tasks = db()->query(
    'SELECT t.id, t.track, t.title, t.difficulty, t.points, t.sort_order,
            (t.expected_query IS NOT NULL OR t.tests IS NOT NULL) AS ready,
            (SELECT COUNT(*) FROM attempts a WHERE a.task_id = t.id) AS n
       FROM tasks t ORDER BY t.track, t.sort_order, t.id'
)->fetchAll();
$ok = flash('ok'); $err = flash('error');

$title = 'Админка — задания';
$css   = ['profile.css', 'admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="ad">
  <div class="st-head">
    <h1 class="st-title">Задания</h1>
    <a class="lc-btn lc-btn--primary ad-btn" href="<?= e(BASE_URL) ?>/admin/task.php">+ Новое задание</a>
  </div>
  <nav class="ad-tabs">
    <a href="<?= e(BASE_URL) ?>/admin/">Сводка</a>
    <a class="is-active" href="<?= e(BASE_URL) ?>/admin/tasks.php">Задания</a>
  </nav>

  <?php if ($ok): ?><div class="st-msg st-msg--ok" role="status"><?= e($ok) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="st-msg st-msg--bad" role="alert"><?= e($err) ?></div><?php endif; ?>

  <div class="pf-card ad-table-card">
    <table class="lc-problems ad-table">
      <thead><tr><th>#</th><th>Ветка</th><th>Название</th><th>Сложность</th><th>Баллы</th><th>Порядок</th><th>Статус</th><th>Отправок</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($tasks as $t): ?>
        <tr>
          <td><?= (int) $t['id'] ?></td>
          <td><span class="lc-chip"><?= e(strtoupper($t['track'])) ?></span></td>
          <td><a href="<?= e(BASE_URL) ?>/admin/task.php?id=<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a></td>
          <td><span class="lc-diff lc-diff--<?= e($t['difficulty']) ?>"><?= e(TASK_DIFFS[$t['difficulty']] ?? $t['difficulty']) ?></span></td>
          <td><?= (int) $t['points'] ?></td>
          <td><?= (int) $t['sort_order'] ?></td>
          <td><?= $t['ready'] ? '<span class="lc-chip lc-chip--ok">готово</span>' : '<span class="lc-chip">скоро</span>' ?></td>
          <td><?= (int) $t['n'] ?></td>
          <td class="ad-actions">
            <a class="lc-btn ad-btn" href="<?= e(BASE_URL) ?>/admin/task.php?id=<?= (int) $t['id'] ?>">Править</a>
            <form method="post" action="<?= e(BASE_URL) ?>/admin/tasks.php" onsubmit="return confirm('Удалить задание «<?= e(addslashes($t['title'])) ?>»?');">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <button class="lc-btn ad-btn ad-btn--danger" type="submit"<?= $t['n'] ? ' disabled title="Есть отправки — удалить нельзя"' : '' ?>>Удалить</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$tasks): ?><tr><td colspan="9" class="lc-none">Заданий пока нет.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
