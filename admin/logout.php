
<?php
require_once '../includes/db.php';

// Jika admin menekan tombol Yes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    $_SESSION = [];
    session_destroy();

    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Logout</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #d1dcd5;
            font-family: Arial, sans-serif;
        }

        .popup {
            width: 90%;
            max-width: 380px;
            padding: 35px 30px;
            background: white;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .popup h2 {
            margin: 0 0 12px;
            color: #294b3a;
        }

        .popup p {
            color: #666;
            font-size: 14px;
            margin-bottom: 28px;
        }

        .buttons {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        button {
            border: none;
            padding: 11px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .yes {
            background: #294b3a;
            color: white;
        }

        .no {
            background: #e8eee9;
            color: #294b3a;
        }
    </style>
</head>

<body>

    <div class="popup">
        <h2>Konfirmasi Logout</h2>

        <p>Apakah kamu yakin ingin keluar dari akun admin?</p>

        <div class="buttons">
            <form method="POST">
                <button type="submit" name="confirm_logout" value="1" class="yes">
                    Yes
                </button>
            </form>

            <button type="button" class="no" onclick="history.back()">
                No
            </button>
        </div>
    </div>

</body>
</html>