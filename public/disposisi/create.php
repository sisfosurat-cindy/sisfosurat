<?php
require_once __DIR__.'/../../includes/config.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/helpers.php';
require_once __DIR__.'/../../includes/csrf.php';
require_role('admin'); // camat tidak boleh menambah

$surat_id = (int)($_GET['surat_id'] ?? 0);
$tipe = ($_GET['tipe'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
$table = surat_table($tipe);

$stmt = $mysqli->prepare("SELECT id, no_surat, perihal FROM {$table} WHERE id=?");
$stmt->bind_param('i',$surat_id);
$stmt->execute();
$surat = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$surat) { http_response_code(404); exit('Surat tidak ditemukan.'); }

$err = null;
if (is_post()) {
  csrf_check();
  $status  = $_POST['status_disposisi'] ?? 'diajukan';
  $tujuan  = trim($_POST['tujuan'] ?? '');
  $catatan = trim($_POST['catatan'] ?? '');
  $uid = (int)(current_user()['id'] ?? 0);

  if (!$tujuan) { $err = 'Tujuan wajib diisi.'; }
  else {
    $stmt = $mysqli->prepare("INSERT INTO disposisi (surat_id, surat_tipe, status_disposisi, tujuan, catatan, dibuat_oleh, dibuat_pada) VALUES (?,?,?,?,?,?,NOW())");
    $stmt->bind_param('issssi', $surat_id, $tipe, $status, $tujuan, $catatan, $uid);
    if ($stmt->execute()) {
      flash('ok','Disposisi tersimpan.');
      redirect('surat/show.php?tipe='.$tipe.'&id='.$surat_id);
    } else {
      $err = 'Gagal menyimpan: ' . e($stmt->error);
    }
  }
}

ob_start();
include __DIR__.'/../partials/header.php';
?>
<div class="card">
  <h3>Tambah Disposisi</h3>
  <p><b>Surat:</b> <?= e($surat['no_surat']) ?> — <?= e($surat['perihal']) ?></p>
  <?php if ($err): ?><div class="flash" style="border-color:#fecaca;background:#fee2e2;color:#7f1d1d"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_token() ?>
    <label>Status</label>
    <select name="status_disposisi">
      <option value="diajukan">diajukan</option>
      <option value="diteruskan">diteruskan</option>
      <option value="ditolak">ditolak</option>
      <option value="selesai">selesai</option>
    </select>
    <label>Tujuan</label>
    <input class="input" name="tujuan" placeholder="(mis. Sekretaris / Bag. Umum)" required>
    <label>Catatan</label>
    <textarea class="input" name="catatan" rows="3"></textarea>
    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="btn secondary" href="<?= e(BASE_URL) ?>/surat/show.php?tipe=<?= e($tipe) ?>&id=<?= (int)$surat_id ?>">Batal</a>
    </div>
  </form>
</div>
<?php
include __DIR__.'/../partials/footer.php';
echo ob_get_clean();
