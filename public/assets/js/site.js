/* Public website behaviour. Loaded before Alpine so the components below are registered in time. */
(function () {
  'use strict';

  const todayIso = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  const base = document.querySelector('link[rel="canonical"]') ? '' : '';
  const appUrl = (path) => (window.APP_BASE || '') + path;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Keep the mega menu inside the viewport: shift it left if it would overflow, and keep the pointer arrow on its trigger. */
window.fitMega = function (el) {
  if (!el) return;
  el.style.setProperty('--mega-shift', '0px'); el.style.setProperty('--mega-arrow', '66px');
  const r = el.getBoundingClientRect(), over = r.right - (innerWidth - 16);
  if (over > 0) { const sh = Math.min(over, Math.max(0, r.left - 16)); el.style.setProperty('--mega-shift', -sh + 'px'); el.style.setProperty('--mega-arrow', (66 + sh) + 'px'); }
};
document.addEventListener('alpine:init', () => {
    /* Root component on <body>: header state, mobile nav, quote popup. */
    Alpine.data('site', () => ({
      scrolled: false,
      mobileNav: false,
      copied: false,
      today: todayIso(),
      quote: { open: false, sending: false, done: false, message: '', errors: {}, interest: '', token: null, stamp: null, sk: null },
      init() {
        const onScroll = () => { this.scrolled = window.scrollY > 40; };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        this.$watch('mobileNav', (v) => document.documentElement.classList.toggle('no-scroll', v));
        this.$watch('quote.open', (v) => document.documentElement.classList.toggle('no-scroll', v));
      },
      closeAll() { this.mobileNav = false; this.quote.open = false; },
      async openQuote(interest) {
        this.quote = Object.assign(this.quote, { open: true, done: false, message: '', errors: {}, sending: false });
        if (typeof interest === 'string' && interest) this.quote.interest = interest;
        try {
          const res = await fetch(appUrl('/api/csrf'), { credentials: 'same-origin', headers: { Accept: 'application/json' } });
          const data = await res.json();
          Object.assign(this.quote, { token: data.token, stamp: data.stamp, sk: data.sk });
        } catch (e) { this.quote.message = 'Verbindung fehlgeschlagen. Bitte versuchen Sie es erneut.'; }
        this.$nextTick(() => { const f = document.querySelector('.modal input[name="name"]'); f && f.focus(); });
      },
      async submitQuote(form) {
        this.quote.errors = {};
        this.quote.message = '';
        const fd = new FormData(form);
        // Browser-side validation mirrors the server rules (server always re-validates).
        const errs = {};
        if (!String(fd.get('name') || '').trim()) errs.name = 'Bitte geben Sie Ihren Namen ein.';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(fd.get('email') || ''))) errs.email = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';
        if (!String(fd.get('tour_interest') || '').trim()) errs.tour_interest = 'Bitte nennen Sie eine Tour oder ein Reiseziel.';
        const people = parseInt(fd.get('people'), 10);
        if (!(people >= 1 && people <= 60)) errs.people = 'Bitte 1 bis 60 Personen angeben.';
        if (!fd.get('consent')) errs.consent = 'Bitte stimmen Sie der Datenverarbeitung zu.';
        if (Object.keys(errs).length) { this.quote.errors = errs; return; }
        fd.append('_token', this.quote.token || '');
        fd.append('_ts', this.quote.stamp || '');
        fd.append('_sk', this.quote.sk || '');
        fd.append('source', location.href);
        this.quote.sending = true;
        try {
          const res = await fetch(appUrl('/angebot'), { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.ok) {
            this.quote.done = true;
            this.quote.message = data.message;
            form.reset();
          } else if (res.status === 422 && data.errors) {
            Object.keys(data.errors).forEach((k) => { this.quote.errors[k] = data.errors[k][0]; });
          } else if (res.status === 419) {
            await this.openQuote();
            this.quote.message = data.message || 'Bitte senden Sie das Formular erneut.';
          } else {
            this.quote.message = data.message || 'Die Anfrage konnte nicht gesendet werden. Bitte versuchen Sie es erneut.';
          }
        } catch (e) {
          this.quote.message = 'Verbindung fehlgeschlagen. Bitte prüfen Sie Ihre Internetverbindung.';
        } finally {
          this.quote.sending = false;
        }
      },
    }));

    /* Scroll-snap slider. mobileOnly: autoplay only on phones (one card at a time). */
    Alpine.data('slider', (opts = {}) => ({
      index: 0, count: 0, progress: 0, timer: null, paused: false,
      init() {
        this.count = this.$refs.track.children.length;
        this.sync();
        if (opts.autoplay && !reduceMotion) this.start();
        window.addEventListener('resize', () => this.sync(), { passive: true });
      },
      autoplayActive() { return !opts.mobileOnly || window.matchMedia('(max-width: 767px)').matches; },
      start() { clearInterval(this.timer); this.timer = setInterval(() => { if (!this.paused && this.autoplayActive() && !document.hidden) this.next(true); }, opts.autoplay); },
      pause() { this.paused = true; },
      resume(delay) { if (delay) { setTimeout(() => (this.paused = false), delay); } else { this.paused = false; } },
      step() { const c = this.$refs.track.children[0]; if (!c) return 1; const gap = parseFloat(getComputedStyle(this.$refs.track).columnGap) || 0; return c.getBoundingClientRect().width + gap; },
      perView() { return Math.max(1, Math.round(this.$refs.track.clientWidth / this.step())); },
      maxIndex() { return Math.max(0, this.count - this.perView()); },
      go(i) {
        const max = this.maxIndex();
        this.index = i > max ? 0 : (i < 0 ? max : i);
        this.$refs.track.scrollTo({ left: this.index * this.step(), behavior: reduceMotion ? 'auto' : 'smooth' });
        this.updateProgress();
      },
      next(auto) { this.go(this.index + 1); },
      prev() { this.go(this.index - 1); },
      sync() {
        const t = this.$refs.track;
        this.index = Math.round(t.scrollLeft / this.step());
        this.updateProgress();
      },
      updateProgress() { const max = this.maxIndex(); this.progress = max === 0 ? 100 : Math.round(((this.index + 1) / (max + 1)) * 100); },
    }));

    /* Destinations coverflow: 3D carousel with wrap-around, dots, drag/swipe, keyboard, autoplay that pauses on hover/focus. */
    Alpine.data('coverflow', (count) => ({
      active: Math.floor(count / 2), count, hover: false, drag: null, moved: false, timer: null, resume: 0,
      init() {
        if (!reduceMotion) this.timer = setInterval(() => { if (!document.hidden && !this.hover && Date.now() > this.resume) this.next(); }, 3000);
        addEventListener('resize', () => { this.active = this.active; }, { passive: true });
      },
      delta(i) { let d = i - this.active; const h = this.count / 2; if (d > h) d -= this.count; if (d < -h) d += this.count; return d; },
      style(i) {
        const d = this.delta(i), a = Math.abs(d), w = window.innerWidth;
        const narrow = w < 768, vis = narrow ? 1 : 2;
        const x = d * (narrow ? 58 : 60);
        const rot = reduceMotion ? 0 : -d * (narrow ? 10 : 14);
        const z = -a * 90;
        const sc = 1 - a * (narrow ? 0.1 : 0.08);
        return `transform: translateX(calc(-50% + ${x}%)) translateZ(${z}px) rotateY(${rot}deg) scale(${sc}); z-index: ${20 - a}; opacity: ${a <= vis ? 1 : 0}; pointer-events: ${a <= vis ? 'auto' : 'none'}; filter: brightness(${a === 0 ? 1 : 0.72}) saturate(${a === 0 ? 1 : 0.85});`;
      },
      go(i, user) { this.active = ((i % this.count) + this.count) % this.count; if (user) this.resume = Date.now() + 6000; },
      next(user) { this.go(this.active + 1, user); },
      prev(user) { this.go(this.active - 1, user); },
      down(e) { if (e.pointerType === 'mouse' && e.button !== 0) return; if (e.target.closest('button')) return; this.drag = { x: e.clientX, y: e.clientY }; this.moved = false; },
      up(e) {
        if (!this.drag) return;
        const dx = e.clientX - this.drag.x, dy = e.clientY - this.drag.y; this.drag = null;
        if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.2) { this.moved = true; dx < 0 ? this.next(true) : this.prev(true); setTimeout(() => { this.moved = false; }, 60); }
      },
    }));

    /* Hero background slideshow: cross-fades between the images chosen in the admin. */
    Alpine.data('heroSlides', (count) => ({
      cur: 0, count,
      init() {
        if (reduceMotion || count < 2) return;
        setInterval(() => { if (!document.hidden) this.cur = (this.cur + 1) % this.count; }, 6500);
      },
    }));

    Alpine.data('lightbox', (items) => ({
      items, index: 0, open: false, shift: 0,
      show(i) { this.index = i; this.open = true; },
      // Slide direction: the old image leaves the way the user is going, the new one enters from that side.
      go(delta) {
        if (reduceMotion) { this.index = (this.index + delta + this.items.length) % this.items.length; return; }
        this.shift = -delta * 60;
        setTimeout(() => { this.index = (this.index + delta + this.items.length) % this.items.length; this.shift = delta * 60; requestAnimationFrame(() => requestAnimationFrame(() => { this.shift = 0; })); }, 180);
      },
      next() { this.go(1); },
      prev() { this.go(-1); },
    }));
  });

  /* Reveal-on-scroll (subtle). */
  if (!reduceMotion && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('js-reveal');
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px' });
    document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('.reveal').forEach((el) => io.observe(el)));
  }

  /* Cookie-free analytics beacon: no cookies, no storage, no IP stored server-side. */
  window.addEventListener('load', () => {
    try {
      if (navigator.doNotTrack === '1' || navigator.globalPrivacyControl) return;
      const body = document.body;
      const payload = {
        p: location.pathname + location.search,
        r: document.referrer || '',
        t: body.dataset.pt || 'other',
        id: body.dataset.id || '',
        w: window.innerWidth,
        l: navigator.language || '',
        tz: (Intl.DateTimeFormat().resolvedOptions().timeZone) || '',
      };
      const data = new URLSearchParams({ d: JSON.stringify(payload) });
      if (navigator.sendBeacon) navigator.sendBeacon(appUrl('/a'), data);
      else fetch(appUrl('/a'), { method: 'POST', body: data, keepalive: true, credentials: 'omit' });
    } catch (e) { /* ignore */ }
  });

  /* Image frames: lazy images sit in a softly shimmering frame and fade in once they have loaded. */
  document.addEventListener('DOMContentLoaded', () => {
    const SKIP = '.hero-bg, .brand, .site-footer .brand, [data-no-frame]';
    const prep = (img) => {
      if (img.__framed || img.complete || img.closest(SKIP)) return;
      img.__framed = true;
      const frame = (img.parentElement && img.parentElement.tagName === 'PICTURE' ? img.parentElement.parentElement : img.parentElement);
      if (!frame) return;
      frame.classList.add('img-frame');
      img.classList.add('img-wait');
      const done = () => { img.classList.remove('img-wait'); img.classList.add('img-ready'); frame.classList.remove('img-frame'); };
      img.addEventListener('load', done, { once: true });
      img.addEventListener('error', () => { frame.classList.remove('img-frame'); img.classList.remove('img-wait'); }, { once: true });
    };
    document.querySelectorAll('img[loading="lazy"]').forEach(prep);
  });
})();

/* Newsletter form: pages may be cached, so fetch a fresh CSRF token + time stamp when the footer comes near view. */
(function () {
  const form = document.querySelector('.newsletter-form');
  if (!form) return;
  let ready = null;
  const prepare = () => ready || (ready = fetch((window.APP_BASE || '') + '/api/csrf', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
    .then((r) => r.json())
    .then((d) => {
      const set = (n, v) => { let i = form.querySelector('[name="' + n + '"]'); if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = n; form.appendChild(i); } i.value = v; };
      set('_token', d.token); set('_ts', d.stamp); form._at = Date.now();
    }).catch(() => { ready = null; }));
  if ('IntersectionObserver' in window) {
    new IntersectionObserver((es, o) => { if (es[0].isIntersecting) { prepare(); o.disconnect(); } }, { rootMargin: '600px' }).observe(form);
  } else { prepare(); }
  form.addEventListener('focusin', prepare);
  form.addEventListener('submit', (e) => {
    if (form._ok) return;
    e.preventDefault();
    prepare().then(() => {
      const wait = Math.max(0, 3200 - (Date.now() - (form._at || Date.now())));
      setTimeout(() => { form._ok = true; form.submit(); }, wait);
    });
  });
})();
