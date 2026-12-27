/* MediQuick — small browser helpers. The server never relies on this file. */
(function () {
  'use strict';

  /* Live search suggestions ------------------------------------------- */
  var box = document.querySelector('[data-live-search]');
  if (box) {
    var list = document.createElement('ul');
    list.className = 'suggestions';
    list.setAttribute('aria-live', 'polite');
    box.parentNode.appendChild(list);

    var timer = null;
    var base = box.getAttribute('data-base') || '';

    box.addEventListener('input', function () {
      window.clearTimeout(timer);
      var term = box.value.trim();
      if (term.length < 2) { list.innerHTML = ''; return; }

      timer = window.setTimeout(function () {
        fetch(base + '/api/search.php?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.ok ? r.json() : { items: [] }; })
          .then(function (data) {
            list.innerHTML = '';
            (data.items || []).forEach(function (item) {
              var li = document.createElement('li');
              var a = document.createElement('a');
              a.href = base + '/product.php?id=' + item.id;
              var name = document.createElement('span');
              name.textContent = item.name + (item.requires_prescription == 1 ? ' (prescription needed)' : '');
              var price = document.createElement('span');
              price.textContent = 'LKR ' + Number(item.price).toFixed(2);
              a.appendChild(name); a.appendChild(price);
              li.appendChild(a); list.appendChild(li);
            });
          })
          .catch(function () { list.innerHTML = ''; });
      }, 200);
    });

    document.addEventListener('click', function (event) {
      if (!box.parentNode.contains(event.target)) { list.innerHTML = ''; }
    });
    box.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') { list.innerHTML = ''; }
    });
  }

  /* Quantity boxes submit their row -------------------------------------- */
  document.querySelectorAll('[data-autosubmit]').forEach(function (input) {
    input.addEventListener('change', function () { input.form.submit(); });
  });

  /* Quick hints beside fields; PHP repeats every check ------------------- */
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var firstBad = null;
      form.querySelectorAll('input, textarea, select').forEach(function (field) {
        var wrapper = field.closest('.field');
        if (!wrapper) { return; }
        var message = '';
        if (field.required && !field.value.trim()) {
          message = 'Please fill in this field.';
        } else if (field.type === 'email' && field.value && field.value.indexOf('@') < 1) {
          message = 'Please give a valid email address.';
        } else if (field.dataset.minLength && field.value.trim().length < Number(field.dataset.minLength)) {
          message = 'Use at least ' + field.dataset.minLength + ' characters.';
        }

        var existing = wrapper.querySelector('.error-text.js-error');
        if (existing) { existing.remove(); }
        wrapper.classList.toggle('field-error', message !== '');
        if (message) {
          var p = document.createElement('p');
          p.className = 'error-text js-error';
          p.textContent = message;
          wrapper.appendChild(p);
          if (!firstBad) { firstBad = field; }
        }
      });
      if (firstBad) { event.preventDefault(); firstBad.focus(); }
    });
  });

  /* Confirm the actions that cannot be undone --------------------------- */
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (event) {
      if (!window.confirm(el.getAttribute('data-confirm'))) { event.preventDefault(); }
    });
  });

  /* File size hint before the upload is sent ---------------------------- */
  var upload = document.querySelector('input[type=file][data-max-mb]');
  if (upload) {
    upload.addEventListener('change', function () {
      var max = Number(upload.getAttribute('data-max-mb')) * 1024 * 1024;
      var note = document.getElementById('upload-note');
      if (!note || !upload.files.length) { return; }
      var file = upload.files[0];
      note.textContent = file.size > max
        ? 'That file is ' + (file.size / 1048576).toFixed(1) + ' MB. The limit is ' + upload.getAttribute('data-max-mb') + ' MB.'
        : file.name + ' (' + (file.size / 1048576).toFixed(2) + ' MB) is ready to upload.';
      note.className = file.size > max ? 'error-text' : 'hint';
    });
  }
})();
