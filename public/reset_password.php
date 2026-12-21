<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$admin = password_hash('admin123', PASSWORD_DEFAULT);
$camat = password_hash('camat123', PASSWORD_DEFAULT);

$stmt = $mysqli->prepare("UPDATE users SET password_hash=? WHERE username='admin'");
$stmt->bind_param('s', $admin);
$stmt->execute();

$stmt = $mysqli->prepare("UPDATE users SET password_hash=? WHERE username='camat'");
$stmt->bind_param('s', $camat);
$stmt->execute();

echo "Password berhasil diperbaiki!";
?>