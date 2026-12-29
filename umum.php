<?php
// Bagian bersama untuk fitur admin
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

function e($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

$acara = mysqli_fetch_all(mysqli_query($conn, "SELECT id, nama_event, tanggal FROM events ORDER BY tanggal DESC"), MYSQLI_ASSOC);
$event_id = (int)($_REQUEST['event_id'] ?? ($acara[0]['id'] ?? 0));
$nama_acara = '';
foreach ($acara as $a) {
    if ((int)$a['id'] === $event_id) $nama_acara = $a['nama_event'];
}

function pilih_acara() {
    global $acara, $event_id;
    $h = '<select name="event_id" class="form-select">';
    foreach ($acara as $a) {
        $s = (int)$a['id'] === $event_id ? ' selected' : '';
        $h .= '<option value="' . (int)$a['id'] . '"' . $s . '>' . e($a['nama_event']) . ' (' . e($a['tanggal']) . ')</option>';
    }
    return $h . '</select>';
}

function kepala($judul) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($judul) . ' - EventAttend</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '<link href="style.css" rel="stylesheet"></head><body class="bg-light">'
        . '<nav class="navbar navbar-dark bg-primary"><div class="container"><a href="dashboard.php" class="navbar-brand fw-bold">EventAttend</a>'
        . '<a href="dashboard.php" class="btn btn-light btn-sm">Dashboard</a></div></nav>'
        . '<div class="container py-4"><h3 class="fw-bold mb-3 no-print">' . e($judul) . '</h3>';
}