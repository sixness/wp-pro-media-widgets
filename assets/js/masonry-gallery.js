/* WP Pro Media Widgets for Elementor — Masonry Gallery */
(function () {
  'use strict';

  function init(root) {
    if (!root || root.getAttribute('data-wppmw-ready')) return;
    var grid = root.querySelector('.wppmw-mg__grid');
    if (!grid) return;
    root.setAttribute('data-wppmw-ready', '1');
    var items = [].slice.call(grid.children);
    var buttons = [].slice.call(root.querySelectorAll('.wppmw-mg__f'));
    var flush = root.getAttribute('data-flush') === 'yes';
    var filter = '', lastW = 0;

    function on(el) { return filter === '' || (' ' + el.getAttribute('data-in') + ' ').indexOf(' ' + filter + ' ') > -1; }
    function wide(el) { return filter === '' && el.classList.contains('is-full'); } // full rows belong to the whole gallery; in a filter every tile is one column
    function shown() { return items.filter(on); }

    function layout() {
      var W = grid.clientWidth;
      if (!W) return;
      lastW = W;
      var cs = getComputedStyle(root);
      var gap = parseFloat(cs.getPropertyValue('--wppmw-mg-gap')) || 0;
      var list = shown();
      var cols = Math.max(1, Math.min(parseInt(cs.getPropertyValue('--wppmw-mg-cols'), 10) || 3, 12));
      if (list.length < cols) cols = Math.max(list.length, Math.min(cols, 2)); // a short filter fills the width
      var cw = (W - gap * (cols - 1)) / cols;
      root.classList.add('is-ready');

      // 1. widths, then caption heights (read together, so the page is measured once)
      list.forEach(function (el) { el.style.width = (wide(el) ? W : cw) + 'px'; });
      var under = root.getAttribute('data-captions') === 'under';
      var caps = list.map(function (el) { var c = under && el.querySelector('.wppmw-mg__cap'); return c ? c.offsetHeight : 0; });

      // 2. shortest column first; a full row closes the block above it
      var y = 0, block = [], col = [], k;
      function start() { block = []; col = []; for (k = 0; k < cols; k++) { block.push([]); col.push(0); } }
      function close(last) {
        var used = col.filter(function (h) { return h > 0; });
        if (!used.length) return;
        var full = used.length === cols;
        var target = used.reduce(function (a, b) { return a + b; }, 0) / used.length; // the columns meet at their average
        block.forEach(function (c, ci) {
          if (!c.length) return;
          var fixed = gap * (c.length - 1), media = 0;
          c.forEach(function (t) { fixed += t.cap; media += t.h; });
          var f = flush && full ? (target - fixed) / media : 1;
          if (f < 0.72 || f > 1.38) f = 1; // too much to trim: leave this column as it is
          var yy = y;
          c.forEach(function (t) { place(t.el, ci * (cw + gap), yy, t.h * f); yy += t.h * f + t.cap + gap; });
          col[ci] = yy - gap - y;
        });
        y += Math.max.apply(null, col) + (last ? 0 : gap);
      }
      function place(el, x, top, h) {
        el.style.transform = 'translate(' + x.toFixed(2) + 'px,' + top.toFixed(2) + 'px)';
        (el._box || (el._box = el.firstElementChild)).style.height = h.toFixed(2) + 'px';
      }
      start();
      list.forEach(function (el, i) {
        var r = parseFloat(el.getAttribute('data-r')) || 1.5;
        if (wide(el)) {
          close(false); start();
          var h = Math.min(W / r, Math.max(window.innerHeight * 0.86, 320));
          place(el, 0, y, h);
          y += h + caps[i] + (i < list.length - 1 ? gap : 0);
          return;
        }
        var c = col.indexOf(Math.min.apply(null, col));
        block[c].push({ el: el, h: cw / r, cap: caps[i] });
        col[c] += (col[c] ? gap : 0) + cw / r + caps[i];
      });
      close(true);
      grid.style.height = y.toFixed(2) + 'px';
    }

    function quiet(fn) { // no movement on first layout and on resize
      root.classList.add('no-anim');
      fn();
      void root.offsetWidth;
      requestAnimationFrame(function () { root.classList.remove('no-anim'); });
    }

    // photos without a stored size: read it from the file
    items.forEach(function (el) {
      if (el.getAttribute('data-r')) return;
      var img = el.querySelector('img');
      if (!img) return;
      var set = function () { if (img.naturalWidth) { el.setAttribute('data-r', img.naturalWidth / img.naturalHeight); quiet(layout); } };
      if (img.complete && img.naturalWidth) el.setAttribute('data-r', img.naturalWidth / img.naturalHeight); else { img.loading = 'eager'; img.addEventListener('load', set); }
    });

    quiet(layout);
    if ('ResizeObserver' in window) new ResizeObserver(function () { if (Math.abs(grid.clientWidth - lastW) > 0.5) quiet(layout); }).observe(root);
    else window.addEventListener('resize', function () { quiet(layout); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { quiet(layout); }); // caption heights

    /* ---------- Fade in ---------- */
    if (root.getAttribute('data-reveal') === 'yes' && 'IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-seen'); io.unobserve(e.target); } });
      }, { rootMargin: '0px 0px -6% 0px' });
      items.forEach(function (el) { io.observe(el); });
    } else items.forEach(function (el) { el.classList.add('is-seen'); });

    /* ---------- Filter ---------- */
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        filter = b.getAttribute('data-f');
        buttons.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        items.forEach(function (el) {
          var out = !on(el);
          if (out) stop(el);
          el.classList.toggle('is-out', out);
          if (out) el.setAttribute('inert', ''); else el.removeAttribute('inert');
          auto(el);
        });
        layout();
      });
    });

    /* ---------- Videos that play by themselves: muted, only on screen ---------- */
    function auto(el) {
      var a = el._auto;
      if (!a) return;
      var run = el._seen && !el._live && !el.classList.contains('is-out'), m = el._clip;
      if (!m) {
        if (!run) return;
        var file = a.getAttribute('data-kind') === 'video';
        m = el._clip = document.createElement(file ? 'video' : 'iframe');
        m.className = 'wppmw-mg__clip';
        m.setAttribute('aria-hidden', 'true');
        m.tabIndex = -1;
        var ready = function () { a.classList.add('is-playing'); };
        if (file) { m.muted = true; m.loop = true; m.playsInline = true; m.addEventListener('playing', ready); }
        else { m.title = 'Video'; m.setAttribute('allow', 'autoplay; picture-in-picture'); m.addEventListener('load', function () { setTimeout(function () { ready(); auto(el); }, 500); }); }
        m.src = a.getAttribute('data-auto');
        a.insertBefore(m, a.querySelector('.wppmw-mg__play'));
      }
      if (m.play) { if (run) { var p = m.play(); if (p && p.catch) p.catch(function () {}); } else m.pause(); return; }
      if (!m.contentWindow) return;
      var msg = m.src.indexOf('vimeo') > -1 ? { method: run ? 'play' : 'pause' } : { event: 'command', func: run ? 'playVideo' : 'pauseVideo', args: [] };
      try { m.contentWindow.postMessage(JSON.stringify(msg), '*'); } catch (x) {}
    }
    if ('IntersectionObserver' in window && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
      var vo = new IntersectionObserver(function (es) { es.forEach(function (e) { e.target._seen = e.isIntersecting; auto(e.target); }); });
      items.forEach(function (el) { var a = el.querySelector('a[data-auto]'); if (a) { el._auto = a; vo.observe(el); } });
    }

    /* ---------- Play in place ---------- */
    function stop(el) {
      if (!el._live) return;
      el.replaceChild(el._link, el._live);
      el._box = el._link;
      el._link.style.height = el._live.style.height;
      el._live = null;
      auto(el);
    }
    function play(el, a) {
      items.forEach(stop); // one player at a time
      var box = document.createElement('div'), m;
      box.className = 'wppmw-mg__open wppmw-mg__live';
      box.style.height = a.style.height;
      if (a.getAttribute('data-kind') === 'video') {
        m = document.createElement('video');
        m.src = a.getAttribute('data-src'); m.controls = true; m.autoplay = true; m.playsInline = true;
      } else {
        m = document.createElement('iframe');
        m.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
        m.setAttribute('allowfullscreen', '');
        m.referrerPolicy = 'strict-origin-when-cross-origin';
        m.title = a.getAttribute('aria-label') || 'Video';
        m.src = a.getAttribute('data-src');
      }
      box.appendChild(m);
      el._link = a; el._live = box; el._box = box;
      el.replaceChild(box, a);
      m.focus();
    }

    /* ---------- Click ---------- */
    root.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a.wppmw-mg__open');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
      var inline = root.getAttribute('data-videos') === 'inline', isVideo = a.getAttribute('data-kind') !== 'image';
      if (!(inline && isVideo) && !window.WPPMWLightbox) return; // no lightbox script: the link opens the file
      e.preventDefault();
      e.stopPropagation(); // keep page transitions and other link handlers from following the link
      if (inline && isVideo) { play(a.parentNode, a); return; }
      var links = shown().map(function (el) { return el.querySelector('a.wppmw-mg__open'); }).filter(function (l) { return l && !(inline && l.getAttribute('data-kind') !== 'image'); });
      var list = links.map(function (l) {
        var cap = l.parentNode.querySelector('.wppmw-mg__cap');
        return { type: l.getAttribute('data-kind'), src: l.getAttribute('data-src'), alt: l.getAttribute('data-alt') || '', ratio: l.parentNode.getAttribute('data-r'), caption: cap ? cap.textContent : '', label: l.getAttribute('aria-label') };
      });
      var i = links.indexOf(a);
      window.WPPMWLightbox.open({ type: list[i].type, src: list[i].src, alt: list[i].alt, ratio: list[i].ratio, label: list[i].label, caption: list[i].caption, bg: getComputedStyle(root).getPropertyValue('--wppmw-mg-lb').trim(), gallery: list, index: i, opener: a });
    }, true); // capture: runs before handlers bound to the link itself
  }

  function initAll(scope) {
    var s = scope || document;
    if (s.classList && s.classList.contains('wppmw-mg')) { init(s); return; }
    [].forEach.call(s.querySelectorAll('.wppmw-mg'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  // Elementor editor, popups and loop items rendered later
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-masonry-gallery.default', function ($el) {
        initAll($el && $el[0] ? $el[0] : document);
      });
    }
  });

  window.WppMasonryGallery = { init: init, initAll: initAll };
})();
