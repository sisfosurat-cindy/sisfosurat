<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

require_login();

// Jenis surat
$tipe = $_GET['tipe'] ?? 'masuk';

if (!in_array($tipe, ['masuk', 'keluar'], true)) {
  $tipe = 'masuk';
}

$table = $tipe === 'masuk' ? 'surat_masuk' : 'surat_keluar';
$judul = $tipe === 'masuk' ? 'Surat Masuk' : 'Surat Keluar';
$kolomPihak = $tipe === 'masuk' ? 'pengirim' : 'penerima';

// Pencarian dan filter
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT * FROM {$table} WHERE 1=1";
$params = [];
$types = '';

if ($cari !== '') {
  $sql .= " AND (
        no_surat LIKE ?
        OR perihal LIKE ?
        OR {$kolomPihak} LIKE ?
    )";

  $keyword = "%{$cari}%";

  $params[] = $keyword;
  $params[] = $keyword;
  $params[] = $keyword;
  $types .= 'sss';
}

if ($statusFilter !== '') {
  $sql .= " AND status = ?";
  $params[] = $statusFilter;
  $types .= 's';
}

$sql .= " ORDER BY tanggal DESC";

$stmt = $mysqli->prepare($sql);

if ($params) {
  $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$totalArsip = (int) $mysqli
  ->query("SELECT COUNT(*) FROM {$table}")
  ->fetch_row()[0];

ob_start();
include __DIR__ . '/../partials/header.php';
?>

<style>
  /* HALAMAN ARSIP SURAT */
  .arsip-page {
    padding: 26px;
    background: #f5f7fc;
    min-height: 75vh;
  }

  .arsip-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
  }

  .arsip-heading h2 {
    margin: 0 0 7px;
    font-size: 25px;
    color: #243047;
  }

  .arsip-heading p {
    margin: 0;
    color: #8490a3;
    font-size: 13px;
  }

  .arsip-summary {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 15px 20px;
    border-radius: 12px;
    border: 1px solid #edf0f5;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .035);
  }

  .arsip-summary .summary-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: #eaf1ff;
    color: #3979df;
    font-size: 21px;
  }

  .arsip-summary small {
    display: block;
    color: #8993a5;
    font-size: 11px;
  }

  .arsip-summary strong {
    display: block;
    color: #243047;
    font-size: 21px;
    margin-top: 3px;
  }

  .arsip-card {
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, .035);
  }

  .arsip-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 20px;
  }

  .arsip-search {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    flex: 1;
  }

  .arsip-search input,
  .arsip-search select {
    height: 42px;
    border: 1px solid #dfe4ed;
    border-radius: 8px;
    padding: 0 12px;
    background: #fff;
    color: #344054;
    font-size: 13px;
    outline: none;
  }

  .arsip-search input {
    width: min(300px, 100%);
  }

  .arsip-search input:focus,
  .arsip-search select:focus {
    border-color: #3979df;
    box-shadow: 0 0 0 3px rgba(57, 121, 223, .10);
  }

  .arsip-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    min-height: 40px;
    padding: 0 15px;
    border: 0;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
  }

  .arsip-btn-primary {
    background: #3979df;
    color: white !important;
  }

  .arsip-btn-primary:hover {
    background: #2865c5;
  }

  .arsip-btn-light {
    background: #f0f3f8;
    color: #475467 !important;
  }

  .arsip-btn-light:hover {
    background: #e4e9f1;
  }

  .arsip-table-wrap {
    overflow-x: auto;
  }

  .arsip-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
  }

  .arsip-table th {
    text-align: left;
    background: #f8f9fc;
    color: #758197;
    font-size: 12px;
    font-weight: 700;
    padding: 14px 12px;
    border-bottom: 1px solid #e9edf3;
    white-space: nowrap;
  }

  .arsip-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
    color: #344054;
    vertical-align: middle;
  }

  .arsip-table tbody tr:hover {
    background: #fafbfe;
  }

  .arsip-table .nomor {
    font-weight: 700;
    color: #263c5c;
  }

  .arsip-table .perihal {
    font-weight: 600;
    color: #344054;
  }

  .arsip-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #edf2ff;
    color: #3979df;
    font-size: 11px;
    font-weight: 600;
  }

  .arsip-actions {
    display: flex;
    gap: 6px;
    white-space: nowrap;
  }

  .arsip-actions a {
    padding: 7px 10px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
  }

  .arsip-detail {
    background: #edf3ff;
    color: #3979df;
  }

  .arsip-edit {
    background: #e9f8f0;
    color: #219766;
  }

  .arsip-empty {
    text-align: center;
    padding: 45px 15px !important;
    color: #929bad !important;
  }

  .arsip-empty strong {
    display: block;
    color: #475467;
    margin-bottom: 5px;
  }

  .arsip-footer {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 17px;
    color: #8993a5;
    font-size: 12px;
  }

  @media(max-width:700px) {
    .arsip-page {
      padding: 14px;
    }

    .arsip-card {
      padding: 14px;
    }

    .arsip-toolbar,
    .arsip-search {
      width: 100%;
    }

    .arsip-search input {
      width: 100%;
      flex: 1;
    }
  }
