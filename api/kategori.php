<?php
require_once '../includes/db.php';

// Pastikan hanya admin yang bisa mengakses
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

$error = '';
$success = '';

// Proses tambah, edit, dan hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');

    try {

        // Tambah kategori
        if ($aksi === 'tambah') {

            if ($nama === '') {
                $error = 'Nama kategori wajib diisi.';
            } else {
                $cek = $pdo->prepare("
                    SELECT id_kategori
                    FROM categories
                    WHERE nama_kategori = ?
                ");
                $cek->execute([$nama]);

                if ($cek->fetch()) {
                    $error = 'Kategori tersebut sudah ada.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO categories (nama_kategori)
                        VALUES (?)
                    ");
                    $stmt->execute([$nama]);

                    $success = 'Kategori berhasil ditambahkan.';
                }
            }
        }

        // Edit kategori
        elseif ($aksi === 'edit') {

            if ($id <= 0 || $nama === '') {
                $error = 'Data kategori tidak valid.';
            } else {
                $cek = $pdo->prepare("
                    SELECT id_kategori
                    FROM categories
                    WHERE nama_kategori = ?
                    AND id_kategori != ?
                ");
                $cek->execute([$nama, $id]);

                if ($cek->fetch()) {
                    $error = 'Nama kategori tersebut sudah digunakan.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE categories
                        SET nama_kategori = ?
                        WHERE id_kategori = ?
                    ");
                    $stmt->execute([$nama, $id]);

                    $success = 'Kategori berhasil diperbarui.';
                }
            }
        }

        // Hapus kategori
        elseif ($aksi === 'hapus') {

            if ($id <= 0) {
                $error = 'Kategori tidak valid.';
            } else {

                // Periksa apakah kategori masih digunakan venue
                $cek = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM venues
                    WHERE id_kategori = ?
                ");
                $cek->execute([$id]);

                $jumlahVenue = (int) $cek->fetchColumn();

                if ($jumlahVenue > 0) {
                    $error = 'Kategori tidak bisa dihapus karena masih digunakan oleh ' . $jumlahVenue . ' venue.';
                } else {
                    $stmt = $pdo->prepare("
                        DELETE FROM categories
                        WHERE id_kategori = ?
                    ");
                    $stmt->execute([$id]);

                    $success = 'Kategori berhasil dihapus.';
                }
            }
        }

    } catch (PDOException $e) {
        $error = 'Terjadi kesalahan saat memproses kategori.';
    }
}

// Ambil data kategori
$stmt = $pdo->query("
    SELECT
        c.id_kategori,
        c.nama_kategori,
        COUNT(v.id_venue) AS jumlah_venue
    FROM categories c
    LEFT JOIN venues v
        ON c.id_kategori = v.id_kategori
    GROUP BY c.id_kategori, c.nama_kategori
    ORDER BY c.id_kategori ASC
");

$kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil kategori yang akan diedit
$editKategori = null;
$idEdit = (int) ($_GET['edit'] ?? 0);

if ($idEdit > 0) {
    $stmtEdit = $pdo->prepare("
        SELECT *
        FROM categories
        WHERE id_kategori = ?
    ");
    $stmtEdit->execute([$idEdit]);
    $editKategori = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Kategori - Jelajah Tiket</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

.adm-content { color: #333; }

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}
.header h1 { color: #207458; font-size: 28px; }
.header span { color: #888; font-size: 13px; }

.form-box, .table-box {
    background: white;
    border: 1px solid #dce5df;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

h2 { color: #207458; font-size: 20px; margin-bottom: 20px; }

.form-group { margin-bottom: 18px; }

label { display: block; font-weight: bold; font-size: 14px; margin-bottom: 9px; }

input {
    width: 100%;
    padding: 13px 15px;
    border: 1px solid #c5d5cc;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
}
input:focus { border-color: #207458; }

.btn {
    display: inline-block;
    border: none;
    background: #207458;
    color: white;
    padding: 12px 18px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 14px;
    cursor: pointer;
}
.btn:hover { background: #175d46; }

.btn-cancel { background: #e8eeea; color: #555; margin-left: 7px; }
.btn-cancel:hover { background: #dce5df; }

table { width: 100%; border-collapse: collapse; }

.table-wrapper { overflow-x: auto; }

th, td {
    padding: 16px 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}
th { color: #207458; background: #f3f7f4; }
td { color: #666; }
tr:last-child td { border-bottom: none; }

.aksi { display: flex; align-items: center; gap: 15px; white-space: nowrap; }

.link-edit { color: #207458; text-decoration: none; font-weight: bold; }

.btn-hapus {
    background: none;
    border: none;
    color: #d33;
    font-weight: bold;
    cursor: pointer;
    font-size: 14px;
}

.error, .success {
    padding: 13px 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}
.error { background: #ffe5e5; color: #b42318; }
.success { background: #e5f5eb; color: #207458; }
</style>
</head>

<body>

<?php $menuAktif = 'kategori'; require __DIR__ . '/../admin/_sidebar.php'; ?>

    <main class="adm-content">

        <div class="header">
            <h1><i class="fa-solid fa-tags"></i> Kelola Kategori</h1>
            <span>Halo, <?= e($_SESSION['user']['nama']) ?></span>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="success"><?= e($success) ?></div>
        <?php endif; ?>

        <div class="form-box">

            <h2>
    <i class="fa-solid <?= $editKategori ? 'fa-pen-to-square' : 'fa-plus-circle' ?>"></i>
    <?= $editKategori ? 'Edit Kategori' : 'Tambah Kategori' ?>
</h2>
            <form method="POST">

                <input type="hidden" name="aksi" value="<?= $editKategori ? 'edit' : 'tambah' ?>">

                <?php if ($editKategori): ?>
                    <input type="hidden" name="id_kategori" value="<?= (int)$editKategori['id_kategori'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label><i class="fa-solid fa-tag"></i> Nama Kategori</label>

                    <input type="text" name="nama_kategori" placeholder="Masukkan nama kategori"
                           value="<?= e($editKategori['nama_kategori'] ?? '') ?>" maxlength="50" required>
                </div>

            <button type="submit" class="btn">
                <i class="fa-solid <?= $editKategori ? 'fa-floppy-disk' : 'fa-plus' ?>"></i>
                <?= $editKategori ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
        </button>

                <?php if ($editKategori): ?>
                    <a href="kategori.php" class="btn btn-cancel">
                        <i class="fa-solid fa-arrow-left"></i> Batal
                    </a>
                <?php endif; ?>

            </form>

        </div>

        <div class="table-box">

            <h2><i class="fa-solid fa-list"></i> Daftar Kategori</h2>

            <div class="table-wrapper">
                <table>
            
<thead>
    <tr>
        <th><i class="fa-solid fa-hashtag"></i> No</th>
        <th><i class="fa-solid fa-tag"></i> Nama Kategori</th>
        <th><i class="fa-solid fa-mountain-sun"></i> Jumlah Venue</th>
        <th><i class="fa-solid fa-gear"></i> Aksi</th>
    </tr>
</thead>

                    <tbody>

                    <?php if (count($kategori) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($kategori as $k): ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <td><?= e($k['nama_kategori']) ?></td>

                                <td><?= (int)$k['jumlah_venue'] ?> Venue</td>

                                <td>
                                    <div class="aksi">

                                        <a href="kategori.php?edit=<?= (int)$k['id_kategori'] ?>" class="link-edit">
    <i class="fa-solid fa-pen-to-square"></i> Edit
</a>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus kategori ini?');"
                                              style="margin:0;">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_kategori" value="<?= (int)$k['id_kategori'] ?>">

        <button type="submit" class="btn-hapus">
    <i class="fa-solid fa-trash"></i> Hapus
</button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" style="text-align:center;">Belum ada kategori.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>

    </main>
</div>

</body>
</html>