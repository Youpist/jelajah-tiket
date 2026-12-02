<?php
// File ini berada di folder /google-login, jadi includes/db.php satu folder di atas.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/google-config.php';

if (GOOGLE_CLIENT_ID === 'ISI_CLIENT_ID_ANDA' || GOOGLE_CLIENT_SECRET === 'ISI_CLIENT_SECRET_ANDA') {
    http_response_code(500);
    exit('Google OAuth belum dikonfigurasi. Isi Client ID dan Client Secret di google-config.php.');
}


$state = bin2hex(random_bytes(24));
$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'prompt' => 'select_account'
];

$googleUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $googleUrl);
exit;