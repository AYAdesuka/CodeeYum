<?php
$title = 'О проекте';
$css   = ['profile.css'];
require __DIR__ . '/includes/header.php';
?>

<div class="st">
  <h1 class="st-title">О проекте</h1>

  <section class="pf-card">
    <h2 class="pf-h">Что это</h2>
    <p class="lc-text">CodeeYum — тренажёр, где SQL и PHP учат руками. Читаешь условие, пишешь код в редакторе и сразу получаешь проверку: что верно, что нет и почему.</p>
  </section>

  <section class="pf-card">
    <h2 class="pf-h">Как это работает</h2>
    <ul class="lc-text">
      <li><b>SQL.</b> Запрос выполняется в отдельной песочнице только на чтение и сравнивается с эталонным результатом.</li>
      <li><b>PHP.</b> Ты пишешь функцию, она запускается в изолированном процессе и проверяется на тестах.</li>
      <li><b>Прогресс.</b> За каждое решённое задание — баллы; график активности и достижения живут в профиле.</li>
    </ul>
  </section>

  <section class="pf-card">
    <h2 class="pf-h">Под капотом</h2>
    <p class="lc-text">PHP 8 и MySQL, Bootstrap 6 и свой дизайн в двух темах — Gruvbox и Tokyo Night. Тема переключается в меню аватара.</p>
    <p><a href="<?= e(BASE_URL) ?>/">К заданиям →</a></p>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
