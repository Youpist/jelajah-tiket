

<?php
require_once '../includes/db.php';

// Cek akses admin
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

// Ambil ID venue
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: venue.php');
    exit;
}

// Ambil data venue
$stmt = $pdo->prepare("SELECT * FROM venues WHERE id_venue = ?");
$stmt->execute([$id]);
$venue = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venue) {
    exit('Data venue tidak ditemukan.');
}

// Ambil kategori
$stmtKategori = $pdo->query("
    SELECT id_kategori, nama_kategori
    FROM categories
    ORDER BY nama_kategori ASC
");
$kategori = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

// Ambil paket tiket venue
$stmtTiket = $pdo->prepare("
    SELECT id_paket, nama_paket, tipe_hari, harga
    FROM tickets
    WHERE id_venue = ?
    ORDER BY id_paket ASC
");
$stmtTiket->execute([$id]);
$dataTiket = $stmtTiket->fetchAll(PDO::FETCH_ASSOC);

$paket = [
    'nama_paket' => 'Tiket Masuk',
    'harga_weekday' => '',
    'harga_weekend' => ''
];

foreach ($dataTiket as $tiket) {
    if ($paket['nama_paket'] === 'Tiket Masuk' && !empty($tiket['nama_paket'])) {
        $paket['nama_paket'] = $tiket['nama_paket'];
    }

    if ($tiket['tipe_hari'] === 'weekday' && $paket['harga_weekday'] === '') {
        $paket['harga_weekday'] = $tiket['harga'];
    }

    if ($tiket['tipe_hari'] === 'weekend' && $paket['harga_weekend'] === '') {
        $paket['harga_weekend'] = $tiket['harga'];
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $nama_venue = trim($_POST['nama_venue'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $fasilitas = trim($_POST['fasilitas'] ?? '');

    $paket['nama_paket'] = trim($_POST['nama_paket'] ?? '');
    $paket['harga_weekday'] = $_POST['harga_weekday'] ?? '';
    $paket['harga_weekend'] = $_POST['harga_weekend'] ?? '';

    // Pertahankan foto lama
    $foto = $venue['foto'];
    $fileFotoBaru = null;

    // Validasi
    if (
        $id_kategori <= 0 ||
        $nama_venue === '' ||
        $lokasi === '' ||
        $deskripsi === '' ||
        $fasilitas === '' ||
        $paket['nama_paket'] === '' ||
        !is_numeric($paket['harga_weekday']) ||
        !is_numeric($paket['harga_weekend']) ||
        $paket['harga_weekday'] <= 0 ||
        $paket['harga_weekend'] <= 0
    ) {
        $error = 'Periksa kembali semua kolom dan harga tiket.';
    }

    // Periksa kategori
    if ($error === '') {
        $cekKategori = $pdo->prepare("
            SELECT id_kategori FROM categories
            WHERE id_kategori = ?
        ");
        $cekKategori->execute([$id_kategori]);

        if (!$cekKategori->fetch()) {
            $error = 'Kategori tidak valid.';
        }
    }

    // Proses foto baru jika dipilih
    if (
        $error === '' &&
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Foto gagal diunggah.';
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

                $namaFile = bin2hex(random_bytes(16))
                    . '.' . $tipeDiizinkan[$tipeFoto];

                $fileFotoBaru = $folderFoto . $namaFile;

                if (move_uploaded_file($tmpFoto, $fileFotoBaru)) {
                    $foto = 'img/venues/' . $namaFile;
                } else {
                    $error = 'Foto gagal disimpan.';
                    $fileFotoBaru = null;
                }
            }
        }
    }

    // Simpan perubahan venue dan harga
    if ($error === '') {
        try {
            $pdo->beginTransaction();

            // Update data venue
            $stmtUpdate = $pdo->prepare("
                UPDATE venues
                SET
                    id_kategori = ?,
                    nama_venue = ?,
                    lokasi = ?,
                    deskripsi = ?,
                    fasilitas = ?,
                    foto = ?
                WHERE id_venue = ?
            ");

            $stmtUpdate->execute([
                $id_kategori,
                $nama_venue,
                $lokasi,
                $deskripsi,
                $fasilitas,
                $foto,
                $id
            ]);

            // Update atau tambahkan harga weekday dan weekend
            foreach ([
                'weekday' => $paket['harga_weekday'],
                'weekend' => $paket['harga_weekend']
            ] as $tipeHari => $harga) {

                $cekTiket = $pdo->prepare("
                    SELECT id_paket
                    FROM tickets
                    WHERE id_venue = ? AND tipe_hari = ?
                    ORDER BY id_paket ASC
                    LIMIT 1
                ");

                $cekTiket->execute([$id, $tipeHari]);
                $idPaket = $cekTiket->fetchColumn();

                if ($idPaket) {
                    $updateTiket = $pdo->prepare("
                        UPDATE tickets
                        SET nama_paket = ?, harga = ?
                        WHERE id_paket = ?
                    ");

                    $updateTiket->execute([
                        $paket['nama_paket'],
                        $harga,
                        $idPaket
                    ]);
                } else {
                    $tambahTiket = $pdo->prepare("
                        INSERT INTO tickets
                        (id_venue, nama_paket, tipe_hari, harga)
                        VALUES (?, ?, ?, ?)
                    ");

                    $tambahTiket->execute([
                        $id,
                        $paket['nama_paket'],
                        $tipeHari,
                        $harga
                    ]);
                }
            }

            $pdo->commit();

            // Hapus foto lama jika berhasil diganti
            if ($fileFotoBaru && !empty($venue['foto'])) {
                $fotoLama = '../' . ltrim($venue['foto'], '/');

                if (is_file($fotoLama)) {
                    unlink($fotoLama);
                }
            }

            header('Location: venue.php');
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($fileFotoBaru && is_file($fileFotoBaru)) {
                unlink($fileFotoBaru);
            }

            $error = 'Data venue dan harga gagal diperbarui.';
        }
    }
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Edit Venue - Jelajah Tiket</title>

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

.foto-lama {
    max-width: 180px;
    max-height: 130px;
    object-fit: cover;
    border-radius: 10px;
    margin-top: 10px;
    display: block;
}
</style>
</head>

<body>

<div class="container">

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
            <a href="venue-tambah.php" class="menu-link">
                <i class="fa-solid fa-plus"></i>
                Tambah Venue
            </a>
            <a href="venue.php" class="menu-link active">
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

        <a href="../admin/logout.php" class="menu-keluar">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            Keluar dari Admin
        </a>
    </aside>

    <main class="content">

        <div class="header">
            <h1><i class="fa-solid fa-mountain-sun"></i> Edit Venue</h1>
            <span>Halo, <?= e($_SESSION['user']['nama']) ?></span>
        </div>

        <div class="form-box">

            <h2><i class="fa-solid fa-clipboard-list"></i> Form Edit Destinasi</h2>

            <?php if ($error !== ''): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label><i class="fa-solid fa-mountain"></i> Nama Venue</label>
                    <input
                        type="text"
                        name="nama_venue"
                        value="<?= e($_POST['nama_venue'] ?? $venue['nama_venue']) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-tags"></i> Kategori</label>
                    <select name="id_kategori" required>
                        <option value="">Pilih kategori</option>

                        <?php foreach ($kategori as $k): ?>
                            <?php
                            $pilihan = $_POST['id_kategori']
                                ?? $venue['id_kategori'];
                            ?>
                            <option
                                value="<?= (int)$k['id_kategori'] ?>"
                                <?= $pilihan == $k['id_kategori'] ? 'selected' : '' ?>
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
                        value="<?= e($_POST['lokasi'] ?? $venue['lokasi']) ?>"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-align-left"></i> Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        required
                    ><?= e($_POST['deskripsi'] ?? $venue['deskripsi']) ?></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-list-check"></i> Fasilitas</label>
                    <textarea
                        name="fasilitas"
                        required
                    ><?= e($_POST['fasilitas'] ?? $venue['fasilitas']) ?></textarea>
                </div>

<div class="form-group">
    <label><i class="fa-solid fa-ticket"></i> Nama Paket Tiket</label>
    <input
        type="text"
        name="nama_paket"
        value="<?= e($_POST['nama_paket'] ?? $paket['nama_paket']) ?>"
        placeholder="Contoh: Tiket Masuk"
        required
    >
</div>

<div class="form-group">
    <label><i class="fa-solid fa-calendar-day"></i> Harga Weekday (Rp)</label>
    <input
        type="number"
        name="harga_weekday"
        min="1"
        value="<?= e($_POST['harga_weekday'] ?? $paket['harga_weekday']) ?>"
        placeholder="Contoh: 25000"
        required
    >
</div>

<div class="form-group">
    <label><i class="fa-solid fa-calendar-week"></i> Harga Weekend (Rp)</label>
    <input
        type="number"
        name="harga_weekend"
        min="1"
        value="<?= e($_POST['harga_weekend'] ?? $paket['harga_weekend']) ?>"
        placeholder="Contoh: 35000"
        required
    >
</div>


                <div class="form-group">
                    <label><i class="fa-solid fa-image"></i> Foto Destinasi</label>

                    <?php if (!empty($venue['foto'])): ?>
                        <p style="color:#888;font-size:13px;">
                            Foto saat ini:
                        </p>

                        <img
                            src="../<?= e(ltrim($venue['foto'], '/')) ?>"
                            alt="Foto venue"
                            class="foto-lama"
                        >
                    <?php else: ?>
                        <p style="color:#888;font-size:13px;">
                            Belum ada foto.
                        </p>
                    <?php endif; ?>

                    <input
                        type="file"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp"
                        style="margin-top:12px;"
                    >

                    <small style="display:block;color:#888;margin-top:8px;">
                        Kosongkan jika tidak ingin mengganti foto.
                        Maksimal 5 MB.
                    </small>
                </div>

                <div class="actions">
                    <button type="submit" class="btn">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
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
