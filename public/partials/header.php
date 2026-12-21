<?php
$ROOT = dirname(__DIR__, 2);

require_once $ROOT . '/includes/config.php';
require_once $ROOT . '/includes/auth.php';
require_once $ROOT . '/includes/helpers.php';

$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$tipe = $_GET['tipe'] ?? '';

$isDashboard = (
  basename($script) === 'index.php'
  && !str_contains($script, '/surat/')
  && !str_contains($script, '/laporan/')
  && !str_contains($script, '/disposisi/')
  && !str_contains($script, '/file/')
);

$isSuratMasuk = str_contains($script, '/surat/') && $tipe === 'masuk';
$isSuratKeluar = str_contains($script, '/surat/') && $tipe === 'keluar';
$isFileSurat = str_contains($script, '/file/');
$isProfile = basename($script) === 'profile.php';
$isLaporan = str_contains($script, '/laporan/');

$theme = 'default';

if ($isSuratMasuk || str_contains($script, 'create_masuk')) {
  $theme = 'masuk';
} elseif ($isSuratKeluar || str_contains($script, 'create_keluar')) {
  $theme = 'keluar';
} elseif ($isLaporan) {
  $theme = 'laporan';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'SisfoSurat') ?></title>
  <link rel="stylesheet" href="/sisfosurat/assets/styles.css?v=12">
</head>

<body class="theme-<?= e($theme) ?> dashboard-page">

  <aside class="dashboard-sidebar">

    <div class="sidebar-brand">
      <img src="/sisfosurat/assets/logoo.jpg" alt="Logo Kecamatan">
      <h3>SISFOSURAT</h3>
      <p>Sistem Informasi Arsip Surat</p>
    </div>

    <nav class="sidebar-menu">

      <a class="<?= $isDashboard ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php">
        <span>▦</span> Dashboard
      </a>

      <?php if (is_admin()): ?>

        <a class="<?= $isSuratMasuk ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/surat/index.php?tipe=masuk">
          <span>▤</span> Arsip Surat Masuk
        </a>

        <a class="<?= $isSuratKeluar ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/surat/index.php?tipe=keluar">
          <span>▤</span> Arsip Surat Keluar
        </a>

      <?php endif; ?>

      <a class="<?= $isFileSurat ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/file/index.php">
        <span>📁</span> File Surat
      </a>

      <a class="<?= $isLaporan ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/laporan/index.php">
        <span>▧</span> Laporan
      </a>

      <a class="<?= $isProfile ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/profile.php">
        <span>👤</span> Profil
      </a>

    </nav>

    <div class="sidebar-footer">
      © <?= date('Y') ?> Kecamatan Tuah Madani
    </div>

  </aside>

  <main class="dashboard-main">

    <header class="dashboard-topbar">
      <div class="topbar-user">
        <span>
          <?= e(current_user()['name'] ?? 'Administrator') ?>
          (<?= e(current_user()['role'] ?? 'Admin') ?>)
        </span>

        <a class="btn small secondary" href="<?= e(BASE_URL) ?>/logout.php">
          Logout
        </a>
      </div>
    </header>

    <div class="container">