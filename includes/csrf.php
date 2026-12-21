<?php
// ===== CSRF =====
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function csrf_token()
{
  // Buat token hanya jika belum tersedia
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }

  $token = $_SESSION['csrf_token'];

  return '<input type="hidden" name="csrf_token" value="' .
    htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_check()
{
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = $_POST['csrf_token'] ?? '';
    $keep = $_SESSION['csrf_token'] ?? '';

    if (
      empty($sent) ||
      empty($keep) ||
      !hash_equals($keep, $sent)
    ) {
      http_response_code(400);
      exit('Invalid CSRF token.');
    }
  }
}
