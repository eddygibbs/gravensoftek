/* =====================================================================
   GRAVENSOFT TECH: public scripts
   ---------------------------------------------------------------------
   Deliberately small. Everything that CSS can do is done in CSS; this
   file only handles behaviour that genuinely needs state: the menus,
   scroll reveals and the project filter.
   ===================================================================== */

(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* -------------------------------------------------------------
     Navigation: sticky border
     ------------------------------------------------------------- */
  var nav = document.querySelector('[data-nav]');
  if (nav) {
    var setStuck = function () {
      nav.classList.toggle('is-stuck', window.scrollY > 8);
    };
    setStuck();
    window.addEventListener('scroll', setStuck, { passive: true });
  }

  /* -------------------------------------------------------------
     Desktop dropdowns
     Opens on hover with a short close delay so the pointer can
     travel to the panel, and on click/keyboard for everyone else.
     ------------------------------------------------------------- */
  var dropdowns = Array.prototype.slice.call(document.querySelectorAll('[data-dropdown]'));

  function closeAll(except) {
    dropdowns.forEach(function (item) {
      if (item === except) return;
      item.classList.remove('is-open');
      var btn = item.querySelector('.nav__link');
      if (btn && btn.tagName === 'BUTTON') btn.setAttribute('aria-expanded', 'false');
    });
  }

  dropdowns.forEach(function (item) {
    var trigger = item.querySelector('.nav__link');
    var panel = item.querySelector('.drop');
    if (!trigger || !panel) return;

    var closeTimer = null;

    function open() {
      window.clearTimeout(closeTimer);
      closeAll(item);
      item.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
    }
    function close() {
      item.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }
    function scheduleClose() {
      window.clearTimeout(closeTimer);
      closeTimer = window.setTimeout(close, 160);
    }

    // Pointer (desktop only — coarse pointers use click instead)
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
      item.addEventListener('mouseenter', open);
      item.addEventListener('mouseleave', scheduleClose);
    }

    trigger.addEventListener('click', function (e) {
      e.preventDefault();
      if (item.classList.contains('is-open')) { close(); } else { open(); }
    });

    // Keyboard: close on Escape, and when focus leaves the group
    item.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { close(); trigger.focus(); }
    });
    item.addEventListener('focusout', function (e) {
      if (!item.contains(e.relatedTarget)) close();
    });
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-dropdown]')) closeAll(null);
  });

  /* -------------------------------------------------------------
     Mobile navigation
     ------------------------------------------------------------- */
  var toggle = document.querySelector('[data-nav-toggle]');
  var mobileNav = document.querySelector('[data-mobile-nav]');

  if (toggle && mobileNav) {
    var setMenu = function (open) {
      toggle.classList.toggle('is-active', open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      mobileNav.classList.toggle('is-open', open);
      document.body.classList.toggle('nav-locked', open);
      if (nav) nav.classList.toggle('is-open', open);
    };

    toggle.addEventListener('click', function () {
      setMenu(!mobileNav.classList.contains('is-open'));
    });

    // Close when a destination is chosen or the viewport grows
    mobileNav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setMenu(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && mobileNav.classList.contains('is-open')) setMenu(false);
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 1024 && mobileNav.classList.contains('is-open')) setMenu(false);
    });

    // Accordion sections
    Array.prototype.forEach.call(mobileNav.querySelectorAll('[data-accordion]'), function (row) {
      var btn = row.querySelector('.mnav__trigger');
      if (!btn) return;
      btn.addEventListener('click', function () {
        var open = row.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', String(open));
      });
    });
  }

  /* -------------------------------------------------------------
     Scroll reveals
     ------------------------------------------------------------- */
  var revealables = document.querySelectorAll('[data-reveal]');

  if (reduceMotion || !('IntersectionObserver' in window)) {
    Array.prototype.forEach.call(revealables, function (el) { el.classList.add('is-in'); });
  } else {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          observer.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 });

    Array.prototype.forEach.call(revealables, function (el) { observer.observe(el); });
  }

  /* -------------------------------------------------------------
     Project filter: client side, no reload
     ------------------------------------------------------------- */
  var filterBar = document.querySelector('[data-filters]');
  var folio = document.querySelector('[data-folio]');

  if (filterBar && folio) {
    var items = Array.prototype.slice.call(folio.querySelectorAll('[data-tags]'));
    var counter = filterBar.querySelector('[data-filter-count]');

    var apply = function (value) {
      var shown = 0;

      items.forEach(function (item) {
        var tags = (item.getAttribute('data-tags') || '').split(' ');
        var match = value === 'all' || tags.indexOf(value) !== -1;
        if (match) shown++;

        if (reduceMotion) {
          item.classList.toggle('is-hidden', !match);
          return;
        }
        // Fade out, then remove from flow, so the grid reflows smoothly.
        item.classList.add('is-filtering');
        window.setTimeout(function () {
          item.classList.toggle('is-hidden', !match);
          window.requestAnimationFrame(function () {
            item.classList.remove('is-filtering');
          });
        }, 180);
      });

      if (counter) {
        counter.textContent = shown + (shown === 1 ? ' project' : ' projects');
      }

      // Keep the address bar in step without adding a history entry per click.
      if (window.history && window.history.replaceState) {
        var url = window.location.pathname + (value === 'all' ? '' : '?filter=' + encodeURIComponent(value));
        window.history.replaceState(null, '', url);
      }
    };

    filterBar.addEventListener('click', function (e) {
      var btn = e.target.closest('.filters__btn');
      if (!btn) return;
      Array.prototype.forEach.call(filterBar.querySelectorAll('.filters__btn'), function (b) {
        b.classList.toggle('is-active', b === btn);
        b.setAttribute('aria-pressed', String(b === btn));
      });
      apply(btn.getAttribute('data-filter') || 'all');
    });

    // Honour ?filter= on load (the server also renders this state).
    var active = filterBar.querySelector('.filters__btn.is-active');
    if (active) apply(active.getAttribute('data-filter') || 'all');
  }

  /* -------------------------------------------------------------
     Contact form: inline validation before the server sees it.
     The server validates independently; this only saves a round trip.
     ------------------------------------------------------------- */
  var form = document.querySelector('[data-validate]');
  if (form) {
    var showError = function (field, message) {
      var wrap = field.closest('.field');
      if (!wrap) return;
      wrap.classList.add('has-error');
      var note = wrap.querySelector('.field__error');
      if (!note) {
        note = document.createElement('span');
        note.className = 'field__error';
        wrap.appendChild(note);
      }
      note.textContent = message;
    };

    var clearError = function (field) {
      var wrap = field.closest('.field');
      if (!wrap) return;
      wrap.classList.remove('has-error');
      var note = wrap.querySelector('.field__error');
      if (note) note.textContent = '';
    };

    form.addEventListener('submit', function (e) {
      var firstBad = null;

      Array.prototype.forEach.call(form.querySelectorAll('[required]'), function (field) {
        clearError(field);
        var value = (field.value || '').trim();

        if (!value) {
          showError(field, 'This field is required.');
          firstBad = firstBad || field;
        } else if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
          showError(field, 'Enter a valid email address.');
          firstBad = firstBad || field;
        } else if (field.name === 'message' && value.length < 20) {
          showError(field, 'Please give us a little more detail: at least 20 characters.');
          firstBad = firstBad || field;
        }
      });

      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
        firstBad.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
      }
    });

    form.addEventListener('input', function (e) {
      if (e.target.matches('input, textarea')) clearError(e.target);
    });
  }

  /* -------------------------------------------------------------
     Copy-to-clipboard for the article share row
     ------------------------------------------------------------- */
  var copyBtn = document.querySelector('[data-copy-link]');
  if (copyBtn && navigator.clipboard) {
    copyBtn.addEventListener('click', function (e) {
      e.preventDefault();
      navigator.clipboard.writeText(window.location.href).then(function () {
        var original = copyBtn.getAttribute('aria-label');
        copyBtn.setAttribute('aria-label', 'Link copied');
        copyBtn.classList.add('is-copied');
        window.setTimeout(function () {
          copyBtn.setAttribute('aria-label', original);
          copyBtn.classList.remove('is-copied');
        }, 2000);
      });
    });
  }
  /* -------------------------------------------------------------
     Theme: light / dark, shared with the Academy portal (gs-theme)
     ------------------------------------------------------------- */
  var root = document.documentElement;
  var darkQuery = window.matchMedia('(prefers-color-scheme: dark)');
  function currentTheme() {
    var set = root.getAttribute('data-theme');
    return set === 'dark' || set === 'light' ? set : (darkQuery.matches ? 'dark' : 'light');
  }
  function labelToggles() {
    var next = currentTheme() === 'dark' ? 'light' : 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
      b.setAttribute('aria-label', 'Switch to ' + next + ' theme');
    });
  }
  document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('gs-theme', next); } catch (e) {}
      labelToggles();
    });
  });
  labelToggles();

  /* -------------------------------------------------------------
     Cinematic banner: pointer light, gentle parallax, live EAT clock
     ------------------------------------------------------------- */
  var cine = document.querySelector('[data-cine]');
  if (cine) {
    var fine = window.matchMedia('(pointer: fine)').matches;
    if (!reduceMotion && fine) {
      var layers = Array.prototype.slice.call(cine.querySelectorAll('[data-depth]'));
      var tx = 0, ty = 0, cx = 0, cy = 0, raf = null;
      var step = function () {
        cx += (tx - cx) * 0.08;
        cy += (ty - cy) * 0.08;
        layers.forEach(function (el) {
          var d = parseFloat(el.getAttribute('data-depth')) || 0;
          el.style.transform = 'translate3d(' + (cx * d * 18).toFixed(2) + 'px,' + (cy * d * 12).toFixed(2) + 'px,0)';
        });
        raf = (Math.abs(tx - cx) > 0.001 || Math.abs(ty - cy) > 0.001) ? window.requestAnimationFrame(step) : null;
      };
      cine.addEventListener('pointermove', function (e) {
        var r = cine.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width;
        var py = (e.clientY - r.top) / r.height;
        tx = px - 0.5;
        ty = py - 0.5;
        cine.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
        cine.style.setProperty('--my', (py * 100).toFixed(1) + '%');
        if (!raf) raf = window.requestAnimationFrame(step);
      });
      cine.addEventListener('pointerleave', function () {
        tx = 0; ty = 0;
        if (!raf) raf = window.requestAnimationFrame(step);
      });
    }
  }
})();


