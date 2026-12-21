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
  $no_surat  = trim($_POST['no_surat'] ?? '');
  $perihal   = trim($_POST['perihal'] ?? '');
  $tanggal   = $_POST['tanggal'] ?? '';
  $penerima  = trim($_POST['penerima'] ?? '');
  $status    = $_POST['status'] ?? 'draft';
  $ringkasan = trim($_POST['ringkasan'] ?? '');

  if (!$perihal || !$tanggal) $err = "Perihal dan Tanggal wajib diisi.";
  else {
    if ($no_surat === '') $no_surat = generate_nomor_surat($mysqli, 'keluar');
    $lampiran = store_upload('lampiran');
    $uid = (int)(current_user()['id'] ?? 0);
    $stmt = $mysqli->prepare("INSERT INTO surat_keluar (no_surat,perihal,tanggal,penerima,status,ringkasan,lampiran_path,created_by) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param('sssssssi', $no_surat,$perihal,$tanggal,$penerima,$status,$ringkasan,$lampiran,$uid);
    if ($stmt->execute()) { flash('ok','Surat keluar disimpan.'); redirect('surat/index.php?tipe=keluar'); }
    else $err = "Gagal menyimpan: ".e($stmt->error);
  }
}

ob_start(); include __DIR__.'/../partials/header.php';
?>
<div class="card">
  <h3>Tambah Surat Keluar</h3>
  <?php if ($err): ?><div class="flash" style="border-color:#fecaca;background:#fee2e2;color:#7f1d1d"><?= e($err) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="formKeluar">
    <?= csrf_token() ?>
    <label>No. Surat (kosongkan untuk otomatis)</label>
    <input class="input" name="no_surat">

    <label>Perihal</label>
    <input class="input" name="perihal" required>

    <label>Tanggal</label>
    <input class="input" type="date" name="tanggal" required>

    <label>Penerima</label>
    <input class="input" name="penerima">

    <label>Status</label>
    <select class="input" name="status">
      <option value="draft">draft</option>
      <option value="diajukan">diajukan</option>
      <option value="disetujui">disetujui</option>
      <option value="ditolak">ditolak</option>
      <option value="arsip">arsip</option>
    </select>

    <label>Ringkasan</label>
    <textarea class="input" name="ringkasan" rows="3"></textarea>

    <label>Lampiran (pdf/doc/docx/jpg/png)</label>
    <input type="file" name="lampiran" id="lampiranKeluar" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
    <div id="previewKeluar" class="file-preview" style="display:none"></div>

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="btn secondary" href="<?= e(BASE_URL) ?>/surat/index.php?tipe=keluar">Batal</a>
    </div>
  </form>
</div>

<script>
const fk = document.getElementById('lampiranKeluar');
const boxk = document.getElementById('previewKeluar');
fk.addEventListener('change', () => {
  boxk.innerHTML = ''; if (!fk.files.length) { boxk.style.display='none'; return; }
  const file = fk.files[0]; boxk.style.display='block';
  const type = file.type;
  if (type.startsWith('image/')) {
    const img = document.createElement('img'); img.src = URL.createObjectURL(file); boxk.appendChild(img);
  } else if (type==='application/pdf') {
    const ifr = document.createElement('iframe'); ifr.src = URL.createObjectURL(file); boxk.appendChild(ifr);
  } else {
    boxk.textContent = 'File: '+file.name;
  }
});
</script>
<?php include __DIR__.'/../partials/footer.php'; echo ob_get_clean(); ?>
