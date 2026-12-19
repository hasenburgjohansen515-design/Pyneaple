/* Pyne storefront behavior. Every form also works without this file. */
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const csrf = $('meta[name=csrf]').content;
  const store = { get(k) { try { return localStorage.getItem(k); } catch { return null; } }, set(k, v) { try { localStorage.setItem(k, v); } catch {} } };
  const api = async (a, body, q = '') => {
    const o = body ? { method: 'POST', body, headers: { 'X-CSRF': csrf } } : {};
    const r = await fetch('api.php?a=' + a + q, o);
    return r.json();
  };
  const form = o => { const f = new FormData(); for (const k in o) f.append(k, o[k]); return f; };
  const toIn = () => { location.href = 'login.php?next=' + encodeURIComponent(location.pathname.split('/').pop() + location.search || 'index.php'); };

  /* Messages */
  const toastEl = $('#toast'); let tt;
  function toast(msg, act, fn) {
    if (!msg) return;
    toastEl.textContent = msg;
    if (act) { const b = document.createElement('button'); b.textContent = act; b.onclick = () => { hide(); fn(); }; toastEl.append(b); }
    const hide = () => { try { toastEl.hidePopover(); } catch {} };
    try { toastEl.hidePopover(); } catch {}
    try { toastEl.showPopover(); } catch {}
    clearTimeout(tt); tt = setTimeout(hide, act ? 4500 : 2600);
  }

  /* Pictures: shimmer until loaded, filler if one breaks */
  function pics(root = document) {
    $$('img', root).forEach(i => {
      if (i.dataset.seen || i.classList.contains('alt') || !i.getAttribute('src')) return;
      i.dataset.seen = 1;
      const done = () => i.classList.remove('w');
      const fail = () => { if (i.dataset.f && !i.src.endsWith(i.dataset.f)) i.src = i.dataset.f; else done(); };
      if (i.complete && i.naturalWidth) return;
      if (i.complete && i.loading !== 'lazy') { fail(); return; }
      i.classList.add('w'); i.addEventListener('load', done); i.addEventListener('error', fail);
      if (i.complete && i.naturalWidth) done();
    });
  }

  /* Gentle fade-in on scroll */
  const seen = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); seen.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
  const reveal = (root = document) => $$('.rv:not(.in)', root).forEach(x => seen.observe(x));

  /* Header: gets smaller as you scroll, second row returns when you scroll up */
  const head = $('#head'); let ly = 0;
  addEventListener('scroll', () => {
    const y = scrollY;
    head.classList.toggle('tight', y > 90);
    if (Math.abs(y - ly) > 6) { head.classList.toggle('down', y > ly && y > 90); ly = y; if (y > 90) mega(false); }
  }, { passive: true });

  /* Category menu */
  const mb = $('#mega-btn'), mg = $('#mega');
  function mega(on) { if (mg.hidden === !on) return; mg.hidden = !on; mb.setAttribute('aria-expanded', on); if (on) pics(mg); }
  mb.onclick = () => mega(mg.hidden);
  document.addEventListener('click', e => { if (!mg.hidden && !mg.contains(e.target) && !mb.contains(e.target)) mega(false); });

  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !mg.hidden) { mega(false); mb.focus(); } });

  /* Panels */
  function open(d) { if (!d.open) d.showModal(); pics(d); }
  function close(d) {
    if (!d.open) return;
    if (!d.classList.contains('side') || calm) return d.close();
    d.classList.add('bye'); setTimeout(() => { d.close(); d.classList.remove('bye'); }, 210);
  }
  $$('dialog').forEach(d => {
    d.addEventListener('click', e => { if (e.target === d || e.target.closest('[data-close]')) close(d); });
    d.addEventListener('cancel', e => { if (e.target === d) { e.preventDefault(); close(d); } });
  });
  const skel = n => Array(n).fill('<div class="card sk"><div class="im"></div><i></i><i></i></div>').join('');
  const body = d => $('[data-body]', d);
  async function openCart() {
    const d = $('#d-cart'); if (!body(d).innerHTML) body(d).innerHTML = '<div class="sk" style="height:200px"></div>';
    open(d);
    try { const r = await api('cart'); body(d).innerHTML = r.html; count(r.count); pics(d); } catch { location.href = 'cart.php'; }
  }
  async function openDrop() {
    const d = $('#d-drop'); open(d);
    try { body(d).innerHTML = (await api('drop')).html; pics(d); } catch { location.href = 'drop.php'; }
  }
  async function openQuick(id, pick) {
    const d = $('#d-quick'), r = await api('quick', null, '&id=' + id); if (!r.ok) return;
    body(d).innerHTML = r.html; open(d);
    if (pick) $$('input[type=radio]', d).forEach(i => { if (i.value === pick && !i.checked) i.click(); });
  }
  async function openLists(id) {
    const r = await api('lists', null, '&id=' + id); if (r.login) return toIn();
    const d = $('#d-list'); body(d).innerHTML = r.html; open(d);
  }

  /* Cart */
  function count(n) { [$('#cn'), ...$$('[data-cn]')].forEach(x => { x.textContent = n; x.hidden = !n; }); }
  function bump(x) { if (!x) return; x.classList.remove('bump'); void x.offsetWidth; x.classList.add('bump'); }
  const visible = x => x && x.getClientRects().length;
  function fly(img) {
    const to = [$('#cartbtn'), $('.dock [data-open=cart]')].find(visible);
    if (calm || !img || !to || !visible(img) || !img.animate) return Promise.resolve();
    const a = img.getBoundingClientRect(), b = to.getBoundingClientRect(), c = img.cloneNode();
    c.className = 'fly'; c.removeAttribute('loading'); c.style.viewTransitionName = 'none';
    Object.assign(c.style, { left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px' });
    (img.closest('dialog[open]') || document.body).append(c);
    const dx = b.left + b.width / 2 - a.left - a.width / 2, dy = b.top + b.height / 2 - a.top - a.height / 2, k = 34 / a.width;
    return c.animate([{ transform: 'none', borderRadius: '16px' }, { transform: `translate(${dx * .45}px,${dy * .5 - 90}px) scale(${(1 + k) / 2.4}) rotate(6deg)`, borderRadius: '40%', offset: .5 }, { transform: `translate(${dx}px,${dy}px) scale(${k})`, borderRadius: '50%', opacity: .6 }], { duration: 720, easing: 'cubic-bezier(.45,.05,.4,1)' }).finished.catch(() => {}).then(() => c.remove());
  }
  async function add(f) {
    const btn = $('button[type=submit],button:not([type])', f), card = f.closest('.card');
    const imgs = f.matches('[data-bundle]') ? $$('.b:has(:checked) img', f) : [card ? $('.pic img', card) : $('[data-main]', f.closest('.quick') || f.closest('.pd') || document)];
    if (btn) btn.disabled = true;
    try {
      const data = new FormData(f), p = api('cart', data);
      const fl = imgs.map((i, n) => new Promise(r => setTimeout(r, n * 110)).then(() => fly(i)));
      const [r] = await Promise.all([p, ...fl]);
      if (!r.ok) return toast(r.msg || 'That didn’t work. Try again.');
      count(r.count); [$('#cartbtn'), $('.dock [data-open=cart]')].forEach(bump);
      const q = $('#d-quick'); if (q.open) q.close();
      body($('#d-cart')).innerHTML = r.html; setTimeout(() => open($('#d-cart')), calm ? 0 : 180);
    } catch { f.submit(); }
    finally { if (btn) btn.disabled = false; }
  }
  async function cartChange(f, action, extra) {
    const d = new FormData(f); d.set('action', action); for (const k in extra || {}) d.set(k, extra[k]);
    if (f.closest('#cartpage')) { await api('cart', d); location.reload(); return; }
    const r = await api('cart', d), b = body($('#d-cart')), y = b.scrollTop;
    b.innerHTML = r.html; b.scrollTop = y; count(r.count); pics(b);
  }

  /* Watchlist */
  async function save(id, btn) {
    const r = await api('save', form({ id })); if (!r.ok) return toast(r.msg || 'That didn’t work. Try again.');
    $$(`[data-save="${id}"]`).forEach(b => { b.classList.toggle('on', r.on); b.setAttribute('aria-pressed', r.on); const s = $('span', b); if (s) s.textContent = r.on ? 'Watching' : 'Watch'; });
    btn.classList.remove('beat'); void btn.offsetWidth; btn.classList.add('beat');
    const n = $('#sn'); n.textContent = r.count; n.hidden = !r.count;
    if (r.on) toast('Added to your watchlist', r.user ? 'Add to a list' : 'Sign in to keep it', () => r.user ? openLists(id) : toIn()); else toast('Removed from your watchlist');
  }

  /* Daily Drop */
  async function play(cone) {
    const root = cone.closest('[data-body],[data-droproot]'), br = cone.closest('.branch');
    $$('.cone', br).forEach(c => c.disabled = c !== cone); cone.style.pointerEvents = 'none'; cone.classList.add('shake');
    const wait = ms => new Promise(r => setTimeout(r, calm ? 0 : ms));
    const [r] = await Promise.all([api('drop', form({ do: 'play' })), wait(700)]);
    if (!r.ok) { toast(r.msg); if (r.html) root.innerHTML = r.html; return; }
    cone.classList.remove('shake'); cone.classList.add('fall'); await wait(620);
    const w = $('[data-won]', br); w.hidden = false;
    w.innerHTML = `<img src="assets/img/cone-open.webp?v=3" alt=""><b>${esc(r.prize)}</b><span>Saved to your coupons. Good for ${r.days} days.</span>${r.week ? '<span>7 days in a row! You got an extra play.</span>' : ''}<button type="button" class="btn" data-again>Done</button>`;
    $('[data-again]', w).onclick = () => { root.innerHTML = r.html; pics(root); };
    $('[data-again]', w).focus({ preventScroll: true });
  }

  /* One place for clicks */
  document.addEventListener('click', async e => {
    const t = e.target, at = s => t.closest(s); let b;
    if ((b = at('[data-open]')) && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
      const k = b.dataset.open;
      if (k === 'cart' && $('#cartpage')) return; if (k === 'drop' && $('#droppage')) return;
      e.preventDefault(); ({ cart: openCart, drop: openDrop, menu: () => open($('#d-menu')) })[k](); return;
    }
    if (b = at('[data-save]')) return save(b.dataset.save, b);
    if (b = at('[data-lists-for]')) return openLists(b.dataset.listsFor);
    if (b = at('[data-quick]')) { e.preventDefault(); const on = $('.dot.on', b.closest('.card')); return openQuick(b.dataset.quick, on && on.dataset.label); }
    if (b = at('.dot')) {
      const c = b.closest('.card'), i = $('.pic img', c), n = b.parentNode.dataset.name;
      $$('.dot', c).forEach(x => x.classList.toggle('on', x === b)); i.src = b.dataset.img;
      const alt = $('.alt', c); if (alt) alt.remove();
      $$('.addf input[type=hidden]', c).forEach(h => { if (h.name === 'opt[' + n + ']') h.value = b.dataset.label; }); return;
    }
    if (b = at('[data-step]')) { const i = $('input', b.parentNode), v = Math.max(+i.min, Math.min(99, +i.value + +b.dataset.step)); if (v !== +i.value) { i.value = v; i.dispatchEvent(new Event('change', { bubbles: true })); } return; }
    if (b = at('[data-collect]')) {
      b.disabled = true; const r = await api('collect', form({ id: b.dataset.collect })); if (r.login) return toIn();
      toast(r.msg); if (r.ok) { b.textContent = 'Collected'; b.closest('.ticket').classList.add('got'); } return;
    }
    if (b = at('[data-cone]')) return play(b);
    if (b = at('[data-drop=bonus]')) { b.disabled = true; const r = await api('drop', form({ do: 'bonus' })); b.closest('[data-body],[data-droproot]').innerHTML = r.html; return; }
    if (b = at('.sa button')) { const r = $('.track', b.closest('.shelf')); r.scrollBy({ left: b.dataset.dir * r.clientWidth * .8, behavior: calm ? 'auto' : 'smooth' }); return; }
    if (b = at('[data-buy]')) { const f = $('.pinfo .buy'); f.requestSubmit(); return; }
    if (b = at('.thumbs button')) { show(b.dataset.full); return; }
    if (b = at('[data-zoom]')) return light([b.dataset.zoom], 0);
    // The photo you tap grows into the next page
    const a = at('a[href^="product.php"]');
    if (a && !e.ctrlKey && !e.metaKey) { const i = $('.pic img, .im img', a.closest('.card') || a) || $('img', a); if (i && !at('.mega,.sugg')) { $$('[style*="view-transition-name"]').forEach(x => x.style.viewTransitionName = ''); const m = $('#stage img'); if (m) m.style.viewTransitionName = 'none'; i.style.viewTransitionName = 'pimg'; } }
  });
  addEventListener('pageshow', e => { if (e.persisted) $$('img').forEach(i => i.style.viewTransitionName = ''); });

  document.addEventListener('submit', e => {
    const f = e.target;
    if (f.dataset.confirm && !confirm(f.dataset.confirm)) return e.preventDefault();
    if (f.matches('.addf')) { e.preventDefault(); if (e.submitter && e.submitter.dataset.quick) return; add(f); }
    else if (f.matches('.qf')) { e.preventDefault(); cartChange(f, e.submitter && e.submitter.value === 'remove' ? 'remove' : 'set'); }
    else if (f.matches('[data-drop=agree]')) { e.preventDefault(); const root = f.closest('[data-body],[data-droproot]'); api('drop', form({ do: 'agree' })).then(r => { root.innerHTML = r.html; }); }
    else if (f.matches('[data-lists]')) { e.preventDefault(); const n = f.elements.name.value.trim(); if (n) api('list', form({ id: f.dataset.lists, name: n })).then(r => { toast(r.msg); if (r.ok) openLists(f.dataset.lists); }); }
  });
  document.addEventListener('change', e => {
    const t = e.target, f = t.form; if (!f) return;
    if (f.matches('.qf')) cartChange(f, 'set');
    else if (f.matches('.cpf')) cartChange(f, 'coupon');
    else if (f.matches('[data-lists]') && t.name === 'list') api('list', form({ id: f.dataset.lists, list: t.value, on: t.checked ? 1 : 0 })).then(r => toast(r.msg));
    else if (f.matches('[data-auto]')) { for (const i of f.elements) if (i.name && !i.value) i.disabled = true; f.submit(); }
    else if (f.matches('[data-bundle]')) { const on = $$(':checked', f); $('[data-sum]', f).textContent = '$' + on.reduce((s, i) => s + +i.dataset.price, 0).toFixed(2); $('.btn', f).disabled = !on.length; }
    else if (f.matches('.buy') && t.type === 'radio') { $('[data-cur]', t.closest('fieldset')).textContent = t.value; if (t.dataset.img) { const m = $('[data-main]', f.closest('.quick') || f.closest('.pd')); if (f.closest('.pd')) show(t.dataset.img); else m.src = t.dataset.img; } }
  });

  /* Second photo loads only when a mouse is near the card */
  document.addEventListener('pointerover', e => { if (e.pointerType !== 'mouse') return; const a = e.target.closest && e.target.closest('.card') && $('.alt[data-src]', e.target.closest('.card')); if (a) { a.onload = () => a.classList.add('rdy'); a.src = a.dataset.src; a.removeAttribute('data-src'); } });

  /* Search suggestions */
  const q = $('#q'), sg = $('#sugg'), sel = $('.search select'); let st, cur = -1, last = '';
  const hist = () => { try { return JSON.parse(store.get('pyne_searches') || '[]'); } catch { return []; } };
  const shut = () => { sg.hidden = true; cur = -1; q.setAttribute('aria-expanded', false); q.removeAttribute('aria-activedescendant'); };
  const showS = h => { sg.innerHTML = h; $$('a', sg).forEach((a, i) => { a.id = 'sg' + i; a.setAttribute('role', 'option'); }); sg.hidden = !h; cur = -1; q.setAttribute('aria-expanded', !!h); };
  const mark = (s, w) => { const i = s.toLowerCase().indexOf(w.toLowerCase()); return i < 0 ? esc(s) : esc(s.slice(0, i)) + '<mark>' + esc(s.slice(i, i + w.length)) + '</mark>' + esc(s.slice(i + w.length)); };
  async function suggest() {
    const w = q.value.trim(); last = w;
    if (w.length < 2) { const h = hist(); return showS(h.length ? '<p>Recent searches <button type="button" class="lnk" data-clear>Clear</button></p>' + h.map(x => `<a href="category.php?q=${encodeURIComponent(x)}"><div>${esc(x)}</div></a>`).join('') : ''); }
    if (sg.hidden) showS(Array(3).fill('<a class="sk"><span class="sk-t" style="background:var(--tint)"></span><div><i></i><i></i></div></a>').join(''));
    try {
      const r = await api('suggest', null, '&q=' + encodeURIComponent(w) + '&cat=' + encodeURIComponent(sel.value)); if (last !== w) return;
      showS(r.c.map(c => `<a href="category.php?cat=${encodeURIComponent(c)}"><div><b>${mark(c, w)}</b><small>Category</small></div></a>`).join('') +
        r.p.map(p => `<a href="product.php?id=${p.id}"><img src="${esc(p.i)}" alt="" onerror="this.src='assets/img/parcel-s.webp'"><div><b>${mark(p.n, w)}</b><small>${esc(p.c)}</small></div><strong>${esc(p.p)}</strong></a>`).join('') +
        (r.p.length ? `<a href="category.php?q=${encodeURIComponent(w)}${sel.value ? '&cat=' + encodeURIComponent(sel.value) : ''}"><div>See all results for “${esc(w)}”</div></a>` : r.c.length ? '' : '<p>No matches yet. Try a shorter word.</p>'));
    } catch { shut(); }
  }
  q.addEventListener('input', () => { clearTimeout(st); st = setTimeout(suggest, 180); });
  q.addEventListener('focus', suggest);
  q.addEventListener('keydown', e => {
    const a = $$('a[href]', sg);
    if (e.key === 'Escape') return shut();
    if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && a.length && !sg.hidden) { e.preventDefault(); cur = (cur + (e.key === 'ArrowDown' ? 1 : -1) + a.length) % a.length; a.forEach((x, i) => x.setAttribute('aria-selected', i === cur)); q.setAttribute('aria-activedescendant', a[cur].id); }
    if (e.key === 'Enter' && cur >= 0 && a[cur] && !sg.hidden) { e.preventDefault(); a[cur].click(); }
  });
  sg.addEventListener('click', e => { if (e.target.matches('[data-clear]')) { store.set('pyne_searches', '[]'); shut(); } });
  document.addEventListener('pointerdown', e => { if (!e.target.closest('.search')) shut(); });
  $('.search').addEventListener('focusout', e => { if (!e.relatedTarget || !e.currentTarget.contains(e.relatedTarget)) setTimeout(() => { if (!$('.search').contains(document.activeElement)) shut(); }, 150); });
  $('.search').addEventListener('submit', e => { const w = q.value.trim(); if (!w && !sel.value) { e.preventDefault(); q.focus(); return; } if (w) store.set('pyne_searches', JSON.stringify([w, ...hist().filter(x => x !== w)].slice(0, 5))); });

  /* Endless scrolling */
  $$('[data-feed]').forEach(g => {
    let n = +g.dataset.from, busy = false, end = g.dataset.total && n >= +g.dataset.total;
    if (n < 12 || end) return;
    const s = document.createElement('div'); g.after(s);
    const io = new IntersectionObserver(async es => {
      if (!es[0].isIntersecting || busy || end) return;
      busy = true; g.insertAdjacentHTML('beforeend', skel(6));
      let r; try { r = await api('feed', null, '&' + g.dataset.feed + '&from=' + n); } catch { r = { n: 0, html: '', err: 1 }; }
      $$('.sk', g).forEach(x => x.remove()); g.insertAdjacentHTML('beforeend', r.html); pics(g); n += r.n; busy = false;
      if (r.n < 12) { end = true; io.disconnect(); g.insertAdjacentHTML('beforeend', r.err ? '<p class="endn">We couldn’t load more. Refresh to try again.</p>' : '<p class="endn">That’s everything for now. <a class="lnk" href="#main">Back to top</a></p>'); }
      else { io.unobserve(s); io.observe(s); }
    }, { rootMargin: '500px' });
    io.observe(s);
  });

  /* Hero */
  const hero = $('#hero');
  if (hero) {
    const sl = $$('.slide', hero), hd = $('.hd', hero); let i = 0, tm;
    sl.forEach((_, n) => { const b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<i></i>'; b.setAttribute('aria-label', 'Slide ' + (n + 1)); b.onclick = () => to(n, true); hd.append(b); });
    const to = (n, stop) => {
      i = (n + sl.length) % sl.length; sl.forEach((x, k) => { x.classList.toggle('on', k === i); x.inert = k !== i; });
      $$('button', hd).forEach((b, k) => { b.classList.toggle('on', k === i); b.classList.remove('run'); if (k === i && !stop && !calm) { void b.offsetWidth; b.classList.add('run'); } });
      if (stop) tm = 1;
    };
    hd.addEventListener('animationend', () => { if (!tm) to(i + 1); });   // pauses while you hover or tab into it
    $$('[data-h]', hero).forEach(b => b.onclick = () => to(i + +b.dataset.h, true));
    let x0 = null; hero.addEventListener('pointerdown', e => { x0 = e.pointerType === 'touch' ? e.clientX : null; }); hero.addEventListener('touchend', e => { if (x0 === null) return; const d = e.changedTouches[0].clientX - x0; if (Math.abs(d) > 45) to(i + (d < 0 ? 1 : -1), true); x0 = null; }, { passive: true });
    to(0);
  }

  /* Product photos: thumbnails, hover zoom, full screen */
  const stage = $('#stage'); let show = () => {}, light = () => {};
  if (stage) {
    const main = $('[data-main]', stage), lens = $('.lens', stage), lb = $('#d-light'), li = $('#limg'), lz = $('.lz', lb); let set = [], k = 0;
    show = u => { main.src = u; $$('.thumbs button').forEach(b => b.dataset.full === u ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current')); const s = $('#stick img'); if (s) s.src = u; };
    stage.addEventListener('pointermove', e => { if (e.pointerType !== 'mouse') return; const r = stage.getBoundingClientRect(); lens.style.backgroundImage = `url("${main.currentSrc || main.src}")`; lens.style.backgroundPosition = `${(e.clientX - r.left) / r.width * 100}% ${(e.clientY - r.top) / r.height * 100}%`; lens.style.opacity = 1; });
    stage.addEventListener('pointerleave', () => lens.style.opacity = 0);
    const draw = () => { li.src = set[k]; lz.classList.remove('in'); $$('.ln', lb).forEach(b => b.hidden = set.length < 2); };
    light = (s, n) => { set = s; k = n; draw(); open(lb); };
    stage.onclick = () => { const s = $$('.thumbs button').map(b => b.dataset.full), u = main.getAttribute('src'); if (!s.includes(u)) s.unshift(u); light(s, s.indexOf(u)); };
    const step = d => { k = (k + d + set.length) % set.length; draw(); };
    $$('.ln', lb).forEach(b => b.onclick = e => { e.stopPropagation(); step(+b.dataset.l); });
    lb.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') step(-1); if (e.key === 'ArrowRight') step(1); });
    li.onclick = e => { const r = li.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height; if (lz.classList.toggle('in')) { lz.scrollLeft = x * lz.scrollWidth - lz.clientWidth / 2; lz.scrollTop = y * lz.scrollHeight - lz.clientHeight / 2; } };
    const buy = $('.pinfo .go');
    new IntersectionObserver(es => $('#stick').classList.toggle('on', !es[0].isIntersecting && es[0].boundingClientRect.top < 0)).observe(buy);
  } else if ($('#d-light')) { light = () => {}; }

  /* Snow: light, behind your clicks, easy to turn off */
  if (document.body.dataset.snow && !calm) {
    const b = $('#snowt'); let on = store.get('pyne_snow') !== 'off', c, raf;
    const start = () => {
      c = document.createElement('canvas'); c.id = 'snow'; c.setAttribute('aria-hidden', 'true'); document.body.append(c);
      const x = c.getContext('2d'); let w, h; const size = () => { w = c.width = innerWidth; h = c.height = innerHeight; }; size(); c._s = size; addEventListener('resize', size);
      const f = Array.from({ length: Math.min(44, Math.round(innerWidth / 26)) }, () => ({ x: Math.random() * w, y: Math.random() * h, r: 1 + Math.random() * 2.4, v: .25 + Math.random() * .6, p: Math.random() * 6 }));
      let lt = 0; const tick = t => { raf = requestAnimationFrame(tick); if (t - lt < 30) return; lt = t; x.clearRect(0, 0, w, h); for (const s of f) { s.y += s.v * 2; s.x += Math.sin(t / 1400 + s.p) * .5; if (s.y > h + 5) { s.y = -5; s.x = Math.random() * w; } x.beginPath(); x.arc(s.x, s.y, s.r, 0, 7); x.fillStyle = 'rgba(255,255,255,.9)'; x.fill(); x.strokeStyle = 'rgba(15,76,69,.16)'; x.stroke(); } };
      raf = requestAnimationFrame(tick);
    };
    const stop = () => { cancelAnimationFrame(raf); if (c) { removeEventListener('resize', c._s); c.remove(); } };
    const label = () => $('span', b).textContent = on ? 'Turn snow off' : 'Turn snow on';
    b.hidden = false; label(); if (on) start();
    b.onclick = () => { on = !on; store.set('pyne_snow', on ? 'on' : 'off'); on ? start() : stop(); label(); };
  }

  if (innerWidth <= 900 && $('#filt')) $('#filt').open = false;
  pics(); reveal();
})();
