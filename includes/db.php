<?php
// Tampilkan error saat pengembangan (HAPUS 2 baris ini kalau sudah di hosting Hestia)
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

function jt_env($k, $d) {
    $v = getenv($k);
    if ($v === false || $v === '') $v = $_ENV[$k] ?? ($_SERVER[$k] ?? '');
    return ($v === false || $v === '') ? $d : $v;
}

function jt_env_any(array $keys, $d) {
    foreach ($keys as $k) {
        $v = jt_env($k, '');
        if ($v !== '') return $v;
    }
    return $d;
}

define('BASE', jt_env('BASE_URL', '/jelajah-tiket/'));

function jt_auto_import(PDO $pdo) {
    // Impor database.sql sekali jika DB_AUTO_IMPORT=1 dan tabel users belum ada.
    if (jt_env('DB_AUTO_IMPORT', '0') !== '1') return;
    if ($pdo->query("SHOW TABLES LIKE 'users'")->fetch()) return;
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    $pdo->exec(file_get_contents(__DIR__ . '/../database.sql'));
}

$jt_db_url = jt_env_any(['MYSQL_URL', 'DATABASE_URL'], '');
$jt_parts = $jt_db_url !== '' ? parse_url($jt_db_url) : [];
$jt_host = jt_env_any(['MYSQLHOST', 'MYSQL_HOST'], $jt_parts['host'] ?? 'localhost');
$jt_port = jt_env_any(['MYSQLPORT', 'MYSQL_PORT'], (string)($jt_parts['port'] ?? '3306'));
$jt_name = jt_env_any(['MYSQLDATABASE', 'MYSQL_DATABASE'], isset($jt_parts['path']) ? ltrim($jt_parts['path'], '/') : 'jelajah_tiket');
$jt_user = jt_env_any(['MYSQLUSER', 'MYSQL_USER'], $jt_parts['user'] ?? 'root');
$jt_pass = jt_env_any(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'MYSQL_ROOT_PASSWORD'], $jt_parts['pass'] ?? '');

$pdo = new PDO(
    'mysql:host=' . $jt_host . ';port=' . $jt_port . ';dbname=' . $jt_name . ';charset=utf8mb4',
    $jt_user,
    $jt_pass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

jt_auto_import($pdo);

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function rp($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function tgl_id($d) {
    $h = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $b = [
        1=>'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember'
    ];
    $t = strtotime($d);
    return $h[date('w',$t)] . ', ' . date('j',$t) . ' ' .
        $b[(int)date('n',$t)] . ' ' . date('Y',$t);
}

function wajib_login() {
    if (empty($_SESSION['user'])) {
        header('Location: ' . BASE . 'auth.php');
        exit;
    }
}

function wajib_admin() {
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        header('Location: ' . BASE . 'admin/login.php');
        exit;
    }
}

function kartu($d) { ?>
    <a class="kartu" href="<?= BASE ?>destinasi.php?id=<?= $d['id'] ?>">
        <div class="kartu-img" style="background-image:url('<?= BASE ?><?= e($d['foto']) ?>')">
            <span class="tag"><?= e($d['kategori']) ?></span>
            <?php if ($d['diskon'] > 0): ?>
                <span class="hemat">Hemat <?= (int)$d['diskon'] ?>%</span>
            <?php endif; ?>
        </div>
        <div class="kartu-isi">
            <h3><?= e($d['nama']) ?></h3>
            <p class="lokasi"><?= e($d['lokasi']) ?></p>
            <p class="harga"><?= rp($d['harga_mulai']) ?></p>
        </div>
    </a>
<?php }

// Sisa kuota satu paket tiket pada tanggal tertentu (dari tabel daily_quota)
function sisaKuota(PDO $pdo, int $idPaket, string $tanggal): int {
    $stmt = $pdo->prepare("
        SELECT q.kuota_maks - q.kuota_terpakai
        FROM tickets t
        JOIN daily_quota q
            ON q.id_venue = t.id_venue AND q.tanggal = ?
        WHERE t.id_paket = ?
        LIMIT 1
    ");
    $stmt->execute([$tanggal, $idPaket]);

    $sisa = $stmt->fetchColumn();

    return $sisa === false ? 0 : max(0, (int)$sisa);
}

// Jenis tarif untuk satu tanggal: 'highseason', 'weekend', atau 'weekday'
function tipeHariTanggal(PDO $pdo, string $tanggal): string {
    try {
        $stmt = $pdo->prepare("
            SELECT 1 FROM high_season
            WHERE ? BETWEEN tgl_mulai AND tgl_selesai
            LIMIT 1
        ");
        $stmt->execute([$tanggal]);

        if ($stmt->fetchColumn()) {
            return 'highseason';
        }
    } catch (PDOException $e) {
        // tabel high_season belum dibuat: abaikan
    }

    $w = (int)date('w', strtotime($tanggal));

    return ($w === 0 || $w === 6) ? 'weekend' : 'weekday';
}

function labelTipeHari($tipe): string {
    $label = [
        'weekday' => 'Weekday',
        'weekend' => 'Weekend',
        'highseason' => 'High Season'
    ];

    return $label[$tipe] ?? ucfirst((string)$tipe);
}

// Jumlah tamu di atas kapasitas standar (hanya untuk paket tenda)
function tamuTambahan(array $item): int {
    $std = (int)($item['kapasitas_standar'] ?? 0);
    $orang = (int)($item['jumlah_orang'] ?? 0);

    if ($std < 1 || $orang < 1) {
        return 0;
    }

    return max(0, $orang - $std * (int)$item['jumlah_tiket']);
}

// Total satu baris keranjang: harga x jumlah + biaya tamu tambahan
function hitungTotalItem(array $item): float {
    $total = (float)$item['harga'] * (int)$item['jumlah_tiket'];
    $total += tamuTambahan($item) * (float)($item['biaya_tamu_tambahan'] ?? 0);

    return $total;
}
