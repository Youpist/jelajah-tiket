
<?php
require_once '../includes/db.php';
wajib_login();

$kode = trim($_GET['kode'] ?? '');
$idUser = (int)($_SESSION['user']['id'] ?? 0);

// ======================================
// AMBIL DATA TRANSAKSI UTAMA
// ======================================
$stmt = $pdo->prepare("
    SELECT *
    FROM transactions
    WHERE kode_pesanan = ?
      AND id_user = ?
    LIMIT 1
");
$stmt->execute([$kode, $idUser]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    exit('Pesanan tidak ditemukan.');
}

// ======================================
// AMBIL RINCIAN SEMUA ITEM PESANAN
// ======================================
$stmt = $pdo->prepare("
    SELECT
        ti.id_paket,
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
$stmt->execute([$kode]);
$items = $stmt->fetchAll();

// ======================================
// KOMPATIBILITAS TRANSAKSI LAMA
// ======================================
if (!$items && !empty($pesanan['id_paket'])) {

    $stmt = $pdo->prepare("
        SELECT
            t.id_paket,
            t.nama_paket,
            t.tipe_hari,
            t.harga AS harga_satuan,
            v.nama_venue,
            v.lokasi
        FROM tickets t
        JOIN venues v ON t.id_venue = v.id_venue
        WHERE t.id_paket = ?
        LIMIT 1
    ");

    $stmt->execute([$pesanan['id_paket']]);
    $itemLama = $stmt->fetch();

    if ($itemLama) {
        $itemLama['tgl_kunjungan'] = $pesanan['tgl_kunjungan'];
        $itemLama['jumlah_tiket'] = $pesanan['jumlah_tiket'];
        $items[] = $itemLama;
    }
}

if (!$items) {
    exit('Rincian tiket pesanan tidak ditemukan.');
}

// ======================================
// STATUS PESANAN
// ======================================
$statusClass = 'status-menunggu';

if ($pesanan['status'] === 'Dikonfirmasi') {
    $statusClass = 'status-sukses';
} elseif (
    $pesanan['status'] === 'Ditolak' ||
    $pesanan['status'] === 'Kedaluwarsa' ||
    $pesanan['status'] === 'Dibatalkan'
) {
    $statusClass = 'status-gagal';
} elseif ($pesanan['status'] === 'Menunggu Validasi') {
    $statusClass = 'status-validasi';
}

$judul = 'Detail Pesanan';
require_once '../includes/header.php';
?>

<style>
.detail-pesanan {
    max-width: 850px;
    margin: 35px auto 60px;
}

.detail-heading {
    text-align: center;
    margin-bottom: 28px;
}

.detail-heading h2 {
    color: #294c3a;
    font-size: 28px;
    margin-bottom: 8px;
}

.detail-heading p {
    color: #777;
    margin: 0;
}

.detail-card {
    background: #fff;
    border-radius: 18px;
    padding: 30px;
    box-shadow: 0 5px 25px rgba(0,0,0,.06);
    border: 1px solid #edf0eb;
}

.kode-box {
    background: #f0f6f0;
    border: 1px dashed #8ca991;
    border-radius: 14px;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.kode-box small {
    color: #718174;
    display: block;
    margin-bottom: 6px;
}

.kode-box strong {
    color: #294c3a;
    font-size: 19px;
    letter-spacing: 1px;
    overflow-wrap: anywhere;
}

.btn-copy {
    border: none;
    background: #426b50;
    color: white;
    border-radius: 9px;
    padding: 10px 15px;
    cursor: pointer;
    white-space: nowrap;
}

.bagian-detail {
    margin-bottom: 25px;
}

.bagian-detail h3 {
    font-size: 17px;
    color: #294c3a;
    margin-bottom: 17px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.item-destinasi {
    padding: 16px;
    margin-bottom: 15px;
    border: 1px solid #edf0eb;
    border-radius: 12px;
    background: #fff;
}

.nama-destinasi {
    font-size: 19px;
    font-weight: 700;
    color: #294c3a;
    margin-bottom: 5px;
}

.lokasi-destinasi {
    color: #777;
    margin: 0 0 12px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 10px 0;
    font-size: 14px;
}

.detail-row span:first-child {
    color: #777;
}

.detail-row span:last-child {
    color: #333;
    font-weight: 600;
    text-align: right;
}

.status-pesanan {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
}

.status-menunggu {
    background: #fff3d9;
    color: #9a6900;
}

.status-validasi {
    background: #e5efff;
    color: #315e9c;
}

.status-sukses {
    background: #e3f4e7;
    color: #28733b;
}

.status-gagal {
    background: #fde8e7;
    color: #b43832;
}

.total-box {
    background: #f6f8f5;
    border-radius: 13px;
    padding: 20px;
    margin: 25px 0;
}

.total-box span {
    color: #777;
    font-size: 14px;
}

.total-box h2 {
    color: #294c3a;
    font-size: 27px;
    margin: 8px 0 0;
}

.pesan-status {
    padding: 15px;
    background: #f6f8f5;
    border-radius: 12px;
    color: #526454;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 25px;
}

.tombol-detail {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.tombol-detail a {
    flex: 1;
    text-align: center;
    text-decoration: none;
    padding: 13px 18px;
    border-radius: 10px;
    font-weight: 600;
}

.btn-utama {
    background: #426b50;
    color: white;
}

.btn-kembali {
    background: #edf2ed;
    color: #426b50;
}

.form-batal { flex: 1; display: flex; }
.form-batal button { width: 100%; }
.btn-batal {
    padding: 13px 18px;
    background: #fde8e8;
    color: #b43832;
    border: 0; border-radius: 10px; font-weight: 600; cursor: pointer;
}
.btn-batal:hover { background: #fbdada; }

@media(max-width: 600px) {
    .detail-card {
        padding: 20px;
    }

    .kode-box {
        align-items: flex-start;
        flex-direction: column;
    }

    .detail-heading h2 {
        font-size: 23px;
    }

    .total-box h2 {
        font-size: 23px;
    }
}
</style>

<main class="konten">
    <div class="detail-pesanan">

        <div class="detail-heading">
            <h2>Detail Pesanan</h2>
            <p>Periksa kembali informasi pemesanan tiket kamu.</p>
        </div>

        <div class="detail-card">

            <!-- KODE PESANAN -->
            <div class="kode-box">
                <div>
                    <small>KODE PEMESANAN</small>
                    <strong id="kodePesanan">
                        <?= e($pesanan['kode_pesanan']) ?>
                    </strong>
                </div>

                <button
                    type="button"
                    class="btn-copy"
                    onclick="salinKode()"
                >
                    Salin Kode
                </button>
            </div>

            <!-- SEMUA DESTINASI -->
            <div class="bagian-detail">
                <h3>Rincian Destinasi dan Tiket</h3>

                <?php foreach ($items as $item): ?>

                    <div class="item-destinasi">

                        <div class="nama-destinasi">
                            <?= e($item['nama_venue']) ?>
                        </div>

                        <p class="lokasi-destinasi">
                            <?= e($item['lokasi']) ?>
                        </p>

                        <div class="detail-row">
                            <span>Paket Tiket</span>
                            <span><?= e($item['nama_paket']) ?></span>
                        </div>

                        <div class="detail-row">
                            <span>Tipe Hari</span>
                            <span><?= e(ucfirst($item['tipe_hari'])) ?></span>
                        </div>

                        <div class="detail-row">
                            <span>Tanggal Kunjungan</span>
                            <span><?= e(tgl_id($item['tgl_kunjungan'])) ?></span>
                        </div>

                        <div class="detail-row">
                            <span>Harga Satuan</span>
                            <span><?= rp($item['harga_satuan']) ?></span>
                        </div>

                        <div class="detail-row">
                            <span>Jumlah Tiket</span>
                            <span><?= (int)$item['jumlah_tiket'] ?> tiket</span>
                        </div>

                        <div class="detail-row">
                            <span>Subtotal</span>
                            <span>
                                <?= rp($item['harga_satuan'] * $item['jumlah_tiket']) ?>
                            </span>
                        </div>

                    </div>

                <?php endforeach; ?>
            </div>

            <!-- DATA PENGUNJUNG -->
            <div class="bagian-detail">
                <h3>Data Pengunjung</h3>

                <div class="detail-row">
                    <span>Nama</span>
                    <span><?= e($pesanan['nama_pengunjung']) ?></span>
                </div>

                <div class="detail-row">
                    <span>Email</span>
                    <span><?= e($pesanan['email']) ?></span>
                </div>

                <div class="detail-row">
                    <span>Nomor HP</span>
                    <span><?= e($pesanan['no_hp']) ?></span>
                </div>
            </div>

            <!-- TOTAL PEMBAYARAN -->
            <div class="total-box">
                <span>Total Pembayaran</span>
                <h2><?= rp($pesanan['total_harga']) ?></h2>
            </div>

            <!-- STATUS -->
            <div class="bagian-detail">
                <h3>Status Pesanan</h3>

                <span class="status-pesanan <?= $statusClass ?>">
                    <?= e($pesanan['status']) ?>
                </span>
            </div>

            <!-- PESAN STATUS -->
            <div class="pesan-status">

                <?php if ($pesanan['status'] === 'Menunggu Pembayaran'): ?>

                    Pesanan berhasil dibuat. Silakan lanjutkan ke proses pembayaran.

                <?php elseif ($pesanan['status'] === 'Menunggu Validasi'): ?>

                    Bukti pembayaran sedang menunggu pemeriksaan dari pengelola.

                <?php elseif ($pesanan['status'] === 'Dikonfirmasi'): ?>

                    Pembayaran berhasil dikonfirmasi. Selamat berwisata!

                <?php elseif ($pesanan['status'] === 'Ditolak'): ?>

                    Pembayaran atau pesanan kamu ditolak. Silakan hubungi pengelola.

                <?php elseif ($pesanan['status'] === 'Kedaluwarsa'): ?>

                    Pesanan sudah kedaluwarsa.

                <?php elseif ($pesanan['status'] === 'Dibatalkan'): ?>

                    Pesanan ini sudah dibatalkan dan kuota telah dikembalikan.

                <?php else: ?>

                    Silakan periksa kembali status pesanan kamu.

                <?php endif; ?>

            </div>

            <!-- TOMBOL -->
            <div class="tombol-detail">

                <a href="<?= BASE ?>" class="btn-kembali">
                    Kembali ke Beranda
                </a>

                <?php if ($pesanan['status'] === 'Menunggu Pembayaran'): ?>

                    <a
                        href="<?= BASE ?>transaksi/bayar.php?kode=<?= urlencode($pesanan['kode_pesanan']) ?>"
                        class="btn-utama"
                    >
                        Bayar Sekarang
                    </a>

                    <form action="<?= BASE ?>transaksi/batal.php" method="POST" class="form-batal" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Kuota akan dikembalikan.');">
                        <input type="hidden" name="kode" value="<?= e($pesanan['kode_pesanan']) ?>">
                        <button type="submit" class="btn-batal">
                            <i class="fa-solid fa-circle-xmark"></i> Batalkan Pesanan
                        </button>
                    </form>

                <?php endif; ?>

            </div>

        </div>
    </div>
</main>

<script>
function salinKode() {
    const kode = document.getElementById('kodePesanan').textContent.trim();

    navigator.clipboard.writeText(kode).then(function() {
        alert('Kode pesanan berhasil disalin!');
    }).catch(function() {
        alert('Kode pesanan: ' + kode);
    });
}
</script>

</body>
</html>