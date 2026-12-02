<?php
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

function jt_auto_import(PDO $pdo) {
    // Impor database.sql sekali jika DB_AUTO_IMPORT=1 dan tabel users belum ada.
    if (jt_env('DB_AUTO_IMPORT', '0') !== '1') return;
    if ($pdo->query("SHOW TABLES LIKE 'users'")->fetch()) return;
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    $pdo->exec(file_get_contents(__DIR__ . '/database.sql'));
}

$jt_db_url = jt_env_any(['MYSQL_URL', 'DATABASE_URL'], '');
$jt_parts = $jt_db_url !== '' ? parse_url($jt_db_url) : [];
$host = jt_env_any(['MYSQLHOST', 'MYSQL_HOST'], $jt_parts['host'] ?? 'localhost');
$port = jt_env_any(['MYSQLPORT', 'MYSQL_PORT'], (string)($jt_parts['port'] ?? '3306'));
$user = jt_env_any(['MYSQLUSER', 'MYSQL_USER'], $jt_parts['user'] ?? 'root');
$password = jt_env_any(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'MYSQL_ROOT_PASSWORD'], $jt_parts['pass'] ?? '');
$database = jt_env_any(['MYSQLDATABASE', 'MYSQL_DATABASE'], isset($jt_parts['path']) ? ltrim($jt_parts['path'], '/') : 'jelajah_tiket');

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    jt_auto_import($pdo);

} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function json_out($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
