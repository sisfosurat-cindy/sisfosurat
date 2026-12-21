<?php
require_once __DIR__.'/../../includes/config.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/helpers.php';
require_once __DIR__.'/../../includes/csrf.php';
require_login();

$tipe = ($_GET['tipe'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
$table = surat_table($tipe);
$id = (int)($_GET['id'] ?? 0);

$select = ($tipe==='masuk')
  ? "id, no_surat, perihal, tanggal, pengirim, lokasi_arsip, status, ringkasan, lampiran_path, created_by"
  : "id, no_surat, perihal, tanggal, penerima, status, ringkasan, lampiran_path, created_by";

$stmt = $mysqli->prepare("SELECT {$select} FROM {$table} WHERE id=?");
$stmt->bind_param('i',$id);
$stmt->execute();
$surat = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$surat) { http_response_code(404); exit('Surat tidak ditemukan.'); }

/* ==== ADMIN mengajukan Disposisi ke Camat (KHUSUS KELUAR) ==== */
if ($tipe==='keluar' && is_admin() && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['ajukan_disposisi'])) {
  csrf_check();
  $catatan = trim($_POST['catatan'] ?? 'Mohon disposisi Camat');
  $uid = (int)(current_user()['id'] ?? 0);
  $stmt = $mysqli->prepare("INSERT INTO disposisi (surat_id, surat_tipe, status_disposisi, tujuan, catatan, dibuat_oleh, dibuat_pada) VALUES (?,?,?,?,?,?,NOW())");
  $status = 'diajukan'; $tujuan = 'Camat';
  $stmt->bind_param('issssi', $id, $tipe, $status, $tujuan, $catatan, $uid);
  if ($stmt->execute()) {
    // update status surat keluar -> diajukan
    $mysqli->query("UPDATE surat_keluar SET status='diajukan' WHERE id=".$id);
    flash('ok','Pengajuan disposisi ke Camat terkirim.');
  } else {
    flash('err','Gagal mengajukan: '.e($stmt->error));
  }
  redirect('surat/show.php?tipe='.$tipe.'&id='.$id);
}

