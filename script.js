// ====== Util ======
const app = document.getElementById('app');
const rp = x => 'Rp ' + Number(x).toLocaleString('id-ID');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const grad = id => {
  const p = [['#2e7d6b','#7fc8b2'],['#1b3a2c','#5f8f5a'],['#3b6ea5','#9ac7e8'],['#7a3b2e','#e0a07a'],['#2f7a4f','#a6dcb0'],['#5a4a8a','#d4a5c9']][(id - 1) % 6];
  return `linear-gradient(135deg,${p[0]},${p[1]})`;
};
const bg = v => v.foto ? `url('${esc(v.foto)}')` : grad(v.id_venue);

async function api(path, opt) {
  const res = await fetch('api/' + path, opt);
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Terjadi kesalahan');
  return data;
}

// ====== State ======
let filt = { c: '', q: '' };
let order = { venue: null, qty: 1, tgl: '' };

// ====== Halaman ======
async function home() {
  app.innerHTML = '<div class="empty">Memuat…</div>';
  const all = await api('venues.php');
  const list = all.filter(v => (!filt.c || v.nama_kategori === filt.c) && v.nama_venue.toLowerCase().includes(filt.q));
  const cats = ['', 'Curug', 'Camping', 'Hiking'].map(c =>
    `<button class="chip ${filt.c === c ? 'on' : ''}" data-cat="${c}">${c || 'Semua'}</button>`).join('');
  app.innerHTML = `
    <div class="hero"><h1>Pesan tiket wisata alam, tanpa antre.</h1>
      <p>Temukan curug, camping ground, dan jalur hiking terbaik di Jawa Barat.</p></div>
    <div class="chips">${cats}</div>
    <h2>Wisata yang mungkin kamu suka</h2>
    ${list.length ? `<div class="grid">${list.map(v => `
      <div class="card" onclick="location.hash='venue/${v.id_venue}'">
        <div class="img" style="background-image:${bg(v)}"><span class="tag">${esc(v.nama_kategori)}</span></div>
        <div class="cb"><b>${esc(v.nama_venue)}</b><small>${esc(v.lokasi)}</small>
          <div class="price">${rp(v.harga_mulai)}</div></div></div>`).join('')}</div>`
      : '<div class="empty">Destinasi tidak ditemukan.</div>'}`;
  app.querySelectorAll('[data-cat]').forEach(b => b.onclick = () => { filt.c = b.dataset.cat; home(); });
}

async function venue(id) {
  const v = await api('venues.php?id=' + id);
  order.venue = v;
  const min = Math.min(...v.tickets.map(t => +t.harga));
  app.innerHTML = `
    <div class="hero-img" style="background-image:${bg(v)}"></div>
    <div class="two"><div>
      <h1 style="margin:0">${esc(v.nama_venue)}</h1>
      <p style="color:var(--mu)">📍 ${esc(v.lokasi)} · ${esc(v.nama_kategori)}</p>
      <h2>Deskripsi</h2><p>${esc(v.deskripsi)}</p>
      <h2>Fasilitas</h2><div class="chips">${v.fasilitas.split(',').map(f => `<span class="chip">${esc(f.trim())}</span>`).join('')}</div>
    </div>
    <div class="box"><small>Mulai dari</small><div class="price" style="font-size:22px">${rp(min)}</div><br>
      <a class="btn" style="display:block;text-align:center" href="#paket">Pilih Paket</a></div></div>`;
}

function paket() {
  const v = order.venue; if (!v) return location.hash = 'home';
  const today = new Date().toISOString().slice(0, 10);
  app.innerHTML = `
    <h1>Paket</h1>
    <div class="box"><b>${esc(v.nama_venue)}</b>
      <label>Tanggal Kunjungan</label><input type="date" id="tgl" min="${today}" value="${order.tgl}">
      <label>Jumlah Tiket</label>
      <div class="qty"><button id="min">−</button><b id="qty">${order.qty}</b><button id="plus">+</button><span>/Pax</span></div>
      <p id="info" style="color:var(--mu)"></p>
      <div class="row"><div><small>Total</small><div class="price" id="total" style="font-size:22px">-</div></div>
        <button class="btn" id="lanjut">Pesan</button></div>
    </div>`;
  const hitung = () => {
    order.tgl = document.getElementById('tgl').value;
    document.getElementById('qty').textContent = order.qty;
    if (!order.tgl) { order.tiket = null; document.getElementById('total').textContent = '-'; document.getElementById('info').textContent = 'Pilih tanggal dulu.'; return; }
    const hari = new Date(order.tgl + 'T00:00:00').getDay();
    const tipe = (hari === 0 || hari === 6) ? 'weekend' : 'weekday';
    order.tiket = v.tickets.find(t => t.tipe_hari === tipe);
    document.getElementById('info').textContent = 'Tarif ' + tipe + ' (' + rp(order.tiket.harga) + '/pax)';
    document.getElementById('total').textContent = rp(order.tiket.harga * order.qty);
  };
  document.getElementById('tgl').onchange = hitung;
  document.getElementById('min').onclick = () => { order.qty = Math.max(1, order.qty - 1); hitung(); };
  document.getElementById('plus').onclick = () => { order.qty = Math.min(10, order.qty + 1); hitung(); };
  document.getElementById('lanjut').onclick = () => order.tiket ? location.hash = 'bayar' : alert('Pilih tanggal kunjungan dulu.');
  hitung();
}

