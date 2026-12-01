<?php
// Профиль в стиле GitHub: аватар и цифры слева, график активности, достижения и лента справа.
// profile.php — свой профиль, profile.php?u=логин — профиль другого пользователя.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';
require __DIR__ . '/includes/tasks.php';
require __DIR__ . '/includes/profile.php';
require __DIR__ . '/includes/avatar.php';

if (!is_logged_in()) {
    redirect('/login.php');
}
$me     = current_user();
$login  = trim((string) ($_GET['u'] ?? ''));
$target = $login === '' ? find_profile_user((string) $me['login']) : find_profile_user($login);

if (!$target) {
    http_response_code(404);
    $title = 'Пользователь не найден';
    require __DIR__ . '/includes/header.php';
    echo '<div class="lc-empty"><h1>Пользователь не найден</h1><p><a href="' . e(BASE_URL) . '/">← К заданиям</a></p></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$uid   = (int) $target['id'];
$tx    = $target + user_extra($uid);     // + аватар и «о себе»
$isOwn = $uid === (int) $me['id'];
$today = db_today();      // «сегодня» по часам БД (см. includes/profile.php)
$now   = $today;

$stats   = profile_stats($uid);
$days    = activity_days($uid);
$streaks = activity_streaks($days, $today);
$grid    = heatmap_grid(activity_by_day($uid, $today->modify('-53 weeks')->format('Y-m-d')), $today);
$events  = recent_events($uid, 12);
$diff    = solved_by_difficulty($uid);
$badges  = profile_badges($stats, $streaks);
$names   = ['easy' => 'Легко', 'medium' => 'Средне', 'hard' => 'Сложно'];

$since = $target['created_at'] ? ru_date(new DateTimeImmutable((string) $target['created_at'])) : null;
$title = $isOwn ? 'Мой профиль' : $target['login'];
$css   = ['profile.css'];
$scripts = ['profile.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="pf">

  <!-- ===== слева: человек и цифры ===== -->
  <aside class="pf-side">
    <div class="pf-avatar av" style="<?= e(avatar_style($tx)) ?>" aria-hidden="true"><?= avatar_inner($tx) ?></div>
    <h1 class="pf-name"><?= e($target['login']) ?></h1>
    <?php if (!empty($tx['bio'])): ?><p class="pf-bio"><?= e($tx['bio']) ?></p><?php endif; ?>
    <p class="pf-since"><?= $isOwn ? 'Это твой профиль' : 'Профиль ученика' ?><?= $since ? ' · с нами с ' . e($since) : '' ?></p>

    <?php if ($isOwn): ?>
      <a class="pf-btn" href="<?= e(BASE_URL) ?>/settings.php">Редактировать профиль</a>
      <a class="pf-btn pf-btn--ghost" href="<?= e(BASE_URL) ?>/">Перейти к заданиям</a>
    <?php else: ?>
      <a class="pf-btn" href="<?= e(BASE_URL) ?>/profile.php">Мой профиль</a>
    <?php endif; ?>

    <dl class="pf-facts">
      <div><dt>Решено</dt><dd><b data-count><?= $stats['solved'] ?></b> из <?= $stats['total'] ?></dd></div>
      <div><dt>Баллы</dt><dd><b data-count><?= $stats['points'] ?></b></dd></div>
      <div><dt>Отправок</dt><dd><b data-count><?= $stats['attempts'] ?></b></dd></div>
      <div><dt>Принято</dt><dd><b><?= $stats['accept'] === null ? '—' : $stats['accept'] . '%' ?></b></dd></div>
      <div><dt>Серия сейчас</dt><dd><b data-count><?= $streaks['current'] ?></b> <?= e(ru_plural($streaks['current'], ['день', 'дня', 'дней'])) ?></dd></div>
      <div><dt>Лучшая серия</dt><dd><b data-count><?= $streaks['longest'] ?></b> <?= e(ru_plural($streaks['longest'], ['день', 'дня', 'дней'])) ?></dd></div>
    </dl>
  </aside>

  <!-- ===== справа ===== -->
  <div class="pf-main">

    <!-- график активности -->
    <section class="pf-card">
      <div class="pf-card__head">
        <h2 class="pf-h"><b data-count><?= $grid['total'] ?></b> <?= e(ru_plural($grid['total'], ['отправка', 'отправки', 'отправок'])) ?> за последний год</h2>
        <span class="pf-muted">активных дней: <?= $grid['active'] ?></span>
      </div>

      <div class="pf-hm-scroll" id="hm-scroll">
        <div class="pf-hm" role="img" aria-label="График активности: <?= $grid['total'] ?> отправок за год, активных дней <?= $grid['active'] ?>">
          <div class="pf-hm-months" aria-hidden="true">
            <?php foreach ($grid['months'] as $w => $name): ?><span style="grid-column: <?= $w + 1 ?>"><?= e($name) ?></span><?php endforeach; ?>
          </div>
          <div class="pf-hm-days" aria-hidden="true"><span>Пн</span><span>Ср</span><span>Пт</span></div>
          <div class="pf-hm-grid" aria-hidden="true">
            <?php foreach ($grid['weeks'] as $w => $col): foreach ($col as $cell): ?>
              <?php if ($cell === null): ?><i class="hm none"></i>
              <?php else: ?><i class="hm l<?= $cell['level'] ?>" style="--c: <?= $w ?>" data-tip="<?= e(($cell['n'] ? $cell['n'] . ' ' . ru_plural($cell['n'], ['отправка', 'отправки', 'отправок']) : 'Нет отправок') . ' · ' . ru_date($cell['date'])) ?>"></i><?php endif; ?>
            <?php endforeach; endforeach; ?>
          </div>
        </div>
      </div>

      <div class="pf-legend" aria-hidden="true">
        <span>Меньше</span><i class="hm l0"></i><i class="hm l1"></i><i class="hm l2"></i><i class="hm l3"></i><i class="hm l4"></i><span>Больше</span>
      </div>
    </section>

    <div class="pf-two">
      <!-- прогресс по сложности -->
      <section class="pf-card">
        <h2 class="pf-h">Прогресс</h2>
        <?php foreach ($names as $k => $name): [$d, $t] = $diff[$k]; ?>
          <div class="lc-row"><span class="lc-diff lc-diff--<?= e($k) ?>"><?= e($name) ?></span><span><?= $d ?> / <?= $t ?></span></div>
          <div class="lc-bar-track"><i class="lc-diff-bg--<?= e($k) ?>" style="width: <?= $t ? round(100 * $d / $t) : 0 ?>%"></i></div>
        <?php endforeach; ?>
      </section>

      <!-- достижения -->
      <section class="pf-card">
        <h2 class="pf-h">Достижения</h2>
        <ul class="pf-badges">
          <?php foreach ($badges as $i => [$code, $name, $desc, $got]): ?>
            <li class="pf-badge pf-badge--<?= e($code) ?><?= $got ? ' is-got' : '' ?>" style="--i: <?= $i ?>" title="<?= e($desc . ($got ? '' : ' — пока не получено')) ?>">
              <span class="pf-badge__ico" aria-hidden="true"><?= ['✓', '★', '♛', '◆', '✹', '⬢'][$i] ?></span>
              <span><?= e($name) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <!-- лента -->
    <section class="pf-card">
      <h2 class="pf-h">Недавняя активность</h2>
      <?php if (!$events): ?>
        <p class="pf-muted">Пока ничего нет.<?= $isOwn ? ' <a href="' . e(BASE_URL) . '/">Реши первое задание</a> — и здесь появится история.' : '' ?></p>
      <?php else: ?>
        <ol class="pf-feed">
          <?php foreach ($events as $i => $ev): $when = new DateTimeImmutable((string) $ev['created_at']); ?>
            <li style="--i: <?= $i ?>" class="<?= $ev['is_correct'] ? 'is-ok' : 'is-try' ?>">
              <span class="pf-feed__dot" aria-hidden="true"><?= $ev['is_correct'] ? '✓' : '●' ?></span>
              <span class="pf-feed__text">
                <?= $ev['is_correct'] ? 'Решено' : 'Попытка' ?>
                <a href="<?= e(BASE_URL) ?>/task.php?id=<?= (int) $ev['task_id'] ?>">«<?= e($ev['title']) ?>»</a>
                <span class="lc-chip"><?= e(strtoupper($ev['track'])) ?></span>
                <?php if ($ev['first_solve']): ?><span class="lc-chip lc-chip--ok">+<?= (int) $ev['points'] ?> баллов</span><?php endif; ?>
              </span>
              <time class="pf-feed__time" datetime="<?= e($when->format('c')) ?>" title="<?= e($when->format('d.m.Y H:i')) ?>"><?= e(ru_ago($when, $now)) ?></time>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>

  </div>
</div>

<div class="pf-tip" id="pf-tip" role="tooltip" hidden></div>

<?php require __DIR__ . '/includes/footer.php'; ?>
