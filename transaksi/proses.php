<?php
require_once '../includes/db.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

$idUser = (int)$_SESSION['user']['id'];

$nama  = trim($_POST['nama_pengunjung'] ?? '');
$email = trim($_POST['email'] ?? '');
$noHp  = trim($_POST['no_hp'] ?? '');

if (
    $nama === '' || (function_exists('mb_strlen') ? mb_strlen($nama) : strlen($nama)) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 ||
    $noHp === '' || strlen($noHp) > 15
) {
    exit('Data pengunjung tidak valid. Silakan kembali dan periksa isian.');
}

// ======================================
// AMBIL ISI KERANJANG
// Harga diambil ulang dari database
// ======================================
$stmt = $pdo->prepare("
    SELECT
        c.id_paket,
        c.tgl_kunjungan,
        c.jumlah_tiket,
        c.jumlah_orang,
        t.id_venue,
        t.harga,
        t.kapasitas_standar,
        t.kapasitas_maks,
        t.biaya_tamu_tambahan
    FROM cart_items c
    JOIN tickets t ON c.id_paket = t.id_paket
    WHERE c.id_user = ?
");

$stmt->execute([$idUser]);
$keranjang = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$keranjang) {
    header('Location: keranjang.php');
    exit;
}

// ======================================
// HITUNG TOTAL PESANAN
// ======================================
$hariIni = date('Y-m-d');
$totalHarga = 0;
$totalTiket = 0;

foreach ($keranjang as $i => $item) {

    if ($item['tgl_kunjungan'] < $hariIni) {
        header('Location: checkout.php?pesan=tanggal');
        exit;
    }

    $biayaTambahan = tamuTambahan($item) * (float)$item['biaya_tamu_tambahan'];

    $keranjang[$i]['biaya_tambahan'] = $biayaTambahan;

$totalHarga += hitungTotalItem($keranjang[$i]);
$totalTiket += (int)$item['jumlah_tiket'];
}

// ======================================
// SIMPAN PESANAN
// ======================================
try {

    $pdo->beginTransaction();

    // ======================================
    // BUAT KODE PESANAN UNIK
    // ======================================
    $cek = $pdo->prepare("
        SELECT 1
        FROM transactions
        WHERE kode_pesanan = ?
    ");

    do {
        $kode = 'JT' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $cek->execute([$kode]);
    } while ($cek->fetchColumn());

    // ======================================
    // SIMPAN TRANSAKSI UTAMA
    // id_paket dan tgl_kunjungan NULL
    // karena transaksi dapat berisi banyak paket
    // ======================================
    $stmt = $pdo->prepare("
        INSERT INTO transactions
            (kode_pesanan, id_user, id_paket, tgl_kunjungan,
             jumlah_tiket, total_harga, nama_pengunjung, email, no_hp)
        VALUES (?, ?, NULL, NULL, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $kode,
        $idUser,
        $totalTiket,
        $totalHarga,
        $nama,
        $email,
        $noHp
    ]);

    // ======================================
    // SIMPAN DETAIL PAKET
    // ======================================
    $stmtItem = $pdo->prepare("
    INSERT INTO transaction_items
        (kode_pesanan, id_paket, tgl_kunjungan, jumlah_tiket, harga_satuan)
    VALUES (?, ?, ?, ?, ?)
");

    // ======================================
    // UPDATE KUOTA
    // Hanya jika kuota masih mencukupi
    // ======================================
    $stmtKuota = $pdo->prepare("
        UPDATE daily_quota
        SET kuota_terpakai = kuota_terpakai + ?
        WHERE id_venue = ?
          AND tanggal = ?
          AND kuota_maks - kuota_terpakai >= ?
    ");

    // ======================================
    // PROSES SETIAP PAKET DI KERANJANG
    // ======================================
    foreach ($keranjang as $item) {

        $jumlah = (int)$item['jumlah_tiket'];

        // Simpan detail paket transaksi
        $stmtItem->execute([
    $kode,
    (int)$item['id_paket'],
    $item['tgl_kunjungan'],
    $jumlah,
    (float)$item['harga']
]);

        // Kurangi kuota venue sesuai tanggal kunjungan
        $stmtKuota->execute([
            $jumlah,
            (int)$item['id_venue'],
            $item['tgl_kunjungan'],
            $jumlah
        ]);

        // Jika kuota tidak cukup, batalkan seluruh transaksi
        if ($stmtKuota->rowCount() < 1) {
            throw new RuntimeException('kuota');
        }
    }

    // ======================================
    // KOSONGKAN KERANJANG
    // ======================================
    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE id_user = ?
    ");

    $stmt->execute([$idUser]);

    // ======================================
    // COMMIT TRANSAKSI
    // ======================================
    $pdo->commit();

    // ======================================
    // REDIRECT KE RIWAYAT
    // ======================================
    header('Location: riwayat.php?kode=' . urlencode($kode));
    exit;

} catch (RuntimeException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header('Location: checkout.php?pesan=kuota');
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    exit('Gagal membuat pesanan: ' . $e->getMessage());
}