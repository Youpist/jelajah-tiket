<?php
require_once __DIR__ . '/db.php';

$jumlahKeranjang = 0;

if (!empty($_SESSION['user'])) {
    $idUser = (int) $_SESSION['user']['id'];

    $stmtKeranjang = $pdo->prepare("
        SELECT COUNT(*)
        FROM cart_items
        WHERE id_user = ?
    ");

    $stmtKeranjang->execute([$idUser]);
    $jumlahKeranjang = (int) $stmtKeranjang->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= BASE ?>style.css">
    <link rel="stylesheet" href="<?= BASE ?>style-2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
    /* ===== Area kanan navbar (keranjang, riwayat, profil) ===== */
    .navbar .auth { display: flex; align-items: center; gap: 12px; }

    /* Pill putih: Riwayat Transaksi */
    .navbar .nav-pill {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 18px;
        background: #fff; color: #1f2937;
        font-size: 14px; font-weight: 500; text-decoration: none;
        border-radius: 999px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        transition: transform .15s, box-shadow .15s;
        white-space: nowrap;
    }
    .navbar .nav-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    /* Tombol keranjang hijau + badge */
    .navbar .nav-cart {
        position: relative;
        display: grid; place-items: center;
        width: 42px; height: 38px;
        background: #1f6f50; color: #fff;
        border-radius: 12px; text-decoration: none;
        transition: background .15s;
    }
    .navbar .nav-cart:hover { background: #17573f; }
    .navbar .nav-cart .nav-badge {
        position: absolute; top: -7px; right: -7px;
        min-width: 18px; height: 18px; padding: 0 5px;
        display: grid; place-items: center;
        background: #fff; color: #1f6f50;
        font-size: 11px; font-weight: 700;
        border-radius: 999px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.2);
    }
    /* Avatar + dropdown */
    .navbar .nav-profile { position: relative; }
    .navbar .nav-avatar-btn {
        display: flex; align-items: center; gap: 6px;
        background: none; border: none; padding: 0; cursor: pointer;
    }
    .navbar .nav-avatar {
        display: grid; place-items: center;
        width: 38px; height: 38px;
        background: #fff; color: #1f6f50;
        border-radius: 50%;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    .navbar .nav-chev { font-size: 11px; color: #6b7280; }

    .navbar .nav-dropdown {
        display: none;
        position: absolute; right: 0; top: calc(100% + 10px);
        min-width: 190px;
        background: #fff; border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        overflow: hidden; z-index: 200;
    }
    .navbar .nav-dropdown.show { display: block; }
    .navbar .nav-dropdown .nav-user {
        padding: 12px 16px;
        font-size: 13px; font-weight: 600; color: #1f2937;
        background: #e6f2ec;
    }
    .navbar .nav-dropdown .nav-logout {
        display: flex; align-items: center; gap: 8px;
        padding: 12px 16px;
        color: #dc2626; font-size: 14px; text-decoration: none;
    }
    .navbar .nav-dropdown .nav-logout:hover { background: #fef2f2; }

    @media (max-width: 700px) {
        .navbar .nav-pill span { display: none; }
        .navbar .nav-pill { padding: 10px 12px; }
    }
    </style>
</head>
<body>

<header class="navbar">

    <a href="<?= BASE ?>">
        <img class="logo"
             src="<?= BASE ?>img/logo.png"
             alt="Jelajah Tiket">
    </a>

    <form class="search"
          action="<?= BASE ?>kategori_user.php"
          method="get">

        <input
            type="text"
            name="q"
            placeholder="Cari pelarian alam terbaik"
            value="<?= e($_GET['q'] ?? '') ?>"
        >
    </form>

    <nav class="menu">
        <a href="<?= BASE ?>kategori_user.php?k=curug">Curug</a>
        <a href="<?= BASE ?>kategori_user.php?k=camping">Camping Ground</a>
        <a href="<?= BASE ?>kategori_user.php?k=hiking">Hiking</a>
    </nav>

    <div class="auth">

        <?php if (!empty($_SESSION['user'])): ?>

            <a href="<?= BASE ?>transaksi/riwayat.php" class="nav-pill">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>Riwayat Transaksi</span>
            </a>

            <a href="<?= BASE ?>transaksi/keranjang.php"
               class="nav-cart"
               aria-label="Keranjang">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php if ($jumlahKeranjang > 0): ?>
                    <span class="nav-badge"><?= $jumlahKeranjang ?></span>
                <?php endif; ?>
            </a>

            <div class="nav-profile">
                <button type="button" class="nav-avatar-btn" id="navAvatarBtn">
                    <span class="nav-avatar"><i class="fa-solid fa-user"></i></span>
                    <i class="fa-solid fa-chevron-down nav-chev"></i>
                </button>

                <div class="nav-dropdown" id="navDropdown">
                    <div class="nav-user"><?= e($_SESSION['user']['nama']) ?></div>
                    <a class="nav-logout" href="<?= BASE ?>logout.php">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </a>
                </div>
            </div>

        <?php else: ?>

            <a class="btn btn-outline"
               href="<?= BASE ?>auth.php?tab=masuk">
                Masuk
            </a>

            <a class="btn"
               href="<?= BASE ?>auth.php?tab=daftar">
                Daftar
            </a>

        <?php endif; ?>

    </div>

</header>

<script>
(function () {
    var btn = document.getElementById('navAvatarBtn');
    var menu = document.getElementById('navDropdown');
    if (!btn || !menu) return;

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        menu.classList.toggle('show');
    });
    document.addEventListener('click', function () {
        menu.classList.remove('show');
    });
})();
</script>
