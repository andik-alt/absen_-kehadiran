<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "event_attend";

$conn = mysqli_connect(
    $host,
    $user,
    $password,
    $database
);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Perlindungan CSRF untuk semua form POST
function csrf_field() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_check() {
    if ($_SERVER["REQUEST_METHOD"] === "POST"
        && (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? '')))) {
        http_response_code(403);
        die("Sesi form tidak valid. Muat ulang halaman lalu coba lagi.");
    }
}
?>