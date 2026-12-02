
<?php
require_once '../includes/db.php';
wajib_login();

$idUser = (int)$_SESSION['user']['id'];
$kode = trim($_GET['kode'] ?? '');

if ($kode === '') {
    exit('Kode pesanan tidak ditemukan.');
}

// Pastikan transaksi milik user dan sudah dikonfirmasi
$stmt = $pdo->prepare("
    SELECT kode_pesanan, nama_pengunjung, total_harga, status
    FROM transactions
    WHERE kode_pesanan = ?
      AND id_user = ?
      AND status = 'Dikonfirmasi'
    LIMIT 1
");

$stmt->execute([$kode, $idUser]);
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    exit('Tiket belum tersedia atau pesanan tidak valid.');
}

// Ambil detail paket dalam transaksi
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

$stmtDetail->execute([$kode]);
$detail = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

if (!$detail) {
    exit('Detail tiket tidak ditemukan.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tiket Saya - Jelajah Tiket</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    background: #f3f5f8;
    font-family: Arial, sans-serif;
    color: #243247;
}

.container {
    max-width: 750px;
    margin: auto;
}

.header {
    text-align: center;
    margin-bottom: 25px;
}

.header h1 {
    margin-bottom: 8px;
}

.header p {
    color: #68778a;
}

.ticket {
    background: white;
    border-radius: 16px;
    margin-bottom: 22px;
    overflow: hidden;
    box-shadow: 0 4px 18px rgba(0,0,0,0.06);
}

.ticket-top {
    background: #183b63;
    color: white;
    padding: 22px;
}

.ticket-top h2 {
    margin: 0 0 8px;
}

.ticket-top p {
    margin: 5px 0;
}

.ticket-body {
    padding: 22px;
}

.info {
    margin-bottom: 18px;
}

.info small {
    display: block;
    color: #7b8796;
    margin-bottom: 5px;
}

.info strong {
    font-size: 16px;
}

.ticket-divider {
    border-top: 2px dashed #d5dce5;
    margin: 18px 0;
}

/* QR CODE */
.qr-section {
    text-align: center;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px dashed #d5dce5;
}

.qr-code {
    display: flex;
    justify-content: center;
    margin: 15px auto;
}

.qr-section small {
    color: #64748b;
}

.qr-kode {
    font-weight: bold;
    letter-spacing: 1px;
    font-size: 13px;
}

.footer {
    text-align: center;
    padding: 18px;
    color: #64748b;
    font-size: 13px;
}

.actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin: 25px 0;
}

.btn {
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.btn-print {
    background: #183b63;
    color: white;
}

.btn-back {
    background: white;
    color: #183b63;
    border: 1px solid #d5dce5;
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .actions,
    .header p {
        display: none;
    }

    .ticket {
        box-shadow: none;
        border: 1px solid #ddd;
        page-break-inside: avoid;
    }

    .qr-section {
        break-inside: avoid;
    }
}
</style>
</head>

<body>
<div class="container">

    <div class="header">
        <h1>🎟 Tiket Saya</h1>
        <p>Jelajah Tiket — Simpan dan tunjukkan tiket ini saat kunjungan.</p>
    </div>

    <?php foreach ($detail as $d): ?>
    <div class="ticket">

        <div class="ticket-top">
            <h2><?= e($d['nama_venue']) ?></h2>
            <p><?= e($d['lokasi']) ?></p>
            <p>
                Kode Pesanan:
                <strong><?= e($transaksi['kode_pesanan']) ?></strong>
            </p>
        </div>

        <div class="ticket-body">

            <div class="info">
                <small>Nama Pengunjung</small>
                <strong><?= e($transaksi['nama_pengunjung']) ?></strong>
            </div>

            <div class="info">
                <small>Paket</small>
                <strong>
                    <?= e($d['nama_paket']) ?>
                    (<?= e(ucfirst($d['tipe_hari'] ?? '-')) ?>)
                </strong>
            </div>

            <div class="info">
                <small>Tanggal Kunjungan</small>
                <strong><?= e(tgl_id($d['tgl_kunjungan'])) ?></strong>
            </div>

            <div class="info">
                <small>Jumlah Tiket</small>
                <strong><?= (int)$d['jumlah_tiket'] ?> tiket</strong>
            </div>

            <div class="info">
                <small>Harga Paket</small>
                <strong>
                Rp <?= number_format((float)$d['harga_satuan'], 0, ',', '.') ?>
                </strong>
            </div>

            <div class="ticket-divider"></div>

            <div class="info">
                <small>Status</small>
                <strong style="color:green;">
                    Pembayaran Dikonfirmasi ✓
                </strong>
            </div>

            <!-- QR CODE -->
            <div class="qr-section">
                <div
                    id="qr-<?= (int)$d['id_item'] ?>"
                    class="qr-code"
                    data-kode="<?= e($transaksi['kode_pesanan']) ?>">
                </div>

                <small>Scan QR untuk identitas tiket</small>
                <p class="qr-kode">
                    <?= e($transaksi['kode_pesanan']) ?>
                </p>
            </div>

        </div>

        <div class="footer">
            Harap tunjukkan tiket ini kepada petugas saat memasuki lokasi.
        </div>

    </div>
    <?php endforeach; ?>

    <div class="actions">
        <button class="btn btn-print" onclick="window.print()">
            Cetak Tiket
        </button>

        <a class="btn btn-print" href="struk.php?kode=<?= urlencode($transaksi['kode_pesanan']) ?>">
            Download Struk
        </a>

        <a class="btn btn-back" href="riwayat.php">
            Kembali ke Riwayat
        </a>
    </div>

</div>

<!-- Library QR Code -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
document.querySelectorAll('.qr-code').forEach(function(element) {
    var kode = element.dataset.kode;

    new QRCode(element, {
        text: kode,
        width: 150,
        height: 150,
        colorDark: "#183b63",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
});
</script>

</body>
</html>
