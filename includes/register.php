<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/users.php';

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
    if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $login)) {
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
            if ($e->getCode() === '23000') {   // логин заняли в ту же секунду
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

    login_user(['id' => $id, 'login' => $login]);   // сразу входим
    redirect('/');
}

$title    = 'Регистрация';
$error    = flash('error');
$oldLogin = flash('old_login') ?? '';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-4">
    <div class="card">
      <div class="card-header">Регистрация</div>
      <div class="card-body">
        <?php if ($error): ?>
          <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(BASE_URL) ?>/register.php">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="login">Логин</label>
            <input class="form-control" id="login" name="login" value="<?= e($oldLogin) ?>" required autofocus autocomplete="username">
          </div>
          <div class="mb-3">
            <label class="form-label" for="password">Пароль</label>
            <input class="form-control" id="password" name="password" type="password" required autocomplete="new-password">
          </div>
          <div class="mb-3">
            <label class="form-label" for="password2">Повтори пароль</label>
            <input class="form-control" id="password2" name="password2" type="password" required autocomplete="new-password">
          </div>
          <button class="btn btn-primary" type="submit">Создать аккаунт</button>
        </form>
        <p class="mt-3 mb-0 text-muted">Уже есть аккаунт? <a href="<?= e(BASE_URL) ?>/">Войти</a></p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>