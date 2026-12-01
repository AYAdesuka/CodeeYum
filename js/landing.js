// js/landing.js — спокойные анимации главной: появление блоков при прокрутке, «печатающийся» запрос, счётчики.
// Без библиотек. При prefers-reduced-motion не делает ничего: страница остаётся статичной.
(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;

  document.documentElement.classList.add('anim');
  var vh = window.innerHeight;

  // 1. Появление при прокрутке. Блоки, которые уже видны при загрузке, не прячем — только те, что ниже экрана.
  var targets = document.querySelectorAll('.lp-text, .lp-shot, .lp-stats, .lp-cols h2, .lp-grid > div, .lp-final');
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (!en.isIntersecting) return;
      en.target.classList.add('in');
      io.unobserve(en.target);
      if (en.target.hasAttribute('data-count')) countUp(en.target);
      var pre = en.target.querySelector('[data-type]');
      if (pre) typeInto(pre);
    });
  }, { threshold: 0.2 });

  targets.forEach(function (el, i) {
    if (el.getBoundingClientRect().top > vh * 0.9) {
      el.classList.add('rv');
      // карточки в одной сетке появляются с небольшой задержкой друг за другом
      if (el.parentElement && el.parentElement.classList.contains('lp-grid')) {
        el.style.transitionDelay = (Array.prototype.indexOf.call(el.parentElement.children, el) * 0.1) + 's';
      }
    }
    io.observe(el);
  });

  // 2. «Печать» запроса с сохранением подсветки: идём по текстовым узлам и открываем символы по очереди.
  function typeInto(pre) {
    var walker = document.createTreeWalker(pre, NodeFilter.SHOW_TEXT);
    var nodes = [], n;
    while ((n = walker.nextNode())) nodes.push({ node: n, text: n.nodeValue });
    var total = nodes.reduce(function (a, x) { return a + x.text.length; }, 0);
    nodes.forEach(function (x) { x.node.nodeValue = ''; });
    pre.style.minHeight = pre.offsetHeight + 'px';       // высота блока не прыгает во время набора
    pre.classList.add('is-typing');

    var shown = 0, perTick = Math.max(1, Math.round(total / 70));   // весь запрос ≈ за 1,5–2 секунды
    var timer = setInterval(function () {
      shown = Math.min(total, shown + perTick);
      var left = shown;
      nodes.forEach(function (x) {
        var k = Math.max(0, Math.min(x.text.length, left));
        x.node.nodeValue = x.text.slice(0, k);
        left -= x.text.length;
      });
      if (shown >= total) {
        clearInterval(timer);
        pre.classList.remove('is-typing');
        var btn = pre.parentElement.querySelector('.lp-bar b.p');
        if (btn) btn.classList.add('pulse');
      }
    }, 28);
  }

  // 3. Счётчики в блоке с цифрами.
  function countUp(box) {
    box.querySelectorAll('b').forEach(function (b) {
      var end = parseInt(b.textContent, 10);
      if (!isFinite(end) || end <= 1) return;
      var start = performance.now(), dur = 900;
      (function tick(now) {
        var t = Math.min(1, (now - start) / dur);
        b.textContent = Math.round(end * (1 - Math.pow(1 - t, 3)));
        if (t < 1) requestAnimationFrame(tick);
      })(start);
    });
  }
})();
