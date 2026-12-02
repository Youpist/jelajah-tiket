<?php
require_once '../includes/db.php';
wajib_login();

$id = (int)($_GET['id'] ?? 0);

// ======================================
// CEK KUOTA BERDASARKAN TANGGAL
// ======================================
if (isset($_GET['cek_kuota'])) {
    header('Content-Type: application/json; charset=utf-8');

    $tanggal = $_GET['tanggal'] ?? '';
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);

    if (!$date || $date->format('Y-m-d') !== $tanggal) {
        echo json_encode([
            'tersedia' => false,
            'pesan' => 'Tanggal tidak valid.'
        ]);
        exit;
    }

    $tipe = tipeHariTanggal($pdo, $tanggal);

    $stmt = $pdo->prepare("
        SELECT kuota_maks, kuota_terpakai
        FROM daily_quota
        WHERE id_venue = ? AND tanggal = ?
        LIMIT 1
    ");
    $stmt->execute([$id, $tanggal]);
    $kuota = $stmt->fetch();

    if (!$kuota) {
        echo json_encode([
            'tersedia' => false,
            'tipe_hari' => $tipe,
            'pesan' => 'Kuota untuk tanggal ini belum tersedia.'
        ]);
        exit;
    }

    $sisa = max(
        0,
        (int)$kuota['kuota_maks'] - (int)$kuota['kuota_terpakai']
    );

    echo json_encode([
        'tersedia' => $sisa > 0,
        'tipe_hari' => $tipe,
        'sisa' => $sisa,
        'maks' => (int)$kuota['kuota_maks'],
        'terpakai' => (int)$kuota['kuota_terpakai'],
        'pesan' => $sisa > 0
            ? 'Kuota masih tersedia.'
            : 'Maaf, kuota untuk tanggal ini sudah habis.'
    ]);
    exit;
}

