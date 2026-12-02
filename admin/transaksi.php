
<?php
require_once '../includes/db.php';

// Cek akses admin
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$namaAdmin = $_SESSION['user']['nama'];

$pesan = '';
$jenisPesan = '';

// ======================================
// PROSES VALIDASI PEMBAYARAN
// ======================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kode = trim($_POST['kode_pesanan'] ?? '');
    $aksi = $_POST['aksi'] ?? '';

    if ($kode === '' || !in_array($aksi, ['terima', 'tolak'], true)) {
        $pesan = 'Data validasi tidak valid.';
        $jenisPesan = 'error';

    } else {

        $stmt = $pdo->prepare("
            SELECT kode_pesanan, bukti_pembayaran, status
            FROM transactions
            WHERE kode_pesanan = ?
            LIMIT 1
        ");
        $stmt->execute([$kode]);
        $pesanan = $stmt->fetch();

        if (!$pesanan) {
            $pesan = 'Pesanan tidak ditemukan.';
            $jenisPesan = 'error';

        } elseif (
            $pesanan['status'] !== 'Menunggu Validasi' ||
            empty($pesanan['bukti_pembayaran'])
        ) {
            $pesan = 'Pesanan belum memiliki bukti pembayaran yang dapat divalidasi.';
            $jenisPesan = 'error';

        } else {

            $statusBaru = $aksi === 'terima'
                ? 'Dikonfirmasi'
                : 'Ditolak';

            $stmt = $pdo->prepare("
                UPDATE transactions
                SET status = ?
                WHERE kode_pesanan = ?
                  AND status = 'Menunggu Validasi'
                  AND bukti_pembayaran IS NOT NULL
                  AND bukti_pembayaran <> ''
            ");

            $stmt->execute([$statusBaru, $kode]);

            if ($stmt->rowCount() === 1) {
                $pesan = $aksi === 'terima'
                    ? 'Pembayaran berhasil dikonfirmasi.'
                    : 'Pembayaran berhasil ditolak.';

                $jenisPesan = 'success';

            } else {
                $pesan = 'Status pesanan gagal diperbarui.';
                $jenisPesan = 'error';
            }
        }
    }
}

// ======================================
// AMBIL DATA TRANSAKSI
// ======================================
$stmt = $pdo->query("
    SELECT
        kode_pesanan,
        nama_pengunjung,
        email,
        no_hp,
        jumlah_tiket,
        total_harga,
        status,
        tgl_pesan,
        bukti_pembayaran,
        tgl_pembayaran
    FROM transactions
    ORDER BY tgl_pesan DESC
");

$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil detail semua destinasi
$stmtDetail = $pdo->prepare("
    SELECT
        ti.id_item,
        ti.tgl_kunjungan,
        ti.jumlah_tiket,
        ti.harga_satuan,
        t.nama_paket,
        t.tipe_hari,
        v.nama_venue
    FROM transaction_items ti
    JOIN tickets t ON ti.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE ti.kode_pesanan = ?
    ORDER BY ti.id_item ASC
");

// Untuk transaksi lama
$stmtLama = $pdo->prepare("
    SELECT
        tr.tgl_kunjungan,
        tr.jumlah_tiket,
        t.nama_paket,
        t.tipe_hari,
        v.nama_venue
    FROM transactions tr
    JOIN tickets t ON tr.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE tr.kode_pesanan = ?
    LIMIT 1
");

function rupiahTransaksi($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Transaksi - Jelajah Tiket</title>

<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

.adm-content { color: #263b32; }

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}

.topbar h1 {
    font-size: 24px;
    color: #207458;
}

.admin-name {
    color: #888;
    font-size: 13px;
}

.subtitle {
    color: #888;
    font-size: 13px;
    margin-bottom: 25px;
}

.table-card {
    background: white;
    padding: 22px;
    border: 1px solid #e5ebe7;
    border-radius: 9px;
    box-shadow: 0 3px 7px #00000010;
}

.table-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.table-top h2 {
    font-size: 18px;
    color: #207458;
}

.search {
    padding: 11px 14px;
    border: 1px solid #d8e0da;
    border-radius: 7px;
    outline: none;
    width: 250px;
    max-width: 100%;
}

.search:focus { border-color: #207458; }

.table-wrap { overflow-x: auto; }

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1250px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0ec;
    font-size: 13px;
    vertical-align: top;
}

th {
    background: #f8faf7;
    color: #718078;
}

.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.status-menunggu { background: #fff2d8; color: #956800; }
.status-validasi { background: #e5efff; color: #315e9c; }
.status-sukses   { background: #e2f3e6; color: #27613a; }
.status-gagal    { background: #fde8e8; color: #a52d2d; }

.btn-bukti {
    display: inline-block;
    padding: 8px 12px;
    background: #e8f0e9;
    color: #365b45;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
}

.aksi-validasi {
    display: flex;
    gap: 7px;
}

.aksi-validasi button {
    border: none;
    padding: 9px 11px;
    border-radius: 7px;
    cursor: pointer;
    color: white;
    font-size: 12px;
    font-weight: bold;
}

.btn-terima { background: #36804d; }
.btn-tolak  { background: #bd4949; }

.aksi-validasi button:hover { opacity: .85; }

.pesan {
    padding: 14px 18px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

.success { background: #e2f3e6; color: #27613a; }
.error   { background: #fde8e8; color: #a52d2d; }

.empty {
    text-align: center;
    padding: 25px;
    color: #89958e;
}

.tanpa-bukti {
    color: #9a9a9a;
    font-size: 12px;
}

.rincian-item {
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf0ec;
    white-space: normal;
    min-width: 220px;
    line-height: 1.6;
}

.rincian-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

/* ICON PADA BAGIAN TRANSAKSI */
.topbar h1 i {
    margin-right: 10px;
}

.table-top h2 i {
    margin-right: 8px;
    color: #36804d;
}

.btn-bukti i {
    margin-right: 5px;
}

.btn-terima i,
.btn-tolak i {
    margin-right: 4px;
}

.pesan i {
    margin-right: 7px;
}

@media (max-width: 768px) {
    .table-card {
        padding: 14px;
    }

    .topbar h1 {
        font-size: 21px;
    }

    .search {
        width: 100%;
    }
}
</style>
</head>

<body>

<?php $menuAktif = 'transaksi'; require __DIR__ . '/_sidebar.php'; ?>

<main class="adm-content">

    <div class="topbar">
        <h1><i class="fa-solid fa-receipt"></i> Kelola Transaksi</h1>
        <p class="admin-name">Halo, <?= e($namaAdmin) ?></p>
    </div>

    <p class="subtitle">
        Periksa bukti pembayaran dan kelola pesanan pengunjung.
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan <?= e($jenisPesan) ?>">
            <?php if ($jenisPesan === 'success'): ?>
                <i class="fa-solid fa-circle-check"></i>
            <?php else: ?>
                <i class="fa-solid fa-circle-exclamation"></i>
            <?php endif; ?>
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="table-card">

        <div class="table-top">
            <h2><i class="fa-solid fa-list-check"></i> Daftar Pesanan</h2>

            <input
                type="text"
                id="search"
                class="search"
                placeholder="Cari pesanan..."
            >
        </div>

        <div class="table-wrap">

            <table id="tabelTransaksi">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Pesanan</th>
                        <th>Nama Pengunjung</th>
                        <th>Rincian Destinasi</th>
                        <th>Jumlah Tiket</th>
                        <th>Total Harga</th>
                        <th>Bukti Transfer</th>
                        <th>Status</th>
                        <th>Validasi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($transaksi)): ?>

                    <tr>
                        <td colspan="9" class="empty">
                            <i class="fa-solid fa-inbox"></i>
                            Belum ada transaksi.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($transaksi as $i => $row): ?>

                        <?php
                        $stmtDetail->execute([$row['kode_pesanan']]);
                        $detail = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

                        // Kompatibilitas transaksi lama
                        if (empty($detail)) {
                            $stmtLama->execute([$row['kode_pesanan']]);
                            $detail = $stmtLama->fetchAll(PDO::FETCH_ASSOC);
                        }

                        $statusClass = 'status-menunggu';

                        if ($row['status'] === 'Menunggu Validasi') {
                            $statusClass = 'status-validasi';
                        } elseif ($row['status'] === 'Dikonfirmasi') {
                            $statusClass = 'status-sukses';
                        } elseif (
                            $row['status'] === 'Ditolak' ||
                            $row['status'] === 'Kedaluwarsa' ||
                            $row['status'] === 'Dibatalkan'
                        ) {
                            $statusClass = 'status-gagal';
                        }
                        ?>

                        <tr>

                            <td><?= $i + 1 ?></td>

                            <td><?= e($row['kode_pesanan']) ?></td>

                            <td>
                                <?= e($row['nama_pengunjung']) ?>
                                <br>
                                <small><?= e($row['email']) ?></small>
                                <br>
                                <small><?= e($row['no_hp']) ?></small>
                            </td>

                            <td>
                                <?php if (!empty($detail)): ?>

                                    <?php foreach ($detail as $d): ?>

                                        <div class="rincian-item">
                                            <strong><?= e($d['nama_venue']) ?></strong>
                                            <br>
                                            Paket: <?= e($d['nama_paket']) ?>
                                            <br>
                                            Tipe: <?= e(ucfirst($d['tipe_hari'])) ?>
                                            <br>
                                            Tanggal: <?= e(tgl_id($d['tgl_kunjungan'])) ?>
                                            <br>
                                            Jumlah: <?= (int)$d['jumlah_tiket'] ?> tiket
                                        </div>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <span class="tanpa-bukti">
                                        Detail destinasi tidak ditemukan
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td><?= number_format((int)$row['jumlah_tiket']) ?></td>

                            <td><?= rupiahTransaksi($row['total_harga']) ?></td>

                            <td>
                                <?php if (!empty($row['bukti_pembayaran'])): ?>

                                    <a
                                        class="btn-bukti"
                                        href="<?= BASE ?>transaksi/<?= e($row['bukti_pembayaran']) ?>"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <i class="fa-solid fa-image"></i>
                                        Lihat Bukti
                                    </a>

                                <?php else: ?>

                                    <span class="tanpa-bukti">Belum upload</span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="status <?= $statusClass ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>

                            <td>

                                <?php if (
                                    $row['status'] === 'Menunggu Validasi' &&
                                    !empty($row['bukti_pembayaran'])
                                ): ?>

                                    <div class="aksi-validasi">

                                        <form method="POST" onsubmit="return confirm('Terima pembayaran ini?')">
                                            <input type="hidden" name="kode_pesanan" value="<?= e($row['kode_pesanan']) ?>">
                                            <input type="hidden" name="aksi" value="terima">
                                            <button type="submit" class="btn-terima">
                                                <i class="fa-solid fa-check"></i>
                                                Terima
                                            </button>
                                        </form>

                                        <form method="POST" onsubmit="return confirm('Tolak pembayaran ini?')">
                                            <input type="hidden" name="kode_pesanan" value="<?= e($row['kode_pesanan']) ?>">
                                            <input type="hidden" name="aksi" value="tolak">
                                            <button type="submit" class="btn-tolak">
                                                <i class="fa-solid fa-xmark"></i>
                                                Tolak
                                            </button>
                                        </form>

                                    </div>

                                <?php else: ?>

                                    <span class="tanpa-bukti">Tidak ada aksi</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</main>

</div>

<script>
document.getElementById('search').addEventListener('input', function () {

    const keyword = this.value.toLowerCase();

    document.querySelectorAll('#tabelTransaksi tbody tr').forEach(function (row) {
        row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
    });

});
</script>

</body>
</html>
