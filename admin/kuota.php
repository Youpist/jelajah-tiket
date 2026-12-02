<?php
require_once '../includes/db.php';

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$error = '';
$sukses = '';

// Ambil daftar venue
$venues = $pdo->query("
    SELECT id_venue, nama_venue
    FROM venues
    WHERE id_venue != 2
    ORDER BY nama_venue ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idVenue = (int)($_POST['id_venue'] ?? 0);
    $dari = $_POST['tanggal'] ?? '';
    $sampai = ($_POST['tanggal_sampai'] ?? '') !== '' ? $_POST['tanggal_sampai'] : $dari;
    $kuotaMaks = filter_var($_POST['kuota_maks'] ?? '', FILTER_VALIDATE_INT);

    $d1 = DateTime::createFromFormat('!Y-m-d', $dari);
    $d2 = DateTime::createFromFormat('!Y-m-d', $sampai);

    if (
        $idVenue <= 0 ||
        !$kuotaMaks ||
        $kuotaMaks < 1 ||
        !$d1 || !$d2 ||
        $d1->format('Y-m-d') !== $dari ||
        $d2->format('Y-m-d') !== $sampai ||
        $dari < date('Y-m-d') ||
        $d2 < $d1 ||
        $d1->diff($d2)->days > 365
    ) {
        $error = 'Data kuota tidak valid. Periksa kembali tanggal dan jumlah kuota.';
    } else {
        $stmt = $pdo->prepare("SELECT id_venue FROM venues WHERE id_venue = ?");
        $stmt->execute([$idVenue]);

        if (!$stmt->fetch()) {
            $error = 'Destinasi tidak ditemukan.';
        } else {
            $cari = $pdo->prepare("
                SELECT id_kuota, kuota_terpakai
                FROM daily_quota
                WHERE id_venue = ? AND tanggal = ?
                LIMIT 1
            ");
            $update = $pdo->prepare("UPDATE daily_quota SET kuota_maks = ? WHERE id_kuota = ?");
            $insert = $pdo->prepare("
                INSERT INTO daily_quota (id_venue, tanggal, kuota_maks, kuota_terpakai)
                VALUES (?, ?, ?, 0)
            ");

            $berhasil = 0;
            $dilewati = 0;

            for ($d = clone $d1; $d <= $d2; $d->modify('+1 day')) {
                $tgl = $d->format('Y-m-d');
                $cari->execute([$idVenue, $tgl]);
                $lama = $cari->fetch();

                if ($lama) {
                    // jangan turunkan di bawah tiket yang sudah terpakai
                    if ($kuotaMaks < (int)$lama['kuota_terpakai']) {
                        $dilewati++;
                        continue;
                    }
                    $update->execute([$kuotaMaks, $lama['id_kuota']]);
                } else {
                    $insert->execute([$idVenue, $tgl, $kuotaMaks]);
                }
                $berhasil++;
            }

            $sukses = $berhasil . ' tanggal berhasil disimpan.';
            if ($dilewati > 0) {
                $sukses .= ' ' . $dilewati . ' tanggal dilewati karena kuota lebih kecil dari tiket yang sudah terpakai.';
            }
        }
    }
}

// Ambil data kuota (hari ini ke depan)
$daftarKuota = $pdo->query("
    SELECT
        dq.id_kuota,
        dq.tanggal,
        dq.kuota_maks,
        dq.kuota_terpakai,
        v.nama_venue
    FROM daily_quota dq
    JOIN venues v ON dq.id_venue = v.id_venue
    WHERE dq.tanggal >= CURDATE()
    ORDER BY v.nama_venue ASC, dq.tanggal ASC
    LIMIT 200
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Kuota - Jelajah Tiket</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE ?>admin/admin.css">

    <style>
        h1 { font-size: 24px; margin-bottom: 25px; }
        h2 { font-size: 18px; font-weight: normal; margin-bottom: 15px; }

        .form-box, .table-box {
            border: 1px solid #d8e1dc;
            border-radius: 9px;
            padding: 22px;
            margin-bottom: 30px;
            box-shadow: 0 3px 7px #00000018;
        }

        .form-group { margin-bottom: 17px; }
        label { display: block; font-size: 13px; margin-bottom: 8px; color: #555; }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d8e1dc;
            border-radius: 7px;
            font-size: 14px;
        }

        .btn {
            border: none;
            background: #207458;
            color: white;
            padding: 12px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover { background: #185b45; }

        .alert { padding: 13px; border-radius: 7px; margin-bottom: 18px; font-size: 13px; }
        .error { background: #fce8e8; color: #a33; }
        .success { background: #e5f2e8; color: #207458; }

        .table-box { overflow-x: auto; padding: 0; }
        table { width: 100%; border-collapse: collapse; min-width: 550px; }
        th, td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #ddd;
            font-size: 13px;
        }
        th { font-weight: normal; }
        .sisa-habis { color: #dc2626; font-weight: 700; }
    </style>
</head>

<body>

<?php $menuAktif = 'kuota'; require __DIR__ . '/_sidebar.php'; ?>

    <main class="adm-content">

        <h1>Kelola Kuota Tiket</h1>

        <div class="form-box">
            <h2>Atur Kuota Destinasi</h2>

            <?php if ($error): ?>
                <div class="alert error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($sukses): ?>
                <div class="alert success"><?= e($sukses) ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>Destinasi</label>
                    <select name="id_venue" required>
                        <option value="">-- Pilih Destinasi --</option>
                        <?php foreach ($venues as $v): ?>
                            <option value="<?= (int)$v['id_venue'] ?>">
                                <?= e($v['nama_venue']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Dari Tanggal</label>
                    <input type="date" name="tanggal" min="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label>Sampai Tanggal (kosongkan kalau hanya satu hari)</label>
                    <input type="date" name="tanggal_sampai" min="<?= date('Y-m-d') ?>">
                </div>

                <div class="form-group">
                    <label>Kuota Maksimal per Hari (Jumlah Tiket)</label>
                    <input type="number" name="kuota_maks" min="1" placeholder="Contoh: 100" required>
                </div>

                <button type="submit" class="btn">Simpan Kuota</button>

            </form>
        </div>

        <h2>Daftar Kuota Destinasi</h2>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Destinasi</th>
                        <th>Tanggal</th>
                        <th>Kuota Maksimal</th>
                        <th>Terpakai</th>
                        <th>Sisa Kuota</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($daftarKuota): ?>
                    <?php foreach ($daftarKuota as $q): ?>
                        <?php $sisa = max(0, (int)$q['kuota_maks'] - (int)$q['kuota_terpakai']); ?>
                        <tr>
                            <td><?= e($q['nama_venue']) ?></td>
                            <td><?= e(tgl_id($q['tanggal'])) ?></td>
                            <td><?= (int)$q['kuota_maks'] ?></td>
                            <td><?= (int)$q['kuota_terpakai'] ?></td>
                            <td class="<?= $sisa === 0 ? 'sisa-habis' : '' ?>"><?= $sisa ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="padding:30px;color:#999">Belum ada data kuota.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

</div>

</body>
</html>