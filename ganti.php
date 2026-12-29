<?php
$db = new mysqli('localhost', 'root', '', 'event_attend');

$username  = 'admin';          // akun yang mau diganti
$sandiBaru = 'admin1234';   // sandi baru

$hash = password_hash($sandiBaru, PASSWORD_BCRYPT);

$stmt = $db->prepare('UPDATE users SET password = ? WHERE username = ?');
$stmt->bind_param('ss', $hash, $username);
$stmt->execute();

echo $stmt->affected_rows === 1
    ? 'Sandi berhasil diganti'
    : 'Gagal: username tidak ditemukan';