<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

require_login();

// FILTER LAPORAN
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$tipe = $_GET['tipe'] ?? 'all';

// Validasi tanggal
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !strtotime($from)) {
  $from = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || !strtotime($to)) {
  $to = date('Y-m-d');
}

if ($from > $to) {
  [$from, $to] = [$to, $from];
}

if (!in_array($tipe, ['all', 'masuk', 'keluar'], true)) {
  $tipe = 'all';
}

// DATA LAPORAN
$rows = [];

$agg = [
  'masuk' => 0,
  'keluar' => 0,
  'total' => 0
];

function ambil_data_laporan(
  mysqli $mysqli,
  string $table,
  string $tipe,
  string $kolomPihak,
  string $from,
  string $to
): array {
  $sql = "SELECT
                '{$tipe}' AS tipe,
                no_surat,
                perihal,
                tanggal,
                {$kolomPihak} AS pihak,
                status
            FROM {$table}
            WHERE tanggal BETWEEN ? AND ?
            ORDER BY tanggal DESC";

  $stmt = $mysqli->prepare($sql);
  $stmt->bind_param('ss', $from, $to);
  $stmt->execute();

  $result = $stmt->get_result();
  $data = [];

  while ($row = $result->fetch_assoc()) {
    $data[] = $row;
  }

  $stmt->close();

  return $data;
}

if ($tipe === 'all' || $tipe === 'masuk') {
  $dataMasuk = ambil_data_laporan(
    $mysqli,
    'surat_masuk',
    'masuk',
    'pengirim',
    $from,
    $to
  );

  $rows = array_merge($rows, $dataMasuk);
  $agg['masuk'] = count($dataMasuk);
}

if ($tipe === 'all' || $tipe === 'keluar') {
  $dataKeluar = ambil_data_laporan(
    $mysqli,
    'surat_keluar',
    'keluar',
    'penerima',
    $from,
    $to
  );

  $rows = array_merge($rows, $dataKeluar);
  $agg['keluar'] = count($dataKeluar);
}

$agg['total'] = $agg['masuk'] + $agg['keluar'];

// Urutkan seluruh data berdasarkan tanggal terbaru
usort($rows, function ($a, $b) {
  return strcmp($b['tanggal'], $a['tanggal']);
});

// DATA GRAFIK PER BULAN
$monthly = [];

foreach ($rows as $row) {
  $bulan = date('Y-m', strtotime($row['tanggal']));

  if (!isset($monthly[$bulan])) {
    $monthly[$bulan] = [
      'masuk' => 0,
      'keluar' => 0
    ];
  }

  if ($row['tipe'] === 'masuk') {
    $monthly[$bulan]['masuk']++;
  } else {
    $monthly[$bulan]['keluar']++;
  }
}

ksort($monthly);

$chartLabels = [];
$chartMasuk = [];
$chartKeluar = [];

foreach ($monthly as $bulan => $jumlah) {
  $chartLabels[] = date('M Y', strtotime($bulan . '-01'));
  $chartMasuk[] = $jumlah['masuk'];
  $chartKeluar[] = $jumlah['keluar'];
}

ob_start();
include __DIR__ . '/../partials/header.php';
?>

