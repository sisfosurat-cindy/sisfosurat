<?php
require_once __DIR__.'/../../includes/config.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/helpers.php';
require_once __DIR__.'/../../includes/csrf.php';
require_role('admin');

$tipe = ($_GET['tipe'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
$table = surat_table($tipe);
$id = (int)($_GET['id'] ?? 0);

$stmt = $mysqli->prepare("SELECT * FROM {$table} WHERE id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$surat = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$surat) { http_response_code(404); exit('Surat tidak ditemukan.'); }

$err = null;
if (is_post()) {
  csrf_check();
  $no_surat = trim($_POST['no_surat'] ?? '');
  $perihal  = trim($_POST['perihal'] ?? '');
  $tanggal  = $_POST['tanggal'] ?? '';
  $status   = $_POST['status'] ?? 'baru';
  $ringkasan= trim($_POST['ringkasan'] ?? '');

  if (!$perihal || !$tanggal) {
    $err = "Perihal dan Tanggal wajib diisi.";
  } else {
    $lampiran = $surat['lampiran_path'];
    if ($new = store_upload('lampiran')) $lampiran = $new;

    if ($tipe==='masuk') {
      $pengirim = trim($_POST['pengirim'] ?? '');
      $stmt = $mysqli->prepare("UPDATE {$table} SET no_surat=?, perihal=?, tanggal=?, pengirim=?, status=?, ringkasan=?, lampiran_path=? WHERE id=?");
      $stmt->bind_param('sssssssi', $no_surat,$perihal,$tanggal,$pengirim,$status,$ringkasan,$lampiran,$id);
    } else {
      $penerima = trim($_POST['penerima'] ?? '');
      $stmt = $mysqli->prepare("UPDATE {$table} SET no_surat=?, perihal=?, tanggal=?, penerima=?, status=?, ringkasan=?, lampiran_path=? WHERE id=?");
      $stmt->bind_param('sssssssi', $no_surat,$perihal,$tanggal,$penerima,$status,$ringkasan,$lampiran,$id);
    }

    if ($stmt->execute()) {
      flash('ok','Perubahan disimpan.');
      redirect('surat/show.php?tipe='.$tipe.'&id='.$id);
    } else {
      $err = "Gagal menyimpan: " . e($stmt->error);
    }
  }
}

ob_start();
include __DIR__.'/../partials/header.php';
?>
<div class="card">
  <h3>Edit Surat (<?= e(ucfirst($tipe)) ?>)</h3>
  <?php if ($err): ?><div class="flash" style="border-color:#fecaca;background:#fee2e2;color:#7f1d1d"><?= e($err) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_token() ?>
    <label>No. Surat</label>
    <input class="input" name="no_surat" value="<?= e($surat['no_surat']) ?>">

    <label>Perihal</label>
    <input class="input" name="perihal" value="<?= e($surat['perihal']) ?>" required>

    <label>Tanggal</label>
    <input class="input" type="date" name="tanggal" value="<?= e($surat['tanggal']) ?>" required>

    <?php if ($tipe==='masuk'): ?>
      <label>Pengirim</label>
      <input class="input" name="pengirim" value="<?= e($surat['pengirim']) ?>">
    <?php else: ?>
      <label>Penerima</label>
      <input class="input" name="penerima" value="<?= e($surat['penerima']) ?>">
    <?php endif; ?>

    <label>Status</label>
    <select name="status">
      <?php foreach (['baru','diproses','arsip'] as $st): ?>
      <option value="<?= e($st) ?>" <?= $surat['status']===$st?'selected':'' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>

    <label>Ringkasan</label>
    <textarea class="input" name="ringkasan" rows="3"><?= e($surat['ringkasan']) ?></textarea>

    <label>Lampiran (biarkan kosong jika tidak diubah)</label>
    <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="btn secondary" href="<?= e(BASE_URL) ?>/surat/show.php?tipe=<?= e($tipe) ?>&id=<?= (int)$surat['id'] ?>">Batal</a>
    </div>
  </form>
</div>
<?php
include __DIR__.'/../partials/footer.php';
echo ob_get_clean();
