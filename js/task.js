// js/task.js — «Запустить» и «Отправить» без перезагрузки страницы.
// Форма уходит через fetch, а на странице обновляется только панель результата (и значок «Решено»).
// Благодаря этому не повторяются анимации страницы, не сбивается курсор в редакторе и не прыгает прокрутка.
// Если fetch недоступен или что-то пошло не так — форма отправляется обычным способом (так всё работало и раньше).
(function () {
  var form = document.getElementById('task-form');
  if (!form || !window.fetch || !window.DOMParser) return;

  var busy = false;

  form.addEventListener('submit', function (e) {
    var btn = e.submitter;
    if (!btn || !btn.value) return;                // отправка не кнопкой — пусть идёт обычным путём
    e.preventDefault();
    if (busy) return;
    busy = true;

    var data = new FormData(form);
    data.set('action', btn.value);

    var buttons = form.querySelectorAll('.lc-btn');
    var label = btn.textContent;
    buttons.forEach(function (b) { b.disabled = true; });
    btn.textContent = btn.value === 'submit' ? 'Проверяю…' : 'Запускаю…';

    fetch(form.getAttribute('action'), {   // не form.action: у кнопок name="action" это свойство перекрыто кнопкой
      method: 'POST', body: data, credentials: 'same-origin' })   // сервер ответит редиректом, fetch его сам проследует
      .then(function (r) { return r.text().then(function (t) { return { ok: r.ok, text: t }; }); })
      .then(function (res) {
        var doc = new DOMParser().parseFromString(res.text, 'text/html');
        var fresh = doc.querySelector('.lc-result');
        var cur = document.querySelector('.lc-result');
        if (!res.ok || !fresh || !cur) throw new Error('bad response');

        cur.innerHTML = fresh.innerHTML;          // обновился только результат
        cur.scrollTop = 0;

        var meta = doc.querySelector('.lc-meta'), curMeta = document.querySelector('.lc-meta');
        if (meta && curMeta && meta.innerHTML !== curMeta.innerHTML) curMeta.innerHTML = meta.innerHTML;   // появился «✓ Решено»

        var ok = cur.querySelector('[data-celebrate]');
        if (ok && window.cyConfetti) window.cyConfetti(ok);
      })
      .catch(function () {                         // запасной путь: обычная отправка формы
        var h = document.createElement('input');
        h.type = 'hidden'; h.name = 'action'; h.value = btn.value;
        form.appendChild(h);
        form.submit();
      })
      .then(function () {
        busy = false;
        buttons.forEach(function (b) { b.disabled = false; });
        btn.textContent = label;
      });
  });
})();
