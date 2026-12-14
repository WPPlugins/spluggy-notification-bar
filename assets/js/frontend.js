/*! Spluggy front-end. Dependency-free. */
(function () {
	'use strict';
	var D = window.TopnoteData || { sticky: [], bp: { tablet: 1024, mobile: 768 }, preview: false };
	var doc = document, root = doc.documentElement;
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var bars = [];
	var listeners = [];

	/* ---------- helpers ---------- */
	function store(kind) { try { return kind === 'local' ? window.localStorage : window.sessionStorage; } catch (e) { return null; } }
	function sget(kind, k) { var s = store(kind); try { return s ? s.getItem(k) : null; } catch (e) { return null; } }
	function sset(kind, k, v) { var s = store(kind); try { if (s) { s.setItem(k, v); } } catch (e) {} }
	function sdel(kind, k) { var s = store(kind); try { if (s) { s.removeItem(k); } } catch (e) {} }
	function num(v) { return parseInt(v, 10) || 0; }

	var ticking = false;
	function onFrame(fn) { listeners.push(fn); }
	function frame() {
		ticking = false;
		for (var i = 0; i < listeners.length; i++) { listeners[i](); }
	}
	function request() { if (!ticking) { ticking = true; window.requestAnimationFrame(frame); } }
	window.addEventListener('scroll', request, { passive: true });
	window.addEventListener('resize', request);

	/* ---------- offsets ---------- */
	function adminOffset() {
		var ab = doc.getElementById('wpadminbar');
		if (!ab) { return 0; }
		var cs = window.getComputedStyle(ab);
		if (cs.position === 'fixed') { return ab.offsetHeight; }
		return Math.max(0, ab.getBoundingClientRect().bottom);
	}
	function stickyTopBars() {
		var h = 0;
		bars.forEach(function (b) {
			if (b.visible && b.pos === 'top' && b.mode === 'fixed' && b.el.offsetHeight) { h += b.el.offsetHeight; }
		});
		return h;
	}
	function topOffset() { return adminOffset() + stickyTopBars(); }
	function updateAdminVar() { root.style.setProperty('--topnote-admin-offset', adminOffset() + 'px'); }
	onFrame(updateAdminVar);

	/* ---------- notification bars ---------- */
	function Bar(el) {
		var d = el.dataset;
		this.el = el;
		this.id = d.id;
		this.pos = d.pos;
		this.mode = d.mode;
		this.delay = num(d.delay);
		this.scroll = num(d.scroll);
		this.autoclose = num(d.autoclose);
		this.freq = d.freq;
		this.days = num(d.days) || 7;
		this.rev = d.rev || '0';
		this.reopenOn = d.reopen === '1';
		this.rotate = num(d.rotate) || 6;
		this.gate = d.gate === '1';
		this.visible = false;
		this.reopenBtn = doc.querySelector('.topnote__reopen[data-for="' + this.id + '"]');
		this.spacer = null;
		this.key = 'topnote_' + this.id;
		this.init();
	}
	Bar.prototype.dismissedState = function () {
		if (D.preview) { return false; }
		var raw;
		if (this.freq === 'dismiss_session') { raw = sget('session', this.key + '_d'); }
		else if (this.freq === 'dismiss_days') { raw = sget('local', this.key + '_d'); }
		else { return false; }
		if (!raw) { return false; }
		try {
			var o = JSON.parse(raw);
			if (String(o.v) !== this.rev) { return false; }
			if (this.freq === 'dismiss_days' && Date.now() - o.t > this.days * 86400000) { return false; }
			return true;
		} catch (e) { return false; }
	};
	Bar.prototype.init = function () {
		var self = this, el = this.el;
		if (this.pos === 'top' && doc.body.firstElementChild !== el && el.parentNode === doc.body) {
			doc.body.insertBefore(el, doc.body.firstChild);
		} else if (this.pos === 'top' && el.parentNode !== doc.body) {
			doc.body.insertBefore(el, doc.body.firstChild);
		}
		var close = el.querySelector('.topnote__close');
		if (close) { close.addEventListener('click', function () { self.dismiss(); }); }
		el.addEventListener('keydown', function (e) { if (e.key === 'Escape' && close) { self.dismiss(); } });
		if (this.reopenBtn) { this.reopenBtn.addEventListener('click', function () { self.reopen(); }); }
		var coupon = el.querySelector('.topnote__coupon');
		if (coupon) { this.initCoupon(coupon); }
		var cd = el.querySelector('.topnote__countdown');
		if (cd) { this.initCountdown(cd); }
		this.initRotation();

		if (this.freq === 'once_session' && !D.preview) {
			if (sget('session', this.key + '_s') === this.rev) { return this.hideSilently(); }
		}
		if (this.dismissedState()) { return this.hideSilently(true); }

		this.ready = { delay: this.delay === 0, scroll: this.scroll === 0 };
		if (!this.gate && this.ready.delay && this.ready.scroll) { this.show(true); return; }
		if (this.delay > 0) { window.setTimeout(function () { self.ready.delay = true; self.maybeShow(); }, this.delay * 1000); }
		if (this.scroll > 0) {
			onFrame(function () {
				if (self.ready.scroll) { return; }
				var max = Math.max(1, doc.documentElement.scrollHeight - window.innerHeight);
				if ((window.pageYOffset / max) * 100 >= self.scroll) { self.ready.scroll = true; self.maybeShow(); }
			});
			request();
		}
		this.maybeShow();
	};
	Bar.prototype.maybeShow = function () { if (this.ready.delay && this.ready.scroll && !this.userClosed && !this.visible) { this.show(); } };
	Bar.prototype.hideSilently = function (showReopen) {
		this.el.classList.add('topnote--pending');
		this.visible = false;
		if (showReopen && this.reopenBtn && this.reopenOn) { this.reopenBtn.hidden = false; }
	};
	Bar.prototype.show = function (initial) {
		var el = this.el, self = this;
		el.classList.remove('topnote--pending');
		this.visible = true;
		if (!initial && !reduce) { el.classList.add('topnote--enter'); }
		if (this.reopenBtn) { this.reopenBtn.hidden = true; }
		if (this.freq === 'once_session' && !D.preview) { sset('session', this.key + '_s', this.rev); }
		this.layout();
		if (this.autoclose > 0) { window.setTimeout(function () { self.hide(false); }, this.autoclose * 1000); }
		request();
	};
	Bar.prototype.hide = function (byUser) {
		this.el.classList.add('topnote--pending');
		this.el.classList.remove('topnote--enter');
		this.visible = false;
		if (this.reopenBtn && this.reopenOn && !D.preview) { this.reopenBtn.hidden = false; }
		this.layout();
		request();
	};
	Bar.prototype.dismiss = function () {
		this.userClosed = true;
		var rec = JSON.stringify({ v: this.rev, t: Date.now() });
		if (!D.preview) {
			if (this.freq === 'dismiss_session') { sset('session', this.key + '_d', rec); }
			else if (this.freq === 'dismiss_days') { sset('local', this.key + '_d', rec); }
		}
		this.hide(true);
		if (!this.reopenBtn || !this.reopenOn) { return; }
		this.reopenBtn.hidden = false;
	};
	Bar.prototype.reopen = function () {
		this.userClosed = false;
		sdel('session', this.key + '_d');
		sdel('local', this.key + '_d');
		this.show();
		var focusable = this.el.querySelector('a,button');
		if (focusable) { focusable.focus(); }
	};
	Bar.prototype.layout = function () {
		var self = this;
		if (this.pos === 'bottom' && this.mode === 'fixed') {
			if (!this.spacer) {
				this.spacer = doc.createElement('div');
				this.spacer.className = 'topnote-spacer';
				this.spacer.setAttribute('aria-hidden', 'true');
				doc.body.appendChild(this.spacer);
				if (window.ResizeObserver) { new ResizeObserver(function () { self.layout(); }).observe(this.el); }
			}
			this.spacer.style.height = this.visible ? this.el.offsetHeight + 'px' : '0px';
		}
		window.dispatchEvent(new CustomEvent('topnote:layout'));
	};
	Bar.prototype.initCoupon = function (btn) {
		var label = btn.querySelector('.topnote__coupon-label'), orig = label ? label.textContent : '';
		btn.addEventListener('click', function () {
			var code = btn.getAttribute('data-code');
			function done() {
				if (label) { label.textContent = btn.getAttribute('data-copied'); }
				btn.setAttribute('aria-live', 'polite');
				window.setTimeout(function () { if (label) { label.textContent = orig; } }, 2000);
			}
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(code).then(done, fallback);
			} else { fallback(); }
			function fallback() {
				var t = doc.createElement('textarea');
				t.value = code; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
				doc.body.appendChild(t); t.select();
				try { doc.execCommand('copy'); done(); } catch (e) {}
				doc.body.removeChild(t);
			}
		});
	};
	Bar.prototype.initCountdown = function (cd) {
		var end = num(cd.getAttribute('data-end')) * 1000, out = cd.querySelector('.topnote__cd-time'), self = this;
		function pad(n) { return n < 10 ? '0' + n : '' + n; }
		function tick() {
			var left = Math.floor((end - Date.now()) / 1000);
			if (left <= 0) {
				window.clearInterval(timer);
				if (cd.getAttribute('data-action') === 'hide_bar') { self.userClosed = true; self.hide(false); if (self.reopenBtn) { self.reopenBtn.hidden = true; } }
				else { cd.hidden = true; }
				return;
			}
			var d = Math.floor(left / 86400), h = Math.floor(left % 86400 / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
			out.textContent = (d > 0 ? d + 'd ' : '') + pad(h) + 'h ' + pad(m) + 'm ' + pad(s) + 's';
		}
		var timer = window.setInterval(tick, 1000);
		tick();
	};
	Bar.prototype.initRotation = function () {
		var msgs = this.el.querySelectorAll('.topnote__msg');
		if (msgs.length < 2) { return; }
		var i = 0, paused = false, el = this.el, secs = this.rotate * 1000;
		el.addEventListener('mouseenter', function () { paused = true; });
		el.addEventListener('mouseleave', function () { paused = false; });
		el.addEventListener('focusin', function () { paused = true; });
		el.addEventListener('focusout', function () { paused = false; });
		window.setInterval(function () {
			if (paused || doc.hidden) { return; }
			msgs[i].hidden = true;
			i = (i + 1) % msgs.length;
			msgs[i].hidden = false;
		}, secs);
	};

	/* ---------- sticky header ---------- */
	function Sticky(cfg) {
		var el;
		try { el = doc.querySelector(cfg.selector); } catch (e) { el = null; }
		if (!el) { if (window.console) { console.warn('Spluggy: no element matches "' + cfg.selector + '".'); } return; }
		if (el.hasAttribute('data-topnote-sticky')) { return; }
		el.setAttribute('data-topnote-sticky', '1');
		var ph = null, stuck = false, hidden = false, lastY = window.pageYOffset, origStyle = null, stickAt = 0;

		function enabled() {
			var w = window.innerWidth;
			if (w <= D.bp.mobile) { return !!cfg.mobile; }
			if (w <= D.bp.tablet) { return !!cfg.tablet; }
			return !!cfg.desktop;
		}
		function docTop() { return (ph || el).getBoundingClientRect().top + window.pageYOffset; }
		function stick() {
			if (stuck) { return; }
			var r = el.getBoundingClientRect(), cs = window.getComputedStyle(el);
			ph = doc.createElement('div');
			ph.className = 'topnote-placeholder';
			ph.setAttribute('aria-hidden', 'true');
			ph.style.height = r.height + 'px';
			ph.style.marginTop = cs.marginTop;
			ph.style.marginBottom = cs.marginBottom;
			el.parentNode.insertBefore(ph, el);
			origStyle = el.getAttribute('style');
			el.style.width = r.width + 'px';
			el.style.left = r.left + 'px';
			el.style.setProperty('--tn-z', cfg.z);
			el.style.setProperty('--tn-dur', cfg.duration + 'ms');
			if (cfg.colors) {
				el.style.setProperty('--tn-s-bg', cfg.bg);
				el.style.setProperty('--tn-s-text', cfg.text);
				el.style.setProperty('--tn-s-link', cfg.link);
				el.classList.add('topnote-has-bg', 'topnote-has-text');
			}
			el.classList.add('topnote-stuck');
			if (!reduce && cfg.transition !== 'none') { el.classList.add('topnote-anim-' + cfg.transition); }
			if (cfg.hide) { el.classList.add('topnote-slid'); }
			stuck = true;
			place();
		}
		function unstick() {
			if (!stuck) { return; }
			el.classList.remove('topnote-stuck', 'topnote-has-bg', 'topnote-has-text', 'topnote-anim-slide', 'topnote-anim-fade', 'topnote-slid', 'topnote-hide');
			if (origStyle === null) { el.removeAttribute('style'); } else { el.setAttribute('style', origStyle); }
			if (ph && ph.parentNode) { ph.parentNode.removeChild(ph); }
			ph = null; stuck = false; hidden = false;
		}
		function place() { if (stuck) { el.style.setProperty('--tn-top', topOffset() + 'px'); } }
		function measure() { stickAt = Math.max(cfg.distance, docTop() - topOffset()); }
		function update() {
			if (!enabled()) { unstick(); return; }
			var y = window.pageYOffset;
			if (!stuck && y > stickAt) { stick(); }
			else if (stuck && y <= stickAt) { unstick(); }
			if (stuck) {
				place();
				if (cfg.hide) {
					if (y > lastY + 6 && y > stickAt + el.offsetHeight && !hidden) { el.classList.add('topnote-hide'); hidden = true; }
					else if (y < lastY - 6 && hidden) { el.classList.remove('topnote-hide'); hidden = false; }
				}
			}
			lastY = y;
		}
		var lastW = window.innerWidth;
		function onResize() {
			if (window.innerWidth === lastW && stuck) { place(); return; }
			lastW = window.innerWidth;
			unstick(); measure(); update();
		}
		measure(); update();
		onFrame(update);
		window.addEventListener('resize', onResize);
		window.addEventListener('topnote:layout', function () { place(); measure(); });
		window.addEventListener('load', function () { if (!stuck) { measure(); update(); } });
	}

	function start() {
		updateAdminVar();
		var nodes = doc.querySelectorAll('.topnote--notification');
		for (var i = 0; i < nodes.length; i++) { bars.push(new Bar(nodes[i])); }
		(D.sticky || []).forEach(function (cfg) { Sticky(cfg); });
		request();
	}
	if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
