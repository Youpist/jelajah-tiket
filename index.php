
<?php
$judul = 'Jelajah Tiket';
require 'includes/header.php';

// Wisata rekomendasi
$rekom = $pdo->query("
    SELECT
        v.id_venue AS id,
        v.nama_venue AS nama,
        v.lokasi,
        v.foto,
        c.nama_kategori AS kategori,
        0 AS diskon,
        MIN(t.harga) AS harga_mulai
    FROM venues v
    JOIN categories c ON v.id_kategori = c.id_kategori
    LEFT JOIN tickets t ON v.id_venue = t.id_venue
    GROUP BY v.id_venue
    ORDER BY RAND()
    LIMIT 3
")->fetchAll();

// Wisata terbaru
$terbaik = $pdo->query("
    SELECT
        v.id_venue AS id,
        v.nama_venue AS nama,
        v.lokasi,
        v.foto,
        c.nama_kategori AS kategori,
        0 AS diskon,
        MIN(t.harga) AS harga_mulai
    FROM venues v
    JOIN categories c ON v.id_kategori = c.id_kategori
    LEFT JOIN tickets t ON v.id_venue = t.id_venue
    GROUP BY v.id_venue
    ORDER BY v.id_venue DESC
    LIMIT 3
")->fetchAll();
?>

<main class="konten">
    <h2 class="judul-seksi">Wisata yang mungkin kamu suka</h2>
    <div class="grid">
        <?php foreach ($rekom as $d) kartu($d); ?>
    </div>

    <h2 class="judul-seksi">Pelarian alam terbaik</h2>
    <div class="grid">
        <?php foreach ($terbaik as $d) kartu($d); ?>
    </div>
</main>
</body>
</html>
