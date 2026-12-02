<?php
require_once 'includes/db.php';
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM destinasi WHERE id = ?");
$st->execute([$id]);
$d = $st->fetch();
if (!$d) exit('Destinasi tidak ditemukan');

$st = $pdo->prepare("SELECT * FROM paket WHERE destinasi_id = ? ORDER BY FIELD(tipe,'weekday','weekend')");
$st->execute([$id]);
$paket = $st->fetchAll();

// tanggal terdekat untuk tiap hari (Sen..Min)
$en = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
$id_hari = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];

$judul = 'Paket - ' . $d['nama'];
require 'includes/header.php';
?>
<main class="konten">
  <h2 class="judul-seksi">Paket</h2>
  <div class="paket-wadah">
    <div class="paket-judul"><?= e($d['nama']) ?></div>

    <?php foreach ($paket as $i => $p): ?>
    <form class="paket <?= $i === 0 ? 'buka' : '' ?>" method="post" action="<?= BASE ?>aksi/keranjang.php"
          data-harga="<?= $p['harga'] ?>">
      <input type="hidden" name="paket_id" value="<?= $p['id'] ?>">
      <input type="hidden" name="tanggal" class="in-tanggal">
      <input type="hidden" name="jumlah" class="in-jumlah" value="1">

      <div class="paket-head">
        <div>
          <h3><?= e($p['nama']) ?></h3>
          <a href="#" class="link-detail">Detail</a>
        </div>
        <span class="panah">⌃</span>
      </div>
      <p class="detail-teks" hidden><?= nl2br(e($p['detail'])) ?></p>

      <div class="ringkas">
        <span class="harga"><?= rp($p['harga']) ?></span>
        <button type="button" class="btn btn-pilih">Pilih</button>
      </div>

      <div class="paket-body">
        <h4>Tanggal Kunjungan</h4>
        <div class="hari-wadah">
          <?php foreach ($en as $n => $nama_en):
            $tgl = date('Y-m-d', strtotime("next $nama_en"));
            $weekend = $n >= 5;
            $cocok = ($p['tipe'] === 'weekend') === $weekend;
          ?>
            <button type="button" class="hari" data-tgl="<?= $tgl ?>" <?= $cocok ? '' : 'disabled' ?>>
              <?= $id_hari[$n] ?>
            </button>
          <?php endforeach; ?>
        </div>

        <h4>Jumlah Tiket</h4>
        <div class="baris-pax">
          <span class="harga-kecil"><?= rp($p['harga']) ?>/Pax</span>
          <div class="qty">
            <button type="button" class="min">-</button>
            <span class="angka">1</span>
            <button type="button" class="plus">+</button>
          </div>
        </div>

        <div class="baris-total">
          <div>
            <small class="abu">Total (<span class="n-pax">1</span> pax)</small>
            <div class="harga total"><?= rp($p['harga']) ?></div>
          </div>
          <div class="aksi">
            <button type="submit" name="aksi" value="tambah" class="ikon-keranjang" title="Masukkan keranjang">🛒</button>
            <button type="submit" name="aksi" value="pesan" class="btn">Pesan</button>
          </div>
        </div>
      </div>
    </form>
    <?php endforeach; ?>
  </div>
</main>

<script>
const rp = n => 'Rp ' + n.toLocaleString('id-ID');
const semua = document.querySelectorAll('.paket');

semua.forEach(f => {
  const harga = +f.dataset.harga;
  let jml = 1;

  // buka/tutup accordion
  const buka = () => { semua.forEach(x => x.classList.remove('buka')); f.classList.add('buka'); };
  f.querySelector('.paket-head').addEventListener('click', e => {
    if (e.target.classList.contains('link-detail')) return;
    f.classList.contains('buka') ? f.classList.remove('buka') : buka();
  });
  f.querySelector('.btn-pilih').addEventListener('click', buka);

  // detail paket
  f.querySelector('.link-detail').addEventListener('click', e => {
    e.preventDefault();
    const t = f.querySelector('.detail-teks');
    t.hidden = !t.hidden;
  });

  // pilih hari
  f.querySelectorAll('.hari').forEach(b => b.addEventListener('click', () => {
    f.querySelectorAll('.hari').forEach(x => x.classList.remove('aktif'));
    b.classList.add('aktif');
    f.querySelector('.in-tanggal').value = b.dataset.tgl;
  }));

  // jumlah & total
  const update = () => {
    f.querySelector('.angka').textContent = jml;
    f.querySelector('.n-pax').textContent = jml;
    f.querySelector('.in-jumlah').value = jml;
    f.querySelector('.total').textContent = rp(harga * jml);
  };
  f.querySelector('.min').addEventListener('click', () => { if (jml > 1) { jml--; update(); } });
  f.querySelector('.plus').addEventListener('click', () => { jml++; update(); });

  f.addEventListener('submit', e => {
    if (!f.querySelector('.in-tanggal').value) { e.preventDefault(); alert('Pilih tanggal kunjungan dulu.'); }
  });
});
</script>
<?php require 'includes/footer.php'; ?>