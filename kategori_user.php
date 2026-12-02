
<?php
require_once 'includes/header.php';

$kategori = trim($_GET['k'] ?? '');
$cari = trim($_GET['q'] ?? '');

$sql = "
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
    WHERE v.id_venue !=2
";

$params = [];

if ($kategori !== '') {
    $sql .= " AND LOWER(c.nama_kategori) = LOWER(?)";
    $params[] = $kategori;
}

if ($cari !== '') {
    $sql .= " AND (v.nama_venue LIKE ? OR v.lokasi LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}

$sql .= "
    GROUP BY v.id_venue
    ORDER BY v.id_venue DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$destinasi = $stmt->fetchAll();

$judulKategori = $kategori !== ''
    ? ucfirst($kategori)
    : 'Semua Destinasi';

if ($kategori === 'camping') {
    $judulKategori = 'Camping Ground';
}
?>

<main class="konten">
    <h2 class="judul-seksi">
        <?= e($judulKategori) ?>
    </h2>

    <?php if ($cari !== ''): ?>
        <p>Hasil pencarian: <?= e($cari) ?></p>
    <?php endif; ?>

    <div class="grid">
        <?php if ($destinasi): ?>
            <?php foreach ($destinasi as $d): ?>
                <?php kartu($d); ?>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Belum ada destinasi dalam kategori ini.</p>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
