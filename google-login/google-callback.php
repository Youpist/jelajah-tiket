<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/google-config.php';

$state = $_GET['state'] ?? '';
$expectedState = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if (!$state || !$expectedState || !hash_equals($expectedState, $state)) {
    $_SESSION['auth_error'] = 'Validasi login Google gagal. Silakan coba lagi.';
    header('Location: ' . BASE . 'auth.php?tab=masuk');
    exit;
}
if (!empty($_GET['error'])) {
    $_SESSION['auth_error'] = 'Login Google dibatalkan atau gagal.';
    header('Location: ' . BASE . 'auth.php?tab=masuk');
    exit;
}
$code = $_GET['code'] ?? '';
if ($code === '') {
    $_SESSION['auth_error'] = 'Kode autentikasi Google tidak diterima.';
    header('Location: ' . BASE . 'auth.php?tab=masuk');
    exit;
}

// Tukar authorization code menjadi access token.
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20
]);
$tokenResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($tokenResponse === false || $httpCode !== 200) {
    error_log('Google token exchange error: ' . $curlError . ' / HTTP ' . $httpCode . ' / ' . $tokenResponse);
    $_SESSION['auth_error'] = 'Gagal memverifikasi akun Google. Coba lagi.';
    header('Location: ' . BASE . 'auth.php?tab=masuk');
    exit;
}
$tokenData = json_decode($tokenResponse, true);
$accessToken = $tokenData['access_token'] ?? '';
if (!$accessToken) {
    $_SESSION['auth_error'] = 'Token Google tidak valid.';
    header('Location: ' . BASE . 'auth.php?tab=masuk');
    exit;
}

// Ambil profil dasar dari Google (openid/email/profile).
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt_array($ch, [
    CURLOPT_HTTPGET => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20
]);
$userResponse = curl_exec($ch);
$userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$userInfo = $userResponse ? json_decode($userResponse, true) : null;
$email = strtolower(trim($userInfo['email'] ?? ''));
$name = trim($userInfo['name'] ?? 'Pengguna Google');
$emailVerified = filter_var($userInfo['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

if ($userHttpCode !== 200 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
    $_SESSION['auth_error'] = 'Email Google tidak berhasil diverifikasi.';
    header('Location: ' . BASE . 'auth.php?tab=masuk');
    exit;
}

// Jika email sudah ada, masuk menggunakan akun user yang cocok.
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$account = $stmt->fetch();

if ($account) {
    if ($account['role'] !== 'user') {
        $_SESSION['auth_error'] = 'Login Google hanya tersedia untuk akun wisatawan.';
        header('Location: ' . BASE . 'auth.php?tab=masuk');
        exit;
    }
} else {
    // Akun baru dibuat sebagai user. no_hp dan password_hash wajib di DB,
    // sehingga no_hp dikosongkan dan password acak tidak digunakan untuk login manual.
    $randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password_hash, role) VALUES (?, ?, '', ?, 'user')");
    $stmt->execute([$name, $email, $randomPassword]);
    $account = [
        'id_user' => (int)$pdo->lastInsertId(),
        'nama' => $name,
        'role' => 'user'
    ];
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => (int)$account['id_user'],
    'nama' => $account['nama'],
    'role' => $account['role']
];
header('Location: ' . BASE);
exit;
