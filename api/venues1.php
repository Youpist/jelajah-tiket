<?php
require __DIR__ . '/../config.php';

// api/venues.php        -> semua destinasi
// api/venues.php?id=2   -> detail + paket tiket
if (isset($_GET['id'])) {
    $st = $pdo->prepare("SELECT v.*, c.nama_kategori FROM venues v
        JOIN categories c ON c.id_kategori = v.id_kategori WHERE v.id_venue = ?");
    $st->execute([(int)$_GET['id']]);
    $v = $st->fetch();
    if (!$v) json_out(['error' => 'Destinasi tidak ditemukan'], 404);

    $t = $pdo->prepare("SELECT id_paket, nama_paket, tipe_hari, harga FROM tickets WHERE id_venue = ?");
    $t->execute([$v['id_venue']]);
    $v['tickets'] = $t->fetchAll();
    json_out($v);
}

$rows = $pdo->query("SELECT v.id_venue, v.nama_venue, v.lokasi, v.foto, c.nama_kategori,
        MIN(t.harga) AS harga_mulai
    FROM venues v
    JOIN categories c ON c.id_kategori = v.id_kategori
    LEFT JOIN tickets t ON t.id_venue = v.id_venue
    GROUP BY v.id_venue ORDER BY v.id_venue")->fetchAll();
json_out($rows);