/* =====================================================================
   Floating WhatsApp chat: open/close, typing then greeting, quick
   replies, composer. Sending opens wa.me with the message filled in.
   ===================================================================== */
(function () {
  'use strict';
  var root = document.querySelector('[data-wa]');
  if (!root) return;
  var panel = root.querySelector('.wa__panel');
  var fab = root.querySelector('[data-wa-toggle]');
  var body = root.querySelector('[data-wa-body]');
  var typing = root.querySelector('[data-wa-typing]');
  var greet = root.querySelector('[data-wa-greet]');
  var chips = root.querySelector('[data-wa-chips]');
  var form = root.querySelector('[data-wa-form]');
  var text = root.querySelector('[data-wa-text]');
  var send = form ? form.querySelector('.wa__send') : null;
  var teaser = root.querySelector('[data-wa-teaser]');
  var number = root.getAttribute('data-number');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var greeted = false;
  var store = {
    get: function (k) { try { return window.sessionStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { window.sessionStorage.setItem(k, v); } catch (e) { /* private mode */ } }
  };

  function clock() {
    var d = new Date();
    return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
  }
  function scrollDown() { body.scrollTop = body.scrollHeight; }
  function syncSend() { if (send) send.disabled = !text.value.trim(); }

  function greetNow() {
    greeted = true;
    typing.hidden = true;
    greet.hidden = false;
    greet.querySelector('[data-wa-time]').textContent = clock();
    chips.hidden = false;
    scrollDown();
  }

  function open() {
    if (root.classList.contains('is-open')) return;
    if (teaser) teaser.hidden = true;
    panel.hidden = false;
    // next frame so the entrance transition runs
    requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.add('is-open'); }); });
    fab.setAttribute('aria-expanded', 'true');
    root.classList.add('is-seen');
    store.set('wa-seen', '1');
    if (!greeted) {
      if (reduce) greetNow(); else { typing.hidden = false; setTimeout(greetNow, 1100); }
    }
    setTimeout(function () { if (window.matchMedia('(hover: hover)').matches) text.focus({ preventScroll: true }); }, 200);
  }

  function close() {
    root.classList.remove('is-open');
    fab.setAttribute('aria-expanded', 'false');
    setTimeout(function () { if (!root.classList.contains('is-open')) panel.hidden = true; }, reduce ? 0 : 320);
    fab.focus({ preventScroll: true });
  }

  function deliver(message) {
    var msg = message.trim();
    if (!msg) { text.focus(); return; }
    var bubble = document.createElement('div');
    bubble.className = 'wa__msg wa__msg--out';
    var p = document.createElement('p'); p.textContent = msg;
    var t = document.createElement('time'); t.textContent = clock();
    bubble.appendChild(p); bubble.appendChild(t);
    chips.hidden = true;
    body.appendChild(bubble);
    var status = document.createElement('p');
    status.className = 'wa__status';
    status.textContent = 'Opening WhatsApp…';
    body.appendChild(status);
    scrollDown();
    text.value = ''; text.style.height = ''; syncSend();
    var url = 'https://wa.me/' + number + '?text=' + encodeURIComponent(msg);
    // Open inside the tap/click itself so phones do not block it.
    var w = window.open(url, '_blank');
    if (w) { try { w.opener = null; } catch (err) { /* cross-origin */ } }
    else { window.location.href = url; }   // pop-ups blocked: continue in this tab
    setTimeout(function () { status.textContent = 'Continued in WhatsApp. You can come back here any time.'; }, reduce ? 0 : 600);
  }

  fab.addEventListener('click', function () { root.classList.contains('is-open') ? close() : open(); });
  root.querySelector('[data-wa-close]').addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('is-open')) close(); });

  chips.addEventListener('click', function (e) {
    var chip = e.target.closest('[data-wa-chip]');
    if (!chip) return;
    var preset = chip.getAttribute('data-wa-chip');
    if (preset) { deliver(preset); return; }
    text.focus();
  });

  form.addEventListener('submit', function (e) { e.preventDefault(); deliver(text.value); });
  text.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); deliver(text.value); }
  });
  text.addEventListener('input', function () {
    text.style.height = 'auto';
    text.style.height = Math.min(text.scrollHeight, 120) + 'px';
    syncSend();
  });
  syncSend();

  // A gentle teaser once per visit, after the visitor has had time to read.
  if (store.get('wa-seen')) {
    root.classList.add('is-seen');
  } else if (teaser && !store.get('wa-teased')) {
    setTimeout(function () {
      if (root.classList.contains('is-open') || document.body.classList.contains('nav-locked')) return;
      teaser.hidden = false;
      store.set('wa-teased', '1');
    }, 14000);
    teaser.querySelector('[data-wa-teaser-close]').addEventListener('click', function () { teaser.hidden = true; });
    teaser.querySelector('[data-wa-open]').addEventListener('click', open);
  }
})();
