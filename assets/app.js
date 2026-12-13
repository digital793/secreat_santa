// Wording from lang/<locale>.php (keys starting with "js."), injected by the page.
const T = (k, fallback = '') => (window.I18N && window.I18N[k]) || fallback || k;
const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// ===== Snowfall =====
// Light on cheap phones: fewer flakes on small screens and low-memory devices, paused when the tab is hidden,
// and off entirely when the device asks for reduced motion.
(() => {
  const c = document.getElementById('snow'); if (!c) return;
  const x = c.getContext('2d'); let W = 0, H = 0, flakes = [], raf = 0, last = 0;
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const weak = (navigator.deviceMemory && navigator.deviceMemory <= 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2);
  const make = () => {
    W = c.width = innerWidth; H = c.height = innerHeight;
    let n = Math.min(120, Math.floor((W * H) / 11000));
    if (weak) n = Math.floor(n / 2);
    flakes = Array.from({ length: n }, () => ({ x: Math.random() * W, y: Math.random() * H, r: Math.random() * 2.5 + .5, s: Math.random() * .8 + .3, d: Math.random() * 2 }));
  };
  const frame = t => {
    const k = last ? Math.min((t - last) / 16.7, 3) : 1; last = t;   // same speed at any refresh rate
    x.clearRect(0, 0, W, H); x.fillStyle = 'rgba(255,255,255,.8)';
    for (const f of flakes) {
      f.y += f.s * k; f.x += Math.sin(t / 1500 + f.d) * .4 * k;
      if (f.y > H) { f.y = -5; f.x = Math.random() * W; }
      x.beginPath(); x.arc(f.x, f.y, f.r, 0, 7); x.fill();
    }
    raf = requestAnimationFrame(frame);
  };
  const start = () => { if (!raf && !motion.matches && !document.hidden) { last = 0; raf = requestAnimationFrame(frame); } };
  const stop = () => { cancelAnimationFrame(raf); raf = 0; };
  const sync = () => { stop(); if (motion.matches) x.clearRect(0, 0, W, H); else start(); };
  let rt; addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(make, 200); });
  document.addEventListener('visibilitychange', sync);
  motion.addEventListener?.('change', sync);
  make(); sync();
})();

// ===== Countdowns (data-countdown = epoch ms) =====
document.querySelectorAll('[data-countdown]').forEach(el => {
  const target = Number(el.dataset.countdown);
  if (!target) { el.innerHTML = `<div class="cd-done">${esc(T('date_not_set'))}</div>`; return; }
  const pad = n => String(n).padStart(2, '0');
  const tick = () => {
    let ms = target - Date.now();
    if (ms <= 0) {
      if (el.dataset.reload && !sessionStorage.getItem('cdReloaded' + target)) { sessionStorage.setItem('cdReloaded' + target, '1'); location.reload(); return; }
      el.innerHTML = `<div class="cd-done">${esc(el.dataset.done || T('times_up'))}</div>`; return;
    }
    const d = Math.floor(ms / 864e5), h = Math.floor(ms / 36e5) % 24, m = Math.floor(ms / 6e4) % 60, s = Math.floor(ms / 1e3) % 60;
    if (el.classList.contains('mini-count')) { el.textContent = `${el.dataset.prefix || ''} ${d}d ${pad(h)}h ${pad(m)}m ${pad(s)}s`.trim(); }
    else {
      const set = (u, v) => { const b = el.querySelector(`[data-u="${u}"]`); if (b && b.textContent !== v) { b.textContent = v; b.classList.remove('flip'); void b.offsetWidth; b.classList.add('flip'); } };
      set('d', pad(d)); set('h', pad(h)); set('m', pad(m)); set('s', pad(s));
    }
    setTimeout(tick, 1000);
  };
  tick();
});

// ===== Confetti burst =====
window.burst = () => {
  const colors = ['#ff4d6d', '#ffd166', '#06d6a0', '#4cc9f0', '#c77dff', '#fff'];
  for (let i = 0; i < 120; i++) {
    const p = document.createElement('i'); p.className = 'confetti';
    p.style.cssText = `left:50%;top:40%;background:${colors[i % colors.length]};--x:${(Math.random() - .5) * 120}vw;--y:${(Math.random() - .2) * 100}vh;--r:${Math.random() * 720}deg;animation-delay:${Math.random() * .2}s`;
    document.body.appendChild(p); setTimeout(() => p.remove(), 2200);
  }
};

// ===== Wishlist API =====
const csrf = document.querySelector('meta[name=csrf]')?.content;
async function api(action, product_id = '') {
  try {
    const r = await fetch('api.php', { method: 'POST', headers: { 'X-CSRF': csrf }, body: new URLSearchParams({ action, product_id }) });
    return await r.json();
  } catch (e) { return { error: T('error'), list: [] }; }
}
function toast(msg, type = 'ok') {
  const t = document.createElement('div'); t.className = 'toast ' + type; t.setAttribute('role', 'status'); t.textContent = msg;
  document.body.appendChild(t); setTimeout(() => t.remove(), 3000);
}
function renderDrawer(list) {
  const box = document.getElementById('drawerList'); if (!box) return;
  document.getElementById('wishCount').textContent = list.length;
  box.innerHTML = list.length ? list.map(p => `
    <div class="ditem">${p.img ? `<img class="dphoto" src="${esc(p.img)}" alt="">` : `<span class="dphoto dph"></span>`}<div><b>${esc(p.name)}</b><small>₹${Number(p.price).toLocaleString('en-IN')}</small></div>
    <button class="star ${p.priority === 1 ? 'on' : ''}" data-star="${esc(p.id)}" title="${esc(T('top_wish'))}" aria-label="${esc(T('top_wish'))}">⭐</button>
    <button class="rm" data-rm="${esc(p.id)}" title="${esc(T('remove'))}" aria-label="${esc(T('remove'))}">✕</button></div>`).join('')
    : `<p class="muted center">${esc(T('empty_list'))}</p>`;
}

