// js/confetti.js — конфетти при верном решении (ищет на странице элемент с data-celebrate="big|small").
// Рисует на временном холсте поверх страницы (клики проходят сквозь него) и сам удаляется через пару секунд.
(function () {
  // window.cyConfetti(el) вызывает и task.js после отправки решения без перезагрузки страницы
  window.cyConfetti = function (el) {
  if (!el || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  var big   = el.getAttribute('data-celebrate') === 'big';       // big — баллы получены впервые
  var cvs   = document.createElement('canvas');
  var ctx   = cvs.getContext('2d');
  var dpr   = Math.min(window.devicePixelRatio || 1, 2);
  var W     = window.innerWidth, H = window.innerHeight;
  cvs.width = W * dpr; cvs.height = H * dpr;
  cvs.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:200';
  cvs.setAttribute('aria-hidden', 'true');
  document.body.appendChild(cvs);
  ctx.scale(dpr, dpr);

  var css = getComputedStyle(document.documentElement);
  var colors = ['--t-green', '--t-orange', '--t-yellow', '--t-aqua', '--t-purple', '--t-brand']
    .map(function (v) { return css.getPropertyValue(v).trim(); }).filter(Boolean);
  if (!colors.length) colors = ['#a9b665', '#e78a4e', '#d8a657', '#89b482'];

  // откуда вылетают: из места, где появилось сообщение об успехе
  var r  = el.getBoundingClientRect();
  var ox = Math.min(W - 20, Math.max(20, r.left + Math.min(r.width, 300) / 2));
  var oy = Math.min(H - 20, Math.max(20, r.top + r.height / 2));
  var n  = big ? 130 : 55;

  var parts = [];
  for (var i = 0; i < n; i++) {
    var a = (-Math.PI / 2) + (Math.random() - 0.5) * (big ? 2.4 : 1.6);   // веером вверх
    var v = (big ? 7 : 5) + Math.random() * (big ? 9 : 5);
    parts.push({
      x: ox, y: oy, vx: Math.cos(a) * v, vy: Math.sin(a) * v,
      w: 5 + Math.random() * 6, h: 3 + Math.random() * 5,
      rot: Math.random() * 6.28, vr: (Math.random() - 0.5) * 0.4,
      c: colors[i % colors.length], life: 1
    });
  }

  var last = performance.now(), end = last + 2600;
  (function frame(now) {
    var dt = Math.min(2, (now - last) / 16.7); last = now;
    ctx.clearRect(0, 0, W, H);
    parts.forEach(function (p) {
      p.vy += 0.28 * dt; p.vx *= 0.992;                      // гравитация и сопротивление воздуха
      p.x += p.vx * dt; p.y += p.vy * dt; p.rot += p.vr * dt;
      if (now > end - 900) p.life = Math.max(0, p.life - 0.02 * dt);   // под конец плавно гаснут
      ctx.save();
      ctx.globalAlpha = p.life;
      ctx.translate(p.x, p.y); ctx.rotate(p.rot);
      ctx.fillStyle = p.c; ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
      ctx.restore();
    });
    if (now < end) requestAnimationFrame(frame); else cvs.remove();
  })(last);
  };

  // если страница открыта обычным способом (без fetch) и сообщение об успехе уже есть — запускаем сразу
  var first = document.querySelector('[data-celebrate]');
  if (first) window.cyConfetti(first);
})();