/* ==== CAMAT memutuskan (KHUSUS KELUAR) ==== */
if ($tipe==='keluar' && is_camat() && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['keputusan_camat'])) {
  csrf_check();
  $did  = (int)$_POST['disposisi_id'];
  $aksi = $_POST['aksi']==='tolak' ? 'ditolak' : 'disetujui';
  $note = trim($_POST['verifikasi_catatan'] ?? '');
  $uid  = (int)(current_user()['id'] ?? 0);

  $stmt = $mysqli->prepare("UPDATE disposisi 
    SET verifikator_id=?, verifikasi_catatan=?, verifikasi_pada=NOW(), verifikasi_status=?
    WHERE id=? AND surat_id=? AND surat_tipe='keluar'");
  $stmt->bind_param('issii', $uid, $note, $aksi, $did, $id);
  if ($stmt->execute()) {
    $mysqli->query("UPDATE surat_keluar SET status='".($aksi==='disetujui'?'disetujui':'ditolak')."' WHERE id=".$id);
    flash('ok','Keputusan Camat: '.($aksi==='disetujui'?'Disetujui':'Ditolak'));
  } else {
    flash('err','Gagal menyimpan keputusan: '.e($stmt->error));
  }
  redirect('surat/show.php?tipe='.$tipe.'&id='.$id);
}

/* Riwayat & pending (hanya keluar) */
$dip = null; $pending = null;
if ($tipe==='keluar') {
  $stmt = $mysqli->prepare("SELECT d.*, u.name AS pembuat, v.name AS verifikator
    FROM disposisi d
    LEFT JOIN users u ON u.id=d.dibuat_oleh
    LEFT JOIN users v ON v.id=d.verifikator_id
    WHERE d.surat_id=? AND d.surat_tipe='keluar'
    ORDER BY d.id DESC");
  $stmt->bind_param('i',$id);
  $stmt->execute();
  $dip = $stmt->get_result();

  $stmt = $mysqli->prepare("SELECT * FROM disposisi 
    WHERE surat_id=? AND surat_tipe='keluar' AND tujuan LIKE '%Camat%' AND verifikasi_status IS NULL
    ORDER BY id DESC LIMIT 1");
  $stmt->bind_param('i',$id);
  $stmt->execute();
  $pending = $stmt->get_result()->fetch_assoc();
  $stmt->close();
}

ob_start(); include __DIR__.'/../partials/header.php';
?>
<div class="grid">
  <div class="card">
    <div class="header">
      <h3>Detail Surat (<?= e(ucfirst($tipe)) ?>)</h3>
      <div>
        <?php if (is_admin()): ?>
          <a class="btn small" href="<?= e(BASE_URL) ?>/surat/edit.php?tipe=<?= e($tipe) ?>&id=<?= (int)$id ?>">Edit</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($m=flash('ok')): ?><div class="flash"><?= e($m) ?></div><?php endif; ?>
    <?php if ($m=flash('err')): ?><div class="flash" style="border-color:#fecaca;background:#fee2e2;color:#7f1d1d"><?= e($m) ?></div><?php endif; ?>

    <table class="table">
      <tr><th>No. Surat</th><td><?= e($surat['no_surat']) ?></td></tr>
      <tr><th>Perihal</th><td><?= e($surat['perihal']) ?></td></tr>
      <tr><th>Tanggal</th><td><?= e($surat['tanggal']) ?></td></tr>
      <?php if ($tipe==='masuk'): ?>
        <tr><th>Pengirim</th><td><?= e($surat['pengirim']) ?></td></tr>
        <tr><th>Lokasi Arsip</th><td><?= e($surat['lokasi_arsip'] ?? '-') ?></td></tr>
      <?php else: ?>
        <tr><th>Penerima</th><td><?= e($surat['penerima']) ?></td></tr>
      <?php endif; ?>
      <tr><th>Status</th><td><span class="badge <?= $tipe==='masuk'?'badge-masuk':'badge-keluar' ?>"><?= e($surat['status']) ?></span></td></tr>
      <tr><th>Ringkasan</th><td><?= nl2br(e($surat['ringkasan'])) ?></td></tr>
      <tr><th>Lampiran</th><td>
        <?php if ($surat['lampiran_path']): ?>
          <a class="btn small secondary" href="<?= e(str_replace('/public','',BASE_URL)) ?>/uploads/<?= e($surat['lampiran_path']) ?>" target="_blank">Lihat Lampiran</a>
        <?php else: ?><span class="badge">Tidak ada</span><?php endif; ?>
      </td></tr>
    </table>

    <?php if ($tipe==='keluar'): ?>
      <?php if (is_admin()): ?>
        <?php if (!$pending): ?>
        <form method="post" class="card" style="margin-top:12px">
          <?= csrf_token() ?>
          <input type="hidden" name="ajukan_disposisi" value="1">
          <h4 style="margin:0 0 8px">Ajukan Disposisi ke Camat</h4>
          <label>Catatan</label>
          <input class="input" name="catatan" placeholder="Mis. Mohon disposisi/ACC Camat">
          <div class="form-actions"><button class="btn small">Kirim Pengajuan</button></div>
        </form>
        <?php else: ?>
        <div class="flash">Menunggu keputusan Camat (Disposisi #<?= (int)$pending['id'] ?>)...</div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if (is_camat() && $pending): ?>
      <form method="post" class="card" style="margin-top:12px">
        <?= csrf_token() ?>
        <input type="hidden" name="keputusan_camat" value="1">
        <input type="hidden" name="disposisi_id" value="<?= (int)$pending['id'] ?>">
        <h4 style="margin:0 0 8px">Keputusan Camat</h4>
        <label>Catatan</label>
        <input class="input" name="verifikasi_catatan" placeholder="Mis. Disetujui. Tindaklanjuti.">
        <div class="form-actions">
          <button class="btn small" name="aksi" value="setujui">Setujui</button>
          <button class="btn small danger" name="aksi" value="tolak" type="submit">Tolak</button>
        </div>
      </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <?php if ($tipe==='keluar'): ?>
  <div class="card">
    <div class="header"><h3>Riwayat Disposisi</h3></div>
    <table class="table">
      <thead><tr><th>Tgl</th><th>Status</th><th>Tujuan</th><th>Catatan</th><th>Oleh</th><th>Verifikasi</th></tr></thead>
      <tbody>
      <?php while($d = $dip->fetch_assoc()): ?>
        <tr>
          <td><?= e($d['dibuat_pada']) ?></td>
          <td><span class="badge"><?= e($d['status_disposisi']) ?></span></td>
          <td><?= e($d['tujuan']) ?></td>
          <td><?= nl2br(e($d['catatan'])) ?></td>
          <td><?= e($d['pembuat'] ?? '-') ?></td>
          <td>
            <?php if ($d['verifikator_id']): ?>
              <div><b><?= e($d['verifikasi_status']==='disetujui'?'Disetujui':'Ditolak') ?></b> oleh <?= e($d['verifikator'] ?? '-') ?></div>
              <div><?= e($d['verifikasi_pada']) ?></div>
              <i><?= e($d['verifikasi_catatan']) ?></i>
            <?php else: ?><span class="badge">Menunggu</span><?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../partials/footer.php'; echo ob_get_clean(); ?>
