<?php
// Рейтинг учеников: за всё время или за последние 30 дней.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';
require __DIR__ . '/includes/avatar.php';
require __DIR__ . '/includes/profile.php';
require __DIR__ . '/includes/leaderboard.php';

if (!is_logged_in()) {
    redirect('/login.php');
}
$me     = current_user();
$period = ($_GET['p'] ?? 'all') === 'month' ? 'month' : 'all';
$today  = db_today();
$rows   = leaderboard_rows($period === 'month' ? $today->modify('-29 days')->format('Y-m-d') : null);

$limit  = 50;
$active = array_values(array_filter($rows, static fn($r) => $r['solved'] > 0));      // в таблице — те, у кого есть решения
$top    = array_slice($active, 0, $limit);
$mine   = null;
foreach ($rows as $r) { if ((int) $r['id'] === (int) $me['id']) { $mine = $r; break; } }
$mineInTop = $mine && $mine['solved'] > 0 && $mine['place'] <= ($top ? end($top)['place'] : 0) && in_array($mine['id'], array_column($top, 'id'), false);

$podium = array_slice($top, 0, 3);
$title  = 'Рейтинг';
$css    = ['profile.css', 'leaderboard.css'];
require __DIR__ . '/includes/header.php';
$medal = [1 => 'gold', 2 => 'silver', 3 => 'bronze'];
$ava = static fn(array $r, string $cls = 'lb-ava') => '<span class="av ' . $cls . '" style="' . e(avatar_style($r)) . '">' . avatar_inner($r) . '</span>';
?>
<div class="lb">
  <div class="st-head">
    <h1 class="st-title">Рейтинг</h1>
    <div class="lc-tabs lc-tabs--links lb-tabs">
      <a href="?p=all"<?= $period === 'all' ? ' class="is-active"' : '' ?>>За всё время</a>
      <a href="?p=month"<?= $period === 'month' ? ' class="is-active"' : '' ?>>За 30 дней</a>
    </div>
  </div>

  <?php if (!$top): ?>
    <div class="pf-card lb-empty">
      <p>Пока здесь никого нет<?= $period === 'month' ? ' за последние 30 дней' : '' ?>. <a href="<?= e(BASE_URL) ?>/">Реши задание</a> — и ты будешь первым.</p>
    </div>
  <?php else: ?>

    <?php if (count($podium) >= 1): ?>
      <div class="lb-podium">
        <?php foreach ($podium as $i => $r): ?>
          <a class="pf-card lb-pod lb-pod--<?= $medal[$r['place']] ?? 'bronze' ?>" style="--i: <?= $i ?>" href="<?= e(BASE_URL) ?>/profile.php?u=<?= e(rawurlencode($r['login'])) ?>">
            <span class="lb-pod__place"><?= (int) $r['place'] ?></span>
            <?= $ava($r, 'lb-ava lb-ava--big') ?>
            <b class="lb-pod__name"><?= e($r['login']) ?></b>
            <span class="pf-muted"><?= $r['pts'] ?> <?= e(ru_plural($r['pts'], ['балл', 'балла', 'баллов'])) ?> · решено <?= $r['solved'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="pf-card ad-table-card">
      <table class="lc-problems lb-table">
        <thead><tr><th class="lb-c-place">#</th><th>Ученик</th><th class="lb-c-num">Решено</th><th class="lb-c-num">Баллы</th></tr></thead>
        <tbody>
        <?php foreach ($top as $r): $isMe = (int) $r['id'] === (int) $me['id']; ?>
          <tr<?= $isMe ? ' class="is-me"' : '' ?>>
            <td class="lb-c-place"><span class="lb-place<?= isset($medal[$r['place']]) ? ' lb-place--' . $medal[$r['place']] : '' ?>"><?= (int) $r['place'] ?></span></td>
            <td><a class="lb-user" href="<?= e(BASE_URL) ?>/profile.php?u=<?= e(rawurlencode($r['login'])) ?>"><?= $ava($r) ?><span><?= e($r['login']) ?><?= $isMe ? ' <span class="lc-chip">это ты</span>' : '' ?></span></a></td>
            <td class="lb-c-num"><?= $r['solved'] ?></td>
            <td class="lb-c-num"><b><?= $r['pts'] ?></b></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (!$mineInTop && $mine): ?>
      <div class="pf-card lb-mine">
        <?= $ava($mine) ?>
        <span><b>Ты</b> · <?= $mine['solved'] > 0 ? ((int) $mine['place'] . ' место · ' . $mine['pts'] . ' ' . e(ru_plural($mine['pts'], ['балл', 'балла', 'баллов']))) : 'пока без решений' ?></span>
        <a class="pf-muted" href="<?= e(BASE_URL) ?>/">К заданиям →</a>
      </div>
    <?php endif; ?>

    <p class="pf-muted lb-note">Балл начисляется один раз за задание — при первом верном решении. При равенстве выше тот, у кого больше решённых заданий и кто решил раньше.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
