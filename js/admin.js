// js/admin.js — в форме задания показываем только поля выбранной ветки (SQL или PHP).
(function () {
  var sel = document.getElementById('track');
  var sql = document.getElementById('block-sql'), php = document.getElementById('block-php');
  if (!sel || !sql || !php) return;
  function sync() { sql.hidden = sel.value !== 'sql'; php.hidden = sel.value !== 'php'; }
  sel.addEventListener('change', sync);
  sync();
})();
