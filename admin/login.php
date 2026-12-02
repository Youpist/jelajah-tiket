
<?php
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sandi = $_POST['sandi'] ?? '';

    $st = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? AND role = 'admin'"
    );

    $st->execute([$email]);
    $admin = $st->fetch();

    if ($admin && password_verify($sandi, $admin['password_hash'])) {

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $admin['id_user'],
            'nama' => $admin['nama'],
            'role' => 'admin'
        ];

        header('Location: dashboard.php');
        exit;

    } else {
        $error = 'Email atau kata sandi administrator salah.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - Jelajah Tiket</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #d1dcd5;
            color: #111;
            min-height: 100vh;
            padding: 15px;
        }

        .judul {
            color: #777;
            margin-bottom: 10px;
        }

        .login-container {
            background: white;
            min-height: calc(100vh - 55px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .login-box {
            width: 100%;
            max-width: 630px;
        }

        .logo {
            color: #207458;
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 18px;
        }

        h1 {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .deskripsi {
            color: #888;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin: 16px 0 12px;
        }

        input {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #c5d5cc;
            border-radius: 15px;
            background: #e8eeea;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #207458;
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 13px;
            background: #207458;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 34px;
        }

        button:hover {
            background: #175d46;
        }

        .error {
            background: #ffe5e5;
            color: #b42318;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .catatan {
            background: #e8eeea;
            border: 1px solid #c5d5cc;
            border-radius: 12px;
            padding: 14px;
            color: #888;
            font-size: 13px;
            margin-top: 50px;
            line-height: 1.5;
        }
    </style>
</head>

<body>

    <p class="judul">Masuk sebagai admin</p>

    <main class="login-container">
        <div class="login-box">

            <div class="logo">JELAJAH 🎟 TIKET</div>

            <h1>Masuk ke Dashboard Admin</h1>

            <p class="deskripsi">
                Masuk menggunakan akun administrator untuk mengelola
                destinasi, kuota harian, dan validasi pesanan.
            </p>

            <?php if ($error): ?>
                <div class="error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <label>Email Administrator</label>
                <input
                    type="email"
                    name="email"
                    placeholder="contoh@gmail.com"
                    required
                >

                <label>Kata Sandi</label>
                <input
                    type="password"
                    name="sandi"
                    placeholder="Masukkan kata sandi"
                    required
                >

                <button type="submit">
                    🛡 Masuk ke Dashboard
                </button>

            </form>

            <div class="catatan">
                🔒 Akses Terbatas: Halaman ini khusus administrator
                terdaftar sistem Jelajah Tiket.
            </div>

        </div>
    </main>

</body>
</html>
