<?php
// ===== Auth =====
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function current_user() { return $_SESSION['user'] ?? null; }
function is_admin() { return (current_user()['role'] ?? null) === 'admin'; }
function is_camat() { return (current_user()['role'] ?? null) === 'camat'; }

function require_login() {
  if (!current_user()) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
  }
}

function require_role($role) {
  require_login();
  $r = current_user()['role'] ?? '';
  if ($r !== $role) {
    http_response_code(403);
    exit('Forbidden.');
  }
}

function try_login(mysqli $db, $username, $password) {
  $stmt = $db->prepare("SELECT id, name, username, password_hash, role FROM users WHERE username=? LIMIT 1");
  $stmt->bind_param('s', $username);
  $stmt->execute();
  $res = $stmt->get_result();
  $u = $res->fetch_assoc();
  $stmt->close();
  if ($u && password_verify($password, $u['password_hash'])) {
    $_SESSION['user'] = [
      'id' => (int)$u['id'],
      'name' => $u['name'],
      'username' => $u['username'],
      'role' => $u['role']
    ];
    return true;
  }
  return false;
}

function do_logout() {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params["path"], $params["domain"],
      $params["secure"], $params["httponly"]
    );
  }
  session_destroy();
}