
<?php
require_once '../includes/db.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Akses tidak valid.');
}

$kode = trim($_POST['kode_pesanan'] ?? '');
$idUser = (int)($_SESSION['user']['id'] ?? 0);

// Cek pesanan milik user
$stmt = $pdo->prepare("
    SELECT kode_pesanan, status
    FROM transactions
    WHERE kode_pesanan = ?
      AND id_user = ?
    LIMIT 1
");
$stmt->execute([$kode, $idUser]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    exit('Pesanan tidak ditemukan.');
}

if ($pesanan['status'] !== 'Menunggu Pembayaran') {
    exit('Pesanan ini tidak dapat mengirim bukti pembayaran.');
}

// Cek file upload
if (!isset($_FILES['bukti_pembayaran']) ||
    $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
    exit('Gagal mengunggah bukti pembayaran.');
}

$file = $_FILES['bukti_pembayaran'];

// Maksimal 2 MB
if ($file['size'] > 2 * 1024 * 1024) {
    exit('Ukuran foto maksimal 2 MB.');
}

// Validasi jenis gambar berdasarkan isi file
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$jenisGambar = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

if (!isset($jenisGambar[$mime]) ||
    getimagesize($file['tmp_name']) === false) {
    exit('File harus berupa gambar JPG, PNG, atau WEBP.');
}

// Siapkan folder penyimpanan
$folder = __DIR__ . '/uploads/bukti/';

if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        exit('Folder penyimpanan bukti gagal dibuat.');
    }
}

// Nama file acak agar tidak bentrok
$namaFile = bin2hex(random_bytes(16)) . '.' . $jenisGambar[$mime];

$tujuan = $folder . $namaFile;

if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
    exit('Bukti pembayaran gagal disimpan.');
}

// Simpan bukti dan ubah status
$lokasiFile = 'uploads/bukti/' . $namaFile;

try {
    $stmt = $pdo->prepare("
        UPDATE transactions
        SET bukti_pembayaran = ?,
            tgl_pembayaran = NOW(),
            status = 'Menunggu Validasi'
        WHERE kode_pesanan = ?
          AND id_user = ?
          AND status = 'Menunggu Pembayaran'
    ");

    $stmt->execute([$lokasiFile, $kode, $idUser]);

    if ($stmt->rowCount() !== 1) {
        @unlink($tujuan);
        exit('Status pesanan berubah. Silakan periksa kembali pesanan.');
    }

} catch (PDOException $e) {
    @unlink($tujuan);
    exit('Terjadi kesalahan saat menyimpan bukti pembayaran.');
}

// Kembali ke detail pesanan
header(
    'Location: pembayaran.php?kode=' . urlencode($kode)
);
exit;
