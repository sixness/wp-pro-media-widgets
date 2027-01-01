/* WP Pro Media Widgets for Elementor — Scroll Scenes */
(function () {
  'use strict';

  var calm = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  function fit(layer) {
    var f = layer.querySelector('.wppmw-ss__embed');
    if (!f) return;
    var r = parseFloat(layer.getAttribute('data-ratio')) || 16 / 9, w = layer.clientWidth, h = layer.clientHeight;
    var fw = w / h > r ? w : h * r, fh = w / h > r ? w / r : h;
    f.style.width = Math.ceil(fw) + 'px';
    f.style.height = Math.ceil(fh) + 'px';
    f.style.left = Math.round((w - fw) / 2) + 'px';
    f.style.top = Math.round((h - fh) / 2) + 'px';
  }

  /* Load a scene's video. Called when the section comes near, never on page load. */
  function load(layer) {
    var type = layer.getAttribute('data-video');
    if (!type || layer.wppmwLoaded) return;
    layer.wppmwLoaded = true;
    if (type === 'file') {
      var v = layer.querySelector('.wppmw-ss__video');
      if (!v) return;
      v.muted = true;
      var ready = function () { v.classList.add('is-ready'); };
      v.addEventListener('loadeddata', ready);
      v.addEventListener('playing', ready);
      v.preload = 'auto';
      v.src = v.getAttribute('data-src');
      return;
    }
    var f = document.createElement('iframe');
    f.className = 'wppmw-ss__embed';
    f.src = layer.getAttribute('data-src');
    f.title = 'Background video';
    f.setAttribute('allow', 'autoplay; encrypted-media');
    f.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    f.setAttribute('tabindex', '-1');
    f.addEventListener('load', function () { setTimeout(function () { f.classList.add('is-ready'); }, 600); });
    layer.appendChild(f);
    fit(layer);
  }

  function play(layer, on) {
    var type = layer.getAttribute('data-video');
    if (!type || !layer.wppmwLoaded || layer.wppmwOn === on) return;
    layer.wppmwOn = on;
    if (type === 'file') {
      var v = layer.querySelector('.wppmw-ss__video');
      if (!v) return;
      if (!on) { v.pause(); return; }
      var p = v.play();
      if (p && p.catch) p.catch(function () { layer.wppmwOn = false; });
      return;
    }
    var f = layer.querySelector('.wppmw-ss__embed');
    if (!f || !f.contentWindow) return;
    var msg = type === 'vimeo' ? { method: on ? 'play' : 'pause' } : { event: 'command', func: on ? 'playVideo' : 'pauseVideo', args: [] };
    try { f.contentWindow.postMessage(JSON.stringify(msg), '*'); } catch (e) {}
  }

  function init(root) {
    if (!root || root.wppmwReady) return;
    root.wppmwReady = true;
    var layers = [].slice.call(root.querySelectorAll(':scope > .wppmw-ss__bg .wppmw-ss__layer'));
    var holder = root.querySelector(':scope > .wppmw-ss__scenes');
    var button = root.querySelector(':scope > .wppmw-ss__ctl .wppmw-ss__pause');
    if (!layers.length || !holder) return;
    var effect = root.getAttribute('data-effect') || 'fade';
    var at = (parseFloat(root.getAttribute('data-at')) || 50) / 100;
    var full = root.classList.contains('wppmw-ss--full');
    var current = 0, held = false, tick = 0;

    /* Reach both screen edges whatever the parent's padding is (without the scrollbar's width) */
    function stretch() {
      if (!full) return;
      var vw = document.documentElement.clientWidth, box = root.parentElement.getBoundingClientRect(), cs = getComputedStyle(root.parentElement);
      var rtl = getComputedStyle(root).direction === 'rtl';
      var edge = rtl ? vw - box.right + parseFloat(cs.paddingRight) + parseFloat(cs.borderRightWidth) : box.left + parseFloat(cs.paddingLeft) + parseFloat(cs.borderLeftWidth);
      root.style.setProperty('--ss-vw', vw + 'px');
      root.style.setProperty('--ss-shift', -edge + 'px');
    }

    function show(i) {
      if (i === current) return;
      layers.forEach(function (l, k) { l.classList.toggle('is-on', k <= i); });
      current = i;
    }

    function update() {
      tick = 0;
      if (!root.isConnected) { stop(); return; }
      var v = window.innerHeight, box = root.getBoundingClientRect();
      var near = box.top < v * 2 && box.bottom > -v, seen = box.top < v && box.bottom > 0;
      if (!near) { layers.forEach(function (l) { play(l, false); }); return; }
      var tops = [].map.call(holder.children, function (c) { return c.getBoundingClientRect().top; });
      var next = 0;
      for (var i = 1; i < layers.length && i < tops.length; i++) if (tops[i] <= v * (effect === 'wipe' ? 1 : at)) next = i;
      if (effect === 'wipe') {
        var stage = layers[0].parentElement.getBoundingClientRect();
        layers.forEach(function (l, k) {
          l.style.zIndex = k;
          l.style.clipPath = k ? 'inset(' + Math.max(0, Math.min(stage.height, (tops[k] === undefined ? stage.bottom : tops[k]) - stage.top)) + 'px 0 0 0)' : '';
        });
      }
      var part = null; // how much of each scene shows, when the scroll itself does the fade
      if (effect === 'scroll') {
        part = layers.map(function (l, k) {
          if (!k) return 1;
          if (tops[k] === undefined) return 0;
          var p = Math.max(0, Math.min(1, (at + 0.35 - tops[k] / v) / 0.7));
          return p * p * (3 - 2 * p);
        });
        layers.forEach(function (l, k) { l.style.opacity = part[k]; });
      }
      show(next);
      layers.forEach(function (l, k) {
        if (calm.matches) return; // the cover stays
        if (Math.abs(k - next) < 2) load(l);
        var on = part ? part[k] > 0 && !(part[k + 1] >= 1) : k === next || (effect === 'wipe' && k === next - 1);
        play(l, seen && !held && !document.hidden && on);
      });
      if (button) button.hidden = calm.matches || !layers[next].getAttribute('data-video');
    }

    function ask() { if (!tick) tick = requestAnimationFrame(update); }
    function resize() { stretch(); layers.forEach(fit); ask(); }
    function stop() {
      window.removeEventListener('scroll', ask);
      window.removeEventListener('resize', resize);
      document.removeEventListener('visibilitychange', ask);
    }
    window.addEventListener('scroll', ask, { passive: true });
    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', ask);
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(root.parentElement);
    if (button) button.addEventListener('click', function () {
      held = !held;
      button.setAttribute('aria-pressed', held ? 'true' : 'false');
      update();
    });
    resize();
  }

  function initAll(scope) {
    var s = scope || document;
    if (s.classList && s.classList.contains('wppmw-ss')) init(s);
    [].forEach.call(s.querySelectorAll('.wppmw-ss'), init);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
  else initAll();

  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-scroll-scenes.default', function ($el) {
        initAll($el && $el[0] ? $el[0] : document);
      });
    }
  });

  window.WppScrollScenes = { init: init, initAll: initAll };
})();
