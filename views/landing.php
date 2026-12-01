<?php
// Главная для гостя — в духе Codewars: крупный заголовок, чередующиеся блоки «текст + картинка», цифры, финальный призыв.
require_once __DIR__ . '/../includes/users.php';

$title = 'Тренажёр PHP и SQL';
$wide  = true;
$css   = ['landing.css'];
$scripts = ['landing.js'];

// Цифры берём из БД; если БД недоступна — страница всё равно откроется.
$numTasks = 0; $numUsers = 0;
try {
    $numTasks = (int) db()->query("SELECT COUNT(*) FROM tasks WHERE expected_query IS NOT NULL OR tests IS NOT NULL")->fetchColumn();
    $numUsers = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (Throwable) { /* оставляем нули */ }

$register = e(BASE_URL) . '/register.php';
$login    = e(BASE_URL) . '/login.php';

require __DIR__ . '/../includes/header.php';
?>

<div class="lp">

  <!-- 1. Hero -->
  <section class="lp-hero">
    <p class="lp-eyebrow">SQL · PHP · практика</p>
    <h1 class="lp-h1">Учись писать код <span>через практику</span></h1>
    <p class="lp-lead">Решай задания прямо в браузере. Тренажёр сразу проверяет запрос, объясняет ошибку и считает баллы.</p>
    <div class="lp-cta">
      <a class="lp-btn lp-btn--primary" href="<?= $register ?>">Начать</a>
      <a class="lp-btn" href="<?= $login ?>">Войти</a>
    </div>
  </section>

  <!-- 2. Пиши код руками -->
  <section class="lp-row">
    <div class="lp-text">
      <h2>Пиши код руками</h2>
      <p>Никакой теории на полчаса. Читаешь условие, пишешь запрос — и сразу видишь, что получилось. Схема таблиц всегда рядом.</p>
      <a class="lp-link" href="<?= $register ?>">Попробовать →</a>
    </div>
    <div class="lp-shot" aria-hidden="true">
      <div class="lp-win"><i></i><i></i><i></i><span>3. JOIN и GROUP BY</span></div>
      <pre class="lp-code" data-type><span class="c">-- клиенты с суммой заказов больше 1000</span>
<span class="k">SELECT</span> c.name, <span class="f">SUM</span>(o.total) <span class="k">AS</span> sum_total
<span class="k">FROM</span> customers c
<span class="k">JOIN</span> orders o <span class="k">ON</span> o.customer_id = c.id
<span class="k">GROUP BY</span> c.id
<span class="k">HAVING</span> sum_total &gt; <span class="n">1000</span>;</pre>
      <div class="lp-bar"><span>Ctrl+Enter — запустить</span><b>Запустить</b><b class="p">Отправить</b></div>
    </div>
  </section>

  <!-- 3. Мгновенная проверка -->
  <section class="lp-row lp-row--rev">
    <div class="lp-text">
      <h2>Мгновенная проверка</h2>
      <p>Результат твоего запроса сверяется с эталоном. Если что-то не так — тренажёр скажет, что именно: не те столбцы, не то число строк или другие данные.</p>
    </div>
    <div class="lp-shot" aria-hidden="true">
      <div class="lp-win"><i></i><i></i><i></i><span>Результат</span></div>
      <div class="lp-res">
        <p class="bad">Неверно. Не то количество строк: у тебя 2, ожидалось 3.</p>
        <table><tr><th>name</th><th>sum_total</th></tr><tr><td>Иванов</td><td>1450</td></tr><tr><td>Петрова</td><td>2320</td></tr></table>
        <p class="ok">Верно! +20 баллов</p>
      </div>
    </div>
  </section>

  <!-- 4. Прогресс -->
  <section class="lp-row">
    <div class="lp-text">
      <h2>Видно, как ты растёшь</h2>
      <p>Каждое решённое задание приносит баллы. Список показывает, что уже решено, где были попытки и какая доля решений принимается.</p>
    </div>
    <div class="lp-shot" aria-hidden="true">
      <div class="lp-win"><i></i><i></i><i></i><span>Задания</span></div>
      <table class="lp-list">
        <tr><td class="ok">✓</td><td>1. SELECT и WHERE</td><td class="e">Легко</td></tr>
        <tr><td class="ok">✓</td><td>2. Сортировка и LIMIT</td><td class="e">Легко</td></tr>
        <tr><td class="t">●</td><td>3. JOIN и GROUP BY</td><td class="m">Средне</td></tr>
        <tr><td></td><td>4. Подзапросы</td><td class="h">Сложно</td></tr>
      </table>
    </div>
  </section>

  <!-- 5. Цифры -->
  <section class="lp-stats" data-count>
    <div><b><?= $numTasks ?: '—' ?></b><span>заданий</span></div>
    <div><b><?= $numUsers ?: '—' ?></b><span>учеников</span></div>
    <div><b>2</b><span>языка: SQL и PHP</span></div>
  </section>

  <!-- 6. Для чего -->
  <section class="lp-cols">
    <h2>Для чего это нужно</h2>
    <div class="lp-grid">
      <div><h3>Набить руку</h3><p>Синтаксис запоминается, когда его пишешь сам, а не читаешь.</p></div>
      <div><h3>Закрыть пробелы</h3><p>JOIN, GROUP BY, подзапросы — отрабатывай именно то, что не получается.</p></div>
      <div><h3>Готовиться к работе</h3><p>SQL и PHP спрашивают на собеседованиях — здесь можно потренироваться.</p></div>
    </div>
  </section>

  <!-- 7. Ветки -->
  <section class="lp-cols" id="tracks">
    <h2>Две ветки</h2>
    <div class="lp-grid lp-grid--2">
      <div class="lp-track"><h3>SQL <code>MySQL</code></h3><p>SELECT, сортировка, агрегаты, JOIN, подзапросы.</p><a class="lp-link" href="<?= $register ?>">Решать →</a></div>
      <div class="lp-track"><h3>PHP <code>PHP 8</code></h3><p>Пишешь функцию — тренажёр запускает её на тестах и показывает, где она ошибается.</p><a class="lp-link" href="<?= $register ?>">Решать →</a></div>
    </div>
  </section>

  <!-- 8. Финальный призыв -->
  <section class="lp-final">
    <h2>Готов написать первый запрос?</h2>
    <a class="lp-btn lp-btn--primary" href="<?= $register ?>">Создать аккаунт</a>
  </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
