<?php
require_once '../includes/db.php';
wajib_login();

$idUser = (int)($_SESSION['user']['id'] ?? 0);

// Ambil seluruh pesanan milik user
$stmt = $pdo->prepare("
    SELECT
        tr.kode_pesanan,
        tr.jumlah_tiket,
        tr.total_harga,
        tr.status,
        tr.tgl_pesan
    FROM transactions tr
    WHERE tr.id_user = ?
    ORDER BY tr.tgl_pesan DESC
");

$stmt->execute([$idUser]);
$riwayat = $stmt->fetchAll();

// Ambil detail destinasi untuk setiap pesanan
$stmtDetail = $pdo->prepare("
    SELECT
        ti.id_item,
        ti.tgl_kunjungan,
        ti.jumlah_tiket,
        ti.harga_satuan,
        t.nama_paket,
        t.tipe_hari,
        v.nama_venue,
        v.lokasi
    FROM transaction_items ti
    JOIN tickets t ON ti.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE ti.kode_pesanan = ?
    ORDER BY ti.id_item ASC
");

$stmtLama = $pdo->prepare("
    SELECT
        tr.tgl_kunjungan,
        tr.jumlah_tiket,
        t.nama_paket,
        t.tipe_hari,
        v.nama_venue,
        v.lokasi
    FROM transactions tr
    LEFT JOIN tickets t ON tr.id_paket = t.id_paket
    LEFT JOIN venues v ON t.id_venue = v.id_venue
    WHERE tr.kode_pesanan = ?
    LIMIT 1
");

// Warna label status
function kelasStatus($status) {
    $s = strtolower((string)$status);
    if (preg_match('/konfirm|lunas|berhasil|selesai|dibayar/', $s)) return 'st-hijau';
    if (preg_match('/menunggu|pending|proses/', $s))                return 'st-oranye';
    if (preg_match('/batal|gagal|expired|kadaluarsa|ditolak/', $s)) return 'st-merah';
    return 'st-abu';
}

function ikonStatus($kelas) {
    return [
        'st-hijau'  => 'fa-circle-check',
        'st-oranye' => 'fa-clock',
        'st-merah'  => 'fa-circle-xmark',
        'st-abu'    => 'fa-circle-info',
    ][$kelas] ?? 'fa-circle-info';
}

$judul = 'Riwayat Pesanan';
require_once '../includes/header.php';
?>

<style>
    .rw-wrap {
        max-width: 1000px;
        margin: 28px auto;
        padding: 0 16px;
    }

    .rw-card {
        background: #fff;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 4px 24px rgba(31, 111, 80, 0.08);
    }

    .rw-title {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 22px;
        font-weight: 700;
        color: #1f6f50;
        margin: 0;
    }

    .rw-title i {
        font-size: 26px;
    }

    .rw-sub {
        color: #6b7280;
        font-size: 13px;
        margin: 6px 0 18px;
    }

    .rw-scroll {
        overflow-x: auto;
        border-radius: 14px;
    }

    .rw-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 720px;
    }

    .rw-table thead th {
        background: #e6f2ec;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
        text-align: left;
        padding: 12px 16px;
    }

    .rw-table thead th:first-child {
        border-radius: 12px 0 0 12px;
    }

    .rw-table thead th:last-child {
        border-radius: 0 12px 12px 0;
    }

    .rw-table tbody td {
        padding: 14px 16px;
        font-size: 14px;
        color: #1f2937;
        border-bottom: 1px solid #eef3f0;
        vertical-align: top;
    }

    .rw-table tbody tr:last-child td {
        border-bottom: none;
    }

    .rw-table tbody tr:hover {
        background: #f9fbfa;
    }

    .rw-kode {
        display: block;
        font-size: 12px;
        color: #6b7280;
        margin-top: 2px;
    }

    .rw-dest strong {
        display: block;
    }

    .rw-dest small {
        color: #6b7280;
        font-size: 12px;
    }

    .rw-dest div+div {
        margin-top: 8px;
    }

    .rw-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .st-hijau {
        background: #e0f3e8;
        color: #1f6f50;
    }

    .st-oranye {
        background: #fdecd3;
        color: #b45309;
    }

    .st-merah {
        background: #fde8e8;
        color: #dc2626;
    }

    .st-abu {
        background: #eef0f2;
        color: #4b5563;
    }

    .rw-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 10px;
        border: 1px solid #cfe0d6;
        background: #fff;
        color: #1f2937;
        font-size: 13px;
        text-decoration: none;
        white-space: nowrap;
        transition: background .15s;
    }

    .rw-btn:hover {
        background: #e6f2ec;
    }

    .rw-empty {
        text-align: center;
        padding: 30px 10px;
        color: #6b7280;
    }

    .rw-empty i {
        font-size: 42px;
        color: #9fcdb5;
        margin-bottom: 10px;
    }
</style>

<main class="rw-wrap">
    <div class="rw-card">

        <h2 class="rw-title"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</h2>
        <p class="rw-sub">Lihat semua transaksi pembelian tiket Anda di sini.</p>

        <?php if ($riwayat): ?>

        <div class="rw-scroll">
            <table class="rw-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Destinasi</th>
                        <th>Jumlah Tiket</th>
                        <th>Total Pembayaran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>

                    <?php foreach ($riwayat as $r): ?>

                    <?php
                $stmtDetail->execute([$r['kode_pesanan']]);
                $detail = $stmtDetail->fetchAll();

                // Kompatibilitas transaksi lama
                if (empty($detail)) {
                    $stmtLama->execute([$r['kode_pesanan']]);
                    $detail = $stmtLama->fetchAll();
                }

                $kelas = kelasStatus($r['status']);
                ?>

                    <tr>
                        <td>
                            <?= e(tgl_id($r['tgl_pesan'])) ?>
                            <span class="rw-kode"><?= e($r['kode_pesanan']) ?></span>
                        </td>

                        <td class="rw-dest">
                            <?php foreach ($detail as $d): ?>
                            <div>
                                <strong><?= e($d['nama_venue']) ?></strong>
                                <small>
                                    <?= e($d['nama_paket']) ?> (<?= e(ucfirst($d['tipe_hari'] ?? '-')) ?>)
                                    &middot; Kunjungan:
                                    <?= e(!empty($d['tgl_kunjungan']) ? tgl_id($d['tgl_kunjungan']) : '-') ?>
                                </small>
                            </div>
                            <?php endforeach; ?>
                        </td>

                        <td><?= (int)$r['jumlah_tiket'] ?> tiket</td>

                        <td><strong><?= rp($r['total_harga']) ?></strong></td>

                        <td>
                            <span class="rw-status <?= $kelas ?>">
                                <i class="fa-solid <?= ikonStatus($kelas) ?>"></i>
                                <?= e(ucfirst($r['status'])) ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($r['status'] === 'Dikonfirmasi'): ?>

                            <a class="rw-btn" href="tiket-saya.php?kode=<?= urlencode($r['kode_pesanan']) ?>">
                                <i class="fa-solid fa-ticket"></i> Lihat Tiket
                            </a>

                            <?php else: ?>

                            <a class="rw-btn" href="pembayaran.php?kode=<?= urlencode($r['kode_pesanan']) ?>">
                                Lihat Detail <i class="fa-solid fa-chevron-right"></i>
                            </a>

                            <?php endif; ?>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>
        </div>

        <?php else: ?>

        <div class="rw-empty">
            <i class="fa-solid fa-ticket"></i>
            <p>Belum ada riwayat pemesanan tiket.</p>
        </div>

        <?php endif; ?>

    </div>
</main>

</body>

</html>