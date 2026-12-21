<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

// Jika sudah login, arahkan ke halaman utama
if (current_user()) {
  redirect('index.php');
}

$err = null;

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();

  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  if (
    $username && $password &&
    try_login($mysqli, $username, $password)
  ) {
    redirect('index.php');
  } else {
    $err = "Username atau password salah.";
  }
}

// Menyesuaikan nama file logo yang tersedia
$logo = is_file(__DIR__ . '/../assets/logo0.jpg')
  ? '../assets/logo0.jpg'
  : '../assets/logoo.jpg';
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Login - SISFOSURAT</title>

  <style>
    * {
      box-sizing: border-box;
    }

    body.login-page {
      margin: 0;
      min-height: 100vh;
      font-family: Arial, sans-serif;

      background:
        linear-gradient(rgba(255, 255, 255, 0.35),
          rgba(255, 255, 255, 0.35)),
        url("../assets/bg-login.webp");

      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;

      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }

    .login-card {
      width: 100%;
      max-width: 400px;
      background: rgba(255, 255, 255, 0.96);
      border-radius: 15px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.20);
      overflow: hidden;
    }

    /* HEADER LOGIN */
    .login-header {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      padding: 25px 20px;
      border-bottom: 1px solid #eeeeee;
    }

    .login-logo {
      width: 48px;
      height: 55px;
      object-fit: contain;
    }

    .login-brand h2 {
      margin: 0;
      font-size: 23px;
      font-weight: 800;
      color: #172033;
    }

    .login-brand p {
      margin: 5px 0 0;
      font-size: 12px;
      color: #555;
      line-height: 1.4;
    }

    /* FORM */
    .login-form {
      padding: 25px 28px;
    }

    .login-form label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #303b4b;
      margin-bottom: 8px;
    }

    .login-input {
      width: 100%;
      height: 43px;
      padding: 10px 13px;
      border: 1px solid #d9dfe7;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      background: white;
      margin-bottom: 18px;
    }

    .login-input:focus {
      border-color: #0d6efd;
      box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.10);
    }

    /* PASSWORD */
    .password-box {
      position: relative;
    }

    .password-box .login-input {
      padding-right: 65px;
    }

    .show-password {
      position: absolute;
      right: 10px;
      top: 0;
      height: 43px;
      border: none;
      background: transparent;
      color: #0d6efd;
      font-size: 12px;
      cursor: pointer;
    }

    /* PESAN ERROR */
    .login-error {
      padding: 11px;
      margin-bottom: 18px;
      background: #fce8e8;
      border: 1px solid #f5c2c7;
      color: #842029;
      border-radius: 7px;
      font-size: 13px;
    }

    /* TOMBOL MASUK */
    .login-submit {
      width: 100%;
      height: 43px;
      border: none;
      border-radius: 8px;
      background: #1266cc;
      color: white;
      font-size: 14px;
      font-weight: bold;
      cursor: pointer;
      margin-top: 3px;
      transition: 0.2s;
    }

    .login-submit:hover {
      background: #084fa8;
    }

    /* FOOTER */
    .login-footer {
      padding: 13px 20px;
      border-top: 1px solid #eeeeee;
      font-size: 10px;
      color: #777;
      text-align: center;
    }

    @media (max-width: 480px) {
      .login-card {
        max-width: 360px;
      }

      .login-header {
        padding: 20px 12px;
      }

      .login-brand h2 {
        font-size: 20px;
      }

      .login-form {
        padding: 22px;
      }
    }
  </style>
</head>

<body class="login-page">

  <div class="login-card">

    <!-- HEADER -->
    <div class="login-header">

      <img src="<?= e($logo) ?>" alt="Logo Kecamatan" class="login-logo">

      <div class="login-brand">
        <h2>SISFOSURAT</h2>
        <p>Arsip Surat Masuk &amp; Keluar</p>
      </div>

    </div>

    <!-- FORM LOGIN -->
    <div class="login-form">

      <?php if ($err): ?>
        <div class="login-error">
          <?= e($err) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php">

        <?= csrf_token() ?>

        <label for="username">Username</label>

        <input class="login-input" type="text" id="username" name="username" placeholder="Masukkan username"
          autocomplete="username" required>

        <label for="password">Password</label>

        <div class="password-box">

          <input class="login-input" type="password" name="password" id="password" placeholder="Masukkan password"
            autocomplete="current-password" required>

          <button type="button" class="show-password" id="togglePassword">
            Lihat
          </button>

        </div>

        <button type="submit" class="login-submit">
          Masuk
        </button>

      </form>

    </div>

    <!-- FOOTER -->
    <div class="login-footer">
      © 2026 Kecamatan Tuah Madani - Sistem Informasi Pengarsipan
    </div>

  </div>

  <script>
    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');

    toggle.addEventListener('click', function () {

      if (password.type === 'password') {
        password.type = 'text';
        this.textContent = 'Sembunyikan';
      } else {
        password.type = 'password';
        this.textContent = 'Lihat';
      }

    });
  </script>

</body>

</html>