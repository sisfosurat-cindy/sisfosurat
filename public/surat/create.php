<?php
require_once __DIR__.'/../../includes/config.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/helpers.php';
require_once __DIR__.'/../../includes/csrf.php';
require_role('admin');

$err = null;
if (is_post()) {
  csrf_check();
  $tipe      = ($_POST['tipe'] ?? '') === 'keluar' ? 'keluar' : 'masuk';
  $no_surat  = trim($_POST['no_surat'] ?? '');
  $perihal   = trim($_POST['perihal'] ?? '');
  $tanggal   = $_POST['tanggal'] ?? '';
  $pengirim  = trim($_POST['pengirim'] ?? '');
  $penerima  = trim($_POST['penerima'] ?? '');
  $status    = $_POST['status'] ?? 'baru';
  $ringkasan = trim($_POST['ringkasan'] ?? '');

  if (!$perihal || !$tanggal) {
    $err = "Perihal dan Tanggal wajib diisi.";
  } else {
    if ($no_surat === '') $no_surat = generate_nomor_surat($mysqli, $tipe);
    $lampiran = store_upload('lampiran');
    $uid = (int)(current_user()['id'] ?? 0);

    if ($tipe==='masuk') {
      $stmt = $mysqli->prepare("INSERT INTO surat_masuk (no_surat,perihal,tanggal,pengirim,status,ringkasan,lampiran_path,created_by) VALUES (?,?,?,?,?,?,?,?)");
      $stmt->bind_param('sssssssi', $no_surat,$perihal,$tanggal,$pengirim,$status,$ringkasan,$lampiran,$uid);
    } else {
      $stmt = $mysqli->prepare("INSERT INTO surat_keluar (no_surat,perihal,tanggal,penerima,status,ringkasan,lampiran_path,created_by) VALUES (?,?,?,?,?,?,?,?)");
      $stmt->bind_param('sssssssi', $no_surat,$perihal,$tanggal,$penerima,$status,$ringkasan,$lampiran,$uid);
    }

    if ($stmt->execute()) {
      flash('ok','Surat berhasil ditambahkan.');
      redirect('surat/index.php?tipe='.$tipe);
    } else {
      $err = "Gagal menyimpan: " . e($stmt->error);
    }
  }
}

ob_start();
include __DIR__.'/../partials/header.php';
?>
<div class="card">
  <h3>Tambah Surat</h3>
  <?php if ($err): ?><div class="flash" style="border-color:#fecaca;background:#fee2e2;color:#7f1d1d"><?= e($err) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_token() ?>
    <label>Tipe</label>
    <select name="tipe">
      <option value="masuk">Surat Masuk</option>
      <option value="keluar">Surat Keluar</option>
    </select>

    <label>No. Surat (kosongkan untuk otomatis)</label>
    <input class="input" name="no_surat">

    <label>Perihal</label>
    <input class="input" name="perihal" required>

    <label>Tanggal</label>
    <input class="input" type="date" name="tanggal" required>

    <label>Pengirim (untuk surat masuk)</label>
    <input class="input" name="pengirim">

    <label>Penerima (untuk surat keluar)</label>
    <input class="input" name="penerima">

    <label>Status</label>
    <select name="status">
      <option value="baru">baru</option>
      <option value="diproses">diproses</option>
      <option value="arsip">arsip</option>
    </select>

    <label>Ringkasan</label>
    <textarea class="input" name="ringkasan" rows="3"></textarea>

    <label>Lampiran (pdf/doc/docx/jpg/png, maks 5MB)</label>
    <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="btn secondary" href="<?= e(BASE_URL) ?>/surat/index.php?tipe=masuk">Batal</a>
    </div>
  </form>
</div>
<?php
include __DIR__.'/../partials/footer.php';
echo ob_get_clean();
