<?php
// Страница входа: GET показывает форму, POST проверяет пароль.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';
require __DIR__ . '/includes/ratelimit.php';
require __DIR__ . '/includes/captcha.php';

if (is_logged_in()) {
    redirect('/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash('error', 'Сессия устарела, попробуй ещё раз.');
        redirect('/login.php');
    }

    $login    = mb_substr(trim((string) ($_POST['login'] ?? '')), 0, 64);
    $password = (string) ($_POST['password'] ?? '');
    $ip       = client_ip();

    // Слишком много неудач — пароль даже не проверяем.
    if (($wait = login_wait($login, $ip)) > 0) {
        flash('error', 'Слишком много неудачных попыток. Подожди ' . wait_text($wait) . ' и попробуй снова.');
        flash('old_login', $login);
        redirect('/login.php');
    }

    // После нескольких неудач просим решить пример — пароль при неверном ответе не проверяем.
    if (login_needs_captcha($ip) && !captcha_check($_POST['captcha'] ?? null)) {
        flash('error', 'Неверный ответ на проверку. Попробуй ещё раз.');
        flash('old_login', $login);
        redirect('/login.php');
    }

    $user = ($login !== '' && $password !== '') ? attempt_login($login, $password) : null;

    if (!$user) {
        login_failed($login, $ip);
        flash('error', 'Неверный логин или пароль.');
        flash('old_login', $login);
        redirect('/login.php');
    }

    login_clear($login, $ip);
    unset($_SESSION['captcha']);
    login_user($user);
    redirect('/');
}

$title    = 'Вход';
$error    = flash('error');
$oldLogin = flash('old_login') ?? '';
$needCaptcha = login_needs_captcha(client_ip());
require __DIR__ . '/includes/header.php';
?>

<div class="cy-page">
  <div class="auth-box">
    <div class="cy-card">
      <h3>Вход</h3>
      <?php if ($error): ?><div class="cy-alert cy-alert--err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(BASE_URL) ?>/login.php">
        <?= csrf_field() ?>
        <div class="cy-field">
          <label for="login">Логин</label>
          <input class="cy-input" id="login" name="login" value="<?= e($oldLogin) ?>" required autofocus autocomplete="username">
        </div>
        <div class="cy-field">
          <label for="password">Пароль</label>
          <input class="cy-input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <?php if ($needCaptcha): ?><?= captcha_field() ?><?php endif; ?>
        <button class="cy-btn" type="submit">Войти</button>
      </form>
      <p class="auth-alt">Нет аккаунта? <a href="<?= e(BASE_URL) ?>/register.php">Зарегистрироваться</a></p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
