
<?php
require_once 'includes/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die('Destinasi tidak valid.');
}

// Ambil data destinasi
$stmt = $pdo->prepare("
    SELECT v.*, c.nama_kategori
    FROM venues v
    LEFT JOIN categories c ON v.id_kategori = c.id_kategori
    WHERE v.id_venue = ?
");
$stmt->execute([$id]);
$venue = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venue) {
    http_response_code(404);
    die('Destinasi tidak ditemukan.');
}

// Ambil paket tiket
$stmtPaket = $pdo->prepare("
    SELECT id_paket, nama_paket, tipe_hari, harga
    FROM tickets
    WHERE id_venue = ?
    ORDER BY harga ASC
");
$stmtPaket->execute([$id]);
$paket = $stmtPaket->fetchAll(PDO::FETCH_ASSOC);

// Harga termurah
$hargaMulai = !empty($paket) ? min(array_column($paket, 'harga')) : 0;

// Foto utama
$foto = !empty($venue['foto'])
    ? BASE . ltrim($venue['foto'], '/')
    : '';

$nama = e($venue['nama_venue']);
$lokasi = e($venue['lokasi']);
$kategori = e($venue['nama_kategori'] ?? 'Wisata');
$deskripsi = e($venue['deskripsi'] ?? '');
$fasilitas = e($venue['fasilitas'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $nama ?> - Jelajah Tiket</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f6f3;
    color: #29372e;
}

.container {
    max-width: 1200px;
    margin: 35px auto;
    padding: 0 25px;
}

.back {
    text-decoration: none;
    color: #52765d;
    font-size: 14px;
    display: inline-block;
    margin-bottom: 22px;
}

.judul {
    font-size: 30px;
    margin-bottom: 9px;
}

.lokasi {
    color: #7a847d;
    font-size: 14px;
    margin-bottom: 22px;
}

.kategori {
    display: inline-block;
    padding: 6px 13px;
    background: #e4eee5;
    color: #477452;
    border-radius: 30px;
    font-size: 12px;
    margin-bottom: 12px;
}


/* GALERI */
.galeri {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    grid-template-rows: 154px 154px;
    gap: 10px;
    height: 318px;
    margin-bottom: 32px;
}

.foto {
    overflow: hidden;
    border-radius: 13px;
    position: relative;
    cursor: pointer;
    background: #dfe6df;
}

.foto img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .3s;
}

.foto:hover img {
    transform: scale(1.03);
}

/* Foto besar kiri */
.foto-utama {
    grid-column: 1;
    grid-row: 1 / 3;
}

/* Foto tengah tinggi */
.foto-tengah {
    grid-column: 2;
    grid-row: 1 / 3;
}

/* Dua foto kanan */
.foto-kanan-atas {
    grid-column: 3;
    grid-row: 1;
}

.foto-kanan-bawah {
    grid-column: 3;
    grid-row: 2;
}

.overlay-foto {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,.43);
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 19px;
    font-weight: bold;
}

/* LAYOUT DETAIL */
.layout {
    display: grid;
    grid-template-columns: 1fr 330px;
    gap: 35px;
    align-items: start;
}

.detail-kiri {
    min-width: 0;
}

.tabs {
    display: flex;
    gap: 30px;
    border-bottom: 1px solid #e0e5df;
    margin-bottom: 25px;
}

.tabs a {
    padding: 15px 0;
    color: #7b857d;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.tabs a:first-child {
    color: #46744f;
    border-bottom: 3px solid #46744f;
}

.seksi {
    margin-bottom: 28px;
    scroll-margin-top: 20px;
}

.seksi h2 {
    font-size: 21px;
    margin-bottom: 14px;
}

.seksi p {
    color: #647168;
    font-size: 14px;
    line-height: 1.9;
    white-space: pre-line;
}

.info-lokasi {
    display: flex;
    gap: 12px;
    align-items: center;
    background: white;
    padding: 17px;
    border-radius: 12px;
    border: 1px solid #e8ece7;
    color: #5d6d61;
    font-size: 14px;
}

/* CARD HARGA */
.card-harga {
    background: white;
    border-radius: 15px;
    padding: 24px;
    border: 1px solid #e6eae5;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
    position: sticky;
    top: 25px;
}

.label-harga {
    font-size: 13px;
    color: #7b857e;
}

.nominal {
    color: #e4564d;
    font-size: 27px;
    font-weight: bold;
    margin: 9px 0;
}

.per-orang {
    color: #89928c;
    font-size: 12px;
}

.garis {
    border: none;
    border-top: 1px solid #edf0ec;
    margin: 20px 0;
}

.card-harga .keterangan {
    font-size: 13px;
    color: #68756d;
    margin-bottom: 12px;
    line-height: 1.6;
}

.btn-paket {
    display: block;
    text-decoration: none;
    text-align: center;
    background: #438054;
    color: white;
    padding: 14px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: bold;
    margin-top: 20px;
    transition: .2s;
}

.btn-paket:hover {
    background: #326641;
}

/* LIST PAKET */
.list-paket {
    border: 1px solid #e6ebe5;
    background: white;
    padding: 16px;
    border-radius: 11px;
    margin-bottom: 12px;
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.list-paket h3 {
    font-size: 14px;
    margin-bottom: 6px;
}

.list-paket span {
    color: #859087;
    font-size: 12px;
}

.list-paket strong {
    color: #477451;
    font-size: 14px;
    white-space: nowrap;
}

/* MODAL GALERI */
.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15,20,16,.96);
    z-index: 9999;
    overflow-y: auto;
    padding: 35px 20px;
}

