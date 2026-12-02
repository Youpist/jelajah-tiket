<?php
require_once '../includes/db.php';
wajib_login();

$idUser = (int)$_SESSION['user']['id'];

// Ambil isi keranjang
$stmt = $pdo->prepare("
    SELECT
        c.id_keranjang,
        c.id_paket,
        t.id_venue,
        c.tgl_kunjungan,
        c.jumlah_tiket,
        c.jumlah_orang,
        t.nama_paket,
        t.tipe_hari,
        t.harga,
        t.kapasitas_standar,
        t.kapasitas_maks,
        t.biaya_tamu_tambahan,
        v.nama_venue,
        v.lokasi
    FROM cart_items c
    JOIN tickets t ON c.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE c.id_user = ?
    ORDER BY c.tgl_ditambahkan DESC
");
$stmt->execute([$idUser]);
$keranjang = $stmt->fetchAll();

if (!$keranjang) {
    header('Location: keranjang.php');
    exit;
}

$totalHarga = 0;
$kuotaBermasalah = false;

foreach ($keranjang as $i => $item) {
    $subtotal = hitungTotalItem($item);
    $totalHarga += $subtotal;

    $keranjang[$i]['tenda'] = $item['kapasitas_maks'] !== null;
    $keranjang[$i]['subtotal'] = $subtotal;
    $keranjang[$i]['lebih'] = tamuTambahan($item);

    // Cek sisa kuota tiap paket pada tanggal kunjungan
    $sisa = sisaKuota($pdo, (int)$item['id_paket'], $item['tgl_kunjungan']);
    $keranjang[$i]['sisa'] = $sisa;
    $keranjang[$i]['kurang'] = ((int)$item['jumlah_tiket'] > $sisa);

    if ($keranjang[$i]['kurang']) {
        $kuotaBermasalah = true;
    }
}

// Pesan error dari proses.php (kalau kuota habis saat pesanan disimpan)
$pesanError = '';
if (($_GET['pesan'] ?? '') === 'kuota') {
    $pesanError = 'Kuota salah satu tiket sudah berubah dan tidak mencukupi. Silakan periksa keranjang.';
}

$judul = 'Checkout';
require_once '../includes/header.php';
?>

<style>
.co-wrap { max-width: 900px; margin: 28px auto; padding: 0 16px; }

.co-card {
    background: #fff;
    border-radius: 20px;
    padding: 24px;
    box-shadow: 0 4px 24px rgba(31, 111, 80, 0.08);
    margin-bottom: 20px;
}
.co-title {
    display: flex; align-items: center; gap: 12px;
    font-size: 22px; font-weight: 700; color: #1f6f50; margin: 0;
}
.co-title i { font-size: 24px; }
.co-sub { color: #6b7280; font-size: 13px; margin: 6px 0 18px; }

.co-alert {
    display: flex; align-items: flex-start; gap: 10px;
    background: #fde8e8; color: #b00020;
    padding: 12px 14px; border-radius: 12px;
    font-size: 14px; margin-bottom: 16px;
}

.co-item {
    display: flex; align-items: center; gap: 16px;
    padding: 14px; margin-bottom: 12px;
    background: #f9fbfa; border: 1px solid #e5efe9; border-radius: 16px;
}
.co-item.kurang { border-color: #f5b5b5; background: #fff7f7; }
.co-info { flex: 1; min-width: 0; }
.co-info h3 { margin: 0 0 4px; font-size: 16px; color: #1f2937; }
.co-meta { font-size: 12px; color: #6b7280; margin: 2px 0; }
.co-meta i { color: #1f6f50; width: 14px; }
.co-kuota-habis { color: #dc2626; font-weight: 600; }
.co-sub-harga { text-align: right; min-width: 120px; }
.co-sub-harga small { display: block; color: #6b7280; font-size: 12px; }
.co-sub-harga strong { color: #1f6f50; font-size: 16px; }

.co-total {
    display: flex; justify-content: space-between; align-items: center;
    margin-top: 18px; padding-top: 18px; border-top: 1px solid #e5efe9;
}
.co-total .label { color: #374151; font-weight: 600; }
.co-total .amount { font-size: 20px; font-weight: 700; color: #1f2937; }

.co-form label {
    display: block; margin: 14px 0 6px;
    font-size: 13px; font-weight: 600; color: #374151;
}
.co-form input {
    width: 100%; padding: 12px 14px;
    border: 1px solid #d9e6df; border-radius: 12px;
    background: #f9fbfa; font-size: 14px; font-family: inherit;
    outline: none; transition: border-color .15s, box-shadow .15s;
}
.co-form input:focus {
    border-color: #1f6f50; background: #fff;
    box-shadow: 0 0 0 3px rgba(31, 111, 80, .12);
}

.co-actions { display: flex; gap: 12px; margin-top: 22px; flex-wrap: wrap; }
.co-btn {
    display: inline-flex; align-items: center; gap: 8px;
    background: #1f6f50; color: #fff; border: none; cursor: pointer;
    padding: 12px 24px; border-radius: 12px;
    font-weight: 600; font-size: 14px; font-family: inherit; text-decoration: none;
}
.co-btn:hover { background: #17573f; }
.co-btn:disabled { opacity: .5; cursor: not-allowed; }
.co-btn-outline { background: #fff; color: #1f6f50; border: 1px solid #cfe0d6; }
.co-btn-outline:hover { background: #e6f2ec; }

@media (max-width: 640px) {
    .co-item { flex-wrap: wrap; }
    .co-sub-harga { text-align: left; }
    .co-btn { width: 100%; justify-content: center; }
}
</style>

<main class="co-wrap">

    <?php if ($pesanError): ?>
        <div class="co-alert"><i class="fa-solid fa-circle-exclamation"></i> <?= e($pesanError) ?></div>
    <?php endif; ?>

    <div class="co-card">
        <h2 class="co-title"><i class="fa-regular fa-credit-card"></i> Checkout Pesanan</h2>
        <p class="co-sub">Periksa kembali ringkasan pesanan sebelum melanjutkan.</p>

        <?php if ($kuotaBermasalah): ?>
            <div class="co-alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                Ada tiket yang jumlahnya melebihi sisa kuota. Kurangi jumlahnya di keranjang dulu.
            </div>
        <?php endif; ?>

        <?php foreach ($keranjang as $item): ?>
            <?php $satuan = $item['tenda'] ? 'tenda' : 'tiket'; ?>
            <div class="co-item <?= $item['kurang'] ? 'kurang' : '' ?>">
                <div class="co-info">
                    <h3><?= e($item['nama_venue']) ?></h3>
                    <p class="co-meta"><i class="fa-solid fa-location-dot"></i> <?= e($item['lokasi']) ?></p>
                    <p class="co-meta">
                        <i class="fa-solid fa-ticket"></i>
                        <?= e($item['nama_paket']) ?> (<?= e(labelTipeHari($item['tipe_hari'])) ?>)
                    </p>
                    <p class="co-meta">
                        <i class="fa-regular fa-calendar"></i>
                        <?= date('d-m-Y', strtotime($item['tgl_kunjungan'])) ?>
                        &middot; <?= (int)$item['jumlah_tiket'] ?> <?= $satuan ?>
                        <?php if ($item['tenda']): ?>
                            &middot; <?= (int)$item['jumlah_orang'] ?> orang
                        <?php endif; ?>
                    </p>
                    <?php if ($item['tenda'] && $item['lebih'] > 0): ?>
                        <p class="co-meta">
                            <i class="fa-solid fa-user-plus"></i>
                            Tamu tambahan <?= (int)$item['lebih'] ?> orang
                            &times; <?= rp($item['biaya_tamu_tambahan']) ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($item['kurang']): ?>
                        <p class="co-meta co-kuota-habis">
                            <i class="fa-solid fa-triangle-exclamation" style="color:#dc2626;"></i>
                            Sisa kuota hanya <?= (int)$item['sisa'] ?> <?= $satuan ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="co-sub-harga">
                    <small>Subtotal</small>
                    <strong><?= rp($item['subtotal']) ?></strong>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="co-total">
            <span class="label">Total Pembayaran</span>
            <span class="amount"><?= rp($totalHarga) ?></span>
        </div>
    </div>

    <div class="co-card">
        <h2 class="co-title"><i class="fa-regular fa-id-card"></i> Data Pengunjung</h2>
        <p class="co-sub">Isi data pengunjung untuk e-tiket.</p>

        <form action="proses.php" method="POST" class="co-form">

            <label for="nama_pengunjung">Nama Pengunjung</label>
            <input
                type="text"
                id="nama_pengunjung"
                name="nama_pengunjung"
                value="<?= e($_SESSION['user']['nama'] ?? '') ?>"
                required
            >

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>

            <label for="no_hp">Nomor HP</label>
            <input type="text" id="no_hp" name="no_hp" maxlength="15" required>

            <div class="co-actions">
                <a href="keranjang.php" class="co-btn co-btn-outline">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Keranjang
                </a>
                <button type="submit" class="co-btn" <?= $kuotaBermasalah ? 'disabled' : '' ?>>
                    Buat Pesanan <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>

        </form>
    </div>

</main>

</body>
</html>
