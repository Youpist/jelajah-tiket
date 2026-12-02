<?php
require_once 'includes/db.php';
wajib_login();

$status = $_GET['status'] ?? 'Semua';
$sql = "SELECT s.*, p.nama AS nama_paket, d.nama AS destinasi, d.foto
  FROM pesanan s
  JOIN paket p ON p.id = s.paket_id
  JOIN destinasi d ON d.id = p.destinasi_id
  WHERE s.user_id = ?";
$par = [$_SESSION['user']['id']];
if (in_array($status, ['Dikonfirmasi', 'Menunggu'])) { $sql .= " AND s.status = ?"; $par[] = $status; }
$st = $pdo->prepare($sql . " ORDER BY s.id DESC");
$st->execute($par);
$tiket = $st->fetchAll();

$judul = 'Tiket Saya';
require 'includes/header.php';
?>
<main class="konten">
  <h2 class="judul-seksi">Tiket Saya</h2>
  <p class="abu">Daftar tiket wisata alam aktif dan status pembayaranmu</p>

  <div class="filter">
    <?php foreach (['Semua', 'Dikonfirmasi', 'Menunggu'] as $f): ?>
      <a class="chip <?= $status === $f ? 'aktif' : '' ?>" href="?status=<?= $f ?>"><?= $f ?></a>
    <?php endforeach; ?>
  </div>

  <?php foreach ($tiket as $t):
    $ok = $t['status'] === 'Dikonfirmasi';
    $aktif = $ok && $t['tanggal_kunjungan'] >= date('Y-m-d');
  ?>
  <div class="tiket-card">
    <div class="thumb" style="background-image:url('<?= BASE ?>img/<?= e($t['foto']) ?>')"></div>
    <div class="tiket-info">
      <span class="badge <?= $ok ? 'ok' : 'tunggu' ?>"><?= e($t['status']) ?></span>
      <h3><?= e($t['destinasi']) ?></h3>
      <p class="abu"><?= tgl_id($t['tanggal_kunjungan']) ?> • <?= $t['jumlah'] ?> Tiket • <?= e($t['nama_paket']) ?></p>
    </div>
    <button class="btn btn-detail"
      data-destinasi="<?= e($t['destinasi']) ?>"
      data-info="<?= e(tgl_id($t['tanggal_kunjungan']) . ' • ' . $t['jumlah'] . ' Tiket • ' . $t['nama_paket']) ?>"
      data-kode="<?= $ok ? e($t['kode_pesanan']) : 'Menunggu konfirmasi admin' ?>"
      data-nama="<?= e($t['nama_pengunjung']) ?>"
      data-status="<?= $aktif ? 'Aktif' : ($ok ? 'Selesai' : 'Menunggu') ?>"
      data-badge="<?= e($t['status']) ?>">Detail Tiket</button>
  </div>
  <?php endforeach; ?>
  <?php if (!$tiket): ?><p class="abu">Belum ada tiket.</p><?php endif; ?>
</main>

<div class="modal" id="modal" hidden>
  <div class="modal-box">
    <span class="badge ok" id="mBadge"></span>
    <h2 id="mNama"></h2>
    <p class="abu" id="mInfo"></p>
    <div class="kode-box"><small>Kode Pemesanan</small><div id="mKode" class="kode"></div></div>
    <div class="info-box">
      <p><span>Nama Pengunjung</span><b id="mPengunjung"></b></p>
      <p><span>Status Tiket</span><b id="mStatus"></b></p>
    </div>
    <button class="btn btn-lebar" id="tutup">Tutup</button>
  </div>
</div>

<script>
const modal = document.getElementById('modal');
document.querySelectorAll('.btn-detail').forEach(b => b.onclick = () => {
  const d = b.dataset;
  mNama.textContent = d.destinasi; mInfo.textContent = d.info; mKode.textContent = d.kode;
  mPengunjung.textContent = d.nama; mStatus.textContent = d.status; mBadge.textContent = d.badge;
  modal.hidden = false;
});
tutup.onclick = () => modal.hidden = true;
modal.onclick = e => { if (e.target === modal) modal.hidden = true; };
</script>
<?php require 'includes/footer.php'; ?>