// ===== Snowfall =====
(() => {
  const c = document.getElementById('snow'); if (!c) return;
  const x = c.getContext('2d'); let W, H, flakes = [];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const size = () => { W = c.width = innerWidth; H = c.height = innerHeight; };
  size(); addEventListener('resize', size);
  const N = reduce ? 0 : Math.min(120, Math.floor(innerWidth / 10));
  for (let i = 0; i < N; i++) flakes.push({ x: Math.random() * W, y: Math.random() * H, r: Math.random() * 2.5 + .5, s: Math.random() * .8 + .3, d: Math.random() * 2 });
  (function loop(t) {
    x.clearRect(0, 0, W, H); x.fillStyle = 'rgba(255,255,255,.8)';
    for (const f of flakes) {
      f.y += f.s; f.x += Math.sin(t / 1500 + f.d) * .4;
      if (f.y > H) { f.y = -5; f.x = Math.random() * W; }
      x.beginPath(); x.arc(f.x, f.y, f.r, 0, 7); x.fill();
    }
    requestAnimationFrame(loop);
  })(0);
})();

// ===== Countdowns (data-countdown = epoch ms) =====
document.querySelectorAll('[data-countdown]').forEach(el => {
  const target = Number(el.dataset.countdown);
  if (!target) { el.innerHTML = '<div class="cd-done">Date not set yet</div>'; return; }
  const pad = n => String(n).padStart(2, '0');
  const tick = () => {
    let ms = target - Date.now();
    if (ms <= 0) {
      if (el.dataset.reload && !sessionStorage.getItem('cdReloaded' + target)) { sessionStorage.setItem('cdReloaded' + target, '1'); location.reload(); return; }
      el.innerHTML = `<div class="cd-done">${el.dataset.done || '🎉 Time\'s up!'}</div>`; return;
    }
    const d = Math.floor(ms / 864e5), h = Math.floor(ms / 36e5) % 24, m = Math.floor(ms / 6e4) % 60, s = Math.floor(ms / 1e3) % 60;
    if (el.classList.contains('mini-count')) { el.textContent = `🎁 Gift day in ${d}d ${pad(h)}h ${pad(m)}m ${pad(s)}s`; }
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
  const r = await fetch('api.php', { method: 'POST', headers: { 'X-CSRF': csrf }, body: new URLSearchParams({ action, product_id }) });
  return r.json();
}
function toast(msg, type = 'ok') {
  const t = document.createElement('div'); t.className = 'toast ' + type; t.textContent = msg;
  document.body.appendChild(t); setTimeout(() => t.remove(), 3000);
}
function renderDrawer(list) {
  const box = document.getElementById('drawerList'); if (!box) return;
  document.getElementById('wishCount').textContent = list.length;
  box.innerHTML = list.length ? list.map(p => `
    <div class="ditem">${p.img ? `<img class="dphoto" src="${p.img}" alt="">` : `<span class="dphoto dph"></span>`}<div><b>${p.name}</b><small>₹${p.price.toLocaleString('en-IN')}</small></div>
    <button class="star ${p.priority === 1 ? 'on' : ''}" data-star="${p.id}" title="Top wish">⭐</button>
    <button class="rm" data-rm="${p.id}" title="Remove">✕</button></div>`).join('')
    : '<p class="muted center">Nothing yet — tap ♡ on a product!</p>';
}

document.addEventListener('click', async e => {
  const w = e.target.closest('.wish-btn');
  if (w) {
    e.preventDefault(); w.classList.add('pop'); setTimeout(() => w.classList.remove('pop'), 400);
    const res = await api('toggle', w.dataset.id);
    if (res.error) return toast(res.error, 'err');
    document.querySelectorAll(`.wish-btn[data-id="${w.dataset.id}"]`).forEach(b => { b.classList.toggle('on', res.on); b.textContent = res.on ? '♥' : '♡'; });
    if (res.on) { flyHeart(w); toast('Added to wishlist 💝'); } else toast('Removed from wishlist');
    renderDrawer(res.list);
    if (!document.getElementById('store') && !res.on) w.closest('.pcard')?.remove();
    return;
  }
  const s = e.target.closest('[data-star]');
  if (s) { renderDrawer((await api('star', s.dataset.star)).list); return; }
  const rm = e.target.closest('[data-rm]');
  if (rm) {
    const res = await api('toggle', rm.dataset.rm);
    document.querySelectorAll(`.wish-btn[data-id="${rm.dataset.rm}"]`).forEach(b => { b.classList.remove('on'); b.textContent = '♡'; });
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
  // 3D tilt on hover
  store.addEventListener('pointermove', e => {
    const c = e.target.closest('.pcard'); if (!c) return;
    const r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5;
    c.style.transform = `perspective(700px) rotateY(${px * 10}deg) rotateX(${-py * 10}deg) translateY(-4px)`;
  });
  store.addEventListener('pointerout', e => { const c = e.target.closest('.pcard'); if (c && !c.contains(e.relatedTarget)) c.style.transform = ''; });
})();

// Auto-hide server toasts
document.querySelectorAll('.toast').forEach(t => setTimeout(() => t.remove(), 4000));
