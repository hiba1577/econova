
(function () {
  'use strict';
  var root = document.documentElement;
  var KEY = 'vivora_access';
  var state = { size: 0, contrast: false, easy: false };
  try { state = Object.assign(state, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) {}

  function apply() {
    root.style.fontSize = (100 + state.size * 12.5) + '%';
    root.classList.toggle('contrast-high', !!state.contrast);
    root.classList.toggle('easy-read', !!state.easy);
    try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-access]'); if (!b) return;
    var a = b.getAttribute('data-access');
    if (a === 'plus')  state.size = Math.min(state.size + 1, 4);
    if (a === 'minus') state.size = Math.max(state.size - 1, -2);
    if (a === 'contrast') state.contrast = !state.contrast;
    if (a === 'easy') state.easy = !state.easy;
    apply();
  });
  apply();
})();
