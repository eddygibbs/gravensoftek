/* =====================================================================
   GRAVENSOFT TECH: ADMIN SCRIPTS
   Sidebar, delete confirmation, slug generation and image previews.
   Bootstrap's bundle handles dropdowns, alerts and the modal itself.
   ===================================================================== */

(function () {
  'use strict';

  /* -------------------------------------------------------------
     Mobile sidebar
     ------------------------------------------------------------- */
  var burger = document.querySelector('[data-sidebar-toggle]');
  var scrim = document.querySelector('[data-sidebar-close]');

  function setSidebar(open) {
    document.body.classList.toggle('sidebar-open', open);
    if (burger) burger.setAttribute('aria-expanded', String(open));
    if (scrim) scrim.hidden = !open;
  }

  if (burger) {
    burger.addEventListener('click', function () {
      setSidebar(!document.body.classList.contains('sidebar-open'));
    });
  }
  if (scrim) scrim.addEventListener('click', function () { setSidebar(false); });

  /* Show / hide password on the sign-in form */
  document.querySelectorAll('[data-pw-show]').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('aria-controls'));
    if (!input) return;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', String(show));
      input.focus();
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setSidebar(false);
  });

  /* -------------------------------------------------------------
     Delete confirmation
     Any form with data-confirm posts only after the dialog is accepted,
     so a stray click can never destroy a record.
     ------------------------------------------------------------- */
  var modalEl = document.getElementById('confirmModal');
  if (modalEl && window.bootstrap) {
    var modal = new window.bootstrap.Modal(modalEl);
    var messageEl = modalEl.querySelector('[data-confirm-message]');
    var acceptEl = modalEl.querySelector('[data-confirm-accept]');
    var pendingForm = null;

    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form.hasAttribute || !form.hasAttribute('data-confirm')) return;
      if (form.dataset.confirmed === 'yes') return;

      e.preventDefault();
      pendingForm = form;
      if (messageEl) {
        messageEl.textContent = form.getAttribute('data-confirm') ||
          'This cannot be undone. Delete it?';
      }
      if (acceptEl) {
        acceptEl.textContent = form.getAttribute('data-confirm-label') || 'Delete';
      }
      modal.show();
    });

    if (acceptEl) {
      acceptEl.addEventListener('click', function () {
        if (!pendingForm) return;
        pendingForm.dataset.confirmed = 'yes';
        modal.hide();
        pendingForm.submit();
      });
    }

    modalEl.addEventListener('hidden.bs.modal', function () { pendingForm = null; });
  }

  /* -------------------------------------------------------------
     Slug: follows the title until the field is edited by hand
     ------------------------------------------------------------- */
  var titleField = document.querySelector('[data-slug-source]');
  var slugField = document.querySelector('[data-slug-target]');

  if (titleField && slugField) {
    var touched = slugField.value.trim() !== '';

    slugField.addEventListener('input', function () { touched = true; });

    titleField.addEventListener('input', function () {
      if (touched) return;
      slugField.value = titleField.value
        .toLowerCase()
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
    });
  }

  /* -------------------------------------------------------------
     Image upload preview
     ------------------------------------------------------------- */
  Array.prototype.forEach.call(document.querySelectorAll('[data-image-input]'), function (input) {
    var target = document.querySelector(input.getAttribute('data-image-input'));
    if (!target) return;

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file || !/^image\//.test(file.type)) return;

      var reader = new FileReader();
      reader.onload = function (e) {
        target.innerHTML = '';
        var img = document.createElement('img');
        img.src = e.target.result;
        img.alt = '';
        target.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  });

  /* -------------------------------------------------------------
     Character counters on SEO and excerpt fields
     ------------------------------------------------------------- */
  Array.prototype.forEach.call(document.querySelectorAll('[data-counter]'), function (field) {
    var max = parseInt(field.getAttribute('data-counter'), 10) || 160;
    var out = document.createElement('span');
    out.className = 'form-text d-block';

    var update = function () {
      var n = field.value.length;
      out.textContent = n + ' / ' + max + ' characters' + (n > max ? ': over the recommended length' : '');
      out.style.color = n > max ? 'var(--a-maroon)' : '';
    };

    field.parentNode.appendChild(out);
    field.addEventListener('input', update);
    update();
  });

  /* -------------------------------------------------------------
     Table search + status filter submit on change
     ------------------------------------------------------------- */
  Array.prototype.forEach.call(document.querySelectorAll('[data-autosubmit]'), function (select) {
    select.addEventListener('change', function () {
      var form = select.closest('form');
      if (form) form.submit();
    });
  });

  /* -------------------------------------------------------------
     Warn before leaving a form with unsaved changes
     ------------------------------------------------------------- */
  var editForm = document.querySelector('[data-dirty-guard]');
  if (editForm) {
    var dirty = false;
    editForm.addEventListener('input', function () { dirty = true; });
    editForm.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
      if (!dirty) return;
      e.preventDefault();
      e.returnValue = '';
    });
  }
})();
