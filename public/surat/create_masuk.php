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
  $pengirim  = trim($_POST['pengirim'] ?? '');
  $lokasi    = $_POST['lokasi_arsip'] ?? null;
  $status    = $_POST['status'] ?? 'baru';
  $ringkasan = trim($_POST['ringkasan'] ?? '');

  if (!$perihal || !$tanggal) $err = "Perihal dan Tanggal wajib diisi.";
  else {
    if ($no_surat === '') $no_surat = generate_nomor_surat($mysqli, 'masuk');
    $lampiran = store_upload('lampiran');
    $uid = (int)(current_user()['id'] ?? 0);
    $stmt = $mysqli->prepare("INSERT INTO surat_masuk (no_surat,perihal,tanggal,pengirim,lokasi_arsip,status,ringkasan,lampiran_path,created_by) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param('ssssssssi', $no_surat,$perihal,$tanggal,$pengirim,$lokasi,$status,$ringkasan,$lampiran,$uid);
    if ($stmt->execute()) { flash('ok','Surat masuk disimpan.'); redirect('surat/index.php?tipe=masuk'); }
    else $err = "Gagal menyimpan: ".e($stmt->error);
  }
}

ob_start(); include __DIR__.'/../partials/header.php';
?>
<div class="card">
  <h3>Tambah Surat Masuk</h3>
  <?php if ($err): ?><div class="flash" style="border-color:#fecaca;background:#fee2e2;color:#7f1d1d"><?= e($err) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="formMasuk">
    <?= csrf_token() ?>
    <label>No. Surat (kosongkan untuk otomatis)</label>
    <input class="input" name="no_surat">

    <label>Perihal</label>
    <input class="input" name="perihal" required>

    <label>Tanggal</label>
    <input class="input" type="date" name="tanggal" required>

    <label>Pengirim</label>
    <input class="input" name="pengirim">

    <label>Lokasi Arsip</label>
    <select class="input" name="lokasi_arsip">
      <option value="">- Pilih -</option>
      <option value="Lemari 1">Lemari 1</option>
      <option value="Lemari 2">Lemari 2</option>
    </select>

    <label>Status</label>
    <select class="input" name="status">
      <option value="baru">baru</option>
      <option value="didisposisikan">didisposisikan</option>
      <option value="arsip">arsip</option>
    </select>

    <label>Ringkasan</label>
    <textarea class="input" name="ringkasan" rows="3"></textarea>

    <label>Lampiran (pdf/doc/docx/jpg/png)</label>
    <input type="file" name="lampiran" id="lampiranMasuk" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
    <div id="previewMasuk" class="file-preview" style="display:none"></div>

    <div class="form-actions">
      <button class="btn">Simpan</button>
      <a class="btn secondary" href="<?= e(BASE_URL) ?>/surat/index.php?tipe=masuk">Batal</a>
    </div>
  </form>
</div>

<script>
const f = document.getElementById('lampiranMasuk');
const box = document.getElementById('previewMasuk');
f.addEventListener('change', () => {
  box.innerHTML = ''; if (!f.files.length) { box.style.display='none'; return; }
  const file = f.files[0]; box.style.display='block';
  const type = file.type;
  if (type.startsWith('image/')) {
    const img = document.createElement('img'); img.src = URL.createObjectURL(file); box.appendChild(img);
  } else if (type==='application/pdf') {
    const ifr = document.createElement('iframe'); ifr.src = URL.createObjectURL(file); box.appendChild(ifr);
  } else {
    box.textContent = 'File: '+file.name;
  }
});
</script>
<?php include __DIR__.'/../partials/footer.php'; echo ob_get_clean(); ?>
