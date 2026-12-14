/*! Spluggy admin. Dependency-free (uses wp.media only for the optional image picker). */
(function () {
	'use strict';
	var TA = window.TopnoteAdmin;
	if (!TA) { return; }
	var doc = document;
	var I = TA.i18n;

	function $(s, r) { return (r || doc).querySelector(s); }
	function $$(s, r) { return Array.prototype.slice.call((r || doc).querySelectorAll(s)); }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function num(v, d) { var n = parseInt(v, 10); return isNaN(n) ? (d || 0) : n; }

	/* ---------- generic: confirmations ---------- */
	doc.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[data-confirm]');
		if (a && !window.confirm(a.getAttribute('data-confirm'))) { e.preventDefault(); }
	});
	$$('form[data-confirm]').forEach(function (f) {
		f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); } });
	});

	/* ---------- safe message HTML for the preview ---------- */
	function cleanMessage(html) {
		var parsed = new DOMParser().parseFromString('<div>' + String(html || '') + '</div>', 'text/html');
		var allowed = { A: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, BR: 1, SPAN: 1 };
		function walk(node) {
			var out = '';
			node.childNodes.forEach(function (n) {
				if (n.nodeType === 3) { out += esc(n.nodeValue); }
				else if (n.nodeType === 1 && allowed[n.tagName]) {
					var t = n.tagName.toLowerCase();
					if (t === 'br') { out += '<br>'; }
					else if (t === 'a') {
						var h = n.getAttribute('href') || '';
						out += /^(https?:|mailto:|tel:|\/|#)/i.test(h) ? '<a href="' + esc(h) + '" tabindex="-1">' + walk(n) + '</a>' : walk(n);
					} else { out += '<' + t + '>' + walk(n) + '</' + t + '>'; }
				} else if (n.nodeType === 1) { out += walk(n); }
			});
			return out;
		}
		return walk(parsed.body.firstChild);
	}

	/* ---------- build bar markup (mirrors the PHP renderer) ---------- */
	function iconSvg(slug) {
		if (!slug || slug === 'none' || !TA.icons[slug]) { return ''; }
		return '<svg class="topnote__svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor" fill-rule="evenodd" aria-hidden="true" focusable="false"><path d="' + esc(TA.icons[slug]) + '"/></svg>';
	}
	function barVars(c) {
		var bg = c.use_gradient ? 'linear-gradient(90deg,' + c.bg_color + ',' + c.bg_color2 + ')' : c.bg_color;
		var v = '--tn-bg:' + bg + ';--tn-text:' + c.text_color + ';--tn-btn-bg:' + c.btn_bg + ';--tn-btn-text:' + c.btn_text_color + ';--tn-radius:' + num(c.btn_radius) + 'px;--tn-fs:' + num(c.font_size, 15) + 'px;--tn-fw:' + num(c.font_weight, 500) + ';--tn-py:' + num(c.padding_y) + 'px;--tn-maxw:' + (num(c.max_width) ? num(c.max_width) + 'px' : '100%') + ';--tn-border:' + c.border_color + ';--tn-bw:' + num(c.border_width) + 'px;--tn-align:' + (c.text_align === 'left' ? 'flex-start' : c.text_align === 'right' ? 'flex-end' : 'center') + ';';
		if (c.bg_image && /^https?:\/\//i.test(c.bg_image)) { v += '--tn-img:url("' + c.bg_image.replace(/["\\)]/g, '') + '");'; }
		return v;
	}
	function cdText(c) {
		if (!c.countdown_on || !c.countdown_end) { return ''; }
		var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(c.countdown_end);
		if (!m) { return ''; }
		var end = Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5]) - TA.tzOffset * 1000;
		var left = Math.floor((end - Date.now()) / 1000);
		if (left <= 0) { return '00h 00m 00s'; }
		function p(n) { return n < 10 ? '0' + n : '' + n; }
		var d = Math.floor(left / 86400), h = Math.floor(left % 86400 / 3600), mi = Math.floor(left % 3600 / 60), s = left % 60;
		return (d > 0 ? d + 'd ' : '') + p(h) + 'h ' + p(mi) + 'm ' + p(s) + 's';
	}
	function barHtml(c, closeShown) {
		var cls = 'topnote topnote--notification topnote--static' + (c.shadow ? ' topnote--shadow' : '') + (c.btn_animate ? ' topnote--pulse' : '');
		var h = '<div class="' + cls + '" style="' + esc(barVars(c)) + '"><div class="topnote__inner">';
		var ic = iconSvg(c.icon);
		if (ic) { h += '<span class="topnote__icon">' + ic + '</span>'; }
		if (c.emoji) { h += '<span class="topnote__emoji">' + esc(c.emoji) + '</span>'; }
		var msg = cleanMessage(c.message);
		h += '<div class="topnote__msgs"><span class="topnote__msg">' + (msg || '<em>' + esc(I.noMessage) + '</em>') + '</span></div>';
		var cd = cdText(c);
		if (cd) { h += '<span class="topnote__countdown"><span class="topnote__cd-label">' + esc(c.countdown_label) + '</span> <span class="topnote__cd-time" data-cd>' + esc(cd) + '</span></span>'; }
		h += '<span class="topnote__actions">';
		if (c.coupon_code) { h += '<button type="button" class="topnote__coupon" tabindex="-1"><span class="topnote__coupon-code">' + esc(c.coupon_code) + '</span> <span class="topnote__coupon-label">' + esc(c.coupon_label || I.copyCode) + '</span></button>'; }
		if (c.btn_text) { h += '<a class="topnote__btn" href="#" tabindex="-1">' + esc(c.btn_text) + '</a>'; }
		if (c.link_text) { h += '<a class="topnote__link" href="#" tabindex="-1">' + esc(c.link_text) + '</a>'; }
		h += '</span></div>';
		if (closeShown && c.close_button) { h += '<button type="button" class="topnote__close" tabindex="-1" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M6.4 5 5 6.4 10.6 12 5 17.6 6.4 19l5.6-5.6 5.6 5.6 1.4-1.4-5.6-5.6L19 6.4 17.6 5 12 10.6z"/></svg></button>'; }
		return h + '</div>';
	}
	function hexRgba(hex, op) {
		var h = String(hex || '#ffffff').replace('#', '');
		if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
		return 'rgba(' + parseInt(h.substr(0, 2), 16) + ',' + parseInt(h.substr(2, 2), 16) + ',' + parseInt(h.substr(4, 2), 16) + ',' + (Math.max(0, Math.min(100, op)) / 100) + ')';
	}
	function mockHeader(c) {
		var st = '';
		if (c.st_colors) { st = 'background:' + hexRgba(c.st_bg, num(c.st_opacity, 100)) + ';color:' + esc(c.st_text) + ';box-shadow:0 2px 10px rgba(0,0,0,.15);'; }
		var link = c.st_colors ? 'color:' + esc(c.st_link) + ';' : '';
		return '<div class="tn-mock-header" style="' + st + '"><span class="tn-mock-logo">Your Site</span><span class="tn-mock-nav"><a style="' + link + '">Home</a><a style="' + link + '">About</a><a style="' + link + '">Shop</a><a style="' + link + '">Contact</a></span></div>';
	}
	var MOCK_BODY = '<div class="tn-mock-body"><div class="tn-line tn-line--l"></div><div class="tn-line"></div><div class="tn-line tn-line--s"></div><div class="tn-block"></div><div class="tn-line"></div><div class="tn-line tn-line--s"></div></div>';

	/* ---------- template thumbnails ---------- */
	function templateThumbs() {
		$$('[data-tpl]').forEach(function (el) {
			var t = TA.templates[el.getAttribute('data-tpl')];
			if (!t) { return; }
			var c = Object.assign({}, TA.defaults, t.values);
			el.innerHTML = c.type === 'sticky' ? mockHeader(c) : barHtml(c, false);
		});
	}
	templateThumbs();

	/* ---------- help page selector tester ---------- */
	function fetchHome() {
		return window.fetch(TA.homeUrl, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { return new DOMParser().parseFromString(t, 'text/html'); });
	}
	function countOn(dom, sel) { try { return dom.querySelectorAll(sel).length; } catch (e) { return 0; } }
	$$('[data-tn-test-selector]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var out = btn.parentNode.querySelector('.tn-test-result');
			out.textContent = I.detecting;
			fetchHome().then(function (dom) {
				var n = countOn(dom, btn.getAttribute('data-tn-test-selector'));
				out.textContent = n ? I.found.replace('%d', n) : I.notFound;
			}).catch(function () { out.textContent = I.detectFail; });
		});
	});

	/* ================= editor ================= */
	var form = $('#tn-form');
	if (!form) { return; }
	var wizard = form.getAttribute('data-mode') === 'wizard';
	var barId = num(form.getAttribute('data-bar-id'));
	var step = num(form.getAttribute('data-start'), 1);
	var device = 'desktop';
	var dirty = false, saving = false;
	var panels = $$('.tn-panel', form);
	var stage = $('#tn-stage'), frame = $('#tn-frame'), note = $('#tn-preview-note');

	function fieldsOf(key) { return $$('[data-key="' + key + '"]', form); }
	function getCfg() {
		var c = {};
		$$('[data-key]', form).forEach(function (el) {
			var k = el.getAttribute('data-key');
			if (el.type === 'radio') { if (el.checked) { c[k] = el.value; } return; }
			if (el.getAttribute('data-multi')) { c[k] = c[k] || []; if (el.checked) { c[k].push(el.value); } return; }
			if (el.type === 'checkbox') { c[k] = el.checked; return; }
			c[k] = el.value;
		});
		c.enabled = c.enabled === true || c.enabled === '1';
		return c;
	}
	function setField(key, val) {
		fieldsOf(key).forEach(function (el) {
			if (el.type === 'radio') { el.checked = (el.value === String(val)); }
			else if (el.getAttribute('data-multi')) { el.checked = Array.isArray(val) && val.indexOf(el.value) > -1; }
			else if (el.type === 'checkbox') { el.checked = !!val; }
			else { el.value = val; }
			var hex = el.parentNode && el.parentNode.querySelector('.tn-hex');
			if (hex && el.type === 'color') { hex.textContent = el.value; }
		});
	}
	function setMany(obj) { Object.keys(obj).forEach(function (k) { setField(k, obj[k]); }); }

	/* conditional fields */
	function evalIf(expr, c) {
		var m;
		if ((m = /^(\w+)!=(.*)$/.exec(expr))) { return String(c[m[1]]) !== m[2]; }
		if ((m = /^(\w+)=(.*)$/.exec(expr))) { return String(c[m[1]]) === m[2]; }
		var v = c[expr];
		if (typeof v === 'string') { return v !== '' && v !== '0'; }
		return !!v;
	}
	function applyConditions(c) {
		$$('[data-if]', form).forEach(function (el) { el.hidden = !evalIf(el.getAttribute('data-if'), c); });
		$$('[data-types]', form).forEach(function (el) {
			if (el.classList.contains('tn-panel')) { return; }
			el.hidden = el.getAttribute('data-types').split(' ').indexOf(c.type) < 0;
		});
		$$('.tn-tpl-card', form).forEach(function (el) { el.hidden = el.getAttribute('data-types') !== c.type; });
	}

	/* panel visibility */
	function applyView(c) {
		var shown = [];
		panels.forEach(function (p) {
			var types = p.getAttribute('data-types');
			var typeOk = !types || types.split(' ').indexOf(c.type) > -1;
			var s = num(p.getAttribute('data-step'));
			var stepOk = wizard ? s === step : true;
			var modeOnly = p.getAttribute('data-mode');
			var modeOk = !modeOnly || (modeOnly === 'wizard' && wizard);
			if (!wizard && p.getAttribute('data-panel') === 'template' && !form.__showTpl) { modeOk = false; }
			var vis = typeOk && stepOk && modeOk;
			p.hidden = !vis;
			if (vis) { shown.push(p); }
		});
		if (wizard) {
			var firstDetails = shown.filter(function (p) { return p.tagName === 'DETAILS'; })[0];
			if (firstDetails && !firstDetails.__opened) { firstDetails.open = true; firstDetails.__opened = true; }
			$$('.tn-step-btn', form).forEach(function (b) {
				var n = num(b.getAttribute('data-goto'));
				b.parentNode.classList.toggle('is-current', n === step);
				b.parentNode.classList.toggle('is-done', n < step);
				b.setAttribute('aria-current', n === step ? 'step' : 'false');
			});
			$('#tn-back').hidden = step === 1;
			$('#tn-next').hidden = step === 6;
			$('#tn-publish').hidden = step !== 6;
			$('#tn-save-draft').hidden = step !== 6;
			var pv = $('#tn-preview'); if (pv) { pv.classList.toggle('is-off', step <= 2); }
		}
		$$('.tn-choice', form).forEach(function (b) { b.classList.toggle('is-selected', b.getAttribute('data-type') === c.type); b.setAttribute('aria-pressed', b.getAttribute('data-type') === c.type ? 'true' : 'false'); });
		$$('.tn-tpl-card', form).forEach(function (b) { b.classList.toggle('is-selected', b.getAttribute('data-template') === c.template); });
	}

	/* preview */
	var DEV_W = { desktop: '100%', tablet: '768px', mobile: '375px' };
	function devEnabled(c) { return device === 'desktop' ? c.dev_desktop : device === 'tablet' ? c.dev_tablet : c.dev_mobile; }
	var cdTimer = null;
	function renderPreview(c) {
		frame.style.maxWidth = DEV_W[device];
		var html;
		if (c.type === 'sticky') {
			html = '<div class="tn-mock">' + mockHeader(c) + MOCK_BODY + '</div>';
			note.textContent = I.previewSticky;
		} else {
			var bar = barHtml(c, true);
			html = '<div class="tn-mock">' + (c.pos === 'top' ? bar : mockHeader({})) + MOCK_BODY + (c.pos === 'bottom' ? bar : '') + '</div>';
			note.textContent = I.previewBar + (c.extra_messages ? ' ' + I.rotating : '');
		}
		if (!devEnabled(c)) { html += '<div class="tn-hidden-note">' + esc(I.hiddenDevice) + '</div>'; }
		stage.innerHTML = html;
		if (cdTimer) { window.clearInterval(cdTimer); cdTimer = null; }
		if ($('[data-cd]', stage)) { cdTimer = window.setInterval(function () { var el = $('[data-cd]', stage); if (el) { el.textContent = cdText(getCfg()); } }, 1000); }
		var dh = $('#tn-dev-help');
		if (dh) { dh.textContent = c.type === 'sticky' ? 'Sticky behavior is active on:' : 'Show this bar on:'; }
	}

	/* validation (mirrors the server; the server is the authority) */
	function ts(s) { var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(s || ''); return m ? Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5]) : 0; }
	function validate(c) {
		var e = [];
		if (c.type === 'sticky') {
			if (!String(c.st_selector).trim()) { e.push(I.needSelector); }
		} else {
			var plain = cleanMessage(c.message).replace(/<[^>]*>/g, '').trim();
			if (!plain && !String(c.btn_text).trim()) { e.push(I.needMessage); }
			if (String(c.btn_text).trim() && !String(c.btn_url).trim()) { e.push(I.needBtnUrl); }
			if (String(c.link_text).trim() && !String(c.link_url).trim()) { e.push(I.linkUrl); }
			if (c.countdown_on && !c.countdown_end) { e.push(I.needCdEnd); }
		}
		if (ts(c.start) && ts(c.end) && ts(c.end) <= ts(c.start)) { e.push(I.badRange); }
		return e;
	}
	function showNotice(type, html) {
		var n = $('#tn-notices');
		n.innerHTML = html ? '<div class="notice notice-' + type + ' inline"><p>' + html + '</p></div>' : '';
		if (html && n.scrollIntoView) { n.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
	}
	function listErrors(errs) { return '<ul class="tn-errlist">' + errs.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>'; }

	function refresh() {
		var c = getCfg();
		$$('.tn-hex', form).forEach(function (h) { var i = h.parentNode.querySelector('input[type=color]'); if (i) { h.textContent = i.value; } });
		applyConditions(c);
		applyView(c);
		renderPreview(c);
		if (wizard && step === 6) { renderReview(c); }
		return c;
	}
	var raf = null;
	function schedule() { if (raf) { return; } raf = window.requestAnimationFrame(function () { raf = null; refresh(); }); }
	form.addEventListener('input', function () { dirty = true; schedule(); });
	form.addEventListener('change', function () { dirty = true; schedule(); });
	window.addEventListener('beforeunload', function (e) { if (dirty && !saving) { e.preventDefault(); e.returnValue = I.unsaved; return I.unsaved; } });

	/* device buttons */
	$$('[data-device]', form).forEach(function (b) {
		b.addEventListener('click', function () {
			device = b.getAttribute('data-device');
			$$('[data-device]', form).forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
			refresh();
		});
	});

	/* type + templates */
	function applyTemplate(slug) {
		var t = TA.templates[slug];
		if (!t) { return; }
		setMany(t.values);
		setField('template', slug);
		dirty = true;
		refresh();
	}
	$$('.tn-choice', form).forEach(function (b) {
		b.addEventListener('click', function () {
			var type = b.getAttribute('data-type'), cur = getCfg();
			setField('type', type);
			var isStickyTpl = /^sticky_/.test(cur.template);
			if (type === 'sticky' && !isStickyTpl) { applyTemplate('sticky_light'); setField('name', 'Sticky header'); }
			if (type === 'notification' && isStickyTpl) { applyTemplate('announcement'); setField('name', 'My announcement'); }
			dirty = true; refresh();
			if (wizard) { go(2); }
		});
	});
	$$('.tn-tpl-card', form).forEach(function (b) {
		b.addEventListener('click', function () {
			if (!wizard && !window.confirm(I.applyTpl)) { return; }
			applyTemplate(b.getAttribute('data-template'));
		});
	});
	if (!wizard) {
		var tplPanel = $('[data-panel="template"]', form);
		if (tplPanel) {
			var tb = doc.createElement('button');
			tb.type = 'button'; tb.className = 'button'; tb.textContent = 'Templates';
			tb.addEventListener('click', function () { form.__showTpl = !form.__showTpl; refresh(); });
			$('.tn-editor-actions', form).insertBefore(tb, $('.tn-editor-actions', form).firstChild);
		}
	}

	/* wizard navigation */
	function go(n) {
		step = Math.max(1, Math.min(6, n));
		refresh();
		var top = $('#tn-steps'); if (top && top.scrollIntoView) { top.scrollIntoView({ block: 'nearest' }); }
	}
	function stepErrors(c, from) {
		var e = validate(c);
		if (from === 3 && c.type === 'notification') { e = e.filter(function (x) { return x === I.needMessage || x === I.needBtnUrl || x === I.linkUrl; }); }
		else if (from === 3) { e = e.filter(function (x) { return x === I.needSelector; }); }
		else if (from < 5) { e = []; }
		return e;
	}
	if (wizard) {
		$('#tn-next').addEventListener('click', function () {
			var c = getCfg(), errs = stepErrors(c, step);
			if (errs.length) { showNotice('error', listErrors(errs)); return; }
			showNotice('', '');
			go(step + 1);
		});
		$('#tn-back').addEventListener('click', function () { showNotice('', ''); go(step - 1); });
		$$('.tn-step-btn', form).forEach(function (b) {
			b.addEventListener('click', function () {
				var target = num(b.getAttribute('data-goto'));
				if (target > step) { var errs = stepErrors(getCfg(), step); if (errs.length) { showNotice('error', listErrors(errs)); return; } }
				go(target);
			});
		});
		$('#tn-publish').addEventListener('click', function () { setField('enabled', '1'); save(true); });
		$('#tn-save-draft').addEventListener('click', function () { setField('enabled', '0'); save(false); });
	} else {
		$('#tn-save').addEventListener('click', function () { save(false); });
	}
	function renderReview(c) {
		var errs = validate(c), ul = $('#tn-review'), html = '';
		if (errs.length) { errs.forEach(function (x) { html += '<li class="is-bad">' + esc(x) + '</li>'; }); }
		else { html += '<li class="is-ok">' + esc(I.allGood) + '</li>'; }
		ul.innerHTML = html;
		$('#tn-publish').disabled = errs.length > 0;
	}

	/* save */
	function save(publishing) {
		var c = getCfg(), errs = validate(c);
		if (errs.length) { showNotice('error', listErrors(errs)); return; }
		saving = true;
		var fd = new FormData(form);
		fd.append('action', 'topnote_save');
		fd.append('nonce', TA.nonce);
		fd.append('id', String(barId));
		showNotice('info', esc(I.saving));
		window.fetch(TA.ajax, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (res) {
			saving = false;
			if (!res || !res.success) {
				var e = res && res.data && res.data.errors ? res.data.errors : [I.error];
				showNotice('error', listErrors(e));
				return;
			}
			var d = res.data;
			barId = d.id; dirty = false;
			form.setAttribute('data-bar-id', barId);
			var st = $('#tn-status'); st.textContent = d.label; st.className = 'tn-badge tn-badge--' + d.status;
			var vs = $('#tn-view-site'); vs.href = d.viewUrl; vs.hidden = false;
			if (window.history && window.history.replaceState) { window.history.replaceState(null, '', d.editUrl + (wizard ? '' : '')); }
			var msg = esc(publishing ? I.published : I.saved);
			if (d.warnings && d.warnings.length) { msg += listWarn(d.warnings); }
			showNotice(d.warnings && d.warnings.length ? 'warning' : 'success', msg);
		}).catch(function () { saving = false; showNotice('error', esc(I.error)); });
	}
	function listWarn(w) { return '<ul class="tn-errlist">' + w.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>'; }

	/* message toolbar */
	var msgBox = $('#tn-f-message');
	function wrapSel(tag, attrs) {
		var s = msgBox.selectionStart, e = msgBox.selectionEnd, v = msgBox.value, sel = v.slice(s, e) || '';
		var open = '<' + tag + (attrs || '') + '>', ins = open + sel + '</' + tag + '>';
		msgBox.value = v.slice(0, s) + ins + v.slice(e);
		var pos = s + open.length + sel.length;
		msgBox.focus(); msgBox.setSelectionRange(pos, pos);
		msgBox.dispatchEvent(new Event('input', { bubbles: true }));
	}
	$$('[data-fmt]', form).forEach(function (b) {
		b.addEventListener('click', function () {
			var f = b.getAttribute('data-fmt');
			if (f === 'a') {
				var url = window.prompt(I.urlPrompt, 'https://');
				if (url && /^(https?:\/\/|mailto:|tel:|\/)/i.test(url.trim())) { wrapSel('a', ' href="' + url.trim().replace(/"/g, '') + '"'); }
			} else { wrapSel(f); }
		});
	});
	$$('[data-emoji]', form).forEach(function (b) {
		b.addEventListener('click', function () {
			var s = msgBox.selectionStart, v = msgBox.value, em = b.getAttribute('data-emoji');
			msgBox.value = v.slice(0, s) + em + v.slice(msgBox.selectionEnd);
			msgBox.focus(); msgBox.setSelectionRange(s + em.length, s + em.length);
			msgBox.dispatchEvent(new Event('input', { bubbles: true }));
		});
	});

	/* media picker */
	var pick = $('#tn-pick-image');
	if (pick && window.wp && wp.media) {
		pick.addEventListener('click', function () {
			var m = wp.media({ multiple: false, library: { type: 'image' } });
			m.on('select', function () {
				var a = m.state().get('selection').first().toJSON();
				setField('bg_image', a.url); dirty = true; refresh();
			});
			m.open();
		});
	}

	/* selector detection */
	var CANDIDATES = ['#masthead', '#site-header', '.site-header', 'header.wp-block-template-part', '.wp-site-blocks > header', '.elementor-location-header', 'header#header', '#header', '.main-header', '#site-navigation', 'nav.main-navigation', '.main-navigation', 'header[role="banner"]', 'header'];
	var msgEl = $('#tn-detect-msg'), selInput = $('#tn-f-st_selector');
	function setMsg(t) { if (msgEl) { msgEl.textContent = t; } }
	if ($('#tn-detect')) {
		$('#tn-detect').addEventListener('click', function () {
			setMsg(I.detecting);
			fetchHome().then(function (dom) {
				var found = CANDIDATES.filter(function (s) { return countOn(dom, s) > 0; });
				var wrap = $('#tn-detect-wrap'), sel = $('#tn-detect-select');
				if (!found.length) { setMsg(I.detectNone); wrap.hidden = true; return; }
				sel.innerHTML = '<option value="">' + esc(I.detectPick) + '</option>' + found.map(function (s) { return '<option value="' + esc(s) + '">' + esc(s) + '</option>'; }).join('');
				wrap.hidden = false; setMsg('');
			}).catch(function () { setMsg(I.detectFail); });
		});
		$('#tn-detect-select').addEventListener('change', function (e) {
			if (e.target.value) { selInput.value = e.target.value; dirty = true; refresh(); }
		});
		$('#tn-test-sel').addEventListener('click', function () {
			var s = selInput.value.trim();
			if (!s) { setMsg(I.needSelector); return; }
			setMsg(I.detecting);
			fetchHome().then(function (dom) { var n = countOn(dom, s); setMsg(n ? I.found.replace('%d', n) : I.notFound); }).catch(function () { setMsg(I.detectFail); });
		});
	}
	var rs = $('#tn-reset-sticky');
	if (rs) {
		rs.addEventListener('click', function () {
			var o = {};
			['st_distance', 'st_transition', 'st_duration', 'st_colors', 'st_bg', 'st_opacity', 'st_text', 'st_link', 'st_hide_on_scroll', 'z_index'].forEach(function (k) { o[k] = TA.defaults[k]; });
			setMany(o); dirty = true; refresh();
		});
	}

	if (wizard) { form.classList.add('is-wizard'); }
	refresh();
})();
