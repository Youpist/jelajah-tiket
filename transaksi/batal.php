<?php
require_once '../includes/db.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: riwayat.php');
    exit;
}

$kode = trim($_POST['kode'] ?? '');
$idUser = (int)($_SESSION['user']['id'] ?? 0);
if ($kode === '' || $idUser < 1) {
    header('Location: riwayat.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE kode_pesanan = ? AND id_user = ? FOR UPDATE");
    $stmt->execute([$kode, $idUser]);
    $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pesanan || $pesanan['status'] !== 'Menunggu Pembayaran') {
        $pdo->rollBack();
        header('Location: pembayaran.php?kode=' . urlencode($kode) . '&pesan=gagal_batal');
        exit;
    }

    $stmt = $pdo->prepare("SELECT ti.id_paket, ti.tgl_kunjungan, ti.jumlah_tiket, t.id_venue FROM transaction_items ti JOIN tickets t ON ti.id_paket = t.id_paket WHERE ti.kode_pesanan = ?");
    $stmt->execute([$kode]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kompatibilitas order lama yang belum memiliki detail item.
    if (!$items && !empty($pesanan['id_paket']) && !empty($pesanan['tgl_kunjungan'])) {
        $stmt = $pdo->prepare("SELECT id_venue FROM tickets WHERE id_paket = ? LIMIT 1");
        $stmt->execute([(int)$pesanan['id_paket']]);
        $venueId = $stmt->fetchColumn();
        if ($venueId) {
            $items[] = ['id_venue' => (int)$venueId, 'tgl_kunjungan' => $pesanan['tgl_kunjungan'], 'jumlah_tiket' => (int)$pesanan['jumlah_tiket']];
        }
    }

    $stmtKuota = $pdo->prepare("UPDATE daily_quota SET kuota_terpakai = GREATEST(kuota_terpakai - ?, 0) WHERE id_venue = ? AND tanggal = ?");
    foreach ($items as $item) {
        $stmtKuota->execute([(int)$item['jumlah_tiket'], (int)$item['id_venue'], $item['tgl_kunjungan']]);
    }

    $stmt = $pdo->prepare("UPDATE transactions SET status = 'Dibatalkan' WHERE kode_pesanan = ? AND id_user = ? AND status = 'Menunggu Pembayaran'");
    $stmt->execute([$kode, $idUser]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Update status gagal.');

    $pdo->commit();
    header('Location: pembayaran.php?kode=' . urlencode($kode) . '&pesan=berhasil_batal');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Pembatalan transaksi: ' . $e->getMessage());
    header('Location: pembayaran.php?kode=' . urlencode($kode) . '&pesan=gagal_batal');
    exit;
}