</style>

<div class="arsip-page">

  <div class="arsip-heading">
    <div>
      <h2><?= e($judul) ?></h2>
      <p>Kelola dan pantau arsip <?= strtolower(e($judul)) ?> Kecamatan Tuah Madani</p>
    </div>

    <div class="arsip-summary">
      <div class="summary-icon">▤</div>
      <div>
        <small>Total Arsip <?= e($judul) ?></small>
        <strong><?= $totalArsip ?></strong>
      </div>
    </div>
  </div>

  <div class="arsip-card">

    <div class="arsip-toolbar">

      <form method="GET" class="arsip-search">
        <input type="hidden" name="tipe" value="<?= e($tipe) ?>">

        <input type="text" name="cari" placeholder="Cari nomor surat, perihal, atau pihak..." value="<?= e($cari) ?>">

        <select name="status">
          <option value="">Semua Status</option>
          <?php
          $statusList = $mysqli->query(
            "SELECT DISTINCT status FROM {$table}
                         WHERE status IS NOT NULL AND status != ''
                         ORDER BY status ASC"
          );

          while ($st = $statusList->fetch_assoc()):
            $nilaiStatus = $st['status'];
            ?>
            <option value="<?= e($nilaiStatus) ?>" <?= $statusFilter === $nilaiStatus ? 'selected' : '' ?>>
              <?= e(ucfirst($nilaiStatus)) ?>
            </option>
          <?php endwhile; ?>
        </select>

        <button type="submit" class="arsip-btn arsip-btn-primary">
          Cari
        </button>

        <a href="<?= e(BASE_URL) ?>/surat/index.php?tipe=<?= e($tipe) ?>" class="arsip-btn arsip-btn-light">
          Reset
        </a>
      </form>

      <?php if (is_admin()): ?>
        <a href="<?= e(BASE_URL) ?>/surat/create_<?= e($tipe) ?>.php" class="arsip-btn arsip-btn-primary">
          + Tambah <?= e($judul) ?>
        </a>
      <?php endif; ?>

    </div>

    <div class="arsip-table-wrap">
      <table class="arsip-table">
        <thead>
          <tr>
            <th>No.</th>
            <th>Nomor Surat</th>
            <th>Perihal</th>
            <th>Tanggal</th>
            <th><?= $tipe === 'masuk' ? 'Pengirim' : 'Penerima' ?></th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>

        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php $no = 1; ?>

            <?php while ($s = $result->fetch_assoc()): ?>
              <tr>
                <td><?= $no++ ?></td>

                <td class="nomor">
                  <?= e($s['no_surat']) ?>
                </td>

                <td class="perihal">
                  <?= e($s['perihal']) ?>
                </td>

                <td>
                  <?= e($s['tanggal']) ?>
                </td>

                <td>
                  <?= e($s[$kolomPihak] ?? '-') ?>
                </td>

                <td>
                  <span class="arsip-status">
                    <?= e($s['status'] ?? '-') ?>
                  </span>
                </td>

                <td>
                  <div class="arsip-actions">
                    <a class="arsip-detail"
                      href="<?= e(BASE_URL) ?>/surat/show.php?tipe=<?= e($tipe) ?>&id=<?= (int) $s['id'] ?>">
                      Detail
                    </a>

                    <?php if (is_admin()): ?>
                      <a class="arsip-edit"
                        href="<?= e(BASE_URL) ?>/surat/edit.php?tipe=<?= e($tipe) ?>&id=<?= (int) $s['id'] ?>">
                        Edit
                      </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>

          <?php else: ?>
            <tr>
              <td colspan="7" class="arsip-empty">
                <strong>Belum ada data surat</strong>
                Data surat tidak ditemukan. Silakan coba pencarian lain.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="arsip-footer">
      <span>Menampilkan <?= $result->num_rows ?> data surat</span>
      <span>© <?= date('Y') ?> SisfoSurat - Kecamatan Tuah Madani</span>
    </div>

  </div>
</div>

<?php
$stmt->close();

include __DIR__ . '/../partials/footer.php';
echo ob_get_clean();
?>