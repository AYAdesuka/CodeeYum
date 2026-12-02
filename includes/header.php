<?php
// includes/header.php — шапка в стиле GitHub.
// Перед подключением можно задать: $title = '...'; $mono = true; $wide = true (на всю ширину); $css = ['file.css'] (доп. стили); $scripts = ['file.js'] (доп. скрипты); $bodyClass = '...'
require_once __DIR__ . '/auth.php';   // нужен is_logged_in() и т.д., даже на страницах без своей авторизации
require_once __DIR__ . '/avatar.php'; // аватарки
require_once __DIR__ . '/admin.php';  // is_admin()

$title    = $title ?? 'CodeeYum';
$mono     = $mono ?? false;
$wide     = $wide ?? false;
$bodyClass = trim(($mono ? 'font-jb ' : '') . ($bodyClass ?? ''));
$scripts  = $scripts ?? [];
$siteName = defined('SITE_NAME') ? SITE_NAME : 'CodeeYum';
$user     = current_user();
$meU      = $user ? user_with_extra($user) : null;   // пользователь + аватар (один лёгкий запрос)
$home     = BASE_URL . '/';
$cur      = rtrim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');

// Темы: ключ = значение data-theme. Чтобы добавить тему: запись здесь + css/<ключ>.css + <link> ниже.
$themes = ['gruvbox' => 'Gruvbox', 'tokyo-night' => 'Tokyo Night'];
$theme  = (string) ($_COOKIE['cy_theme'] ?? 'gruvbox');
if (!isset($themes[$theme])) {
    $theme = 'gruvbox';          // чужое значение в cookie игнорируем
}

$nav = [
    [$home,                      $user ? 'Задания' : 'Главная'],
    [BASE_URL . '/about.php',    'О нас'],
];
if ($user) {
    array_splice($nav, 1, 0, [[BASE_URL . '/leaderboard.php', 'Рейтинг']]);   // «Задания · Рейтинг · О нас»
}
$isActive = static function (string $href) use ($cur, $home): bool {
    if ($href === $home) {
        return in_array($cur, [rtrim($home, '/'), rtrim($home, '/') . '/index.php'], true);
    }
    return $cur === $href;
};
?>
<!doctype html>
<html lang="ru" data-bs-theme="dark" data-theme="<?= e($theme) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> — <?= e($siteName) ?></title>
  <meta name="theme-color" content="#282828">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%23282828'/%3E%3Ctext x='16' y='21' font-family='monospace' font-size='14' font-weight='bold' text-anchor='middle' fill='%237daea3'%3E%26lt;/%26gt;%3C/text%3E%3C/svg%3E">
  <script>/* заставочные анимации — только при первом заходе за сессию */try { if (sessionStorage.getItem('cy_intro')) document.documentElement.classList.add('no-intro'); } catch (e) {}</script>

  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/bootstrap/bootstrap.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/fonts.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/theme.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/tokyo-night.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/style.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/nav.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/problems.css">
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/motion.css">
  <?php foreach (($css ?? []) as $f): ?><link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/<?= e($f) ?>"><?php endforeach; ?>
  <?php foreach ($scripts as $f): ?><script src="<?= e(BASE_URL) ?>/js/<?= e($f) ?>" defer></script><?php endforeach; ?>
  <?php if ($mono): ?><link rel="stylesheet" href="<?= e(BASE_URL) ?>/css/mono.css"><?php endif; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>

