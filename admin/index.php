<?php
// Админка: сводка. Доступ только для role = 'admin'.
require __DIR__ . '/../includes/admin.php';
require_admin();

$one = static fn(string $sql) => (int) db()->query($sql)->fetchColumn();
$counts = [
    'Ученики'          => $one('SELECT COUNT(*) FROM users'),
    'Задания'          => $one('SELECT COUNT(*) FROM tasks'),
    'Готовые задания'  => $one('SELECT COUNT(*) FROM tasks WHERE expected_query IS NOT NULL OR tests IS NOT NULL'),
    'Отправок'         => $one('SELECT COUNT(*) FROM attempts'),
    'Верных'           => $one('SELECT COUNT(*) FROM attempts WHERE is_correct = 1'),
];
$users    = db()->query('SELECT login, created_at FROM users ORDER BY id DESC LIMIT 8')->fetchAll();
$attempts = db()->query(
    'SELECT a.is_correct, a.created_at, u.login, t.title
       FROM attempts a JOIN users u ON u.id = a.user_id JOIN tasks t ON t.id = a.task_id
      ORDER BY a.id DESC LIMIT 10'
)->fetchAll();

$title = 'Админка';
$css   = ['profile.css', 'admin.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="ad">
  <div class="st-head">
    <h1 class="st-title">Админка</h1>
    <a class="lc-btn lc-btn--primary ad-btn" href="<?= e(BASE_URL) ?>/admin/task.php">+ Новое задание</a>
  </div>

  <nav class="ad-tabs">
    <a class="is-active" href="<?= e(BASE_URL) ?>/admin/">Сводка</a>
    <a href="<?= e(BASE_URL) ?>/admin/tasks.php">Задания</a>
  </nav>

  <div class="ad-stats">
    <?php foreach ($counts as $label => $n): ?>
      <div class="pf-card"><b class="ad-num"><?= $n ?></b><span class="pf-muted"><?= e($label) ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="pf-two">
    <section class="pf-card">
      <h2 class="pf-h">Новые ученики</h2>
      <ul class="ad-list">
        <?php foreach ($users as $u): ?>
          <li><a href="<?= e(BASE_URL) ?>/profile.php?u=<?= e(rawurlencode($u['login'])) ?>"><?= e($u['login']) ?></a><span class="pf-muted"><?= e((string) ($u['created_at'] ?? '')) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="pf-card">
      <h2 class="pf-h">Последние отправки</h2>
      <ul class="ad-list">
        <?php foreach ($attempts as $a): ?>
          <li><span><b class="<?= $a['is_correct'] ? 'lc-pass' : 'lc-fail' ?>"><?= $a['is_correct'] ? '✓' : '✗' ?></b> <?= e($a['login']) ?> · <?= e($a['title']) ?></span><span class="pf-muted"><?= e((string) $a['created_at']) ?></span></li>
        <?php endforeach; ?>
        <?php if (!$attempts): ?><li class="pf-muted">Пока нет отправок.</li><?php endif; ?>
      </ul>
    </section>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