function bayar() {
  if (!order.tiket) return location.hash = 'home';
  const total = order.tiket.harga * order.qty;
  app.innerHTML = `
    <h1>Detail Pengunjung</h1>
    <div class="two"><div class="box">
      <b>Tiket (${order.qty} pax)</b>
      <label>Nama Lengkap</label><input id="nm" placeholder="Nama lengkap">
      <label>Email</label><input id="em" type="email" placeholder="nama@email.com">
      <label>Nomor Telepon</label><input id="hp" placeholder="0812…">
      <div class="err" id="err"></div><br>
      <div class="row"><div><small>Total Pembayaran</small><div class="price" style="font-size:22px">${rp(total)}</div></div>
        <button class="btn" id="kirim">Lanjut ke pembayaran</button></div>
    </div>
    <div class="box"><b>${esc(order.venue.nama_venue)}</b>
      <table><tr><td>Tiket</td><td>${order.qty}</td></tr><tr><td>Tanggal</td><td>${esc(order.tgl)}</td></tr>
      <tr><td>Paket</td><td>${esc(order.tiket.tipe_hari)}</td></tr></table></div></div>`;
  document.getElementById('kirim').onclick = async e => {
    const btn = e.target; btn.disabled = true;
    try {
      const r = await api('order.php', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_paket: order.tiket.id_paket, tgl_kunjungan: order.tgl, jumlah_tiket: order.qty,
          nama: nm.value, email: em.value, no_hp: hp.value }) });
      app.innerHTML = `<div class="box" style="text-align:center;padding:40px"><div style="font-size:50px">✅</div>
        <h2>Pesanan dibuat!</h2><p>Kode pesanan: <b>${esc(r.kode_pesanan)}</b></p>
        <p>Total ${rp(r.total_harga)} · ${esc(r.status)}</p><a class="btn" href="#riwayat">Lihat Riwayat</a></div>`;
    } catch (err) { document.getElementById('err').textContent = err.message; btn.disabled = false; }
  };
}

async function tabel(admin) {
  const rows = await api('orders.php');
  const t = `<div class="box overflow"><table><tr><th>Kode</th><th>Destinasi</th><th>Kunjungan</th><th>Tiket</th><th>Total</th><th>Status</th></tr>
    ${rows.map(o => `<tr><td>${esc(o.kode_pesanan)}</td><td>${esc(o.nama_venue)}</td><td>${esc(o.tgl_kunjungan)}</td>
      <td>${o.jumlah_tiket}</td><td>${rp(o.total_harga)}</td><td class="${o.status === 'Dikonfirmasi' ? 'ok' : ''}">${esc(o.status)}</td></tr>`).join('')
      || '<tr><td colspan="6" class="empty">Belum ada transaksi</td></tr>'}</table></div>`;
  if (!admin) return app.innerHTML = '<h1>Riwayat Transaksi</h1>' + t;
  const nilai = rows.reduce((a, o) => a + +o.total_harga, 0);
  app.innerHTML = `<h1>Dashboard Admin</h1><div class="stat">
    <div class="box"><b>${rows.length}</b><br>Pesanan</div><div class="box"><b>${rp(nilai)}</b><br>Total nilai</div>
    <div class="box"><b>${rows.filter(o => o.status.startsWith('Menunggu')).length}</b><br>Perlu diproses</div></div>
    <h2>Riwayat Transaksi</h2>${t}`;
}

// ====== Router ======
async function route() {
  const [p, id] = (location.hash.slice(1) || 'home').split('/');
  window.scrollTo(0, 0);
  try {
    if (p === 'venue') await venue(id);
    else if (p === 'paket') paket();
    else if (p === 'bayar') bayar();
    else if (p === 'riwayat') await tabel(false);
    else if (p === 'admin') await tabel(true);
    else await home();
  } catch (e) { app.innerHTML = `<div class="box err">${esc(e.message)}. Pastikan Apache & MySQL menyala dan database sudah di-import.</div>`; }
}
document.getElementById('q').oninput = e => { filt.q = e.target.value.toLowerCase(); location.hash === '#home' || !location.hash ? route() : location.hash = 'home'; };
document.querySelectorAll('[data-c]').forEach(a => a.onclick = () => filt.c = a.dataset.c);
window.addEventListener('hashchange', route);
route();