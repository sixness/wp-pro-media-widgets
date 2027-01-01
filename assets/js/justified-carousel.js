/* WP Pro Media Widgets for Elementor — Justified Media Carousel */
(function () {
  'use strict';

  // Loads Vimeo/YouTube iframes when they come near the visible part of the track, and plays MP4s only while
  // visible. Returns watch(nodes) so items added later (loop copies) are handled too.
  function lazyMedia(root, track) {
    var hasIO = 'IntersectionObserver' in window;
    function load(el) {
      if (el.dataset.wppmwLoaded) return;
      el.dataset.wppmwLoaded = '1';
      var f = document.createElement('iframe');
      f.src = el.getAttribute('data-wppmw-src');
      f.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture');
      f.setAttribute('tabindex', '-1');
      f.setAttribute('title', el.getAttribute('data-wppmw-title') || 'Video');
      f.addEventListener('load', function () { setTimeout(function () { f.classList.add('is-ready'); }, 400); });
      el.appendChild(f);
    }
    var io = null, vo = null, pending = [], started = false;
    if (hasIO) {
      vo = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          var v = e.target;
          if (e.isIntersecting) { var p = v.play(); if (p && p.catch) p.catch(function () {}); } else { v.pause(); }
        });
      }, { rootMargin: '200px 400px' });
      // 1) wait until the carousel is near the viewport, 2) then load videos within ~1 screen of the track's visible area
      var near = new IntersectionObserver(function (entries) {
        if (!entries.some(function (e) { return e.isIntersecting; })) return;
        near.disconnect();
        started = true;
        io = new IntersectionObserver(function (es) {
          es.forEach(function (e) { if (e.isIntersecting) { load(e.target); io.unobserve(e.target); } });
        }, { root: track, rootMargin: '0px 100% 0px 100%' });
        pending.forEach(function (el) { io.observe(el); });
        pending = [];
      }, { rootMargin: '400px 0px' });
      near.observe(root);
    }
    return function watch(nodes) {
      nodes.forEach(function (n) {
        [].forEach.call(n.querySelectorAll('[data-wppmw-src]'), function (el) {
          if (!hasIO) load(el); else if (started) io.observe(el); else pending.push(el);
        });
        [].forEach.call(n.querySelectorAll('video'), function (v) { v.muted = true; if (vo) vo.observe(v); });
      });
    };
  }

  // distance from the widget to each screen edge, for "Stretch to screen edge"
  function bleed(root) {
    var mode = root.getAttribute('data-bleed');
    if (mode !== 'both' && mode !== 'right') return;
    function measure() {
      var r = root.getBoundingClientRect();
      var vw = document.documentElement.clientWidth;
      root.style.setProperty('--wppmw-bl', Math.max(0, Math.round(r.left)) + 'px');
      root.style.setProperty('--wppmw-br', Math.max(0, Math.round(vw - r.right)) + 'px');
    }
    measure();
    window.addEventListener('resize', measure);
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(root);
  }

  function init(root) {
    if (!root || root.dataset.wppmwReady) return;
    root.dataset.wppmwReady = '1';
    var track = root.querySelector('.wppmw__track');
    var real = [].slice.call(track.children);
    var N = real.length;
    var items = real.slice();
    var prev = root.querySelector('.wppmw__arrow--prev');
    var next = root.querySelector('.wppmw__arrow--next');
    var dotsWrap = root.querySelector('.wppmw__dots');
    var loop = root.getAttribute('data-loop') !== 'no';
    var infinite = loop && N > 1; // endless: copies of the items on both sides, re-centred after every move
    var center = root.getAttribute('data-align') === 'center';
    var dots = [];
    var first = 0; // index of the first real item in `items`
    var copies = 0;

    bleed(root);
    var watch = lazyMedia(root, track);

    function cs() { return getComputedStyle(track); }
    // scroll position that puts item i at the snap point (respects side padding / bleed); not clamped
    function rawLeft(i) {
      var it = items[i], c = cs();
      var spl = parseFloat(c.scrollPaddingLeft) || 0, spr = parseFloat(c.scrollPaddingRight) || 0;
      var x = it.getBoundingClientRect().left - track.getBoundingClientRect().left - track.clientLeft + track.scrollLeft - spl;
      if (center) x -= (track.clientWidth - spl - spr - it.offsetWidth) / 2;
      return x;
    }
    function itemLeft(i) { return Math.max(0, Math.min(rawLeft(i), track.scrollWidth - track.clientWidth)); }
    function current() {
      var sl = track.scrollLeft, best = 0, d = Infinity;
      for (var i = 0; i < items.length; i++) {
        var dd = Math.abs(itemLeft(i) - sl);
        if (dd < d - 1) { d = dd; best = i; }
      }
      return best;
    }
    function realIndex(i) { return infinite ? (((i - first) % N) + N) % N : i; }
    function atEnd() { return track.scrollLeft >= track.scrollWidth - track.clientWidth - 2; }

    // instant scroll (no smooth animation, no snapping) — used for the invisible loop jump
    function jumpTo(x) {
      track.style.scrollBehavior = 'auto';
      track.style.scrollSnapType = 'none';
      track.scrollLeft = x;
      void track.offsetWidth;
      track.style.scrollSnapType = '';
      track.style.scrollBehavior = '';
    }

    /* ---------- endless loop: copies ---------- */
    function setWidth() { return rawLeft(first + N) - rawLeft(first); }
    function cloneSet() {
      var frag = document.createDocumentFragment(), made = [];
      real.forEach(function (it) {
        var c = it.cloneNode(true);
        c.classList.add('is-clone');
        c.setAttribute('aria-hidden', 'true');
        c.setAttribute('inert', '');
        c.removeAttribute('id');
        [].forEach.call(c.querySelectorAll('a, button, [tabindex]'), function (el) { el.setAttribute('tabindex', '-1'); });
        frag.appendChild(c);
        made.push(c);
      });
      return { frag: frag, nodes: made };
    }
    function ensureCopies() {
      if (!infinite) return;
      var realW = real[N - 1].getBoundingClientRect().right - real[0].getBoundingClientRect().left;
      var need = realW > 1 ? Math.max(2, Math.ceil((track.clientWidth + 1) / realW) + 1) : 2;
      need = Math.min(need, 20);
      if (need <= copies) return;
      var keep = copies ? realIndex(current()) : 0;
      var added = [];
      for (var k = copies; k < need; k++) {
        var before = cloneSet(), after = cloneSet();
        track.insertBefore(before.frag, track.firstChild);
        track.appendChild(after.frag);
        added = added.concat(before.nodes, after.nodes);
      }
      copies = need;
      items = [].slice.call(track.children);
      first = copies * N;
      watch(added);
      jumpTo(itemLeft(first + keep));
    }
    // after a move ends: if we're on a copy, jump to the same spot among the real items
    function recenter() {
      if (!infinite || dragging || touching) return;
      var c = current();
      if (c >= first && c < first + N) return;
      var shift = c < first ? N : -N;
      var w = setWidth();
      jumpTo(track.scrollLeft + (shift > 0 ? w : -w));
    }

    var target = null, targetTimer;
    function go(i) {
      if (infinite) {
        i = Math.max(0, Math.min(i, items.length - 1)); // fast clicks run into the copies; re-centred when it stops
      } else {
        if (i < 0) i = loop ? items.length - 1 : 0;
        if (i >= items.length) i = loop ? 0 : items.length - 1;
      }
      target = i;
      clearTimeout(targetTimer);
      targetTimer = setTimeout(function () { target = null; update(); }, 800);
      track.scrollTo({ left: itemLeft(i), behavior: 'smooth' });
    }
    function base() { return target !== null ? target : current(); }
    function lastReachable() {
      for (var i = 0; i < items.length; i++) { if (itemLeft(i) >= track.scrollWidth - track.clientWidth - 2) return i; }
      return items.length - 1;
    }
    function update() {
      var c = infinite ? realIndex(target !== null ? target : current()) : (atEnd() ? items.length - 1 : current());
      dots.forEach(function (d, i) { d.classList.toggle('is-active', i === c); d.setAttribute('aria-current', i === c ? 'true' : 'false'); });
      if (!loop) {
        if (prev) prev.disabled = track.scrollLeft <= 2;
        if (next) next.disabled = atEnd();
      }
    }

    if (dotsWrap) {
      var shape = dotsWrap.querySelector('template');
      shape = shape ? shape.innerHTML : '';
      dotsWrap.innerHTML = '';
      real.forEach(function (_, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'wppmw__dot';
        b.innerHTML = shape;
        b.setAttribute('aria-label', 'Go to item ' + (i + 1));
        b.addEventListener('click', function () {
          if (!infinite) { go(i); return; }
          // the nearest copy of item i, so the carousel moves the short way
          var c = base(), r = realIndex(c), d = i - r;
          if (d > N / 2) d -= N; else if (d < -N / 2) d += N;
          go(c + d);
        });
        dotsWrap.appendChild(b);
        dots.push(b);
      });
    }
    if (prev) prev.addEventListener('click', function () {
      if (infinite) { go(base() - 1); return; }
      var b = target !== null ? target : (atEnd() ? lastReachable() : current());
      go(b - 1);
    });
    function goNext(auto) {
      if (infinite) { go(base() + 1); return; }
      var b = base();
      if (target === null && atEnd()) { go(loop || auto ? 0 : items.length - 1); return; }
      if (b + 1 > lastReachable()) { go(loop || auto ? 0 : lastReachable()); return; }
      go(b + 1);
    }
    if (next) next.addEventListener('click', function () { goNext(false); });

    // a move has ended when scrolling stops (scrollend where supported, otherwise a short pause)
    var raf, settleTimer, touching = false, dragging = false;
    function settled() {
      clearTimeout(settleTimer);
      if (dragging || touching) return;
      target = null; // the move has finished
      clearTimeout(targetTimer);
      recenter();
      update();
    }
    track.addEventListener('scroll', function () {
      cancelAnimationFrame(raf); raf = requestAnimationFrame(update);
      clearTimeout(settleTimer); settleTimer = setTimeout(settled, 160);
    }, { passive: true });
    if ('onscrollend' in window) track.addEventListener('scrollend', settled);
    track.addEventListener('touchstart', function () { touching = true; }, { passive: true });
    track.addEventListener('touchend', function () { touching = false; clearTimeout(settleTimer); settleTimer = setTimeout(settled, 160); }, { passive: true });
    track.addEventListener('touchcancel', function () { touching = false; }, { passive: true });
    var resizeTimer;
    window.addEventListener('resize', function () {
      update();
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () {
        if (!infinite) return;
        ensureCopies();
        jumpTo(itemLeft(first + realIndex(current())));
      }, 200);
    });
    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); next && next.click(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev && prev.click(); }
    });

    // mouse drag (touch uses native scrolling)
    var down = false, sx = 0, ss = 0, moved = false;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      down = true; moved = false; sx = e.clientX; ss = track.scrollLeft;
    });
    window.addEventListener('pointermove', function (e) {
      if (!down) return;
      var dx = e.clientX - sx;
      if (!moved && Math.abs(dx) > 5) { moved = true; dragging = true; root.classList.add('is-dragging'); }
      if (moved) track.scrollLeft = ss - dx;
    });
    window.addEventListener('pointerup', function () {
      if (!down) return;
      down = false;
      if (moved) {
        dragging = false;
        root.classList.remove('is-dragging');
        target = null;
        go(current());
      }
    });
    track.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    track.addEventListener('dragstart', function (e) { e.preventDefault(); });

    /* ---------- Float: the arrow goes where the mouse is ---------- */
    var floater = root.querySelector('.wppmw__float');
    var canFloat = floater && N > 1 && window.matchMedia && window.matchMedia('(hover:hover) and (pointer:fine)').matches;
    if (canFloat) {
      var icon = floater.firstElementChild;
      // a link or button keeps its own click and the normal pointer
      var free = function (e) { return e.pointerType !== 'touch' && track.contains(e.target) && !e.target.closest('a,button,input,select,textarea,summary,[role="button"]'); };
      var isNext = function (e) { var r = floater.getBoundingClientRect(); return e.clientX >= r.left + r.width / 2; };
      var follow = function (e) {
        var on = free(e), r = floater.getBoundingClientRect(), fwd = isNext(e);
        root.classList.toggle('is-floating', on);
        if (!on) return;
        icon.style.left = (e.clientX - r.left) + 'px';
        icon.style.top = (e.clientY - r.top) + 'px';
        floater.classList.toggle('is-next', fwd);
        floater.classList.toggle('is-end', !!(fwd ? next : prev).disabled);
      };
      root.addEventListener('pointermove', follow, { passive: true });
      root.addEventListener('pointerover', follow, { passive: true });
      root.addEventListener('pointerleave', function () { root.classList.remove('is-floating'); });
      track.addEventListener('click', function (e) {
        if (!e.detail || !free(e)) return;
        (isNext(e) ? next : prev).click();
        follow(e);
      });
    }

    // autoplay: pauses on hover / focus / drag, when off-screen or the tab is hidden; off with reduced motion
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (root.getAttribute('data-autoplay') === 'yes' && !reduce && N > 1) {
      var delay = Math.max(1000, parseInt(root.getAttribute('data-delay'), 10) || 5000);
      var hovering = false, focused = false, visible = true, held = false, timer = null;
      var hoverPause = root.getAttribute('data-hover-pause') !== 'no';
      var paused = function () { return (hoverPause && hovering) || focused || held || !visible || document.hidden; };
      var schedule = function () {
        clearTimeout(timer);
        if (!paused()) timer = setTimeout(function () { goNext(true); schedule(); }, delay);
      };
      root.addEventListener('mouseenter', function () { hovering = true; schedule(); });
      root.addEventListener('mouseleave', function () { hovering = false; schedule(); });
      root.addEventListener('focusin', function (e) { var fv = true; try { fv = e.target.matches(':focus-visible'); } catch (x) {} if (fv) { focused = true; schedule(); } });
      root.addEventListener('focusout', function () { focused = false; schedule(); });
      track.addEventListener('pointerdown', function () { held = true; schedule(); });
      window.addEventListener('pointerup', function () { if (held) { held = false; schedule(); } });
      window.addEventListener('pointercancel', function () { if (held) { held = false; schedule(); } });
      document.addEventListener('visibilitychange', schedule);
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (es) { visible = es[0].isIntersecting; schedule(); }).observe(root);
      } else {
        schedule();
      }
    }

    watch(real);
    ensureCopies();
    update();
  }

  function initAll(scope) {
    [].forEach.call((scope || document).querySelectorAll('.wppmw'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  // Elementor editor / AJAX-rendered widgets
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      ['wpp-justified-carousel'].forEach(function (name) {
        elementorFrontend.hooks.addAction('frontend/element_ready/' + name + '.default', function ($el) {
          initAll($el && $el[0] ? $el[0] : document);
        });
      });
    }
  });

  window.WppMediaWidget = { init: init, initAll: initAll };
})();
