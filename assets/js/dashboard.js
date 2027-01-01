/* WP Pro Media Widgets — wp-admin › WP Pro Widgets */
(function () {
  'use strict';
  [].forEach.call(document.querySelectorAll('.wppmw-d'), function (root) {
  var all = function (q) { return [].slice.call(root.querySelectorAll(q)); };
  var one = function (q) { return root.querySelector(q); };
  var msg = one('.wppmw-d__msg');
  function pick(list, b) {
    list.forEach(function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
  }

  /* on/off */
  all('[data-widget]').forEach(function (c) {
    var box = c.querySelector('input'), name = box.getAttribute('aria-label');
    box.addEventListener('change', function () {
      var on = box.checked, body = new FormData();
      body.append('action', 'wppmw_switch');
      body.append('_ajax_nonce', wppmwDash.nonce);
      body.append('widget', c.getAttribute('data-widget'));
      if (on) body.append('on', '1');
      box.disabled = true;
      c.classList.toggle('is-off', !on);
      fetch(wppmwDash.ajax, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); }).then(function (r) {
        if (!r || !r.success) throw 0;
        msg.textContent = name + (on ? ' is on.' : ' is off.');
        msg.classList.remove('is-bad');
      }).catch(function () {
        box.checked = !on;
        c.classList.toggle('is-off', on);
        msg.textContent = 'Not saved. Reload this page and try again.';
        msg.classList.add('is-bad');
      }).then(function () { box.disabled = false; box.focus({ preventScroll: true }); });
    });
  });

  /* categories */
  var groups = all('.wppmw-d__side button'), cards = all('.wppmw-d__card');
  groups.forEach(function (b) {
    b.addEventListener('click', function () {
      var g = b.getAttribute('data-group');
      pick(groups, b);
      cards.forEach(function (c) { c.hidden = !!g && c.getAttribute('data-group') !== g; });
    });
  });

  /* preview page */
  var frame = one('.wppmw-v__stage iframe');
  if (!frame) return;
  var stage = one('.wppmw-v__stage'), styles = all('.wppmw-v__list button'), sizes = all('.wppmw-v__size button'), width = 1280, at = 0;
  function fit() {
    var k = Math.min(1, stage.clientWidth / width);
    frame.style.width = width + 'px';
    frame.style.height = stage.clientHeight / k + 'px';
    frame.style.transform = 'scale(' + k + ') translateX(-50%)';
  }
  function show(i) {
    at = (i + styles.length) % styles.length;
    pick(styles, styles[at]);
    one('.wppmw-v__open').href = styles[at].getAttribute('data-src');
    one('.wppmw-v__set span').textContent = styles[at].getAttribute('data-set');
    frame.src = styles[at].getAttribute('data-src');
  }
  styles.forEach(function (b, i) { b.addEventListener('click', function () { show(i); }); });
  all('[data-step]').forEach(function (b) { b.addEventListener('click', function () { show(at + Number(b.getAttribute('data-step'))); }); });
  sizes.forEach(function (b) { b.addEventListener('click', function () { pick(sizes, b); width = Number(b.getAttribute('data-w')); fit(); show(at); }); });
  addEventListener('resize', fit);
  fit();
  show(0);
  });
})();

/* Arrows & dots: the picture at the side follows the choices */
(function () {
  'use strict';
  var form = document.querySelector('.wppmw-n__form');
  if (!form) return;
  var svg = {};
  var val = function (n) { var r = form.querySelector('input[name="' + n + '"]:checked'); return r ? r.value : ''; };
  var icon = function (n) { var r = form.querySelector('input[name="' + n + '"]:checked'); return r ? r.parentNode.querySelector('.wppmw-n__ico') : null; };
  var show = function (to, html) { to.innerHTML = html; };
  function draw() {
    ['arrow', 'dot'].forEach(function (n) { form.querySelector('[data-for="' + n + '"]').hidden = val(n) !== 'custom'; });
    // "Each widget's own" shows the usual look: a thin chevron and filled dots.
    var a = val('arrow') ? icon('arrow') : form.querySelector('input[value="chevron"]').parentNode.querySelector('.wppmw-n__ico');
    var d = val('dot') ? icon('dot') : form.querySelector('input[value="filled"]').parentNode.querySelector('.wppmw-n__ico');
    var prev = form.querySelector('.wppmw-n__prev'), saved = form.querySelector('[name="remove_prev"]');
    var own = val('arrow') === 'custom' && (svg.prev || (saved && !saved.checked && saved.closest('.wppmw-n__now').querySelector('.wppmw-n__ico').outerHTML));
    show(form.querySelector('.wppmw-n__next'), a.outerHTML);
    show(prev, own || a.outerHTML);
    prev.classList.toggle('is-own', !!own);
    show(form.querySelector('.wppmw-n__bottom'), d.outerHTML);
  }
  form.addEventListener('change', function (e) {
    var f = e.target.type === 'file' && e.target.files[0], n = e.target.name;
    if (!f) { draw(); return; }
    // An <img> never runs what is inside the file; the server cleans it when it is saved.
    var pic = '<img alt="" style="display:block;width:28px;max-height:34px;filter:brightness(0) invert(1)" src="' + URL.createObjectURL(f) + '">';
    if (n === 'prev') svg.prev = '<i class="wppmw-n__ico">' + pic + '</i>';
    else {
      var at = form.querySelector('input[name="' + (n === 'next' ? 'arrow' : 'dot') + '"][value="custom"]').parentNode.querySelector('.wppmw-n__ico');
      var small = pic.replace('width:28px', 'width:100%');
      at.innerHTML = n === 'next' ? pic : '<span class="wppmw-n__dots" data-dot="custom"><u class="is-on">' + small + '</u><u>' + small + '</u><u>' + small + '</u></span>';
    }
    draw();
  });
  draw();
})();
