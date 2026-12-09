/* Custom select dropdowns (progressive enhancement).
   The native <select> stays in the DOM (forms, validation, Alpine x-model, change events all keep working);
   this script only replaces what people see and touch. Opt out with data-native. No cookies / storage. */
(function () {
  'use strict';
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var CHEVRON = '<svg class="cs-chev" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M5 7.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  var CHECK = '<svg class="cs-check" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M4.5 10.5l3.5 3.5 7.5-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  var uid = 0, openInst = null, all = [];
  var selIndexDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');

  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  function Cs(sel) {
    var self = this; this.sel = sel; this.id = 'cs' + (++uid); this.hl = -1; this.typed = ''; this.typedAt = 0; this.cache = -2;
    var wrap = this.wrap = document.createElement('div'); wrap.className = 'cs';
    var btn = this.btn = document.createElement('button'); btn.type = 'button'; btn.className = 'cs-btn';
    btn.setAttribute('role', 'combobox'); btn.setAttribute('aria-haspopup', 'listbox'); btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-controls', this.id + '-l');
    btn.innerHTML = '<span class="cs-val"></span>' + CHEVRON;
    this.val = btn.firstChild;
    sel.parentNode.insertBefore(wrap, sel); wrap.appendChild(btn); wrap.appendChild(sel);
    sel.classList.add('cs-native'); sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true');
    var lab = sel.id && document.querySelector('label[for="' + sel.id + '"]');
    if (lab) { if (!lab.id) lab.id = this.id + '-lab'; btn.setAttribute('aria-labelledby', lab.id); }
    else if (sel.getAttribute('aria-label')) btn.setAttribute('aria-label', sel.getAttribute('aria-label'));
    var list = this.list = document.createElement('div'); list.className = 'cs-list'; list.id = this.id + '-l'; list.setAttribute('role', 'listbox');

    btn.addEventListener('click', function () { self.isOpen ? self.close(true) : self.open(); });
    btn.addEventListener('keydown', function (e) { self.key(e); });
    sel.addEventListener('focus', function () { btn.focus(); });
    sel.addEventListener('change', function () { self.refresh(); });
    sel.addEventListener('invalid', function () { btn.classList.add('is-invalid'); });
    if (sel.form) sel.form.addEventListener('reset', function () { setTimeout(function () { self.refresh(); }, 0); });
    list.addEventListener('pointerdown', function (e) { e.preventDefault(); });
    list.addEventListener('click', function (e) { var o = e.target.closest('.cs-opt'); if (o && !o.classList.contains('is-disabled')) self.choose(+o.dataset.i); });
    list.addEventListener('pointermove', function (e) { var o = e.target.closest('.cs-opt'); if (o && !o.classList.contains('is-disabled')) self.setHl(+o.dataset.i, false); });
    this.refresh(true);
  }

  Cs.prototype.refresh = function (force) {
    var s = this.sel, i = selIndexDesc.get.call(s);
    var o = s.options[i];
    var txt = o ? o.text : '';
    this.cache = i;
    this.val.textContent = txt;
    this.btn.classList.toggle('is-empty', !o || o.value === '');
    this.btn.disabled = s.disabled;
    this.wrap.classList.toggle('is-disabled', s.disabled);
    if (o && o.value !== '' || !this.btn.classList.contains('is-empty')) this.btn.classList.remove('is-invalid');
    if (this.isOpen) this.build();
  };

  Cs.prototype.build = function () {
    var s = this.sel, h = '', cur = selIndexDesc.get.call(s), group = null;
    Array.prototype.forEach.call(s.children, function (n) {
      if (n.tagName === 'OPTGROUP') {
        h += '<div class="cs-group" role="presentation">' + esc(n.label) + '</div>';
        Array.prototype.forEach.call(n.children, function (o) { h += item(o); });
      } else if (n.tagName === 'OPTION') h += item(n);
    });
    function item(o) {
      return '<div class="cs-opt' + (o.index === cur ? ' is-sel' : '') + (o.disabled ? ' is-disabled' : '') + '" role="option" id="' + 'cso' + o.index + '-' + uid + '" data-i="' + o.index + '" aria-selected="' + (o.index === cur) + '"' + (o.disabled ? ' aria-disabled="true"' : '') + '><span>' + esc(o.text) + '</span>' + CHECK + '</div>';
    }
    this.list.innerHTML = h;
  };

  Cs.prototype.opts = function () { return this.list.querySelectorAll('.cs-opt'); };
  Cs.prototype.setHl = function (i, scroll) {
    var os = this.opts(), self = this;
    Array.prototype.forEach.call(os, function (o) { var on = +o.dataset.i === i; o.classList.toggle('is-hl', on); if (on) { self.btn.setAttribute('aria-activedescendant', o.id); if (scroll) o.scrollIntoView({ block: 'nearest' }); } });
    this.hl = i;
  };
  Cs.prototype.step = function (d) {
    var os = Array.prototype.filter.call(this.opts(), function (o) { return !o.classList.contains('is-disabled'); });
    if (!os.length) return;
    var idx = os.findIndex(function (o) { return +o.dataset.i === this.hl; }, this);
    idx = idx < 0 ? (d > 0 ? 0 : os.length - 1) : Math.max(0, Math.min(os.length - 1, idx + d));
    this.setHl(+os[idx].dataset.i, true);
  };
  Cs.prototype.edge = function (end) {
    var os = Array.prototype.filter.call(this.opts(), function (o) { return !o.classList.contains('is-disabled'); });
    if (os.length) this.setHl(+os[end ? os.length - 1 : 0].dataset.i, true);
  };

  Cs.prototype.place = function () {
    var r = this.btn.getBoundingClientRect(), l = this.list, vh = innerHeight, gap = 6;
    var below = vh - r.bottom - 12, above = r.top - 12;
    l.style.maxHeight = '';
    var natural = Math.min(l.scrollHeight, 320);
    var up = below < Math.min(natural, 220) && above > below;
    var h = Math.max(120, Math.min(natural, up ? above : below));
    l.style.maxHeight = h + 'px';
    l.style.minWidth = Math.max(r.width, 240) + 'px'; l.style.width = 'max-content'; l.style.maxWidth = Math.min(400, innerWidth - 16) + 'px';
    l.style.left = Math.max(8, Math.min(r.left, innerWidth - l.offsetWidth - 8)) + 'px';
    l.style.top = up ? (r.top - gap - Math.min(h, l.scrollHeight)) + 'px' : (r.bottom + gap) + 'px';
    l.classList.toggle('is-up', up);
  };

  Cs.prototype.open = function () {
    if (this.sel.disabled) return;
    if (openInst && openInst !== this) openInst.close();
    this.build(); this.isOpen = true; openInst = this;
    document.body.appendChild(this.list);
    this.place();
    this.btn.setAttribute('aria-expanded', 'true'); this.wrap.classList.add('is-open');
    var cur = selIndexDesc.get.call(this.sel); this.setHl(cur < 0 ? -1 : cur, true);
    var l = this.list; requestAnimationFrame(function () { l.classList.add('is-on'); });
    if (this.hl < 0) this.step(1);
  };
  Cs.prototype.close = function (focus) {
    if (!this.isOpen) return; this.isOpen = false; if (openInst === this) openInst = null;
    var l = this.list, self = this;
    this.btn.setAttribute('aria-expanded', 'false'); this.btn.removeAttribute('aria-activedescendant'); this.wrap.classList.remove('is-open');
    l.classList.remove('is-on');
    setTimeout(function () { if (!self.isOpen && l.parentNode) l.parentNode.removeChild(l); }, reduce ? 0 : 180);
    if (focus) this.btn.focus();
  };
  Cs.prototype.choose = function (i) {
    var s = this.sel, changed = selIndexDesc.get.call(s) !== i;
    selIndexDesc.set.call(s, i); this.refresh();
    if (changed) { s.dispatchEvent(new Event('input', { bubbles: true })); s.dispatchEvent(new Event('change', { bubbles: true })); }
    this.close(true);
  };
  Cs.prototype.key = function (e) {
    var k = e.key;
    if (!this.isOpen) {
      if (k === 'ArrowDown' || k === 'ArrowUp' || k === 'Enter' || k === ' ') { e.preventDefault(); this.open(); }
      else if (k.length === 1 && !e.ctrlKey && !e.metaKey) { this.open(); this.type(k); }
      return;
    }
    if (k === 'ArrowDown') { e.preventDefault(); this.step(1); }
    else if (k === 'ArrowUp') { e.preventDefault(); this.step(-1); }
    else if (k === 'Home') { e.preventDefault(); this.edge(false); }
    else if (k === 'End') { e.preventDefault(); this.edge(true); }
    else if (k === 'Enter' || k === ' ') { e.preventDefault(); if (this.hl >= 0) this.choose(this.hl); else this.close(true); }
    else if (k === 'Escape') { e.preventDefault(); e.stopPropagation(); this.close(true); }
    else if (k === 'Tab') { this.close(); }
    else if (k.length === 1 && !e.ctrlKey && !e.metaKey) { this.type(k); }
  };
  Cs.prototype.type = function (c) {
    var now = Date.now(); this.typed = (now - this.typedAt > 700 ? '' : this.typed) + c.toLowerCase(); this.typedAt = now;
    var os = this.opts(), t = this.typed;
    for (var n = 0; n < os.length; n++) { if (!os[n].classList.contains('is-disabled') && os[n].textContent.toLowerCase().indexOf(t) === 0) { this.setHl(+os[n].dataset.i, true); return; } }
  };

  function enhance(sel) {
    if (sel.__cs || sel.multiple || sel.size > 1 || sel.hasAttribute('data-native') || sel.closest('[data-native]')) return;
    sel.__cs = new Cs(sel); all.push(sel.__cs);
  }
  function scan(root) { (root.querySelectorAll ? root.querySelectorAll('select') : []).forEach(enhance); }

  // Keep the visible label in step with programmatic changes (Alpine x-model, resets) – cheap check, only while visible.
  setInterval(function () {
    if (document.hidden) return;
    for (var i = 0; i < all.length; i++) {
      var c = all[i];
      if (!c.sel.isConnected) { all.splice(i--, 1); continue; }
      if (selIndexDesc.get.call(c.sel) !== c.cache || c.btn.disabled !== c.sel.disabled) c.refresh();
    }
  }, 350);

  document.addEventListener('pointerdown', function (e) { if (openInst && !openInst.list.contains(e.target) && !openInst.wrap.contains(e.target)) openInst.close(); }, true);
  addEventListener('resize', function () { if (openInst) openInst.place(); }, { passive: true });
  addEventListener('scroll', function (e) { if (openInst && !openInst.list.contains(e.target)) openInst.place(); }, { passive: true, capture: true });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && openInst) openInst.close(true); }, true);

  function start() {
    scan(document);
    new MutationObserver(function (muts) {
      muts.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (n.tagName === 'SELECT') enhance(n); else scan(n); } }); });
    }).observe(document.documentElement, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
