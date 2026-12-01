/* js/life.js — «Жизнь» Конвея как живой фон (альтернатива js/field.js).
   Рисует в тот же <canvas id="cy-pixels">. Цвета: --t-field-* текущей темы.
   Чтобы поле не застывало, скрипт подкидывает новые узоры, когда всё замерло или вымерло;
   курсор «сеет» клетки рядом с собой. */
(function () {
  'use strict';
  var canvas = document.getElementById('cy-pixels');
  if (!canvas || !canvas.getContext) return;
  var ctx = canvas.getContext('2d');

  var CELL = 12, SIZE = 10;            // шаг сетки и сторона клетки, px
  var STEP_MS = 140;                   // одно поколение каждые 140 мс
  var FRAME_GAP = 33;                  // перерисовка ~30 раз в секунду
  var ALPHA = [1, 0.95, 0.85, 0.7, 0.5, 0.22];
  var motion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  var w = 0, h = 0, cols = 0, rows = 0, N = 0, dpr = 1;
  var cur, nxt, age, ghost, lvl;
  var colors = [], running = false, lastFrame = 0, lastStep = 0, gen = 0, pop = 0;
  var hist = [-1, -1, -1, -1], quiet = 0;
  var mouse = { x: -9999, y: -9999 }, lastPaint = 0;

  function readColors() {
    var cs = getComputedStyle(document.documentElement);
    colors = ['--t-field-crest', '--t-field-hover', '--t-field-lit', '--t-field-mid', '--t-field-dim']
      .map(function (n) { return cs.getPropertyValue(n).trim() || '#888'; });
  }

  function alloc() {
    cols = Math.ceil(w / CELL); rows = Math.ceil(h / CELL); N = cols * rows;
    cur = new Uint8Array(N); nxt = new Uint8Array(N); age = new Uint8Array(N);
    ghost = new Float32Array(N); lvl = new Int8Array(N);
    gen = 0; hist = [-1, -1, -1, -1]; quiet = 0;
  }

  function set(x, y) {                 // поставить живую клетку (с заворотом по краям)
    x = (x % cols + cols) % cols; y = (y % rows + rows) % rows;
    var i = y * cols + x;
    if (!cur[i]) { cur[i] = 1; age[i] = 0; ghost[i] = 0; }
  }

  function soup() {
    for (var i = 0; i < N; i++) cur[i] = Math.random() < 0.22 ? 1 : 0;
  }

  // подкинуть новый узор: R-пентамино (даёт долгий хаос), глайдер или кусок «супа»
  function spark() {
    var cx = Math.floor(Math.random() * cols), cy = Math.floor(Math.random() * rows), r = Math.random();
    var P;
    if (r < 0.55)      P = [[1,0],[2,0],[0,1],[1,1],[1,2]];                       // R-пентамино
    else if (r < 0.8)  P = [[1,0],[2,1],[0,2],[1,2],[2,2]];                       // глайдер
    else { P = []; for (var a = 0; a < 9; a++) for (var b = 0; b < 9; b++) if (Math.random() < 0.45) P.push([a, b]); }
    for (var k = 0; k < P.length; k++) set(cx + P[k][0], cy + P[k][1]);
  }

  function step() {
    var x, y, dx, dy, s, i, n;
    pop = 0; var hash = 0;
    for (y = 0; y < rows; y++) {
      var ym = ((y - 1 + rows) % rows) * cols, y0 = y * cols, yp = ((y + 1) % rows) * cols;
      for (x = 0; x < cols; x++) {
        var xm = (x - 1 + cols) % cols, xp = (x + 1) % cols;
        s = cur[ym + xm] + cur[ym + x] + cur[ym + xp] + cur[y0 + xm] + cur[y0 + xp] + cur[yp + xm] + cur[yp + x] + cur[yp + xp];
        i = y0 + x;
        n = cur[i] ? (s === 2 || s === 3 ? 1 : 0) : (s === 3 ? 1 : 0);
        nxt[i] = n;
        if (n) { age[i] = age[i] < 40 ? age[i] + 1 : 40; ghost[i] = 0; pop++; hash = (hash * 31 + i + 1) | 0; }
        else { ghost[i] = cur[i] ? 1 : ghost[i] * 0.72; age[i] = 0; }
      }
    }
    var t = cur; cur = nxt; nxt = t; gen++;
    // замерло (повтор одного из последних состояний) или вымерло — подкидываем узоры
    quiet = hist.indexOf(hash) !== -1 ? quiet + 1 : 0;
    hist.shift(); hist.push(hash);
    if (pop < 14 || quiet > 10) { spark(); if (pop < 14) spark(); quiet = 0; }
  }

  function draw() {
    ctx.clearRect(0, 0, w, h);
    var i, l, a;
    for (i = 0; i < N; i++) {
      if (cur[i]) { a = age[i]; lvl[i] = a < 2 ? 0 : a < 5 ? 1 : a < 14 ? 2 : 3; }
      else lvl[i] = ghost[i] > 0.5 ? 4 : ghost[i] > 0.08 ? 5 : -1;
    }
    var pad = (CELL - SIZE) / 2;
    for (l = 0; l < 6; l++) {          // по одному проходу на цвет — меньше переключений стиля
      ctx.fillStyle = colors[l < 4 ? l : 4];
      ctx.globalAlpha = ALPHA[l];
      ctx.beginPath();
      for (i = 0; i < N; i++) {
        if (lvl[i] === l) ctx.rect((i % cols) * CELL + pad, Math.floor(i / cols) * CELL + pad, SIZE, SIZE);
      }
      ctx.fill();
    }
    ctx.globalAlpha = 1;
  }

  function init() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = window.innerWidth; h = Math.min(Math.round(window.innerHeight * 0.45), 380);
    canvas.style.height = h + 'px';
    canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    alloc(); soup();
    for (var k = 0; k < 70; k++) step();        // «прогрев»: сразу красивый узор, а не шум
    draw();
  }

  function frame(now) {
    if (!running) return;
    requestAnimationFrame(frame);
    if (now - lastFrame < FRAME_GAP) return;
    lastFrame = now;
    if (now - lastStep >= STEP_MS) { step(); lastStep = now; }
    draw();
  }
  function start() { if (motion.matches || running || document.hidden) return; running = true; requestAnimationFrame(frame); }
  function stop()  { running = false; }

  // курсор над нижней полосой «сеет» несколько клеток рядом с собой
  window.addEventListener('pointermove', function (e) {
    var now = performance.now();
    if (now - lastPaint < 60) return;
    var top = window.innerHeight - h;
    if (e.clientY < top) return;
    lastPaint = now;
    var cx = Math.floor(e.clientX / CELL), cy = Math.floor((e.clientY - top) / CELL);
    for (var k = 0; k < 4; k++) set(cx + Math.floor(Math.random() * 5) - 2, cy + Math.floor(Math.random() * 5) - 2);
    mouse.x = e.clientX; mouse.y = e.clientY;
  }, { passive: true });

  var rt;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(init, 150); });
  document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
  if (motion.addEventListener) motion.addEventListener('change', function () { motion.matches ? (stop(), draw()) : start(); });
  new MutationObserver(function () { readColors(); draw(); })
    .observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

  readColors();
  init();
  start();
})();
