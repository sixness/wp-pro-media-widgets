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
