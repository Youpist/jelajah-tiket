<?php
require_once '../includes/db.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi'])) {
  $pdo->prepare("UPDATE pesanan SET status = 'Dikonfirmasi' WHERE id = ?")->execute([(int)$_POST['konfirmasi']]);
  header('Location: dashboard.php'); exit;
}

$riwayat = $pdo->query("SELECT s.id, s.kode_pesanan, s.tanggal_kunjungan, s.status,
    d.nama AS destinasi, p.nama AS paket
  FROM pesanan s
  JOIN paket p ON p.id = s.paket_id
  JOIN destinasi d ON d.id = p.destinasi_id
  ORDER BY s.id DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin</title>
  <link rel="stylesheet" href="<?= BASE ?>css/style.css">
</head>
<body class="admin">
  <aside class="sidebar">
    <img class="logo" src="<?= BASE ?>img/logo.png" alt="Jelajah Tiket">
    <a class="aktif" href="dashboard.php">Dashboard</a>
    <h4>Venue</h4>
    <a href="#">Tambah Venue</a><a href="#">Kelola Venue</a><a href="#">Kategori</a>
    <h4>Akun</h4>
    <a href="#">Kelola Akun</a><a href="#">Buat Admin</a>
    <h4>Analitik</h4>
    <a href="#">Analitik</a>
    <a href="<?= BASE ?>logout.php">Keluar</a>
  </aside>

  <main class="admin-isi">
    <h1>Dashboard</h1>
    <div class="admin-kartu">
      <a href="#">+ Tambah Venue</a>
      <a href="#">Kelola Venue</a>
      <a href="#">Analitik</a>
    </div>

    <h2>Riwayat Transaksi</h2>
    <table class="tabel">
      <tr><th>Pesanan</th><th>Destinasi</th><th>Paket</th><th>Tanggal Kunjungan</th><th>Status</th></tr>
      <?php foreach ($riwayat as $r): ?>
      <tr>
        <td><?= e($r['kode_pesanan']) ?></td>
        <td><?= e($r['destinasi']) ?></td>
        <td><?= e($r['paket']) ?></td>
        <td><?= tgl_id($r['tanggal_kunjungan']) ?></td>
        <td>
          <?php if ($r['status'] === 'Menunggu'): ?>
            <form method="post"><button class="btn" name="konfirmasi" value="<?= $r['id'] ?>">Konfirmasi</button></form>
          <?php else: ?><span class="badge ok">Dikonfirmasi</span><?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </main>
</body>
</html>