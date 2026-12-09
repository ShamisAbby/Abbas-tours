/* Public website behaviour. Loaded before Alpine so the components below are registered in time. */
(function () {
  'use strict';

  const todayIso = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  const base = document.querySelector('link[rel="canonical"]') ? '' : '';
  const appUrl = (path) => (window.APP_BASE || '') + path;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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

    /* Destinations coverflow (centre card large, neighbours scaled back). */
    Alpine.data('coverflow', (count) => ({
      active: Math.floor(count / 2), count, sx: 0, timer: null,
      init() {
        if (!reduceMotion) this.timer = setInterval(() => { if (!document.hidden && !this.$el.matches(':hover')) this.next(); }, 5000);
      },
      style(i) {
        let d = i - this.active;
        const narrow = window.innerWidth < 768;
        const spread = narrow ? 62 : 74;
        const scale = Math.max(0.6, 1 - Math.abs(d) * (narrow ? 0.16 : 0.12));
        const visible = Math.abs(d) <= (narrow ? 1 : 2);
        return `transform: translateX(calc(-50% + ${d * spread}%)) scale(${scale}); z-index: ${10 - Math.abs(d)}; opacity: ${visible ? 1 : 0}; pointer-events: ${visible ? 'auto' : 'none'}; filter: brightness(${d === 0 ? 1 : 0.78});`;
      },
      next() { this.active = (this.active + 1) % this.count; },
      prev() { this.active = (this.active - 1 + this.count) % this.count; },
      touchStart(e) { this.sx = e.changedTouches[0].clientX; },
      touchEnd(e) { const dx = e.changedTouches[0].clientX - this.sx; if (Math.abs(dx) > 40) (dx < 0 ? this.next() : this.prev()); },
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
})();
