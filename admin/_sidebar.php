
<?php
// Sidebar untuk seluruh halaman admin
$menuAktif = $menuAktif ?? '';

$menuAdmin = [
    [
        'judul' => 'Dashboard',
        'ikon' => 'fa-table-columns',
        'kunci' => 'dashboard',
        'href' => 'admin/dashboard.php',
        'anak' => []
    ],

    [
        'judul' => 'Venue',
        'ikon' => 'fa-location-dot',
        'anak' => [
            ['venue-tambah', 'api/venue-tambah.php', 'Tambah Venue', 'fa-plus'],
            ['venue', 'api/venue.php', 'Kelola Venue', 'fa-list'],
            ['kategori', 'api/kategori.php', 'Kategori', 'fa-tag'],
            ['kuota', 'admin/kuota.php', 'Kelola Kuota', 'fa-ticket'],
        ]
    ],

    [
        'judul' => 'Akun',
        'ikon' => 'fa-user',
        'anak' => [
            ['akun', 'admin/akun.php', 'Kelola Akun', 'fa-users'],
            ['admin-tambah', 'admin/admin-tambah.php', 'Buat Admin', 'fa-user-plus'],
        ]
    ],

    [
        'judul' => 'Analitik',
        'ikon' => 'fa-chart-column',
        'anak' => [
            ['analitik', 'admin/analitik.php', 'Analitik', 'fa-chart-line'],
            ['transaksi', 'admin/transaksi.php', 'Transaksi', 'fa-receipt'],
        ]
    ],
];
?>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #d1dcd5;
    color: #207458;
}

.adm-judul {
    color: #777;
    padding: 12px 20px;
    font-size: 14px;
}

.adm-layout {
    display: flex;
    min-height: calc(100vh - 45px);
    margin: 0 20px 20px;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
}

.adm-sidebar {
    width: 230px;
    padding: 26px 20px;
    border-right: 1px solid #eee;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
}

.adm-logo {
    display: block;
    font-size: 19px;
    font-weight: 800;
    color: #207458;
    text-decoration: none;
    margin: 0 8px 28px;
}

.adm-grup {
    margin-bottom: 18px;
}

.adm-judul-grup {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    font-size: 14px;
    font-weight: 700;
    color: #207458;
    text-decoration: none;
    border-bottom: 1px solid #e5e5e5;
    margin-bottom: 6px;
}

.adm-judul-grup i {
    width: 18px;
    min-width: 18px;
    text-align: center;
    font-size: 14px;
}

a.adm-judul-grup:hover,
a.adm-judul-grup.aktif {
    background: #e6f2ec;
    border-radius: 8px;
    border-bottom-color: transparent;
}

.adm-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    margin: 2px 0;
    font-size: 13px;
    color: #888;
    text-decoration: none;
    border-radius: 8px;
    transition: background .15s, color .15s;
}

.adm-link i {
    width: 18px;
    min-width: 18px;
    text-align: center;
    font-size: 13px;
}

.adm-link:hover {
    color: #207458;
    background: #f1f7f3;
}

.adm-link.aktif {
    color: #207458;
    font-weight: 700;
    background: #e6f2ec;
}

.adm-keluar {
    margin-top: auto;
    padding: 14px 8px 0;
    color: #b44;
    text-decoration: none;
    font-size: 13px;
}

.adm-keluar:hover {
    text-decoration: underline;
}

.adm-content {
    flex: 1;
    padding: 28px;
    min-width: 0;
}

@media (max-width: 700px) {
    .adm-layout {
        margin: 0 10px 10px;
        flex-direction: column;
    }

    .adm-sidebar {
        width: 100%;
        border-right: none;
        border-bottom: 1px solid #eee;
    }

    .adm-content {
        padding: 20px;
    }
}
</style>

<p class="adm-judul">Dashboard Admin</p>

<div class="adm-layout">

    <aside class="adm-sidebar">

        <a class="adm-logo" href="<?= BASE ?>admin/dashboard.php">
            JELAJAH 🎟 TIKET
        </a>

        <?php foreach ($menuAdmin as $g): ?>
            <div class="adm-grup">

                <?php if (empty($g['anak'])): ?>

                    <a class="adm-judul-grup <?= $menuAktif === $g['kunci'] ? 'aktif' : '' ?>"
                       href="<?= BASE . $g['href'] ?>">
                        <i class="fa-solid <?= $g['ikon'] ?>"></i>
                        <?= e($g['judul']) ?>
                    </a>

                <?php else: ?>

                    <div class="adm-judul-grup">
                        <i class="fa-solid <?= $g['ikon'] ?>"></i>
                        <?= e($g['judul']) ?>
                    </div>

                    <?php foreach ($g['anak'] as [$kunci, $href, $label, $ikonAnak]): ?>

                        <a class="adm-link <?= $menuAktif === $kunci ? 'aktif' : '' ?>"
                           href="<?= BASE . $href ?>">
                            <i class="fa-solid <?= $ikonAnak ?>"></i>
                            <?= e($label) ?>
                        </a>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
        <?php endforeach; ?>

        <a class="adm-keluar" href="<?= BASE ?>admin/logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            Keluar dari Admin
        </a>

    </aside>
