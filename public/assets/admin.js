/* Admin panel – vanilla JS single page app.
 * Talks to /api/admin/* using a Laravel Sanctum personal access token (Bearer). */
(() => {
  'use strict';
  const API = '/api/admin';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const token = () => localStorage.getItem('bl_token');
  let user = null;
  let chatTimer = null;
  // True when the signed-in user holds ANY of the given permissions (admins hold '*').
  const can = (...p) => { const have = (user && user.permissions) || []; return have.includes('*') || p.some((x) => have.includes(x)); };
  let view = null; // element where pages render

  /* ---------- API ---------- */
  function signOutLocal() { localStorage.removeItem('bl_token'); location.replace('/admin/login'); }
  async function api(path, { method = 'GET', body, form } = {}) {
    const headers = { Accept: 'application/json', Authorization: 'Bearer ' + token() };
    let payload;
    if (form) payload = form;
    else if (body !== undefined) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
    const res = await fetch(API + path, { method, headers, body: payload });
    if (res.status === 401) { signOutLocal(); throw new Error('Session expired'); }
    if (res.status === 204) return null;
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const err = new Error(data.message || 'Request failed (' + res.status + ')');
      err.errors = data.errors || {};
      throw err;
    }
    return data;
  }

  /* ---------- UI helpers ---------- */
  function toast(msg, type = 'ok') {
    const el = document.createElement('div');
    el.className = 'px-4 py-3 shadow-lg border font-body-sm text-body-sm ' + (type === 'err' ? 'bg-error-container text-on-error-container border-error/30' : 'bg-text-primary text-surface-clean border-text-primary');
    el.textContent = msg;
    $('#toasts').appendChild(el);
    setTimeout(() => el.remove(), 3500);
  }
  const scoreColor = (n) => (n >= 80 ? '#10b981' : n >= 50 ? '#d97706' : '#ba1a1a');
  const scoreLabel = (n) => (n >= 80 ? 'Good' : n >= 50 ? 'Needs work' : 'Poor');
  const fmtDate = (d) => (d ? new Date(d).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '—');
  const btn = (label, cls = '') => `<button class="px-5 py-2.5 font-body-sm text-body-sm font-semibold transition-colors ${cls}">${label}</button>`;
  const BTN_DARK = 'bg-text-primary text-surface-clean hover:bg-primary';
  const BTN_LIGHT = 'bg-surface-clean border border-border-subtle text-text-primary hover:bg-surface-container-low';
  const INPUT = 'w-full px-3 py-2.5 bg-surface-ivory border border-border-subtle text-text-primary font-body-sm text-body-sm focus:outline-none focus:border-text-primary';
  const CARD = 'bg-surface-clean border border-border-subtle';

  function ring(score, size = 120, label = true) {
    const c = 2 * Math.PI * 52, n = score ?? 0, col = scoreColor(n);
    return `<div class="relative inline-flex items-center justify-center" style="width:${size}px;height:${size}px">
      <svg viewBox="0 0 120 120" width="${size}" height="${size}" class="-rotate-90">
        <circle cx="60" cy="60" r="52" fill="none" stroke="#e5e7eb" stroke-width="10"/>
        <circle cx="60" cy="60" r="52" fill="none" stroke="${col}" stroke-width="10" stroke-linecap="round" stroke-dasharray="${(n / 100) * c} ${c}"/>
      </svg>
      <div class="absolute inset-0 flex flex-col items-center justify-center">
        <span class="font-display font-semibold text-text-primary" style="font-size:${size * 0.3}px;line-height:1">${score ?? '–'}</span>
        ${label && score != null ? `<span class="font-label-md text-label-md uppercase" style="color:${col}">${scoreLabel(n)}</span>` : ''}
      </div></div>`;
  }
  const pill = (n) => (n == null ? '<span class="text-secondary">—</span>' : `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 font-label-numeric text-label-numeric" style="background:${scoreColor(n)}1a;color:${scoreColor(n)}"><span class="w-1.5 h-1.5 rounded-full" style="background:${scoreColor(n)}"></span>${n}</span>`);
  const statusIcon = (s) => ({ pass: ['check_circle', '#10b981'], warn: ['error', '#d97706'], fail: ['cancel', '#ba1a1a'] }[s] || ['help', '#6c7a71']);
  function checkRow(c, showFix = false) {
    const [icon, col] = statusIcon(c.status);
    return `<li class="flex items-start gap-3 py-3 border-b border-border-hairline last:border-0">
      <span class="material-symbols-outlined text-[20px] mt-0.5" style="color:${col}">${icon}</span>
      <div class="flex-1 min-w-0"><div class="flex justify-between gap-3"><span class="font-body-sm text-body-sm font-semibold text-text-primary">${esc(c.label)}</span><span class="font-label-numeric text-label-numeric text-secondary shrink-0">${c.points}/${c.max}</span></div>
      <p class="font-body-sm text-body-sm text-secondary">${esc(c.message)}</p>
      ${showFix && c.fix && c.status !== 'pass' ? `<button type="button" data-route="${esc(c.fix.replace(/^#/, ''))}" class="font-body-sm text-body-sm font-semibold text-primary hover:underline">Fix this →</button>` : ''}</div></li>`;
  }
  const header = (title, sub = '', actions = '') => `<div class="flex flex-wrap items-end justify-between gap-4 mb-6"><div><h1 class="font-headline-md text-headline-md text-text-primary">${title}</h1>${sub ? `<p class="font-body-sm text-body-sm text-secondary mt-1">${sub}</p>` : ''}</div><div class="flex gap-2">${actions}</div></div>`;
  const loading = () => { view.innerHTML = '<div class="text-secondary py-12 text-center">Loading…</div>'; };
  const goto = (h) => { location.hash = h; };

  /* ---------- Shell ---------- */
  // [key, icon, label, permissions needed (any one; empty = every staff member)]
  const NAV = [
    ['dashboard', 'dashboard', 'Dashboard', []],
    ['seo', 'monitoring', 'Site SEO health', ['seo.view']],
    ['posts', 'article', 'Blog posts', ['posts.own', 'posts.all']],
    ['services', 'work', 'Services', ['content.manage']],
    ['packages', 'sell', 'Packages', ['content.manage']],
    ['faqs', 'help', 'FAQs', ['content.manage']],
    ['content-items', 'view_agenda', 'Content blocks', ['content.manage']],
    ['pages', 'travel_explore', 'Pages SEO', ['pages.manage']],
    ['redirects', 'alt_route', 'Redirects & 404s', ['redirects.manage']],
    ['inquiries', 'mail', 'Inquiries', ['inquiries.manage']],
    ['chat', 'chat', 'Live chat', ['inquiries.manage']],
    ['users', 'group', 'Users & roles', ['users.manage']],
    ['settings', 'tune', 'Site settings', ['settings.manage', 'settings.seo']],
    ['account', 'person', 'My account', []],
  ];
  function renderShell() {
    $('#app').className = '';
    $('#app').innerHTML = `
      <div class="min-h-screen flex">
        <aside id="side" class="hidden lg:flex w-64 shrink-0 flex-col bg-surface-clean border-r border-border-hairline fixed inset-y-0 left-0 z-40 overflow-y-auto">
          <div class="h-16 px-5 flex items-center gap-3 border-b border-border-hairline">
            <span class="w-8 h-8 rounded-full bg-primary flex items-center justify-center"><span class="material-symbols-outlined text-on-primary text-[18px]">link</span></span>
            <span class="font-headline-sm text-headline-sm font-semibold text-text-primary">Admin</span>
          </div>
          <nav class="flex-1 p-3 flex flex-col gap-1" id="nav">
            ${NAV.filter((n) => !n[3].length || can(...n[3])).map(([k, icon, label]) => `<button type="button" data-k="${k}" data-route="/${k}" class="w-full flex items-center gap-3 px-3 py-2.5 text-on-surface-variant hover:bg-surface-container-low font-body-sm text-body-sm"><span class="material-symbols-outlined text-[20px]">${icon}</span>${label}</button>`).join('')}
          </nav>
          <div class="p-3 border-t border-border-hairline flex flex-col gap-1">
            <a href="/" target="_blank" class="flex items-center gap-3 px-3 py-2.5 text-on-surface-variant hover:bg-surface-container-low font-body-sm text-body-sm"><span class="material-symbols-outlined text-[20px]">open_in_new</span>View website</a>
            <button id="logout" class="flex items-center gap-3 px-3 py-2.5 text-left text-on-surface-variant hover:bg-surface-container-low font-body-sm text-body-sm"><span class="material-symbols-outlined text-[20px]">logout</span>Sign out</button>
          </div>
        </aside>
        <div class="flex-1 lg:ml-64 min-w-0">
          <div class="h-16 bg-surface-clean border-b border-border-hairline px-4 lg:px-8 flex items-center justify-between sticky top-0 z-30">
            <button id="burger" class="lg:hidden w-9 h-9 border border-border-subtle flex items-center justify-center"><span class="material-symbols-outlined">menu</span></button>
            <span class="hidden lg:block font-body-sm text-body-sm text-secondary">Signed in as <strong class="text-text-primary">${esc(user.name)}</strong> <span class="ml-1 px-2 py-0.5 bg-accent-emerald-soft text-accent-emerald-deep font-label-md text-label-md uppercase">${esc(user.role_label || user.role)}</span></span>
            <span class="lg:hidden font-headline-sm text-headline-sm font-semibold">Admin</span>
            <button type="button" data-route="/account" class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center font-semibold">${esc((user.name || 'A')[0].toUpperCase())}</button>
          </div>
          <main id="view" class="p-4 lg:p-8 max-w-6xl"></main>
        </div>
      </div>`;
    view = $('#view');
    $('#app').onclick = (e) => {
      const b = e.target.closest('[data-route]');
      if (b) goto(b.dataset.route);
    };
    $('#logout').onclick = async () => { try { await api('/logout', { method: 'POST' }); } catch (e) { /* ignore */ } signOutLocal(); };
    $('#burger').onclick = () => $('#side').classList.toggle('hidden');
  }
  function markNav(key) {
    $$('#nav [data-route]').forEach((a) => {
      const on = a.dataset.k === key;
      a.className = 'flex items-center gap-3 px-3 py-2.5 font-body-sm text-body-sm ' + (on ? 'bg-accent-emerald-soft text-accent-emerald-deep font-semibold' : 'text-on-surface-variant hover:bg-surface-container-low');
    });
    if (window.innerWidth < 1024) $('#side').classList.add('hidden');
  }

  /* ---------- Generic form builder ---------- */
  function fieldHtml(f, val) {
    const id = 'f_' + f.k, v = val ?? '';
    const label = `<label for="${id}" class="block font-label-md text-label-md uppercase text-secondary mb-1">${esc(f.l)}${f.req ? ' *' : ''}</label>`;
    const hint = f.hint ? `<p class="font-body-sm text-body-sm text-secondary mt-1">${esc(f.hint)}</p>` : '';
    let input;
    switch (f.t) {
      case 'textarea': input = `<textarea id="${id}" name="${f.k}" rows="${f.rows || 3}" class="${INPUT}">${esc(v)}</textarea>`; break;
      case 'number': input = `<input id="${id}" name="${f.k}" type="number" value="${esc(v)}" class="${INPUT}">`; break;
      case 'bool': input = `<label class="inline-flex items-center gap-2 cursor-pointer"><input id="${id}" name="${f.k}" type="checkbox" ${v === true || v === 1 || v === '1' ? 'checked' : ''} class="w-4 h-4 accent-emerald-600"><span class="font-body-sm text-body-sm text-text-primary">${esc(f.l)}</span></label>`; return `<div data-f="${f.k}">${input}${hint}<p class="err text-error font-body-sm text-body-sm"></p></div>`;
      case 'toggle': input = `<label class="inline-flex items-center gap-2 cursor-pointer"><input id="${id}" name="${f.k}" type="checkbox" ${String(v) === '1' ? 'checked' : ''} class="w-4 h-4 accent-emerald-600"><span class="font-body-sm text-body-sm text-text-primary">${esc(f.l)}</span></label>`; return `<div data-f="${f.k}">${input}<p class="err text-error font-body-sm text-body-sm"></p></div>`;
      case 'code': input = `<textarea id="${id}" name="${f.k}" rows="${f.rows || 5}" spellcheck="false" class="${INPUT} font-mono">${esc(v)}</textarea>`; break;
      case 'lines': input = `<textarea id="${id}" name="${f.k}" rows="${f.rows || 5}" class="${INPUT}">${esc((Array.isArray(v) ? v : []).join('\n'))}</textarea>`; break;
      case 'pairs': input = `<textarea id="${id}" name="${f.k}" rows="${f.rows || 5}" class="${INPUT}">${esc((Array.isArray(v) ? v : []).map((h) => h.title + ' | ' + (h.text || '')).join('\n'))}</textarea>`; break;
      case 'select': input = `<select id="${id}" name="${f.k}" class="${INPUT}">${Object.entries(f.options).map(([ov, ol]) => `<option value="${esc(ov)}" ${String(v) === String(ov) ? 'selected' : ''}>${esc(ol)}</option>`).join('')}</select>`; break;
      case 'image': input = `<div class="flex flex-col gap-2"><input id="${id}" name="${f.k}" type="text" value="${esc(v)}" placeholder="https://… or upload" class="${INPUT}"><div class="flex items-center gap-3"><input type="file" accept="image/*" data-upload="${f.k}" class="font-body-sm text-body-sm"><img data-preview="${f.k}" src="${esc(v)}" class="h-12 w-auto border border-border-hairline ${v ? '' : 'hidden'}" alt=""></div></div>`; break;
      default: input = `<input id="${id}" name="${f.k}" type="text" value="${esc(v)}" class="${INPUT}">`;
    }
    return `<div data-f="${f.k}">${f.t === 'bool' ? '' : label}${input}${hint}<p class="err text-error font-body-sm text-body-sm mt-1"></p></div>`;
  }
  function collect(form, fields) {
    const out = {};
    fields.forEach((f) => {
      const el = form.elements[f.k];
      if (!el) return;
      if (f.t === 'bool' || f.t === 'toggle') out[f.k] = el.checked ? (f.t === 'toggle' ? '1' : true) : (f.t === 'toggle' ? '0' : false);
      else if (f.t === 'number') out[f.k] = el.value === '' ? null : Number(el.value);
      else if (f.t === 'lines') out[f.k] = el.value.split('\n').map((x) => x.trim()).filter(Boolean);
      else if (f.t === 'pairs') out[f.k] = el.value.split('\n').map((x) => x.trim()).filter(Boolean).map((line) => { const [t, ...rest] = line.split('|'); return { title: t.trim(), text: rest.join('|').trim() }; });
      else out[f.k] = el.value === '' ? null : el.value;
    });
    return out;
  }
  function showErrors(form, errors) {
    $$('.err', form).forEach((e) => (e.textContent = ''));
    Object.entries(errors || {}).forEach(([key, msgs]) => {
      const base = key.replace(/^values\./, '').split('.')[0];
      const box = $(`[data-f="${base}"] .err`, form);
      if (box && !box.textContent) box.textContent = msgs[0];
    });
  }
  function wireUploads(form) {
    $$('input[data-upload]', form).forEach((inp) => {
      inp.onchange = async () => {
        if (!inp.files[0]) return;
        const fd = new FormData(); fd.append('file', inp.files[0]);
        try {
          const { url } = await api('/upload', { method: 'POST', form: fd });
          form.elements[inp.dataset.upload].value = url;
          form.elements[inp.dataset.upload].dispatchEvent(new Event('input', { bubbles: true }));
          const pv = $(`img[data-preview="${inp.dataset.upload}"]`, form); if (pv) { pv.src = url; pv.classList.remove('hidden'); }
          toast('Image uploaded');
        } catch (e) { toast(e.message + (e.errors?.file ? ' ' + e.errors.file[0] : ''), 'err'); }
      };
    });
  }

  /* ---------- Resource definitions (generic CRUD screens) ---------- */
  const R = {
    services: {
      label: 'Services', one: 'service', cols: [['title', 'Title'], ['badge', 'Badge'], ['sort_order', 'Order'], ['is_active', 'Active', 'bool']],
      fields: [
        { k: 'title', l: 'Title', t: 'text', req: 1 }, { k: 'short_title', l: 'Short title (home page list)', t: 'text' }, { k: 'slug', l: 'URL anchor / slug', t: 'text', hint: 'Leave empty to generate from the title.' },
        { k: 'excerpt', l: 'Short description (home page list)', t: 'textarea' }, { k: 'badge', l: 'Badge (services page)', t: 'text' },
        { k: 'description', l: 'Description (services page)', t: 'textarea' }, { k: 'deliverable', l: 'Standard deliverable', t: 'textarea' },
        { k: 'execute_heading', l: 'Detail heading', t: 'text' }, { k: 'execute_text', l: 'Detail text', t: 'textarea', rows: 5, hint: 'Services with detail text appear on the Services page; others only on the home list.' },
        { k: 'highlights', l: 'Highlights (one per line: Title | Description)', t: 'pairs' }, { k: 'metrics', l: 'Metrics line', t: 'text' }, { k: 'cta_label', l: 'Link label', t: 'text' },
        { k: 'sort_order', l: 'Sort order', t: 'number' }, { k: 'is_active', l: 'Active (visible on website)', t: 'bool' },
      ], defaults: { is_active: true, sort_order: 0 },
    },
    packages: {
      label: 'Packages', one: 'package', cols: [['name', 'Name'], ['price', 'Price'], ['is_featured', 'Featured', 'bool'], ['sort_order', 'Order'], ['is_active', 'Active', 'bool']],
      fields: [
        { k: 'name', l: 'Name', t: 'text', req: 1 }, { k: 'tag', l: 'Tag (e.g. Entry Tier)', t: 'text' }, { k: 'price', l: 'Price (as shown, e.g. £399)', t: 'text', req: 1 }, { k: 'period', l: 'Period', t: 'text' },
        { k: 'description', l: 'Description', t: 'textarea' }, { k: 'features', l: 'Features (one per line)', t: 'lines', rows: 7 }, { k: 'cta_label', l: 'Button label', t: 'text' },
        { k: 'is_featured', l: 'Featured (highlighted card)', t: 'bool' }, { k: 'badge', l: 'Featured badge text (e.g. Most used)', t: 'text' },
        { k: 'sort_order', l: 'Sort order', t: 'number' }, { k: 'is_active', l: 'Active', t: 'bool' },
      ], defaults: { is_active: true, period: '/ month', cta_label: 'Get started', sort_order: 0 },
    },
    faqs: {
      label: 'FAQs', one: 'FAQ', cols: [['question', 'Question'], ['sort_order', 'Order'], ['is_active', 'Active', 'bool']],
      fields: [{ k: 'question', l: 'Question', t: 'text', req: 1 }, { k: 'answer', l: 'Answer', t: 'textarea', rows: 5, req: 1 }, { k: 'sort_order', l: 'Sort order', t: 'number' }, { k: 'is_active', l: 'Active', t: 'bool' }],
      defaults: { is_active: true, sort_order: 0 },
    },
    redirects: {
      label: 'Redirects', one: 'redirect', sub: 'Send old or broken URLs to the right page. Changing the URL of a live blog post adds a 301 redirect automatically.',
      tabs: () => redirectTabs('redirects'),
      cols: [['from_path', 'From'], ['to_url', 'To'], ['status_code', 'Type'], ['hits', 'Hits'], ['is_active', 'Active', 'bool']],
      fields: [
        { k: 'from_path', l: 'Old URL (path)', t: 'text', req: 1, hint: 'e.g. /old-page or /insights/old-slug' },
        { k: 'to_url', l: 'Redirect to', t: 'text', req: 1, hint: 'A path like /services or a full URL like https://example.com/page' },
        { k: 'status_code', l: 'Type', t: 'select', options: { 301: '301 Permanent (best for SEO)', 302: '302 Temporary', 307: '307 Temporary (keeps method)', 308: '308 Permanent (keeps method)' } },
        { k: 'note', l: 'Note (optional)', t: 'text' }, { k: 'is_active', l: 'Active', t: 'bool' },
      ], defaults: { status_code: 301, is_active: true },
    },
    'content-items': {
      label: 'Content blocks', one: 'content block', cols: [['type', 'Block'], ['title', 'Title'], ['sort_order', 'Order'], ['is_active', 'Active', 'bool']],
      fields: [], defaults: { is_active: true, sort_order: 0 },
    },
  };
  const redirectTabs = (active) => `<div class="flex gap-2 mb-5">${[['redirects', 'Redirects', '/redirects'], ['404', '404 errors', '/redirects/404']].map(([k, l, h]) => `<button type="button" data-route="${h}" class="px-4 py-2 font-body-sm text-body-sm font-semibold ${active === k ? 'bg-text-primary text-surface-clean' : BTN_LIGHT}">${l}</button>`).join('')}</div>`;
  let contentTypes = null;
  async function ensureTypes() {
    if (!contentTypes) contentTypes = (await api('/content-items/types')).data;
    R['content-items'].fields = [
      { k: 'type', l: 'Where it appears', t: 'select', options: contentTypes, req: 1 }, { k: 'title', l: 'Title', t: 'text', req: 1 },
      { k: 'body', l: 'Text', t: 'textarea', rows: 4 }, { k: 'meta', l: 'Extra (icon name for standards, milestone for stages)', t: 'text' },
      { k: 'sort_order', l: 'Sort order', t: 'number' }, { k: 'is_active', l: 'Active', t: 'bool' },
    ];
  }

  async function resourceList(key) {
    loading();
    if (key === 'content-items') await ensureTypes();
    const def = R[key];
    const q = key === 'content-items' ? '?type=' + encodeURIComponent(sessionStorage.getItem('ci_type') || '') : '';
    const { data } = await api('/' + key + q);
    const filter = key === 'content-items'
      ? `<select id="ci-type" class="${INPUT} !w-auto"><option value="">All blocks</option>${Object.entries(contentTypes).map(([k, l]) => `<option value="${k}" ${sessionStorage.getItem('ci_type') === k ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>` : '';
    view.innerHTML = header(def.label, def.sub || 'Everything here is shown on the public website.', filter + btn('+ Add ' + def.one, BTN_DARK).replace('<button', '<button id="add"')) + (def.tabs ? def.tabs() : '') +
      `<div class="${CARD} overflow-x-auto"><table class="w-full text-left font-body-sm text-body-sm"><thead class="bg-surface-container-low text-secondary font-label-md text-label-md uppercase"><tr>${def.cols.map((c) => `<th class="px-4 py-3">${c[1]}</th>`).join('')}<th class="px-4 py-3 text-right">Actions</th></tr></thead><tbody>
      ${data.length ? data.map((row) => `<tr class="border-t border-border-hairline hover:bg-surface-ivory">${def.cols.map(([k, , t]) => `<td class="px-4 py-3">${t === 'bool' ? (row[k] ? '<span class="text-primary font-semibold">Yes</span>' : '<span class="text-secondary">No</span>') : k === 'type' ? esc(contentTypes[row[k]] || row[k]) : esc(row[k])}</td>`).join('')}
        <td class="px-4 py-3 text-right whitespace-nowrap"><button type="button" data-route="/${key}/${row.id}" class="text-primary font-semibold hover:underline">Edit</button><button data-del="${row.id}" class="ml-4 text-error hover:underline">Delete</button></td></tr>`).join('') : `<tr><td colspan="9" class="px-4 py-10 text-center text-secondary">Nothing here yet.</td></tr>`}
      </tbody></table></div>`;
    $('#add').onclick = () => goto(`/${key}/new`);
    const sel = $('#ci-type'); if (sel) sel.onchange = () => { sessionStorage.setItem('ci_type', sel.value); resourceList(key); };
    $$('[data-del]').forEach((b) => (b.onclick = async () => {
      if (!confirm('Delete this ' + def.one + '? This cannot be undone.')) return;
      try { await api(`/${key}/${b.dataset.del}`, { method: 'DELETE' }); toast('Deleted'); resourceList(key); } catch (e) { toast(e.message, 'err'); }
    }));
  }

  async function resourceForm(key, id) {
    loading();
    if (key === 'content-items') await ensureTypes();
    const def = R[key];
    const isNew = id === 'new';
    let row = { ...def.defaults };
    if (isNew && key === 'content-items' && sessionStorage.getItem('ci_type')) row.type = sessionStorage.getItem('ci_type');
    if (isNew && key === 'redirects' && sessionStorage.getItem('rd_from')) { row.from_path = sessionStorage.getItem('rd_from'); sessionStorage.removeItem('rd_from'); }
    if (!isNew) row = (await api(`/${key}/${id}`)).data;
    view.innerHTML = header((isNew ? 'New ' : 'Edit ') + def.one, '', `<button type="button" data-route="/${key}" class="px-5 py-2.5 ${BTN_LIGHT} font-body-sm text-body-sm font-semibold">Back</button>`) +
      `<form id="rf" class="${CARD} p-6 flex flex-col gap-5 max-w-3xl">${def.fields.map((f) => fieldHtml(f, row[f.k])).join('')}<div class="pt-2">${btn(isNew ? 'Create' : 'Save changes', BTN_DARK)}</div></form>`;
    const form = $('#rf'); wireUploads(form);
    form.onsubmit = async (e) => {
      e.preventDefault();
      try {
        const body = collect(form, def.fields);
        if (isNew) await api('/' + key, { method: 'POST', body }); else await api(`/${key}/${id}`, { method: 'PUT', body });
        toast('Saved'); goto('/' + key);
      } catch (err) { showErrors(form, err.errors); toast(err.message, 'err'); }
    };
  }

  /* ---------- Dashboard ---------- */
  async function dashboard() {
    loading();
    const d = await api('/dashboard'), c = d.counts;
    const stat = (icon, label, val, route) => `<button type="button" data-route="${route}" class="${CARD} p-5 text-left hover:border-text-primary transition-colors"><span class="material-symbols-outlined text-primary">${icon}</span><div class="font-display text-[34px] leading-none mt-3 text-text-primary">${val}</div><div class="font-body-sm text-body-sm text-secondary mt-1">${label}</div></button>`;
    const stats = [stat('article', 'Published posts', c.posts_published, '/posts'), stat('edit_note', 'Draft posts', c.posts_draft, '/posts')];
    if (can('posts.publish') || c.posts_pending) stats.push(stat('pending_actions', can('posts.publish') ? 'Awaiting review' : 'Submitted for review', c.posts_pending, '/posts'));
    if (c.inquiries_new != null) stats.push(stat('mail', 'New inquiries', c.inquiries_new, '/inquiries'));
    if (c.services != null) stats.push(stat('work', 'Active services', c.services, '/services'));

    const panels = [];
    if ('site_score' in d) {
      const delta = d.site_score_delta;
      panels.push(`<div class="${CARD} p-6 flex flex-col items-center text-center"><span class="font-label-md text-label-md uppercase text-secondary mb-3">Site SEO health</span>${ring(d.site_score, 140)}
        <p class="font-body-sm text-body-sm text-secondary mt-3">${d.site_score == null ? 'No audit yet.' : (delta == null ? 'First audit' : (delta >= 0 ? '▲ +' : '▼ ') + delta + ' since last audit')}</p>
        <button type="button" data-route="/seo" class="mt-3 font-body-sm text-body-sm font-semibold text-primary hover:underline">Open full report →</button></div>`);
    }
    panels.push(`<div class="${CARD} p-6 flex flex-col items-center text-center"><span class="font-label-md text-label-md uppercase text-secondary mb-3">Average blog SEO score</span>${ring(d.avg_post_score || null, 140)}
      <button type="button" data-route="/posts" class="mt-3 font-body-sm text-body-sm font-semibold text-primary hover:underline">Review posts →</button></div>`);
    if ('top_issues' in d) {
      panels.push(`<div class="${CARD} p-6"><span class="font-label-md text-label-md uppercase text-secondary">Top things to fix</span>
        <ul class="mt-2">${d.top_issues.length ? d.top_issues.map((x) => checkRow(x, true)).join('') : '<li class="py-6 text-secondary font-body-sm text-body-sm">Run an audit on the SEO health page.</li>'}</ul></div>`);
    }

    const lists = [`<div class="${CARD} p-6"><span class="font-label-md text-label-md uppercase text-secondary">Weakest posts</span><ul class="mt-3 divide-y divide-border-hairline">
          ${d.weakest_posts.map((p) => `<li class="py-2.5 flex items-center justify-between gap-3"><button type="button" data-route="/posts/${p.id}" class="font-body-sm text-body-sm text-text-primary hover:text-primary truncate">${esc(p.title)}</button>${pill(p.seo_score)}</li>`).join('') || '<li class="py-4 text-secondary font-body-sm text-body-sm">No posts yet.</li>'}</ul></div>`];
    if (d.latest_inquiries) {
      lists.push(`<div class="${CARD} p-6"><span class="font-label-md text-label-md uppercase text-secondary">Latest inquiries</span><ul class="mt-3 divide-y divide-border-hairline">
          ${d.latest_inquiries.map((i) => `<li class="py-2.5"><div class="flex justify-between gap-3"><span class="font-body-sm text-body-sm font-semibold text-text-primary truncate">${esc(i.email)}</span><span class="font-body-sm text-body-sm text-secondary shrink-0">${fmtDate(i.created_at)}</span></div><span class="font-body-sm text-body-sm text-secondary">${esc(i.website)}${i.package ? ' · ' + esc(i.package) : ''}</span></li>`).join('') || '<li class="py-4 text-secondary font-body-sm text-body-sm">No inquiries yet.</li>'}</ul></div>`);
    }
    view.innerHTML = header('Dashboard', 'Welcome back, ' + esc(user.name) + '.') +
      `<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">${stats.join('')}</div>
      <div class="grid lg:grid-cols-3 gap-4 mb-6">${panels.join('')}</div>
      <div class="grid lg:grid-cols-2 gap-4">${lists.join('')}</div>`;
  }

  /* ---------- Site SEO health ---------- */
  async function seoSite() {
    loading();
    const render = (res) => {
      const a = res.audit, groups = {};
      a.checks.forEach((c) => (groups[c.group] = groups[c.group] || []).push(c));
      const max = Math.max(...res.history.map((h) => h.score), 1);
      view.innerHTML = header('Site SEO health', 'Last audit: ' + new Date(a.created_at).toLocaleString(), btn('Run new audit', BTN_DARK).replace('<button', '<button id="run"')) +
        `<div class="grid lg:grid-cols-3 gap-4 mb-6">
          <div class="${CARD} p-6 flex flex-col items-center">${ring(a.score, 170)}<div class="flex gap-4 mt-4 font-body-sm text-body-sm"><span class="text-primary font-semibold">${a.summary.pass || 0} passed</span><span style="color:#d97706" class="font-semibold">${a.summary.warn || 0} warnings</span><span class="text-error font-semibold">${a.summary.fail || 0} failed</span></div></div>
          <div class="${CARD} p-6 lg:col-span-2"><span class="font-label-md text-label-md uppercase text-secondary">Score history</span>
            <div class="flex items-end gap-2 h-32 mt-4">${res.history.map((h) => `<div class="flex-1 flex flex-col items-center gap-1" title="${h.score} · ${fmtDate(h.created_at)}"><span class="font-label-md text-label-md text-secondary">${h.score}</span><div style="height:${Math.max(6, (h.score / max) * 90)}px;background:${scoreColor(h.score)}" class="w-full max-w-[34px]"></div></div>`).join('')}</div>
            <p class="font-body-sm text-body-sm text-secondary mt-3">The score is built from site settings, page metadata, crawl/index settings, blog quality and content. Fix the red items first – they carry the most points.</p></div>
        </div>
        ${Object.entries(groups).map(([g, list]) => `<div class="${CARD} p-6 mb-4"><div class="flex justify-between items-center"><h2 class="font-headline-sm text-headline-sm text-text-primary">${esc(g)}</h2><span class="font-label-numeric text-label-numeric text-secondary">${list.reduce((s, c) => s + c.points, 0)}/${list.reduce((s, c) => s + c.max, 0)}</span></div><ul class="mt-2">${list.map((c) => checkRow(c, true)).join('')}</ul></div>`).join('')}`;
      $('#run').onclick = async (e) => {
        e.target.disabled = true; e.target.textContent = 'Running…';
        try { render(await api('/seo/site/run', { method: 'POST' })); toast('Audit complete'); } catch (err) { toast(err.message, 'err'); }
      };
    };
    render(await api('/seo/site'));
  }

  /* ---------- Posts ---------- */
  const STATUS_CLS = { published: 'bg-accent-emerald-soft text-accent-emerald-deep', pending: 'bg-amber-100 text-amber-800', draft: 'bg-surface-container text-secondary' };
  const STATUS_LABEL = { published: 'published', pending: 'pending review', draft: 'draft' };
  let postPage = 1;
  async function postsList() {
    loading();
    const status = sessionStorage.getItem('p_status') || '', term = sessionStorage.getItem('p_q') || '';
    const res = await api(`/posts?page=${postPage}&status=${status}&q=${encodeURIComponent(term)}`);
    const seeAll = can('posts.all'), cols = seeAll ? 6 : 5;
    view.innerHTML = header('Blog posts', seeAll ? 'Each post gets a live SEO score (0–100).' : 'Your posts. Submit a draft for review when it is ready.',
      (seeAll ? btn('Re-scan all', BTN_LIGHT).replace('<button', '<button id="rescan"') : '') + btn('+ New post', BTN_DARK).replace('<button', '<button id="add"')) +
      `<div class="flex flex-wrap gap-3 mb-4"><input id="q" value="${esc(term)}" placeholder="Search title…" class="${INPUT} !w-64"><select id="st" class="${INPUT} !w-auto"><option value="">All statuses</option><option value="published" ${status === 'published' ? 'selected' : ''}>Published</option><option value="pending" ${status === 'pending' ? 'selected' : ''}>Pending review</option><option value="draft" ${status === 'draft' ? 'selected' : ''}>Draft</option></select></div>
      <div class="${CARD} overflow-x-auto"><table class="w-full text-left font-body-sm text-body-sm"><thead class="bg-surface-container-low text-secondary font-label-md text-label-md uppercase"><tr><th class="px-4 py-3">Title</th>${seeAll ? '<th class="px-4 py-3">Author</th>' : ''}<th class="px-4 py-3">Status</th><th class="px-4 py-3">SEO score</th><th class="px-4 py-3">Published</th><th class="px-4 py-3 text-right">Actions</th></tr></thead><tbody>
      ${res.data.length ? res.data.map((p) => `<tr class="border-t border-border-hairline hover:bg-surface-ivory"><td class="px-4 py-3"><button type="button" data-route="/posts/${p.id}" class="font-semibold text-text-primary hover:text-primary">${esc(p.title)}</button><div class="text-secondary">/insights/${esc(p.slug)}</div></td>${seeAll ? `<td class="px-4 py-3">${esc(p.author ? p.author.name : '—')}</td>` : ''}<td class="px-4 py-3"><span class="px-2 py-0.5 ${STATUS_CLS[p.status] || STATUS_CLS.draft} font-label-md text-label-md uppercase">${STATUS_LABEL[p.status] || p.status}</span></td><td class="px-4 py-3">${pill(p.seo_score)}</td><td class="px-4 py-3">${fmtDate(p.published_at)}</td><td class="px-4 py-3 text-right whitespace-nowrap"><button type="button" data-route="/posts/${p.id}" class="text-primary font-semibold hover:underline">${p.status === 'published' && !seeAll ? 'View' : 'Edit'}</button>${can('posts.publish') || p.status !== 'published' ? `<button data-del="${p.id}" class="ml-4 text-error hover:underline">Delete</button>` : ''}</td></tr>`).join('') : `<tr><td colspan="${cols}" class="px-4 py-10 text-center text-secondary">No posts found.</td></tr>`}
      </tbody></table></div>
      <div class="flex items-center justify-between mt-4 font-body-sm text-body-sm text-secondary"><span>${res.total} post(s)</span><div class="flex gap-2">${btn('Prev', BTN_LIGHT).replace('<button', `<button id="prev" ${res.current_page <= 1 ? 'disabled' : ''}`)}${btn('Next', BTN_LIGHT).replace('<button', `<button id="next" ${res.current_page >= res.last_page ? 'disabled' : ''}`)}</div></div>`;
    $('#add').onclick = () => goto('/posts/new');
    const rescan = $('#rescan'); if (rescan) rescan.onclick = async () => { try { const r = await api('/posts/rescan', { method: 'POST' }); toast(r.message); postsList(); } catch (e) { toast(e.message, 'err'); } };
    $('#st').onchange = (e) => { sessionStorage.setItem('p_status', e.target.value); postPage = 1; postsList(); };
    let t; $('#q').oninput = (e) => { clearTimeout(t); t = setTimeout(() => { sessionStorage.setItem('p_q', e.target.value); postPage = 1; postsList(); }, 400); };
    $('#prev').onclick = () => { postPage--; postsList(); }; $('#next').onclick = () => { postPage++; postsList(); };
    $$('[data-del]').forEach((b) => (b.onclick = async () => {
      if (!confirm('Delete this post?')) return;
      try { await api('/posts/' + b.dataset.del, { method: 'DELETE' }); toast('Deleted'); postsList(); } catch (e) { toast(e.message, 'err'); }
    }));
  }

  /* ---------- Rich text editor (CKEditor 5, self-hosted in /assets/vendor/ckeditor) ---------- */
  let ckLoading = null;
  function loadCKEditor() {
    if (window.ClassicEditor) return Promise.resolve(window.ClassicEditor);
    if (!ckLoading) {
      ckLoading = new Promise((resolve, reject) => {
        const el = document.createElement('script');
        el.src = '/assets/vendor/ckeditor/ckeditor.js';
        el.onload = () => (window.ClassicEditor ? resolve(window.ClassicEditor) : reject(new Error('Editor failed to start')));
        el.onerror = () => { ckLoading = null; reject(new Error('Editor script not found')); };
        document.head.appendChild(el);
      });
    }
    return ckLoading;
  }
  // Sends images pasted/uploaded in the editor to /api/admin/upload/editor and inserts the returned URL.
  function ckUploadAdapter(editor) {
    editor.plugins.get('FileRepository').createUploadAdapter = (loader) => ({
      upload: () => loader.file.then((file) => new Promise((resolve, reject) => {
        const fd = new FormData(); fd.append('upload', file);
        fetch(API + '/upload/editor', { method: 'POST', headers: { Accept: 'application/json', Authorization: 'Bearer ' + token() }, body: fd })
          .then((r) => r.json().catch(() => ({})).then((j) => ({ ok: r.ok, j })))
          .then(({ ok, j }) => (ok && j.url ? resolve({ default: j.url }) : reject((j.error && j.error.message) || j.message || 'Upload failed')))
          .catch(() => reject('Upload failed'));
      })),
      abort() {},
    });
  }
  const CK_CONFIG = () => ({
    extraPlugins: [ckUploadAdapter],
    removePlugins: ['MediaEmbed', 'CKBox', 'CKFinder', 'CKFinderUploadAdapter', 'EasyImage', 'CloudServices'],
    placeholder: 'Write your article here…',
    toolbar: { items: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'outdent', 'indent', '|', 'uploadImage', 'blockQuote', 'insertTable', '|', 'undo', 'redo'], shouldNotGroupWhenFull: true },
    heading: { options: [
      { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
      { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
      { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
      { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
    ] },
    link: {
      defaultProtocol: 'https://',
      decorators: {
        openInNewTab: { mode: 'manual', label: 'Open in a new tab', attributes: { target: '_blank' } },
        nofollow: { mode: 'manual', label: 'Nofollow', attributes: { rel: 'nofollow' } },
        sponsored: { mode: 'manual', label: 'Sponsored (paid link)', attributes: { rel: 'sponsored nofollow' } },
      },
    },
    image: { toolbar: ['imageTextAlternative', 'toggleImageCaption', '|', 'imageStyle:inline', 'imageStyle:block', 'imageStyle:side'] },
    table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'] },
  });

  async function postEditor(id) {
    loading();
    const isNew = id === 'new';
    const p = isNew ? { status: 'draft', title: '', slug: '', content: '' } : (await api('/posts/' + id)).data;
    const pf = (k) => esc(p[k] ?? '');
    const canPub = can('posts.publish');
    const locked = !isNew && p.status === 'published' && !can('posts.all');
    const pubVal = p.published_at ? new Date(p.published_at).toISOString().slice(0, 16) : '';
    const statusOpts = canPub ? [['draft', 'Draft'], ['pending', 'Pending review'], ['published', 'Published']]
      : (p.status === 'published' ? [['published', 'Published']] : [['draft', 'Draft'], ['pending', 'Submit for review']]);
    view.innerHTML = header(isNew ? 'New post' : 'Edit post', '', `<button type="button" data-route="/posts" class="px-5 py-2.5 ${BTN_LIGHT} font-body-sm text-body-sm font-semibold">Back</button>`) +
      (locked ? `<div class="mb-5 p-4 bg-accent-emerald-soft text-accent-emerald-deep font-body-sm text-body-sm border border-primary-container/30">This post is live. Only an editor can change a published post.</div>` : '') +
      `<form id="pf" class="grid xl:grid-cols-3 gap-6 items-start">
        <div class="xl:col-span-2 flex flex-col gap-5 min-w-0">
          <div class="${CARD} p-6 flex flex-col gap-5">
            <div data-f="title"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Title *</label><input name="title" value="${pf('title')}" class="${INPUT} !text-[17px] font-semibold"><p class="err text-error font-body-sm text-body-sm"></p></div>
            <div data-f="slug"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">URL slug</label><div class="flex items-center"><span class="px-3 py-2.5 bg-surface-container text-secondary font-body-sm text-body-sm border border-r-0 border-border-subtle">/insights/</span><input name="slug" value="${pf('slug')}" placeholder="auto-generated from title" class="${INPUT}"></div><p class="err text-error font-body-sm text-body-sm"></p></div>
            <div data-f="excerpt"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Excerpt (shown on cards)</label><textarea name="excerpt" rows="2" class="${INPUT}">${pf('excerpt')}</textarea></div>
            <div data-f="content" class="min-w-0"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Content</label>
              <div class="flex flex-wrap gap-1 mb-2" id="tb">${[['h2', 'H2'], ['h3', 'H3'], ['b', 'Bold'], ['i', 'Italic'], ['a', 'Link'], ['ul', 'List'], ['q', 'Quote'], ['p', 'Paragraph']].map(([k, l]) => `<button type="button" data-tag="${k}" class="px-3 py-1.5 ${BTN_LIGHT} font-body-sm text-body-sm">${l}</button>`).join('')}</div>
              <textarea name="content" rows="18" class="${INPUT} font-mono">${pf('content')}</textarea><p class="err text-error font-body-sm text-body-sm"></p>
              <p id="ck-note" class="font-body-sm text-body-sm text-secondary mt-1 hidden">Tip: select text and click the link button to add nofollow / sponsored / new-tab. Click an image to set its alt text.</p></div>
          </div>
          <div class="${CARD} p-6 flex flex-col gap-5">
            <h2 class="font-headline-sm text-headline-sm">Cover image</h2>
            ${fieldHtml({ k: 'cover_image', l: 'Image', t: 'image' }, p.cover_image)}
            ${fieldHtml({ k: 'cover_alt', l: 'Alt text', t: 'text' }, p.cover_alt)}
          </div>
        </div>
        <div class="flex flex-col gap-5 xl:sticky xl:top-24">
          <div class="${CARD} p-6 flex flex-col gap-4">
            <h2 class="font-headline-sm text-headline-sm">Publish</h2>
            ${!isNew && p.author && can('posts.all') ? `<p class="font-body-sm text-body-sm text-secondary">Author: <strong class="text-text-primary">${esc(p.author.name)}</strong></p>` : ''}
            <div data-f="status"><select name="status" class="${INPUT}">${statusOpts.map(([v, l]) => `<option value="${v}" ${p.status === v ? 'selected' : ''}>${l}</option>`).join('')}</select></div>
            ${canPub ? `<div data-f="published_at"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Publish date</label><input type="datetime-local" name="published_at" value="${pubVal}" class="${INPUT}"><p class="err text-error font-body-sm text-body-sm"></p></div>` : (isNew || p.status !== 'published' ? '<p class="font-body-sm text-body-sm text-secondary">An editor reviews and publishes your post.</p>' : '')}
            ${btn(isNew ? 'Create post' : 'Save post', BTN_DARK + ' w-full')}
          </div>
          <div class="${CARD} p-6 flex flex-col gap-4">
            <div class="flex items-center justify-between"><h2 class="font-headline-sm text-headline-sm">SEO</h2><div id="seo-ring"></div></div>
            <div data-f="focus_keyword"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Focus keyword</label><input name="focus_keyword" value="${pf('focus_keyword')}" class="${INPUT}" placeholder="e.g. backlinks for SEO"></div>
            <div data-f="meta_title"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">SEO title <span id="mt-count" class="normal-case text-secondary"></span></label><input name="meta_title" value="${pf('meta_title')}" class="${INPUT}"></div>
            <div data-f="meta_description"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Meta description <span id="md-count" class="normal-case text-secondary"></span></label><textarea name="meta_description" rows="3" class="${INPUT}">${pf('meta_description')}</textarea></div>
            <div class="border border-border-hairline p-3 bg-surface-ivory"><div class="font-label-md text-label-md uppercase text-secondary mb-1">Google preview</div><div id="serp-url" class="font-body-sm text-body-sm text-secondary truncate"></div><div id="serp-title" class="text-[18px] leading-snug" style="color:#1a0dab"></div><div id="serp-desc" class="font-body-sm text-body-sm text-secondary"></div></div>
            <details class="border border-border-hairline p-3" ${p.canonical_url || p.noindex ? 'open' : ''}><summary class="cursor-pointer font-body-sm text-body-sm font-semibold text-text-primary">Advanced SEO</summary>
              <div class="flex flex-col gap-4 mt-3">
                <div data-f="canonical_url"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Canonical URL</label><input name="canonical_url" value="${pf('canonical_url')}" placeholder="Leave empty to use this post's own URL" class="${INPUT}"><p class="font-body-sm text-body-sm text-secondary mt-1">Only fill this in if the article was originally published on another page.</p><p class="err text-error font-body-sm text-body-sm"></p></div>
                <div data-f="noindex"><label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" name="noindex" ${p.noindex ? 'checked' : ''} class="w-4 h-4 accent-emerald-600"><span class="font-body-sm text-body-sm text-text-primary">Hide this post from search engines (noindex)</span></label></div>
              </div></details>
            <div id="seo-stats" class="font-body-sm text-body-sm text-secondary"></div>
            <ul id="seo-checks"></ul>
          </div>
        </div>
      </form>`;
    const form = $('#pf'); wireUploads(form);
    const val = (n) => form.elements[n]?.value || '';
    let ck = null;

    // plain-HTML toolbar: only used when the rich editor cannot load
    $$('#tb button').forEach((b) => (b.onclick = () => {
      const ta = form.elements.content, s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e) || 'text';
      const wrap = { h2: ['<h2>', '</h2>'], h3: ['<h3>', '</h3>'], b: ['<strong>', '</strong>'], i: ['<em>', '</em>'], q: ['<blockquote>', '</blockquote>'], p: ['<p>', '</p>'], ul: ['<ul>\n<li>', '</li>\n</ul>'], a: ['<a href="https://">', '</a>'] }[b.dataset.tag];
      ta.setRangeText(wrap[0] + sel + wrap[1], s, e, 'end'); ta.focus(); ta.dispatchEvent(new Event('input', { bubbles: true }));
    }));

    // live SEO analysis
    let timer, seq = 0;
    const base = location.origin;
    const slugOf = () => val('slug') || val('title').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const snippet = () => {
      const mt = val('meta_title') || val('title'), md = val('meta_description');
      $('#mt-count').textContent = `(${mt.length}/60)`; $('#md-count').textContent = `(${md.length}/160)`;
      $('#serp-title').textContent = mt.slice(0, 70) || 'Page title'; $('#serp-desc').textContent = md.slice(0, 170) || 'Add a meta description…';
      $('#serp-url').textContent = base + '/insights/' + slugOf();
    };
    const analyze = async () => {
      const my = ++seq;
      try {
        const r = await api('/posts/analyze', { method: 'POST', body: { id: isNew ? null : Number(id), title: val('title'), slug: slugOf(), content: val('content'), cover_image: val('cover_image'), cover_alt: val('cover_alt'), meta_title: val('meta_title'), meta_description: val('meta_description'), focus_keyword: val('focus_keyword'), canonical_url: val('canonical_url'), noindex: form.elements.noindex.checked } });
        if (my !== seq) return;
        $('#seo-ring').innerHTML = ring(r.score, 76, false);
        $('#seo-stats').textContent = `${r.stats.words} words · ${r.stats.h2} subheadings · ${r.stats.internal_links} internal / ${r.stats.external_links} external links`;
        const order = { fail: 0, warn: 1, pass: 2 };
        $('#seo-checks').innerHTML = [...r.checks].sort((a, b) => order[a.status] - order[b.status]).map((c) => checkRow(c)).join('');
      } catch (e) { /* ignore transient errors while typing */ }
    };
    form.addEventListener('input', () => { snippet(); clearTimeout(timer); timer = setTimeout(analyze, 700); });
    form.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(analyze, 300); });
    snippet(); analyze();

    // rich text editor (falls back to the HTML textarea when it cannot load)
    loadCKEditor().then((Editor) => Editor.create(form.elements.content, CK_CONFIG())).then((editor) => {
      if (!form.isConnected) { editor.destroy(); return; }
      ck = editor;
      $('#tb').classList.add('hidden'); $('#ck-note').classList.remove('hidden');
      editor.model.document.on('change:data', () => { editor.updateSourceElement(); form.elements.content.dispatchEvent(new Event('input', { bubbles: true })); });
      if (locked) editor.enableReadOnlyMode('locked');
    }).catch((e) => { toast('Rich editor unavailable, using the HTML editor. ' + e.message, 'err'); });

    if (locked) $$('input,textarea,select,button', form).forEach((el) => { el.disabled = true; });

    form.onsubmit = async (e) => {
      e.preventDefault();
      if (ck) ck.updateSourceElement();
      const body = {};
      ['title', 'slug', 'excerpt', 'content', 'cover_image', 'cover_alt', 'status', 'meta_title', 'meta_description', 'focus_keyword', 'canonical_url'].forEach((k) => (body[k] = form.elements[k].value === '' ? null : form.elements[k].value));
      body.noindex = form.elements.noindex.checked;
      if (form.elements.published_at) body.published_at = form.elements.published_at.value ? new Date(form.elements.published_at.value).toISOString() : null;
      try {
        const r = isNew ? await api('/posts', { method: 'POST', body }) : await api('/posts/' + id, { method: 'PUT', body });
        toast('Post saved · SEO score ' + r.data.seo_score);
        if (isNew) goto('/posts/' + r.data.id); else postEditor(id);
      } catch (err) { showErrors(form, err.errors); toast(err.message, 'err'); }
    };
  }

  /* ---------- Pages SEO ---------- */
  async function pagesList() {
    loading();
    const { data } = await api('/pages');
    const len = (s, a, b) => { const n = (s || '').length; return `<span style="color:${n >= a && n <= b ? '#10b981' : n ? '#d97706' : '#ba1a1a'}" class="font-semibold">${n}</span>`; };
    const legalPages = [
      { slug: 'about', title: 'About' },
      { slug: 'privacy-policy', title: 'Privacy Policy' },
      { slug: 'terms-and-conditions', title: 'Terms & Conditions' },
    ];
    const existingSlugs = new Set(data.map((p) => p.slug));
    const rows = [
      ...data,
      ...legalPages.filter((p) => !existingSlugs.has(p.slug)).map((p) => ({ ...p, missing: true })),
    ];
    view.innerHTML = header('Pages SEO', 'Meta title and description for each public page.') +
      `<div class="${CARD} overflow-x-auto"><table class="w-full text-left font-body-sm text-body-sm"><thead class="bg-surface-container-low text-secondary font-label-md text-label-md uppercase"><tr><th class="px-4 py-3">Page</th><th class="px-4 py-3">Title length</th><th class="px-4 py-3">Description length</th><th class="px-4 py-3">Indexed</th><th class="px-4 py-3 text-right">Actions</th></tr></thead><tbody>
      ${rows.map((p) => `<tr class="border-t border-border-hairline"><td class="px-4 py-3"><strong>${esc(p.title)}</strong><div class="text-secondary">${p.slug === 'home' ? '/' : '/' + esc(p.slug)}</div></td><td class="px-4 py-3">${len(p.meta_title, 30, 60)} / 60</td><td class="px-4 py-3">${len(p.meta_description, 120, 160)} / 160</td><td class="px-4 py-3">${p.noindex ? '<span class="text-error font-semibold">noindex</span>' : 'Yes'}</td><td class="px-4 py-3 text-right"><button type="button" data-page-route="${p.missing ? '/pages/new/' + esc(p.slug) : '/pages/' + p.id}" class="text-primary font-semibold hover:underline">${p.missing ? 'Create content' : 'Edit'}</button></td></tr>`).join('')}
      </tbody></table></div>`;
    $$('[data-page-route]').forEach((b) => (b.onclick = () => goto(b.dataset.pageRoute)));
  }
  async function pageForm(id) {
    loading();
    const isNew = id.startsWith('new/');
    const slug = isNew ? id.slice(4) : null;
    const p = isNew
      ? { slug, title: slug === 'about' ? 'About' : (slug === 'privacy-policy' ? 'Privacy Policy' : 'Terms & Conditions'), content: '' }
      : (await api('/pages/' + id)).data;
    const editable = ['about', 'privacy-policy', 'terms-and-conditions'].includes(p.slug);
    const fields = [{ k: 'title', l: 'Page name', t: 'text', req: 1 }];
    if (editable) fields.push({ k: 'content', l: 'Page content', t: 'textarea', rows: 18, hint: 'Use the rich editor to add headings, lists and links.' });
    fields.push({ k: 'meta_title', l: 'SEO title (30–60 characters)', t: 'text' }, { k: 'meta_description', l: 'Meta description (120–160 characters)', t: 'textarea' }, { k: 'canonical_url', l: 'Canonical URL (optional)', t: 'text', hint: 'Leave empty to use the normal page address.' }, { k: 'og_image', l: 'Social share image (optional)', t: 'image', hint: 'Overrides the default share image for this page.' }, { k: 'noindex', l: 'Hide from search engines (noindex)', t: 'bool' });
    view.innerHTML = header((isNew ? 'Create content: ' : 'Edit page: ') + esc(p.title), '', `<button type="button" id="page-back" class="px-5 py-2.5 ${BTN_LIGHT} font-body-sm text-body-sm font-semibold">Back</button>`) +
      `<form id="rf" class="${CARD} p-6 flex flex-col gap-5 max-w-3xl">${fields.map((f) => fieldHtml(f, p[f.k])).join('')}<div class="pt-2">${btn('Save changes', BTN_DARK)}</div></form>`;
    const form = $('#rf'); wireUploads(form);
    $('#page-back').onclick = () => goto('/pages');
    let ck = null;
    if (editable) {
      loadCKEditor().then((Editor) => Editor.create(form.elements.content, CK_CONFIG())).then((editor) => {
        if (!form.isConnected) { editor.destroy(); return; }
        ck = editor;
        editor.model.document.on('change:data', () => {
          editor.updateSourceElement();
          form.elements.content.dispatchEvent(new Event('input', { bubbles: true }));
        });
      }).catch((e) => { toast('Rich editor unavailable, using the HTML editor. ' + e.message, 'err'); });
    }
    form.onsubmit = async (e) => {
      e.preventDefault();
      if (ck) ck.updateSourceElement();
      try {
        const body = collect(form, fields);
        if (isNew) body.slug = slug;
        await api(isNew ? '/pages' : '/pages/' + id, { method: isNew ? 'POST' : 'PUT', body });
        toast(isNew ? 'Page content created' : 'Saved');
        goto('/pages');
      } catch (err) { showErrors(form, err.errors); toast(err.message, 'err'); }
    };
  }

  /* ---------- Inquiries ---------- */
  let inqPage = 1;
  async function inquiries() {
    loading();
    const status = sessionStorage.getItem('i_status') || '';
    const res = await api(`/inquiries?page=${inqPage}&status=${status}`);
    const statuses = ['new', 'contacted', 'won', 'lost', 'spam'];
    view.innerHTML = header('Inquiries', 'Quote requests from the website form.') +
      `<div class="mb-4"><select id="ist" class="${INPUT} !w-auto"><option value="">All statuses</option>${statuses.map((s) => `<option ${status === s ? 'selected' : ''}>${s}</option>`).join('')}</select></div>
      <div class="flex flex-col gap-3">${res.data.length ? res.data.map((i) => `<div class="${CARD} p-5"><div class="flex flex-wrap justify-between gap-3"><div><a href="mailto:${esc(i.email)}" class="font-semibold text-text-primary hover:text-primary">${esc(i.email)}</a><div class="font-body-sm text-body-sm"><a href="${esc(i.website)}" target="_blank" rel="noopener" class="text-primary hover:underline">${esc(i.website)}</a></div></div>
        <div class="flex items-center gap-3"><span class="font-body-sm text-body-sm text-secondary">${fmtDate(i.created_at)}</span><select data-st="${i.id}" class="${INPUT} !w-auto">${statuses.map((s) => `<option ${i.status === s ? 'selected' : ''}>${s}</option>`).join('')}</select><button data-del="${i.id}" class="text-error font-body-sm text-body-sm hover:underline">Delete</button></div></div>
        <p class="font-body-sm text-body-sm text-secondary mt-2"><strong class="text-text-primary">${esc(i.service || '')}</strong>${i.package ? ` · <span class="text-text-primary">Package: <strong>${esc(i.package)}</strong></span>` : ''}${i.message ? ' — ' + esc(i.message) : ''}</p></div>`).join('') : `<div class="${CARD} p-10 text-center text-secondary">No inquiries yet.</div>`}</div>
      <div class="flex justify-between items-center mt-4 font-body-sm text-body-sm text-secondary"><span>${res.total} total</span><div class="flex gap-2">${btn('Prev', BTN_LIGHT).replace('<button', `<button id="prev" ${res.current_page <= 1 ? 'disabled' : ''}`)}${btn('Next', BTN_LIGHT).replace('<button', `<button id="next" ${res.current_page >= res.last_page ? 'disabled' : ''}`)}</div></div>`;
    $('#ist').onchange = (e) => { sessionStorage.setItem('i_status', e.target.value); inqPage = 1; inquiries(); };
    $('#prev').onclick = () => { inqPage--; inquiries(); }; $('#next').onclick = () => { inqPage++; inquiries(); };
    $$('[data-st]').forEach((s) => (s.onchange = async () => { try { await api('/inquiries/' + s.dataset.st, { method: 'PUT', body: { status: s.value } }); toast('Status updated'); } catch (e) { toast(e.message, 'err'); } }));
    $$('[data-del]').forEach((b) => (b.onclick = async () => { if (!confirm('Delete this inquiry?')) return; try { await api('/inquiries/' + b.dataset.del, { method: 'DELETE' }); toast('Deleted'); inquiries(); } catch (e) { toast(e.message, 'err'); } }));
  }

  /* ---------- Live chat ---------- */
  let chatSelectedId = null;
  let chatAfter = 0;
  let chatConversations = [];

  async function chatInbox() {
    loading();
    view.innerHTML = header('Live chat', 'Reply to website visitors in real time.') +
      `<div class="grid lg:grid-cols-[340px_minmax(0,1fr)] gap-4 h-[calc(100vh-180px)] min-h-[560px]">
        <aside class="${CARD} flex flex-col overflow-hidden rounded-2xl">
          <div class="px-4 py-3 border-b border-border-hairline flex items-center justify-between">
            <span class="font-label-md text-label-md uppercase text-secondary">Conversations</span>
            <span id="chat-count" class="px-2 py-0.5 rounded-full bg-surface-container text-secondary font-label-numeric text-label-numeric">0</span>
          </div>
          <div id="chat-list" class="overflow-y-auto flex-1">
            <div class="p-6 text-center text-secondary font-body-sm text-body-sm">Loading conversations…</div>
          </div>
        </aside>
        <section class="${CARD} flex flex-col overflow-hidden rounded-2xl">
          <div id="chat-header" class="px-5 py-4 border-b border-border-hairline flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-secondary">
              <span class="material-symbols-outlined">chat</span>
            </div>
            <div class="min-w-0">
              <p class="font-semibold text-text-primary">Select a conversation</p>
              <p class="font-body-sm text-body-sm text-secondary">Choose a visitor from the list to reply.</p>
            </div>
          </div>
          <div id="chat-messages" class="flex-1 overflow-y-auto p-5 flex flex-col gap-3 bg-surface-ivory">
            <div class="m-auto max-w-sm text-center text-secondary">
              <span class="material-symbols-outlined text-[44px] text-outline">forum</span>
              <p class="mt-2 font-semibold text-text-primary">No conversation selected</p>
              <p class="mt-1 font-body-sm text-body-sm">Select a conversation to view and send messages.</p>
            </div>
          </div>
          <form id="chat-reply" class="p-3 border-t border-border-hairline bg-surface-clean">
            <div class="flex items-end gap-2">
              <textarea id="chat-body" rows="1" maxlength="2000" required disabled class="${INPUT} resize-none rounded-xl" placeholder="Select a conversation to reply…"></textarea>
              <button id="chat-send" type="submit" disabled class="h-11 px-5 rounded-xl bg-text-primary text-surface-clean font-semibold hover:bg-primary disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">send</span><span>Send</span>
              </button>
            </div>
            <p class="mt-2 text-right font-body-sm text-body-sm text-secondary">Press Ctrl + Enter to send</p>
          </form>
        </section>
      </div>`;

    const listEl = $('#chat-list');
    const messagesEl = $('#chat-messages');
    const headerEl = $('#chat-header');
    const bodyEl = $('#chat-body');
    const sendEl = $('#chat-send');

    const selectedConversation = () => chatConversations.find((c) => c.id === chatSelectedId);

    const renderHeader = () => {
      const conversation = selectedConversation();
      if (! conversation) {
        headerEl.innerHTML = `<div class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-secondary"><span class="material-symbols-outlined">chat</span></div><div class="min-w-0"><p class="font-semibold text-text-primary">Select a conversation</p><p class="font-body-sm text-body-sm text-secondary">Choose a visitor from the list to reply.</p></div>`;
        bodyEl.disabled = true;
        bodyEl.placeholder = 'Select a conversation to reply…';
        sendEl.disabled = true;
        return;
      }
      const name = conversation.name || conversation.email || 'Website visitor';
      headerEl.innerHTML = `<div class="w-10 h-10 rounded-full bg-accent-emerald-soft text-accent-emerald-deep flex items-center justify-center font-semibold">${esc(name.charAt(0).toUpperCase())}</div><div class="min-w-0 flex-1"><p class="font-semibold text-text-primary truncate">${esc(name)}</p><p class="font-body-sm text-body-sm text-secondary truncate">${esc(conversation.email || 'Website visitor')} · ${conversation.status === 'closed' ? 'Closed' : 'Active'}</p></div><span class="w-2.5 h-2.5 rounded-full ${conversation.status === 'closed' ? 'bg-secondary' : 'bg-primary-container'}"></span>`;
      bodyEl.disabled = false;
      bodyEl.placeholder = `Message ${name}…`;
      sendEl.disabled = false;
    };

    const renderConversations = () => {
      $('#chat-count').textContent = String(chatConversations.length);
      listEl.innerHTML = chatConversations.length ? chatConversations.map((c) => {
        const name = c.name || c.email || 'Website visitor';
        const latest = c.messages && c.messages[0] ? c.messages[0].body : 'No messages yet';
        return `<button type="button" data-chat-id="${c.id}" class="w-full text-left px-4 py-4 border-b border-border-hairline transition-colors ${chatSelectedId === c.id ? 'bg-accent-emerald-soft border-l-4 border-l-primary' : 'hover:bg-surface-container-low'}">
          <span class="flex items-center justify-between gap-2"><strong class="text-text-primary truncate">${esc(name)}</strong>${c.unread_count ? `<span class="min-w-5 h-5 px-1 rounded-full bg-primary text-on-primary text-center text-[11px] leading-5">${c.unread_count}</span>` : ''}</span>
          <span class="block mt-1 text-secondary font-body-sm text-body-sm truncate">${esc(latest)}</span>
          <span class="block mt-1 text-secondary font-body-sm text-body-sm">${c.last_message_at ? esc(new Date(c.last_message_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' })) : 'New conversation'}</span>
        </button>`;
      }).join('') : `<div class="p-8 text-center text-secondary"><span class="material-symbols-outlined text-[40px]">forum</span><p class="mt-2 font-semibold text-text-primary">No messages yet</p><p class="mt-1 font-body-sm text-body-sm">New website chats will appear here.</p></div>`;

      $$('[data-chat-id]', listEl).forEach((button) => {
        button.onclick = () => selectConversation(Number(button.dataset.chatId));
      });
    };

    const loadConversations = async () => {
      try {
        const data = await api('/chat/conversations');
        chatConversations = data.data || [];
        if (! chatSelectedId && chatConversations.length) chatSelectedId = chatConversations[0].id;
        if (chatSelectedId && ! chatConversations.some((c) => c.id === chatSelectedId)) chatSelectedId = null;
        renderConversations();
        renderHeader();
        if (chatSelectedId && ! messagesEl.dataset.loaded) {
          await loadMessages(true);
        }
      } catch (e) {
        toast(e.message, 'err');
      }
    };

    const loadMessages = async (initial = false) => {
      if (! chatSelectedId) return;
      try {
        const data = await api(`/chat/conversations/${chatSelectedId}/messages?after=${initial ? 0 : chatAfter}`);
        if (initial) {
          messagesEl.innerHTML = '';
          chatAfter = 0;
        }
        (data.messages || []).forEach((m) => {
          const div = document.createElement('div');
          const admin = m.sender_type === 'admin';
          div.className = `max-w-[82%] px-4 py-3 rounded-2xl font-body-sm text-body-sm ${admin ? 'self-end bg-text-primary text-surface-clean rounded-br-sm' : 'self-start bg-surface-container text-text-primary rounded-bl-sm'}`;
          div.innerHTML = `<span class="block mb-1 opacity-70 font-label-numeric text-label-numeric">${admin ? 'You' : 'Visitor'}</span><p class="whitespace-pre-wrap break-words">${esc(m.body)}</p><span class="block mt-1 opacity-60 text-[10px]">${esc(new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }))}</span>`;
          messagesEl.appendChild(div);
          chatAfter = Math.max(chatAfter, m.id);
        });
        messagesEl.dataset.loaded = '1';
        if (initial || data.messages?.length) messagesEl.scrollTop = messagesEl.scrollHeight;
      } catch (e) {
        toast(e.message, 'err');
      }
    };

    async function selectConversation(id) {
      chatSelectedId = id;
      chatAfter = 0;
      delete messagesEl.dataset.loaded;
      messagesEl.innerHTML = `<div class="m-auto text-secondary font-body-sm text-body-sm">Loading messages…</div>`;
      renderConversations();
      renderHeader();
      await loadMessages(true);
      bodyEl.focus();
    }

    $('#chat-reply').onsubmit = async (e) => {
      e.preventDefault();
      if (! chatSelectedId) return;
      const body = bodyEl.value.trim();
      if (! body) return;
      sendEl.disabled = true;
      sendEl.innerHTML = '<span class="material-symbols-outlined text-[20px] animate-spin">progress_activity</span><span>Sending</span>';
      try {
        await api(`/chat/conversations/${chatSelectedId}/reply`, { method: 'POST', body: { message: body } });
        bodyEl.value = '';
        await loadMessages(true);
        await loadConversations();
        bodyEl.focus();
      } catch (err) {
        toast(err.message, 'err');
      } finally {
        sendEl.disabled = false;
        sendEl.innerHTML = '<span class="material-symbols-outlined text-[20px]">send</span><span>Send</span>';
      }
    };

    bodyEl.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        $('#chat-reply').requestSubmit();
      }
    });

    await loadConversations();
    chatTimer = window.setInterval(() => {
      loadConversations();
      loadMessages(false);
    }, 2500);
  }

  /* ---------- Settings ---------- */
  async function settings(groupKey) {
    loading();
    const { data } = await api('/settings');
    const g = data.find((x) => x.key === groupKey) || data[0];
    view.innerHTML = header('Site settings', 'Every text, image and SEO default used across the public website.') +
      `<div class="flex flex-wrap gap-2 mb-5">${data.map((x) => `<button type="button" data-route="/settings/${x.key}" class="px-4 py-2 font-body-sm text-body-sm font-semibold ${x.key === g.key ? 'bg-text-primary text-surface-clean' : BTN_LIGHT}">${esc(x.label)}</button>`).join('')}</div>
      <form id="sf" class="${CARD} p-6 flex flex-col gap-5 max-w-3xl">${g.fields.map((f) => fieldHtml({ k: f.key, l: f.label, t: f.type, hint: f.hint }, f.value)).join('')}<div class="pt-2">${btn('Save ' + esc(g.label), BTN_DARK)}</div></form>`;
    const form = $('#sf'); wireUploads(form);
    form.onsubmit = async (e) => {
      e.preventDefault();
      const values = {};
      g.fields.forEach((f) => { const el = form.elements[f.key]; values[f.key] = f.type === 'toggle' ? (el.checked ? '1' : '0') : el.value; });
      try { await api('/settings', { method: 'PUT', body: { values } }); toast('Settings saved'); } catch (err) { showErrors(form, err.errors); toast(err.message, 'err'); }
    };
  }

  /* ---------- Account ---------- */
  async function account() {
    view.innerHTML = header('My account');
    const fields = [{ k: 'name', l: 'Name', t: 'text', req: 1 }, { k: 'email', l: 'Email', t: 'text', req: 1 }];
    const pw = `<hr class="border-border-hairline"><p class="font-body-sm text-body-sm text-secondary">Leave the password fields empty to keep your current password.</p>
      <div data-f="current_password"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Current password</label><input type="password" name="current_password" class="${INPUT}"><p class="err text-error font-body-sm text-body-sm"></p></div>
      <div data-f="password"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">New password (min 8)</label><input type="password" name="password" class="${INPUT}"><p class="err text-error font-body-sm text-body-sm"></p></div>
      <div data-f="password_confirmation"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Confirm new password</label><input type="password" name="password_confirmation" class="${INPUT}"></div>`;
    view.innerHTML += `<form id="af" class="${CARD} p-6 flex flex-col gap-5 max-w-xl">${fields.map((f) => fieldHtml(f, user[f.k])).join('')}${pw}<div>${btn('Save account', BTN_DARK)}</div></form>`;
    const form = $('#af');
    form.onsubmit = async (e) => {
      e.preventDefault();
      const body = { name: form.elements.name.value, email: form.elements.email.value };
      ['current_password', 'password', 'password_confirmation'].forEach((k) => { if (form.elements[k].value) body[k] = form.elements[k].value; });
      try { const r = await api('/profile', { method: 'PUT', body }); user = r.user; toast('Account updated'); ['current_password', 'password', 'password_confirmation'].forEach((k) => (form.elements[k].value = '')); } catch (err) { showErrors(form, err.errors); toast(err.message, 'err'); }
    };
  }

  /* ---------- Users & roles ---------- */
  let userPage = 1;
  const genPassword = () => { const a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; const r = crypto.getRandomValues(new Uint32Array(14)); return [...r].map((n) => a[n % a.length]).join(''); };
  async function usersList() {
    loading();
    const term = sessionStorage.getItem('u_q') || '', role = sessionStorage.getItem('u_role') || '';
    const [res, rl] = await Promise.all([api(`/users?page=${userPage}&q=${encodeURIComponent(term)}&role=${role}`), api('/users/roles')]);
    const roles = Object.fromEntries(rl.data.map((r) => [r.key, r]));
    view.innerHTML = header('Users & roles', 'Add as many people as you need. Each person gets a role that decides what they can do in this admin panel.', btn('+ Add user', BTN_DARK).replace('<button', '<button id="add"')) +
      `<div class="flex flex-wrap gap-3 mb-4"><input id="q" value="${esc(term)}" placeholder="Search name or email…" class="${INPUT} !w-64"><select id="rf" class="${INPUT} !w-auto"><option value="">All roles</option>${rl.data.map((r) => `<option value="${r.key}" ${role === r.key ? 'selected' : ''}>${esc(r.label)}</option>`).join('')}</select></div>
      <div class="${CARD} overflow-x-auto mb-8"><table class="w-full text-left font-body-sm text-body-sm"><thead class="bg-surface-container-low text-secondary font-label-md text-label-md uppercase"><tr><th class="px-4 py-3">User</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Last sign-in</th><th class="px-4 py-3">Posts</th><th class="px-4 py-3 text-right">Actions</th></tr></thead><tbody>
      ${res.data.length ? res.data.map((u) => `<tr class="border-t border-border-hairline hover:bg-surface-ivory"><td class="px-4 py-3"><strong class="text-text-primary">${esc(u.name)}</strong>${u.id === user.id ? ' <span class="text-secondary">(you)</span>' : ''}<div class="text-secondary">${esc(u.email)}</div></td><td class="px-4 py-3"><span class="px-2 py-0.5 bg-accent-emerald-soft text-accent-emerald-deep font-label-md text-label-md uppercase">${esc(roles[u.role] ? roles[u.role].label : u.role)}</span></td><td class="px-4 py-3">${u.is_active ? '<span class="text-primary font-semibold">Active</span>' : '<span class="text-error font-semibold">Disabled</span>'}</td><td class="px-4 py-3">${u.last_login_at ? fmtDate(u.last_login_at) : 'Never'}</td><td class="px-4 py-3">${u.posts_count}</td><td class="px-4 py-3 text-right whitespace-nowrap"><button type="button" data-route="/users/${u.id}" class="text-primary font-semibold hover:underline">Edit</button>${u.id === user.id ? '' : `<button data-del="${u.id}" data-name="${esc(u.name)}" class="ml-4 text-error hover:underline">Delete</button>`}</td></tr>`).join('') : '<tr><td colspan="6" class="px-4 py-10 text-center text-secondary">No users found.</td></tr>'}
      </tbody></table></div>
      <div class="flex items-center justify-between mb-8 font-body-sm text-body-sm text-secondary"><span>${res.total} user(s)</span><div class="flex gap-2">${btn('Prev', BTN_LIGHT).replace('<button', `<button id="prev" ${res.current_page <= 1 ? 'disabled' : ''}`)}${btn('Next', BTN_LIGHT).replace('<button', `<button id="next" ${res.current_page >= res.last_page ? 'disabled' : ''}`)}</div></div>
      <h2 class="font-headline-sm text-headline-sm text-text-primary mb-3">What each role can do</h2>
      <div class="grid md:grid-cols-2 gap-4">${rl.data.map((r) => `<div class="${CARD} p-5"><div class="font-semibold text-text-primary">${esc(r.label)}</div><p class="font-body-sm text-body-sm text-secondary mt-1 mb-3">${esc(r.description)}</p><ul class="flex flex-col gap-1">${r.permissions.map((k) => `<li class="flex items-start gap-2 font-body-sm text-body-sm"><span class="material-symbols-outlined text-[16px] mt-0.5 text-primary">check</span>${esc(rl.permissions[k] || k)}</li>`).join('')}</ul></div>`).join('')}</div>`;
    $('#add').onclick = () => goto('/users/new');
    $('#rf').onchange = (e) => { sessionStorage.setItem('u_role', e.target.value); userPage = 1; usersList(); };
    let t; $('#q').oninput = (e) => { clearTimeout(t); t = setTimeout(() => { sessionStorage.setItem('u_q', e.target.value); userPage = 1; usersList(); }, 400); };
    $('#prev').onclick = () => { userPage--; usersList(); }; $('#next').onclick = () => { userPage++; usersList(); };
    $$('[data-del]').forEach((b) => (b.onclick = async () => {
      if (!confirm(`Delete ${b.dataset.name}? Their posts stay on the site and move to your account.`)) return;
      try { await api('/users/' + b.dataset.del, { method: 'DELETE' }); toast('User deleted'); usersList(); } catch (e) { toast((e.errors && Object.values(e.errors)[0][0]) || e.message, 'err'); }
    }));
  }

  async function userForm(id) {
    loading();
    const isNew = id === 'new';
    const rl = await api('/users/roles');
    const u = isNew ? { role: 'author', is_active: true } : (await api('/users/' + id)).data;
    const self = !isNew && u.id === user.id;
    const roleOpts = Object.fromEntries(rl.data.map((r) => [r.key, r.label]));
    const fields = [
      { k: 'name', l: 'Full name', t: 'text', req: 1 }, { k: 'email', l: 'Email (used to sign in)', t: 'text', req: 1 },
      { k: 'role', l: 'Role', t: 'select', options: roleOpts, req: 1 },
    ];
    view.innerHTML = header(isNew ? 'New user' : 'Edit user', '', `<button type="button" data-route="/users" class="px-5 py-2.5 ${BTN_LIGHT} font-body-sm text-body-sm font-semibold">Back</button>`) +
      `<form id="uf" class="${CARD} p-6 flex flex-col gap-5 max-w-2xl">${fields.map((f) => fieldHtml(f, u[f.k])).join('')}
        <p id="role-desc" class="font-body-sm text-body-sm text-secondary -mt-3"></p>
        <div data-f="password"><label class="block font-label-md text-label-md uppercase text-secondary mb-1">Password${isNew ? ' *' : ''}</label>
          <div class="flex gap-2"><input name="password" type="text" autocomplete="new-password" class="${INPUT}" placeholder="${isNew ? 'At least 8 characters' : 'Leave empty to keep the current password'}"><button type="button" id="gen" class="px-4 ${BTN_LIGHT} font-body-sm text-body-sm font-semibold whitespace-nowrap">Generate</button></div>
          <p class="font-body-sm text-body-sm text-secondary mt-1">${isNew ? 'Share this password with the user; they can change it under My account.' : 'Setting a new password signs this user out everywhere.'}</p><p class="err text-error font-body-sm text-body-sm"></p></div>
        ${fieldHtml({ k: 'is_active', l: 'Account is active (can sign in)', t: 'bool' }, u.is_active)}
        ${self ? '<p class="font-body-sm text-body-sm text-secondary">You cannot change your own role or disable your own account.</p>' : ''}
        <div class="pt-2">${btn(isNew ? 'Create user' : 'Save changes', BTN_DARK)}</div></form>`;
    const form = $('#uf');
    const roleDesc = () => { const r = rl.data.find((x) => x.key === form.elements.role.value); $('#role-desc').textContent = r ? r.description : ''; };
    form.elements.role.onchange = roleDesc; roleDesc();
    $('#gen').onclick = () => { form.elements.password.value = genPassword(); };
    if (self) { form.elements.role.disabled = true; form.elements.is_active.disabled = true; }
    form.onsubmit = async (e) => {
      e.preventDefault();
      const body = collect(form, [...fields, { k: 'password', t: 'text' }, { k: 'is_active', t: 'bool' }]);
      try {
        if (isNew) await api('/users', { method: 'POST', body }); else await api('/users/' + id, { method: 'PUT', body });
        toast('User saved'); goto('/users');
      } catch (err) { showErrors(form, err.errors); toast(err.message, 'err'); }
    };
  }

  /* ---------- 404 monitor ---------- */
  let nfPage = 1;
  async function notFoundList() {
    loading();
    const res = await api('/not-found?page=' + nfPage);
    view.innerHTML = header('Redirects & 404s', 'Addresses that visitors or search engines requested but that do not exist. Redirect the ones that matter.', res.total ? btn('Clear list', BTN_LIGHT).replace('<button', '<button id="clear"') : '') + redirectTabs('404') +
      `<div class="${CARD} overflow-x-auto"><table class="w-full text-left font-body-sm text-body-sm"><thead class="bg-surface-container-low text-secondary font-label-md text-label-md uppercase"><tr><th class="px-4 py-3">Missing URL</th><th class="px-4 py-3">Hits</th><th class="px-4 py-3">Last seen</th><th class="px-4 py-3">Came from</th><th class="px-4 py-3 text-right">Actions</th></tr></thead><tbody>
      ${res.data.length ? res.data.map((r) => `<tr class="border-t border-border-hairline hover:bg-surface-ivory"><td class="px-4 py-3 font-semibold text-text-primary break-all">${esc(r.path)}</td><td class="px-4 py-3">${r.hits}</td><td class="px-4 py-3">${fmtDate(r.last_seen_at)}</td><td class="px-4 py-3 text-secondary break-all max-w-[240px] truncate">${esc(r.referrer || '—')}</td><td class="px-4 py-3 text-right whitespace-nowrap"><button data-fix="${esc(r.path)}" class="text-primary font-semibold hover:underline">Create redirect</button><button data-del="${r.id}" class="ml-4 text-error hover:underline">Dismiss</button></td></tr>`).join('') : '<tr><td colspan="5" class="px-4 py-10 text-center text-secondary">No broken URLs recorded. 🎉</td></tr>'}
      </tbody></table></div>
      <div class="flex items-center justify-between mt-4 font-body-sm text-body-sm text-secondary"><span>${res.total} URL(s)</span><div class="flex gap-2">${btn('Prev', BTN_LIGHT).replace('<button', `<button id="prev" ${res.current_page <= 1 ? 'disabled' : ''}`)}${btn('Next', BTN_LIGHT).replace('<button', `<button id="next" ${res.current_page >= res.last_page ? 'disabled' : ''}`)}</div></div>`;
    $('#prev').onclick = () => { nfPage--; notFoundList(); }; $('#next').onclick = () => { nfPage++; notFoundList(); };
    const clear = $('#clear'); if (clear) clear.onclick = async () => { if (!confirm('Clear the whole 404 list?')) return; try { await api('/not-found', { method: 'DELETE' }); toast('Cleared'); nfPage = 1; notFoundList(); } catch (e) { toast(e.message, 'err'); } };
    $$('[data-fix]').forEach((b) => (b.onclick = () => { sessionStorage.setItem('rd_from', b.dataset.fix); goto('/redirects/new'); }));
    $$('[data-del]').forEach((b) => (b.onclick = async () => { try { await api('/not-found/' + b.dataset.del, { method: 'DELETE' }); notFoundList(); } catch (e) { toast(e.message, 'err'); } }));
  }

  /* ---------- Router ---------- */
  const ROUTES = [
    [/^\/dashboard$/, () => ['dashboard', dashboard]],
    [/^\/seo$/, () => ['seo', seoSite]],
    [/^\/posts$/, () => ['posts', postsList]],
    [/^\/posts\/(new|\d+)$/, (m) => ['posts', () => postEditor(m[1])]],
    [/^\/(services|packages|faqs|content-items|redirects)$/, (m) => [m[1], () => resourceList(m[1])]],
    [/^\/redirects\/404$/, () => ['redirects', notFoundList]],
    [/^\/(services|packages|faqs|content-items|redirects)\/(new|\d+)$/, (m) => [m[1], () => resourceForm(m[1], m[2])]],
    [/^\/pages$/, () => ['pages', pagesList]],
    [/^\/pages\/new\/(about|privacy-policy|terms-and-conditions)$/, (m) => ['pages', () => pageForm('new/' + m[1])]],
    [/^\/pages\/(\d+)$/, (m) => ['pages', () => pageForm(m[1])]],
    [/^\/inquiries$/, () => ['inquiries', inquiries]],
    [/^\/chat$/, () => ['chat', chatInbox]],
    [/^\/users$/, () => ['users', usersList]],
    [/^\/users\/(new|\d+)$/, (m) => ['users', () => userForm(m[1])]],
    [/^\/settings(?:\/(\w+))?$/, (m) => ['settings', () => settings(m[1])]],
    [/^\/account$/, () => ['account', account]],
  ];
  async function route() {
    if (chatTimer) {
      window.clearInterval(chatTimer);
      chatTimer = null;
    }
    const path = location.hash.replace(/^#/, '') || '/dashboard';
    for (const [re, build] of ROUTES) {
      const m = path.match(re);
      if (m) {
        const [key, fn] = build(m);
        markNav(key);
        const need = (NAV.find((n) => n[0] === key) || [])[3] || [];
        if (need.length && !can(...need)) {
          view.innerHTML = `<div class="${CARD} p-8"><h1 class="font-headline-md text-headline-md text-text-primary mb-2">No access</h1><p class="text-secondary">Your role (${esc(user.role_label || user.role)}) does not include this section. Ask an administrator if you need it.</p></div>`;
          return;
        }
        try { await fn(); } catch (e) { if (e.message !== 'Session expired') view.innerHTML = `<div class="${CARD} p-8 text-error">${esc(e.message)}</div>`; }
        window.scrollTo(0, 0);
        return;
      }
    }
    goto('/dashboard');
  }

  /* ---------- Boot ---------- */
  (async function boot() {
    if (!token()) return location.replace('/admin/login');
    try { user = (await api('/me')).user; } catch (e) { return; }
    renderShell();
    window.addEventListener('hashchange', route);
    route();
  })();
})();
