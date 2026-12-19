(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Toast
  const ts = $('#ts'); let tt;
  const toast = m => { if (!ts) return; ts.textContent = m; ts.classList.add('on'); clearTimeout(tt); tt = setTimeout(() => ts.classList.remove('on'), 1800); };

  // Add to cart without leaving the page (falls back to a normal form post)
  document.addEventListener('submit', async e => {
    const f = e.target.closest('form.addf');
    if (!f || !window.fetch) return;
    e.preventDefault();
    const b = $('button[type=submit]', f); if (b) b.disabled = true;
    try {
      const r = await fetch('cart.php', { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } });
      const j = await r.json();
      if (!j.ok) throw 0;
      const c = $('#cn'); if (c) c.textContent = j.count;
      toast('Added to cart');
    } catch (_) { f.submit(); return; }
    finally { if (b) b.disabled = false; }
  });

  // Saved items (hearts) are remembered in this browser
  let saved = [];
  try { saved = JSON.parse(localStorage.getItem('pyne_saved') || '[]'); } catch (_) {}
  const paint = () => $$('.heart').forEach(h => {
    const on = saved.includes(h.dataset.id);
    h.classList.toggle('on', on); h.textContent = on ? '♥' : '♡'; h.setAttribute('aria-pressed', on);
  });
  paint();
  document.addEventListener('click', e => {
    const h = e.target.closest('.heart'); if (!h) return;
    const id = h.dataset.id;
    saved = saved.includes(id) ? saved.filter(x => x !== id) : [...saved, id];
    try { localStorage.setItem('pyne_saved', JSON.stringify(saved)); } catch (_) {}
    paint(); toast(saved.includes(id) ? 'Saved' : 'Removed from saved');
  });

  // Scroll arrows for product rows
  $$('.sa').forEach(b => b.onclick = () => {
    const r = b.parentElement.querySelector('.row');
    r.scrollBy({ left: (b.classList.contains('l') ? -1 : 1) * r.clientWidth * .8, behavior: 'smooth' });
  });

  // Hero carousel
  const slides = $$('.slide'), dots = $('.dots');
  if (slides.length) {
    let c = 0, t;
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    slides.forEach((_, i) => { const b = document.createElement('button'); b.setAttribute('aria-label', 'Slide ' + (i + 1)); b.onclick = () => go(i); dots.append(b); });
    function go(n) {
      c = (n + slides.length) % slides.length;
      slides.forEach((x, i) => x.classList.toggle('on', i === c));
      [...dots.children].forEach((x, i) => x.classList.toggle('on', i === c));
      clearInterval(t); if (!still) t = setInterval(() => go(c + 1), 5000);
    }
    $('.arr.l').onclick = () => go(c - 1); $('.arr.r').onclick = () => go(c + 1);
    go(0);
  }
})();
