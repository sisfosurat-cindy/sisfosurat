<?php
// ===== DB (mysqli) =====
$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_errno) {
  http_response_code(500);
  echo "DB connection failed: " . htmlspecialchars($mysqli->connect_error);
  exit;
}
$mysqli->set_charset('utf8mb4');