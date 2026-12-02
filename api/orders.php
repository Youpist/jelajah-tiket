<?php
require __DIR__ . '/../config.php';

$rows = $pdo->query("SELECT t.kode_pesanan, v.nama_venue, k.nama_paket, t.tgl_kunjungan,
        t.jumlah_tiket, t.total_harga, t.status, t.tgl_pesan
    FROM transactions t
    JOIN tickets k ON k.id_paket = t.id_paket
    JOIN venues v ON v.id_venue = k.id_venue
    ORDER BY t.tgl_pesan DESC")->fetchAll();
json_out($rows);