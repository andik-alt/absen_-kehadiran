<?php
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT p.nama, p.qr_token, e.nama_event
    FROM peserta p LEFT JOIN events e ON p.event_id = e.id WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$p) {
    header("Location: peserta.php");
    exit;
}

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kartu Akses Peserta - EventAttend</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    body {
        background-color: #f8f9fa;
    }
    /* Berikan ID khusus pada area kartu yang ingin dijadikan gambar */
    .card-akses {
        max-width: 450px;
        margin: 0 auto;
        border: none;
        border-radius: 16px;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
        background: #ffffff;
    }
    @media print {
        .btn { display: none !important; }
    }
</style>
</head>
<body class="py-5">

<div class="container">
    <!-- Area yang akan ditangkap / di-download oleh html2canvas -->
    <div id="captureArea" class="card card-akses p-4 text-center mb-3">
        <h4 class="fw-bold mb-1">EventAttend</h4>
        <p class="text-muted small mb-4">Kartu Akses Peserta</p>
        <hr class="text-muted opacity-25">

        <h5 class="text-primary fw-bold mb-2"><?= e($p['nama']) ?></h5>
        <p class="text-muted small px-2 mb-4">
            Acara: <?= e($p['nama_event']) ?>
        </p>

        <!-- Bagian QR Code -->
        <div class="mb-3">
            <div id="qrcode"></div>
        </div>

        <div class="text-muted" style="font-size: 12px;">
            Token Akses / Kode Manual:<br>
            <strong class="text-dark"><?= e($p['qr_token']) ?></strong>
        </div>
        
        <p class="text-muted small mt-3 mb-0" style="font-size: 11px;">
            Tunjukkan QR Code ini kepada panitia saat check-in.
        </p>
    </div>

    <!-- Tombol-tombol Aksi (berada di luar area capture agar tombol tidak ikut tercetak di gambar) -->
    <div class="text-center" style="max-width: 450px; margin: 0 auto;">
        <div class="d-grid gap-2">
            <!-- Tombol Simpan QR Code -->
            <button type="button" id="btnSimpan" class="btn btn-success fw-semibold">
                <i class="fa-solid fa-download me-2"></i> Simpan QR Code (Gambar)
            </button>
            
            <!-- Tombol Cetak Kartu yang sudah ada -->
            <button type="button" onclick="window.print()" class="btn btn-outline-primary fw-semibold">
                <i class="fa-solid fa-print me-2"></i> Cetak Kartu
            </button>

            <a href="peserta.php" class="btn btn-dark fw-semibold">
                Kembali ke Data Peserta
            </a>
        </div>
    </div>
</div>

<!-- Library html2canvas CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
new QRCode(document.getElementById('qrcode'), {
    text: <?= json_encode($p['qr_token']) ?>,
    width: 180,
    height: 180
});

document.getElementById('btnSimpan').addEventListener('click', function () {
    const btn = this;
    const label = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';

    html2canvas(document.getElementById('captureArea'), { scale: 2 })
        .then(canvas => {
            const link = document.createElement('a');
            link.download = <?= json_encode('kartu-peserta-' . $id . '.png') ?>;
            link.href = canvas.toDataURL('image/png');
            link.click();
        })
        .catch(() => alert('Gagal menyimpan gambar.'))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = label;
        });
});
</script>
</body>
</html>