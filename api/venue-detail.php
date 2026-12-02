
<?php
require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);

// Ambil data wisata
$stmt = $pdo->prepare("
    SELECT v.*, c.nama_kategori
    FROM venues v
    LEFT JOIN categories c ON v.id_kategori = c.id_kategori
    WHERE v.id_venue = ?
");
$stmt->execute([$id]);
$venue = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venue) {
    die('Wisata tidak ditemukan.');
}

// Ambil harga tiket terendah
$stmtHarga = $pdo->prepare("
    SELECT MIN(harga)
    FROM tickets
    WHERE id_venue = ?
");
$stmtHarga->execute([$id]);
$hargaMulai = $stmtHarga->fetchColumn();

$hargaMulai = $hargaMulai ?: 0;

$nama = htmlspecialchars($venue['nama_venue']);
$lokasi = htmlspecialchars($venue['lokasi']);
$foto = $venue['foto'] ?? '';
$deskripsi = $venue['deskripsi'] ?? 'Nikmati pengalaman wisata alam yang menyenangkan bersama Jelajah Tiket.';

// Foto utama
$fotoUtama = !empty($foto) ? '../uploads/' . $foto : 'https://images.unsplash.com/photo-1448375241574-3a0f3c9a1a1a?auto=format&fit=crop&w=1000&q=80';

// Galeri sementara menggunakan foto utama.
// Nanti bisa dihubungkan ke tabel galeri banyak foto.
$galeri = [
    $fotoUtama,
    $fotoUtama,
    $fotoUtama,
    $fotoUtama
];

$judul = $nama;
require '../includes/header.php';
?>

<style>
.detail-venue {
    max-width: 1200px;
    margin: 35px auto;
    padding: 0 25px;
    color: #26352c;
}

.breadcrumb {
    font-size: 13px;
    color: #7a847d;
    margin-bottom: 22px;
}

.breadcrumb a {
    color: #48815c;
    text-decoration: none;
}

.detail-nama {
    font-size: 29px;
    font-weight: 700;
    margin-bottom: 8px;
}

.detail-lokasi {
    color: #777;
    font-size: 14px;
    margin-bottom: 22px;
}

.galeri-venue {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    grid-template-rows: 210px 210px;
    gap: 10px;
    height: 430px;
    margin-bottom: 30px;
}

.galeri-venue img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 12px;
    cursor: pointer;
}

.foto-besar {
    grid-row: 1 / 3;
}

.foto-kanan {
    grid-row: 1 / 3;
    position: relative;
}

.overlay-foto {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,.4);
    border-radius: 12px;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 20px;
    font-weight: bold;
    cursor: pointer;
}

.detail-layout {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 35px;
    align-items: start;
}

.detail-kiri {
    min-width: 0;
}

.tab-detail {
    display: flex;
    gap: 30px;
    border-bottom: 1px solid #ddd;
    margin-bottom: 25px;
}

.tab-detail a {
    text-decoration: none;
    color: #647168;
    padding: 14px 0;
    font-weight: 600;
}

.tab-detail a:first-child {
    color: #38764e;
    border-bottom: 3px solid #38764e;
}

.info-detail h3 {
    font-size: 21px;
    margin: 20px 0 12px;
}

.info-detail p {
    line-height: 1.8;
    color: #66716a;
    font-size: 15px;
}

.card-harga {
    background: #fff;
    border: 1px solid #e6e9e5;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
    position: sticky;
    top: 25px;
}

.card-harga .label-harga {
    font-size: 14px;
    color: #777;
}

.card-harga .harga {
    color: #e34c46;
    font-size: 27px;
    font-weight: 700;
    margin: 8px 0;
}

.card-harga .satuan {
    font-size: 13px;
    color: #888;
}

.card-harga hr {
    border: 0;
    border-top: 1px solid #eee;
    margin: 20px 0;
}

.btn-paket {
    display: block;
    text-align: center;
    background: #398253;
    color: white;
    text-decoration: none;
    padding: 14px;
    border-radius: 9px;
    font-weight: 600;
    margin-top: 20px;
    transition: .2s;
}

.btn-paket:hover {
    background: #28663e;
    color: white;
}

.badge-kategori {
    display: inline-block;
    background: #eaf3eb;
    color: #438050;
    border-radius: 20px;
    padding: 6px 13px;
    font-size: 12px;
    margin-bottom: 12px;
}

.fasilitas-box {
    margin-top: 25px;
    background: #f7f9f6;
    padding: 20px;
    border-radius: 12px;
}

#modalGaleri {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.94);
    z-index: 99999;
    padding: 30px;
    overflow-y: auto;
}

.modal-isi {
    max-width: 1000px;
    margin: auto;
}