document.addEventListener('click', async e => {
  const w = e.target.closest('.wish-btn');
  if (w) {
    e.preventDefault(); w.classList.add('pop'); setTimeout(() => w.classList.remove('pop'), 400);
    const res = await api('toggle', w.dataset.id);
    if (res.error) return toast(res.error, 'err');
    document.querySelectorAll(`.wish-btn[data-id="${w.dataset.id}"]`).forEach(b => { b.classList.toggle('on', res.on); b.setAttribute('aria-pressed', res.on); b.textContent = res.on ? '♥' : '♡'; });
    if (res.on) { flyHeart(w); toast(T('added')); } else toast(T('removed'));
    renderDrawer(res.list);
    if (!document.getElementById('store') && !res.on) w.closest('.pcard')?.remove();
    return;
  }
  const s = e.target.closest('[data-star]');
  if (s) { const res = await api('star', s.dataset.star); if (res.error) return toast(res.error, 'err'); renderDrawer(res.list); return; }
  const rm = e.target.closest('[data-rm]');
  if (rm) {
    const res = await api('toggle', rm.dataset.rm);
    if (res.error) return toast(res.error, 'err');
    document.querySelectorAll(`.wish-btn[data-id="${rm.dataset.rm}"]`).forEach(b => { b.classList.remove('on'); b.setAttribute('aria-pressed', 'false'); b.textContent = '♡'; });
    renderDrawer(res.list);
  }
});

function flyHeart(from) {
  const to = document.getElementById('openDrawer'); if (!to) return;
  const a = from.getBoundingClientRect(), b = to.getBoundingClientRect();
  const h = document.createElement('div'); h.className = 'fly'; h.textContent = '♥';
  h.style.left = a.left + 'px'; h.style.top = a.top + 'px'; document.body.appendChild(h);
  requestAnimationFrame(() => { h.style.transform = `translate(${b.left - a.left}px,${b.top - a.top}px) scale(.4)`; h.style.opacity = '.2'; });
  setTimeout(() => { h.remove(); to.classList.add('pop'); setTimeout(() => to.classList.remove('pop'), 400); }, 700);
}

// ===== Store filters =====
(() => {
  const store = document.getElementById('store'); if (!store) return;
  let cat = 'all';
  const search = document.getElementById('search'), sort = document.getElementById('sort');
  const items = [...store.children];
  const apply = () => {
    const q = search.value.trim().toLowerCase(); let shown = 0;
    items.forEach(w => {
      const c = w.firstElementChild, ok = (cat === 'all' || c.dataset.cat === cat) && (!q || c.dataset.name.includes(q) || c.dataset.cat.includes(q));
      w.hidden = !ok; if (ok) shown++;
    });
    const sorted = sort.value ? [...items].sort((a, b) => (a.dataset.price - b.dataset.price) * (sort.value === 'low' ? 1 : -1)) : items;
    sorted.forEach(i => store.appendChild(i));
    document.getElementById('noResults').hidden = shown > 0;
  };
  document.getElementById('chips').addEventListener('click', e => {
    const b = e.target.closest('.chip'); if (!b) return;
    document.querySelectorAll('.chip').forEach(x => x.classList.toggle('active', x === b)); cat = b.dataset.cat; apply();
  });
  search.addEventListener('input', apply); sort.addEventListener('change', apply);
  const drawer = document.getElementById('drawer');
  document.getElementById('openDrawer').onclick = async e => { e.preventDefault(); drawer.classList.add('open'); renderDrawer((await api('list')).list); };
  document.getElementById('closeDrawer').onclick = () => drawer.classList.remove('open');
  // 3D tilt on hover (not when reduced motion is requested)
  const still = matchMedia('(prefers-reduced-motion: reduce)');
  store.addEventListener('pointermove', e => {
    if (still.matches) return;
    const c = e.target.closest('.pcard'); if (!c) return;
    const r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5;
    c.style.transform = `perspective(700px) rotateY(${px * 10}deg) rotateX(${-py * 10}deg) translateY(-4px)`;
  });
  store.addEventListener('pointerout', e => { const c = e.target.closest('.pcard'); if (c && !c.contains(e.relatedTarget)) c.style.transform = ''; });
})();

// Auto-hide server toasts
document.querySelectorAll('.toast').forEach(t => setTimeout(() => t.remove(), 4000));

// ===== Site settings: live brand preview =====
(() => {
  const name = document.getElementById('brand_name'), hl = document.getElementById('brand_highlight');
  if (!name || !hl) return;
  const render = el => {
    const n = name.value.trim(), h = hl.value.trim(), i = h ? n.toLowerCase().indexOf(h.toLowerCase()) : -1;
    el.textContent = '';
    const part = (text, cls) => { if (!text) return; const s = document.createElement('span'); if (cls && text.trim()) s.className = cls; s.textContent = text; el.appendChild(s); };
    if (i < 0) part(n, 'bn-all');
    else { part(n.slice(0, i), 'bn-rest'); part(n.slice(i, i + h.length), 'bn-hl'); part(n.slice(i + h.length), 'bn-rest'); }
  };
  const update = () => ['pv-logo', 'pv-hero'].forEach(id => { const el = document.getElementById(id); if (el) render(el); });
  name.addEventListener('input', update); hl.addEventListener('input', update);
})();
