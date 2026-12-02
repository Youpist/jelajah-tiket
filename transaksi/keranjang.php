<?php
require_once '../includes/db.php';
wajib_login();

$id_user = (int)$_SESSION['user']['id'];

// ======================================
// PROSES UPDATE / HAPUS KERANJANG
// ======================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update') {

        $jumlahData = $_POST['jumlah_tiket'] ?? [];

        foreach ($jumlahData as $id_item => $jumlah) {

            $id_item = (int)$id_item;
            $jumlah = (int)$jumlah;

            if ($id_item < 1 || $jumlah < 1 || $jumlah > 10) {
                continue;
            }

            // Cek sisa kuota untuk paket + tanggal item ini
            $cek = $pdo->prepare("
                SELECT id_paket, tgl_kunjungan
                FROM cart_items
                WHERE id_keranjang = ? AND id_user = ?
            ");
            $cek->execute([$id_item, $id_user]);
            $row = $cek->fetch();

            if (!$row) {
                continue;
            }

            if ($jumlah > sisaKuota($pdo, (int)$row['id_paket'], $row['tgl_kunjungan'])) {
                header('Location: keranjang.php?pesan=kuota');
                exit;
            }

            $stmt = $pdo->prepare("
                UPDATE cart_items
                SET jumlah_tiket = ?
                WHERE id_keranjang = ? AND id_user = ?
            ");

            $stmt->execute([$jumlah, $id_item, $id_user]);
        }

        header('Location: keranjang.php?pesan=diupdate');
        exit;
    }

    if ($aksi === 'hapus') {

        $id_item = (int)($_POST['id_item'] ?? 0);

        $stmt = $pdo->prepare("
            DELETE FROM cart_items
            WHERE id_keranjang = ? AND id_user = ?
        ");

        $stmt->execute([$id_item, $id_user]);

        header('Location: keranjang.php?pesan=dihapus');
        exit;
    }
}

// ======================================
// AMBIL ISI KERANJANG
// ======================================
$stmt = $pdo->prepare("
    SELECT
        c.id_keranjang,
        c.id_paket,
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
        v.lokasi,
        v.foto
    FROM cart_items c
    JOIN tickets t ON c.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE c.id_user = ?
    ORDER BY c.tgl_ditambahkan DESC
");

$stmt->execute([$id_user]);
$keranjang = $stmt->fetchAll();

$totalHarga = 0;

foreach ($keranjang as $i => $item) {
    $total = hitungTotalItem($item);
    $totalHarga += $total;

    $keranjang[$i]['tenda'] = $item['kapasitas_maks'] !== null;
    $keranjang[$i]['total'] = $total;
    $keranjang[$i]['lebih'] = tamuTambahan($item);
    $keranjang[$i]['sisa'] = sisaKuota($pdo, (int)$item['id_paket'], $item['tgl_kunjungan']);
}

$judul = 'Keranjang Belanja';

// Format tanggal Indonesia: Sab, 29 Nov 2025
function tglIndo($tgl) {
    $hari  = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
    $bulan = ['', 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($tgl);
    return $hari[date('w', $t)] . ', ' . date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

require_once '../includes/header.php';
?>

<style>
    .cart-wrap {
        max-width: 900px;
        margin: 28px auto;
        padding: 0 16px;
    }

    .cart-card {
        background: #fff;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 4px 24px rgba(31, 111, 80, 0.08);
    }

    .cart-title {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 22px;
        font-weight: 700;
        color: #1f6f50;
        margin: 0;
    }

    .cart-title i {
        font-size: 26px;
    }

    .cart-sub {
        color: #6b7280;
        font-size: 13px;
        margin: 6px 0 18px;
    }

    .alert-ok {
        background: #e6f2ec;
        color: #1f6f50;
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 14px;
        margin-bottom: 16px;
    }

    .alert-err {
        background: #fde8e8;
        color: #b00020;
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 14px;
        margin-bottom: 16px;
    }

    .cart-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 14px;
        margin-bottom: 12px;
        background: #f9fbfa;
        border: 1px solid #e5efe9;
        border-radius: 16px;
    }

    .cart-thumb {
        width: 84px;
        height: 64px;
        border-radius: 12px;
        flex-shrink: 0;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, #cfe7da, #9fcdb5);
        color: #1f6f50;
        font-size: 24px;
    }

    .cart-info {
        flex: 1;
        min-width: 0;
    }

    .cart-info h3 {
        margin: 0 0 4px;
        font-size: 16px;
        color: #1f2937;
    }

    .cart-meta {
        font-size: 12px;
        color: #6b7280;
        margin: 2px 0;
    }

    .cart-meta i {
        color: #1f6f50;
        width: 14px;
    }

    .cart-meta.habis,
    .cart-meta.habis i {
        color: #dc2626;
        font-weight: 600;
    }

    .cart-price {
        text-align: right;
        min-width: 110px;
    }

    .cart-price strong {
        display: block;
        font-size: 16px;
        color: #1f6f50;
    }

    .cart-price small {
        color: #6b7280;
        font-size: 12px;
    }

    .qty {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .qty button {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 1px solid #cfe0d6;
        background: #fff;
        color: #1f6f50;
        cursor: pointer;
        font-size: 12px;
    }

    .qty button:hover {
        background: #e6f2ec;
    }

    .qty button:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .qty input {
        width: 36px;
        text-align: center;
        border: none;
        background: transparent;
        font-size: 15px;
        font-weight: 600;
        color: #1f2937;
        -moz-appearance: textfield;
    }

    .qty input::-webkit-outer-spin-button,
    .qty input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .qty-tetap {
        min-width: 72px;
        text-align: center;
        font-size: 14px;
        font-weight: 600;
        color: #1f2937;
    }

    .btn-hapus {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: none;
        background: #fde8e8;
        color: #dc2626;
        cursor: pointer;
    }

    .btn-hapus:hover {
        background: #fbd0d0;
    }

    .cart-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 18px;
        padding-top: 18px;
        border-top: 1px solid #e5efe9;
    }

    .cart-total .label {
        color: #374151;
        font-weight: 600;
    }

    .cart-total .amount {
        font-size: 20px;
        font-weight: 700;
        color: #1f2937;
        margin-left: auto;
        margin-right: 24px;
    }

    .btn-bayar {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #1f6f50;
        color: #fff;
        text-decoration: none;
        padding: 11px 22px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
    }

    .btn-bayar:hover {
        background: #17573f;
    }

    .cart-empty {
        text-align: center;
        padding: 30px 10px;
        color: #6b7280;
    }

    .cart-empty i {
        font-size: 42px;
        color: #9fcdb5;
        margin-bottom: 10px;
    }

    @media (max-width: 640px) {
        .cart-item {
            flex-wrap: wrap;
        }

        .cart-price {
            text-align: left;
        }

        .cart-total .amount {
            margin-right: 0;
        }

        .btn-bayar {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<main class="cart-wrap">
    <div class="cart-card">

        <h2 class="cart-title"><i class="fa-solid fa-cart-shopping"></i> Keranjang Tiket</h2>
        <p class="cart-sub">Pastikan kembali destinasi dan jumlah tiket sebelum melanjutkan pembayaran.</p>

        <?php if (isset($_GET['pesan'])): ?>
        <?php if ($_GET['pesan'] === 'kuota'): ?>
        <div class="alert-err">Jumlah tiket melebihi sisa kuota pada tanggal tersebut.</div>
        <?php else: ?>
        <div class="alert-ok">
            <?php
                if ($_GET['pesan'] === 'ditambahkan') {
                    echo 'Tiket berhasil ditambahkan ke keranjang.';
                } elseif ($_GET['pesan'] === 'diupdate') {
                    echo 'Jumlah tiket berhasil diperbarui.';
                } elseif ($_GET['pesan'] === 'dihapus') {
                    echo 'Tiket berhasil dihapus dari keranjang.';
                }
                ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (!$keranjang): ?>

        <div class="cart-empty">
            <i class="fa-solid fa-cart-shopping"></i>
            <p>Keranjang kamu masih kosong.</p>
            <a href="../index.php" class="btn-bayar">Cari Destinasi</a>
        </div>

        <?php else: ?>

        <form method="POST" action="keranjang.php" id="formKeranjang">
            <input type="hidden" name="aksi" value="update">

            <?php foreach ($keranjang as $item): ?>
            <?php
                $sisa = (int)$item['sisa'];
                $batasMaks = max(1, min(10, $sisa));
                $satuan = $item['tenda'] ? 'tenda' : 'tiket';
                ?>
            <div class="cart-item">

                <div class="cart-thumb">
                    <?php if (!empty($item['foto'])): ?>
                    <img src="<?= e(BASE . ltrim($item['foto'], '/')) ?>" alt="<?= e($item['nama_venue']) ?>"
                        style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                    <?php else: ?>
                    <i class="fa-solid fa-mountain-sun"></i>
                    <?php endif; ?>
                </div>
                <div class="cart-info">
                    <h3><?= e($item['nama_venue']) ?></h3>
                    <p class="cart-meta"><i class="fa-solid fa-location-dot"></i> <?= e($item['lokasi']) ?></p>
                    <p class="cart-meta"><i class="fa-regular fa-calendar"></i> <?= tglIndo($item['tgl_kunjungan']) ?>
                    </p>
                    <p class="cart-meta"><i class="fa-solid fa-ticket"></i> <?= e($item['nama_paket']) ?>
                        (<?= e(labelTipeHari($item['tipe_hari'])) ?>)</p>

                    <?php if ($item['tenda']): ?>
                    <p class="cart-meta">
                        <i class="fa-solid fa-users"></i>
                        <?= (int)$item['jumlah_orang'] ?> orang
                        &middot; <?= rp($item['harga']) ?> / tenda
                    </p>
                    <?php if ($item['lebih'] > 0): ?>
                    <p class="cart-meta">
                        <i class="fa-solid fa-user-plus"></i>
                        Tamu tambahan <?= (int)$item['lebih'] ?> orang
                        &times; <?= rp($item['biaya_tamu_tambahan']) ?>
                    </p>
                    <?php endif; ?>
                    <?php endif; ?>

                    <p class="cart-meta <?= $sisa < (int)$item['jumlah_tiket'] ? 'habis' : '' ?>">
                        <i class="fa-solid fa-circle-info"></i> Sisa kuota: <?= $sisa ?> <?= $satuan ?>
                    </p>
                </div>

                <div class="cart-price">
                    <?php if ($item['tenda']): ?>
                    <strong><?= rp($item['total']) ?></strong>
                    <small>subtotal</small>
                    <?php else: ?>
                    <strong><?= rp($item['harga']) ?></strong>
                    <small>/ tiket</small>
                    <?php endif; ?>
                </div>

                <?php if ($item['tenda']): ?>
                <div class="qty-tetap"><?= (int)$item['jumlah_tiket'] ?> tenda</div>
                <?php else: ?>
                <div class="qty" data-maks="<?= $batasMaks ?>">
                    <button type="button" class="qty-min" aria-label="Kurangi"><i
                            class="fa-solid fa-minus"></i></button>
                    <input type="number" name="jumlah_tiket[<?= (int)$item['id_keranjang'] ?>]"
                        value="<?= (int)$item['jumlah_tiket'] ?>" min="1" max="10" required readonly>
                    <button type="button" class="qty-plus" aria-label="Tambah"><i class="fa-solid fa-plus"></i></button>
                </div>
                <?php endif; ?>

                <button type="submit" form="hapus<?= (int)$item['id_keranjang'] ?>" class="btn-hapus"
                    aria-label="Hapus item" onclick="return confirm('Hapus tiket ini dari keranjang?')">
                    <i class="fa-regular fa-trash-can"></i>
                </button>

            </div>
            <?php endforeach; ?>
        </form>

        <?php foreach ($keranjang as $item): ?>
        <form id="hapus<?= (int)$item['id_keranjang'] ?>" method="POST" action="keranjang.php">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id_item" value="<?= (int)$item['id_keranjang'] ?>">
        </form>
        <?php endforeach; ?>

        <div class="cart-total">
            <span class="label">Total Harga (<?= count($keranjang) ?> item)</span>
            <span class="amount"><?= rp($totalHarga) ?></span>
            <a href="checkout.php" class="btn-bayar">
                <i class="fa-regular fa-credit-card"></i> Lanjut ke Pembayaran <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <?php endif; ?>

    </div>
</main>

<script>
    // Tombol +/- : ubah jumlah lalu otomatis simpan. Batas atas = min(10, sisa kuota)
    document.querySelectorAll('.qty').forEach(function (box) {
        var input = box.querySelector('input');
        var maks = parseInt(box.dataset.maks, 10);

        box.querySelector('.qty-min').addEventListener('click', function () {
            var v = parseInt(input.value, 10);
            if (v > 1) {
                input.value = v - 1;
                document.getElementById('formKeranjang').submit();
            }
        });

        box.querySelector('.qty-plus').addEventListener('click', function () {
            var v = parseInt(input.value, 10);
            if (v < maks) {
                input.value = v + 1;
                document.getElementById('formKeranjang').submit();
            } else {
                alert('Jumlah tiket sudah mencapai sisa kuota.');
            }
        });
    });
</script>

</body>

</html>