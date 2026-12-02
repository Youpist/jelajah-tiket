<?php
require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method harus POST'], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];

$id_paket = (int)($in['id_paket'] ?? 0);
$tgl      = $in['tgl_kunjungan'] ?? '';
$jumlah   = (int)($in['jumlah_tiket'] ?? 0);
$nama     = trim($in['nama'] ?? '');
$email    = trim($in['email'] ?? '');
$hp       = trim($in['no_hp'] ?? '');

// Validasi di server
$d = DateTime::createFromFormat('Y-m-d', $tgl);
if (!$d || $d->format('Y-m-d') !== $tgl)  json_out(['error' => 'Tanggal tidak valid'], 422);
if ($d < new DateTime('today'))            json_out(['error' => 'Tanggal sudah lewat'], 422);
if ($jumlah < 1 || $jumlah > 10)           json_out(['error' => 'Jumlah tiket 1-10'], 422);
if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($hp) < 8)
    json_out(['error' => 'Nama, email, dan nomor HP wajib diisi dengan benar'], 422);

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT * FROM tickets WHERE id_paket = ?");
    $st->execute([$id_paket]);
    $paket = $st->fetch();
    if (!$paket) throw new Exception('Paket tidak ditemukan');

    // Sabtu/Minggu = weekend
    $tipe = in_array($d->format('N'), ['6', '7']) ? 'weekend' : 'weekday';
    if ($paket['tipe_hari'] !== $tipe) throw new Exception("Tanggal ini termasuk $tipe, pilih paket yang sesuai");

    // Kuota harian (default 100 jika belum ada), baris dikunci
    $pdo->prepare("INSERT IGNORE INTO daily_quota (id_venue, tanggal, kuota_maks) VALUES (?, ?, 100)")
        ->execute([$paket['id_venue'], $tgl]);
    $q = $pdo->prepare("SELECT * FROM daily_quota WHERE id_venue = ? AND tanggal = ? FOR UPDATE");
    $q->execute([$paket['id_venue'], $tgl]);
    $kuota = $q->fetch();
    if ($kuota['kuota_terpakai'] + $jumlah > $kuota['kuota_maks'])
        throw new Exception('Kuota hari itu tidak cukup (sisa ' . ($kuota['kuota_maks'] - $kuota['kuota_terpakai']) . ')');

    $pdo->prepare("UPDATE daily_quota SET kuota_terpakai = kuota_terpakai + ? WHERE id_kuota = ?")
        ->execute([$jumlah, $kuota['id_kuota']]);

    // Kode pesanan JT-YYYY-NNNNN
    $tahun = date('Y');
    $n = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE kode_pesanan LIKE 'JT-$tahun-%'")->fetchColumn() + 1;
    $kode = sprintf('JT-%s-%05d', $tahun, $n);
    $total = $paket['harga'] * $jumlah;

    // id_user = 1 (Tamu Demo), karena login belum dibuat
    $pdo->prepare("INSERT INTO transactions (kode_pesanan,id_user,id_paket,tgl_kunjungan,jumlah_tiket,total_harga,nama_pengunjung,email,no_hp)
        VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute([$kode, 1, $id_paket, $tgl, $jumlah, $total, $nama, $email, $hp]);

    $pdo->commit();
    json_out(['kode_pesanan' => $kode, 'total_harga' => $total, 'status' => 'Menunggu Pembayaran'], 201);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['error' => $e->getMessage()], 400);
}