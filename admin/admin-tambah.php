
<?php
require_once '../includes/db.php';

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$namaAdmin = $_SESSION['user']['nama'];

$pesan = '';
$jenis_pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $sandi = $_POST['sandi'] ?? '';

    if ($nama === '' || $email === '' || $no_hp === '' || $sandi === '') {
        $pesan = 'Semua kolom wajib diisi.';
        $jenis_pesan = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $jenis_pesan = 'error';
    } elseif (strlen($sandi) < 8) {
        $pesan = 'Password minimal 8 karakter.';
        $jenis_pesan = 'error';
    } else {
        $cek = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
        $cek->execute([$email]);

        if ($cek->fetch()) {
            $pesan = 'Email sudah terdaftar.';
            $jenis_pesan = 'error';
        } else {
            $hash = password_hash($sandi, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (nama, email, no_hp, password_hash, role)
                VALUES (?, ?, ?, ?, 'admin')
            ");

            if ($stmt->execute([$nama, $email, $no_hp, $hash])) {
                $pesan = 'Admin baru berhasil ditambahkan.';
                $jenis_pesan = 'success';
            } else {
                $pesan = 'Gagal menambahkan admin.';
                $jenis_pesan = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Admin - Jelajah Tiket</title>

    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #d1dcd5;
            color: #333;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            display: flex;
            min-height: calc(100vh - 40px);
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            width: 230px;
            min-width: 230px;
            padding: 26px 20px;
            border-right: 1px solid #eee;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .logo {
            color: #207458;
            font-size: 19px;
            font-weight: 800;
            margin: 0 8px 28px;
        }

        .sidebar-grup {
            margin-bottom: 18px;
        }

        .sidebar-judul {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: 700;
            color: #207458;
            border-bottom: 1px solid #e5e5e5;
        }

        .sidebar-judul i {
            width: 18px;
            min-width: 18px;
            text-align: center;
            font-size: 14px;
        }

        .sidebar a.menu-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            margin: 2px 0;
            font-size: 13px;
            color: #888;
            text-decoration: none;
            border-radius: 8px;
            transition: background .15s, color .15s;
        }

        .sidebar a.menu-link i {
            width: 18px;
            min-width: 18px;
            text-align: center;
            font-size: 13px;
        }

        .sidebar a.menu-link:hover {
            color: #207458;
            background: #f1f7f3;
        }

        .sidebar a.menu-link.active {
            color: #207458;
            font-weight: 700;
            background: #e6f2ec;
        }

        /* KELUAR DARI ADMIN */
        .sidebar a.menu-keluar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: auto;
            padding: 14px 8px 10px;
            color: #b44;
            font-size: 13px;
            text-decoration: none;
            border-top: 1px solid #eee;
        }

        .sidebar a.menu-keluar i {
            width: 18px;
            min-width: 18px;
            text-align: center;
            font-size: 13px;
        }

        .sidebar a.menu-keluar:hover {
            background: #fff1f1;
            border-radius: 8px;
        }

        /* CONTENT */
        .content {
            flex: 1;
            padding: 35px 40px;
            min-width: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 35px;
            flex-wrap: wrap;
        }

        .topbar h1 {
            color: #207458;
            font-size: 32px;
        }

        .admin-name {
            color: #888;
            font-size: 13px;
        }

        .form-card {
            max-width: 850px;
            border: 1px solid #d8e1dc;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.06);
            padding: 30px;
        }

        .subtitle {
            color: #888;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 9px;
            color: #555;
        }

        .form-group input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #d8e1dc;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            font-family: Arial, sans-serif;
        }

        .form-group input:focus {
            border-color: #207458;
        }

        .btn {
            background: #207458;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }

        .btn:hover {
            background: #185c45;
        }

        .pesan {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .success {
            background: #e2f3e6;
            color: #27613a;
        }

        .error {
            background: #fde8e8;
            color: #a52d2d;
        }

        @media (max-width: 800px) {
            body {
                padding: 10px;
            }

            .container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-width: 0;
                border-right: none;
                border-bottom: 1px solid #eee;
            }

            .content {
                padding: 25px 18px;
            }

            .form-card {
                padding: 20px;
            }

            .topbar h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">JELAJAH 🎟 TIKET</div>

        <div class="sidebar-grup">
            <a href="dashboard.php" class="menu-link">
                <i class="fa-solid fa-table-columns"></i>
                Dashboard
            </a>
        </div>

        <div class="sidebar-grup">

            <div class="sidebar-judul">
                <i class="fa-solid fa-location-dot"></i>
                Venue
            </div>

            <a href="../api/venue-tambah.php" class="menu-link">
                <i class="fa-solid fa-plus"></i>
                Tambah Venue
            </a>

            <a href="../api/venue.php" class="menu-link">
                <i class="fa-solid fa-list"></i>
                Kelola Venue
            </a>

            <a href="../api/kategori.php" class="menu-link">
                <i class="fa-solid fa-tag"></i>
                Kategori
            </a>

            <a href="kuota.php" class="menu-link">
                <i class="fa-solid fa-ticket"></i>
                Kelola Kuota
            </a>

        </div>

        <div class="sidebar-grup">

            <div class="sidebar-judul">
                <i class="fa-solid fa-user"></i>
                Akun
            </div>

            <a href="akun.php" class="menu-link">
                <i class="fa-solid fa-users"></i>
                Kelola Akun
            </a>

            <a href="admin-tambah.php" class="menu-link active">
                <i class="fa-solid fa-user-plus"></i>
                Buat Admin
            </a>

        </div>

        <div class="sidebar-grup">

            <div class="sidebar-judul">
                <i class="fa-solid fa-chart-column"></i>
                Analitik
            </div>

            <a href="analitik.php" class="menu-link">
                <i class="fa-solid fa-chart-line"></i>
                Analitik
            </a>

            <a href="transaksi.php" class="menu-link">
                <i class="fa-solid fa-receipt"></i>
                Transaksi
            </a>

        </div>

        <a href="logout.php" class="menu-keluar">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            Keluar dari Admin
        </a>

    </aside>

    <!-- KONTEN -->
    <main class="content">

        <div class="topbar">
            <h1><i class="fa-solid fa-user-plus"></i> Buat Admin</h1>
            <p class="admin-name">Halo, <?= e($namaAdmin) ?></p>
        </div>

        <div class="form-card">

            <p class="subtitle">
                Buat akun administrator baru untuk website Jelajah Tiket.
            </p>

            <?php if ($pesan !== ''): ?>
                <div class="pesan <?= e($jenis_pesan) ?>">
                    <?= e($pesan) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label><i class="fa-solid fa-user"></i> Nama Lengkap</label>
                    <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-envelope"></i> Email</label>
                    <input type="email" name="email" placeholder="Masukkan email" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-phone"></i> Nomor HP</label>
                    <input type="text" name="no_hp" placeholder="Masukkan nomor HP" required>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-lock"></i> Password</label>
                    <input type="password" name="sandi" minlength="8" placeholder="Minimal 8 karakter" required>
                </div>

                <button type="submit" class="btn">
                <i class="fa-solid fa-user-plus"></i> Tambah Admin
                </button>

            </form>

        </div>

    </main>

</div>

</body>
</html>
