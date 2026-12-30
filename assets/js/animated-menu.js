/* WP Pro Media Widgets for Elementor — Animated Menu */
(function () {
  'use strict';

  var openMenu = null;
  var CHEVRON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';

  function ms(el) {
    var v = getComputedStyle(el).getPropertyValue('--am-dur').trim();
    var n = parseFloat(v);
    if (isNaN(n)) return 550;
    return /ms$/.test(v) ? n : (/s$/.test(v) ? n * 1000 : n);
  }

  function focusables(root) {
    return [].filter.call(
      root.querySelectorAll('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])'),
      function (el) { return (el.offsetWidth || el.offsetHeight || el.getClientRects().length) && getComputedStyle(el).visibility !== 'hidden'; }
    );
  }

  function inEditor() {
    return document.body && document.body.classList.contains('elementor-editor-active');
  }

  function init(wrap) {
    if (!wrap || wrap.__wppmwAm) return;
    var id = wrap.getAttribute('data-panel');
    var panel = wrap.querySelector('.wppmw-am-panel') || document.getElementById(id);
    if (!panel) return;
    wrap.__wppmwAm = true;

    // Elementor re-renders a widget on every change: drop the old copy of this panel left in <body>.
    [].forEach.call(document.querySelectorAll('.wppmw-am-panel[data-for="' + panel.getAttribute('data-for') + '"]'), function (p) {
      if (p !== panel) p.remove();
    });
    document.body.appendChild(panel);
    panel.removeAttribute('hidden');

    var toggle = wrap.querySelector('.wppmw-am__toggle');
    var close = panel.querySelector('.wppmw-am__close');
    var box = panel.querySelector('.wppmw-am-panel__box');
    var list = panel.querySelector('.wppmw-am-list');
    var extra = panel.querySelector('.wppmw-am-extra');
    var labelOpen = toggle.querySelector('.wppmw-am__label-open');
    var isOpen = false;
    var timer = null;

    // Items come in one by one: index each top-level item, the block under the menu comes last.
    var n = 0;
    if (list) {
      [].forEach.call(list.children, function (li) {
        li.style.setProperty('--i', n++);
        if (panel.getAttribute('data-items') === 'mask') {
          var a = li.querySelector(':scope > a');
          if (a && !a.querySelector('.wppmw-am-mask')) a.innerHTML = '<span class="wppmw-am-mask"><span>' + a.innerHTML + '</span></span>';
        }
      });
    }
    if (extra) extra.style.setProperty('--i', n);

    // Sub-menus: a small button next to the parent opens them under it.
    if (list) {
      [].forEach.call(list.querySelectorAll('li.menu-item-has-children, li.page_item_has_children'), function (li, k) {
        var sub = li.querySelector(':scope > .sub-menu, :scope > .children');
        var a = li.querySelector(':scope > a');
        if (!sub || !a) return;
        var holder = document.createElement('div');
        holder.className = 'wppmw-am-sub';
        sub.id = sub.id || id + '-sub-' + k;
        sub.parentNode.insertBefore(holder, sub);
        holder.appendChild(sub);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'wppmw-am-sub-toggle';
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-controls', sub.id);
        btn.setAttribute('aria-label', (a.textContent || '').trim());
        btn.innerHTML = CHEVRON;
        a.insertAdjacentElement('afterend', btn);
        var flip = function () {
          var on = btn.getAttribute('aria-expanded') !== 'true';
          btn.setAttribute('aria-expanded', on ? 'true' : 'false');
          holder.classList.toggle('is-open', on);
        };
        btn.addEventListener('click', flip);
        // A parent item without a real link opens its sub-menu instead.
        var href = a.getAttribute('href');
        if (!href || href === '#') {
          a.addEventListener('click', function (e) { e.preventDefault(); flip(); });
          a.__wppmwParent = true;
        }
        if (li.classList.contains('current-menu-ancestor') || li.classList.contains('current-menu-parent')) flip();
      });
    }

    function place() {
      var r = toggle.getBoundingClientRect();
      close.style.left = r.left + 'px';
      close.style.top = r.top + 'px';
      close.style.width = r.width + 'px';
      close.style.height = r.height + 'px';
      var cx = r.left + r.width / 2;
      var cy = r.top + r.height / 2;
      var w = window.innerWidth;
      var h = window.innerHeight;
      var rad = Math.ceil(Math.sqrt(Math.pow(Math.max(cx, w - cx), 2) + Math.pow(Math.max(cy, h - cy), 2))) + 2;
      panel.style.setProperty('--am-x', cx + 'px');
      panel.style.setProperty('--am-y', cy + 'px');
      panel.style.setProperty('--am-r', rad + 'px');
    }

    function lock(on) {
      var html = document.documentElement;
      if (on) {
        var sb = window.innerWidth - html.clientWidth;
        if (sb > 0) document.body.style.paddingRight = sb + 'px';
        html.classList.add('wppmw-am-lock');
      } else {
        html.classList.remove('wppmw-am-lock');
        document.body.style.paddingRight = '';
      }
    }

    function setOpen(on, opts) {
      opts = opts || {};
      if (on === isOpen) return;
      isOpen = on;
      clearTimeout(timer);
      if (on) {
        if (openMenu && openMenu !== api) openMenu.close({ noFocus: true });
        openMenu = api;
        place();
        wrap.classList.add('is-open');
        panel.classList.add('is-open');
        void panel.offsetWidth; // start the morph from the hamburger
        close.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        if (!opts.silent) {
          lock(true);
          timer = setTimeout(function () {
            var f = focusables(box);
            (f[0] || close).focus({ preventScroll: true });
          }, Math.min(ms(panel) * 0.6, 400));
        }
      } else {
        if (openMenu === api) openMenu = null;
        panel.classList.remove('is-open');
        close.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        lock(false);
        var back = !opts.noFocus;
        // Focus goes back to the menu button once it is visible again.
        if (back) close.blur();
        timer = setTimeout(function () {
          wrap.classList.remove('is-open');
          if (back) toggle.focus({ preventScroll: true });
        }, ms(panel));
      }
    }

    var api = {
      open: function (o) { setOpen(true, o); },
      close: function (o) { setOpen(false, o); },
      toggle: function () { setOpen(!isOpen); },
      panel: panel
    };
    wrap.__wppmwAmApi = api;

    toggle.addEventListener('click', function () { setOpen(!isOpen); });
    close.addEventListener('click', function () { setOpen(false); });
    if (labelOpen) close.setAttribute('aria-label', labelOpen.textContent || close.getAttribute('aria-label'));

    var shade = panel.querySelector('.wppmw-am-panel__shade');
    if (shade) shade.addEventListener('click', function () { setOpen(false); });
    // Click on an empty part of a full-screen panel does nothing; on the shade (drawer, sheet, drop-down) it closes.

    panel.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[href]');
      if (!a || a.__wppmwParent || !panel.contains(a)) return;
      if (panel.getAttribute('data-close-on-click') !== 'no') setOpen(false, { noFocus: true });
    });

    panel.addEventListener('keydown', function (e) {
      if (!isOpen) return;
      if (e.key === 'Escape' || e.key === 'Esc') { e.preventDefault(); setOpen(false); return; }
      if (e.key !== 'Tab') return;
      var f = [close].concat(focusables(box));
      var first = f[0];
      var last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });

    window.addEventListener('resize', function () { if (isOpen) place(); });
    window.addEventListener('scroll', function () { if (isOpen) place(); }, { passive: true });

    // Bottom sheet: drag the sheet down to close it.
    if (panel.getAttribute('data-style') === 'sheet' && box) {
      var y0 = null;
      var dy = 0;
      box.addEventListener('touchstart', function (e) {
        if (box.scrollTop > 0) { y0 = null; return; }
        y0 = e.touches[0].clientY; dy = 0;
      }, { passive: true });
      box.addEventListener('touchmove', function (e) {
        if (y0 === null) return;
        dy = Math.max(0, e.touches[0].clientY - y0);
        if (dy > 0) { box.style.transition = 'none'; box.style.transform = 'translateY(' + dy + 'px)'; }
      }, { passive: true });
      box.addEventListener('touchend', function () {
        if (y0 === null) return;
        box.style.transition = '';
        box.style.transform = '';
        if (dy > Math.min(120, box.offsetHeight * 0.25)) setOpen(false);
        y0 = null;
      });
    }

    // Editor: keep it open for styling when asked, and remove the panel once the widget is deleted.
    if (inEditor()) {
      if (panel.getAttribute('data-editor-open') === 'yes') setTimeout(function () { setOpen(true, { silent: true }); }, 30);
      var watch = setInterval(function () {
        if (!document.contains(wrap)) {
          clearInterval(watch);
          if (isOpen) lock(false);
          if (document.querySelectorAll('.wppmw-am[data-panel="' + id + '"]').length === 0 || panel.__wppmwOwner === wrap) panel.remove();
        }
      }, 1000);
      panel.__wppmwOwner = wrap;
    }
  }

  function initAll(scope) {
    var s = scope || document;
    if (s.classList && s.classList.contains('wppmw-am')) { init(s); return; }
    [].forEach.call(s.querySelectorAll('.wppmw-am[data-wppmw="animated-menu"]'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-animated-menu.default', function ($el) {
        initAll($el && $el[0] ? $el[0] : document);
      });
    }
  });

  window.WppAnimatedMenu = { init: init, initAll: initAll };
})();
