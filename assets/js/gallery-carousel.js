/* WP Pro Media Widgets for Elementor — Thumbnail Gallery Carousel */
(function () {
  'use strict';

  function init(root) {
    if (!root || root.getAttribute('data-wppmw-ready')) return;
    root.setAttribute('data-wppmw-ready', '1');

    var viewport = root.querySelector('.wppmw-gc__viewport');
    var track = root.querySelector('.wppmw-gc__track');
    if (!viewport || !track) return;
    var slides = [].slice.call(track.querySelectorAll(':scope > .wppmw-gc__slide'));
    var n = slides.length;
    if (!n) return;

    var fade = root.getAttribute('data-effect') === 'fade';
    var loop = root.getAttribute('data-loop') === 'yes';
    var speed = parseInt(root.getAttribute('data-speed'), 10);
    if (isNaN(speed)) speed = 500;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) speed = 0;
    var prevBtn = root.querySelector('.wppmw-gc__arrow--prev');
    var nextBtn = root.querySelector('.wppmw-gc__arrow--next');
    var strip = root.querySelector('.wppmw-gc__strip');
    var thumbs = strip ? [].slice.call(strip.querySelectorAll('.wppmw-gc__thumb')) : [];
    var dots = [].slice.call(root.querySelectorAll('.wppmw-gc__dot'));
    var tPrev = root.querySelector('.wppmw-gc__tnav--prev');
    var tNext = root.querySelector('.wppmw-gc__tnav--next');

    var current = 0;
    var clones = loop && !fade && n > 1; // slide + loop: a copy of the last image before the first and of the first after the last
    var offset = clones ? 1 : 0;
    var pos = offset; // index in the track, copies included
    var pendingJump = null;

    if (clones) {
      var first = slides[0].cloneNode(true), last = slides[n - 1].cloneNode(true);
      [first, last].forEach(function (c) {
        c.classList.remove('is-active');
        c.classList.add('is-clone');
        c.setAttribute('aria-hidden', 'true');
        c.setAttribute('inert', '');
        [].forEach.call(c.querySelectorAll('a, button'), function (el) { el.setAttribute('tabindex', '-1'); });
      });
      track.insertBefore(last, track.firstChild);
      track.appendChild(first);
    }
    var all = [].slice.call(track.children);

    function setPos(p, animate, dragPx) {
      if (fade) return;
      track.style.transition = animate && speed ? 'transform ' + speed + 'ms cubic-bezier(.25,.8,.25,1)' : 'none';
      track.style.transform = 'translate3d(calc(' + (-p * 100) + '% + ' + (dragPx || 0) + 'px),0,0)';
    }

    function eager(i) { // load the images next to the current one before they are shown
      [i - 1, i, i + 1].forEach(function (k) {
        var s = slides[(k + n) % n];
        var img = s && s.querySelector('img');
        if (img && img.loading === 'lazy') img.loading = 'eager';
      });
      if (clones && (i === 0 || i === n - 1)) all.forEach(function (s) { var img = s.classList.contains('is-clone') && s.querySelector('img'); if (img) img.loading = 'eager'; });
    }

    function finishJump() {
      if (pendingJump === null) return;
      pos = pendingJump;
      pendingJump = null;
      setPos(pos, false);
      void track.offsetWidth;
    }

    function go(i, animate) {
      if (n < 2) return;
      if (animate === undefined) animate = true;
      finishJump();
      if (!loop) i = Math.max(0, Math.min(n - 1, i));
      var real = ((i % n) + n) % n;

      if (fade) {
        current = real;
      } else if (clones) {
        // i can be -1 or n: animate onto the copy, then jump to the real image
        if (i < -1) i = -1;
        if (i > n) i = n;
        pos = i + offset;
        current = real;
        if (i < 0 || i >= n) pendingJump = real + offset;
        if (!animate || !speed) finishJump();
      } else {
        current = real;
        pos = real;
      }
      setPos(pos, animate);
      update();
      eager(current);
    }

    track.addEventListener('transitionend', function (e) {
      if (e.target === track && e.propertyName === 'transform') finishJump();
    });

    function update() {
      slides.forEach(function (s, k) {
        var on = k === current;
        s.classList.toggle('is-active', on);
        if (on) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true');
        [].forEach.call(s.querySelectorAll('a'), function (a) { a.setAttribute('tabindex', on ? '0' : '-1'); });
      });
      thumbs.concat(dots).forEach(function (t, k) {
        k = k % n;
        var on = k === current;
        t.classList.toggle('is-active', on);
        if (on) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
      });
      if (!loop) {
        if (prevBtn) prevBtn.disabled = current === 0;
        if (nextBtn) nextBtn.disabled = current === n - 1;
      }
      showThumb();
    }

    /* ---------- Thumbnails ---------- */
    function showThumb() {
      if (!strip || !thumbs[current]) return;
      var t = thumbs[current], pad = tPrev && tPrev.offsetWidth ? tPrev.offsetWidth + 4 : 4;
      var l = t.offsetLeft - strip.offsetLeft, r = l + t.offsetWidth;
      if (l < strip.scrollLeft + pad) strip.scrollTo({ left: Math.max(0, l - pad), behavior: 'smooth' });
      else if (r > strip.scrollLeft + strip.clientWidth - pad) strip.scrollTo({ left: r - strip.clientWidth + pad, behavior: 'smooth' });
    }
    function thumbNav() {
      if (!strip) return;
      var max = strip.scrollWidth - strip.clientWidth;
      if (tPrev) tPrev.classList.toggle('is-visible', max > 2 && strip.scrollLeft > 2);
      if (tNext) tNext.classList.toggle('is-visible', max > 2 && strip.scrollLeft < max - 2);
    }
    thumbs.forEach(function (t, k) {
      t.addEventListener('click', function () { stopAuto(); go(k); });
    });
    dots.forEach(function (d, k) {
      d.addEventListener('click', function () { stopAuto(); go(k); });
    });
    if (strip) {
      [[tPrev, -1], [tNext, 1]].forEach(function (p) {
        if (!p[0]) return;
        p[0].addEventListener('click', function (e) {
          e.preventDefault();
          strip.scrollBy({ left: p[1] * Math.max(strip.clientWidth * 0.8, 100), behavior: 'smooth' });
        });
      });
      strip.addEventListener('scroll', thumbNav, { passive: true });
      window.addEventListener('resize', thumbNav);
      if ('ResizeObserver' in window) new ResizeObserver(thumbNav).observe(strip);
      [].forEach.call(strip.querySelectorAll('img'), function (img) { img.addEventListener('load', thumbNav); });
      thumbNav();
    }

    /* ---------- Arrows & keyboard ---------- */
    if (prevBtn) prevBtn.addEventListener('click', function () { stopAuto(); go(current - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { stopAuto(); go(current + 1); });
    // Float: the icon goes where the mouse is
    if (root.getAttribute('data-arrows') === 'float') {
      var main = root.querySelector('.wppmw-gc__main');
      main.addEventListener('pointermove', function (e) {
        if (e.pointerType === 'touch') return;
        [prevBtn, nextBtn].forEach(function (b) {
          if (!b) return;
          var r = b.getBoundingClientRect();
          b.style.setProperty('--fx', (e.clientX - r.left) + 'px');
          b.style.setProperty('--fy', (e.clientY - r.top) + 'px');
        });
      }, { passive: true });
      [prevBtn, nextBtn].forEach(function (b) { // reached with the keyboard: back to the middle
        if (b) b.addEventListener('keydown', function () { b.style.removeProperty('--fx'); b.style.removeProperty('--fy'); });
      });
    }
    viewport.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); stopAuto(); go(current - 1); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); stopAuto(); go(current + 1); }
    });

    /* ---------- Drag / swipe ---------- */
    var startX = 0, startY = 0, dx = 0, dragging = false, decided = false, horizontal = false, moved = false, startT = 0, pid = null;
    viewport.addEventListener('pointerdown', function (e) {
      if (n < 2 || (e.pointerType === 'mouse' && e.button !== 0)) return;
      finishJump();
      dragging = true; decided = false; horizontal = false; moved = false;
      startX = e.clientX; startY = e.clientY; dx = 0; startT = Date.now(); pid = e.pointerId;
    });
    viewport.addEventListener('pointermove', function (e) {
      if (!dragging || e.pointerId !== pid) return;
      var mx = e.clientX - startX, my = e.clientY - startY;
      if (!decided) {
        if (Math.abs(mx) < 6 && Math.abs(my) < 6) return;
        decided = true;
        horizontal = Math.abs(mx) > Math.abs(my);
        if (!horizontal) { dragging = false; return; }
        moved = true;
        root.classList.add('is-dragging');
        held = true; schedule();
        try { viewport.setPointerCapture(pid); } catch (x) {}
      }
      dx = mx;
      if (!loop && ((current === 0 && dx > 0) || (current === n - 1 && dx < 0))) dx = dx / 3; // resist at the ends
      if (!fade) setPos(pos, false, dx);
    });
    function endDrag(e) {
      if (!dragging || (e && e.pointerId !== pid)) return;
      // A touch starts captured by the image under the finger; moving the capture to the viewport fires
      // lostpointercapture on that image, which bubbles up here. Only the viewport's own loss ends the drag.
      if (e && e.type === 'lostpointercapture' && e.target !== viewport) return;
      dragging = false;
      root.classList.remove('is-dragging');
      held = false; schedule();
      if (!moved) return;
      var w = viewport.clientWidth || 1, fast = Math.abs(dx) > 30 && Date.now() - startT < 300;
      if (Math.abs(dx) > w * 0.15 || fast) { stopAuto(); go(dx < 0 ? current + 1 : current - 1); }
      else if (!fade) setPos(pos, true);
      dx = 0;
    }
    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);
    viewport.addEventListener('lostpointercapture', endDrag);
    // a drag is not a click
    viewport.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    viewport.addEventListener('dragstart', function (e) { e.preventDefault(); });

    /* ---------- Lightbox ---------- */
    if (root.getAttribute('data-lightbox') === 'yes') {
      viewport.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('.wppmw-gc__open');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
        if (!window.WPPMWLightbox) return; // no lightbox script: the link opens the image
        e.preventDefault();
        e.stopPropagation(); // keep page transitions and other link handlers from following the link
        stopAuto();
        var items = slides.map(function (s) { return { src: s.getAttribute('data-full'), alt: s.getAttribute('data-alt') || '' }; });
        window.WPPMWLightbox.open({
          type: 'image',
          src: items[current].src,
          alt: items[current].alt,
          gallery: items,
          index: current,
          opener: a,
          onChange: function (k) { go(k, false); }
        });
      }, true); // capture: runs before handlers bound to the link itself
    }

    /* ---------- Autoplay ---------- */
    var auto = root.getAttribute('data-autoplay') === 'yes' && n > 1;
    var delay = parseInt(root.getAttribute('data-delay'), 10) || 5000;
    var hoverPause = root.getAttribute('data-hover-pause') !== 'no';
    var timer = null, hovering = false, focused = false, held = false, visible = true, stopped = false;
    function stopAuto() { stopped = true; schedule(); }
    function schedule() {
      clearTimeout(timer);
      if (!auto || stopped || held || focused || !visible || document.hidden || (hoverPause && hovering)) return;
      timer = setTimeout(function () {
        if (!loop && current === n - 1) go(0); else go(current + 1);
        schedule();
      }, delay);
    }
    if (auto) {
      root.addEventListener('mouseenter', function () { hovering = true; schedule(); });
      root.addEventListener('mouseleave', function () { hovering = false; schedule(); });
      root.addEventListener('focusin', function (e) { var fv = true; try { fv = e.target.matches(':focus-visible'); } catch (x) {} if (fv) { focused = true; schedule(); } });
      root.addEventListener('focusout', function () { focused = false; schedule(); });
      document.addEventListener('visibilitychange', schedule);
      if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { visible = es[0].isIntersecting; schedule(); }).observe(root);
    }

    setPos(pos, false);
    update();
    eager(0);
    schedule();
  }

  function initAll(scope) {
    var s = scope || document;
    if (s.classList && s.classList.contains('wppmw-gc')) { init(s); return; }
    [].forEach.call(s.querySelectorAll('.wppmw-gc'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  // Elementor editor, popups and loop items rendered later
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-gallery-carousel.default', function ($el) {
        initAll($el && $el[0] ? $el[0] : document);
      });
    }
  });

  window.WppGalleryCarousel = { init: init, initAll: initAll };
})();
