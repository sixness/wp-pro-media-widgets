/* WP Pro Media Widgets — shared lightbox.
 * window.WPPMWLightbox.open({ type: 'image'|'video'|'iframe', src, ratio, bg, label })
 * A gallery: gallery: [{ src, alt }] for photos, or [{ type, src, alt, ratio, caption, label }] for photos and videos together,
 * plus index and onChange(index) — adds previous / next, a counter, captions, arrow keys and swipe. */
(function () {
  'use strict';
  var current = null;

  function close() {
    if (!current) return;
    var lb = current, opener = lb._opener;
    current = null;
    lb.classList.remove('is-open');
    document.documentElement.classList.remove('wppmw-lb-open');
    document.removeEventListener('keydown', onKey, true);
    setTimeout(function () { if (lb.parentNode) lb.parentNode.removeChild(lb); }, 250);
    if (opener && opener.focus) { try { opener.focus({ preventScroll: true }); } catch (e) { opener.focus(); } }
  }

  function onKey(e) {
    if (!current) return;
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (current._step && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) { e.preventDefault(); current._step(e.key === 'ArrowLeft' ? -1 : 1); return; }
    if (e.key === 'Tab') { // keep focus on the close button / the player
      var f = current.querySelectorAll('button, iframe, video[controls]');
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  /* Any CSS colour: is white easier to read on it than black? See-through colours lie on a light page. */
  function isDark(color) {
    var x = document.createElement('canvas').getContext('2d'), d;
    x.fillStyle = '#fff'; x.fillRect(0, 0, 1, 1);
    x.fillStyle = color; x.fillRect(0, 0, 1, 1);
    d = x.getImageData(0, 0, 1, 1).data;
    return d[0] * .299 + d[1] * .587 + d[2] * .114 < 140;
  }

  function open(o) {
    if (!o || !o.src) return;
    close();
    var lb = document.createElement('div');
    lb.className = 'wppmw-lb';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.setAttribute('aria-label', o.label || (o.type === 'image' ? 'Image' : 'Video'));
    if (o.bg) { lb.style.setProperty('--wppmw-lb-bg', o.bg); if (isDark(o.bg)) lb.classList.add('is-dark'); }
    lb._opener = o.opener || document.activeElement;

    var stage = document.createElement('div');
    stage.className = 'wppmw-lb__stage';
    var extra = [], cap = null;

    function fill(it) { // one photo, video file or player in the stage
      if (it.type === 'image') {
        var img = stage.firstChild && stage.firstChild.tagName === 'IMG' ? stage.firstChild : null;
        if (!img) {
          stage.textContent = '';
          img = document.createElement('img');
          img.draggable = false;
          stage.appendChild(img);
        }
        img.src = it.src;
        img.alt = it.alt || '';
      } else {
        stage.textContent = ''; // also stops the video before
        var frame = document.createElement('div');
        frame.className = 'wppmw-lb__frame';
        var r = parseFloat(it.ratio), m;
        if (r > 0) frame.style.setProperty('--wppmw-lb-r', String(r));
        if (it.type === 'video') {
          m = document.createElement('video');
          m.src = it.src;
          m.controls = true;
          m.autoplay = true;
          m.playsInline = true;
        } else {
          m = document.createElement('iframe');
          m.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
          m.setAttribute('allowfullscreen', '');
          m.referrerPolicy = 'strict-origin-when-cross-origin'; // YouTube refuses to play without a referrer
          m.title = it.label || 'Video';
          m.src = it.src;
        }
        frame.appendChild(m);
        stage.appendChild(frame);
      }
      if (cap) cap.textContent = it.caption || '';
      lb.classList.toggle('has-caption', !!(cap && it.caption));
    }

    var g = o.gallery && o.gallery.length ? o.gallery : null;
    if (g ? g.some(function (x) { return x.caption; }) : o.caption) {
      cap = document.createElement('div');
      cap.className = 'wppmw-lb__cap';
      cap.setAttribute('aria-live', 'polite');
      extra.push(cap);
    }
    if (g && g.length > 1) {
      var idx = Math.max(0, Math.min(g.length - 1, o.index || 0));
      var count = document.createElement('div');
      count.className = 'wppmw-lb__count';
      count.setAttribute('aria-live', 'polite');
      var item = function (k) { var x = g[(k + g.length) % g.length]; return x.type ? x : { type: 'image', src: x.src, alt: x.alt, caption: x.caption }; };
      var show = function (k) {
        idx = (k + g.length) % g.length;
        fill(item(idx));
        count.textContent = (idx + 1) + ' / ' + g.length;
        [idx - 1, idx + 1].forEach(function (p) { var n = item(p); if (n.type === 'image') { var pre = new Image(); pre.src = n.src; } });
        if (typeof o.onChange === 'function') o.onChange(idx);
      };
      lb._step = function (d) { show(idx + d); };
      var mk = function (dir) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'wppmw-lb__nav wppmw-lb__nav--' + dir;
        b.setAttribute('aria-label', dir === 'prev' ? 'Previous' : 'Next');
        b.innerHTML = window.wppmwArrows ? window.wppmwArrows[dir === 'prev' ? 0 : 1] : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + (dir === 'prev' ? 'M16 3l-9 9 9 9' : 'M8 3l9 9-9 9') + '"/></svg>';
        b.addEventListener('click', function (e) { e.stopPropagation(); lb._step(dir === 'prev' ? -1 : 1); });
        return b;
      };
      extra.push(mk('prev'), mk('next'), count);
      var sx = null;
      lb.addEventListener('pointerdown', function (e) { sx = e.isPrimary ? e.clientX : null; lb._swiped = false; });
      lb.addEventListener('pointercancel', function () { sx = null; });
      lb.addEventListener('pointerup', function (e) {
        if (sx === null) return;
        var d = e.clientX - sx; sx = null;
        if (Math.abs(d) > 40) { lb._swiped = true; lb._step(d < 0 ? 1 : -1); }
      });
      show(idx);
    } else fill({ type: o.type, src: o.src, alt: o.alt, ratio: o.ratio, label: o.label, caption: o.caption || (g && g[0].caption) });

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'wppmw-lb__close';
    btn.setAttribute('aria-label', 'Close');
    btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>';
    btn.addEventListener('click', close);

    lb.appendChild(stage);
    extra.forEach(function (el) { lb.appendChild(el); });
    lb.appendChild(btn);
    lb.addEventListener('click', function (e) {
      if (lb._swiped) { lb._swiped = false; return; }
      if (e.target === lb || e.target === stage) close();
    });
    document.body.appendChild(lb);
    document.documentElement.classList.add('wppmw-lb-open');
    document.addEventListener('keydown', onKey, true);
    current = lb;
    requestAnimationFrame(function () { lb.classList.add('is-open'); btn.focus({ preventScroll: true }); });
  }

  // any <a data-wppmw-lightbox="image|video|iframe" href="…">
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-wppmw-lightbox]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    e.stopPropagation(); // keep page transitions and other link handlers from following the link
    var img = a.querySelector('img');
    open({
      type: a.getAttribute('data-wppmw-lightbox'),
      src: a.getAttribute('href'),
      ratio: a.getAttribute('data-lb-ratio'),
      bg: a.getAttribute('data-lb-bg'),
      alt: img ? img.getAttribute('alt') : '',
      label: a.getAttribute('aria-label'),
      opener: a
    });
  }, true); // capture: runs before handlers bound to the link itself

  window.WPPMWLightbox = { open: open, close: close };
})();
