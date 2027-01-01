/* WP Pro – Interactive Map */
(function () {
	'use strict';

	var memory = {}; // widget id -> last active index (kept across editor re-renders)

	function editMode() {
		return !!(window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode());
	}

	function init(root) {
		if (!root || root.__wppmwMap) return;
		root.__wppmwMap = true;

		var pins = [].slice.call(root.querySelectorAll('.wppmw-map__pin'));
		var slides = [].slice.call(root.querySelectorAll('.wppmw-map__slide'));
		var photos = [].slice.call(root.querySelectorAll('.wppmw-map__photo'));
		var now = root.querySelector('.wppmw-map__count-now');
		var n = pins.length;
		if (!n) return;

		var el = root.closest('.elementor-element');
		var wid = el ? el.getAttribute('data-id') : '';
		var cur = parseInt(root.getAttribute('data-active'), 10) || 0;
		if (wid && memory[wid] != null && memory[wid] < n) cur = memory[wid];

		var started = false;
		function show(i) {
			i = ((i % n) + n) % n;
			cur = i;
			if (wid) memory[wid] = i;
			pins.forEach(function (p, k) {
				var on = k === i;
				p.classList.toggle('is-active', on);
				p.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			slides.forEach(function (s, k) {
				var on = k === i;
				s.classList.toggle('is-active', on);
				if (on) s.removeAttribute('aria-hidden');
				else s.setAttribute('aria-hidden', 'true');
				[].forEach.call(s.querySelectorAll('a'), function (a) {
					if (on) a.removeAttribute('tabindex');
					else a.setAttribute('tabindex', '-1');
				});
			});
			photos.forEach(function (f, k) {
				var on = k === i, img = f.querySelector('img');
				f.classList.toggle('is-active', on);
				if (on) f.removeAttribute('aria-hidden');
				else f.setAttribute('aria-hidden', 'true');
				if (img && started && img.loading === 'lazy') img.loading = 'eager'; // the visitor is using the map: get the other photos ready
			});
			started = true;
			if (now) now.textContent = String(i + 1);
		}
		show(cur);

		/* ---- Autoplay ---- */
		var timer = null, paused = false;
		var auto = root.getAttribute('data-autoplay') === 'yes' && !editMode();
		var delay = parseInt(root.getAttribute('data-delay'), 10) || 6000;
		function stop() { if (timer) { clearInterval(timer); timer = null; } }
		function start() {
			stop();
			if (!auto || paused) return;
			timer = setInterval(function () { show(cur + 1); }, delay);
		}
		if (auto) {
			root.addEventListener('mouseenter', function () { paused = true; stop(); });
			root.addEventListener('mouseleave', function () { paused = false; start(); });
			root.addEventListener('focusin', function () { paused = true; stop(); });
			root.addEventListener('focusout', function () { paused = false; start(); });
			if ('IntersectionObserver' in window) {
				new IntersectionObserver(function (es) {
					es.forEach(function (e) { if (e.isIntersecting) start(); else stop(); });
				}).observe(root);
			} else start();
		}

		/* ---- Markers ---- */
		var hover = root.getAttribute('data-trigger') === 'hover';
		var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
		pins.forEach(function (p, k) {
			p.addEventListener('click', function (e) {
				if (p.__wppmwDragged) { p.__wppmwDragged = false; e.preventDefault(); return; }
				show(k);
				start();
			});
			if (hover && finePointer) {
				p.addEventListener('mouseenter', function () { show(k); });
			}
		});

		/* ---- Prev / next ---- */
		var prev = root.querySelector('.wppmw-map__arrow--prev');
		var next = root.querySelector('.wppmw-map__arrow--next');
		if (prev) prev.addEventListener('click', function () { show(cur - 1); start(); });
		if (next) next.addEventListener('click', function () { show(cur + 1); start(); });

		/* ---- Swipe on the card ---- */
		var card = root.querySelector('.wppmw-map__card');
		if (card && n > 1) {
			var sx = 0, sy = 0, track = false;
			card.addEventListener('touchstart', function (e) {
				var t = e.touches[0]; sx = t.clientX; sy = t.clientY; track = true;
			}, { passive: true });
			card.addEventListener('touchend', function (e) {
				if (!track) return; track = false;
				var t = e.changedTouches[0], dx = t.clientX - sx, dy = t.clientY - sy;
				if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.5) { show(cur + (dx < 0 ? 1 : -1)); start(); }
			}, { passive: true });
		}

		if (editMode() && wid) editor(root, wid, pins, show);
	}

	/* ================= Elementor editor: drag & add markers ================= */
	function editor(root, wid, pins, show) {
		var P = window.parent;
		if (!P || !P.$e || !P.elementor || !P.elementor.getContainer) return;
		var stage = root.querySelector('.wppmw-map__stage');
		root.classList.add('is-editing');

		function container() {
			try { return P.elementor.getContainer(wid); } catch (err) { return null; }
		}
		function rel(e) {
			var r = stage.getBoundingClientRect();
			var x = (e.clientX - r.left) / r.width * 100;
			var y = (e.clientY - r.top) / r.height * 100;
			return { x: Math.round(Math.max(0, Math.min(100, x)) * 10) / 10, y: Math.round(Math.max(0, Math.min(100, y)) * 10) / 10 };
		}
		function pct(v) { return { unit: '%', size: v, sizes: [] }; }

		var tip = document.createElement('span');
		tip.className = 'wppmw-map__coords';
		tip.style.display = 'none';
		stage.appendChild(tip);

		pins.forEach(function (p, k) {
			p.addEventListener('pointerdown', function (e) {
				if (e.button !== 0) return;
				e.stopPropagation();
				var sx = e.clientX, sy = e.clientY, moved = false, pos = null;
				try { p.setPointerCapture(e.pointerId); } catch (err) {}

				function move(ev) {
					if (!moved && Math.abs(ev.clientX - sx) + Math.abs(ev.clientY - sy) < 4) return;
					if (!moved) { moved = true; p.classList.add('is-dragging'); show(k); }
					pos = rel(ev);
					p.style.left = pos.x + '%';
					p.style.top = pos.y + '%';
					tip.style.display = '';
					tip.style.left = pos.x + '%';
					tip.style.top = pos.y + '%';
					tip.textContent = pos.x + '% , ' + pos.y + '%';
				}
				function up() {
					p.removeEventListener('pointermove', move);
					p.removeEventListener('pointerup', up);
					p.removeEventListener('pointercancel', up);
					p.classList.remove('is-dragging');
					tip.style.display = 'none';
					if (!moved || !pos) return;
					p.__wppmwDragged = true;
					var c = container();
					var item = c && c.repeaters && c.repeaters.markers && c.repeaters.markers.children[parseInt(p.getAttribute('data-k'), 10)];
					if (!item) return;
					P.$e.run('document/elements/settings', {
						container: item,
						settings: { pos_x: pct(pos.x), pos_y: pct(pos.y) },
						options: { external: true }
					});
				}
				p.addEventListener('pointermove', move);
				p.addEventListener('pointerup', up);
				p.addEventListener('pointercancel', up);
			});
		});

		/* Alt / Option + click on the map adds a marker there. */
		stage.addEventListener('click', function (e) {
			if (!e.altKey || e.target.closest('.wppmw-map__pin')) return;
			e.preventDefault();
			e.stopPropagation();
			var c = container();
			if (!c) return;
			var pos = rel(e);
			var count = c.repeaters && c.repeaters.markers ? c.repeaters.markers.children.length : 0;
			memory[wid] = count;
			P.$e.run('document/repeater/insert', {
				container: c,
				name: 'markers',
				model: { name: 'New place ' + (count + 1), pos_x: pct(pos.x), pos_y: pct(pos.y) }
			});
		}, true);

		function alt(e) { stage.classList.toggle('is-alt', !!e.altKey); }
		document.addEventListener('keydown', alt);
		document.addEventListener('keyup', alt);
		stage.addEventListener('mousemove', alt);
	}

	function initAll(scope) {
		[].forEach.call((scope || document).querySelectorAll('[data-wppmw="interactive-map"]'), init);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initAll(); });
	else initAll();

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && elementorFrontend.hooks) {
			elementorFrontend.hooks.addAction('frontend/element_ready/wppmw-interactive-map.default', function ($el) {
				initAll($el && $el[0] ? $el[0] : document);
			});
		}
	});

	window.WPPMWInteractiveMap = { init: init, initAll: initAll };
})();
