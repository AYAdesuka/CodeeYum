<?php
// Форма входа. Подключается из лендинга через require __DIR__ . '/_login_form.php';
$error    = flash('error');
$oldLogin = flash('old_login') ?? '';
?>
<div class="card">
  <div class="card-header">Вход</div>
  <div class="card-body">
    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(BASE_URL) ?>/login.php" autocomplete="on">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="login">Логин</label>
        <input class="form-control" id="login" name="login" value="<?= e($oldLogin) ?>" required autofocus autocomplete="username">
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Пароль</label>
        <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary" type="submit">Войти</button>
    </form>
    <p class="mt-3 mb-0 text-muted">Нет аккаунта? <a href="<?= e(BASE_URL) ?>/register.php">Зарегистрироваться</a></p>
  </div>
</div>
