<?php
// Настройки профиля: аватарка (цвет / эмодзи / своё фото), «о себе», смена пароля.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';
require __DIR__ . '/includes/avatar.php';

if (!is_logged_in()) {
    redirect('/login.php');
}
$sess = current_user();
$uid  = (int) $sess['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash('error', 'Сессия устарела, отправь форму ещё раз.');
        redirect('/settings.php');
    }
    $section = (string) ($_POST['section'] ?? '');

    try {
        if ($section === 'avatar') {
            $hasFile = isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $choice  = (string) ($_POST['choice'] ?? 'auto');
            if ($hasFile) {
                if ($err = save_avatar_upload($uid, $_FILES['photo'])) {
                    flash('error', $err);
                } else {
                    save_avatar_value($uid, 'u');
                    flash('ok', 'Фото загружено.');
                }
            } else {
                $value = null;
                if ($choice === 'u' && is_file(avatar_dir() . '/' . $uid . '.png')) {
                    $value = 'u';
                } elseif (preg_match('/^c:[0-6]$/', $choice)) {
                    $value = $choice;
                } elseif (str_starts_with($choice, 'e:') && in_array(substr($choice, 2), AVATAR_EMOJI, true)) {
                    $value = $choice;
                }                                                    // иначе 'auto' → NULL
                save_avatar_value($uid, $value);
                if ($value !== 'u') { delete_avatar_file($uid); }
                flash('ok', 'Аватарка сохранена.');
            }
        } elseif ($section === 'bio') {
            $bio = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['bio'] ?? '')));
            if (mb_strlen($bio) > BIO_MAX) {
                flash('error', 'Слишком длинно: не больше ' . BIO_MAX . ' символов.');
            } else {
                save_bio($uid, $bio);
                flash('ok', 'Описание сохранено.');
            }
        } elseif ($section === 'password') {
            $old = (string) ($_POST['old'] ?? '');
            $new = (string) ($_POST['new'] ?? '');
            $rep = (string) ($_POST['new2'] ?? '');
            $st  = db()->prepare('SELECT password_hash FROM users WHERE id = :id');
            $st->execute([':id' => $uid]);
            $hash = (string) $st->fetchColumn();
            if (!password_verify($old, $hash)) {
                flash('error', 'Текущий пароль указан неверно.');
            } elseif (strlen($new) < 8 || strlen($new) > 72) {
                flash('error', 'Новый пароль: от 8 до 72 символов.');
            } elseif ($new !== $rep) {
                flash('error', 'Новые пароли не совпадают.');
            } else {
                db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                    ->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $uid]);
                session_regenerate_id(true);
                flash('ok', 'Пароль изменён.');
            }
        }
    } catch (PDOException $e) {
        error_log('CodeeYum settings: ' . $e->getMessage());
        flash('error', 'Не удалось сохранить. Выполнена ли миграция sql/profile_settings.sql?');
    }
    redirect('/settings.php');
}

$me      = user_with_extra($sess);
$cur     = avatar_parse($me['avatar'] ?? null, $me['login']);
$curVal  = match ($cur[0]) { 'u' => 'u', 'e' => 'e:' . $cur[1], default => ($me['avatar'] ?? null) === null ? 'auto' : 'c:' . $cur[1] };
$hasPhoto = is_file(avatar_dir() . '/' . $uid . '.png');
$ok  = flash('ok');
$err = flash('error');

