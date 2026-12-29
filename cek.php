<?php
$hasil = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sandi = $_POST['sandi'] ?? '';
    $hash  = trim($_POST['hash'] ?? '');

    $hasil = password_verify($sandi, $hash)
        ? 'COCOK'
        : 'TIDAK COCOK. Hash baru untuk sandi ini: ' . password_hash($sandi, PASSWORD_BCRYPT);
}
?>
<form method="post">
    <p>Sandi: <input type="text" name="sandi" required></p>
    <p>Hash: <input type="text" name="hash" size="70" required></p>
    <button>Cek</button>
</form>
<p><?= htmlspecialchars($hasil) ?></p>