<?php
require_once "umum.php";

$stmt = mysqli_prepare($conn, "SELECT nama, pangkat, jabatan, qr_token FROM peserta WHERE event_id = ? ORDER BY nama");
mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);
$peserta = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
kepala('Cetak Semua QR');
?>
<style>
.kartu-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.kartu { background: #fff; border: 1px dashed #888; padding: 10px; text-align: center; break-inside: avoid; font-size: 12px; }
.kartu .qr img { margin: 8px auto; }
@media screen and (max-width: 600px) { .kartu-grid { grid-template-columns: repeat(2, 1fr); } }
</style>
<form class="d-flex gap-2 mb-3 no-print">
    <?= pilih_acara() ?>
    <button class="btn btn-primary">Tampilkan</button>
    <button type="button" class="btn btn-success" onclick="window.print()">Cetak</button>
</form>
<?php if (!$peserta): ?><p>Belum ada peserta di acara ini.</p><?php endif; ?>
<div class="kartu-grid">
<?php foreach ($peserta as $p): ?>
    <div class="kartu">
        <div><?= e($nama_acara) ?></div>
        <div class="qr" data-token="<?= e($p['qr_token']) ?>"></div>
        <strong><?= e($p['nama']) ?></strong><br><?= e(trim($p['pangkat'] . ' ' . $p['jabatan'])) ?>
    </div>
<?php endforeach; ?>
</div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.qr').forEach(el => new QRCode(el, { text: el.dataset.token, width: 130, height: 130 }));
</script>
</body></html>