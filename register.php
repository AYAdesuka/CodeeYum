<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';
require __DIR__ . '/includes/captcha.php';

if (is_logged_in()) {
    redirect('/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        flash('error', 'Сессия устарела, попробуй ещё раз.');
        redirect('/register.php');
    }

    $login     = trim((string) ($_POST['login'] ?? ''));
    $password  = (string) ($_POST['password'] ?? '');
    $password2 = (string) ($_POST['password2'] ?? '');

    $error = null;
    if (!captcha_check($_POST['captcha'] ?? null)) {
        $error = 'Неверный ответ на проверку «не робот».';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $login)) {
        $error = 'Логин: 3–32 символа, только латиница, цифры и _.';
    } elseif (strlen($password) < 8) {
        $error = 'Пароль должен быть не короче 8 символов.';
    } elseif (strlen($password) > 72) {
        $error = 'Пароль слишком длинный (максимум 72 символа).';
    } elseif ($password !== $password2) {
        $error = 'Пароли не совпадают.';
    } elseif (find_user($login)) {
        $error = 'Этот логин уже занят.';
    }

    if (!$error) {
        try {
            $id = create_user($login, $password);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Этот логин уже занят.';
            } else {
                throw $e;
            }
        }
    }

    if ($error) {
        flash('error', $error);
        flash('old_login', $login);
        redirect('/register.php');
    }

    login_user(['id' => $id, 'login' => $login]);
    redirect('/');
}

$title    = 'Регистрация';
$error    = flash('error');
$oldLogin = flash('old_login') ?? '';
require __DIR__ . '/includes/header.php';
?>

<div class="cy-page">
  <div class="auth-box">
    <div class="cy-card">
      <h3>Регистрация</h3>
      <?php if ($error): ?><div class="cy-alert cy-alert--err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(BASE_URL) ?>/register.php">
        <?= csrf_field() ?>
        <div class="cy-field">
          <label for="login">Логин</label>
          <input class="cy-input" id="login" name="login" value="<?= e($oldLogin) ?>" required autofocus autocomplete="username">
        </div>
        <div class="cy-field">
          <label for="password">Пароль</label>
          <input class="cy-input" id="password" name="password" type="password" required autocomplete="new-password">
        </div>
        <div class="cy-field">
          <label for="password2">Повтори пароль</label>
          <input class="cy-input" id="password2" name="password2" type="password" required autocomplete="new-password">
        </div>
        <?= captcha_field() ?>
        <button class="cy-btn" type="submit">Создать аккаунт</button>
      </form>
      <p class="auth-alt">Уже есть аккаунт? <a href="<?= e(BASE_URL) ?>/login.php">Войти</a></p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