<style>
  /* =================================
   HALAMAN LAPORAN
================================= */

  .report-page {
    width: 100%;
    color: #243047;
  }

  .report-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 23px;
  }

  .report-heading h1 {
    font-size: 25px;
    margin: 0 0 7px;
    color: #243047;
  }

  .report-heading p {
    color: #8490a3;
    font-size: 13px;
    margin: 0;
  }

  .report-date {
    color: #8490a3;
    font-size: 12px;
    background: #fff;
    border: 1px solid #e8edf5;
    padding: 10px 14px;
    border-radius: 9px;
  }

  /* KARTU STATISTIK */

  .report-kpis {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 22px;
  }

  .report-kpi {
    position: relative;
    overflow: hidden;
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 13px;
    padding: 21px;
    box-shadow: 0 4px 13px rgba(0, 0, 0, .035);
  }

  .report-kpi-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .report-kpi-label {
    color: #8490a3;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
  }

  .report-kpi-icon {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    font-size: 21px;
  }

  .report-kpi-value {
    font-size: 29px;
    font-weight: 750;
    margin-top: 13px;
    color: #243047;
  }

  .report-kpi-note {
    font-size: 11px;
    color: #98a2b3;
    margin-top: 4px;
  }

  .report-blue {
    border-top: 4px solid #3979df;
  }

  .report-blue .report-kpi-icon {
    background: #eaf1ff;
    color: #3979df;
  }

  .report-green {
    border-top: 4px solid #36bd83;
  }

  .report-green .report-kpi-icon {
    background: #e8f8f0;
    color: #219766;
  }

  .report-orange {
    border-top: 4px solid #f0bd45;
  }

  .report-orange .report-kpi-icon {
    background: #fff5df;
    color: #c18a20;
  }

  /* PANEL UMUM */

  .report-panel {
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 21px;
    box-shadow: 0 4px 13px rgba(0, 0, 0, .035);
  }

  .report-panel-heading {
    margin-bottom: 19px;
  }

  .report-panel-heading h3 {
    margin: 0 0 6px;
    font-size: 16px;
    color: #263348;
  }

  .report-panel-heading p {
    margin: 0;
    font-size: 12px;
    color: #8993a5;
  }

  /* FILTER */

  .report-filter {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto auto;
    align-items: end;
    gap: 13px;
  }

  .report-field label {
    display: block;
    margin-bottom: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #66748a;
  }

  .report-field input,
  .report-field select {
    width: 100%;
    height: 43px;
    box-sizing: border-box;
    border: 1px solid #dfe5ef;
    border-radius: 8px;
    background: #fff;
    padding: 0 12px;
    color: #344054;
    font-size: 13px;
    outline: none;
  }

  .report-field input:focus,
  .report-field select:focus {
    border-color: #3979df;
    box-shadow: 0 0 0 3px rgba(57, 121, 223, .09);
  }

  .report-btn {
    height: 43px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    border: 0;
    border-radius: 8px;
    padding: 0 16px;
    text-decoration: none;
    white-space: nowrap;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
  }

  .report-btn-primary {
    background: #3979df;
    color: #fff !important;
  }

  .report-btn-primary:hover {
    background: #2865c5;
  }

  .report-btn-export {
    background: #e9f8f0;
    color: #219766 !important;
  }

  .report-btn-export:hover {
    background: #d9f1e5;
  }

  /* GRAFIK */

  .report-charts {
    display: grid;
    grid-template-columns: 1fr 1.5fr;
    gap: 20px;
    margin-bottom: 21px;
  }

  .report-chart-panel {
    background: #fff;
    border: 1px solid #edf0f5;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 4px 13px rgba(0, 0, 0, .035);
    min-width: 0;
  }

  .report-chart-panel h3 {
    font-size: 15px;
    margin: 0 0 7px;
    color: #263348;
  }

  .report-chart-panel p {
    color: #8993a5;
    font-size: 12px;
    margin: 0 0 17px;
  }

  .report-chart-area {
    height: 260px;
    position: relative;
  }

  /* TABEL */

  .report-table-wrap {
    overflow-x: auto;
  }

  .report-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 760px;
  }

  .report-table th {
    text-align: left;
    background: #f8f9fc;
    color: #758197;
    padding: 14px 12px;
    font-size: 12px;
    border-bottom: 1px solid #e8edf5;
    white-space: nowrap;
  }

  .report-table td {
    padding: 15px 12px;
    font-size: 13px;
    color: #344054;
    border-bottom: 1px solid #edf0f5;
  }

  .report-table tbody tr:hover {
    background: #fafbfe;
  }

  .report-number {
    color: #263c5c;
    font-weight: 700;
  }

  .report-type {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
  }

  .report-type-masuk {
    background: #eaf1ff;
    color: #3979df;
  }

  .report-type-keluar {
    background: #e8f8f0;
    color: #219766;
  }

  .report-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #f0f3f8;
    color: #596579;
    font-size: 11px;
  }

  .report-empty {
    text-align: center;
    padding: 42px 15px !important;
    color: #8993a5 !important;
  }

  .report-empty strong {
    display: block;
    color: #475467;
    margin-bottom: 6px;
  }

  .report-table-footer {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 17px;
    color: #8993a5;
    font-size: 12px;
  }

  @media(max-width: 1050px) {
    .report-filter {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .report-charts {
      grid-template-columns: 1fr;
    }
  }

  @media(max-width: 650px) {
    .report-kpis {
      grid-template-columns: 1fr;
    }

    .report-filter {
      grid-template-columns: 1fr;
    }

    .report-panel,
    .report-chart-panel {
      padding: 15px;
    }

    .report-heading h1 {
      font-size: 21px;
    }
  }
</style>

<div class="report-page">

  <!-- JUDUL -->
  <div class="report-heading">
    <div>
      <h1>Laporan Surat</h1>
      <p>Rekapitulasi dan monitoring arsip surat Kecamatan Tuah Madani</p>
    </div>

    <div class="report-date">
      Periode: <?= e(date('d/m/Y', strtotime($from))) ?>
      – <?= e(date('d/m/Y', strtotime($to))) ?>
    </div>
  </div>

  <!-- KARTU STATISTIK -->
  <div class="report-kpis">

    <div class="report-kpi report-blue">
      <div class="report-kpi-top">
        <span class="report-kpi-label">Surat Masuk</span>
        <span class="report-kpi-icon">▤</span>
      </div>
      <div class="report-kpi-value"><?= $agg['masuk'] ?></div>
      <div class="report-kpi-note">Total surat masuk pada periode terpilih</div>
    </div>

    <div class="report-kpi report-green">
      <div class="report-kpi-top">
        <span class="report-kpi-label">Surat Keluar</span>
        <span class="report-kpi-icon">➤</span>
      </div>
      <div class="report-kpi-value"><?= $agg['keluar'] ?></div>
      <div class="report-kpi-note">Total surat keluar pada periode terpilih</div>
    </div>

    <div class="report-kpi report-orange">
      <div class="report-kpi-top">
        <span class="report-kpi-label">Total Arsip Surat</span>
        <span class="report-kpi-icon">▦</span>
      </div>
      <div class="report-kpi-value"><?= $agg['total'] ?></div>
      <div class="report-kpi-note">Keseluruhan surat pada periode terpilih</div>
    </div>

  </div>

  <!-- FILTER -->
  <div class="report-panel">

    <div class="report-panel-heading">
      <h3>Filter Laporan</h3>
      <p>Pilih periode dan jenis surat yang ingin ditampilkan</p>
    </div>

    <form method="GET" class="report-filter">

      <div class="report-field">
        <label for="from">Dari Tanggal</label>
        <input type="date" id="from" name="from" value="<?= e($from) ?>" required>
      </div>

      <div class="report-field">
        <label for="to">Sampai Tanggal</label>
        <input type="date" id="to" name="to" value="<?= e($to) ?>" required>
      </div>

      <div class="report-field">
        <label for="tipe">Jenis Surat</label>
        <select name="tipe" id="tipe">
          <option value="all" <?= $tipe === 'all' ? 'selected' : '' ?>>
            Semua Surat
          </option>
          <option value="masuk" <?= $tipe === 'masuk' ? 'selected' : '' ?>>
            Surat Masuk
          </option>
          <option value="keluar" <?= $tipe === 'keluar' ? 'selected' : '' ?>>
            Surat Keluar
          </option>
        </select>
      </div>

      <button type="submit" class="report-btn report-btn-primary">
        Tampilkan
      </button>

      <a class="report-btn report-btn-export"
        href="<?= e(BASE_URL) ?>/laporan/export_csv.php?from=<?= e($from) ?>&to=<?= e($to) ?>&tipe=<?= e($tipe) ?>">
        ↓ Ekspor CSV
      </a>

    </form>

  </div>

  <!-- GRAFIK -->
  <div class="report-charts">

    <div class="report-chart-panel">
      <h3>Perbandingan Jenis Surat</h3>
      <p>Perbandingan jumlah surat masuk dan surat keluar</p>

      <div class="report-chart-area">
        <canvas id="reportDoughnut"></canvas>
      </div>
    </div>

    <div class="report-chart-panel">
      <h3>Statistik Surat Berdasarkan Bulan</h3>
      <p>Jumlah surat masuk dan keluar pada periode terpilih</p>

      <div class="report-chart-area">
        <canvas id="reportBar"></canvas>
      </div>
    </div>

  </div>

  <!-- TABEL LAPORAN -->
  <div class="report-panel">

    <div class="report-panel-heading">
      <h3>Rincian Data Surat</h3>
      <p>Daftar arsip surat berdasarkan filter yang dipilih</p>
    </div>

    <div class="report-table-wrap">
      <table class="report-table">

        <thead>
          <tr>
            <th>No.</th>
            <th>No. Surat</th>
            <th>Jenis</th>
            <th>Perihal</th>
            <th>Tanggal</th>
            <th>Pengirim / Penerima</th>
            <th>Status</th>
          </tr>
        </thead>

        <tbody>
          <?php if (count($rows) > 0): ?>

            <?php foreach ($rows as $i => $row): ?>
              <tr>
                <td><?= $i + 1 ?></td>

                <td class="report-number">
                  <?= e($row['no_surat']) ?>
                </td>

                <td>
                  <span class="report-type <?= $row['tipe'] === 'masuk' ? 'report-type-masuk' : 'report-type-keluar' ?>">
                    <?= $row['tipe'] === 'masuk' ? 'Masuk' : 'Keluar' ?>
                  </span>
                </td>

                <td><?= e($row['perihal']) ?></td>

                <td><?= e($row['tanggal']) ?></td>

                <td><?= e($row['pihak'] ?? '-') ?></td>

                <td>
                  <span class="report-status">
                    <?= e($row['status'] ?? '-') ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>

          <?php else: ?>

            <tr>
              <td colspan="7" class="report-empty">
                <strong>Belum ada data laporan</strong>
                Tidak ditemukan surat pada periode dan jenis yang dipilih.
              </td>
            </tr>

          <?php endif; ?>
        </tbody>

      </table>
    </div>

    <div class="report-table-footer">
      <span>Menampilkan <?= count($rows) ?> data surat</span>
      <span>Periode <?= e($from) ?> sampai <?= e($to) ?></span>
    </div>

  </div>

</div>

<!-- CHART.JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
  const reportMasuk = <?= json_encode($agg['masuk']) ?>;
  const reportKeluar = <?= json_encode($agg['keluar']) ?>;

  const chartLabels = <?= json_encode($chartLabels) ?>;
  const chartMasuk = <?= json_encode($chartMasuk) ?>;
  const chartKeluar = <?= json_encode($chartKeluar) ?>;

  // GRAFIK DONAT
  new Chart(document.getElementById('reportDoughnut'), {
    type: 'doughnut',
    data: {
      labels: ['Surat Masuk', 'Surat Keluar'],
      datasets: [{
        data: [reportMasuk, reportKeluar],
        backgroundColor: ['#3979df', '#36bd83'],
        borderWidth: 0,
        hoverOffset: 7
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '65%',
      plugins: {
        legend: {
          position: 'bottom'
        }
      }
    }
  });

  // GRAFIK BATANG
  new Chart(document.getElementById('reportBar'), {
    type: 'bar',
    data: {
      labels: chartLabels,
      datasets: [
        {
          label: 'Surat Masuk',
          data: chartMasuk,
          backgroundColor: '#3979df',
          borderRadius: 5
        },
        {
          label: 'Surat Keluar',
          data: chartKeluar,
          backgroundColor: '#36bd83',
          borderRadius: 5
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            precision: 0
          }
        }
      },
      plugins: {
        legend: {
          position: 'bottom'
        }
      }
    }
  });
</script>

<?php
include __DIR__ . '/../partials/footer.php';
echo ob_get_clean();
?>