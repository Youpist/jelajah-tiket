<?php
require_once '../includes/db.php';
wajib_login();

$idUser = (int)($_SESSION['user']['id'] ?? 0);
$kode   = trim($_GET['kode'] ?? '');

if ($kode === '') {
    exit('Kode pesanan tidak ditemukan.');
}

// Struk hanya untuk pesanan milik user yang sudah dikonfirmasi
$stmt = $pdo->prepare("
    SELECT kode_pesanan, nama_pengunjung, email, no_hp,
           total_harga, jumlah_tiket, status, tgl_pesan, tgl_pembayaran
    FROM transactions
    WHERE kode_pesanan = ?
      AND id_user = ?
      AND status = 'Dikonfirmasi'
    LIMIT 1
");
$stmt->execute([$kode, $idUser]);
$trx = $stmt->fetch();

if (!$trx) {
    exit('Struk belum tersedia atau pesanan tidak valid.');
}

// Detail paket dalam pesanan
$stmt = $pdo->prepare("
    SELECT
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
$stmt->execute([$kode]);
$items = $stmt->fetchAll();

// Kompatibilitas pesanan lama: paket disimpan langsung di tabel transactions
if (!$items) {
    $stmt = $pdo->prepare("
        SELECT
            tr.tgl_kunjungan,
            tr.jumlah_tiket,
            t.harga AS harga_satuan,
            t.nama_paket,
            t.tipe_hari,
            v.nama_venue
        FROM transactions tr
        JOIN tickets t ON tr.id_paket = t.id_paket
        JOIN venues v ON t.id_venue = v.id_venue
        WHERE tr.kode_pesanan = ?
        LIMIT 1
    ");
    $stmt->execute([$kode]);
    $items = $stmt->fetchAll();
}

// Total harga di database sudah termasuk biaya tamu tambahan (tenda),
// jadi selisihnya ditampilkan sebagai baris tersendiri.
$subtotalItem = 0;
foreach ($items as $it) {
    $subtotalItem += (float)$it['harga_satuan'] * (int)$it['jumlah_tiket'];
}
$biayaLain = $items ? (float)$trx['total_harga'] - $subtotalItem : 0;

$tglBayar = $trx['tgl_pembayaran'] ?: $trx['tgl_pesan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk <?= e($trx['kode_pesanan']) ?> - Jelajah Tiket</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 28px 14px;
            background: #f2f4f3;
            font-family: Arial, sans-serif;
            color: #1f2937;
        }

        .wrap { max-width: 400px; margin: 0 auto; }

        #struk {
            background: #fff;
            padding: 26px 22px;
            border-radius: 14px;
        }

        .logo { display: block; height: 42px; margin: 0 auto 6px; }
        .brand { text-align: center; font-size: 20px; font-weight: 700; color: #1f6f50; }
        .sub { text-align: center; font-size: 12px; color: #6b7280; margin-top: 2px; }

        .garis { border-top: 2px dashed #d1d5db; margin: 14px 0; }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            font-size: 13px;
            margin: 7px 0;
        }
        .baris span:first-child { color: #6b7280; }
        .baris span:last-child { text-align: right; font-weight: 600; }

        .item { margin: 10px 0; }
        .item .nama { font-size: 14px; font-weight: 700; color: #1f6f50; }
        .item .paket { font-size: 12px; color: #6b7280; margin: 2px 0 4px; }

        .total { font-size: 16px; }
        .total span:last-child { color: #1f6f50; }

        .lunas {
            text-align: center;
            margin-top: 14px;
            padding: 8px;
            border: 2px solid #1f6f50;
            border-radius: 8px;
            color: #1f6f50;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .terima {
            text-align: center;
            font-size: 11px;
            color: #9ca3af;
            margin-top: 12px;
        }

        .aksi { margin-top: 16px; display: flex; flex-direction: column; gap: 10px; }

        .btn {
            display: block;
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-hijau { background: #1f6f50; color: #fff; }
        .btn-hijau:hover { background: #185a41; }
        .btn-putih { background: #fff; color: #1f6f50; border: 1px solid #cfe0d6; }
    </style>
</head>
<body>

<div class="wrap">

    <div id="struk">
        <img class="logo" src="<?= BASE ?>img/logo.png" alt="Jelajah Tiket">
        <div class="brand">Jelajah Tiket</div>
        <div class="sub">Struk Pembayaran</div>

        <div class="garis"></div>

        <div class="baris"><span>Kode Pesanan</span><span><?= e($trx['kode_pesanan']) ?></span></div>
        <div class="baris"><span>Tanggal Bayar</span><span><?= e(date('d/m/Y H:i', strtotime($tglBayar))) ?></span></div>
        <div class="baris"><span>Nama</span><span><?= e($trx['nama_pengunjung']) ?></span></div>
        <div class="baris"><span>Email</span><span><?= e($trx['email']) ?></span></div>

        <div class="garis"></div>

        <?php foreach ($items as $it): ?>
            <div class="item">
                <div class="nama"><?= e($it['nama_venue']) ?></div>
                <div class="paket">
                    <?= e($it['nama_paket']) ?> (<?= e(labelTipeHari($it['tipe_hari'])) ?>)
                    &middot; Kunjungan <?= e(date('d/m/Y', strtotime($it['tgl_kunjungan']))) ?>
                </div>
                <div class="baris">
                    <span><?= (int)$it['jumlah_tiket'] ?> x <?= e(rp($it['harga_satuan'])) ?></span>
                    <span><?= e(rp($it['harga_satuan'] * $it['jumlah_tiket'])) ?></span>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (!$items): ?>
            <div class="item">
                <div class="paket">Rincian paket tidak tersedia untuk pesanan ini.</div>
            </div>
        <?php endif; ?>

        <?php if ($biayaLain > 0): ?>
            <div class="baris"><span>Biaya tamu tambahan</span><span><?= e(rp($biayaLain)) ?></span></div>
        <?php endif; ?>

        <div class="garis"></div>

        <div class="baris"><span>Jumlah Tiket</span><span><?= (int)$trx['jumlah_tiket'] ?> tiket</span></div>
        <div class="baris total"><span>Total</span><span><?= e(rp($trx['total_harga'])) ?></span></div>

        <div class="lunas">LUNAS</div>
        <div class="terima">Terima kasih sudah memesan di Jelajah Tiket</div>
    </div>

    <div class="aksi">
        <button type="button" class="btn btn-hijau" id="btnDownload">Download Struk</button>
        <a class="btn btn-putih" href="<?= BASE ?>transaksi/riwayat.php">Kembali ke Riwayat</a>
    </div>

</div>

<script>
document.getElementById('btnDownload').addEventListener('click', function () {
    var btn = this;
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    html2canvas(document.getElementById('struk'), {
        scale: 2,
        backgroundColor: '#ffffff',
        useCORS: true
    }).then(function (canvas) {
        var link = document.createElement('a');
        link.download = 'struk-<?= e($trx['kode_pesanan']) ?>.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    }).catch(function () {
        alert('Struk gagal dibuat. Coba lagi.');
    }).finally(function () {
        btn.disabled = false;
        btn.textContent = 'Download Struk';
    });
});
</script>

</body>
</html>
