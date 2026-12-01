/* Lunar & Lumy effects: stardust, moon, tilt */
try { if (!window.__llFx) { window.__llFx = true;
(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const mouse = {x: -999, y: -999};
  addEventListener('pointermove', e => { mouse.x = e.clientX; mouse.y = e.clientY; });

  /* stardust that glows near the cursor */
  const cv = document.getElementById('dust'), ctx = cv.getContext('2d');
  let W, H, stars = [];
  const size = () => { W = cv.width = innerWidth; H = cv.height = innerHeight;
    stars = Array.from({length: Math.min(130, W / 9)}, () => ({x: Math.random() * W, y: Math.random() * H,
      r: Math.random() * 1.4 + .3, v: Math.random() * .25 + .05, t: Math.random() * 6})); };
  size(); addEventListener('resize', size);
  (function loop() {
    ctx.clearRect(0, 0, W, H);
    const g = ctx.createRadialGradient(mouse.x, mouse.y, 0, mouse.x, mouse.y, 280);
    g.addColorStop(0, 'rgba(201,166,107,.14)'); g.addColorStop(1, 'transparent');
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    for (const s of stars) {
      if (!reduce) { s.y -= s.v; s.t += .02; if (s.y < -5) { s.y = H + 5; s.x = Math.random() * W; } }
      const d = Math.hypot(s.x - mouse.x, s.y - mouse.y), near = Math.max(0, 1 - d / 200);
      ctx.globalAlpha = .4 + .3 * Math.sin(s.t) + near * .7;
      ctx.fillStyle = '#f1dcae'; ctx.beginPath(); ctx.arc(s.x, s.y, s.r + near * 2.2, 0, 7); ctx.fill();
    }
    requestAnimationFrame(loop);
  })();

  /* headline words rise in once */
  const h1 = document.querySelector('.hero.luxe h1');
  if (h1) h1.innerHTML = h1.textContent.trim().split(' ').map((w, i) =>
    `<span class="w" style="animation-delay:${.15 + i * .18}s">${w}</span>`).join(' ');

  /* scrolling fills the moon, crescent to full */
  const moon = document.getElementById('moon');
  if (moon) {
    const fill = () => { const p = Math.min(1, scrollY / (innerHeight * .8));
      moon.style.setProperty('--shade', (.62 + .43 * p).toFixed(3)); };
    addEventListener('scroll', fill, {passive: true}); fill();
  }

  /* cards tilt toward the cursor and catch a glint */
  document.querySelectorAll('.product-card').forEach(c => {
    c.addEventListener('pointermove', e => {
      const r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.setProperty('--gx', x * 100 + '%'); c.style.setProperty('--gy', y * 100 + '%');
      if (!reduce) c.style.transform = `perspective(800px) rotateY(${(x - .5) * 10}deg) rotateX(${(.5 - y) * 10}deg) translateZ(6px)`;
    });
    c.addEventListener('pointerleave', () => c.style.transform = '');
  });
})();
} } catch (err) { console.error('Effects failed:', err); }

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const money = n => '৳' + Number(n).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

/* toast */
let toastTimer;
function toast(msg) {
  const t = $('#toast'); t.textContent = msg; t.classList.add('show');
  clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove('show'), 2200);
}

/* cart (kept in localStorage until checkout) */
let cart = [];
try { cart = JSON.parse(localStorage.getItem('ll_cart')) || []; } catch (e) {}
const save = () => { localStorage.setItem('ll_cart', JSON.stringify(cart)); renderCart(); };

function addToCart(p) {
  const hit = cart.find(i => i.id === p.id);
  if (hit) { if (hit.qty >= p.stock) return toast('That is all we have in stock.'); hit.qty++; }
  else cart.push({...p, qty: 1});
  save(); toast(p.name + ' added to cart');
  const b = $('#cartCount'); b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
}

