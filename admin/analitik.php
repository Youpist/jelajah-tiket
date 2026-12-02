
<?php
require_once '../includes/db.php';

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$namaAdmin = $_SESSION['user']['nama'];

// Total pesanan
$totalPesanan = $pdo->query("
    SELECT COUNT(*) FROM transactions
")->fetchColumn();

// Pesanan dikonfirmasi
$pesananDikonfirmasi = $pdo->query("
    SELECT COUNT(*) FROM transactions
    WHERE status = 'Dikonfirmasi'
")->fetchColumn();

// Total tiket terjual
$totalTiket = $pdo->query("
    SELECT COALESCE(SUM(jumlah_tiket), 0)
    FROM transactions
    WHERE status = 'Dikonfirmasi'
")->fetchColumn();

// Total pendapatan
$totalPendapatan = $pdo->query("
    SELECT COALESCE(SUM(total_harga), 0)
    FROM transactions
    WHERE status = 'Dikonfirmasi'
")->fetchColumn();

// Statistik status pesanan
$statusPesanan = $pdo->query("
    SELECT status, COUNT(*) AS jumlah
    FROM transactions
    GROUP BY status
    ORDER BY jumlah DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Pendapatan bulanan
$pendapatanBulanan = $pdo->query("
    SELECT
        DATE_FORMAT(tgl_pesan, '%Y-%m') AS bulan,
        SUM(total_harga) AS pendapatan
    FROM transactions
    WHERE status = 'Dikonfirmasi'
      AND YEAR(tgl_pesan) = YEAR(CURDATE())
    GROUP BY DATE_FORMAT(tgl_pesan, '%Y-%m')
    ORDER BY bulan ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Venue terlaris
$venueTerlaris = $pdo->query("
    SELECT
        v.nama_venue,
        COALESCE(SUM(ti.jumlah_tiket), 0) AS tiket_terjual
    FROM transaction_items ti
    JOIN transactions tr ON ti.kode_pesanan = tr.kode_pesanan
    JOIN tickets p ON ti.id_paket = p.id_paket
    JOIN venues v ON p.id_venue = v.id_venue
    WHERE tr.status = 'Dikonfirmasi'
    GROUP BY v.id_venue, v.nama_venue
    ORDER BY tiket_terjual DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Statistik kuota hari ini
$kuota = $pdo->query("
    SELECT
        COALESCE(SUM(kuota_maks), 0) AS total_kuota,
        COALESCE(SUM(kuota_terpakai), 0) AS kuota_terpakai
    FROM daily_quota
    WHERE tanggal = CURDATE()
")->fetch(PDO::FETCH_ASSOC);

$totalKuota = (int) $kuota['total_kuota'];
$kuotaTerpakai = (int) $kuota['kuota_terpakai'];

$persentaseKuota = $totalKuota > 0
    ? round(($kuotaTerpakai / $totalKuota) * 100)
    : 0;

$persentaseKuota = min(100, $persentaseKuota);

function rupiahAnalitik($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Analitik - Jelajah Tiket</title>

<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.adm-content {
    color: #263b32;
}

/* HEADER */
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.topbar h1 {
    font-size: 32px;
    color: #207458;
}

.admin-name {
    color: #888;
    font-size: 13px;
}

.subtitle {
    color: #888;
    font-size: 13px;
    margin-top: -15px;
    margin-bottom: 25px;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.card, .section {
    background: white;
    border: 1px solid #e5ebe7;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.card {
    padding: 22px;
}

.card .card-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e6f2ec;
    color: #207458;
    border-radius: 10px;
    margin-bottom: 15px;
}

.card p {
    color: #888;
    font-size: 13px;
    margin-bottom: 10px;
}

.card h2 {
    font-size: 23px;
    color: #207458;
    overflow-wrap: anywhere;
}

/* SECTION */
.section {
    padding: 25px;
    margin-bottom: 22px;
}

.section h2 {
    font-size: 18px;
    margin-bottom: 18px;
    color: #207458;
}

.section h2 i {
    margin-right: 8px;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 13px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0ec;
    font-size: 13px;
}

th {
    color: #718078;
    background: #f8faf7;
}

.empty {
    color: #89958e;
    text-align: center;
    padding: 22px;
}

/* KUOTA */
.progress-bg {
    background: #e8eee9;
    height: 13px;
    border-radius: 20px;
    overflow: hidden;
    margin: 15px 0;
}

.progress {
    background: #207458;
    height: 100%;
    border-radius: 20px;
}

.kuota-info {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    color: #718078;
    font-size: 13px;
}

/* RESPONSIVE */
@media (max-width: 1050px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 700px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .section {
        padding: 18px;
        overflow-x: auto;
    }

    .topbar h1 {
        font-size: 25px;
    }

    .kuota-info {
        flex-wrap: wrap;
    }
}
</style>
</head>

<body>

<?php $menuAktif = 'analitik'; require __DIR__ . '/_sidebar.php'; ?>

<main class="adm-content">

    <div class="topbar">
        <h1><i class="fa-solid fa-chart-line"></i> Analitik</h1>
        <p class="admin-name">Halo, <?= e($namaAdmin) ?></p>
    </div>

    <p class="subtitle">Ringkasan aktivitas dan performa Jelajah Tiket.</p>

    <!-- STATISTIK UTAMA -->
    <div class="stats">

        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-receipt"></i></div>
            <p>Total Pesanan</p>
            <h2><?= number_format($totalPesanan) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-circle-check"></i></div>
            <p>Pesanan Dikonfirmasi</p>
            <h2><?= number_format($pesananDikonfirmasi) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-ticket"></i></div>
            <p>Total Tiket Terjual</p>
            <h2><?= number_format($totalTiket) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon"><i class="fa-solid fa-wallet"></i></div>
            <p>Total Pendapatan</p>
            <h2 style="font-size:21px;">
                <?= rupiahAnalitik($totalPendapatan) ?>
            </h2>
        </div>

    </div>

    <!-- STATUS PESANAN -->
    <div class="section">
        <h2><i class="fa-solid fa-chart-pie"></i> Status Pesanan</h2>

        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Jumlah Pesanan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($statusPesanan)): ?>
                    <tr>
                        <td colspan="2" class="empty">Belum ada data pesanan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($statusPesanan as $status): ?>
                        <tr>
                            <td><?= e($status['status']) ?></td>
                            <td><?= number_format($status['jumlah']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PENDAPATAN BULANAN -->
    <div class="section">
        <h2><i class="fa-solid fa-calendar-days"></i> Pendapatan Bulanan (<?= date('Y') ?>)</h2>

        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Total Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pendapatanBulanan)): ?>
                    <tr>
                        <td colspan="2" class="empty">Belum ada pendapatan tahun ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendapatanBulanan as $bulan): ?>
                        <tr>
                            <td><?= e(date('F Y', strtotime($bulan['bulan'] . '-01'))) ?></td>
                            <td><?= rupiahAnalitik($bulan['pendapatan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- VENUE TERLARIS -->
    <div class="section">
        <h2><i class="fa-solid fa-mountain-sun"></i> Venue Terlaris</h2>

        <table>
            <thead>
                <tr>
                    <th>Nama Venue</th>
                    <th>Tiket Terjual</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($venueTerlaris)): ?>
                    <tr>
                        <td colspan="2" class="empty">Belum ada tiket terjual.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($venueTerlaris as $venue): ?>
                        <tr>
                            <td><?= e($venue['nama_venue']) ?></td>
                            <td><?= number_format($venue['tiket_terjual']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- KUOTA HARI INI -->
    <div class="section">
        <h2><i class="fa-solid fa-chart-column"></i> Penggunaan Kuota Hari Ini</h2>

        <div class="kuota-info">
            <span>Kuota terpakai: <?= number_format($kuotaTerpakai) ?></span>
            <span>Total kuota: <?= number_format($totalKuota) ?></span>
        </div>

        <div class="progress-bg">
            <div class="progress" style="width: <?= $persentaseKuota ?>%;"></div>
        </div>

        <p style="color:#718078;font-size:13px;">
            <?= $persentaseKuota ?>% kuota telah digunakan hari ini.
        </p>
    </div>

</main>

</div>

</body>
</html>