<header class="gh-header">
  <div class="container gh-header__inner">
    <a class="gh-brand" href="<?= e($home) ?>">
      <span class="gh-logo" aria-hidden="true">&lt;/&gt;</span><?= e($siteName) ?>
    </a>

    <nav aria-label="Основная навигация">
      <ul class="gh-nav">
        <?php foreach ($nav as [$href, $label]): ?>
          <li><a href="<?= e($href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="gh-actions">
      <?php if (!$user): ?>
        <button type="button" class="gh-icon" data-theme-toggle aria-label="Сменить тему" title="Тема: <?= e($themes[$theme]) ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2v16a8 8 0 0 1 0-16z"/></svg>
        </button>
      <?php endif; ?>
      <?php if ($user): ?>
        <details class="gh-menu">
          <summary class="gh-avatar" style="<?= e(avatar_style($meU)) ?>" aria-label="Меню пользователя"><?= avatar_inner($meU) ?></summary>
          <div class="gh-dropdown">
            <div class="gh-dropdown__head">Вы вошли как <b><?= e($user['login']) ?></b></div>
            <a href="<?= e(BASE_URL) ?>/profile.php">Мой профиль</a>
            <a href="<?= e(BASE_URL) ?>/settings.php">Настройки</a>
            <?php if (is_teacher()): ?><a href="<?= e(BASE_URL) ?>/teacher/">Проверка решений</a><?php endif; ?>
            <?php if (is_admin()): ?><a href="<?= e(BASE_URL) ?>/admin/">Админка</a><?php endif; ?>
            <a href="<?= e($home) ?>">Мои задания</a>
            <button type="button" data-theme-toggle>Тема: <span data-theme-name><?= e($themes[$theme]) ?></span></button>
            <hr class="gh-dropdown__sep">
            <form method="post" action="<?= e(BASE_URL) ?>/logout.php">
              <?= csrf_field() ?>
              <button type="submit">Выйти</button>
            </form>
          </div>
        </details>
      <?php else: ?>
        <a class="gh-link" href="<?= e(BASE_URL) ?>/login.php">Войти</a>
        <a class="gh-btn" href="<?= e(BASE_URL) ?>/register.php">Регистрация</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<script>
  window.addEventListener('load', function () { try { sessionStorage.setItem('cy_intro', '1'); } catch (e) {} });
  (function () {
    var header = document.querySelector('.gh-header');
    if (!header) return;

    // закрыть меню пользователя при клике вне его
    document.addEventListener('click', function (e) {
      document.querySelectorAll('.gh-menu[open]').forEach(function (m) {
        if (!m.contains(e.target)) m.removeAttribute('open');
      });
    });

    // смена темы: по кругу, выбор запоминается в cookie (PHP читает её при следующей загрузке)
    var themes = <?= json_encode(array_keys($themes)) ?>;
    var names  = <?= json_encode($themes, JSON_UNESCAPED_UNICODE) ?>;
    var toggles = document.querySelectorAll('[data-theme-toggle]');
    toggles.forEach(function (toggle) {
      toggle.addEventListener('click', function () {
        var cur  = document.documentElement.getAttribute('data-theme') || themes[0];
        var next = themes[(themes.indexOf(cur) + 1) % themes.length];
        var root = document.documentElement;
        root.classList.add('theme-anim');                          // на время смены включаем плавные переходы цветов
        root.setAttribute('data-theme', next);
        document.cookie = 'cy_theme=' + next + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        document.querySelectorAll('[data-theme-name]').forEach(function (el) { el.textContent = names[next]; });
        document.querySelectorAll('.gh-icon[data-theme-toggle]').forEach(function (el) { el.title = 'Тема: ' + names[next]; });
        setTimeout(function () { root.classList.remove('theme-anim'); }, 500);
      });
    });

    // шапка прячется при прокрутке вниз и появляется при прокрутке вверх
    var last = window.scrollY, ticking = false, STEP = 8;
    function update() {
      var y = window.scrollY;
      if (y <= 0) {
        header.classList.remove('gh-header--hidden');           // вверху страницы — всегда видна
      } else if (Math.abs(y - last) > STEP) {
        var busy = header.querySelector('.gh-menu[open]') || header.contains(document.activeElement);
        if (y > last && y > header.offsetHeight && !busy) header.classList.add('gh-header--hidden');
        else if (y < last) header.classList.remove('gh-header--hidden');
      }
      if (Math.abs(y - last) > STEP || y <= 0) last = y;
      ticking = false;
    }
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; requestAnimationFrame(update); }
    }, { passive: true });
    header.addEventListener('focusin', function () { header.classList.remove('gh-header--hidden'); });
  })();
</script>

<main class="site-main <?= $wide ? 'container-fluid px-3 py-3' : 'container py-5' ?>">
