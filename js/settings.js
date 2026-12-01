// js/settings.js — живое превью аватарки, счётчик символов «о себе».
(function () {
  var form = document.getElementById('avatar-form');
  var prev = document.getElementById('av-preview');
  if (form && prev) {
    form.addEventListener('change', function (e) {
      var t = e.target;
      if (t.name === 'choice') {                                   // выбрали плитку → копируем её содержимое в превью
        var av = t.parentElement.querySelector('.av');
        prev.setAttribute('style', av.getAttribute('style') || '');
        prev.innerHTML = av.innerHTML;
      } else if (t.name === 'photo' && t.files && t.files[0]) {   // выбрали файл → показываем его
        var r = new FileReader();
        r.onload = function () {
          prev.setAttribute('style', '--av: var(--t-surface-2)');
          prev.innerHTML = '';
          var img = new Image(); img.src = r.result; img.alt = '';
          prev.appendChild(img);
          form.querySelectorAll('input[name=choice]:checked').forEach(function (i) { i.checked = false; });
        };
        r.readAsDataURL(t.files[0]);
      }
    });
  }
  var bio = document.getElementById('bio'), cnt = document.getElementById('bio-count');
  if (bio && cnt) {
    var upd = function () { cnt.textContent = bio.value.length; };
    bio.addEventListener('input', upd); upd();
  }
})();
