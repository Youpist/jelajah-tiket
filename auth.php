<?php

require_once 'includes/db.php';
require_once 'recaptcha-config.php';

$tab = ($_GET['tab'] ?? 'masuk') === 'daftar' ? 'daftar' : 'masuk';
$error = '';

if (!empty($_SESSION['auth_error'])) {
    $error = $_SESSION['auth_error'];
    unset($_SESSION['auth_error']);
}

if (isset($_GET['google_error'])) {
    $error = 'Login Google gagal. Silakan coba lagi.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? 'masuk';
    $tab = $aksi === 'daftar' ? 'daftar' : 'masuk';

    $email = trim($_POST['email'] ?? '');
    $sandi = $_POST['sandi'] ?? '';

    // PROSES MASUK
    if ($tab === 'masuk') {

        $captcha = $_POST['g-recaptcha-response'] ?? '';

        if ($captcha === '') {
            $error = 'Silakan centang CAPTCHA terlebih dahulu.';
        } else {

            $verifikasi = file_get_contents(
                'https://www.google.com/recaptcha/api/siteverify',
                false,
                stream_context_create([
                    'http' => [
                        'method' => 'POST',
                        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                        'content' => http_build_query([
                            'secret' => RECAPTCHA_SECRET_KEY,
                            'response' => $captcha
                        ]),
                        'timeout' => 10
                    ]
                ])
            );

            if ($verifikasi === false) {
                $error = 'Gagal menghubungi server CAPTCHA.';
            } else {

                $hasil = json_decode($verifikasi, true);

                if (empty($hasil['success'])) {
                    $kode = !empty($hasil['error-codes']) ? ' (' . implode(', ', $hasil['error-codes']) . ')' : '';
                    $error = 'Verifikasi CAPTCHA gagal' . $kode . '. Silakan coba lagi.';
                }
            }
        }

        if ($error === '') {

            $st = $pdo->prepare(
                "SELECT * FROM users WHERE email = ? AND role = 'user'"
            );

            $st->execute([$email]);
            $u = $st->fetch();

            if ($u && password_verify($sandi, $u['password_hash'])) {

                $_SESSION['user'] = [
                    'id' => $u['id_user'],
                    'nama' => $u['nama'],
                    'role' => $u['role']
                ];

                header('Location: ' . BASE);
                exit;
            }

            $error = 'Email atau kata sandi salah.';
        }

    // PROSES DAFTAR
    } else {

        $nama = trim($_POST['nama'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Nama atau email tidak valid.';

        } elseif ($no_hp === '' || strlen($no_hp) > 15) {

            $error = 'Nomor HP wajib diisi dan maksimal 15 karakter.';

        } elseif (strlen($sandi) < 8) {

            $error = 'Kata sandi minimal 8 karakter.';

        } else {

            $cek = $pdo->prepare(
                "SELECT id_user FROM users WHERE email = ?"
            );

            $cek->execute([$email]);

            if ($cek->fetch()) {

                $error = 'Email sudah terdaftar.';

            } else {

                $insert = $pdo->prepare(
                    "INSERT INTO users (nama, email, no_hp, password_hash, role)
                     VALUES (?, ?, ?, ?, 'user')"
                );

                $insert->execute([
                    $nama,
                    $email,
                    $no_hp,
                    password_hash($sandi, PASSWORD_DEFAULT)
                ]);

                header('Location: ' . BASE . 'auth.php?tab=masuk');
                exit;
            }
        }
    }
}

$judul = $tab === 'masuk' ? 'Masuk' : 'Daftar Akun';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($judul) ?> - Jelajah Tiket</title>

    <link rel="stylesheet" href="<?= BASE ?>style.css">
    <link rel="stylesheet" href="<?= BASE ?>style-2.css">

    <script src="https://www.google.com/recaptcha/api.js" async defer></script>

</head>

<body class="halaman-auth">

    <section class="auth-kiri">

        <a href="<?= BASE ?>">
            <img class="logo" src="<?= BASE ?>img/logo.png" alt="Jelajah Tiket">
        </a>

        <?php if ($tab === 'masuk'): ?>

            <h1>Selamat Datang Kembali</h1>

            <p class="abu">
                Masuk untuk memesan tiket wisata alam yang akan menjadi tujuanmu
            </p>

        <?php else: ?>

            <h1>Buat akun Wisatawan</h1>

            <p class="abu">
                Daftar sekarang untuk memesan tiket curug, camping, dan hiking dengan mudah.
            </p>

        <?php endif; ?>

        <div class="toggle">

            <a class="<?= $tab === 'masuk' ? 'aktif' : '' ?>"
               href="?tab=masuk">
                Masuk
            </a>

            <a class="<?= $tab === 'daftar' ? 'aktif' : '' ?>"
               href="?tab=daftar">
                Daftar Akun
            </a>

        </div>

        <?php if ($error): ?>

            <p class="error"><?= e($error) ?></p>

        <?php endif; ?>

        <form method="post" class="form-auth">

            <input type="hidden" name="aksi" value="<?= e($tab) ?>">

            <?php if ($tab === 'daftar'): ?>

                <label>Nama Lengkap</label>

                <input
                    type="text"
                    name="nama"
                    placeholder="Isi nama lengkap"
                    required
                >

                <label>Nomor HP</label>

                <input
                    type="tel"
                    name="no_hp"
                    placeholder="Contoh: 081234567890"
                    maxlength="15"
                    required
                >

            <?php endif; ?>

            <label>Email</label>

            <input
                type="email"
                name="email"
                placeholder="<?= $tab === 'masuk' ? 'contoh@gmail.com' : 'Isi email aktif' ?>"
                required
            >

            <label>Kata Sandi</label>

            <input
                type="password"
                name="sandi"
                placeholder="<?= $tab === 'masuk' ? 'Masukkan kata sandi' : 'Buat kata sandi minimal 8 karakter' ?>"
                required
            >

            <?php if ($tab === 'masuk'): ?>

                <div style="margin: 18px 0;">
                    <div
                        class="g-recaptcha"
                        data-sitekey="6LdkJD0uAAAAAABjrYsd_5K-LjRYHmiVPBifRllV"
                    ></div>
                </div>

            <?php endif; ?>

            <button class="btn btn-lebar" type="submit">

                <?= $tab === 'masuk' ? 'Masuk' : 'Buat Akun' ?>

            </button>

        </form>

        <p class="pemisah">

            <?= $tab === 'masuk' ? 'atau lanjutkan dengan' : 'atau daftar cepat dengan' ?>

        </p>

        <a class="btn btn-outline btn-lebar" href="<?= BASE ?>google-login/google-start.php" style="display:block;text-align:center;text-decoration:none;">
            <img
                src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg"
                alt="Google"
                width="18"
                height="18"
                style="vertical-align: middle; margin-right: 8px;"
            >
            <?= $tab === 'masuk' ? 'Masuk dengan Google' : 'Daftar dengan Google' ?>
        </a>

    </section>

    <section class="auth-kanan"
        style="background-image:url('<?= BASE ?>img/auth-bg.jpg')">

        <div>

            <h2>Jelajahi keindahan alam dalam satu genggam!</h2>

            <p>
                Pesan tiket curug, camping ground, hingga petualangan alam favoritmu
                tanpa antre secara langsung
            </p>

        </div>

    </section>

</body>
</html>
