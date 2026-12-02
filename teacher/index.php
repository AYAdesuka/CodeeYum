<?php
// Кабинет преподавателя: список учеников и их прогресс.
require __DIR__ . '/../includes/admin.php';
require __DIR__ . '/../includes/avatar.php';
require __DIR__ . '/../includes/profile.php';
require_teacher();

$sql = static fn(string $ava) =>
    "SELECT u.id, u.login, $ava
            (SELECT COUNT(*) FROM attempts a WHERE a.user_id = u.id) AS n,
            (SELECT COUNT(DISTINCT a.task_id) FROM attempts a WHERE a.user_id = u.id AND a.is_correct = 1) AS solved,
            (SELECT COUNT(*) FROM attempts a WHERE a.user_id = u.id AND a.is_correct = 0) AS wrong,
            (SELECT MAX(a.created_at) FROM attempts a WHERE a.user_id = u.id) AS last_at
       FROM users u WHERE u.role = 'student' ORDER BY last_at DESC, u.login";
try {
    $students = db()->query($sql('u.avatar,'))->fetchAll();
} catch (PDOException) {
    $students = db()->query($sql(''))->fetchAll();
}
$today = db_today();
$total = (int) db()->query('SELECT COUNT(*) FROM tasks WHERE expected_query IS NOT NULL OR tests IS NOT NULL')->fetchColumn();

$title = 'Проверка решений';
$css   = ['profile.css', 'admin.css', 'leaderboard.css'];
require __DIR__ . '/../includes/header.php';
?>
<div class="ad">
  <div class="st-head"><h1 class="st-title">Проверка решений</h1></div>
  <?php if (!$students): ?>
    <div class="pf-card lb-empty"><p>Учеников пока нет.</p></div>
  <?php else: ?>
  <div class="pf-card ad-table-card">
    <table class="lc-problems ad-table">
      <thead><tr><th>Ученик</th><th>Решено</th><th>Отправок</th><th>Неверных</th><th>Последняя активность</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($students as $s): $s['avatar'] = $s['avatar'] ?? null; ?>
        <tr>
          <td><span class="lb-user"><span class="av lb-ava" style="<?= e(avatar_style($s)) ?>"><?= avatar_inner($s) ?></span><?= e($s['login']) ?></span></td>
          <td><?= (int) $s['solved'] ?> / <?= $total ?></td>
          <td><?= (int) $s['n'] ?></td>
          <td><?= (int) $s['wrong'] ?></td>
          <td class="pf-muted"><?= $s['last_at'] ? e(ru_ago(new DateTimeImmutable($s['last_at']), $today)) : '—' ?></td>
          <td class="ad-actions"><a class="lc-btn ad-btn" href="<?= e(BASE_URL) ?>/teacher/student.php?id=<?= (int) $s['id'] ?>">Решения</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
