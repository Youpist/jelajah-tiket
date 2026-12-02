<?php
require_once '../includes/db.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$id_user = (int)$_SESSION['user']['id'];
$id_paket = (int)($_POST['id_paket'] ?? 0);
$id_venue = (int)($_POST['id_venue'] ?? 0);
$tanggal = $_POST['tgl_kunjungan'] ?? '';
$jumlah = (int)($_POST['jumlah_tiket'] ?? 0);

// Khusus pemesanan tenda
$namaTenda = trim((string)($_POST['nama_tenda'] ?? ''));
$jumlahOrang = (int)($_POST['jumlah_orang'] ?? 0);
$modeTenda = $namaTenda !== '';

$jumlahMaks = $modeTenda ? 5 : 10;

// Validasi input
$date = DateTime::createFromFormat('!Y-m-d', $tanggal);

$valid = (
    $id_venue >= 1 &&
    $date &&
    $date->format('Y-m-d') === $tanggal &&
    $tanggal >= date('Y-m-d') &&
    $jumlah >= 1 &&
    $jumlah <= $jumlahMaks
);

if (!$modeTenda && $id_paket < 1) {
    $valid = false;
}

if ($modeTenda && $jumlahOrang < 1) {
    $valid = false;
}

if (!$valid) {
    exit('Data pemesanan tidak valid.');
}

try {

    if ($modeTenda) {

        // Tarif ditentukan server dari tanggal (weekday / weekend / high season)
        $tipe = tipeHariTanggal($pdo, $tanggal);

        $stmt = $pdo->prepare("
            SELECT id_paket, kapasitas_maks
            FROM tickets
            WHERE id_venue = ?
              AND nama_paket = ?
              AND tipe_hari = ?
              AND kapasitas_maks IS NOT NULL
            LIMIT 1
        ");
        $stmt->execute([$id_venue, $namaTenda, $tipe]);
        $tenda = $stmt->fetch();

        if (!$tenda) {
            exit('Tarif tenda untuk tanggal tersebut belum tersedia.');
        }

        if ($jumlahOrang > (int)$tenda['kapasitas_maks'] * $jumlah) {
            exit('Jumlah orang melebihi kapasitas maksimal tenda.');
        }

        $id_paket = (int)$tenda['id_paket'];

    } else {

        $jumlahOrang = 0;

        // Pastikan paket sesuai dengan destinasi
        $stmt = $pdo->prepare("
            SELECT id_paket
            FROM tickets
            WHERE id_paket = ? AND id_venue = ?
            LIMIT 1
        ");
        $stmt->execute([$id_paket, $id_venue]);

        if (!$stmt->fetch()) {
            exit('Paket tiket tidak sesuai dengan destinasi.');
        }
    }

    // Pastikan kuota tanggal masih mencukupi
    $stmt = $pdo->prepare("
        SELECT kuota_maks, kuota_terpakai
        FROM daily_quota
        WHERE id_venue = ? AND tanggal = ?
        LIMIT 1
    ");
    $stmt->execute([$id_venue, $tanggal]);
    $kuota = $stmt->fetch();

    if (!$kuota) {
        exit('Kuota untuk tanggal tersebut belum tersedia.');
    }

    $sisa = (int)$kuota['kuota_maks'] - (int)$kuota['kuota_terpakai'];

    if ($jumlah > $sisa) {
        exit('Jumlah tiket melebihi sisa kuota.');
    }

    // Tambahkan atau perbarui isi keranjang
    $stmt = $pdo->prepare("
        INSERT INTO cart_items
            (id_user, id_paket, tgl_kunjungan, jumlah_tiket, jumlah_orang)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            jumlah_tiket = VALUES(jumlah_tiket),
            jumlah_orang = VALUES(jumlah_orang)
    ");

    $stmt->execute([
        $id_user,
        $id_paket,
        $tanggal,
        $jumlah,
        $jumlahOrang
    ]);

    header('Location: keranjang.php?pesan=ditambahkan');
    exit;

} catch (PDOException $e) {
    exit('Gagal menambahkan tiket ke keranjang. Silakan coba lagi.');
}
