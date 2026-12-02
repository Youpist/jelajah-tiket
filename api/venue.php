<?php
require_once '../includes/db.php';

// Pastikan hanya admin yang bisa membuka halaman ini
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

// Ambil data venue dan kategori
$stmt = $pdo->query("
    SELECT 
        v.id_venue,
        v.nama_venue,
        v.lokasi,
        v.foto,
        c.nama_kategori
    FROM venues v
    LEFT JOIN categories c 
        ON v.id_kategori = c.id_kategori
        WHERE v.aktif = 1
    ORDER BY v.id_venue DESC
");

$venues = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Venue - Jelajah Tiket</title>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

.adm-content { color: #333; }

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}
.header h1 { color: #207458; font-size: 28px; }
.header span { color: #888; font-size: 13px; }

.toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}
.toolbar h2 { color: #207458; font-size: 20px; }

.search {
    padding: 12px 16px;
    border: 1px solid #c5d5cc;
    border-radius: 10px;
    font-size: 14px;
    width: 250px;
    max-width: 100%;
}

.btn {
    display: inline-block;
    background: #207458;
    color: white;
    padding: 12px 18px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 14px;
}
.btn:hover { background: #175d46; }

.table-box {
    background: white;
    border: 1px solid #dce5df;
    border-radius: 12px;
    overflow-x: auto;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

table { width: 100%; border-collapse: collapse; min-width: 750px; }

th, td {
    padding: 17px 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}
th { color: #207458; background: #f3f7f4; }
td { color: #666; }
tr:last-child td { border-bottom: none; }

.status { color: #999; font-style: italic; }

.edit { color: #207458; text-decoration: none; font-weight: bold; }

.empty { text-align: center; padding: 35px; color: #888; }
</style>
</head>

<body>

<?php $menuAktif = 'venue'; require __DIR__ . '/../admin/_sidebar.php'; ?>

    <main class="adm-content">

        <div class="header">
            <h1>Kelola Venue</h1>
            <span>Halo, <?= e($_SESSION['user']['nama']) ?></span>
        </div>

        <div class="toolbar">
            <h2>Daftar Destinasi</h2>

            <input type="text" class="search" id="searchVenue" placeholder="Cari nama venue...">

            <a href="venue-tambah.php" class="btn">
                <i class="fa-solid fa-plus"></i> Tambah Venue
            </a>
        </div>

        <div class="table-box">
            <table>
         <thead>
    <tr>
        <th><i class="fa-solid fa-hashtag"></i> No</th>
        <th><i class="fa-solid fa-mountain-sun"></i> Nama Venue</th>
        <th><i class="fa-solid fa-tags"></i> Kategori</th>
        <th><i class="fa-solid fa-location-dot"></i> Lokasi</th>
        <th><i class="fa-solid fa-image"></i> Foto</th>
        <th><i class="fa-solid fa-gear"></i> Aksi</th>
    </tr>
</thead>
                <tbody id="daftarVenue">

                <?php if (count($venues) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($venues as $venue): ?>
                    <tr>
                        <td><?= $no++ ?></td>

                        <td><?= e($venue['nama_venue']) ?></td>

                        <td><?= e($venue['nama_kategori'] ?? '-') ?></td>

                        <td><?= e($venue['lokasi']) ?></td>

                        <td>
                            <?php if (!empty($venue['foto'])): ?>
                                <?= e($venue['foto']) ?>
                            <?php else: ?>
                                <span class="status">Belum ada foto</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div style="display:flex; align-items:center; gap:15px; white-space:nowrap;">

                                <a class="edit"
                                   href="venue-edit.php?id=<?= (int)$venue['id_venue'] ?>"
                                   style="text-decoration:none;">
                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>

                                <form method="POST"
                                      action="venue-hapus.php"
                                      style="margin:0;"
                                      onsubmit="return confirm('Yakin ingin menghapus venue ini? Data yang dihapus tidak bisa dikembalikan.');">
                                    <input type="hidden" name="id_venue" value="<?= (int)$venue['id_venue'] ?>">

                                    <button type="submit"
        style="background:none; border:none; color:#d33; font-weight:bold; cursor:pointer; font-size:14px;">
    <i class="fa-solid fa-trash"></i> Hapus
</button>
                                </form>

                            </div>
                        </td>

                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">Belum ada data venue.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </main>
</div>

<script>
const searchInput = document.getElementById('searchVenue');

searchInput.addEventListener('input', function () {
    const keyword = this.value.toLowerCase();

    document.querySelectorAll('#daftarVenue tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
    });
});
</script>

</body>
</html>