.modal-tutup {
    position: fixed;
    right: 30px;
    top: 20px;
    color: white;
    font-size: 35px;
    cursor: pointer;
}

.modal-isi img {
    width: 100%;
    max-height: 80vh;
    object-fit: contain;
    margin-bottom: 15px;
    border-radius: 8px;
}

@media(max-width: 800px) {
    .galeri-venue {
        height: 300px;
        grid-template-rows: 145px 145px;
    }

    .detail-layout {
        grid-template-columns: 1fr;
    }

    .card-harga {
        position: static;
    }

    .detail-nama {
        font-size: 23px;
    }
}

@media(max-width: 500px) {
    .galeri-venue {
        grid-template-columns: 1.5fr 1fr;
        grid-template-rows: 130px 130px;
        height: 270px;
    }

    .foto-kanan {
        display: none;
    }

    .detail-venue {
        padding: 0 15px;
    }
}
</style>

<main class="detail-venue">

    <div class="breadcrumb">
        <a href="../index.php">Beranda</a> /
        <?= $nama ?>
    </div>

    <h1 class="detail-nama"><?= $nama ?></h1>

    <div class="detail-lokasi">
        <i class="fa-solid fa-location-dot"></i>
        <?= $lokasi ?>
    </div>

    <!-- GALERI FOTO -->
    <div class="galeri-venue">

        <div class="foto-besar">
            <img src="<?= htmlspecialchars($galeri[0]) ?>"
                 onclick="bukaGaleri()">
        </div>

        <img src="<?= htmlspecialchars($galeri[1]) ?>"
             onclick="bukaGaleri()">

        <img src="<?= htmlspecialchars($galeri[2]) ?>"
             onclick="bukaGaleri()">

        <div class="foto-kanan">
            <img src="<?= htmlspecialchars($galeri[3]) ?>"
                 onclick="bukaGaleri()">

            <div class="overlay-foto" onclick="bukaGaleri()">
                <i class="fa-solid fa-images"></i>
                &nbsp; 10+ Foto
            </div>
        </div>

    </div>

    <!-- DETAIL DAN HARGA -->
    <div class="detail-layout">

        <div class="detail-kiri">

            <div class="tab-detail">
                <a href="#ringkasan">Ringkasan</a>
                <a href="#deskripsi">Deskripsi</a>
                <a href="#paket">Paket</a>
            </div>

            <section class="info-detail" id="ringkasan">

                <span class="badge-kategori">
                    <?= htmlspecialchars($venue['nama_kategori'] ?? 'Wisata') ?>
                </span>

                <h3>Informasi Wisata</h3>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    <?= $lokasi ?>
                </p>

            </section>

            <section class="info-detail" id="deskripsi">

                <h3>Tentang <?= $nama ?></h3>

                <p>
                    <?= nl2br(htmlspecialchars($deskripsi)) ?>
                </p>

            </section>

            <section class="fasilitas-box" id="paket">

                <h3>Paket Wisata</h3>

                <p>
                    Pilih paket wisata yang tersedia dan sesuaikan
                    dengan rencana perjalananmu.
                </p>

                <p style="margin-top:12px;color:#438050">
                    <i class="fa-solid fa-ticket"></i>
                    Tiket reguler dan paket camping tersedia sesuai wisata.
                </p>

            </section>

        </div>

        <!-- CARD HARGA -->
        <aside class="card-harga">

            <span class="label-harga">Mulai dari</span>

            <div class="harga">
                Rp <?= number_format($hargaMulai, 0, ',', '.') ?>
            </div>

            <span class="satuan">/ orang</span>

            <hr>

            <p>
                <i class="fa-solid fa-calendar-check"
                   style="color:#438050"></i>
                Pilih tanggal kunjungan
            </p>

            <p style="margin-top:10px">
                <i class="fa-solid fa-campground"
                   style="color:#438050"></i>
                Paket camping tersedia (jika disediakan)
            </p>

            <a href="beli.php?id=<?= $id ?>"
               class="btn-paket">
                Pilih Paket
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </aside>

    </div>

</main>

<!-- MODAL GALERI -->
<div id="modalGaleri">

    <span class="modal-tutup" onclick="tutupGaleri()">&times;</span>

    <div class="modal-isi">

        <?php foreach ($galeri as $gambar): ?>
            <img src="<?= htmlspecialchars($gambar) ?>">
        <?php endforeach; ?>

    </div>

</div>

<script>
function bukaGaleri() {
    document.getElementById('modalGaleri').style.display = 'block';
}

function tutupGaleri() {
    document.getElementById('modalGaleri').style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupGaleri();
    }
});
</script>

</body>
</html>
