<?php
require_once '../includes/db.php';

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$namaAdmin = $_SESSION['user']['nama'];

// 10 pesanan terbaru
$transaksi = $pdo->query("
    SELECT kode_pesanan, status, tgl_pesan
    FROM transactions
    ORDER BY tgl_pesan DESC
    LIMIT 10
")->fetchAll();

$stmtDetail = $pdo->prepare("
    SELECT ti.tgl_kunjungan, t.nama_paket, v.nama_venue
    FROM transaction_items ti
    JOIN tickets t ON ti.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE ti.kode_pesanan = ?
    ORDER BY ti.id_item ASC
");

// Kompatibilitas pesanan lama (tanpa transaction_items)
$stmtLama = $pdo->prepare("
    SELECT tr.tgl_kunjungan, t.nama_paket, v.nama_venue
    FROM transactions tr
    JOIN tickets t ON tr.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE tr.kode_pesanan = ?
    LIMIT 1
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Admin - Jelajah Tiket</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE ?>admin/admin.css">

    <style>
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        h1 { font-size: 24px; }
        .admin-name { color: #888; font-size: 13px; }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 38px;
        }
        .card {
            min-height: 95px;
            border: 1px solid #d8e1dc;
            border-radius: 9px;
            box-shadow: 0 3px 7px #00000018;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #888;
            text-decoration: none;
            padding: 15px;
        }
        .card:hover { border-color: #207458; color: #207458; }

        h2 { font-size: 18px; font-weight: normal; margin-bottom: 15px; }

        .table-box {
            border: 1px solid #d8e1dc;
            border-radius: 9px;
            overflow-x: auto;
            box-shadow: 0 3px 7px #00000018;
        }
        table { width: 100%; border-collapse: collapse; min-width: 550px; }
        th, td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #ddd;
            font-size: 13px;
        }
        th { font-weight: normal; }
        .empty { padding: 35px; color: #999; }

        @media (max-width: 900px) {
            .cards { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 700px) {
            .cards { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>

<?php $menuAktif = 'dashboard'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="adm-content">

        <div class="topbar">
            <h1>Dashboard</h1>
            <p class="admin-name">Halo, <?= e($namaAdmin) ?></p>
        </div>

        <div class="cards">
            <a class="card" href="../api/venue-tambah.php">⊕ &nbsp; Tambah Venue</a>
            <a class="card" href="../api/venue.php">Kelola Venue</a>
            <a class="card" href="kuota.php">Kelola Kuota</a>
            <a class="card" href="analitik.php">Analitik</a>
        </div>

        <h2>Riwayat Transaksi</h2>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Destinasi</th>
                        <th>Paket</th>
                        <th>Tanggal Kunjungan</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($transaksi): ?>
                    <?php foreach ($transaksi as $r): ?>
                        <?php
                        $stmtDetail->execute([$r['kode_pesanan']]);
                        $detail = $stmtDetail->fetchAll();

                        if (!$detail) {
                            $stmtLama->execute([$r['kode_pesanan']]);
                            $detail = $stmtLama->fetchAll();
                        }
                        ?>
                        <tr>
                            <td><?= e($r['kode_pesanan']) ?></td>
                            <td>
                                <?php foreach ($detail as $d): ?>
                                    <div><?= e($d['nama_venue']) ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <?php foreach ($detail as $d): ?>
                                    <div><?= e($d['nama_paket']) ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <?php foreach ($detail as $d): ?>
                                    <div><?= e(tgl_id($d['tgl_kunjungan'])) ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td><?= e($r['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty">Belum ada transaksi.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

</div>

</body>
</html>