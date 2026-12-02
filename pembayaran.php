<?php
require_once 'includes/db.php';
wajib_login();
$uid = $_SESSION['user']['id'];

$ids = array_map('intval', (array)($_REQUEST['ids'] ?? []));
if (!$ids) { header('Location: ' . BASE . 'keranjang.php'); exit; }

$in = implode(',', array_fill(0, count($ids), '?'));
$st = $pdo->prepare("SELECT k.*, p.nama AS nama_paket, p.harga, d.nama AS destinasi
  FROM keranjang k
  JOIN paket p ON p.id = k.paket_id
  JOIN destinasi d ON d.id = p.destinasi_id
  WHERE k.user_id = ? AND k.id IN ($in)");
$st->execute(array_merge([$uid], $ids));
$items = $st->fetchAll();
if (!$items) { header('Location: ' . BASE . 'keranjang.php'); exit; }

$total = 0; $jml = 0;
foreach ($items as $it) { $total += $it['harga'] * $it['jumlah']; $jml += $it['jumlah']; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim($_POST['nama'] ?? '');
  $telp = trim($_POST['telp'] ?? '');
  if ($nama !== '' && preg_match('/^[0-9]{8,15}$/', $telp)) {
    $ins = $pdo->prepare("INSERT INTO pesanan
      (user_id, paket_id, tanggal_kunjungan, jumlah, total, nama_pengunjung, no_telp, kode_pesanan, status)
      VALUES (?,?,?,?,?,?,?,?, 'Menunggu')");
    foreach ($items as $it) {
      $h = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
      $kode = implode(' - ', str_split($h, 3));
      $ins->execute([$uid, $it['paket_id'], $it['tanggal_kunjungan'], $it['jumlah'],
                     $it['harga'] * $it['jumlah'], $nama, $telp, $kode]);
    }
    $pdo->prepare("DELETE FROM keranjang WHERE user_id = ? AND id IN ($in)")->execute(array_merge([$uid], $ids));
    header('Location: ' . BASE . 'tiket-saya.php'); exit;
  }
  $error = 'Isi nama lengkap dan nomor telepon (angka saja) dengan benar.';
}

$judul = 'Pembayaran';
require 'includes/header.php';
$first = $items[0];
?>
<main class="konten bayar">
  <form method="post" class="bayar-kiri">
    <h2>Detail Pengunjung</h2>
    <p class="abu">Isi data pengunjung</p>
    <?php if (!empty($error)): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

    <?php foreach ($ids as $i): ?><input type="hidden" name="ids[]" value="<?= $i ?>"><?php endforeach; ?>

    <div class="kartu-form">
      <h3>Tiket (<?= $jml ?> pax)</h3>
      <input type="text" name="nama" placeholder="Nama Lengkap" required value="<?= e($_POST['nama'] ?? '') ?>">
      <input type="tel" name="telp" placeholder="+62 Nomor Telepon" required value="<?= e($_POST['telp'] ?? '') ?>">
    </div>

    <div class="kartu-form total-bar">
      <div><small class="abu">Total Pembayaran</small><div class="harga"><?= rp($total) ?></div></div>
      <button class="btn" type="submit">Bayar</button>
    </div>
  </form>

  <aside class="ringkasan">
    <h3><?= e($first['destinasi']) ?><?= count($items) > 1 ? ' + ' . (count($items) - 1) . ' lainnya' : '' ?></h3>
    <hr>
    <p><strong>Tiket</strong></p>
    <p class="abu"><?= count($items) ?> tiket · <?= $jml ?> pax</p>
    <p><strong>Tanggal Kunjungan</strong></p>
    <p class="abu"><?= tgl_id($first['tanggal_kunjungan']) ?></p>
    <hr>
    <ul class="catatan">
      <li>🚫 Tidak dapat refund</li>
      <li>✉️ Dikonfirmasi admin setelah pembayaran</li>
      <li>⏳ Berlaku pada tanggal terpilih</li>
    </ul>
    <hr>
    <p class="total-baris"><span>Total</span><span class="harga"><?= rp($total) ?></span></p>
  </aside>
</main>
<?php require 'includes/footer.php'; ?>