function renderCart() {
  const box = $('#cartItems');
  $('#cartCount').textContent = cart.reduce((n, i) => n + i.qty, 0);
  $('#cartTotal').textContent = money(cart.reduce((n, i) => n + i.qty * i.price, 0));
  if (!cart.length) { box.innerHTML = '<p class="muted-note">Your cart is empty. Add a piece you love.</p>'; return; }
  box.innerHTML = cart.map(i => `
    <div class="line" data-id="${i.id}">
      <div><strong>${i.name.replace(/</g, '&lt;')}</strong><small>${money(i.price)}</small></div>
      <div class="qty"><button data-act="dec" aria-label="Decrease">−</button><span>${i.qty}</span><button data-act="inc" aria-label="Increase">+</button></div>
      <button class="rm" data-act="rm" aria-label="Remove">✕</button>
    </div>`).join('');
}

const openCart = o => { $('#drawer').classList.toggle('open', o); $('#scrim').classList.toggle('open', o); };
$('#cartOpen').onclick = () => openCart(true);
$('#cartClose').onclick = $('#scrim').onclick = () => openCart(false);
document.addEventListener('keydown', e => { if (e.key === 'Escape') openCart(false); });

$('#cartItems').addEventListener('click', e => {
  const act = e.target.dataset.act; if (!act) return;
  const id = e.target.closest('.line').dataset.id, it = cart.find(i => i.id === id);
  if (act === 'inc') { if (it.qty < it.stock) it.qty++; else toast('That is all we have in stock.'); }
  if (act === 'dec') it.qty--;
  if (act === 'rm' || it.qty <= 0) cart = cart.filter(i => i.id !== id);
  save();
});

/* shop: search, category filter, sort, quick view */
const grid = $('#grid');
if (grid) {
  const cards = $$('.product-card', grid);
  const state = {q: '', cat: 'all', sort: 'default'};
  const info = c => ({id: c.dataset.id, name: c.dataset.name, price: +c.dataset.price, stock: +c.dataset.stock});

  function apply() {
    const q = state.q.toLowerCase();
    let shown = cards.filter(c => {
      const text = (c.dataset.name + ' ' + c.dataset.desc).toLowerCase();
      return (state.cat === 'all' || c.dataset.cat === state.cat) && text.includes(q);
    });
    const by = {default: c => +c.dataset.order, low: c => +c.dataset.price, high: c => -c.dataset.price};
    shown.sort(state.sort === 'az' ? (a, b) => a.dataset.name.localeCompare(b.dataset.name)
      : (a, b) => by[state.sort](a) - by[state.sort](b));
    cards.forEach(c => c.hidden = !shown.includes(c));
    shown.forEach(c => grid.appendChild(c));
    $('#empty').hidden = shown.length > 0;
    $('#resultCount').textContent = shown.length + (shown.length === 1 ? ' piece' : ' pieces');
  }

  $('#search').oninput = e => { state.q = e.target.value; apply(); };
  $('#sort').onchange = e => { state.sort = e.target.value; apply(); };
  $('#chips').onclick = e => {
    if (!e.target.dataset.cat) return;
    $$('.chip').forEach(c => c.classList.toggle('active', c === e.target));
    state.cat = e.target.dataset.cat; apply();
  };
  $('#reset').onclick = () => {
    state.q = ''; state.cat = 'all'; state.sort = 'default';
    $('#search').value = ''; $('#sort').value = 'default';
    $$('.chip').forEach(c => c.classList.toggle('active', c.dataset.cat === 'all')); apply();
  };

  grid.addEventListener('click', e => {
    const card = e.target.closest('.product-card'); if (!card) return;
    if (e.target.classList.contains('add')) addToCart(info(card));
    if (e.target.classList.contains('view')) {
      const q = $('#quick'), p = info(card);
      q.innerHTML = `<p class="product-category">${card.dataset.cat}</p>
        <h3>${p.name}</h3><p class="product-description">${card.dataset.desc || 'A little piece of magic.'}</p>
        <p class="price big">${money(p.price)}</p>
        <p class="muted-note">${p.stock > 0 ? p.stock + ' in stock' : 'Sold out'}</p>
        <div class="quick-actions"><button class="add-button" id="qClose">Close</button>
        <button class="primary-button" id="qAdd" ${p.stock <= 0 ? 'disabled' : ''}>Add to cart</button></div>`;
      q.showModal();
      $('#qClose').onclick = () => q.close();
      $('#qAdd').onclick = () => { addToCart(p); q.close(); };
    }
  });
  $('#quick').addEventListener('click', e => { if (e.target === e.currentTarget) e.currentTarget.close(); });
  apply();
}
renderCart();