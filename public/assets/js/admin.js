/* Admin dashboard behaviour (Alpine components, confirm dialog, media picker, rich text editor). */
(function () {
  'use strict';
  const A = window.ADMIN || {};

  async function api(path, opts = {}) {
    const headers = Object.assign({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': A.token }, opts.headers || {});
    const res = await fetch(A.base + path, Object.assign({ credentials: 'same-origin' }, opts, { headers }));
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || 'Request failed (' + res.status + ')');
    return data;
  }
  window.adminApi = api;

  document.addEventListener('alpine:init', () => {
    Alpine.data('admin', () => ({
      moreOpen: false,
      confirm: { open: false, title: '', message: '', label: 'Confirm', danger: true, form: null, submitter: null },
      picker: { open: false, items: [], q: '', loading: false, uploading: false, target: null },
      toast: { show: false, message: '', error: false },

      init() {
        // Any form with data-confirm shows a styled confirmation dialog before submitting.
        document.addEventListener('submit', (e) => {
          const form = e.target;
          const sub = e.submitter;
          const msg = (sub && sub.dataset.confirm) || form.dataset.confirm;
          if (!msg || form.dataset.confirmed === '1') return;
          e.preventDefault();
          this.confirm = {
            open: true,
            title: (sub && sub.dataset.confirmTitle) || form.dataset.confirmTitle || 'Are you sure?',
            message: msg,
            label: (sub && sub.dataset.confirmLabel) || form.dataset.confirmLabel || 'Confirm',
            danger: ((sub && sub.dataset.confirmTone) || form.dataset.confirmTone || 'danger') === 'danger',
            form, submitter: sub,
          };
          this.$nextTick(() => this.$refs.confirmBtn && this.$refs.confirmBtn.focus());
        }, true);
        // Prevent double submits on every admin form.
        document.addEventListener('submit', (e) => {
          if (e.defaultPrevented) return;
          const btns = e.target.querySelectorAll('button[type=submit], button:not([type])');
          setTimeout(() => btns.forEach((b) => { b.disabled = true; b.classList.add('is-loading'); }), 0);
        });
      },
      closeAll() { this.moreOpen = false; this.confirm.open = false; this.picker.open = false; },
      confirmGo() {
        const { form, submitter } = this.confirm;
        this.confirm.open = false;
        form.dataset.confirmed = '1';
        if (submitter && submitter.name) {
          const h = document.createElement('input');
          h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value;
          form.appendChild(h);
        }
        form.requestSubmit ? form.requestSubmit() : form.submit();
      },
      notify(message, error = false) {
        this.toast = { show: true, message, error };
        clearTimeout(this._t);
        this._t = setTimeout(() => (this.toast.show = false), 3500);
      },

      // ---- media picker ----
      openPicker(target) {
        this.picker.target = target;
        this.picker.open = true;
        this.loadMedia();
      },
      async loadMedia() {
        this.picker.loading = true;
        try { this.picker.items = (await api('/media/picker?q=' + encodeURIComponent(this.picker.q || ''))).items; }
        catch (e) { this.notify(e.message, true); }
        this.picker.loading = false;
      },
      async pickerUpload(ev) {
        const files = [...ev.target.files];
        if (!files.length) return;
        this.picker.uploading = true;
        for (const f of files) {
          const fd = new FormData(); fd.append('file', f); fd.append('_token', A.token);
          try { await api('/media/upload', { method: 'POST', body: fd }); }
          catch (e) { this.notify(f.name + ': ' + e.message, true); }
        }
        ev.target.value = '';
        this.picker.uploading = false;
        this.loadMedia();
      },
      pickMedia(m) {
        if (this.picker.target) this.picker.target(m);
        this.picker.open = false;
      },
    }));

    /* Image field: hidden input + preview + picker button. */
    Alpine.data('imageField', (value, preview) => ({
      value: value || '',
      preview: preview || '',
      choose() { this.$root.closest('[x-data="admin()"]'); window.dispatchEvent(new CustomEvent('open-picker', { detail: (m) => { this.value = m.path; this.preview = m.thumb; } })); },
      clear() { this.value = ''; this.preview = ''; },
    }));

    /* Gallery field: list of media paths. */
    Alpine.data('galleryField', (items) => ({
      items: items || [],
      add() { window.dispatchEvent(new CustomEvent('open-picker', { detail: (m) => { this.items.push({ path: m.path, thumb: m.thumb, alt: m.alt || '' }); } })); },
      remove(i) { this.items.splice(i, 1); },
      move(i, d) { const j = i + d; if (j < 0 || j >= this.items.length) return; [this.items[i], this.items[j]] = [this.items[j], this.items[i]]; },
    }));

    /* Repeater rows (itinerary, FAQs, options, price tiers, homepage items…). */
    Alpine.data('repeater', (rows, blank) => ({
      rows: (rows || []).map((r) => Object.assign({ _k: Math.random().toString(36).slice(2) }, r)),
      add() { this.rows.push(Object.assign({ _k: Math.random().toString(36).slice(2) }, JSON.parse(JSON.stringify(blank)))); },
      remove(i) { this.rows.splice(i, 1); },
      move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; const t = this.rows[i]; this.rows[i] = this.rows[j]; this.rows[j] = t; },
    }));

    /* Slug field that follows the title until edited manually. */
    Alpine.data('slugField', (initial) => ({
      slug: initial || '', touched: !!initial,
      fromTitle(t) { if (!this.touched) this.slug = slugify(t); },
    }));

    /* Drag & drop uploader for the media library. */
    Alpine.data('uploader', () => ({
      over: false, busy: false, done: 0, total: 0, errors: [],
      async upload(files) {
        files = [...files].filter((f) => f.type.startsWith('image/'));
        if (!files.length) return;
        this.busy = true; this.done = 0; this.total = files.length; this.errors = [];
        for (const f of files) {
          const fd = new FormData(); fd.append('file', f); fd.append('_token', A.token);
          try { await api('/media/upload', { method: 'POST', body: fd }); }
          catch (e) { this.errors.push(f.name + ': ' + e.message); }
          this.done++;
        }
        this.busy = false;
        if (!this.errors.length) window.location.reload();
      },
    }));
  });

  // Bridge: any component can open the picker through a window event.
  window.addEventListener('open-picker', (e) => {
    const root = document.body._x_dataStack && document.body._x_dataStack[0];
    if (root) root.openPicker(e.detail);
  });

  function slugify(s) {
    return String(s).toLowerCase()
      .replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
      .normalize('NFD').replace(/[̀-ͯ]/g, '')
      .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  }
  window.slugify = slugify;

  /* Rich text editor (Quill) — no HTML knowledge required. */
  function initEditors() {
    if (!window.Quill) return;
    document.querySelectorAll('[data-editor]').forEach((wrap) => {
      if (wrap.dataset.ready) return;
      wrap.dataset.ready = '1';
      const input = wrap.querySelector('textarea');
      const box = document.createElement('div');
      box.className = 'editor-box';
      input.style.display = 'none';
      wrap.appendChild(box);
      const q = new Quill(box, {
        theme: 'snow',
        modules: { toolbar: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'link', 'image'], ['clean']] },
        placeholder: wrap.dataset.placeholder || 'Write here…',
      });
      q.clipboard.dangerouslyPasteHTML(input.value || '');
      // Images in the editor go through the media library (uploaded, resized, optimised).
      q.getModule('toolbar').addHandler('image', () => {
        window.dispatchEvent(new CustomEvent('open-picker', { detail: (m) => {
          const range = q.getSelection(true);
          q.insertEmbed(range.index, 'image', m.url, 'user');
        } }));
      });
      const sync = () => { input.value = q.root.innerHTML === '<p><br></p>' ? '' : q.root.innerHTML; };
      q.on('text-change', sync);
      input.form && input.form.addEventListener('submit', sync, true);
    });
  }
  document.addEventListener('DOMContentLoaded', initEditors);
})();
