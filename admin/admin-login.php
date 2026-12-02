<?php
require_once 'includes/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $st = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
  $st->execute([trim($_POST['email'] ?? '')]);
  $u = $st->fetch();
  if ($u && password_verify($_POST['sandi'] ?? '', $u['password'])
         && password_verify($_POST['kode'] ?? '', $u['kode_keamanan'])) {
    $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'role' => 'admin'];
    header('Location: dashboard.php'); exit;
  }
  $error = 'Email, kata sandi, atau kode keamanan salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk Admin - Jelajah Tiket</title>
  <link rel="stylesheet" href="<?= BASE ?>style.css">
  <link rel="stylesheet" href="<?= BASE ?>style-2.css">
</head>
<body class="halaman-admin-login">
  <main>
    <img class="logo" src="<?= BASE ?>img/logo.png" alt="Jelajah Tiket">
    <h1>Masuk ke Dashboard Admin</h1>
    <p class="abu">Masuk menggunakan akun administrator untuk mengelola destinasi, kuota harian, dan validasi pesanan.</p>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

    <form method="post" class="form-auth">
      <label>Email Administrator</label>
      <input type="email" name="email" placeholder="contoh@gmail.com" required>
      <label>Kata Sandi</label>
      <input type="password" name="sandi" placeholder="Masukkan kata sandi" required>
      <label>Kode Keamanan</label>
      <input type="password" name="kode" placeholder="Masukkan kode keamanan" required>
      <button class="btn btn-lebar" type="submit">🛡 Masuk ke Dashboard</button>
    </form>

    <div class="catatan-admin">
      🔒 <b>Akses Terbatas:</b> Halaman ini khusus administrator terdaftar sistem Jelajah Tiket.
      Seluruh aktivitas login tercatat demi keamanan data reservasi.
    </div>
  </main>
</body>
</html>