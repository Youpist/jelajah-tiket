
<?php
require_once '../includes/db.php';
wajib_login();

$kode = trim($_GET['kode'] ?? '');
$idUser = (int)($_SESSION['user']['id'] ?? 0);

// Ambil data utama pesanan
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

if ($pesanan['status'] !== 'Menunggu Pembayaran') {
    exit('Pesanan ini tidak dapat melakukan pembayaran.');
}

// Ambil semua destinasi dalam pesanan
$stmt = $pdo->prepare("
    SELECT
        ti.id_item,
        ti.id_paket,
        ti.tgl_kunjungan,
        ti.jumlah_tiket,
        ti.harga_satuan,
        t.nama_paket,
        v.nama_venue
    FROM transaction_items ti
    JOIN tickets t ON ti.id_paket = t.id_paket
    JOIN venues v ON t.id_venue = v.id_venue
    WHERE ti.kode_pesanan = ?
    ORDER BY ti.id_item ASC
");
$stmt->execute([$kode]);
$items = $stmt->fetchAll();

// Kompatibilitas dengan pesanan lama
if (empty($items) && !empty($pesanan['id_paket'])) {
    $stmt = $pdo->prepare("
        SELECT
            t.id_paket,
            t.nama_paket,
            v.nama_venue,
            tr.tgl_kunjungan,
            tr.jumlah_tiket,
            t.harga AS harga_satuan
        FROM transactions tr
        JOIN tickets t ON tr.id_paket = t.id_paket
        JOIN venues v ON t.id_venue = v.id_venue
        WHERE tr.kode_pesanan = ?
        LIMIT 1
    ");
    $stmt->execute([$kode]);
    $items = $stmt->fetchAll();
}

if (empty($items)) {
    exit('Detail tiket pesanan tidak ditemukan.');
}

$judul = 'Pembayaran - Jelajah Tiket';
require_once '../includes/header.php';
?>

<style>
.halaman-bayar {
    max-width: 750px;
    margin: 35px auto 60px;
}

.bayar-card {
    background: white;
    padding: 28px;
    border-radius: 18px;
    box-shadow: 0 5px 25px rgba(0,0,0,.06);
    border: 1px solid #edf0eb;
}

.bank-box {
    background: #f0f6f0;
    padding: 22px;
    border-radius: 14px;
    margin: 20px 0;
    color: #294c3a;
}

.bank-box h3 {
    margin: 0 0 12px;
}

.nomor-rekening {
    font-size: 25px;
    font-weight: 700;
    letter-spacing: 2px;
    margin: 12px 0;
}

.total-bayar {
    background: #f7f8f6;
    border-radius: 12px;
    padding: 18px;
    margin: 20px 0;
}

.total-bayar h2 {
    color: #294c3a;
    margin: 8px 0 0;
}

.daftar-item {
    border: 1px solid #edf0eb;
    border-radius: 12px;
    padding: 16px;
    margin: 14px 0;
}

.daftar-item h4 {
    margin: 0 0 10px;
    color: #294c3a;
}

.daftar-item p {
    margin: 6px 0;
    font-size: 14px;
}

.form-bukti label {
    display: block;
    margin: 16px 0 8px;
    font-weight: 600;
}

.form-bukti input[type="file"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 10px;
}

.btn-bayar {
    width: 100%;
    margin-top: 20px;
    padding: 14px;
    background: #426b50;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.catatan-simulasi {
    background: #fff6df;
    color: #85651c;
    border-radius: 10px;
    padding: 13px;
    font-size: 13px;
    line-height: 1.6;
}
</style>

<main class="konten">
    <div class="halaman-bayar">

        <h2 class="judul-seksi">Pembayaran Tiket</h2>

        <div class="bayar-card">

            <h3>Instruksi Transfer Bank</h3>

            <p>
                Silakan lakukan simulasi transfer menggunakan
                informasi rekening berikut.
            </p>

            <div class="bank-box">
                <h3>BANK JELAJAH</h3>

                <small>Nomor Rekening Virtual</small>

                <div class="nomor-rekening">
                    0000 1234 5678
                </div>

                <strong>Jelajah Tiket</strong>
            </div>

            <div class="total-bayar">
                <span>Total yang harus dibayar</span>
                <h2><?= rp($pesanan['total_harga']) ?></h2>
            </div>

            <p>
                <strong>Kode Pesanan:</strong>
                <?= e($pesanan['kode_pesanan']) ?>
            </p>

            <h3>Rincian Destinasi</h3>

            <?php foreach ($items as $item): ?>
                <div class="daftar-item">

                    <h4><?= e($item['nama_venue']) ?></h4>

                    <p>
                        <strong>Paket:</strong>
                        <?= e($item['nama_paket']) ?>
                    </p>

                    <p>
                        <strong>Tanggal Kunjungan:</strong>
                        <?= date('d-m-Y', strtotime($item['tgl_kunjungan'])) ?>
                    </p>

                    <p>
                        <strong>Jumlah Tiket:</strong>
                        <?= (int)$item['jumlah_tiket'] ?>
                    </p>

                    <p>
                        <strong>Harga:</strong>
                        <?= rp($item['harga_satuan']) ?>
                    </p>

                    <p>
                        <strong>Subtotal:</strong>
                        <?= rp($item['harga_satuan'] * $item['jumlah_tiket']) ?>
                    </p>

                </div>
            <?php endforeach; ?>

            <div class="catatan-simulasi">
                <strong>Catatan:</strong>
                Ini adalah simulasi pembayaran untuk keperluan
                demonstrasi. Tidak ada transfer uang sungguhan.
                Gunakan gambar bukti transfer simulasi.
            </div>

            <form
                action="upload-bukti.php"
                method="POST"
                enctype="multipart/form-data"
                class="form-bukti"
            >

                <input
                    type="hidden"
                    name="kode_pesanan"
                    value="<?= e($pesanan['kode_pesanan']) ?>"
                >

                <label>Upload Bukti Transfer Simulasi</label>

                <input
                    type="file"
                    name="bukti_pembayaran"
                    accept="image/jpeg,image/png,image/webp"
                    required
                >

                <button type="submit" class="btn-bayar">
                    Kirim Bukti Pembayaran
                </button>

            </form>

        </div>
    </div>
</main>

</body>
</html>
