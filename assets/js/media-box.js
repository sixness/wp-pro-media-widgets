/* WP Pro Media Widgets for Elementor — Media Box */
(function () {
  'use strict';

  var hasIO = 'IntersectionObserver' in window;

  /* Size a YouTube/Vimeo iframe to the video's own ratio: "cover" crops the box, "contain" letterboxes. */
  function fitEmbed(box) {
    var wrap = box.querySelector('.wppmw-box__embed');
    var f = wrap && wrap.querySelector('iframe');
    if (!f) return;
    var r = parseFloat(wrap.getAttribute('data-ratio')) || 16 / 9;
    var w = box.clientWidth, h = box.clientHeight;
    if (!w || !h) return;
    var fit = (getComputedStyle(box).getPropertyValue('--wppmw-box-fit') || 'cover').trim();
    var fw = w, fh = h;
    if (fit !== 'fill') {
      var wide = w / h > r;
      if ((fit === 'cover') === wide) { fw = w; fh = w / r; } else { fh = h; fw = h * r; }
    }
    f.style.width = Math.ceil(fw) + 'px';
    f.style.height = Math.ceil(fh) + 'px';
    f.style.left = Math.round((w - fw) / 2) + 'px';
    f.style.top = Math.round((h - fh) / 2) + 'px';
  }

  function makeIframe(box) {
    var wrap = box.querySelector('.wppmw-box__embed');
    if (!wrap) return null;
    var f = wrap.querySelector('iframe');
    if (f) return f;
    f = document.createElement('iframe');
    f.src = wrap.getAttribute('data-src');
    f.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
    f.setAttribute('allowfullscreen', '');
    f.title = wrap.getAttribute('data-title') || 'Video';
    if (box.getAttribute('data-play') !== 'click') f.setAttribute('tabindex', '-1');
    f.addEventListener('load', function () {
      setTimeout(function () { f.classList.add('is-ready'); box.classList.add('is-loaded'); }, 350);
    });
    wrap.appendChild(f);
    fitEmbed(box);
    return f;
  }

  /* play / pause a YouTube or Vimeo iframe through its postMessage API */
  function cmd(box, action) {
    var f = box.querySelector('.wppmw-box__embed iframe');
    if (!f || !f.contentWindow) return;
    var msg = box.getAttribute('data-video') === 'vimeo'
      ? { method: action }
      : { event: 'command', func: action === 'play' ? 'playVideo' : 'pauseVideo', args: [] };
    try { f.contentWindow.postMessage(JSON.stringify(msg), '*'); } catch (e) {}
  }

  function playFile(v) { var p = v.play(); if (p && p.catch) p.catch(function () {}); }

  function init(box) {
    if (!box || box.dataset.wppmwReady) return;
    box.dataset.wppmwReady = '1';
    var mode = box.getAttribute('data-play');
    var video = box.querySelector('video.wppmw-box__media');
    var isEmbed = !!box.querySelector('.wppmw-box__embed');

    // images with unknown size: take the ratio from the loaded image
    if (box.classList.contains('wppmw-box--natural')) {
      var img = box.querySelector('img.wppmw-box__media');
      var setOwn = function () {
        if (img.naturalWidth && img.naturalHeight) {
          box.style.setProperty('--wppmw-box-own', String(img.naturalWidth / img.naturalHeight));
          box.classList.remove('wppmw-box--natural');
        }
      };
      if (img) { if (img.complete) setOwn(); else img.addEventListener('load', setOwn); }
    }

    if (isEmbed) {
      if ('ResizeObserver' in window) new ResizeObserver(function () { fitEmbed(box); }).observe(box);
      else window.addEventListener('resize', function () { fitEmbed(box); });
    }
    if (!mode) return; // image

    /* ---------- autoplay ---------- */
    if (mode === 'auto') {
      if (isEmbed) {
        if (!hasIO) { makeIframe(box); return; }
        var started = false;
        new IntersectionObserver(function (es) {
          var on = es[0].isIntersecting;
          if (on && !started) { started = true; makeIframe(box); return; }
          if (started) cmd(box, on ? 'play' : 'pause');
        }, { rootMargin: '300px 0px' }).observe(box);
      } else if (video) {
        video.muted = true;
        if (hasIO) new IntersectionObserver(function (es) { if (es[0].isIntersecting) playFile(video); else video.pause(); }, { rootMargin: '200px 0px' }).observe(box);
        else playFile(video);
      }
      return;
    }

    /* ---------- on mouse over ---------- */
    if (mode === 'hover') {
      var reset = box.getAttribute('data-reset') === 'yes';
      var start = function () {
        box.classList.add('is-playing');
        if (isEmbed) { if (!box.querySelector('.wppmw-box__embed iframe')) makeIframe(box); else cmd(box, 'play'); }
        else if (video) { video.muted = true; playFile(video); }
      };
      var stop = function () {
        box.classList.remove('is-playing');
        if (isEmbed) cmd(box, 'pause');
        else if (video) { video.pause(); if (reset) video.currentTime = 0; }
      };
      box.addEventListener('mouseenter', start);
      box.addEventListener('mouseleave', stop);
      box.addEventListener('focus', start);
      box.addEventListener('blur', stop);
      // touch screens: first tap plays (and does not follow a link), the next tap pauses
      var touched = false;
      box.addEventListener('pointerdown', function (e) { touched = e.pointerType === 'touch' || e.pointerType === 'pen'; });
      box.addEventListener('click', function (e) {
        if (!touched) return;
        touched = false;
        if (!box.classList.contains('is-playing')) { e.preventDefault(); e.stopPropagation(); start(); }
        else if (!box.hasAttribute('href')) stop();
      }, true);
      if (hasIO) new IntersectionObserver(function (es) { if (!es[0].isIntersecting && box.classList.contains('is-playing')) stop(); }).observe(box);
      return;
    }

    /* ---------- on click ---------- */
    if (mode === 'click') {
      var target = box.getAttribute('data-click');
      var go = function (e) {
        if (target === 'lightbox') {
          if (e) e.preventDefault();
          if (window.WPPMWLightbox) {
            window.WPPMWLightbox.open({
              type: box.getAttribute('data-lb-type'),
              src: box.getAttribute('data-lb-src'),
              ratio: box.getAttribute('data-lb-ratio'),
              bg: box.getAttribute('data-lb-bg'),
              label: box.getAttribute('aria-label'),
              opener: box
            });
          }
          return;
        }
        if (box.classList.contains('is-playing')) {
          // MP4 without controls: click toggles pause / play
          if (video && box.getAttribute('data-controls') === 'no') { if (video.paused) playFile(video); else video.pause(); }
          return;
        }
        if (e) e.preventDefault();
        box.classList.add('is-playing');
        box.removeAttribute('role');
        box.removeAttribute('tabindex');
        if (isEmbed) {
          var f = makeIframe(box);
          if (f) setTimeout(function () { try { f.focus(); } catch (x) {} }, 400);
        } else if (video) {
          if (box.getAttribute('data-controls') !== 'no') video.controls = true;
          video.preload = 'auto';
          playFile(video);
        }
      };
      box.addEventListener('click', function (e) {
        if (e.target.closest('video[controls]')) return; // let the player handle its own clicks
        go(e);
      });
      box.addEventListener('keydown', function (e) {
        if (box.getAttribute('role') !== 'button') return;
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(e); }
      });
    }
  }

  function initAll(scope) {
    [].forEach.call((scope || document).querySelectorAll('[data-wppmw="media-box"]'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-media-box.default', function ($el) {
        initAll($el && $el[0] ? $el[0] : document);
      });
    }
  });

  window.WPPMWMediaBox = { init: init, initAll: initAll, fit: fitEmbed };
})();
