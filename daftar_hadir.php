<?php
require_once "umum.php";

$status = $_GET['status'] ?? 'semua';
$stmt = mysqli_prepare($conn, "SELECT p.nama, p.pangkat, p.jabatan, a.waktu_hadir
    FROM peserta p LEFT JOIN absensi a ON a.peserta_id = p.id WHERE p.event_id = ? ORDER BY p.nama");
mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$total = count($data);
$jumlah_hadir = count(array_filter($data, fn($r) => $r['waktu_hadir']));
$info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT tanggal, lokasi FROM events WHERE id = " . (int)$event_id));
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$t = $info ? strtotime($info['tanggal']) : false;
$tanggal = $t ? date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t) : '-';

if ($status === 'hadir') $data = array_filter($data, fn($r) => $r['waktu_hadir']);
if ($status === 'belum') $data = array_filter($data, fn($r) => !$r['waktu_hadir']);

// Urutan pangkat, tertinggi di atas. Tambahkan pangkat lain bila perlu.
$urutan = ['KOMBES','AKBP','KOMPOL','AKP','IPTU','IPDA','AIPTU','AIPDA','BRIPKA','BRIGPOL','BRIGADIR','BRIPTU','BRIPDA','PENATA TK I','PENATA','PENDA TK I','PENDA'];
function peringkat($pangkat) {
    global $urutan;
    $p = trim(preg_replace('/[.\s]+/', ' ', strtoupper($pangkat ?? '')));
    $i = array_search($p, $urutan);
    return $i === false ? 99 : $i;
}
usort($data, fn($x, $y) => [peringkat($x['pangkat']), $x['nama']] <=> [peringkat($y['pangkat']), $y['nama']]);

if (isset($_GET['ekspor'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="daftar-hadir-' . $event_id . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    // Cegah isi sel dibaca Excel sebagai rumus
    $aman = fn($v) => preg_match('/^[=+\-@]/', $v ?? '') ? "'" . $v : ($v ?? '');
    fputcsv($f, ['No', 'Nama', 'Pangkat', 'Jabatan', 'Waktu Hadir'], ';', '"', '');
    $no = 1;
    foreach ($data as $r) {
        fputcsv($f, [$no++, $aman($r['nama']), $aman($r['pangkat']), $aman($r['jabatan']), $r['waktu_hadir'] ?: 'Belum hadir'], ';', '"', '');
    }
    exit;
}
kepala('Daftar Hadir');
?>
<style>
.filter { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .5rem; }
.filter select[name=event_id] { grid-column: 1 / -1; min-width: 0; text-overflow: ellipsis; }
.judul-cetak { line-height: 1.6; overflow-wrap: anywhere; }
.hadir { min-width: 760px; }
.hadir th, .hadir td { vertical-align: middle; line-height: 1.4; }
.lembar { background: #fff; padding: 2rem; border-radius: 10px; border: 1px solid var(--line); box-shadow: 0 10px 30px rgba(20,33,61,.08); }
.kop { text-align: center; border-bottom: 3px double var(--navy); padding-bottom: .8rem; margin-bottom: 1rem; }
.ringkas { display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; margin-bottom: 1rem; text-align: center; }
.ringkas div { border: 1px solid var(--line); border-top: 3px solid var(--brass); border-radius: 8px; padding: .5rem; }
.ringkas strong { display: block; font-size: 1.5rem; color: var(--navy); }
@media screen and (max-width: 600px) { .lembar { padding: 1rem; } }
.ttd { width: 240px; margin: 2rem 0 0 auto; text-align: center; break-inside: avoid; }
.ttd p { margin-bottom: 4.5rem; }
@media print {
    .lembar { border: 0; box-shadow: none !important; padding: 0; }
    .ringkas strong { font-size: 14px; }
    @page { size: A4 portrait; margin: 12mm; }
    .table-responsive { overflow: visible !important; }
    .hadir { min-width: 0; width: 100%; table-layout: fixed; font-size: 10px; }
    .hadir th, .hadir td { padding: 5px 4px !important; white-space: normal !important; overflow-wrap: anywhere; border: 1px solid #000 !important; }
    .hadir th:nth-child(1) { width: 6%; }
    .hadir th:nth-child(2) { width: 34%; }
    .hadir th:nth-child(3) { width: 16%; }
    .hadir th:nth-child(4) { width: 27%; }
    .hadir th:nth-child(5) { width: 17%; }
    .hadir tr { break-inside: avoid; }
}
</style>
<form class="filter mb-3 no-print">
    <?= pilih_acara() ?>
    <select name="status" class="form-select">
        <?php foreach (['semua' => 'Semua', 'hadir' => 'Hadir', 'belum' => 'Belum hadir'] as $k => $v): ?>
        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary">Tampilkan</button>
    <button class="btn btn-outline-primary" name="ekspor" value="1">Excel</button>
    <button type="button" class="btn btn-success" onclick="window.print()">Cetak/PDF</button>
</form>
<div class="lembar">
<div class="kop judul-cetak">
    <h4 class="fw-bold mb-1">DAFTAR HADIR</h4>
    <div class="fw-semibold"><?= e($nama_acara) ?></div>
    <div class="small"><?= e($tanggal) ?><?= !empty($info['lokasi']) ? ', ' . e($info['lokasi']) : '' ?></div>
</div>
<div class="ringkas">
    <div><strong><?= $total ?></strong>Peserta</div>
    <div><strong><?= $jumlah_hadir ?></strong>Hadir</div>
    <div><strong><?= $total - $jumlah_hadir ?></strong>Belum hadir</div>
</div>
<div class="table-responsive">
<table class="table hadir">
    <thead><tr><th>No</th><th>Nama</th><th>Pangkat</th><th>Jabatan</th><th>Waktu Hadir</th></tr></thead>
    <tbody>
    <?php $no = 1; foreach ($data as $r): ?>
        <tr><td><?= $no++ ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['pangkat']) ?></td><td><?= e($r['jabatan']) ?></td>
        <td><?php if ($r['waktu_hadir']): ?><?= e(date('H:i', strtotime($r['waktu_hadir']))) ?> WIB<?php else: ?><span class="text-danger">Belum hadir</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="5" class="text-center">Tidak ada data.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<div class="ttd">
    <p>Penanggung Jawab,</p>
    <div>(.........................................)</div>
</div>
</div></div></body></html>