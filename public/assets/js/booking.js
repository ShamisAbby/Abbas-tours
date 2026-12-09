/* Booking wizard: live price estimate. Mirrors App\Services\Pricing — the server always recalculates. */
document.addEventListener('alpine:init', () => {
  const eur = (n) => new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR', maximumFractionDigits: Number.isInteger(n) ? 0 : 2 }).format(n);

  Alpine.data('booking', (cfg, startStep, initial) => ({
    cfg,
    step: startStep || 1,
    people: Math.min(Math.max(initial.participants || cfg.min, cfg.min), cfg.max),
    selected: initial.options || [],
    submitting: false,
    dir: 'next',
    shownTotal: 0,
    init() {
      this.$watch('step', (n, o) => { this.dir = n > o ? 'next' : 'prev'; });
      // Number counter: the total eases to its new value (interruptible: each change restarts from the current display).
      const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let raf = 0;
      const tween = (to) => {
        cancelAnimationFrame(raf);
        if (to === null || reduce) { this.shownTotal = to || 0; return; }
        const from = this.shownTotal, t0 = performance.now(), dur = 600;
        const tick = (t) => { const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3); this.shownTotal = from + (to - from) * e; if (k < 1) raf = requestAnimationFrame(tick); else this.shownTotal = to; };
        raf = requestAnimationFrame(tick);
      };
      this.shownTotal = this.quote.total || 0;
      this.$watch('quote.total', (v) => tween(v));
    },
    today: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10),
    eur,

    setPeople(n) {
      n = parseInt(n, 10) || this.cfg.min;
      this.people = Math.min(Math.max(n, this.cfg.min), this.cfg.max);
    },

    findTier(n) {
      return this.cfg.tiers.find((t) => n >= t.min && (t.max === null || n <= t.max)) || null;
    },

    selectedOptions() {
      return this.cfg.options.filter((o) => this.selected.includes(o.id));
    },

    /* Group-size rates are looked up per tier — never derived by multiplying a single fixed price. */
    get quote() {
      const n = this.people;
      const q = { onRequest: false, perPerson: null, base: null, options: [], optionsTotal: 0, total: null, tierLabel: '' };
      if (this.cfg.mode === 'per_person' && this.cfg.basePrice > 0) {
        q.perPerson = this.cfg.basePrice;
        q.base = round(this.cfg.basePrice * n);
      } else if (this.cfg.mode === 'group_tiers') {
        const tier = this.findTier(n);
        if (tier) {
          if (this.cfg.tierType === 'per_group') {
            q.base = round(tier.price);
            q.perPerson = round(tier.price / n);
          } else {
            q.perPerson = tier.price;
            q.base = round(tier.price * n);
          }
          q.tierLabel = `Gruppenpreis für ${tier.min}${tier.max === null ? '+' : (tier.max !== tier.min ? '–' + tier.max : '')} ${tier.max === 1 ? 'Person' : 'Personen'}`;
        } else {
          q.onRequest = true;
        }
      } else {
        q.onRequest = true;
      }
      this.selectedOptions().forEach((o) => {
        const total = round(o.type === 'per_booking' ? o.price : o.price * n);
        q.options.push({ id: o.id, name: o.name, total });
        q.optionsTotal = round(q.optionsTotal + total);
      });
      if (!q.onRequest && q.base !== null) q.total = round(q.base + q.optionsTotal);
      return q;
    },

    field(name) {
      const el = this.$root.querySelector(`[name="${name}"]`);
      return el ? el.value.trim() : '';
    },

    fmtDate(v) {
      if (!v) return '–';
      const [y, m, d] = v.split('-');
      return `${d}.${m}.${y}`;
    },

    /* Browser-side validation per step (server-side validation still applies). */
    next(current) {
      const box = this.$refs['step' + current];
      let firstInvalid = null;
      box.querySelectorAll('input, select, textarea').forEach((el) => {
        if (el.type === 'checkbox' || el.type === 'hidden') return;
        let msg = '';
        el.setCustomValidity('');
        if (el.required && !el.value.trim()) msg = 'Dieses Feld ist erforderlich.';
        else if (el.type === 'email' && el.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value)) msg = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';
        else if (el.type === 'date' && el.value && el.value < this.today) msg = 'Das Datum muss in der Zukunft liegen.';
        else if (el.pattern && el.value && !new RegExp(el.pattern).test(el.value)) msg = 'Bitte geben Sie eine gültige Telefonnummer ein.';
        else if (el.name === 'name' && el.value.trim().length < 2) msg = 'Bitte geben Sie Ihren vollständigen Namen ein.';
        const err = el.closest('.field') && el.closest('.field').querySelector('.field-error');
        if (err) err.textContent = msg;
        el.classList.toggle('is-invalid', !!msg);
        if (msg && !firstInvalid) firstInvalid = el;
      });
      if (firstInvalid) { firstInvalid.focus(); return; }
      this.step = current + 1;
      this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
  }));

  function round(n) { return Math.round(n * 100) / 100; }
});