// ======================================
// AMBIL DATA DESTINASI
// ======================================
$stmt = $pdo->prepare("
    SELECT id_venue, nama_venue, lokasi, foto
    FROM venues
    WHERE id_venue = ?
");
$stmt->execute([$id]);
$venue = $stmt->fetch();

if (!$venue) {
    exit('Destinasi tidak ditemukan.');
}

// ======================================
// AMBIL PAKET TIKET
// ======================================
$stmt = $pdo->prepare("
    SELECT id_paket, nama_paket, tipe_hari, harga,
           kapasitas_standar, kapasitas_maks,
           biaya_tamu_tambahan, keterangan
    FROM tickets
    WHERE id_venue = ?
    ORDER BY tipe_hari ASC, id_paket ASC
");
$stmt->execute([$id]);
$semuaPaket = $stmt->fetchAll();

// Pisahkan paket tenda (punya kapasitas) dari paket tiket biasa
$tenda = [];
$paket = [];

foreach ($semuaPaket as $p) {
    if ($p['kapasitas_maks'] !== null) {
        $nama = $p['nama_paket'];

        if (!isset($tenda[$nama])) {
            $tenda[$nama] = [
                'nama'  => $nama,
                'std'   => (int)$p['kapasitas_standar'],
                'maks'  => (int)$p['kapasitas_maks'],
                'biaya' => (float)$p['biaya_tamu_tambahan'],
                'ket'   => (string)$p['keterangan'],
                'harga' => []
            ];
        }

        $tenda[$nama]['harga'][$p['tipe_hari']] = (float)$p['harga'];
    } else {
        $paket[] = $p;
    }
}

$modeTenda = !empty($tenda);

if (!$modeTenda && !$paket) {
    exit('Tiket untuk destinasi ini belum tersedia.');
}

$judul = 'Beli Tiket - ' . $venue['nama_venue'];

require_once '../includes/header.php';
?>

<?php if ($modeTenda): ?>
<style>
.tenda-daftar {
    display: grid;
    gap: 12px;
    margin: 6px 0 18px;
}

.tenda-kartu {
    display: block;
    cursor: pointer;
    margin: 0;
}

.tenda-kartu input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.tenda-isi {
    display: grid;
    gap: 6px;
    padding: 16px 18px;
    border: 2px solid #dfe6e1;
    border-radius: 18px;
    background: #fff;
    transition: border-color .15s, background .15s;
}

.tenda-kartu:hover .tenda-isi {
    border-color: #9fcdb5;
}

.tenda-kartu input:checked + .tenda-isi {
    border-color: #1f6f50;
    background: #e6f2ec;
}

.tenda-kartu input:focus-visible + .tenda-isi {
    box-shadow: 0 0 0 3px rgba(31, 111, 80, .2);
}

.tenda-isi strong {
    font-size: 1.1rem;
    color: #1f2937;
}

.tenda-isi small {
    color: #6b7280;
}

.tenda-kap {
    color: #1f6f50;
    font-weight: 600;
    font-size: .92rem;
}

.tenda-harga {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 14px;
    font-size: .88rem;
    color: #374151;
}

.tenda-harga b {
    color: #d00000;
}

.ringkasan-harga {
    display: none;
    margin: 14px 0 18px;
    padding: 14px 16px;
    border-radius: 16px;
    background: #f3f8f3;
    color: #385b43;
    line-height: 1.7;
}

.ringkasan-harga .baris {
    display: flex;
    justify-content: space-between;
    gap: 12px;
}

.ringkasan-harga .total {
    margin-top: 6px;
    padding-top: 8px;
    border-top: 1px solid #cfe0d6;
    font-weight: 700;
    color: #1f2937;
}

.ringkasan-harga .peringatan {
    color: #b00020;
}

.hint-orang {
    display: block;
    margin-top: 6px;
    color: #6b7280;
    font-size: .85rem;
}
</style>
<?php endif; ?>

<main class="konten">

    <h2 class="judul-seksi">Pilih Tiket</h2>

    <div class="card-pemesanan">

        <h3><?= e($venue['nama_venue']) ?></h3>
        <p><?= e($venue['lokasi']) ?></p>

        <form action="keranjang-tambah.php" method="POST" id="formPemesanan">

            <input
                type="hidden"
                name="id_venue"
                value="<?= (int)$venue['id_venue'] ?>"
            >

<?php if ($modeTenda): ?>

            <label>Pilih Tipe Tenda</label>

            <div class="tenda-daftar">
                <?php foreach ($tenda as $t): ?>
                    <label class="tenda-kartu">
                        <input
                            type="radio"
                            name="nama_tenda"
                            value="<?= e($t['nama']) ?>"
                            required
                        >
                        <span class="tenda-isi">
                            <strong><?= e($t['nama']) ?></strong>
                            <?php if ($t['ket'] !== ''): ?>
                                <small><?= e($t['ket']) ?></small>
                            <?php endif; ?>
                            <span class="tenda-kap">
                                Kapasitas standar <?= (int)$t['std'] ?> orang, maksimal <?= (int)$t['maks'] ?> orang
                            </span>
                            <span class="tenda-harga">
                                <?php foreach (['weekday' => 'Weekday', 'weekend' => 'Weekend', 'highseason' => 'High Season'] as $k => $lbl): ?>
                                    <?php if (isset($t['harga'][$k])): ?>
                                        <span><?= $lbl ?> <b><?= rp($t['harga'][$k]) ?></b></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </span>
                            <small>Tamu di atas standar: <?= rp($t['biaya']) ?>/orang</small>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>

            <label>Tanggal Kunjungan</label>

            <input
                type="date"
                name="tgl_kunjungan"
                id="tgl_kunjungan"
                min="<?= date('Y-m-d') ?>"
                required
            >

            <div
                id="infoKuota"
                style="
                    display:none;
                    margin:12px 0 18px;
                    padding:14px;
                    border-radius:16px;
                    background:#f3f8f3;
                    color:#385b43;
                "
            >
                <strong id="statusKuota"></strong>
                <p id="detailKuota" style="margin:6px 0 0;"></p>
            </div>

            <label>Jumlah Tenda</label>

            <input
                type="number"
                name="jumlah_tiket"
                id="jumlah_tiket"
                min="1"
                max="5"
                value="1"
                required
            >

            <label>Jumlah Orang</label>

            <input
                type="number"
                name="jumlah_orang"
                id="jumlah_orang"
                min="1"
                value="1"
                required
            >
            <span class="hint-orang" id="hintOrang">Pilih tipe tenda dulu.</span>

            <div class="ringkasan-harga" id="ringkasanHarga"></div>

            <button
                type="submit"
                class="btn"
                id="tombolPesan"
                disabled
            >
                + Tambahkan ke Keranjang
            </button>

<?php else: ?>

            <label>Pilih Paket Tiket</label>

            <select name="id_paket" required>
                <option value="">-- Pilih Paket --</option>

                <?php foreach ($paket as $p): ?>
                    <option value="<?= (int)$p['id_paket'] ?>">
                        <?= e($p['nama_paket']) ?>
                        (<?= e(labelTipeHari($p['tipe_hari'])) ?>)
                        - <?= rp($p['harga']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Tanggal Kunjungan</label>

            <input
                type="date"
                name="tgl_kunjungan"
                id="tgl_kunjungan"
                min="<?= date('Y-m-d') ?>"
                required
            >

            <div
                id="infoKuota"
                style="
                    display:none;
                    margin:12px 0 18px;
                    padding:14px;
                    border-radius:12px;
                    background:#f3f8f3;
                    color:#385b43;
                "
            >
                <strong id="statusKuota"></strong>
                <p id="detailKuota" style="margin:6px 0 0;"></p>
            </div>

            <label>Jumlah Tiket</label>

            <input
                type="number"
                name="jumlah_tiket"
                id="jumlah_tiket"
                min="1"
                max="10"
                value="1"
                required
            >

            <button
                type="submit"
                class="btn"
                id="tombolPesan"
                disabled
            >
                + Tambahkan ke Keranjang
            </button>

<?php endif; ?>

        </form>

    </div>

</main>

<?php if ($modeTenda): ?>
<script>
const TENDA = <?= json_encode($tenda, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const LABEL_TIPE = {
    weekday: 'Weekday',
    weekend: 'Weekend',
    highseason: 'High Season'
};

const tanggalInput = document.getElementById('tgl_kunjungan');
const tendaInput = document.getElementById('jumlah_tiket');
const orangInput = document.getElementById('jumlah_orang');

const infoKuota = document.getElementById('infoKuota');
const statusKuota = document.getElementById('statusKuota');
const detailKuota = document.getElementById('detailKuota');

const hintOrang = document.getElementById('hintOrang');
const ringkasan = document.getElementById('ringkasanHarga');
const tombolPesan = document.getElementById('tombolPesan');

let sisaKuota = 0;
let tipeHari = '';

function rupiah(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}

function tendaTerpilih() {
    const r = document.querySelector('input[name="nama_tenda"]:checked');
    return r ? TENDA[r.value] : null;
}

function hitung() {
    const t = tendaTerpilih();
    const n = parseInt(tendaInput.value) || 0;
    const o = parseInt(orangInput.value) || 0;

    let valid = false;

    ringkasan.style.display = 'none';
    ringkasan.innerHTML = '';

    if (t) {
        orangInput.max = t.maks * n;
        hintOrang.textContent =
            'Standar ' + t.std + ' orang/tenda, maksimal ' + t.maks +
            ' orang/tenda. Tamu di atas standar: ' + rupiah(t.biaya) + '/orang.';
    } else {
        hintOrang.textContent = 'Pilih tipe tenda dulu.';
    }

    if (t && tipeHari && n >= 1 && o >= 1) {
        const harga = t.harga[tipeHari];

        ringkasan.style.display = 'block';

        if (harga === undefined) {
            ringkasan.innerHTML =
                '<span class="peringatan">Tarif ' + LABEL_TIPE[tipeHari] +
                ' untuk tenda ini belum tersedia.</span>';
        } else if (o > t.maks * n) {
            ringkasan.innerHTML =
                '<span class="peringatan">Jumlah orang melebihi kapasitas maksimal (' +
                (t.maks * n) + ' orang).</span>';
        } else if (n > sisaKuota) {
            ringkasan.innerHTML =
                '<span class="peringatan">Jumlah tenda melebihi sisa kuota.</span>';
        } else {
            const lebih = Math.max(0, o - t.std * n);
            const total = harga * n + lebih * t.biaya;

            let html =
                '<div class="baris"><span>Tarif ' + LABEL_TIPE[tipeHari] +
                ' (' + n + ' tenda × ' + rupiah(harga) + ')</span><span>' +
                rupiah(harga * n) + '</span></div>';

            if (lebih > 0) {
                html +=
                    '<div class="baris"><span>Tamu tambahan (' + lebih +
                    ' orang × ' + rupiah(t.biaya) + ')</span><span>' +
                    rupiah(lebih * t.biaya) + '</span></div>';
            }

            html +=
                '<div class="baris total"><span>Total</span><span>' +
                rupiah(total) + '</span></div>';

            ringkasan.innerHTML = html;
            valid = sisaKuota > 0;
        }
    }

    tombolPesan.disabled = !valid;
}

document.querySelectorAll('input[name="nama_tenda"]').forEach(function (r) {
    r.addEventListener('change', function () {
        const t = tendaTerpilih();
        const n = parseInt(tendaInput.value) || 1;

        if (t) {
            orangInput.value = t.std * n;
        }

        hitung();
    });
});

tendaInput.addEventListener('input', function () {
    const t = tendaTerpilih();
    const n = parseInt(this.value) || 1;

    if (t) {
        const o = parseInt(orangInput.value) || 1;

        if (o > t.maks * n) {
            orangInput.value = t.maks * n;
        }
    }

    hitung();
});

orangInput.addEventListener('input', hitung);

tanggalInput.addEventListener('change', cekKuota);

async function cekKuota() {
    const tanggal = tanggalInput.value;

    infoKuota.style.display = 'block';
    statusKuota.textContent = 'Memeriksa kuota...';
    detailKuota.textContent = '';

    tombolPesan.disabled = true;
    sisaKuota = 0;
    tipeHari = '';

    if (!tanggal) {
        infoKuota.style.display = 'none';
        hitung();
        return;
    }

    try {
        const params = new URLSearchParams({
            id: '<?= (int)$id ?>',
            cek_kuota: '1',
            tanggal: tanggal
        });

        const response = await fetch(
            window.location.pathname + '?' + params.toString()
        );

        const data = await response.json();

        tipeHari = data.tipe_hari || '';

        if (data.tersedia) {
            sisaKuota = data.sisa;

            statusKuota.textContent = '✓ ' + data.pesan;

            detailKuota.textContent =
                'Tarif tanggal ini: ' + (LABEL_TIPE[tipeHari] || tipeHari) +
                '. Sisa ' + data.sisa + ' tenda dari ' + data.maks + ' tenda.';

            tendaInput.max = Math.min(5, data.sisa);

            if (parseInt(tendaInput.value) > data.sisa) {
                tendaInput.value = Math.min(5, data.sisa);
            }
        } else {
            statusKuota.textContent = '✕ ' + data.pesan;
            detailKuota.textContent = '';
            tendaInput.max = 1;
        }

    } catch (error) {
        statusKuota.textContent = 'Gagal memeriksa kuota.';
        detailKuota.textContent = 'Silakan coba pilih tanggal lagi.';
    }

    hitung();
}

document.getElementById('formPemesanan').addEventListener(
    'submit',
    function (event) {
        if (tombolPesan.disabled) {
            event.preventDefault();
            alert('Periksa kembali tipe tenda, tanggal, dan jumlah orang.');
        }
    }
);
</script>

<?php else: ?>
<script>
const tanggalInput = document.getElementById('tgl_kunjungan');
const jumlahInput = document.getElementById('jumlah_tiket');

const infoKuota = document.getElementById('infoKuota');
const statusKuota = document.getElementById('statusKuota');
const detailKuota = document.getElementById('detailKuota');

const tombolPesan = document.getElementById('tombolPesan');

let sisaKuota = 0;

tanggalInput.addEventListener('change', cekKuota);

jumlahInput.addEventListener('input', function () {
    const jumlah = parseInt(this.value) || 0;

    if (jumlah > sisaKuota || jumlah < 1) {
        this.setCustomValidity('Jumlah tiket tidak sesuai dengan sisa kuota.');
    } else {
        this.setCustomValidity('');
    }
});

async function cekKuota() {
    const tanggal = tanggalInput.value;

    infoKuota.style.display = 'block';
    statusKuota.textContent = 'Memeriksa kuota...';
    detailKuota.textContent = '';

    tombolPesan.disabled = true;
    sisaKuota = 0;

    if (!tanggal) {
        infoKuota.style.display = 'none';
        return;
    }

    try {
        const params = new URLSearchParams({
            id: '<?= (int)$id ?>',
            cek_kuota: '1',
            tanggal: tanggal
        });

        const response = await fetch(
            window.location.pathname + '?' + params.toString()
        );

        const data = await response.json();

        if (data.tersedia) {
            sisaKuota = data.sisa;

            statusKuota.textContent = '✓ ' + data.pesan;

            detailKuota.textContent =
                'Sisa ' + data.sisa +
                ' tiket dari ' + data.maks +
                ' tiket. Terpakai: ' +
                data.terpakai + ' tiket.';

            jumlahInput.max = Math.min(10, data.sisa);

            if (parseInt(jumlahInput.value) > data.sisa) {
                jumlahInput.value = Math.min(10, data.sisa);
            }

            tombolPesan.disabled = false;
        } else {
            statusKuota.textContent = '✕ ' + data.pesan;
            detailKuota.textContent = '';

            jumlahInput.max = 1;
            tombolPesan.disabled = true;
        }

    } catch (error) {
        statusKuota.textContent = 'Gagal memeriksa kuota.';
        detailKuota.textContent = 'Silakan coba pilih tanggal lagi.';
        tombolPesan.disabled = true;
    }
}

document.getElementById('formPemesanan').addEventListener(
    'submit',
    function (event) {
        const jumlah = parseInt(jumlahInput.value) || 0;

        if (!tanggalInput.value || jumlah < 1 || jumlah > sisaKuota) {
            event.preventDefault();
            alert('Periksa kembali tanggal dan jumlah tiket.');
        }
    }
);
</script>
<?php endif; ?>

</body>
</html>
