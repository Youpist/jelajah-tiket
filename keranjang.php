<?php
require_once 'includes/db.php';
wajib_login();

$st = $pdo->prepare("SELECT k.*, p.nama AS nama_paket, p.harga, d.nama AS destinasi
  FROM keranjang k
  JOIN paket p ON p.id = k.paket_id
  JOIN destinasi d ON d.id = p.destinasi_id
  WHERE k.user_id = ? ORDER BY k.id DESC");
$st->execute([$_SESSION['user']['id']]);
$items = $st->fetchAll();

$judul = 'Keranjang Tiket';
require 'includes/header.php';
?>
<main class="konten">
  <h2 class="judul-seksi">Keranjang Tiket</h2>

  <form id="formBayar" action="<?= BASE ?>pembayaran.php" method="get"></form>

  <?php foreach ($items as $it): ?>
  <div class="item-keranjang" data-id="<?= $it['id'] ?>" data-harga="<?= $it['harga'] ?>">
    <input type="checkbox" name="ids[]" value="<?= $it['id'] ?>" form="formBayar" class="cek" checked>
    <div class="info">
      <h3><?= e($it['destinasi']) ?></h3>
      <p class="abu"><span class="n-tiket"><?= $it['jumlah'] ?></span> Tiket • <?= e($it['nama_paket']) ?></p>
      <input type="date" class="tgl" value="<?= e($it['tanggal_kunjungan']) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
    </div>
    <div class="qty">
      <button type="button" class="min">-</button>
      <span class="angka"><?= $it['jumlah'] ?></span>
      <button type="button" class="plus">+</button>
    </div>
    <div class="harga sub"><?= rp($it['harga'] * $it['jumlah']) ?></div>
    <button type="button" class="hapus" title="Hapus">🗑</button>
  </div>
  <?php endforeach; ?>
  <?php if (!$items): ?><p class="abu">Keranjang masih kosong.</p><?php endif; ?>

  <div class="bar-bawah">
    <div><small class="abu">Jumlah Tiket:</small><div class="harga" id="totJml">0</div></div>
    <div class="kanan">
      <div><small class="abu">Total Pembayaran</small><div class="harga" id="totHarga">Rp 0</div></div>
      <button class="btn" type="submit" form="formBayar">Lanjut ke pembayaran</button>
    </div>
  </div>
</main>

<script>
const rp = n => 'Rp ' + n.toLocaleString('id-ID');

function hitung() {
  let jml = 0, total = 0;
  document.querySelectorAll('.item-keranjang').forEach(it => {
    if (!it.querySelector('.cek').checked) return;
    const q = +it.querySelector('.angka').textContent;
    jml += q; total += q * +it.dataset.harga;
  });
  document.getElementById('totJml').textContent = jml;
  document.getElementById('totHarga').textContent = rp(total);
}

function simpan(it, aksi) {
  const fd = new FormData();
  fd.append('aksi', aksi);
  fd.append('id', it.dataset.id);
  fd.append('jumlah', it.querySelector('.angka').textContent);
  fd.append('tanggal', it.querySelector('.tgl').value);
  return fetch('<?= BASE ?>aksi/keranjang.php', { method: 'POST', body: fd });
}

document.querySelectorAll('.item-keranjang').forEach(it => {
  const angka = it.querySelector('.angka');
  const set = n => {
    angka.textContent = n;
    it.querySelector('.n-tiket').textContent = n;
    it.querySelector('.sub').textContent = rp(n * +it.dataset.harga);
    simpan(it, 'update'); hitung();
  };
  it.querySelector('.min').onclick = () => { if (+angka.textContent > 1) set(+angka.textContent - 1); };
  it.querySelector('.plus').onclick = () => set(+angka.textContent + 1);
  it.querySelector('.tgl').onchange = () => simpan(it, 'update');
  it.querySelector('.cek').onchange = hitung;
  it.querySelector('.hapus').onclick = async () => {
    if (!confirm('Hapus tiket dari keranjang?')) return;
    await simpan(it, 'hapus'); it.remove(); hitung();
  };
});
hitung();
</script>
<?php require 'includes/footer.php'; ?>