.modal-tutup {
    position: fixed;
    top: 15px;
    right: 25px;
    color: white;
    font-size: 38px;
    cursor: pointer;
    z-index: 10;
}

.modal-content {
    max-width: 950px;
    margin: auto;
}

.modal-content img {
    display: block;
    width: 100%;
    max-height: 80vh;
    object-fit: contain;
    margin: 0 auto 20px;
    border-radius: 10px;
}

/* RESPONSIVE */
@media(max-width: 850px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .card-harga {
        position: static;
    }

    .galeri {
        height: 330px;
        grid-template-rows: 160px 160px;
    }
}

@media(max-width: 550px) {
    .container {
        margin: 20px auto;
        padding: 0 15px;
    }

    .judul {
        font-size: 23px;
    }

    .galeri {
        grid-template-columns: 1.5fr 1fr;
        grid-template-rows: 125px 125px;
        height: 260px;
    }

    .foto-kanan {
        display: none;
    }

    .tabs {
        gap: 20px;
    }

    .tabs a {
        font-size: 12px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a href="javascript:history.back()" class="back">
        <i class="fa-solid fa-arrow-left"></i> Kembali
    </a>

    <span class="kategori"><?= $kategori ?></span>

    <h1 class="judul"><?= $nama ?></h1>

    <div class="lokasi">
        <i class="fa-solid fa-location-dot"></i>
        <?= $lokasi ?>
    </div>

    <!-- GALERI 4 POSISI -->
    <div class="galeri">

        <div class="foto foto-utama" onclick="bukaGaleri()">
            <?php if ($foto): ?>
                <img src="<?= e($foto) ?>" alt="<?= $nama ?>">
            <?php endif; ?>
        </div>

        <div class="foto" onclick="bukaGaleri()">
            <?php if ($foto): ?>
                <img src="<?= e($foto) ?>" alt="<?= $nama ?>">
            <?php endif; ?>
        </div>

        <div class="foto" onclick="bukaGaleri()">
            <?php if ($foto): ?>
                <img src="<?= e($foto) ?>" alt="<?= $nama ?>">
            <?php endif; ?>
        </div>

        <div class="foto foto-kanan" onclick="bukaGaleri()">
            <?php if ($foto): ?>
                <img src="<?= e($foto) ?>" alt="<?= $nama ?>">
            <?php endif; ?>

            <div class="overlay-foto">
                <i class="fa-regular fa-images"></i>&nbsp; 10+ Foto
            </div>
        </div>

    </div>

    <!-- KONTEN -->
    <div class="layout">

        <div class="detail-kiri">

            <div class="tabs">
                <a href="#ringkasan">Ringkasan</a>
                <a href="#deskripsi">Deskripsi</a>
                <a href="#paket">Paket</a>
            </div>

            <section class="seksi" id="ringkasan">
                <h2>Ringkasan Destinasi</h2>

                <div class="info-lokasi">
                    <i class="fa-solid fa-location-dot"></i>
                    <span><?= $lokasi ?></span>
                </div>
            </section>

            <section class="seksi" id="deskripsi">
                <h2>Deskripsi</h2>
                <p><?= $deskripsi ?: 'Belum ada deskripsi destinasi.' ?></p>
            </section>

            <section class="seksi">
                <h2>Fasilitas</h2>
                <p><?= $fasilitas ?: 'Informasi fasilitas belum tersedia.' ?></p>
            </section>

            <section class="seksi" id="paket">
                <h2>Paket tersedia</h2>

                <?php if (empty($paket)): ?>
                    <p>Belum ada paket tiket tersedia.</p>
                <?php else: ?>
                    <?php foreach ($paket as $p): ?>
                        <div class="list-paket">
                            <div>
                                <h3><?= e($p['nama_paket']) ?></h3>
                                <span>
                                    <?= e(labelTipeHari($p['tipe_hari'])) ?>
                                </span>
                            </div>

                            <strong>
                                Rp <?= number_format((float)$p['harga'], 0, ',', '.') ?>
                            </strong>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

        </div>

        <!-- CARD HARGA -->
        <aside class="card-harga">

            <span class="label-harga">Mulai dari</span>

            <div class="nominal">
                Rp <?= number_format((float)$hargaMulai, 0, ',', '.') ?>
            </div>

            <span class="per-orang">/ orang</span>

            <hr class="garis">

            <p class="keterangan">
                <i class="fa-regular fa-calendar"></i>
                Pilih tanggal kunjungan sesuai rencana.
            </p>

            <p class="keterangan">
                <i class="fa-solid fa-campground"></i>
                Cek pilihan tiket dan paket camping yang tersedia.
            </p>

            <?php if (!empty($paket)): ?>
                <a href="<?= BASE ?>transaksi/beli.php?id=<?= (int)$venue['id_venue'] ?>"
                   class="btn-paket">
                    Pilih Paket <i class="fa-solid fa-arrow-right"></i>
                </a>
            <?php endif; ?>

        </aside>

    </div>

</div>

<!-- MODAL FOTO -->
<div class="modal" id="modalGaleri">
    <span class="modal-tutup" onclick="tutupGaleri()">&times;</span>

    <div class="modal-content">
        <?php if ($foto): ?>
            <img src="<?= e($foto) ?>" alt="<?= $nama ?>">
        <?php endif; ?>
    </div>
</div>

<script>
function bukaGaleri() {
    document.getElementById('modalGaleri').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function tutupGaleri() {
    document.getElementById('modalGaleri').style.display = 'none';
    document.body.style.overflow = 'auto';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupGaleri();
    }
});
</script>

</body>
</html>
