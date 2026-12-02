
<?php
require_once '../includes/db.php';

// Pastikan hanya admin yang bisa mengakses
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

$error = '';

// Ambil daftar kategori
$stmtKategori = $pdo->query("
    SELECT id_kategori, nama_kategori
    FROM categories
    ORDER BY nama_kategori ASC
");

$kategori = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $nama_venue = trim($_POST['nama_venue'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $fasilitas = trim($_POST['fasilitas'] ?? '');
    $nama_paket = trim($_POST['nama_paket'] ?? '');
    $harga_weekday = $_POST['harga_weekday'] ?? '';
    $harga_weekend = $_POST['harga_weekend'] ?? '';

    $foto = null;
    $fileFoto = null;

    if (
        $id_kategori <= 0 ||
        $nama_venue === '' ||
        $lokasi === '' ||
        $deskripsi === '' ||
        $fasilitas === '' ||
        $nama_paket === '' ||
        !is_numeric($harga_weekday) ||
        !is_numeric($harga_weekend) ||
        $harga_weekday <= 0 ||
        $harga_weekend <= 0
    ) {
        $error = 'Semua kolom wajib diisi.';
    } else {

        // Periksa apakah kategori tersedia
        $cekKategori = $pdo->prepare("
            SELECT id_kategori
            FROM categories
            WHERE id_kategori = ?
        ");
        $cekKategori->execute([$id_kategori]);

        if (!$cekKategori->fetch()) {
            $error = 'Kategori yang dipilih tidak valid.';
        }

        // Proses upload foto
        if (
            $error === '' &&
            isset($_FILES['foto']) &&
            $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Foto gagal diunggah. Coba pilih foto lain.';
            } elseif ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
                $error = 'Ukuran foto maksimal 5 MB.';
            } else {

                $tmpFoto = $_FILES['foto']['tmp_name'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $tipeFoto = $finfo->file($tmpFoto);

                $tipeDiizinkan = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($tipeDiizinkan[$tipeFoto])) {
                    $error = 'Format foto harus JPG, PNG, atau WEBP.';
                } else {

                    $folderFoto = '../img/venues/';

                    if (!is_dir($folderFoto)) {
                        mkdir($folderFoto, 0755, true);
                    }

                    $namaFile = bin2hex(random_bytes(16)) . '.' . $tipeDiizinkan[$tipeFoto];

                    $fileFoto = $folderFoto . $namaFile;
                    $foto = 'img/venues/' . $namaFile;

                    if (!move_uploaded_file($tmpFoto, $fileFoto)) {
                        $error = 'Foto gagal disimpan ke folder website.';
                        $foto = null;
                        $fileFoto = null;
                    }
                }
            }
        }

        // Simpan venue dan paket tiket
        if ($error === '') {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO venues
                    (id_kategori, nama_venue, lokasi, deskripsi, fasilitas, foto)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $id_kategori,
                    $nama_venue,
                    $lokasi,
                    $deskripsi,
                    $fasilitas,
                    $foto
                ]);

                $idVenueBaru = $pdo->lastInsertId();

                // Simpan paket weekday dan weekend
                $stmtTiket = $pdo->prepare("
                    INSERT INTO tickets
                    (id_venue, nama_paket, tipe_hari, harga)
                    VALUES (?, ?, ?, ?)
                ");

                $stmtTiket->execute([
                    $idVenueBaru,
                    $nama_paket,
                    'weekday',
                    $harga_weekday
                ]);

                $stmtTiket->execute([
                    $idVenueBaru,
                    $nama_paket,
                    'weekend',
                    $harga_weekend
                ]);

                $pdo->commit();

                header('Location: venue.php');
                exit;

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($fileFoto && file_exists($fileFoto)) {
                    unlink($fileFoto);
                }

                $error = 'Venue dan paket tiket gagal disimpan. Periksa kembali data.';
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
<title>Tambah Venue - Jelajah Tiket</title>

<link rel="stylesheet" href="<?= BASE ?>admin/admin.css">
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

/* LAYOUT */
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

/* LOGO */
.logo {
    color: #207458;
    font-size: 19px;
    font-weight: 800;
    margin: 0 8px 28px;
}

/* GRUP MENU */
.sidebar-grup {
    margin-bottom: 18px;
}

/* JUDUL GRUP */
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

/* MENU LINK */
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

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
    gap: 15px;
}

.header h1 {
    color: #207458;
    font-size: 32px;
}

.header span {
    color: #888;
}

.form-box {
    max-width: 850px;
    padding: 30px;
    border: 1px solid #dce5df;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.form-box h2 {
    color: #207458;
    font-size: 22px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 9px;
    color: #555;
}

input, select, textarea {
    width: 100%;
    padding: 13px 15px;
    border: 1px solid #c5d5cc;
    border-radius: 10px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    outline: none;
    background: #fff;
}

input:focus, select:focus, textarea:focus {
    border-color: #207458;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

input[type="file"] {
    background: #f3f7f4;
}

.error {
    background: #ffe5e5;
    color: #b42318;
    padding: 13px 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    border: none;
    background: #207458;
    color: white;
    padding: 13px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 14px;
    cursor: pointer;
}

.btn:hover {
    background: #175d46;
}

.btn-cancel {
    background: #e8eeea;
    color: #555;
}

.btn-cancel:hover {
    background: #dce5df;
}

/* RESPONSIVE */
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

    .form-box {
        padding: 20px;
    }

    .header h1 {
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
            <a href="../admin/dashboard.php" class="menu-link">
                <i class="fa-solid fa-table-columns"></i>
                Dashboard
            </a>
        </div>

        <div class="sidebar-grup">

            <div class="sidebar-judul">
                <i class="fa-solid fa-location-dot"></i>
                Venue
            </div>

            <a href="venue-tambah.php" class="menu-link active">
                <i class="fa-solid fa-plus"></i>
                Tambah Venue
            </a>

            <a href="venue.php" class="menu-link">
                <i class="fa-solid fa-list"></i>
                Kelola Venue
            </a>

            <a href="kategori.php" class="menu-link">
                <i class="fa-solid fa-tag"></i>
                Kategori
            </a>

            <a href="../admin/kuota.php" class="menu-link">
                <i class="fa-solid fa-ticket"></i>
                Kelola Kuota
            </a>
        </div>

        <div class="sidebar-grup">

            <div class="sidebar-judul">
                <i class="fa-solid fa-user"></i>
                Akun
            </div>

            <a href="../admin/akun.php" class="menu-link">
                <i class="fa-solid fa-users"></i>
                Kelola Akun
            </a>

            <a href="../admin/admin-tambah.php" class="menu-link">
                <i class="fa-solid fa-user-plus"></i>
                Buat Admin
            </a>
        </div>

        <div class="sidebar-grup">

            <div class="sidebar-judul">
                <i class="fa-solid fa-chart-column"></i>
                Analitik
            </div>

            <a href="../admin/analitik.php" class="menu-link">
                <i class="fa-solid fa-chart-line"></i>
                Analitik
            </a>

            <a href="../admin/transaksi.php" class="menu-link">
                <i class="fa-solid fa-receipt"></i>
                Transaksi
            </a>
        </div>

        <!-- LOGOUT DI BAGIAN BAWAH -->
        <a href="../admin/logout.php" class="menu-keluar">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            Keluar dari Admin
        </a>

    </aside>

    <!-- KONTEN -->
    <main class="content">

        <div class="header">
            <h1><i class="fa-solid fa-mountain-sun"></i> Tambah Venue</h1>
            <span>Halo, <?= e($_SESSION['user']['nama']) ?></span>
        </div>

        <div class="form-box">

            <h2><i class="fa-solid fa-clipboard-list"></i> Form Tambah Destinasi</h2>

            <?php if ($error !== ''): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label><i class="fa-solid fa-mountain"></i> Nama Venue</label>
                    <input
                        type="text"
                        name="nama_venue"
                        placeholder="Masukkan nama destinasi"
                        value="<?= e($_POST['nama_venue'] ?? '') ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-tags"></i> Kategori</label>
                    <select name="id_kategori" required>
                        <option value="">Pilih kategori</option>

                        <?php foreach ($kategori as $k): ?>
                            <option
                                value="<?= (int)$k['id_kategori'] ?>"
                                <?= (($_POST['id_kategori'] ?? '') == $k['id_kategori']) ? 'selected' : '' ?>
                            >
                                <?= e($k['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-location-dot"></i> Lokasi</label>
                    <input
                        type="text"
                        name="lokasi"
                        placeholder="Contoh: Bogor, Jawa Barat"
                        value="<?= e($_POST['lokasi'] ?? '') ?>"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-align-left"></i> Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        placeholder="Masukkan deskripsi destinasi"
                        required
                    ><?= e($_POST['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-list-check"></i> Fasilitas</label>
                    <textarea
                        name="fasilitas"
                        placeholder="Contoh: Parkir, Toilet, Mushola"
                        required
                    ><?= e($_POST['fasilitas'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-ticket"></i> Nama Paket Tiket</label>
                    <input
                        type="text"
                        name="nama_paket"
                        placeholder="Contoh: Tiket Masuk"
                        value="<?= e($_POST['nama_paket'] ?? 'Tiket Masuk') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-calendar-day"></i> Harga Weekday (Rp)</label>
                    <input
                        type="number"
                        name="harga_weekday"
                        placeholder="Contoh: 25000"
                        min="1"
                        value="<?= e($_POST['harga_weekday'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-calendar-week"></i> Harga Weekend (Rp)</label>
                    <input
                        type="number"
                        name="harga_weekend"
                        placeholder="Contoh: 35000"
                        min="1"
                        value="<?= e($_POST['harga_weekend'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-image"></i> Foto Destinasi</label>
                    <input
                        type="file"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp"
                    >
                    <small style="display:block;color:#888;margin-top:8px;">
                        Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                    </small>
                </div>

                <div class="actions">
                    <button type="submit" class="btn">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Venue
                    </button>

                    <a href="venue.php" class="btn btn-cancel">
                        <i class="fa-solid fa-arrow-left"></i> Batal
                    </a>
                </div>

            </form>
        </div>

    </main>
</div>

</body>
</html>