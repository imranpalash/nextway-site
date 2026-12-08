/* Nextway portal — small enhancements, everything works without JavaScript */
(function () {
  'use strict';
  var d = document;
  // Ask before destructive buttons
  d.querySelectorAll('[data-confirm]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!window.confirm(b.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  // Select-all checkbox
  d.querySelectorAll('[data-check-all]').forEach(function (all) {
    var boxes = all.closest('table').querySelectorAll('tbody input[type=checkbox]');
    all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); });
  });
  // Print button
  d.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  // Country checkboxes: stop at the limit
  d.querySelectorAll('[data-limit]').forEach(function (fs) {
    var max = parseInt(fs.getAttribute('data-limit'), 10), boxes = fs.querySelectorAll('input[type=checkbox]');
    function sync() {
      var n = 0; boxes.forEach(function (b) { if (b.checked) n++; });
      boxes.forEach(function (b) { if (!b.checked) b.disabled = n >= max; });
    }
    boxes.forEach(function (b) { b.addEventListener('change', sync); }); sync();
  });
  // Upload form: show the label field for "Other", check size before sending
  var type = d.getElementById('u-type'), other = d.querySelector('.p-other-label');
  if (type && other) type.addEventListener('change', function () { other.hidden = type.value !== 'other'; });
  var file = d.getElementById('u-file');
  if (file) {
    var maxEl = d.querySelector('input[name=MAX_FILE_SIZE]'), max = maxEl ? parseInt(maxEl.value, 10) : 0;
    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      file.setCustomValidity(f && max && f.size > max ? 'This file is larger than ' + Math.round(max / 1048576) + ' MB. Please make it smaller.' : '');
      file.reportValidity();
    });
    var form = file.form, btn = form && form.querySelector('button[type=submit]');
    if (form && btn) form.addEventListener('submit', function () { btn.disabled = true; btn.textContent = 'Uploading…'; });
  }
  // Warn before leaving a form with unsaved changes
  var pf = d.querySelector('.p-form'), dirty = false;
  if (pf) {
    pf.addEventListener('input', function () { dirty = true; });
    pf.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }
})();
