<?php
require_once "config.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Mengambil statistik peserta
$query_total = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM peserta"
);

$query_hadir = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM absensi"
);

$total = mysqli_fetch_assoc($query_total)['total'];
$hadir = mysqli_fetch_assoc($query_hadir)['total'];
$belum = $total - $hadir;

$nama = htmlspecialchars($_SESSION['nama']);
$role = htmlspecialchars($_SESSION['role']);
?>

<?php
$persen = $total > 0 ? round($hadir / $total * 100) : 0;
$menu = [
    ['scan.php', 'qr-code-scan', 'Scan QR', 'Catat kehadiran lewat kamera', false],
    ['riwayat.php', 'clock-history', 'Riwayat Hadir', 'Siapa yang sudah check-in', false],
    ['peserta.php', 'people', 'Manajemen Peserta', 'Kelola peserta, acara, dan QR', true],
    ['daftar_hadir.php', 'clipboard-check', 'Daftar Hadir', 'Cetak atau ekspor per acara', true],
    ['laporan.php', 'bar-chart', 'Laporan', 'Rekap kehadiran per acara', true],
    ['cetak_qr.php', 'printer', 'Cetak Semua QR', 'Kartu QR seluruh peserta', true],
    ['impor_peserta.php', 'upload', 'Impor Peserta', 'Tambah banyak dari CSV', true],
];
$kartu = [['Total peserta', $total, 'people-fill', '#14213d'], ['Sudah hadir', $hadir, 'check-circle-fill', '#198754'], ['Belum hadir', $belum, 'hourglass-split', '#c0392b']];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard - EventAttend</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">
<style>
:root { --halus: cubic-bezier(.22,1,.36,1); }
.container > .hero, .container > .row { animation: none; }
.muncul { animation: masuk .8s var(--halus) both; animation-delay: calc(var(--i) * 70ms); }
@keyframes masuk { from { opacity: 0; translate: 0 22px; } }
.panel { display: flex; justify-content: space-between; align-items: center; gap: 1.5rem; flex-wrap: wrap; color: #fff; padding: 2rem; border-radius: 18px; background: linear-gradient(120deg, #14213d, #2b4478, #14213d); background-size: 220% 100%; animation: masuk .8s var(--halus) both, geser 12s ease-in-out infinite alternate; }
@keyframes geser { to { background-position: 100% 0; } }
.panel h3 { color: #fff; }
.cincin { position: relative; width: 140px; height: 140px; }
.cincin svg { rotate: -90deg; }
.cincin circle { fill: none; stroke-width: 10; }
.cincin .isi { stroke: #e3c48b; stroke-linecap: round; stroke-dasharray: 100; stroke-dashoffset: calc(100 - var(--p)); animation: putar 1.6s var(--halus) .2s both; }
@keyframes putar { from { stroke-dashoffset: 100; } }
.cincin div { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; font-size: 1.8rem; font-weight: 700; }
.cincin small { font-size: .8rem; font-weight: 400; }
.angka, .aksi { background: #fff; border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 6px 20px rgba(20,33,61,.06); transition: transform .45s var(--halus), box-shadow .45s var(--halus); }
.angka { display: flex; align-items: center; gap: 1rem; padding: 1.25rem; }
.angka i { font-size: 1.6rem; color: var(--w); background: color-mix(in srgb, var(--w) 12%, #fff); padding: .5rem .8rem; border-radius: 12px; }
.angka strong { display: block; font-size: 2rem; line-height: 1.1; color: var(--w); }
.aksi { display: block; height: 100%; padding: 1.25rem; text-decoration: none; color: var(--ink); }
.aksi i { display: inline-block; font-size: 1.7rem; color: var(--brass); transition: transform .45s var(--halus); }
.aksi strong { display: block; color: var(--navy); margin-top: .4rem; }
.aksi small { color: #6b7280; }
.angka:hover, .aksi:hover, .aksi:focus-visible { transform: translateY(-5px); box-shadow: 0 16px 32px rgba(20,33,61,.14); }
.aksi:hover i { transform: scale(1.18) rotate(-6deg); }
</style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand fw-bold">EventAttend</span>
        <a href="logout.php" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
</nav>
<div class="container py-4">
    <div class="panel">
        <div>
            <h3 class="fw-bold mb-1">Selamat datang, <?= $nama ?></h3>
            <span class="badge bg-light text-dark"><?= $role ?></span>
            <div id="jam" class="mt-3"></div>
        </div>
        <div class="cincin" style="--p: <?= $persen ?>">
            <svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="52" stroke="rgba(255,255,255,.18)"/><?php if ($persen > 0): ?><circle class="isi" cx="60" cy="60" r="52" pathLength="100"/><?php endif; ?></svg>
            <div><?= $persen ?>%<small>kehadiran</small></div>
        </div>
    </div>

    <div class="row g-3 mt-1">
    <?php foreach ($kartu as $i => [$label, $nilai, $ikon, $warna]): ?>
        <div class="col-md-4 muncul" style="--i: <?= $i + 2 ?>">
            <div class="angka" style="--w: <?= $warna ?>"><i class="bi bi-<?= $ikon ?>"></i><div><strong data-angka><?= $nilai ?></strong><?= $label ?></div></div>
        </div>
    <?php endforeach; ?>
    </div>

    <h5 class="fw-bold mt-4 mb-3">Menu</h5>
    <div class="row g-3">
    <?php $i = 5; foreach ($menu as [$url, $ikon, $judul, $ket, $admin]): if ($admin && $_SESSION['role'] !== 'admin') continue; ?>
        <div class="col-6 col-lg-3 muncul" style="--i: <?= $i++ ?>">
            <a href="<?= $url ?>" class="aksi"><i class="bi bi-<?= $ikon ?>"></i><strong><?= $judul ?></strong><small><?= $ket ?></small></a>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<script>
// Jam berjalan
const jam = () => document.getElementById('jam').textContent =
    new Date().toLocaleString('id-ID', { dateStyle: 'full', timeStyle: 'medium' });
jam(); setInterval(jam, 1000);

// Angka statistik menghitung naik
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-angka]').forEach(el => {
        const akhir = Number(el.textContent);
        let mulai;
        requestAnimationFrame(function langkah(t) {
            mulai ??= t;
            const p = Math.min((t - mulai) / 1400, 1);
            el.textContent = Math.round(akhir * (1 - (1 - p) ** 3));
            if (p < 1) requestAnimationFrame(langkah);
        });
    });
}
</script>
</body>
</html>