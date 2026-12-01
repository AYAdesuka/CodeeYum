/* js/field.js — «живой» фон: сетка пикселей, которые мерцают и тянутся к курсору.
   Цвета берутся из --t-field-* текущей темы и обновляются при её смене. */
(function () {
  'use strict';
  var canvas = document.getElementById('cy-pixels');
  if (!canvas || !canvas.getContext) return;
  var ctx = canvas.getContext('2d');

  var CELL = 14, SIZE = 10;           // шаг сетки и сторона квадрата, px
  var FPS_GAP = 33;                   // ~30 кадров в секунду достаточно и бережёт батарею
  var ALPHA = [0.5, 0.65, 0.8, 0.92, 1];
  var motion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  var w = 0, h = 0, cols = 0, rows = 0, dpr = 1;
  var colors = [], levels = null, running = false, last = 0;
  var mouse = { x: -9999, y: -9999 };

  function readColors() {
    var cs = getComputedStyle(document.documentElement);
    colors = ['--t-field-dim', '--t-field-mid', '--t-field-lit', '--t-field-hover', '--t-field-crest']
      .map(function (n) { return cs.getPropertyValue(n).trim() || '#888'; });
  }

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = window.innerWidth;
    h = Math.min(Math.round(window.innerHeight * 0.45), 380);
    canvas.style.height = h + 'px';
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    cols = Math.ceil(w / CELL);
    rows = Math.ceil(h / CELL);
    levels = new Int8Array(cols * rows);
    draw(performance.now());
  }

  function hash(x, y) {               // стабильное «случайное» число для клетки
    var n = Math.sin(x * 127.1 + y * 311.7) * 43758.5453;
    return n - Math.floor(n);
  }

  function draw(t) {
    ctx.clearRect(0, 0, w, h);
    var top = window.innerHeight - h;           // canvas приклеен к низу окна
    var mx = mouse.x, my = mouse.y - top, R = 130;
    var i = 0, r, c;

    for (r = 0; r < rows; r++) {
      var fy = r / (rows - 1 || 1);             // 0 сверху → 1 снизу
      var base = Math.pow(fy, 1.6);
      for (c = 0; c < cols; c++, i++) {
        var rnd = hash(c, r);
        var n  = 0.5 + 0.25 * Math.sin(c * 0.31 + t * 0.0006) + 0.25 * Math.sin(r * 0.52 - t * 0.0009 + c * 0.11);
        var tw = 0.5 + 0.5 * Math.sin(t * 0.0018 + rnd * 6.283);
        var v  = base * (0.6 * n + 0.4 * tw) * 1.35 + (rnd - 0.5) * 0.12;

        var dx = c * CELL + CELL / 2 - mx, dy = r * CELL + CELL / 2 - my;
        var d2 = dx * dx + dy * dy;
        if (d2 < R * R) v += (1 - Math.sqrt(d2) / R) * 0.6;   // пиксели загораются рядом с курсором

        levels[i] = v < 0.22 ? -1 : v < 0.4 ? 0 : v < 0.58 ? 1 : v < 0.78 ? 2 : (rnd > 0.93 && v > 0.9 ? 4 : 3);
      }
    }

    var pad = (CELL - SIZE) / 2;
    for (var l = 0; l < 5; l++) {               // по одному проходу на цвет — меньше переключений стиля
      ctx.fillStyle = colors[l];
      ctx.globalAlpha = ALPHA[l];
      ctx.beginPath();
      i = 0;
      for (r = 0; r < rows; r++) {
        for (c = 0; c < cols; c++, i++) {
          if (levels[i] === l) ctx.rect(c * CELL + pad, r * CELL + pad, SIZE, SIZE);
        }
      }
      ctx.fill();
    }
    ctx.globalAlpha = 1;
  }

  function frame(now) {
    if (!running) return;
    requestAnimationFrame(frame);
    if (now - last < FPS_GAP) return;
    last = now;
    draw(now);
  }
  function start() { if (motion.matches || running || document.hidden) return; running = true; requestAnimationFrame(frame); }
  function stop()  { running = false; }

  var resizeTimer;
  window.addEventListener('resize', function () { clearTimeout(resizeTimer); resizeTimer = setTimeout(resize, 120); });
  window.addEventListener('pointermove', function (e) { mouse.x = e.clientX; mouse.y = e.clientY; }, { passive: true });
  document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
  if (motion.addEventListener) motion.addEventListener('change', function () { motion.matches ? (stop(), draw(performance.now())) : start(); });
  new MutationObserver(function () { readColors(); draw(performance.now()); })
    .observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

  readColors();
  resize();
  start();
})();
