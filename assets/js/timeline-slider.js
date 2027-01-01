/* WP Pro Media Widgets for Elementor — Timeline Slider */
(function () {
  'use strict';

  function init(root) {
    if (!root || root.getAttribute('data-wppmw-ready')) return;
    root.setAttribute('data-wppmw-ready', '1');

    var viewport = root.querySelector('.wppmw-ts__viewport');
    var track = root.querySelector('.wppmw-ts__track');
    if (!viewport || !track) return;
    var slides = [].slice.call(track.children);
    var n = slides.length;
    if (!n) return;

    var loop = root.getAttribute('data-loop') === 'yes' && n > 1;
    var speed = parseInt(root.getAttribute('data-speed'), 10);
    if (isNaN(speed)) speed = 700;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) speed = 0;
    var steps = [].slice.call(root.querySelectorAll('.wppmw-ts__step'));
    var timeline = root.querySelector('.wppmw-ts__timeline');
    var prevBtn = root.querySelector('.wppmw-ts__arrow--prev');
    var nextBtn = root.querySelector('.wppmw-ts__arrow--next');

    // Loop: copies of the last two slides before the first, and of the first two after the last
    // (two, so a neighbour still shows in the offset while standing on a copy).
    var lead = 0, clones = [];
    function copy(k) {
      var c = slides[k].cloneNode(true);
      c.classList.remove('is-active');
      c.classList.add('is-clone');
      c.setAttribute('aria-hidden', 'true');
      c.setAttribute('inert', '');
      [].forEach.call(c.querySelectorAll('[id]'), function (el) { el.removeAttribute('id'); });
      clones.push([c, k]);
      return c;
    }
    if (loop) {
      var first = slides[0];
      [copy((n - 2 + n) % n), copy(n - 1)].forEach(function (c) { track.insertBefore(c, first); });
      [copy(0), copy(1 % n)].forEach(function (c) { track.appendChild(c); });
      lead = 2;
    }

    var current = 0, pos = lead, jumpTo = null, moveTimer = null;

    function place(p, animate, dragPx) {
      track.style.transition = animate && speed ? 'transform ' + speed + 'ms cubic-bezier(.22,.7,.2,1)' : 'none';
      track.style.transform = 'translate3d(calc(var(--ts-ol) + (100% - var(--ts-ol) - var(--ts-or) + var(--ts-gap)) * ' + (-p) + ' + ' + (dragPx || 0) + 'px),0,0)';
    }
    function settle() { // the slides have stopped: swap a copy for the real slide
      clearTimeout(moveTimer);
      if (jumpTo !== null) { pos = jumpTo; jumpTo = null; place(pos, false); void track.offsetWidth; }
    }
    function loadImages() {
      [].forEach.call(track.querySelectorAll('img[loading="lazy"]'), function (img) { img.loading = 'eager'; });
    }

    function go(i) {
      if (n < 2) return;
      settle();
      loadImages();
      if (!loop) i = Math.max(0, Math.min(n - 1, i));
      i = Math.max(-1, Math.min(n, i));
      var real = (i + n) % n;
      if (i !== real) jumpTo = real + lead;
      pos = i + lead;
      current = real;
      place(pos, true);
      update();
      if (speed) moveTimer = setTimeout(settle, speed + 60); else settle();
    }

    track.addEventListener('transitionend', function (e) {
      if (e.target === track && e.propertyName === 'transform') settle();
    });

    function update() {
      slides.forEach(function (s, k) {
        var on = k === current;
        s.classList.toggle('is-active', on);
        if (on) { s.removeAttribute('aria-hidden'); s.removeAttribute('inert'); }
        else { s.setAttribute('aria-hidden', 'true'); s.setAttribute('inert', ''); }
      });
      clones.forEach(function (c) { c[0].classList.toggle('is-active', c[1] === current); });
      steps.forEach(function (b, k) {
        var on = k === current;
        b.classList.toggle('is-active', on);
        if (on) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current');
      });
      if (timeline && steps[current] && timeline.scrollWidth > timeline.clientWidth + 1) {
        var b = steps[current];
        timeline.scrollLeft = b.offsetLeft - (timeline.clientWidth - b.offsetWidth) / 2;
      }
      if (!loop) {
        if (prevBtn) prevBtn.disabled = current === 0;
        if (nextBtn) nextBtn.disabled = current === n - 1;
      }
      playCurrent();
    }

    /* ---------- Video: only the current slide plays, and only on screen ---------- */
    var hasIO = 'IntersectionObserver' in window;
    var visible = !hasIO;
    var medias = slides.map(function (s) { return s.querySelector('.wppmw-ts__media[data-video]'); });
    var background = medias.some(function (m) { return m && m.getAttribute('data-play') === 'auto'; });
    function cmd(m, play) {
      var f = m.querySelector('iframe');
      if (!f || !f.contentWindow) return;
      var msg = m.getAttribute('data-video') === 'vimeo'
        ? { method: play ? 'play' : 'pause' }
        : { event: 'command', func: play ? 'playVideo' : 'pauseVideo', args: [] };
      try { f.contentWindow.postMessage(JSON.stringify(msg), '*'); } catch (e) {}
    }
    function isOn(k) { return k === current && visible; }
    function play(m, k) {
      var v = m.querySelector('video');
      if (v) {
        v.muted = true;
        if (!v._wppmw) { v._wppmw = true; v.addEventListener('playing', function () { m.classList.add('is-playing'); }); }
        var p = v.play();
        if (p && p.catch) p.catch(function () {});
        return;
      }
      if (m.querySelector('iframe')) { cmd(m, true); return; }
      var f = document.createElement('iframe');
      f.src = m.getAttribute('data-src');
      f.title = m.getAttribute('data-title') || 'Video';
      f.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
      f.setAttribute('tabindex', '-1');
      f.addEventListener('load', function () {
        setTimeout(function () { m.classList.add('is-playing'); if (!isOn(k)) cmd(m, false); }, 500);
      });
      m.appendChild(f);
    }
    function playCurrent() {
      if (!background) return;
      medias.forEach(function (m, k) {
        if (!m || m.getAttribute('data-play') !== 'auto') return;
        if (isOn(k)) { play(m, k); return; }
        var v = m.querySelector('video');
        if (v) v.pause(); else cmd(m, false);
      });
    }
    track.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('.wppmw-ts__play');
      if (!b || !window.WPPMWLightbox) return;
      stopAuto();
      window.WPPMWLightbox.open({ type: b.getAttribute('data-lb-type'), src: b.getAttribute('data-lb-src'), ratio: b.getAttribute('data-lb-ratio'), label: b.getAttribute('aria-label'), opener: b });
    });

    /* ---------- Timeline, arrows, keyboard ---------- */
    steps.forEach(function (b, k) { b.addEventListener('click', function () { stopAuto(); if (k !== current) go(k); }); });
    if (prevBtn) prevBtn.addEventListener('click', function () { stopAuto(); go(current - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { stopAuto(); go(current + 1); });
    root.addEventListener('keydown', function (e) {
      var d = e.key === 'ArrowLeft' ? -1 : e.key === 'ArrowRight' ? 1 : 0;
      if (!d || e.altKey || e.ctrlKey || e.metaKey) return;
      e.preventDefault(); stopAuto();
      var onStep = steps.indexOf(document.activeElement) > -1;
      go(current + d);
      if (onStep) steps[current].focus({ preventScroll: true });
    });

    /* ---------- Float: the arrow goes where the mouse is ---------- */
    var floater = root.querySelector('.wppmw-ts__float');
    var canFloat = floater && n > 1 && window.matchMedia && window.matchMedia('(hover:hover) and (pointer:fine)').matches;
    if (canFloat) {
      var icon = floater.firstElementChild;
      // a link or button keeps its own click and the normal pointer
      var free = function (e) { return e.pointerType !== 'touch' && viewport.contains(e.target) && !e.target.closest('a,button,input,select,textarea,summary,[role="button"]'); };
      var isNext = function (e) { var r = floater.getBoundingClientRect(); return e.clientX >= r.left + r.width / 2; };
      var follow = function (e) {
        var on = free(e), r = floater.getBoundingClientRect(), fwd = isNext(e);
        root.classList.toggle('is-floating', on);
        if (!on) return;
        icon.style.left = (e.clientX - r.left) + 'px';
        icon.style.top = (e.clientY - r.top) + 'px';
        floater.classList.toggle('is-next', fwd);
        floater.classList.toggle('is-end', !!(fwd ? nextBtn : prevBtn).disabled);
      };
      root.addEventListener('pointermove', follow, { passive: true });
      root.addEventListener('pointerover', follow, { passive: true });
      root.addEventListener('pointerleave', function () { root.classList.remove('is-floating'); });
    }

    /* ---------- Drag / swipe, and a click on a neighbouring slide ---------- */
    var startX = 0, startY = 0, dx = 0, dragging = false, decided = false, moved = false, startT = 0, pid = null;
    viewport.addEventListener('pointerdown', function (e) {
      if (n < 2 || (e.pointerType === 'mouse' && e.button !== 0)) return;
      settle();
      dragging = true; decided = false; moved = false; dx = 0;
      startX = e.clientX; startY = e.clientY; startT = Date.now(); pid = e.pointerId;
    });
    viewport.addEventListener('pointermove', function (e) {
      if (!dragging || e.pointerId !== pid) return;
      var mx = e.clientX - startX, my = e.clientY - startY;
      if (!decided) {
        if (Math.abs(mx) < 6 && Math.abs(my) < 6) return;
        decided = true;
        if (Math.abs(mx) <= Math.abs(my)) { dragging = false; return; }
        moved = true;
        held = true; schedule(); loadImages();
        try { viewport.setPointerCapture(pid); } catch (x) {}
      }
      dx = mx;
      if (!loop && ((current === 0 && dx > 0) || (current === n - 1 && dx < 0))) dx = dx / 3;
      place(pos, false, dx);
    });
    function endDrag(e) {
      if (!dragging || (e && e.pointerId !== pid)) return;
      // Moving a touch's capture to the viewport fires lostpointercapture on the element under the finger; ignore it.
      if (e && e.type === 'lostpointercapture' && e.target !== viewport) return;
      dragging = false; held = false; schedule();
      if (!moved) return;
      var w = viewport.clientWidth || 1, fast = Math.abs(dx) > 30 && Date.now() - startT < 300;
      if (Math.abs(dx) > w * 0.12 || fast) { stopAuto(); go(dx < 0 ? current + 1 : current - 1); }
      else { place(pos, true); moveTimer = setTimeout(settle, speed + 60); }
      dx = 0;
    }
    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);
    viewport.addEventListener('lostpointercapture', endDrag);
    viewport.addEventListener('click', function (e) {
      if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; return; } // a drag is not a click
      if (n < 2 || !e.detail) return;
      if (canFloat && e.pointerType !== 'touch') {
        if (!free(e)) return;
        stopAuto(); go(isNext(e) ? current + 1 : current - 1); follow(e);
        return;
      }
      var r = slides[current].getBoundingClientRect();
      if (e.clientX > r.right) { stopAuto(); go(current + 1); }
      else if (e.clientX < r.left) { stopAuto(); go(current - 1); }
    }, true);
    viewport.addEventListener('dragstart', function (e) { e.preventDefault(); });

    /* ---------- Autoplay ---------- */
    var auto = root.getAttribute('data-autoplay') === 'yes' && n > 1 && speed > 0;
    var delay = parseInt(root.getAttribute('data-delay'), 10) || 6000;
    var hoverPause = root.getAttribute('data-hover-pause') !== 'no';
    var timer = null, hovering = false, focused = false, held = false, stopped = false;
    function stopAuto() { stopped = true; schedule(); }
    function schedule() {
      clearTimeout(timer);
      if (!auto || stopped || held || focused || !visible || document.hidden || (hoverPause && hovering)) return;
      timer = setTimeout(function () { go(!loop && current === n - 1 ? 0 : current + 1); schedule(); }, delay);
    }
    if (auto) {
      root.addEventListener('mouseenter', function () { hovering = true; schedule(); });
      root.addEventListener('mouseleave', function () { hovering = false; schedule(); });
      root.addEventListener('focusin', function (e) { var fv = true; try { fv = e.target.matches(':focus-visible'); } catch (x) {} if (fv) { focused = true; schedule(); } });
      root.addEventListener('focusout', function () { focused = false; schedule(); });
      document.addEventListener('visibilitychange', schedule);
    }
    if (hasIO && (auto || background)) {
      new IntersectionObserver(function (es) { visible = es[es.length - 1].isIntersecting; schedule(); playCurrent(); }).observe(root);
    }

    place(pos, false);
    update();
    schedule();
  }

  function initAll(scope) {
    var s = scope || document;
    if (s.classList && s.classList.contains('wppmw-ts')) { init(s); return; }
    [].forEach.call(s.querySelectorAll('.wppmw-ts'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-timeline-slider.default', function ($el) {
        initAll($el && $el[0] ? $el[0] : document);
      });
    }
  });

  window.WppTimelineSlider = { init: init, initAll: initAll };
})();
