// js/profile.js — подсказки к клеткам графика, прокрутка графика к «сегодня», счётчики цифр.
(function () {
  var tip = document.getElementById('pf-tip');
  var grid = document.querySelector('.pf-hm-grid');

  // Подсказка следует за курсором и появляется мгновенно (стандартный title ждёт около секунды).
  if (tip && grid) {
    grid.addEventListener('mouseover', function (e) {
      var c = e.target.closest('[data-tip]');
      if (!c) { tip.hidden = true; return; }
      tip.textContent = c.getAttribute('data-tip');
      tip.hidden = false;
    });
    grid.addEventListener('mousemove', function (e) {
      tip.style.left = e.clientX + 'px';
      tip.style.top  = e.clientY + 'px';
    });
    grid.addEventListener('mouseleave', function () { tip.hidden = true; });
  }

  // На узких экранах график длиннее окна: показываем его правый край (последние недели).
  var sc = document.getElementById('hm-scroll');
  if (sc) sc.scrollLeft = sc.scrollWidth;

  // Счётчики: числа набираются от нуля.
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var end = parseInt(el.textContent, 10);
    if (!isFinite(end) || end < 2) return;
    var t0 = performance.now(), dur = 900;
    el.textContent = '0';
    (function tick(now) {
      var t = Math.min(1, (now - t0) / dur);
      el.textContent = Math.round(end * (1 - Math.pow(1 - t, 3)));
      if (t < 1) requestAnimationFrame(tick);
    })(t0);
  });
})();
