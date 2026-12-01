</main>

<footer class="site-footer">
  <div class="container site-footer__inner">
    <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?></span>
    <nav class="site-footer__nav" aria-label="Ссылки внизу">
      <a href="<?= e(BASE_URL) ?>/">Задания</a>
      <a href="<?= e(BASE_URL) ?>/about.php">О нас</a>
    </nav>
  </div>
</footer>

<?php
// Bootstrap JS здесь не подключён: сайту он пока не нужен (меню — <details>, остальное — свой JS).
// Если понадобятся компоненты Bootstrap, его ESM-файл импортирует '@floating-ui/dom' по короткому имени,
// поэтому перед <script type="module"> нужен import map.
?>
</body>
</html>
