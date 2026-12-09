/* Motion layer for the public site. Progressive enhancement only: every page works without it,
   nothing is stored (no cookies, no storage), and all of it is off under prefers-reduced-motion. */
(function () {
  'use strict';

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const clamp = (n, a, b) => Math.min(b, Math.max(a, n));

  /* ---------- 05 Magnetic buttons + 06 Mouse spotlight (one pointer listener, rAF-throttled) ---------- */
  if (fine && !reduce) {
    const MAGNETS = '.btn-primary, .btn-light, .btn-outline, .circle-btn, .hero-badge, .to-top, .nav-icon';
    let frame = 0, last = null;
    const active = new Set();

    const step = () => {
      frame = 0;
      if (!last) return;
      const { x, y, target } = last;

      // Spotlight: write the pointer position (relative to the card) into CSS variables.
      const spot = target && target.closest ? target.closest('.spot') : null;
      if (spot) {
        const r = spot.getBoundingClientRect();
        spot.style.setProperty('--sx', (x - r.left) + 'px');
        spot.style.setProperty('--sy', (y - r.top) + 'px');
      }

      // Magnet: elements within 60px of the pointer lean toward it (max 10px), others relax.
      $$(MAGNETS).forEach((el) => {
        const r = el.getBoundingClientRect();
        if (r.bottom < -80 || r.top > innerHeight + 80) return;
        const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
        const dx = x - cx, dy = y - cy;
        const near = Math.abs(dx) < r.width / 2 + 60 && Math.abs(dy) < r.height / 2 + 60;
        if (near) {
          el.style.setProperty('--mx', clamp(dx * 0.22, -10, 10).toFixed(1) + 'px');
          el.style.setProperty('--my', clamp(dy * 0.28, -10, 10).toFixed(1) + 'px');
          el.classList.add('is-magnet-active');
          active.add(el);
        } else if (active.has(el)) {
          el.style.removeProperty('--mx'); el.style.removeProperty('--my');
          el.classList.remove('is-magnet-active');
          active.delete(el);
        }
      });
    };

    document.addEventListener('pointermove', (e) => {
      if (e.pointerType && e.pointerType !== 'mouse') return;
      last = { x: e.clientX, y: e.clientY, target: e.target };
      if (!frame) frame = requestAnimationFrame(step);
    }, { passive: true });
    document.addEventListener('pointerleave', () => {
      active.forEach((el) => { el.style.removeProperty('--mx'); el.style.removeProperty('--my'); el.classList.remove('is-magnet-active'); });
      active.clear();
    });
  }

  /* ---------- 02 Tab indicator: sliding underline/pill that follows hover, focus and the active item ---------- */
  function initIndicator(box) {
    const ind = document.createElement('span');
    ind.className = 'tab-ind';
    ind.setAttribute('aria-hidden', 'true');
    box.appendChild(ind);
    const items = () => $$(':scope a, :scope > li > a, :scope > li > button.nav-drop', box)
      .filter((el, i, a) => a.indexOf(el) === i && !el.closest('.mega, .dropdown'));
    const activeItem = () => items().find((el) => el.matches('[aria-current="page"], .is-active, .is-current')) || null;
    const place = (el) => {
      // classList.add/remove always rewrite the attribute (even when unchanged), which would re-trigger the observer below.
      const setOn = (on) => { if (box.classList.contains('has-ind') !== on) box.classList.toggle('has-ind', on); };
      if (!el) { setOn(false); return; }
      const b = box.getBoundingClientRect(), r = el.getBoundingClientRect();
      ind.style.setProperty('--ix', (r.left - b.left + box.scrollLeft).toFixed(1) + 'px');
      ind.style.setProperty('--iw', r.width.toFixed(1) + 'px');
      setOn(true);
    };
    const rest = () => place(activeItem());
    box.addEventListener('pointerover', (e) => { const a = e.target.closest('a, button.nav-drop'); if (a && items().includes(a)) place(a); });
    box.addEventListener('focusin', (e) => { const a = e.target.closest('a, button.nav-drop'); if (a && items().includes(a)) place(a); });
    box.addEventListener('pointerleave', rest);
    box.addEventListener('focusout', rest);
    new MutationObserver(rest).observe(box, { subtree: true, attributes: true, attributeFilter: ['class', 'aria-current'] });
    addEventListener('resize', rest, { passive: true });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(rest);
    rest();
    // First paint: place without animating.
    ind.style.transition = 'none'; requestAnimationFrame(() => requestAnimationFrame(() => { ind.style.transition = ''; }));
    return rest;
  }
  $$('[data-indicator]').forEach((box) => {
    const rest = initIndicator(box);
    // Scroll-spy for the tour page tabs: highlight the section that is currently in view.
    if (box.hasAttribute('data-spy') && 'IntersectionObserver' in window) {
      const links = $$('a[href^="#"]', box);
      const map = new Map(links.map((a) => [document.getElementById(a.getAttribute('href').slice(1)), a]).filter(([el]) => el));
      const io = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
          if (!en.isIntersecting) return;
          links.forEach((a) => a.classList.toggle('is-current', a === map.get(en.target)));
          const cur = map.get(en.target);
          if (cur && box.scrollWidth > box.clientWidth) box.scrollTo({ left: cur.offsetLeft - 24, behavior: reduce ? 'auto' : 'smooth' });
          rest();
        });
      }, { rootMargin: '-35% 0px -55% 0px' });
      map.forEach((a, el) => io.observe(el));
    }
  });

  /* ---------- 03 Number counter: real values from the page, counted up once when visible ---------- */
  if ('IntersectionObserver' in window && !reduce) {
    const fmt = new Intl.NumberFormat('de-DE');
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        const el = en.target, to = parseFloat(el.dataset.count), dec = parseInt(el.dataset.decimals || '0', 10);
        if (!isFinite(to)) return;
        const f = dec ? new Intl.NumberFormat('de-DE', { minimumFractionDigits: dec, maximumFractionDigits: dec }) : fmt;
        const t0 = performance.now(), dur = clamp(600 + to * 12, 700, 1600);
        const tick = (t) => {
          const k = clamp((t - t0) / dur, 0, 1), e = 1 - Math.pow(1 - k, 4);
          el.textContent = f.format(to * e);
          if (k < 1) requestAnimationFrame(tick); else el.textContent = f.format(to);
        };
        el.textContent = f.format(0);
        requestAnimationFrame(tick);
      });
    }, { threshold: 0.6 });
    $$('[data-count]').forEach((el) => io.observe(el));
  }

  /* ---------- 04 Expanding cards ---------- */
  $$('[data-expand]').forEach((box) => {
    const cards = $$('.cat-card', box);
    const open = (card) => { cards.forEach((c) => c.classList.toggle('is-open', c === card)); };
    const wide = () => matchMedia('(min-width: 900px)').matches;
    cards.forEach((card) => {
      card.addEventListener('pointerenter', () => { if (wide()) open(card); });
      card.addEventListener('focus', () => { if (wide()) open(card); });
      // Touch: the first tap expands, the second follows the link.
      card.addEventListener('click', (e) => {
        if (wide() && !fine && !card.classList.contains('is-open')) { e.preventDefault(); open(card); }
      });
    });
  });

  /* ---------- Scroll reveal stagger + hero parallax ---------- */
  $$('.reveal').forEach((el) => {
    const sibs = el.parentElement ? Array.from(el.parentElement.children).filter((c) => c.classList.contains('reveal')) : [];
    el.style.setProperty('--ri', String(Math.max(0, sibs.indexOf(el))));
  });
  const heroBg = document.querySelector('.hero-bg');
  if (heroBg && !reduce) {
    let ticking = false;
    addEventListener('scroll', () => {
      if (ticking || scrollY > innerHeight * 1.2) return;
      ticking = true;
      requestAnimationFrame(() => { heroBg.style.transform = 'translate3d(0,' + (scrollY * 0.22).toFixed(1) + 'px,0)'; ticking = false; });
    }, { passive: true });
  }

  /* ---------- 10 Animated sorting: filters re-order the grid with a FLIP animation ---------- */
  const form = document.querySelector('[data-flip-form]');
  const grid = document.querySelector('[data-flip-grid]');
  if (form && grid && 'fetch' in window && 'animate' in Element.prototype) {
    let controller = null;

    const flip = (newCards) => {
      const cards = Array.from(grid.children);
      const first = new Map(cards.map((c) => [c.dataset.slug, c.getBoundingClientRect()])); // includes any running transform → interruptible
      cards.forEach((c) => c.getAnimations().forEach((a) => a.cancel()));
      const byId = new Map(cards.map((c) => [c.dataset.slug, c]));
      const keep = new Set(newCards.map((c) => c.dataset.slug));

      // Cards that disappear fade out in place, then leave the DOM.
      cards.filter((c) => !keep.has(c.dataset.slug)).forEach((c) => {
        const r = first.get(c.dataset.slug);
        const ghost = c.cloneNode(true);
        Object.assign(ghost.style, { position: 'fixed', left: r.left + 'px', top: r.top + 'px', width: r.width + 'px', height: r.height + 'px', margin: 0, zIndex: 5, pointerEvents: 'none' });
        document.body.appendChild(ghost);
        ghost.animate([{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(.94)' }], { duration: 260, easing: 'ease-out' }).onfinish = () => ghost.remove();
        c.remove();
      });

      const entering = [];
      newCards.forEach((n) => {
        const existing = byId.get(n.dataset.slug);
        if (existing) grid.appendChild(existing);
        else { n.classList.add('is-entering'); grid.appendChild(n); entering.push(n); }
      });

      Array.from(grid.children).forEach((c) => {
        const f = first.get(c.dataset.slug);
        if (!f) return;
        const l = c.getBoundingClientRect();
        const dx = f.left - l.left, dy = f.top - l.top;
        if (Math.abs(dx) < 1 && Math.abs(dy) < 1) return;
        c.animate([{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }], { duration: 650, easing: 'cubic-bezier(.2,.7,.2,1)' });
      });
      entering.forEach((c, i) => { c.style.animationDelay = (i * 60) + 'ms'; });
    };

    const run = async () => {
      const params = new URLSearchParams(new FormData(form));
      Array.from(params.keys()).forEach((k) => { if (!params.get(k)) params.delete(k); });
      const url = form.action.split('?')[0] + (params.toString() ? '?' + params : '');
      if (controller) controller.abort();
      controller = new AbortController();
      try {
        const res = await fetch(url, { signal: controller.signal, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
        if (!res.ok) throw new Error('bad status');
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const newGrid = doc.querySelector('[data-flip-grid]');
        if (!newGrid) { location.href = url; return; } // empty result: let the server render the empty state
        flip(Array.from(newGrid.children).map((n) => document.importNode(n, true)));
        const count = doc.querySelector('[data-flip-count]'), cur = document.querySelector('[data-flip-count]');
        if (count && cur) cur.innerHTML = count.innerHTML;
        const pag = document.querySelector('.pagination'), npag = doc.querySelector('.pagination');
        if (pag && !npag) pag.remove(); else if (pag && npag) pag.innerHTML = npag.innerHTML;
        history.replaceState(null, '', url);
      } catch (e) { if (e.name !== 'AbortError') location.href = url; }
    };

    form.addEventListener('submit', (e) => { e.preventDefault(); run(); });
  }
})();
