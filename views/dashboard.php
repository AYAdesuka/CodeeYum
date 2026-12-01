<?php
// Список заданий в стиле LeetCode: таблица + боковая панель с прогрессом.
require_once __DIR__ . '/../includes/tasks.php';

$title = 'Задания';
$user  = current_user();

$tracks = ['sql' => 'SQL', 'php' => 'PHP'];
$track  = (string) ($_GET['track'] ?? 'sql');
if (!isset($tracks[$track])) {
    $track = 'sql';
}

$all    = tasks_for_user((int) $user['id']);
$rows   = array_values(array_filter($all, static fn($t) => $t['track'] === $track));
$points = user_points((int) $user['id']);

// прогресс по сложности (только задания, которые уже можно решать)
$diff  = ['easy' => 'Легко', 'medium' => 'Средне', 'hard' => 'Сложно'];
$stat  = array_fill_keys(array_keys($diff), ['done' => 0, 'all' => 0]);
$done  = 0; $total = 0;
foreach ($all as $t) {
    if (!$t['ready']) { continue; }                   // задания «скоро» в прогресс не входят
    $stat[$t['difficulty']]['all']++;
    $total++;
    if ($t['solved']) { $stat[$t['difficulty']]['done']++; $done++; }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="lc-list">
  <div class="lc-list__main">
    <div class="lc-tabs lc-tabs--links">
      <?php foreach ($tracks as $key => $name): ?>
        <a href="?track=<?= e($key) ?>"<?= $key === $track ? ' class="is-active"' : '' ?>><?= e($name) ?></a>
      <?php endforeach; ?>
    </div>

    <table class="lc-problems">
      <thead>
        <tr><th class="c-status">Статус</th><th>Название</th><th class="c-acc">Принято</th><th class="c-diff">Сложность</th><th class="c-pts">Баллы</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $t): ?>
        <?php
          $ready = (bool) $t['ready'];
          $acc   = $t['total_attempts'] > 0 ? round(100 * $t['ok_attempts'] / $t['total_attempts']) . '%' : '—';
        ?>
        <tr<?= $ready ? '' : ' class="is-soon"' ?>>
          <td class="c-status">
            <?php if ($t['solved']): ?><span class="lc-ico lc-ico--ok" title="Решено">✓</span>
            <?php elseif ($t['attempted']): ?><span class="lc-ico lc-ico--try" title="Были попытки">●</span><?php endif; ?>
          </td>
          <td>
            <?php if ($ready): ?>
              <a href="<?= e(BASE_URL) ?>/task.php?id=<?= (int) $t['id'] ?>"><?= (int) $t['id'] ?>. <?= e($t['title']) ?></a>
            <?php else: ?>
              <?= e($t['title']) ?> <span class="lc-chip">скоро</span>
            <?php endif; ?>
          </td>
          <td class="c-acc"><?= $ready ? e($acc) : '' ?></td>
          <td class="c-diff"><span class="lc-diff lc-diff--<?= e($t['difficulty']) ?>"><?= e($diff[$t['difficulty']]) ?></span></td>
          <td class="c-pts"><?= (int) $t['points'] ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="lc-none">Заданий пока нет.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <aside class="lc-side" aria-label="Прогресс">
    <div class="lc-card">
      <div class="lc-user"><span class="gh-avatar" style="<?= e(avatar_style($meU)) ?>" aria-hidden="true"><?= avatar_inner($meU) ?></span> <a href="<?= e(BASE_URL) ?>/profile.php"><?= e($user['login']) ?></a></div>
      <div class="lc-big"><?= $done ?><small> / <?= $total ?></small></div>
      <div class="lc-sub">решено · <?= $points ?> баллов</div>
      <?php foreach ($diff as $k => $name): ?>
        <div class="lc-row">
          <span class="lc-diff lc-diff--<?= e($k) ?>"><?= e($name) ?></span>
          <span><?= $stat[$k]['done'] ?> / <?= $stat[$k]['all'] ?></span>
        </div>
        <div class="lc-bar-track"><i class="lc-diff-bg--<?= e($k) ?>" style="width: <?= $stat[$k]['all'] ? round(100 * $stat[$k]['done'] / $stat[$k]['all']) : 0 ?>%"></i></div>
      <?php endforeach; ?>
    </div>
  </aside>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
