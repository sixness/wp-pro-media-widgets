/* WP Pro Media Widgets — shared lightbox. window.WPPMWLightbox.open({ type: 'image'|'video'|'iframe', src, ratio, bg, label }) */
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
    if (e.key === 'Tab') { // keep focus on the close button / the player
      var f = current.querySelectorAll('button, iframe, video[controls]');
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  }

  function open(o) {
    if (!o || !o.src) return;
    close();
    var lb = document.createElement('div');
    lb.className = 'wppmw-lb';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.setAttribute('aria-label', o.label || (o.type === 'image' ? 'Image' : 'Video'));
    if (o.bg) lb.style.setProperty('--wppmw-lb-bg', o.bg);
    lb._opener = o.opener || document.activeElement;

    var stage = document.createElement('div');
    stage.className = 'wppmw-lb__stage';
    if (o.type === 'image') {
      var img = document.createElement('img');
      img.src = o.src;
      img.alt = o.alt || '';
      stage.appendChild(img);
    } else {
      var frame = document.createElement('div');
      frame.className = 'wppmw-lb__frame';
      var r = parseFloat(o.ratio);
      if (r > 0) frame.style.setProperty('--wppmw-lb-r', String(r));
      var m;
      if (o.type === 'video') {
        m = document.createElement('video');
        m.src = o.src;
        m.controls = true;
        m.autoplay = true;
        m.playsInline = true;
      } else {
        m = document.createElement('iframe');
        m.src = o.src;
        m.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
        m.setAttribute('allowfullscreen', '');
        m.title = o.label || 'Video';
      }
      frame.appendChild(m);
      stage.appendChild(frame);
    }

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'wppmw-lb__close';
    btn.setAttribute('aria-label', 'Close');
    btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>';
    btn.addEventListener('click', close);

    lb.appendChild(stage);
    lb.appendChild(btn);
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target === stage) close(); });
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
  });

  window.WPPMWLightbox = { open: open, close: close };
})();
