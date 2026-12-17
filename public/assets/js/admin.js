/* CIVOLINK administration — minimal progressive enhancement (no dependencies) */
(function () {
  'use strict';

  // Repeatable structured rows: [data-repeat-add="target"] adds a clone of
  // the <template> inside [data-repeat-template="target"], renumbering {i}.
  document.addEventListener('click', function (event) {
    var addBtn = event.target.closest('[data-repeat-add]');
    if (addBtn) {
      event.preventDefault();
      var name = addBtn.getAttribute('data-repeat-add');
      var tpl = document.querySelector('template[data-repeat-template="' + name + '"]');
      var list = document.querySelector('[data-repeat-list="' + name + '"]');
      if (!tpl || !list) return;
      var index = list.querySelectorAll('.repeat-item').length;
      var html = tpl.innerHTML.replace(/\{i\}/g, String(index));
      var wrap = document.createElement('div');
      wrap.innerHTML = html.trim();
      list.appendChild(wrap.firstElementChild);
      return;
    }

    var removeBtn = event.target.closest('.remove-row');
    if (removeBtn) {
      event.preventDefault();
      var item = removeBtn.closest('.repeat-item');
      if (item) item.remove();
    }
  });
})();
