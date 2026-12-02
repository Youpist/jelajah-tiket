
<?php
require_once '../includes/db.php';

// Pastikan hanya admin yang bisa mengakses
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../admin/login.php');
    exit;
}

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: venue.php');
    exit;
}

$id = (int) ($_POST['id_venue'] ?? 0);

if ($id <= 0) {
    header('Location: venue.php');
    exit;
}

// Ambil data venue
$stmt = $pdo->prepare("
    SELECT foto FROM venues
    WHERE id_venue = ?
");
$stmt->execute([$id]);
$venue = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venue) {
    header('Location: venue.php');
    exit;
}

try {
    // Cek apakah venue memiliki paket tiket
    $cek = $pdo->prepare("
        SELECT COUNT(*) FROM tickets
        WHERE id_venue = ?
    ");
    $cek->execute([$id]);
    $jumlahPaket = (int) $cek->fetchColumn();

    if ($jumlahPaket > 0) {
        // Jika punya paket tiket, nonaktifkan venue
        $stmt = $pdo->prepare("
            UPDATE venues
            SET aktif = 0
            WHERE id_venue = ?
        ");
        $stmt->execute([$id]);

        header('Location: venue.php?hapus=nonaktif');
        exit;
    }

    // Jika belum punya paket tiket, hapus permanen
    $stmt = $pdo->prepare("
        DELETE FROM venues
        WHERE id_venue = ?
    ");
    $stmt->execute([$id]);

    // Hapus foto venue jika file ada
    if (!empty($venue['foto'])) {
        $pathFoto = realpath('../' . $venue['foto']);
        $folderFoto = realpath('../img/venues');

        if (
            $pathFoto &&
            $folderFoto &&
            strpos($pathFoto, $folderFoto . DIRECTORY_SEPARATOR) === 0 &&
            is_file($pathFoto)
        ) {
            unlink($pathFoto);
        }
    }

    header('Location: venue.php?hapus=berhasil');
    exit;

} catch (PDOException $e) {
    header('Location: venue.php?hapus=gagal');
    exit;
}
