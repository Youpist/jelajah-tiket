
<?php
require_once '../includes/db.php';

// Cek akses admin
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // EDIT AKUN
    if ($aksi === 'edit') {

        $id = (int) ($_POST['id_user'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';

        if (
            $id <= 0 ||
            $nama === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            $no_hp === '' ||
            !in_array($role, ['user', 'admin'], true)
        ) {
            $error = 'Data akun tidak valid.';
        } else {

            $cek = $pdo->prepare("
                SELECT id_user
                FROM users
                WHERE email = ? AND id_user != ?
            ");
            $cek->execute([$email, $id]);

            if ($cek->fetch()) {
                $error = 'Email sudah digunakan akun lain.';
            } else {

                try {
                    if ($password !== '') {

                        if (strlen($password) < 8) {
                            $error = 'Password minimal 8 karakter.';
                        } else {
                            $hash = password_hash($password, PASSWORD_DEFAULT);

                            $stmt = $pdo->prepare("
                                UPDATE users
                                SET nama = ?, email = ?, no_hp = ?,
                                    role = ?, password_hash = ?
                                WHERE id_user = ?
                            ");

                            $stmt->execute([
                                $nama,
                                $email,
                                $no_hp,
                                $role,
                                $hash,
                                $id
                            ]);
                        }

                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE users
                            SET nama = ?, email = ?, no_hp = ?, role = ?
                            WHERE id_user = ?
                        ");

                        $stmt->execute([
                            $nama,
                            $email,
                            $no_hp,
                            $role,
                            $id
                        ]);
                    }

                    if ($error === '') {
                        // Perbarui sesi jika admin mengedit akunnya sendiri
                        if ((int) $_SESSION['user']['id'] === $id) {
                            if ($role !== 'admin') {
                                $error = 'Role akun yang sedang digunakan tidak bisa diubah menjadi user.';
                            } else {
                                $_SESSION['user']['nama'] = $nama;
                            }
                        }

                        if ($error === '') {
                            $success = 'Data akun berhasil diperbarui.';
                        }
                    }

                } catch (PDOException $e) {
                    $error = 'Gagal memperbarui akun.';
                }
            }
        }
    }

    // HAPUS AKUN
    elseif ($aksi === 'hapus') {

        $id = (int) ($_POST['id_user'] ?? 0);

        if ($id <= 0) {
            $error = 'ID akun tidak valid.';
        } elseif ((int) $_SESSION['user']['id'] === $id) {
            $error = 'Akun yang sedang digunakan tidak bisa dihapus.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    DELETE FROM users
                    WHERE id_user = ?
                ");

                $stmt->execute([$id]);

                $success = $stmt->rowCount() > 0
                    ? 'Akun berhasil dihapus.'
                    : 'Akun tidak ditemukan.';

            } catch (PDOException $e) {
                $error = 'Akun gagal dihapus karena masih memiliki data terkait.';
            }
        }
    }
}

// Ambil data akun
$stmt = $pdo->query("
    SELECT id_user, nama, email, no_hp, role
    FROM users
    ORDER BY id_user DESC
");

$akun = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil akun untuk diedit
$editAkun = null;
$idEdit = (int) ($_GET['edit'] ?? 0);

if ($idEdit > 0) {
    $stmtEdit = $pdo->prepare("
        SELECT id_user, nama, email, no_hp, role
        FROM users
        WHERE id_user = ?
    ");

    $stmtEdit->execute([$idEdit]);
    $editAkun = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Akun - Jelajah Tiket</title>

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

input, select {
    width: 100%;
    padding: 13px 15px;
    border: 1px solid #c5d5cc;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
    background: white;
}
input:focus, select:focus { border-color: #207458; }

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

.table-wrapper { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; min-width: 750px; }

th, td {
    padding: 16px 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}
th { color: #207458; background: #f3f7f4; }
td { color: #666; }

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

.btn-hapus:hover { color: #a00; }

.search-box {
    position: relative;
    max-width: 350px;
    margin-bottom: 20px;
}

.search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #888;
}

.search {
    max-width: 350px;
    margin-bottom: 0;
    padding-left: 40px;
}

.error, .success {
    padding: 13px 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}
.error { background: #ffe5e5; color: #b42318; }
.success { background: #e5f5eb; color: #207458; }

.role {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    background: #e8eeea;
    color: #207458;
}
.role.admin { background: #dcefe5; color: #175d46; font-weight: bold; }
</style>
</head>

<body>

<?php $menuAktif = 'akun'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="adm-content">

        <div class="header">
            <h1><i class="fa-solid fa-users"></i> Kelola Akun</h1>
            <span><i class="fa-solid fa-user"></i> Halo, <?= e($_SESSION['user']['nama']) ?></span>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="success">
                <i class="fa-solid fa-circle-check"></i>
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($editAkun): ?>

            <div class="form-box">
                <h2><i class="fa-solid fa-user-pen"></i> Edit Akun</h2>

                <form method="POST">

                    <input type="hidden" name="aksi" value="edit">
                    <input type="hidden" name="id_user" value="<?= (int)$editAkun['id_user'] ?>">

                    <div class="form-group">
                        <label><i class="fa-solid fa-user"></i> Nama Lengkap</label>
                        <input type="text" name="nama" value="<?= e($editAkun['nama']) ?>" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fa-solid fa-envelope"></i> Email</label>
                        <input type="email" name="email" value="<?= e($editAkun['email']) ?>" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fa-solid fa-phone"></i> Nomor HP</label>
                        <input type="text" name="no_hp" value="<?= e($editAkun['no_hp']) ?>" maxlength="15" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fa-solid fa-user-shield"></i> Role Akun</label>
                        <select name="role" required>
                            <option value="user" <?= $editAkun['role'] === 'user' ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= $editAkun['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fa-solid fa-lock"></i> Password Baru (Opsional)</label>
                        <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengganti" minlength="8">
                    </div>

                    <button type="submit" class="btn">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>

                    <a href="akun.php" class="btn btn-cancel">
                        <i class="fa-solid fa-arrow-left"></i> Batal
                    </a>

                </form>
            </div>

        <?php endif; ?>

        <div class="table-box">

            <h2><i class="fa-solid fa-users"></i> Daftar Pengguna</h2>

            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" class="search" id="searchAkun" placeholder="Cari nama atau email...">
            </div>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th><i class="fa-solid fa-hashtag"></i> No</th>
                            <th><i class="fa-solid fa-user"></i> Nama</th>
                            <th><i class="fa-solid fa-envelope"></i> Email</th>
                            <th><i class="fa-solid fa-phone"></i> No. HP</th>
                            <th><i class="fa-solid fa-user-shield"></i> Role</th>
                            <th><i class="fa-solid fa-gear"></i> Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="daftarAkun">

                    <?php if (count($akun) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($akun as $a): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><i class="fa-solid fa-user"></i> <?= e($a['nama']) ?></td>
                                <td><i class="fa-solid fa-envelope"></i> <?= e($a['email']) ?></td>
                                <td><i class="fa-solid fa-phone"></i> <?= e($a['no_hp']) ?></td>
                                <td>
                                    <span class="role <?= $a['role'] === 'admin' ? 'admin' : '' ?>">
                                        <i class="fa-solid <?= $a['role'] === 'admin' ? 'fa-user-shield' : 'fa-user' ?>"></i>
                                        <?= e(ucfirst($a['role'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="aksi">

                                        <a href="akun.php?edit=<?= (int)$a['id_user'] ?>" class="link-edit">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>

                                        <?php if ((int)$a['id_user'] !== (int)$_SESSION['user']['id']): ?>

                                            <form method="POST" style="margin:0;"
                                                  onsubmit="return confirm('Yakin ingin menghapus akun ini?');">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id_user" value="<?= (int)$a['id_user'] ?>">
                                                <button type="submit" class="btn-hapus">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>

                                        <?php else: ?>

                                            <span style="color:#999;font-size:12px;">
                                                <i class="fa-solid fa-circle-user"></i> Akun aktif
                                            </span>

                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                <i class="fa-solid fa-users"></i> Belum ada akun.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>

    </main>
</div>

<script>
document.getElementById('searchAkun').addEventListener('input', function () {
    const keyword = this.value.toLowerCase();

    document.querySelectorAll('#daftarAkun tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
    });
});
</script>

</body>
</html>
