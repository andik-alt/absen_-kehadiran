<?php
require_once "umum.php";
csrf_check();

$pesan = '';
$jenis = 'danger';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['csv'] ?? null;
    if (!$nama_acara || !$file || $file['error'] !== UPLOAD_ERR_OK) {
        $pesan = 'Pilih acara dan file CSV.';
    } else {
        $isi = file_get_contents($file['tmp_name']);
        if (substr($isi, 0, 2) === 'PK') {
            $pesan = 'Itu file Excel (.xlsx). Simpan dulu sebagai CSV.';
        } else {
            $f = fopen($file['tmp_name'], 'r');
            $pemisah = substr_count(strtok($isi, "\n"), ';') > 0 ? ';' : ',';
            $ins = mysqli_prepare($conn, "INSERT INTO peserta (event_id, nama, pangkat, jabatan, qr_token) VALUES (?, ?, ?, ?, ?)");
            $cek = mysqli_prepare($conn, "SELECT id FROM peserta WHERE event_id = ? AND nama = ?");
            $masuk = $lewat = 0;
            mysqli_begin_transaction($conn);
            try {
                while (($b = fgetcsv($f, null, $pemisah, '"', '')) !== false) {
                    $b = array_map(function ($v) {
                        $v = trim(str_replace("\xEF\xBB\xBF", '', $v ?? ''));
                        if (function_exists('mb_check_encoding') && !mb_check_encoding($v, 'UTF-8')) {
                            $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
                        }
                        return $v;
                    }, $b);
                    [$nama, $pangkat, $jabatan] = array_pad($b, 3, '');
                    if ($nama === '' || strtolower($nama) === 'nama') continue;
                    mysqli_stmt_bind_param($cek, "is", $event_id, $nama);
                    mysqli_stmt_execute($cek);
                    if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) { $lewat++; continue; }
                    $token = bin2hex(random_bytes(16));
                    mysqli_stmt_bind_param($ins, "issss", $event_id, $nama, $pangkat, $jabatan, $token);
                    mysqli_stmt_execute($ins);
                    $masuk++;
                }
                mysqli_commit($conn);
                $jenis = 'success';
                $pesan = "$masuk peserta ditambahkan, $lewat dilewati karena nama sudah ada.";
            } catch (mysqli_sql_exception $ex) {
                mysqli_rollback($conn);
                $pesan = 'Impor dibatalkan, tidak ada data yang disimpan. Periksa isi file.';
            }
        }
    }
}
kepala('Impor Peserta');
?>
<div class="card mx-auto" style="max-width:600px"><div class="card-body">
    <?php if ($pesan): ?><div class="alert alert-<?= $jenis ?>"><?= e($pesan) ?></div><?php endif; ?>
    <p>Susunan kolom: <strong>Nama, Pangkat, Jabatan</strong>. Di Excel, pilih Save As lalu CSV.</p>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="mb-3"><?= pilih_acara() ?></div>
        <input type="file" name="csv" accept=".csv" class="form-control mb-3" required>
        <button class="btn btn-primary">Impor</button>
        <a href="peserta.php" class="btn btn-secondary">Lihat peserta</a>
    </form>
</div></div></div></body></html>