$title   = 'Настройки';
$css     = ['profile.css'];
$scripts = ['settings.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="st">
  <div class="st-head">
    <h1 class="st-title">Настройки профиля</h1>
    <a class="pf-muted" href="<?= e(BASE_URL) ?>/profile.php">← К профилю</a>
  </div>

  <?php if ($ok): ?><div class="st-msg st-msg--ok" role="status"><?= e($ok) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="st-msg st-msg--bad" role="alert"><?= e($err) ?></div><?php endif; ?>

  <!-- Аватарка -->
  <form class="pf-card st-card" method="post" enctype="multipart/form-data" action="<?= e(BASE_URL) ?>/settings.php" id="avatar-form">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="avatar">
    <h2 class="pf-h">Аватарка</h2>

    <div class="st-avatar-row">
      <div class="av st-preview" id="av-preview" style="<?= e(avatar_style($me)) ?>"><?= avatar_inner($me) ?></div>

      <div class="st-options">
        <p class="st-label">Буква</p>
        <div class="st-grid">
          <label class="st-tile" title="Цвет по логину"><input type="radio" name="choice" value="auto" <?= $curVal === 'auto' ? 'checked' : '' ?>>
            <span class="av" style="--av: var(<?= AVATAR_COLORS[crc32($me['login']) % count(AVATAR_COLORS)] ?>)"><?= e(mb_strtoupper(mb_substr($me['login'], 0, 1))) ?></span></label>
          <?php foreach (AVATAR_COLORS as $i => $var): ?>
            <label class="st-tile"><input type="radio" name="choice" value="c:<?= $i ?>" <?= $curVal === "c:$i" ? 'checked' : '' ?>>
              <span class="av" style="--av: var(<?= $var ?>)"><?= e(mb_strtoupper(mb_substr($me['login'], 0, 1))) ?></span></label>
          <?php endforeach; ?>
        </div>

        <p class="st-label">Эмодзи</p>
        <div class="st-grid">
          <?php foreach (AVATAR_EMOJI as $emo): ?>
            <label class="st-tile"><input type="radio" name="choice" value="e:<?= e($emo) ?>" <?= $curVal === 'e:' . $emo ? 'checked' : '' ?>>
              <span class="av" style="--av: var(--t-surface-2)"><span class="av-emoji"><?= e($emo) ?></span></span></label>
          <?php endforeach; ?>
        </div>

        <p class="st-label">Своё фото</p>
        <div class="st-upload">
          <?php if ($hasPhoto): ?>
            <label class="st-tile" title="Текущее фото"><input type="radio" name="choice" value="u" <?= $curVal === 'u' ? 'checked' : '' ?>>
              <span class="av" style="--av: var(--t-surface-2)"><img src="<?= e(BASE_URL) ?>/uploads/avatars/<?= $uid ?>.png?v=<?= filemtime(avatar_dir() . '/' . $uid . '.png') ?>" alt=""></span></label>
          <?php endif; ?>
          <div>
            <input type="file" name="photo" id="photo" accept="image/png,image/jpeg,image/gif,image/webp">
            <p class="pf-muted">JPG, PNG, GIF или WebP до 1,5 МБ. Фото обрежется до квадрата 256×256.</p>
          </div>
        </div>
      </div>
    </div>

    <div class="st-actions"><button class="lc-btn lc-btn--primary" type="submit">Сохранить аватарку</button></div>
  </form>

  <!-- О себе -->
  <form class="pf-card st-card" method="post" action="<?= e(BASE_URL) ?>/settings.php">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="bio">
    <h2 class="pf-h">О себе</h2>
    <textarea class="st-input st-textarea" name="bio" id="bio" rows="3" maxlength="<?= BIO_MAX ?>" placeholder="Пара слов о себе — что учишь, зачем…"><?= e((string) ($me['bio'] ?? '')) ?></textarea>
    <div class="st-actions"><span class="pf-muted"><span id="bio-count">0</span> / <?= BIO_MAX ?></span><button class="lc-btn lc-btn--primary" type="submit">Сохранить</button></div>
  </form>

  <!-- Пароль -->
  <form class="pf-card st-card" method="post" action="<?= e(BASE_URL) ?>/settings.php" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="password">
    <h2 class="pf-h">Смена пароля</h2>
    <div class="st-fields">
      <label>Текущий пароль<input class="st-input" type="password" name="old" required autocomplete="current-password"></label>
      <label>Новый пароль (8–72 символа)<input class="st-input" type="password" name="new" required minlength="8" maxlength="72" autocomplete="new-password"></label>
      <label>Повтори новый пароль<input class="st-input" type="password" name="new2" required minlength="8" maxlength="72" autocomplete="new-password"></label>
    </div>
    <div class="st-actions"><button class="lc-btn lc-btn--primary" type="submit">Изменить пароль</button></div>
  </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
