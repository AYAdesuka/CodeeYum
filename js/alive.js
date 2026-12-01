/* js/alive.js — плавное появление секций при прокрутке.
   Элементы, уже видимые при загрузке, не прячутся (нет «мигания»); без JS всё видно сразу. */
(function () {
  'use strict';
  if (!('IntersectionObserver' in window)) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('.cy-section, .cy-stats').forEach(function (el) {
    if (el.getBoundingClientRect().top < window.innerHeight * 0.9) return;
    el.classList.add('cy-reveal');
    io.observe(el);
  });
})();
