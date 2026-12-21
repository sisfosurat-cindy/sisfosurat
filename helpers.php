<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function redirect($path) {
  header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
  exit;
}

function flash($key, $msg=null) {
  if ($msg !== null) { $_SESSION['flash'][$key] = $msg; return; }
  $m = $_SESSION['flash'][$key] ?? null;
  if ($m) unset($_SESSION['flash'][$key]);
  return $m;
}

function is_post() { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

function active_menu($path) {
  $req = $_SERVER['REQUEST_URI'] ?? '';
  return (str_contains($req, $path)) ? 'active' : '';
}

function allowed_upload($filename) {
  $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
  return in_array($ext, ['pdf','doc','docx','jpg','jpeg','png']);
}

function store_upload($field) {
  if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
  if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
  if ($_FILES[$field]['size'] > 5 * 1024 * 1024) return null; // 5MB
  $name = $_FILES[$field]['name'];
  if (!allowed_upload($name)) return null;
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  $new = bin2hex(random_bytes(10)) . '.' . $ext;
  $dest = UPLOAD_DIR . '/' . $new;
  if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) return null;
  return $new;
}

/* ===== Tambahan: mapping tipe -> nama tabel ===== */
function surat_table(string $tipe): string {
  return ($tipe === 'keluar') ? 'surat_keluar' : 'surat_masuk';
}

function generate_nomor_surat(mysqli $db, string $tipe) {
  $year = date('Y');
  $table = surat_table($tipe);
  $stmt = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE YEAR(tanggal)=?");
  $stmt->bind_param('i', $year);
  $stmt->execute();
  $stmt->bind_result($count);
  $stmt->fetch();
  $stmt->close();
  $seq = str_pad((string)($count + 1), 3, '0', STR_PAD_LEFT);
  $kode = ($tipe==='masuk') ? 'SM' : 'SK';
  return "{$seq}/{$kode}/TM/{$year}";
}
