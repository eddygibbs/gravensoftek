/* Gravensoft Academy portal — progressive enhancement only. Every page
   works without this file; it adds the theme toggle, Ctrl/⌘K search,
   menus, autosaving notes, lesson keyboard shortcuts and the PWA. */
(function () {
  'use strict';

  var doc = document.documentElement;
  var body = document.body;
  var base = body.getAttribute('data-base') || '';
  var site = body.getAttribute('data-site') || '../';
  var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
  function typing(e) {
    var t = e.target;
    return t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
  }
  function store(key, value) { try { if (value === undefined) return localStorage.getItem(key); localStorage.setItem(key, value); } catch (e) { return null; } }

  /* ---------------- Theme ---------------- */
  var toggle = $('[data-theme-toggle]');
  if (toggle) {
    var effective = function () {
      var set = doc.getAttribute('data-theme');
      if (set) return set;
      return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    };
    toggle.setAttribute('aria-pressed', effective() === 'dark' ? 'true' : 'false');
    toggle.addEventListener('click', function () {
      var next = effective() === 'dark' ? 'light' : 'dark';
      var apply = function () { doc.setAttribute('data-theme', next); };
      if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) document.startViewTransition(apply); else apply();
      store('gs-theme', next);
      toggle.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
    });
  }

  /* ---------------- Sidebar (mobile) ---------------- */
  var side = $('#side');
  // Live studio hand-off: attendance is recorded, now open the meeting.
  var handoff = $('[data-handoff]');
  if (handoff) {
    setTimeout(function () { window.location.href = handoff.href; }, 900);
  }

  var scrim = $('[data-side-close]');
  var toggles = $$('[data-side-toggle]');
  function setSide(open) {
    if (!side) return;
    side.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = false;
    document.body.classList.toggle('side-open', open);
    toggles.forEach(function (t) { t.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    if (open) { var first = $('a', side); if (first) first.focus({ preventScroll: true }); }
  }
  toggles.forEach(function (t) { t.addEventListener('click', function () { setSide(!side.classList.contains('is-open')); }); });
  if (scrim) scrim.addEventListener('click', function () { setSide(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && side && side.classList.contains('is-open')) setSide(false); });
  // Swipe the drawer left to close it.
  if (side) {
    var x0 = null;
    side.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    side.addEventListener('touchend', function (e) {
      if (x0 !== null && x0 - e.changedTouches[0].clientX > 60) setSide(false);
      x0 = null;
    }, { passive: true });
  }

  /* ---------------- Menus (details) ---------------- */
  var menus = $$('[data-menu]');
  menus.forEach(function (m) {
    m.addEventListener('toggle', function () {
      if (m.open) menus.forEach(function (o) { if (o !== m) o.open = false; });
    });
  });
  document.addEventListener('click', function (e) {
    menus.forEach(function (m) { if (m.open && !m.contains(e.target)) m.open = false; });
  });

  /* ---------------- Confirmations ---------------- */
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  }, true);

  /* ---------------- Password reveal ---------------- */
  $$('[data-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentNode.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  /* ---------------- Command palette ---------------- */
  var palette = $('#palette');
  var kbd = $('[data-kbd]');
  if (kbd) kbd.textContent = isMac ? '⌘ K' : 'Ctrl K';
  if (palette && typeof palette.showModal === 'function') {
    var input = $('[data-palette-input]', palette);
    var list = $('[data-palette-results]', palette);
    var endpoint = list.getAttribute('data-endpoint');
    var timer = null;
    var active = -1;
    var controller = null;

    var render = function (items, q) {
      list.innerHTML = '';
      active = -1;
      if (!items.length) {
        var li = document.createElement('li');
        li.className = 'palette__empty';
        li.textContent = q ? 'Nothing matches “' + q + '”.' : 'Type to search your courses, lessons and pages.';
        list.appendChild(li);
        return;
      }
      items.forEach(function (it, i) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = it.url;
        a.setAttribute('role', 'option');
        a.id = 'pal-' + i;
        var k = document.createElement('span'); k.className = 'pk'; k.textContent = it.kind;
        var t = document.createElement('span'); t.textContent = it.title;
        var s = document.createElement('small'); s.textContent = it.context || '';
        a.appendChild(k); a.appendChild(t); a.appendChild(s);
        li.appendChild(a);
        list.appendChild(li);
      });
      move(0);
    };
    var skeleton = function () {
      list.innerHTML = '<li><span class="skel skel--row"></span></li><li><span class="skel skel--row"></span></li><li><span class="skel skel--row"></span></li>';
    };
    var move = function (i) {
      var links = $$('a', list);
      if (!links.length) return;
      active = (i + links.length) % links.length;
      links.forEach(function (l, n) { l.setAttribute('aria-selected', n === active ? 'true' : 'false'); });
      links[active].scrollIntoView({ block: 'nearest' });
      input.setAttribute('aria-activedescendant', links[active].id);
    };
    var search = function () {
      var q = input.value.trim();
      if (controller) controller.abort();
      controller = window.AbortController ? new AbortController() : null;
      skeleton();
      fetch(endpoint + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller ? controller.signal : undefined })
        .then(function (r) { return r.ok ? r.json() : { results: [] }; })
        .then(function (data) { render(data.results || [], q); })
        .catch(function (err) { if (err.name !== 'AbortError') render([], q); });
    };
    var open = function () {
      if (palette.open) return;
      palette.showModal();
      input.value = '';
      search();
      input.focus();
    };
    $$('[data-palette-open]').forEach(function (b) { b.addEventListener('click', open); });
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); open(); }
      if (e.key === '/' && !typing(e) && !palette.open) { e.preventDefault(); open(); }
    });
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 160); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); move(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); move(active - 1); }
      else if (e.key === 'Enter') {
        var links = $$('a', list);
        if (links[active]) { e.preventDefault(); window.location.href = links[active].href; }
      }
    });
    palette.addEventListener('click', function (e) { if (e.target === palette) palette.close(); });
  }

  /* ---------------- Autosaving notes ---------------- */
  $$('[data-autosave]').forEach(function (form) {
    var area = $('textarea', form);
    var state = $('[data-save-state]', form);
    var timer = null;
    var save = function () {
      state.textContent = 'Saving…';
      // getAttribute: a hidden input named "action" would shadow form.action.
      fetch(form.getAttribute('action') || window.location.href, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
        .then(function () { state.textContent = 'Saved ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); })
        .catch(function () { state.textContent = 'Not saved: check your connection.'; });
    };
    area.addEventListener('input', function () { state.textContent = 'Editing…'; clearTimeout(timer); timer = setTimeout(save, 900); });
    form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); save(); });
  });

  /* ---------------- Lesson: focus mode & keys ---------------- */
  var focusToggles = $$('[data-focus-toggle]');
  if (focusToggles.length) {
    var setFocus = function (on) {
      body.classList.toggle('is-focus', on);
      store('gs-focus', on ? '1' : '0');
      focusToggles.forEach(function (b) { b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    };
    if (store('gs-focus') === '1') setFocus(true);
    focusToggles.forEach(function (b) { b.addEventListener('click', function () { setFocus(!body.classList.contains('is-focus')); }); });
    document.addEventListener('keydown', function (e) {
      if (typing(e) || e.ctrlKey || e.metaKey || e.altKey) return;
      var prev = $('[data-prev]');
      var next = $('[data-next]');
      if (e.key === 'ArrowLeft' && prev) window.location.href = prev.href;
      else if (e.key === 'ArrowRight' && next) window.location.href = next.href;
      else if (e.key === 'f' || e.key === 'F') setFocus(!body.classList.contains('is-focus'));
      else if (e.key === 'Escape' && body.classList.contains('is-focus')) setFocus(false);
    });
  }

  /* ---------------- PWA ---------------- */
  if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(site + 'learn/sw.js', { scope: site + 'learn/' }).catch(function () {});
    });
  }
})();

/* Auto-submitting selects (CSP forbids inline onchange handlers). */
document.addEventListener('change', function (e) {
  if (e.target.matches && e.target.matches('select[data-autosubmit]') && e.target.form) e.target.form.submit();
});
document.addEventListener('click', function (e) {
  var btn = e.target.closest && e.target.closest('[data-print]');
  if (btn) { e.preventDefault(); window.print(); }
});

/* Countdown to the next live studio. */
(function () {
  var el = document.querySelector('[data-countdown]');
  if (!el) return;
  var at = Date.parse(el.getAttribute('data-countdown'));
  if (isNaN(at)) return;
  var plural = function (n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); };
  var tick = function () {
    var s = Math.max(0, Math.floor((at - Date.now()) / 1000));
    if (s <= 600) { el.textContent = 'Join is opening. Refresh to join.'; return; }
    var d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
    el.textContent = 'Starts in ' + (d ? plural(d, 'day') + ', ' + plural(h, 'hour') : (h ? plural(h, 'hour') + ', ' : '') + plural(m, 'minute'));
    setTimeout(tick, 30000);
  };
  tick();
})();
